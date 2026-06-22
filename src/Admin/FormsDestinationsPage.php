<?php

namespace MultiNotif\Admin;

use MultiNotif\Domain\Forms\FormScanner;

if (! defined('ABSPATH')) {
	exit;
}

class FormsDestinationsPage
{
	public function render(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$scanner = new FormScanner();
		$forms = $scanner->getAllForms();
		$destinations = get_option('multi_notif_form_destinations', []);

		// Save
		if (isset($_POST['multi_notif_save_form_destinations'])) {
			check_admin_referer('multi_notif_save_form_destinations');

			$posted = $_POST['multi_notif_form_destinations'] ?? [];
			$clean = [];

			if (is_array($posted)) {
				foreach ($posted as $form_id => $cfg) {
					$form_id = sanitize_text_field((string) $form_id);
					$clean[$form_id] = [
						'enabled' => ! empty($cfg['enabled']) ? 1 : 0,
						'bale' => [
							'enabled' => ! empty($cfg['bale']['enabled']) ? 1 : 0,
							'chat_ids' => sanitize_textarea_field((string) ($cfg['bale']['chat_ids'] ?? '')),
						],
					];
				}
			}

			update_option('multi_notif_form_destinations', $clean, false);
			$destinations = $clean;

			echo '<div class="updated"><p>تنظیمات مقصد فرم‌ها ذخیره شد.</p></div>';
		}

		?>
		<div class="wrap">
			<h1>فرم‌ها و مقاصد</h1>
			<p>برای هر فرم می‌تونی مقصد Bale جدا تعریف کنی. اگر غیرفعال باشد، fallback روی تنظیمات سراسری اعمال می‌شود.</p>

			<form method="post">
				<?php wp_nonce_field('multi_notif_save_form_destinations'); ?>

				<table class="widefat striped">
					<thead>
						<tr>
							<th style="width: 28%;">شناسه فرم</th>
							<th style="width: 22%;">نام فرم</th>
							<th style="width: 10%;">فعال</th>
							<th style="width: 10%;">Bale فعال</th>
							<th>Chat IDs (comma/newline)</th>
						</tr>
					</thead>
					<tbody>
					<?php if (empty($forms)) : ?>
						<tr><td colspan="5">فرمی پیدا نشد (Elementor scanner).</td></tr>
					<?php else: ?>
						<?php foreach ($forms as $form): 
							$formId = (string) ($form['id'] ?? '');
							$name = (string) ($form['name'] ?? 'Form');
							$row = $destinations[$formId] ?? [];
							?>
							<tr>
								<td><code><?php echo esc_html($formId); ?></code></td>
								<td><?php echo esc_html($name); ?></td>
								<td>
									<label>
										<input type="checkbox" name="multi_notif_form_destinations[<?php echo esc_attr($formId); ?>][enabled]" value="1" <?php checked(! empty($row['enabled'])); ?>>
										فعال
									</label>
								</td>
								<td>
									<label>
										<input type="checkbox" name="multi_notif_form_destinations[<?php echo esc_attr($formId); ?>][bale][enabled]" value="1" <?php checked(! empty($row['bale']['enabled'])); ?>>
										Bale
									</label>
								</td>
								<td>
									<textarea class="large-text" rows="2" name="multi_notif_form_destinations[<?php echo esc_attr($formId); ?>][bale][chat_ids]"><?php echo esc_textarea($row['bale']['chat_ids'] ?? ''); ?></textarea>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>

				<p style="margin-top:12px;">
					<button class="button button-primary" type="submit" name="multi_notif_save_form_destinations" value="1">
						ذخیره مقاصد فرم‌ها
					</button>
				</p>
			</form>
		</div>
		<?php
	}
}
