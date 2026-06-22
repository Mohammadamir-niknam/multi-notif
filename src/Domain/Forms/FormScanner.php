<?php

namespace MultiNotif\Domain\Forms;

if (! defined('ABSPATH')) {
	exit;
}

class FormScanner
{
	/**
	 * MVP scanner for Elementor page widgets.
	 * In next sprint can be extended for template parsing/cf7/wpforms/...
	 */
	public function getAllForms(): array
	{
		$forms = [];

		$pages = get_posts([
			'post_type'      => ['page', 'post'],
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => '_elementor_edit_mode',
			'meta_value'     => 'builder',
		]);

		foreach ($pages as $page) {
			$post_id = (int) $page->ID;
			$data = get_post_meta($post_id, '_elementor_data', true);
			if (! is_string($data) || $data === '') {
				continue;
			}

			$json = json_decode($data, true);
			if (! is_array($json)) {
				continue;
			}

			$this->scanElementsRecursive($json, $post_id, $forms);
		}

		return $forms;
	}

	private function scanElementsRecursive(array $elements, int $postId, array &$forms): void
	{
		foreach ($elements as $el) {
			$type = $el['widgetType'] ?? '';
			$id   = $el['id'] ?? '';
			$name = $el['settings']['form_name'] ?? 'Elementor Form';

			if ($type === 'form' && $id !== '') {
				$forms[] = [
					'id'   => 'elementor_page_' . $postId . '_' . $id,
					'type' => 'elementor',
					'name' => sanitize_text_field((string) $name),
				];
			}

			if (! empty($el['elements']) && is_array($el['elements'])) {
				$this->scanElementsRecursive($el['elements'], $postId, $forms);
			}
		}
	}
}
