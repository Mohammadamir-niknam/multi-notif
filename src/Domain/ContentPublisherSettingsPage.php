<?php

namespace MultiNotif\Admin;

if (! defined('ABSPATH')) {
	exit;
}

class ContentPublisherSettingsPage
{
	public function render(): void
	{
		if (! current_user_can('manage_options')) {
			return;
		}

		$settings = get_option('multi_notif_settings', []);

		?>
		<div class="wrap">
			<h1>انتشار محتوا (Content Publisher)</h1>

			<form method="post" action="options.php">
				<?php settings_fields('multi_notif_settings_group'); ?>

				<table class="form-table">
					<tr>
						<th>فعال‌سازی انتشار خودکار</th>
						<td>
							<label>
								<input type="checkbox" name="multi_notif_settings[content_publish_enabled]" value="1" <?php checked(! empty($settings['content_publish_enabled'])); ?>>
								فعال
							</label>
						</td>
					</tr>

					<tr>
						<th>Post Types مجاز</th>
						<td>
							<input type="text" class="regular-text" name="multi_notif_settings[content_post_types]"
								   value="<?php echo esc_attr($settings['content_post_types'] ?? 'post,page,product'); ?>">
							<p class="description">مثال: post,page,product,news</p>
						</td>
					</tr>

					<tr>
						<th>Channel IDs (Bale)</th>
						<td>
							<textarea class="large-text" rows="3" name="multi_notif_settings[content_bale_chat_ids]"><?php echo esc_textarea($settings['content_bale_chat_ids'] ?? ''); ?></textarea>
							<p class="description">چند مقصد با کاما یا خط جدید</p>
						</td>
					</tr>

					<tr>
						<th>قالب پیام</th>
						<td>
							<textarea class="large-text code" rows="10" name="multi_notif_settings[content_template]"><?php
								echo esc_textarea($settings['content_template'] ?? "📝 {title}\n\n{excerpt}\n\n📅 {date}\n👤 {author}\n🏷 {categories}\n🔗 {link}");
							?></textarea>
							<p class="description">
								متغیرها: {title}, {excerpt}, {date}, {author}, {sitename}, {price}, {link}, {categories}
							</p>
						</td>
					</tr>

					<tr>
						<th>فیلتر دسته‌بندی</th>
						<td>
							<input type="text" class="regular-text" name="multi_notif_settings[content_category_filter]"
								   value="<?php echo esc_attr($settings['content_category_filter'] ?? ''); ?>">
							<p class="description">slug یا name دسته‌ها با کاما. خالی = همه</p>
						</td>
					</tr>

					<tr>
						<th>ارسال تصویر شاخص</th>
						<td>
							<label>
								<input type="checkbox" name="multi_notif_settings[content_send_featured_image]" value="1" <?php checked(! empty($settings['content_send_featured_image'])); ?>>
								ارسال با sendPhoto (اگر تصویر شاخص موجود باشد)
							</label>
						</td>
					</tr>

					<tr>
						<th>متن دکمه</th>
						<td>
							<input type="text" class="regular-text" name="multi_notif_settings[content_button_text]"
								   value="<?php echo esc_attr($settings['content_button_text'] ?? 'مشاهده مطلب'); ?>">
						</td>
					</tr>
				</table>

				<?php submit_button('ذخیره تنظیمات Content Publisher'); ?>
			</form>
		</div>
		<?php
	}
}
