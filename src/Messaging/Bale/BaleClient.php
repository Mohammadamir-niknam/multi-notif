<?php

namespace MultiNotif\Messaging\Bale;

if (! defined('ABSPATH')) {
	exit;
}

class BaleClient
{
	private const API_BASE = 'https://tapi.bale.ai/bot';

	public function request(string $token, string $method, array $body): array
	{
		$url = self::API_BASE . $token . '/' . $method;

		$response = wp_remote_post($url, [
			'timeout' => 20,
			'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
			'body'    => wp_json_encode($body, JSON_UNESCAPED_UNICODE),
		]);

		if (is_wp_error($response)) {
			return [
				'ok'    => false,
				'error' => $response->get_error_message(),
			];
		}

		$code = wp_remote_retrieve_response_code($response);
		$raw  = wp_remote_retrieve_body($response);
		$json = json_decode($raw, true);

		return [
			'ok'     => ($code >= 200 && $code < 300),
			'code'   => $code,
			'body'   => $json,
			'raw'    => $raw,
			'error'  => ($code >= 300 ? 'HTTP Error ' . $code : ''),
		];
	}
}
