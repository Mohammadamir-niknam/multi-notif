<?php

namespace MultiNotif\Admin;

use MultiNotif\Domain\Logs\DeliveryLogRepository;

if (! defined('ABSPATH')) {
	exit;
}

class ReportsPage
{
	public function render(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$status = isset($_GET['mn_status']) ? sanitize_text_field((string) $_GET['mn_status']) : '';
		$limit  = isset($_GET['mn_limit']) ? (int) $_GET['mn_limit'] : 100;
		$limit  = max(20, min(500, $limit));

		$repo = new DeliveryLogRepository();
		$rows = $repo->list([
			'status' => $status,
			'limit'  => $limit,
		]);

		$base_url = admin_url('admin.php?page=multi-notif-reports');
		?>
		<div class="wrap">
			<h1>Reports - Delivery Status</h1>

			<form method="get" style="margin:12px 0;">
				<input type="hidden" name="page" value="multi-notif-reports">
				<label for="mn_status">Status:</label>
				<select name="mn_status" id="mn_status">
					<option value="" <?php selected($status, ''); ?>>All</option>
					<option value="sent" <?php selected($status, 'sent'); ?>>Sent</option>
					<option value="failed" <?php selected($status, 'failed'); ?>>Failed</option>
					<option value="pending" <?php selected($status, 'pending'); ?>>Pending</option>
				</select>

				<label for="mn_limit" style="margin-right:12px;">Limit:</label>
				<input type="number" min="20" max="500" step="10" name="mn_limit" id="mn_limit" value="<?php echo (int) $limit; ?>" style="width:90px;">

				<button class="button">Apply</button>
				<a class="button" href="<?php echo esc_url($base_url); ?>">Reset</a>
			</form>

			<table class="widefat striped">
				<thead>
					<tr>
						<th style="width:70px;">ID</th>
						<th style="width:120px;">Context</th>
						<th style="width:80px;">Ref</th>
						<th>Destination</th>
						<th style="width:90px;">Provider</th>
						<th style="width:100px;">Status</th>
						<th style="width:70px;">Retry</th>
						<th>Error</th>
						<th style="width:160px;">Last Retry</th>
						<th style="width:160px;">Created</th>
						<th style="width:120px;">Action</th>
					</tr>
				</thead>
				<tbody>
					<?php if (empty($rows)): ?>
						<tr><td colspan="11">No records found.</td></tr>
					<?php else: ?>
						<?php foreach ($rows as $r): ?>
							<?php
							$badge_class = 'mn-badge';
							if ($r['status'] === 'sent') {
								$badge_class .= ' mn-badge-success';
							} elseif ($r['status'] === 'failed') {
								$badge_class .= ' mn-badge-danger';
							} else {
								$badge_class .= ' mn-badge-muted';
							}
							?>
							<tr>
								<td><?php echo (int) $r['id']; ?></td>
								<td><?php echo esc_html((string) $r['context']); ?></td>
								<td><?php echo esc_html((string) $r['reference_id']); ?></td>
								<td dir="ltr"><?php echo esc_html((string) $r['destination']); ?></td>
								<td><?php echo esc_html((string) $r['provider']); ?></td>
								<td><span class="<?php echo esc_attr($badge_class); ?>"><?php echo esc_html((string) $r['status']); ?></span></td>
								<td><?php echo (int) $r['retry_count']; ?></td>
								<td><?php echo esc_html((string) $r['error_message']); ?></td>
								<td><?php echo esc_html((string) $r['last_retry_at']); ?></td>
								<td><?php echo esc_html((string) $r['created_at']); ?></td>
								<td>
									<?php if (($r['status'] ?? '') === 'failed'): ?>
										<button class="button button-small mn-retry-one" data-id="<?php echo (int) $r['id']; ?>">Retry</button>
									<?php else: ?>
										—
									<?php endif; ?>
								</td>
							</tr>
							<?php if (! empty($r['response'])): ?>
								<tr>
									<td colspan="11" style="background:#fafafa;">
										<strong>Response:</strong>
										<pre style="white-space:pre-wrap; margin:6px 0;"><?php echo esc_html((string) $r['response']); ?></pre>
									</td>
								</tr>
							<?php endif; ?>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
