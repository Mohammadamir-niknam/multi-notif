<?php

namespace MultiNotif\Domain\Templates;

if (! defined('ABSPATH')) {
	exit;
}

class TemplateEngine
{
	public function render(string $template, array $vars): string
	{
		$output = $template;
		foreach ($vars as $key => $value) {
			$output = str_replace('{' . $key . '}', (string) $value, $output);
		}
		return $output;
	}
}
