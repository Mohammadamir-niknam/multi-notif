<?php

namespace MultiNotif\Domain\Utils;

if (! defined('ABSPATH')) {
	exit;
}

class Normalizer
{
	public static function parseChatIds(string $raw): array
	{
		$parts = preg_split('/[\r\n,]+/', $raw);
		$parts = is_array($parts) ? $parts : [];

		$clean = array_map(static function ($item) {
			return trim((string) $item);
		}, $parts);

		$clean = array_filter($clean, static function ($item) {
			return $item !== '';
		});

		return array_values(array_unique($clean));
	}
}
