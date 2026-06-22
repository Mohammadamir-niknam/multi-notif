<?php

namespace MultiNotif\Integrations\Elementor;

use MultiNotif\Messaging\Bale\BaleMessenger;
use MultiNotif\Domain\Utils\Normalizer;
use MultiNotif\Domain\Templates\TemplateEngine;

if (! defined('ABSPATH')) {
	exit;
}

class ActionSendToBale extends \ElementorPro\Modules\Forms\Classes\Action_Base
{
	private BaleMessenger $bale;
	private TemplateEngine $templateEngine;

	public function __construct(BaleMessenger $bale)
	{
		$this->bale = $bale;
		$this->templateEngine = new TemplateEngine();
	}

	public function get_name()
	{
		return 'multi_notif_send_to_bale';
	}

	public function get_label()
	{
		return __('Send to Bale', 'multi-notif');
	}

	public function register_settings_section($widget)
	{
		$widget->start_controls_section(
			'section_multi_notif_bale',
			[
				'label' => __('Multi-Notif: Bale', 'multi-notif'),
				'condition' => [
					'submit_actions' => $this->get_name(),
				],
			]
		);

		$widget->add_control(
			'mn_bale_use_global',
			[
				'label' => __('Use Global Token', 'multi-notif'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$widget->add_control(
			'mn_bale_token',
			[
				'label' => __('Bale Token Override', 'multi-notif'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'condition' => [
					'mn_bale_use_global!' => 'yes',
					'submit_actions' => $this->get_name(),
				],
			]
		);

		$widget->add_control(
			'mn_bale_chat_ids',
			[
				'label' => __('Chat IDs', 'multi-notif'),
				'type' => \Elementor\Controls_Manager::TEXTAREA,
				'description' => __('Comma or newline separated', 'multi-notif'),
				'rows' => 4,
			]
		);

		$widget->add_control(
			'mn_bale_message_template',
			[
				'label' => __('Message Template', 'multi-notif'),
				'type' => \Elementor\Controls_Manager::TEXTAREA,
				'default' => "🔔 فرم جدید\n\nفرم: {form_name}\n{all_fields}",
				'rows' => 6,
			]
		);

		$widget->end_controls_section();
	}

	public function run($record, $ajax_handler)
	{
		$settings = $record->get('form_settings');
		$global = get_option('multi_notif_settings', []);

		$use_global = (($settings['mn_bale_use_global'] ?? 'yes') === 'yes');
		$token = $use_global
			? (string) ($global['bale_token'] ?? '')
			: (string) ($settings['mn_bale_token'] ?? '');

		$chat_raw = (string) ($settings['mn_bale_chat_ids'] ?? '');
		$chat_ids = Normalizer::parseChatIds($chat_raw);

		if (empty($chat_ids) && $use_global) {
			$chat_ids = Normalizer::parseChatIds((string) ($global['bale_default_chat_ids'] ?? ''));
		}

		if ($token === '' || empty($chat_ids)) {
			return;
		}

		$form_name = (string) ($settings['form_name'] ?? 'Elementor Form');

		$fields = (array) $record->get('fields');
		$all = [];
		foreach ($fields as $field) {
			$label = (string) ($field['title'] ?? '');
			$value = (string) ($field['value'] ?? '');
			if ($label !== '') {
				$all[] = "• {$label}: {$value}";
			}
		}
		$all_fields = implode("\n", $all);

		$template = (string) ($settings['mn_bale_message_template'] ?? "🔔 فرم جدید\n\nفرم: {form_name}\n{all_fields}");
		$message = $this->templateEngine->render($template, [
			'form_name'  => $form_name,
			'all_fields' => $all_fields,
		]);

		$this->bale->sendToMultiple($token, $chat_ids, $message);
	}

	public function on_export($element)
	{
		return $element;
	}
}
