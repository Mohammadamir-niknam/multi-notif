<?php

namespace MultiNotif\Integrations\Elementor;

use MultiNotif\Domain\Destinations\FormDestinationService;
use MultiNotif\Domain\Templates\TemplateEngine;
use MultiNotif\Messaging\Bale\BaleMessenger;

if (! defined('ABSPATH')) {
	exit;
}

class ElementorIntegration
{
	private FormDestinationService $destinations;
	private BaleMessenger $bale;
	private TemplateEngine $template;

	public function __construct(FormDestinationService $destinations, BaleMessenger $bale)
	{
		$this->destinations = $destinations;
		$this->bale = $bale;
		$this->template = new TemplateEngine();
	}

	public function registerHooks(): void
	{
		add_action('elementor_pro/forms/new_record', [$this, 'handleNewRecord'], 10, 2);
	}

	/**
	 * Phase A: strict unique form ID sync with scanner:
	 * - elementor_template_{template_id}
	 * - elementor_page_{post_id}_{widget_id}
	 */
	public function getUniqueFormId($record): string
	{
		$form_settings = method_exists($record, 'get') ? (array) $record->get('form_settings') : [];
		$post_id       = (int) (method_exists($record, 'get') ? $record->get('post_id') : 0);
		$widget_id     = (string) (method_exists($record, 'get') ? $record->get('widget_id') : '');

		// If form defined in Elementor template context
		$template_id = isset($form_settings['template_id']) ? (int) $form_settings['template_id'] : 0;
		if ($template_id > 0) {
			return 'elementor_template_' . $template_id;
		}

		// Page widget form (must match scanner)
		if ($post_id > 0 && $widget_id !== '') {
			return 'elementor_page_' . $post_id . '_' . $widget_id;
		}

		// Controlled fallback
		if ($post_id > 0) {
			return 'elementor_page_' . $post_id . '_unknown';
		}

		return 'elementor_unknown_' . wp_generate_uuid4();
	}

	public function handleNewRecord($record, $handler): void
	{
		$form_name = '';
		$post_id = 0;
		$fields = [];

		if (method_exists($record, 'get_form_settings')) {
			$form_name = (string) $record->get_form_settings('form_name');
		}
		if (method_exists($record, 'get')) {
			$post_id = (int) $record->get('post_id');
		}
		if (method_exists($record, 'get')) {
			$raw_fields = (array) $record->get('fields');
			foreach ($raw_fields as $field) {
				$label = isset($field['title']) ? (string) $field['title'] : '';
				$value = isset($field['value']) ? (string) $field['value'] : '';
				if ($label !== '') {
					$fields[$label] = $value;
				}
			}
		}

		$unique_form_id = $this->getUniqueFormId($record);

		$dest = $this->destinations->getForForm($unique_form_id);
		if (empty($dest['bale']['enabled']) || empty($dest['bale']['token']) || empty($dest['bale']['chat_ids'])) {
			$log = new \MultiNotif\Domain\Logs\LogRepository();
			$log->add('warning', 'elementor_new_record', 'No bale destination resolved', [
				'form_id' => $unique_form_id,
			]);
			return;
		}

		$all_fields = '';
		foreach ($fields as $label => $value) {
			$all_fields .= "• {$label}: {$value}\n";
		}

		$template = get_option('multi_notif_elementor_template', "🔔 فرم جدید\n\nفرم: {form_name}\n{all_fields}");
		$message  = $this->template->render($template, [
			'form_name'  => $form_name ?: 'Elementor Form',
			'all_fields' => trim($all_fields),
			'post_id'    => $post_id,
			'form_id'    => $unique_form_id,
		]);

		$this->bale->sendToMultiple(
			(string) $dest['bale']['token'],
			(array) $dest['bale']['chat_ids'],
			$message
		);

		$log = new \MultiNotif\Domain\Logs\LogRepository();
		$log->add('info', 'elementor_new_record', 'Elementor form notification processed', [
			'form_id' => $unique_form_id,
			'destination_source' => $dest['bale']['source'] ?? '',
			'chat_count' => count((array) ($dest['bale']['chat_ids'] ?? [])),
		]);
	}
}