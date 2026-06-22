<?php

namespace MultiNotif\Admin;

if (! defined('ABSPATH')) {
	exit;
}

class PostPublisherMetaBox
{
	public function register(): void
	{
		add_action('add_meta_boxes', [$this, 'addMetaBox']);
		add_action('save_post', [$this, 'save'], 10, 2);
	}

	public function addMetaBox(): void
	{
		$post_types = get_post_types(['public' => true], 'names');

		foreach ($post_types as $pt) {
			add_meta_box(
				'multi_notif_publish_meta',
				'Multi-Notif Publisher',
				[$this, 'render'],
				$pt,
				'side',
				'default'
			);
		}
	}

	public function render(\WP_Post $post): void
	{
		wp_nonce_field('multi_notif_publish_meta_save', 'multi_notif_publish_meta_nonce');

		$enabled = get_post_meta($post->ID, '_multi_notif_publish_override_enabled', true);
		$chat_ids = get_post_meta($post->ID, '_multi_notif_publish_chat_ids', true);
		$template = get_post_meta($post->ID, '_multi_notif_publish_template', true);
		$button_text = get_post_meta($post->ID, '_multi_notif_publish_button_text', true);
		$button_url = get_post_meta($post->ID, '_multi_notif_publish_button_url', true);

		?>
		<p>
			<label>
				<input type="checkbox" name="mn_publish_override_enabled" value="1" <?php checked(! empty($enabled)); ?>>
				Override تنظیمات انتشار برای این پست
			</label>
		</p>

		<p>
			<label>Chat IDs</label>
			<textarea name="mn_publish_chat_ids" style="width:100%;" rows="3"><?php echo esc_textarea((string) $chat_ids); ?></textarea>
		</p>

		<p>
			<label>Template</label>
			<textarea name="mn_publish_template" style="width:100%;" rows="5"><?php echo esc_textarea((string) $template); ?></textarea>
		</p>

		<p>
			<label>Button text</label>
			<input type="text" name="mn_publish_button_text" style="width:100%;" value="<?php echo esc_attr((string) $button_text); ?>">
		</p>

		<p>
			<label>Button URL</label>
			<input type="url" name="mn_publish_button_url" style="width:100%;" value="<?php echo esc_attr((string) $button_url); ?>">
		</p>
		<?php
	}

	public function save(int $post_id, \WP_Post $post): void
	{
		if (! isset($_POST['multi_notif_publish_meta_nonce']) || ! wp_verify_nonce($_POST['multi_notif_publish_meta_nonce'], 'multi_notif_publish_meta_save')) {
			return;
		}
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
		if (! current_user_can('edit_post', $post_id)) {
			return;
		}

		$enabled = ! empty($_POST['mn_publish_override_enabled']) ? 1 : 0;
		update_post_meta($post_id, '_multi_notif_publish_override_enabled', $enabled);

		update_post_meta($post_id, '_multi_notif_publish_chat_ids', sanitize_textarea_field((string) ($_POST['mn_publish_chat_ids'] ?? '')));
		update_post_meta($post_id, '_multi_notif_publish_template', sanitize_textarea_field((string) ($_POST['mn_publish_template'] ?? '')));
		update_post_meta($post_id, '_multi_notif_publish_button_text', sanitize_text_field((string) ($_POST['mn_publish_button_text'] ?? '')));
		update_post_meta($post_id, '_multi_notif_publish_button_url', esc_url_raw((string) ($_POST['mn_publish_button_url'] ?? '')));
	}
}
