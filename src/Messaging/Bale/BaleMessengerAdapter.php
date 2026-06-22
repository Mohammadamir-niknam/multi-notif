<?php

namespace MultiNotif\Messaging\Bale;

if (! defined('ABSPATH')) {
	exit;
}

class BaleMessengerAdapter
{
	/** @var object */
	private $client;

	public function __construct($client)
	{
		$this->client = $client;
	}

	public function sendText(string $chatId, string $text): array
	{
		try {
			$res = null;

			if (method_exists($this->client, 'sendMessage')) {
				$res = $this->client->sendMessage($chatId, $text);
			} elseif (method_exists($this->client, 'sendText')) {
				$res = $this->client->sendText($chatId, $text);
			} elseif (method_exists($this->client, 'send')) {
				$res = $this->client->send($chatId, $text);
			} else {
				return [
					'ok' => false,
					'response' => null,
					'error' => ['code' => 'no_send_method', 'message' => 'No send method found on Bale client'],
				];
			}

			$ok = false;
			if (is_array($res)) {
				$ok = (bool)($res['ok'] ?? false);
			} elseif (is_object($res)) {
				$ok = (bool)($res->ok ?? false);
			}

			return [
				'ok'       => $ok,
				'response' => $res,
				'error'    => $ok ? null : ['code' => 'send_failed', 'message' => 'Provider returned non-ok response'],
			];
		} catch (\Throwable $e) {
			return [
				'ok'       => false,
				'response' => null,
				'error'    => ['code' => 'exception', 'message' => $e->getMessage()],
			];
		}
	}
}
