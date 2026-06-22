<?php

namespace MultiNotif\Messaging\Bale;

use MultiNotif\Messaging\Contracts\MessengerInterface;

if (! defined('ABSPATH')) {
	exit;
}

class BaleMessenger implements MessengerInterface
{
	private BaleClient $client;

	public function __construct(?BaleClient $client = null)
	{
		$this->client = $client ?: new BaleClient();
	}

	public function sendMessage(string $token, string $chatId, string $text, array $extra = []): array
	{
		$payload = array_merge([
			'chat_id' => $chatId,
			'text'    => $text,
		], $extra);

		return $this->client->request($token, 'sendMessage', $payload);
	}

	public function sendToMultiple(string $token, array $chatIds, string $text, array $extra = []): array
	{
		$results = [];

		foreach ($chatIds as $chatId) {
			$chatId = trim((string) $chatId);
			if ($chatId === '') {
				continue;
			}
			$results[$chatId] = $this->sendMessage($token, $chatId, $text, $extra);
		}

		return $results;
	}
}
