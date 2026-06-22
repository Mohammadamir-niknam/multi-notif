<?php

namespace MultiNotif\Admin;

use MultiNotif\Domain\Content\ContentPublisher;

if (! defined('ABSPATH')) {
	exit;
}

class ManualPublisherPage
{
	public function render(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$publisher = new ContentPublisher();

		if (isset($_POST['mn_manual_publish_now'])) {
			check_admin_referer('mn_manual_publish_action');

			$post_id = (int) ($_POST['post_id'] ?? 0);
			$reset_duplicate = ! empty($_POST['reset_duplicate']);

			if ($post_id > 0) {
				if ($reset_duplicate) {
					$publisher->resetDuplicateFlag($post_id);
				}
				$res = $publisher->dispatchPost($post_id, 'manual_send');

				if (! empty($res['ok'])) {
					echo '<div class="updated"><p>ارسال دستی انجام شد.</p></div>';
				} else {
					echo '<div class="error"><p>ارسال انجام نشد: ' . esc_html((string) ($res['error'] ?? 'unknown')) . '</p></div>';
				}
			}
		}

		if (isset($_POST['mn_manual_schedule'])) {
			check_admin_referer('mn_manual_publish_action');

			$post_id = (int) ($_POST['post_id'] ?? 0);
			$datetime = sanitize_text_field((string) ($_POST['schedule_at'] ?? ''));

			$timestamp = strtotime($datetime);
			if ($post_id > 0 && $timestamp) {
				$ok = $publisher->schedulePostDispatch($post_id, $timestamp);
				echo $ok
					? '<div class="updated"><p>زمان‌بندی انجام شد.</p></div>'
					: '<div class="error"><p>زمان‌بندی ناموفق بود.</p></div>';
			}
		}

		$posts = get_posts([
			'post_type' => 'any',
			'post_status' => 'publish',
			'posts_per_page' => 50,
		]);

		?>
		<div class="wrap">
			<h1>ارسال دستی محتوا</h1>

			<form method="post">
				<?php wp_nonce_field('mn_manual_publish_action'); ?>

				<table class="form-table">
					<tr>
						<th>انتخاب پست</th>
						<td>
							<select name="post_id" required>
								<option value="">— انتخاب کنید —</option>
								<?php foreach ($posts as $p): ?>
									<option value="<?php echo (int) $p->ID; ?>">
										#<?php echo (int) $p->ID; ?> - <?php echo esc_html($p->post_title); ?> (<?php echo esc_html($p->post_type); ?>)
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th>ریست Duplicate Flag</th>
						<td>
							<label><input type="checkbox" name="reset_duplicate" value="1"> قبل از ارسال دستی، فلگ ارسال قبلی پاک شود</label>
						</td>
					</tr>
					<tr>
						<th>زمان‌بندی (اختیاری)</th>
						<td>
							<input type="datetime-local" name="schedule_at">
							<p class="description">اگر پر شود، ارسال زمان‌بندی می‌شود؛ در غیر این صورت ارسال فوری.</p>
						</td>
					</tr>
				</table>

				<p>
					<button type="submit" name="mn_manual_publish_now" class="button button-primary">ارسال فوری</button>
					<button type="submit" name="mn_manual_schedule" class="button">زمان‌بندی ارسال</button>
				</p>
			</form>
		</div>
		<?php
	}
}
