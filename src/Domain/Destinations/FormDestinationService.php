<?php

namespace MultiNotif\Domain\Destinations;

use MultiNotif\Domain\Utils\Normalizer;

if (! defined('ABSPATH')) {
	exit;
}

class FormDestinationService
{
	public function getForForm(string $formId): array
	{
		$all = get_option('multi_notif_form_destinations', []);
		$settings = get_option('multi_notif_settings', []);

		$form = $all[$formId] ?? null;

		// Form-specific enabled destination
		if (is_array($form) && ! empty($form['enabled']) && ! empty($form['bale']['enabled'])) {
			$chatIds = Normalizer::parseChatIds((string) ($form['bale']['chat_ids'] ?? ''));
			if (! empty($chatIds)) {
				return [
					'bale' => [
						'enabled'  => true,
						'token'    => (string) ($settings['bale_token'] ?? ''),
						'chat_ids' => $chatIds,
						'source'   => 'form_specific',
					],
				];
			}
		}

		// fallback global
		$globalChatIds = Normalizer::parseChatIds((string) ($settings['bale_default_chat_ids'] ?? ''));
		if (! empty($globalChatIds)) {
			return [
				'bale' => [
					'enabled'  => true,
					'token'    => (string) ($settings['bale_token'] ?? ''),
					'chat_ids' => $globalChatIds,
					'source'   => 'global_fallback',
				],
			];
		}

		return [];
	}
}
