<?php
/**
 * Settings > microSlider.
 *
 * Variables are prepared in Microslider_Admin::microslider_options().
 *
 * @package Microslider
 *
 * @var array[]     $microslider_list     All sliders.
 * @var string[]    $microslider_links    Slider ID => URL of its settings.
 * @var int         $microslider_active   ID of the slider being edited, 0 when there are none.
 * @var array|false $microslider_settings Settings of that slider.
 * @var array[]     $microslider_images   Images of that slider.
 * @var string      $microslider_name     Name of that slider.
 * @var array|false $microslider_notice   array( text, type ) or false.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap microslider_wrap">

	<h1><?php esc_html_e( 'microSlider Settings', 'microslider' ); ?></h1>

	<?php if ( $microslider_notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $microslider_notice[1] ); ?> is-dismissible">
			<p><strong><?php echo esc_html( $microslider_notice[0] ); ?></strong></p>
		</div>
	<?php endif; ?>

	<div class="microslider_columns">

		<!-- List of sliders -->

		<div class="microslider_left">
			<?php if ( $microslider_list ) : ?>
				<ul class="microslider_list">
					<?php foreach ( $microslider_list as $microslider_item ) : ?>
						<li>
							<a
								class="<?php echo $microslider_item['slider_id'] === $microslider_active ? 'msactive' : ''; ?>"
								href="<?php echo esc_url( $microslider_links[ $microslider_item['slider_id'] ] ); ?>"
								<?php echo $microslider_item['slider_id'] === $microslider_active ? 'aria-current="page"' : ''; ?>
							><?php echo esc_html( $microslider_item['slider_name'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<form action="" method="post" class="microslider_add_new<?php echo $microslider_list ? '' : ' microslider_add_new_open'; ?>" id="microslider_add_new_form">
				<?php wp_nonce_field( 'microslider-new-nonce' ); ?>
				<label for="microslider_new"><?php esc_html_e( 'Enter name of the new slider:', 'microslider' ); ?></label>
				<input type="text" name="microslider_new" id="microslider_new" class="regular-text" required />
				<input type="submit" class="button button-primary" name="submit_new_slider" value="<?php esc_attr_e( 'Add', 'microslider' ); ?>" />
			</form>

			<?php if ( $microslider_list ) : ?>
				<button type="button" id="microslider_add_new_button" class="button microslider_add_new_button" aria-expanded="false" aria-controls="microslider_add_new_form">
					<?php esc_html_e( 'Add new slider', 'microslider' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<!-- Settings of the selected slider -->

		<div class="microslider_right">

			<?php if ( ! $microslider_settings ) : ?>

				<p class="microslider_empty"><?php esc_html_e( 'You have no sliders yet. Enter a name on the left to create your first one.', 'microslider' ); ?></p>

			<?php else : ?>

				<div class="microslider_shortcode">
					<label for="microslider_shortcode_field"><?php esc_html_e( 'Slider shortcode:', 'microslider' ); ?></label>
					<input type="text" class="microslider_shortcode_field code" id="microslider_shortcode_field" value="<?php echo esc_attr( '[microslider id="' . $microslider_active . '"]' ); ?>" readonly />
					<button type="button" id="microslider_clipboard" class="button"><?php esc_html_e( 'Copy to clipboard', 'microslider' ); ?></button>
					<span id="microslider_clipboard_status" class="microslider_clipboard_status" aria-live="polite"></span>
					<p class="description"><?php esc_html_e( 'Paste the shortcode into a post or page, or add the microSlider block in the block editor.', 'microslider' ); ?></p>
				</div>

				<hr />

				<form action="" method="post" class="microslider_settings">
					<?php wp_nonce_field( 'microslider-admin-nonce' ); ?>
					<input type="hidden" name="microslider_edit_id" value="<?php echo esc_attr( $microslider_active ); ?>" />

					<h2><?php esc_html_e( 'Images', 'microslider' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Add or remove images from your slider. Drag images to change their order.', 'microslider' ); ?></p>

					<ul id="microslider_sliders_preview" class="microslider_sliders_preview">
						<?php foreach ( $microslider_images as $microslider_image ) : ?>
							<?php
							$microslider_thumb = $microslider_image['id'] ? wp_get_attachment_image_url( $microslider_image['id'], 'medium' ) : '';
							$microslider_thumb = $microslider_thumb ? $microslider_thumb : $microslider_image['url'];
							?>
							<li class="microslider_upload">
								<img class="microslider_upload_image" src="<?php echo esc_url( $microslider_thumb ); ?>" alt="" />
								<input type="hidden" name="microslider_image_id[]" value="<?php echo esc_attr( $microslider_image['id'] ); ?>" />
								<input type="hidden" name="microslider_image_url[]" value="<?php echo esc_url( $microslider_image['url'] ); ?>" />
								<button type="button" class="microslider_image_remove" aria-label="<?php esc_attr_e( 'Remove image', 'microslider' ); ?>">
									<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>

					<p>
						<button type="button" id="microslider_upload" class="button button-hero microslider_upload_button"><?php esc_html_e( 'Add Images', 'microslider' ); ?></button>
					</p>

					<hr />

					<h2><?php esc_html_e( 'Options', 'microslider' ); ?></h2>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="microslider_name"><?php esc_html_e( 'Slider name', 'microslider' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" name="microslider_name" id="microslider_name" value="<?php echo esc_attr( $microslider_name ); ?>" />
								<p class="description"><?php esc_html_e( 'Only used here, to tell your sliders apart.', 'microslider' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="microslider_auto"><?php esc_html_e( 'Autoplay speed', 'microslider' ); ?></label></th>
							<td>
								<input type="number" class="small-text" min="0" step="100" name="microslider_auto" id="microslider_auto" value="<?php echo esc_attr( $microslider_settings['microslider_auto'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Set speed in milliseconds or set to 0 to turn it off', 'microslider' ); ?></p>
							</td>
						</tr>
						<?php
						$microslider_checkboxes = array(
							'microslider_height'     => array(
								__( 'Adaptive height', 'microslider' ),
								__( 'If checked, slider container height will adapt to a height of each slide, otherwise height of slider container will be fixed to a height of the highest slide', 'microslider' ),
							),
							'microslider_fullscreen' => array(
								__( 'Fullscreen button', 'microslider' ),
								__( 'If checked, fullscreen button will be displayed', 'microslider' ),
							),
							'microslider_fade'       => array(
								__( 'Fade effect', 'microslider' ),
								__( 'Turn fade transition effect on or off', 'microslider' ),
							),
							'microslider_dots'       => array(
								__( 'Navigation dots', 'microslider' ),
								__( 'If checked, navigation dots on slider will be displayed', 'microslider' ),
							),
							'microslider_arrows'     => array(
								__( 'Navigation arrows', 'microslider' ),
								__( 'If checked, left and right navigation arrow will be displayed', 'microslider' ),
							),
						);
						?>
						<?php foreach ( $microslider_checkboxes as $microslider_key => $microslider_texts ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $microslider_texts[0] ); ?></th>
								<td>
									<label for="<?php echo esc_attr( $microslider_key ); ?>">
										<input type="checkbox" name="<?php echo esc_attr( $microslider_key ); ?>" id="<?php echo esc_attr( $microslider_key ); ?>" value="yes" <?php checked( $microslider_settings[ $microslider_key ], 'yes' ); ?> />
										<?php echo esc_html( $microslider_texts[1] ); ?>
									</label>
								</td>
							</tr>
						<?php endforeach; ?>
						<tr>
							<th scope="row"><label for="microslider_group"><?php esc_html_e( 'Group slides', 'microslider' ); ?></label></th>
							<td>
								<input type="number" class="small-text" min="0" max="50" step="1" name="microslider_group" id="microslider_group" value="<?php echo esc_attr( $microslider_settings['microslider_group'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Make group of 2 or more slides to move together. Set 0 to show one slide at a time, or 2 and more to show multiple slides grouped', 'microslider' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="microslider_width"><?php esc_html_e( 'Width of the single slider', 'microslider' ); ?></label></th>
							<td>
								<select name="microslider_width" id="microslider_width">
									<?php foreach ( Microslider_Sliders::widths() as $microslider_width ) : ?>
										<option value="<?php echo esc_attr( $microslider_width ); ?>" <?php selected( (int) $microslider_settings['microslider_width'], $microslider_width ); ?>><?php echo esc_html( $microslider_width . '%' ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Width of a single slider image', 'microslider' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="microslider_align"><?php esc_html_e( 'Slide alignment', 'microslider' ); ?></label></th>
							<td>
								<?php
								$microslider_alignments = array(
									'left'   => __( 'Left', 'microslider' ),
									'center' => __( 'Center', 'microslider' ),
									'right'  => __( 'Right', 'microslider' ),
								);
								?>
								<select name="microslider_align" id="microslider_align">
									<?php foreach ( $microslider_alignments as $microslider_value => $microslider_label ) : ?>
										<option value="<?php echo esc_attr( $microslider_value ); ?>" <?php selected( $microslider_settings['microslider_align'], $microslider_value ); ?>><?php echo esc_html( $microslider_label ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Where the selected slide sits when slides are narrower than the slider. Sliders made before version 1.0.7 use Right.', 'microslider' ); ?></p>
							</td>
						</tr>
					</table>

					<p class="submit">
						<input type="submit" class="button button-primary microslider_submit" name="submit_microslider_data" value="<?php esc_attr_e( 'Save changes', 'microslider' ); ?>" />
					</p>
				</form>

				<form action="" method="post" class="microslider_delete_form" id="microslider_delete_form">
					<?php wp_nonce_field( 'microslider-delete-nonce' ); ?>
					<input type="hidden" name="microslider_edit_id" value="<?php echo esc_attr( $microslider_active ); ?>" />
					<input type="submit" class="button button-link-delete microslider_delete" name="delete_microslider" value="<?php esc_attr_e( 'Delete slider', 'microslider' ); ?>" />
				</form>

			<?php endif; ?>

		</div>
	</div>
</div>
