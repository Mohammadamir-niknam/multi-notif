<?php

namespace MultiNotif\Domain\Content;

use MultiNotif\Domain\Logs\LogRepository;
use MultiNotif\Domain\Templates\TemplateEngine;
use MultiNotif\Domain\Utils\Normalizer;
use MultiNotif\Messaging\Bale\BaleMessenger;

if (! defined('ABSPATH')) {
	exit;
}

class ContentPublisher
{
	private BaleMessenger $bale;
	private TemplateEngine $template;
	private LogRepository $logs;

	public function __construct(?BaleMessenger $bale = null)
	{
		$this->bale = $bale ?: new BaleMessenger();
		$this->template = new TemplateEngine();
		$this->logs = new LogRepository();
	}

	public function registerHooks(): void
	{
		add_action('transition_post_status', [$this, 'onTransitionPostStatus'], 10, 3);
		add_action('save_post', [$this, 'onSavePost'], 20, 3);

		// Cron event for scheduled publishing queue
		add_action('multi_notif_publish_scheduled_post', [$this, 'handleScheduledEvent'], 10, 1);
	}

	/**
	 * Trigger when post transitions to publish.
	 */
	public function onTransitionPostStatus(string $new_status, string $old_status, \WP_Post $post): void
	{
		if ($new_status !== 'publish' || $old_status === 'publish') {
			return;
		}

		if (! $this->isAllowedPostType($post->post_type)) {
			return;
		}

		if ($this->isDuplicateSend($post->ID)) {
			$this->logs->add('info', 'content_publish', 'Duplicate blocked (transition)', ['post_id' => $post->ID]);
			return;
		}

		$this->dispatchPost($post->ID, 'transition_publish');
	}

	/**
	 * Fallback for direct publish / update publish.
	 */
	public function onSavePost(int $post_id, \WP_Post $post, bool $update): void
	{
		if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
			return;
		}

		if ($post->post_status !== 'publish') {
			return;
		}

		if (! $this->isAllowedPostType($post->post_type)) {
			return;
		}

		// if already sent, do not resend
		if ($this->isDuplicateSend($post_id)) {
			return;
		}

		// if transition hook already handled it quickly, this prevents duplicate
		$this->dispatchPost($post_id, 'save_post_publish');
	}

	public function handleScheduledEvent(int $post_id): void
	{
		$post = get_post($post_id);
		if (! $post instanceof \WP_Post) {
			return;
		}
		if ($post->post_status !== 'publish') {
			$this->logs->add('warning', 'content_publish_schedule', 'Scheduled publish skipped: post not publish', ['post_id' => $post_id]);
			return;
		}
		if ($this->isDuplicateSend($post_id)) {
			$this->logs->add('info', 'content_publish_schedule', 'Duplicate blocked (scheduled)', ['post_id' => $post_id]);
			return;
		}

		$this->dispatchPost($post_id, 'scheduled_event');
	}

	public function dispatchPost(int $post_id, string $reason = 'manual'): array
	{
		$post = get_post($post_id);
		if (! $post instanceof \WP_Post) {
			return ['ok' => false, 'error' => 'post_not_found'];
		}

		$config = $this->getPublishConfig($post_id);

		if (empty($config['enabled'])) {
			$this->logs->add('info', 'content_publish', 'Publishing disabled', ['post_id' => $post_id]);
			return ['ok' => false, 'error' => 'disabled'];
		}

		$token = (string) ($config['bale_token'] ?? '');
		$chat_ids = Normalizer::parseChatIds((string) ($config['bale_chat_ids'] ?? ''));

		if ($token === '' || empty($chat_ids)) {
			$this->logs->add('error', 'content_publish', 'Missing token/chat_ids', ['post_id' => $post_id]);
			return ['ok' => false, 'error' => 'missing_credentials'];
		}

		if (! $this->passesCategoryFilter($post_id, (string) ($config['category_filter'] ?? ''))) {
			$this->logs->add('info', 'content_publish', 'Category filter skipped', ['post_id' => $post_id]);
			return ['ok' => false, 'error' => 'category_filtered'];
		}

		$template = (string) ($config['template'] ?? $this->defaultTemplate());
		$message = $this->buildMessage($post, $template);

		$button_url = (string) ($config['button_url'] ?? get_permalink($post_id));
		$button_text = (string) ($config['button_text'] ?? 'مشاهده مطلب');
		$reply_markup = $this->buildInlineKeyboard($button_text, $button_url);

		$send_photo = ! empty($config['send_featured_image']);
		$results = [];

		if ($send_photo) {
			$photo_url = get_the_post_thumbnail_url($post_id, 'large');
			if ($photo_url) {
				foreach ($chat_ids as $chat_id) {
					$results[$chat_id] = $this->sendPhotoWithCaption($token, $chat_id, $photo_url, $message, $reply_markup);
				}
			} else {
				$results = $this->bale->sendToMultiple($token, $chat_ids, $message, ['reply_markup' => $reply_markup]);
			}
		} else {
			$results = $this->bale->sendToMultiple($token, $chat_ids, $message, ['reply_markup' => $reply_markup]);
		}

		$this->markAsSent($post_id);

		$this->logs->add('info', 'content_publish', 'Post published to channels', [
			'post_id' => $post_id,
			'reason' => $reason,
			'chat_count' => count($chat_ids),
			'send_photo' => $send_photo ? 1 : 0,
			'results' => $results,
		]);

		return ['ok' => true, 'results' => $results];
	}

	public function schedulePostDispatch(int $post_id, int $timestamp): bool
	{
		if ($timestamp <= time()) {
			return false;
		}

		$already = wp_next_scheduled('multi_notif_publish_scheduled_post', [$post_id]);
		if ($already) {
			wp_unschedule_event($already, 'multi_notif_publish_scheduled_post', [$post_id]);
		}

		$ok = wp_schedule_single_event($timestamp, 'multi_notif_publish_scheduled_post', [$post_id]);

		$this->logs->add('info', 'content_publish_schedule', 'Scheduled post dispatch', [
			'post_id' => $post_id,
			'timestamp' => $timestamp,
			'ok' => $ok ? 1 : 0,
		]);

		return (bool) $ok;
	}

	private function isAllowedPostType(string $post_type): bool
	{
		$settings = get_option('multi_notif_settings', []);
		$raw = (string) ($settings['content_post_types'] ?? 'post,page,product');
		$allowed = array_filter(array_map('trim', explode(',', $raw)));

		return in_array($post_type, $allowed, true);
	}

	private function defaultTemplate(): string
	{
		return "📝 {title}\n\n"
			. "{excerpt}\n\n"
			. "📅 {date}\n"
			. "👤 {author}\n"
			. "🏷 {categories}\n"
			. "🔗 {link}";
	}

	private function buildMessage(\WP_Post $post, string $template): string
	{
		$post_id = $post->ID;

		$title = get_the_title($post_id);
		$excerpt = has_excerpt($post_id) ? get_the_excerpt($post_id) : wp_trim_words(wp_strip_all_tags($post->post_content), 30, '…');
		$date = get_the_date('', $post_id);
		$author = get_the_author_meta('display_name', (int) $post->post_author);
		$sitename = get_bloginfo('name');
		$link = get_permalink($post_id);

		$categories = $this->getCategoriesText($post_id);
		$price = '';

		if ($post->post_type === 'product' && function_exists('wc_get_product')) {
			$product = wc_get_product($post_id);
			if ($product) {
				$price = wp_strip_all_tags($product->get_price_html());
			}
		}

		return $this->template->render($template, [
			'title'      => $title,
			'excerpt'    => $excerpt,
			'date'       => $date,
			'author'     => $author,
			'sitename'   => $sitename,
			'price'      => $price,
			'link'       => $link,
			'categories' => $categories,
		]);
	}

	private function getCategoriesText(int $post_id): string
	{
		$terms = get_the_terms($post_id, 'category');
		if (is_wp_error($terms) || empty($terms)) {
			// Try product_cat for WooCommerce product
			$terms = get_the_terms($post_id, 'product_cat');
		}
		if (is_wp_error($terms) || empty($terms)) {
			return '-';
		}

		$names = [];
		foreach ($terms as $term) {
			$names[] = $term->name;
		}
		return implode('، ', array_unique($names));
	}

	private function passesCategoryFilter(int $post_id, string $filterRaw): bool
	{
		$filterRaw = trim($filterRaw);
		if ($filterRaw === '') {
			return true;
		}

		$allowed = array_filter(array_map('trim', explode(',', $filterRaw)));
		if (empty($allowed)) {
			return true;
		}

		$terms = get_the_terms($post_id, 'category');
		if (is_wp_error($terms) || empty($terms)) {
			$terms = get_the_terms($post_id, 'product_cat');
		}
		if (is_wp_error($terms) || empty($terms)) {
			return false;
		}

		$slugs = [];
		$names = [];
		foreach ($terms as $term) {
			$slugs[] = (string) $term->slug;
			$names[] = (string) $term->name;
		}

		foreach ($allowed as $item) {
			if (in_array($item, $slugs, true) || in_array($item, $names, true)) {
				return true;
			}
		}

		return false;
	}

	private function getPublishConfig(int $post_id): array
	{
		$settings = get_option('multi_notif_settings', []);

		$global = [
			'enabled'             => ! empty($settings['content_publish_enabled']) ? 1 : 0,
			'bale_token'          => (string) ($settings['bale_token'] ?? ''),
			'bale_chat_ids'       => (string) ($settings['content_bale_chat_ids'] ?? ($settings['bale_default_chat_ids'] ?? '')),
			'template'            => (string) ($settings['content_template'] ?? $this->defaultTemplate()),
			'category_filter'     => (string) ($settings['content_category_filter'] ?? ''),
			'send_featured_image' => ! empty($settings['content_send_featured_image']) ? 1 : 0,
			'button_text'         => (string) ($settings['content_button_text'] ?? 'مشاهده مطلب'),
			'button_url'          => '',
		];

		$override_enabled = get_post_meta($post_id, '_multi_notif_publish_override_enabled', true);
		if ($override_enabled) {
			$global['enabled'] = 1;
			$global['bale_chat_ids'] = (string) get_post_meta($post_id, '_multi_notif_publish_chat_ids', true);
			$global['template'] = (string) get_post_meta($post_id, '_multi_notif_publish_template', true) ?: $global['template'];
			$global['button_text'] = (string) get_post_meta($post_id, '_multi_notif_publish_button_text', true) ?: $global['button_text'];
			$global['button_url'] = (string) get_post_meta($post_id, '_multi_notif_publish_button_url', true);
		}

		return $global;
	}

	private function buildInlineKeyboard(string $text, string $url): string
	{
		$text = trim($text) !== '' ? $text : 'مشاهده';
		$url  = trim($url) !== '' ? $url : home_url('/');

		$keyboard = [
			'inline_keyboard' => [
				[
					['text' => $text, 'url' => $url],
				],
			],
		];

		return wp_json_encode($keyboard, JSON_UNESCAPED_UNICODE);
	}

	private function sendPhotoWithCaption(string $token, string $chat_id, string $photo_url, string $caption, string $reply_markup): array
	{
		// Bale endpoint parity with sendMessage style in current client
		$client = new \MultiNotif\Messaging\Bale\BaleClient();

		return $client->request($token, 'sendPhoto', [
			'chat_id' => $chat_id,
			'photo' => $photo_url,
			'caption' => $caption,
			'reply_markup' => $reply_markup,
		]);
	}

	private function isDuplicateSend(int $post_id): bool
	{
	// حالت فعلی: یکبار برای همیشه
	// return (int) get_post_meta($post_id, '_multi_notif_last_published_at', true) > 0;

	// حالت پیشنهادی جایگزین: جلوگیری فقط در بازه کوتاه (مثلا 60 ثانیه) برای جلوگیری از دوبار هوک
	$last_sent = (int) get_post_meta($post_id, '_multi_notif_last_published_at', true);
	if ($last_sent <= 0) {
		return false;
	}
	return (time() - $last_sent) < 60;
	}


	private function markAsSent(int $post_id): void
	{
		update_post_meta($post_id, '_multi_notif_last_published_at', time());
	}

	public function resetDuplicateFlag(int $post_id): void
	{
		delete_post_meta($post_id, '_multi_notif_last_published_at');
	}
}
