<?php
/**
 * Built-in WordPress user profile local avatar selection, square cropping, and cleanup.
 * Loaded only in wp-admin and completely inactive when a third-party avatar plugin is detected.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'snowlight_has_external_avatar_plugin' ) ) {
	require_once get_template_directory() . '/inc/avatars.php';
}

/**
 * Parses a non-negative integer bounded by an upper limit.
 *
 * @param mixed $value Candidate integer value.
 * @param int   $min   Inclusive lower bound.
 * @param int   $max   Inclusive upper bound.
 * @return int|null
 */
function snowlight_avatar_parse_bounded_int( $value, int $min, int $max ): ?int {
	if ( is_int( $value ) ) {
		$num = $value;
	} elseif ( is_string( $value ) && 1 === preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $value ) ) {
		$num = (int) $value;
	} else {
		return null;
	}

	if ( $num < $min || $num > $max ) {
		return null;
	}

	return $num;
}

/**
 * Validates and computes exact square crop bounds against the real source image dimensions.
 *
 * @param int        $orig_w Image width in pixels.
 * @param int        $orig_h Image height in pixels.
 * @param array|null $crop   Optional requested crop array (`x`, `y`, `width`, `height`).
 * @return array{x:int,y:int,side:int,dst:int}|WP_Error
 */
function snowlight_avatar_validate_crop_box( int $orig_w, int $orig_h, ?array $crop = null ) {
	if ( $orig_w < 1 || $orig_h < 1 || $orig_w > 16000 || $orig_h > 16000 ) {
		return new WP_Error( 'snowlight_avatar_invalid_dimensions', __( '图片尺寸无效或超出允许范围。', 'snowlight' ) );
	}

	if ( null === $crop ) {
		$side = min( $orig_w, $orig_h );
		$x    = (int) floor( ( $orig_w - $side ) / 2 );
		$y    = (int) floor( ( $orig_h - $side ) / 2 );
		return array(
			'x'    => $x,
			'y'    => $y,
			'side' => $side,
			'dst'  => min( 512, $side ),
		);
	}

	$x = snowlight_avatar_parse_bounded_int( $crop['x'] ?? null, 0, $orig_w - 1 );
	$y = snowlight_avatar_parse_bounded_int( $crop['y'] ?? null, 0, $orig_h - 1 );
	$w = snowlight_avatar_parse_bounded_int( $crop['width'] ?? null, 1, $orig_w );
	$h = snowlight_avatar_parse_bounded_int( $crop['height'] ?? null, 1, $orig_h );

	if ( null === $x || null === $y || null === $w || null === $h ) {
		return new WP_Error( 'snowlight_avatar_invalid_crop', __( '裁剪区域参数无效。', 'snowlight' ) );
	}

	if ( $x + $w > $orig_w || $y + $h > $orig_h ) {
		return new WP_Error( 'snowlight_avatar_crop_out_of_bounds', __( '裁剪区域超出原图边界。', 'snowlight' ) );
	}

	if ( abs( $w - $h ) > 2 ) {
		return new WP_Error( 'snowlight_avatar_crop_not_square', __( '头像裁剪区域必须为正方形。', 'snowlight' ) );
	}

	$side = min( $w, $h, $orig_w - $x, $orig_h - $y );
	if ( $side < 1 ) {
		return new WP_Error( 'snowlight_avatar_invalid_crop', __( '裁剪区域参数无效。', 'snowlight' ) );
	}

	return array(
		'x'    => $x,
		'y'    => $y,
		'side' => $side,
		'dst'  => min( 512, $side ),
	);
}

/** Explain missing local media only after confirming the requested attachment is readable. */
function snowlight_avatar_source_error( int $source_id ): WP_Error {
	$post = get_post( $source_id );
	if ( $post instanceof WP_Post && 'attachment' === $post->post_type
		&& in_array( $post->post_status, array( 'inherit', 'publish' ), true )
		&& '' === $post->post_password && current_user_can( 'read_post', $source_id ) ) {
		$parent = $post->post_parent > 0 ? get_post( $post->post_parent ) : null;
		if ( ! $post->post_parent || ( $parent instanceof WP_Post && 'publish' === $parent->post_status && '' === $parent->post_password && is_post_type_viewable( $parent->post_type ) ) ) {
			$file = get_attached_file( $source_id, true );
			if ( ! is_string( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) {
				return new WP_Error( 'snowlight_avatar_unreadable_source', __( '所选媒体没有可读取的站内原图。请先将原图上传到本站媒体库再裁剪，原头像不会更改。', 'snowlight' ) );
			}
		}
	}
	return new WP_Error( 'snowlight_avatar_invalid_source', __( '所选文件不是有效的本地位图图片（不支持 SVG 或外链）。', 'snowlight' ) );
}

/**
 * Generates an independent square derived attachment using WordPress's native image editor.
 * Never mutates or deletes the original source attachment.
 *
 * @param int        $source_id      Validated source attachment ID.
 * @param int        $target_user_id User ID who owns the derived avatar.
 * @param array|null $crop           Optional square crop rectangle (`x`, `y`, `width`, `height`).
 * @return array{attachment_id:int,url:string,derived:bool}|WP_Error
 */
function snowlight_create_derived_square_avatar( int $source_id, int $target_user_id, ?array $crop = null ) {
	if ( $target_user_id <= 0 ) {
		return new WP_Error( 'snowlight_avatar_invalid_user', __( '目标用户无效。', 'snowlight' ) );
	}

	$valid_source = snowlight_validate_local_avatar_attachment( $source_id, true );
	if ( $valid_source <= 0 ) {
		return snowlight_avatar_source_error( $source_id );
	}

	$source_file = get_attached_file( $valid_source, true );
	if ( ! is_string( $source_file ) || ! snowlight_validate_local_avatar_file( $source_file ) ) {
		return new WP_Error( 'snowlight_avatar_unreadable_source', __( '无法读取所选媒体文件。', 'snowlight' ) );
	}

	$size_info = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $source_file ) : @getimagesize( $source_file );
	if ( ! is_array( $size_info ) || empty( $size_info[0] ) || empty( $size_info[1] ) ) {
		$meta = wp_get_attachment_metadata( $valid_source );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$size_info = array( (int) $meta['width'], (int) $meta['height'] );
		} else {
			return new WP_Error( 'snowlight_avatar_invalid_dimensions', __( '图片尺寸无效或超出允许范围。', 'snowlight' ) );
		}
	}

	$orig_w = (int) $size_info[0];
	$orig_h = (int) $size_info[1];
	$box    = snowlight_avatar_validate_crop_box( $orig_w, $orig_h, $crop );
	if ( is_wp_error( $box ) ) {
		return $box;
	}

	$editor = wp_get_image_editor( $source_file );
	if ( is_wp_error( $editor ) ) {
		return new WP_Error( 'snowlight_avatar_editor_unavailable', __( '当前服务器图像编辑器无法处理该图片。', 'snowlight' ) );
	}

	$cropped = $editor->crop( $box['x'], $box['y'], $box['side'], $box['side'], $box['dst'], $box['dst'], false );
	if ( is_wp_error( $cropped ) ) {
		return new WP_Error( 'snowlight_avatar_crop_failed', __( '方形裁剪失败，请重试或更换图片。', 'snowlight' ) );
	}

	$uploads = wp_upload_dir();
	if ( ! is_array( $uploads ) || ! empty( $uploads['error'] ) || empty( $uploads['path'] ) || empty( $uploads['url'] ) ) {
		return new WP_Error( 'snowlight_avatar_upload_dir', __( '无法写入站点媒体目录。', 'snowlight' ) );
	}

	$ext = strtolower( (string) pathinfo( $source_file, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'avif' ), true ) ) {
		$ext = 'png';
	}

	$rand      = function_exists( 'wp_generate_password' ) ? strtolower( wp_generate_password( 10, false, false ) ) : bin2hex( random_bytes( 5 ) );
	$filename  = wp_unique_filename( $uploads['path'], 'snowlight-avatar-' . $target_user_id . '-' . $rand . '.' . $ext );
	$dest_path = trailingslashit( $uploads['path'] ) . $filename;

	$saved = $editor->save( $dest_path );
	if ( is_wp_error( $saved ) || ! is_array( $saved ) || empty( $saved['path'] ) ) {
		return new WP_Error( 'snowlight_avatar_save_failed', __( '保存裁剪后的头像失败。', 'snowlight' ) );
	}

	$saved_path = (string) $saved['path'];
	if ( ! snowlight_validate_local_avatar_file( $saved_path ) ) {
		@unlink( $saved_path );
		return new WP_Error( 'snowlight_avatar_invalid_output', __( '生成的头像文件未通过安全校验。', 'snowlight' ) );
	}

	$saved_mime = isset( $saved['mime-type'] ) && is_string( $saved['mime-type'] ) ? $saved['mime-type'] : '';
	if ( ! in_array( $saved_mime, array_values( snowlight_avatar_allowed_mimes() ), true ) ) {
		$checked    = wp_check_filetype_and_ext( $saved_path, wp_basename( $saved_path ), snowlight_avatar_allowed_mimes() );
		$saved_mime = is_array( $checked ) && ! empty( $checked['type'] ) ? (string) $checked['type'] : '';
	}
	if ( ! in_array( $saved_mime, array_values( snowlight_avatar_allowed_mimes() ), true ) ) {
		@unlink( $saved_path );
		return new WP_Error( 'snowlight_avatar_invalid_output', __( '生成的头像文件未通过安全校验。', 'snowlight' ) );
	}

	$saved_url = snowlight_avatar_local_file_url( $saved_path );
	if ( '' === $saved_url ) {
		@unlink( $saved_path );
		return new WP_Error( 'snowlight_avatar_invalid_output', __( '生成的头像文件未通过安全校验。', 'snowlight' ) );
	}
	$attachment_id = wp_insert_attachment(
		array(
			'guid'           => $saved_url,
			'post_mime_type' => $saved_mime,
			'post_title'     => sprintf(
				/* translators: %d: WordPress user ID. */
				__( '用户 #%d 的站内头像', 'snowlight' ),
				$target_user_id
			),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'post_author'    => get_current_user_id() ?: $target_user_id,
		),
		$saved_path,
		0,
		true
	);

	if ( is_wp_error( $attachment_id ) || ! is_int( $attachment_id ) || $attachment_id <= 0 ) {
		@unlink( $saved_path );
		return new WP_Error( 'snowlight_avatar_insert_failed', __( '无法将裁剪后的头像注册到媒体库。', 'snowlight' ) );
	}

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) && defined( 'ABSPATH' ) ) {
		$img_inc = ABSPATH . 'wp-admin/includes/image.php';
		if ( is_readable( $img_inc ) ) {
			require_once $img_inc;
		}
	}
	if ( function_exists( 'wp_generate_attachment_metadata' ) ) {
		$metadata = wp_generate_attachment_metadata( $attachment_id, $saved_path );
		if ( is_array( $metadata ) ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}
	}

	update_post_meta( $attachment_id, SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META, $target_user_id );
	update_post_meta( $attachment_id, SNOWLIGHT_LOCAL_AVATAR_SOURCE_ID_META, $valid_source );

	$preview_url = snowlight_avatar_attachment_local_url( $attachment_id, array( 'thumbnail', 'medium', 'full' ) );
	if ( '' === $preview_url ) {
		wp_delete_attachment( $attachment_id, true );
		return new WP_Error( 'snowlight_avatar_unreadable_source', __( '所选媒体没有可读取的站内原图。请先将原图上传到本站媒体库再裁剪，原头像不会更改。', 'snowlight' ) );
	}
	return array(
		'attachment_id' => $attachment_id,
		'url'           => $preview_url,
		'derived'       => true,
	);
}

/**
 * Deletes an old SnowLight-derived avatar attachment ONLY when it was explicitly derived
 * by SnowLight for this exact user and is not referenced by any other user.
 * Never deletes original user-uploaded media library attachments.
 *
 * @param int $old_attachment_id  Candidate attachment ID to clean up.
 * @param int $target_user_id     Owner user ID.
 * @param int $keep_attachment_id Currently active attachment ID that must be preserved.
 * @return bool True if deleted, false otherwise.
 */
function snowlight_maybe_delete_derived_avatar( int $old_attachment_id, int $target_user_id, int $keep_attachment_id = 0 ): bool {
	if ( $old_attachment_id <= 0 || $target_user_id <= 0 || $old_attachment_id === $keep_attachment_id ) {
		return false;
	}

	$post = get_post( $old_attachment_id );
	if ( ! ( $post instanceof WP_Post ) || 'attachment' !== $post->post_type ) {
		return false;
	}

	$derived_for = (int) get_post_meta( $old_attachment_id, SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META, true );
	if ( $derived_for !== $target_user_id ) {
		return false;
	}

	if ( function_exists( 'get_users' ) ) {
		$other_users = get_users(
			array(
				'meta_key'   => SNOWLIGHT_LOCAL_AVATAR_META_KEY,
				'meta_value' => (string) $old_attachment_id,
				'exclude'    => array( $target_user_id ),
				'fields'     => 'ID',
				'number'     => 1,
			)
		);
		if ( is_array( $other_users ) && ! empty( $other_users ) ) {
			return false;
		}
	}

	return false !== wp_delete_attachment( $old_attachment_id, true );
}

/**
 * Renders the optional SnowLight local avatar UI on WordPress user profile pages.
 * Skipped completely when an external avatar plugin is active or user lacks edit_user capability.
 *
 * @param WP_User $user Target user being edited.
 */
function snowlight_render_user_avatar_profile_section( $user ): void {
	if ( ! ( $user instanceof WP_User ) || snowlight_has_external_avatar_plugin() ) {
		return;
	}

	$target_user_id = (int) $user->ID;
	if ( $target_user_id <= 0 || ! current_user_can( 'edit_user', $target_user_id ) ) {
		return;
	}

	$can_upload    = current_user_can( 'upload_files' );
	$attachment_id = snowlight_get_local_user_avatar_id( $target_user_id );
	$preview_url   = $attachment_id > 0 ? snowlight_get_local_user_avatar_url( $target_user_id, 128 ) : '';
	$display_name  = '' !== trim( (string) $user->display_name ) ? trim( (string) $user->display_name ) : (string) $user->user_login;
	$initial       = '' !== $display_name
		? ( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $display_name, 0, 1, 'UTF-8' ), 'UTF-8' ) : strtoupper( substr( $display_name, 0, 1 ) ) )
		: '?';
	?>
	<h2><?php esc_html_e( '站内头像（SnowLight）', 'snowlight' ); ?></h2>
	<table class="form-table sl-profile-avatar-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( '本地头像', 'snowlight' ); ?></th>
			<td>
				<div
					class="sl-profile-avatar"
					data-sl-profile-avatar
					data-user-id="<?php echo esc_attr( (string) $target_user_id ); ?>"
					data-crop-nonce="<?php echo esc_attr( $can_upload ? wp_create_nonce( 'snowlight_user_avatar_crop_' . $target_user_id ) : '' ); ?>"
					data-can-upload="<?php echo $can_upload ? '1' : '0'; ?>"
				>
					<?php wp_nonce_field( 'snowlight_user_avatar_save_' . $target_user_id, 'snowlight_user_avatar_nonce' ); ?>
					<input type="hidden" name="snowlight_local_avatar_id" value="<?php echo esc_attr( (string) $attachment_id ); ?>" data-sl-avatar-id>
					<input type="hidden" name="snowlight_local_avatar_pending_id" value="0" data-sl-avatar-pending>
					<input type="hidden" name="snowlight_local_avatar_action" value="keep" data-sl-avatar-action>

					<div class="sl-profile-avatar__row">
						<div class="sl-profile-avatar__preview" data-sl-avatar-preview aria-live="polite">
							<span class="sl-profile-avatar__initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
							<?php if ( '' !== $preview_url ) : ?>
								<img src="<?php echo esc_url( $preview_url ); ?>" alt="" width="96" height="96" data-sl-avatar-img>
							<?php endif; ?>
						</div>
						<div class="sl-profile-avatar__controls">
							<div class="sl-profile-avatar__buttons">
								<?php if ( $can_upload ) : ?>
									<button type="button" class="button" data-sl-avatar-choose>
										<?php echo $attachment_id > 0 ? esc_html__( '重新选择头像', 'snowlight' ) : esc_html__( '选择或上传头像', 'snowlight' ); ?>
									</button>
								<?php endif; ?>
								<button type="button" class="button" data-sl-avatar-remove<?php echo $attachment_id <= 0 ? ' hidden' : ''; ?>>
									<?php esc_html_e( '移除头像', 'snowlight' ); ?>
								</button>
							</div>
							<p class="description">
								<?php
								if ( $can_upload ) {
									esc_html_e( '从 WordPress 媒体库选择或上传本地图片（支持 JPG、PNG、WebP、GIF、AVIF，不支持 SVG），并进行方形裁剪。裁剪后生成独立方形附件，不会修改原图。若站点后续启用专用头像插件，主题将自动让位于插件。', 'snowlight' );
								} else {
									esc_html_e( '当前账号没有上传媒体文件的权限，无法选择或上传站内头像；如已由管理员设置头像，可点击移除恢复默认头像。', 'snowlight' );
								}
								?>
							</p>
							<p class="sl-profile-avatar__status" data-sl-avatar-status role="status" aria-live="polite" hidden></p>
							<p class="sl-profile-avatar__error" data-sl-avatar-error role="alert" hidden></p>
						</div>
					</div>

					<?php if ( $can_upload ) : ?>
						<div class="sl-profile-cropper" data-sl-cropper hidden>
							<p class="sl-profile-cropper__title"><?php esc_html_e( '调整方形头像裁剪区域', 'snowlight' ); ?></p>
							<div class="sl-profile-cropper__workspace">
								<div class="sl-profile-cropper__stage" data-sl-crop-stage tabindex="0" aria-label="<?php esc_attr_e( '拖动调整方形裁剪区域', 'snowlight' ); ?>">
									<img alt="" data-sl-crop-source draggable="false">
									<div class="sl-profile-cropper__box" data-sl-crop-box></div>
								</div>
								<div class="sl-profile-cropper__sidebar">
									<canvas class="sl-profile-cropper__preview" width="96" height="96" data-sl-crop-canvas aria-hidden="true"></canvas>
									<label class="sl-profile-cropper__slider">
										<span><?php esc_html_e( '选区大小', 'snowlight' ); ?></span>
										<input type="range" min="20" max="100" value="100" data-sl-crop-scale>
									</label>
									<label class="sl-profile-cropper__slider">
										<span><?php esc_html_e( '水平位置', 'snowlight' ); ?></span>
										<input type="range" min="0" max="100" value="50" data-sl-crop-x>
									</label>
									<label class="sl-profile-cropper__slider">
										<span><?php esc_html_e( '垂直位置', 'snowlight' ); ?></span>
										<input type="range" min="0" max="100" value="50" data-sl-crop-y>
									</label>
									<div class="sl-profile-cropper__actions">
										<button type="button" class="button button-primary" data-sl-crop-apply><?php esc_html_e( '应用方形裁剪', 'snowlight' ); ?></button>
										<button type="button" class="button" data-sl-crop-cancel><?php esc_html_e( '取消裁剪', 'snowlight' ); ?></button>
									</div>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'snowlight_render_user_avatar_profile_section', 20 );
add_action( 'edit_user_profile', 'snowlight_render_user_avatar_profile_section', 20 );

/**
 * Enqueues profile avatar media/cropping assets strictly on profile.php and user-edit.php,
 * and never on the frontend or when an external avatar plugin is active.
 *
 * @param string $hook Current admin screen hook suffix.
 */
function snowlight_enqueue_user_avatar_admin_assets( $hook ): void {
	if ( ! in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
		return;
	}
	if ( snowlight_has_external_avatar_plugin() ) {
		return;
	}

	$target_user_id = 'profile.php' === $hook
		? get_current_user_id()
		: ( isset( $_GET['user_id'] ) ? snowlight_parse_positive_int( wp_unslash( $_GET['user_id'] ) ) : 0 );
	if ( $target_user_id <= 0 || ! current_user_can( 'edit_user', $target_user_id ) ) {
		return;
	}

	$css = 'assets/css/admin-profile-avatar.css';
	$js  = 'assets/js/admin-profile-avatar.js';
	wp_enqueue_style(
		'snowlight-profile-avatar-admin',
		get_template_directory_uri() . '/' . $css,
		array(),
		snowlight_asset_version( get_template_directory() . '/' . $css, '1.0' )
	);

	if ( current_user_can( 'upload_files' ) ) {
		wp_enqueue_media();
	}

	wp_enqueue_script(
		'snowlight-profile-avatar-admin',
		get_template_directory_uri() . '/' . $js,
		array(),
		snowlight_asset_version( get_template_directory() . '/' . $js, '1.0' ),
		true
	);

	wp_localize_script(
		'snowlight-profile-avatar-admin',
		'snowlightProfileAvatar',
		array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'chooseTitle'   => __( '选择站内头像', 'snowlight' ),
			'chooseButton'  => __( '选择并裁剪', 'snowlight' ),
			'chooseLabel'   => __( '选择或上传头像', 'snowlight' ),
			'reselectLabel' => __( '重新选择头像', 'snowlight' ),
			'cropping'      => __( '正在生成方形头像…', 'snowlight' ),
			'cropReady'     => __( '方形头像已生成，请点击页面底部的“更新个人资料”保存更改。', 'snowlight' ),
			'removed'       => __( '头像已标记为移除，请点击页面底部的“更新个人资料”生效。', 'snowlight' ),
			'invalidMime'   => __( '仅支持本地 JPG、PNG、WebP、GIF 或 AVIF 图片，不支持 SVG。', 'snowlight' ),
			'cropFailed'    => __( '头像裁剪失败，请稍后重试。', 'snowlight' ),
			'allowedMimes'  => array_values( snowlight_avatar_allowed_mimes() ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'snowlight_enqueue_user_avatar_admin_assets' );

/**
 * AJAX handler for server-side square cropping of a selected Media Library attachment.
 * Enforces POST, bound nonce, edit_user, upload_files, read_post, raster MIME, and crop bounds.
 */
function snowlight_ajax_crop_user_avatar(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_send_json_error( array( 'message' => __( '请求方式无效。', 'snowlight' ) ), 405 );
	}

	if ( snowlight_has_external_avatar_plugin() ) {
		wp_send_json_error( array( 'message' => __( '当前站点已由头像插件接管头像管理。', 'snowlight' ) ), 403 );
	}

	$target_user_id = isset( $_POST['user_id'] ) ? snowlight_parse_positive_int( wp_unslash( $_POST['user_id'] ) ) : 0;
	if ( $target_user_id <= 0 || ! get_userdata( $target_user_id ) ) {
		wp_send_json_error( array( 'message' => __( '目标用户无效。', 'snowlight' ) ), 400 );
	}

	$nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? wp_unslash( $_POST['nonce'] ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'snowlight_user_avatar_crop_' . $target_user_id ) ) {
		wp_send_json_error( array( 'message' => __( '安全校验失败，请刷新页面后重试。', 'snowlight' ) ), 403 );
	}

	if ( ! current_user_can( 'edit_user', $target_user_id ) || ! current_user_can( 'upload_files' ) ) {
		wp_send_json_error( array( 'message' => __( '您没有权限为此用户上传或裁剪头像。', 'snowlight' ) ), 403 );
	}

	$attachment_id = isset( $_POST['attachment_id'] ) ? snowlight_parse_positive_int( wp_unslash( $_POST['attachment_id'] ) ) : 0;
	if ( $attachment_id <= 0 ) {
		wp_send_json_error( array( 'message' => __( '所选媒体附件无效。', 'snowlight' ) ), 400 );
	}

	if ( isset( $_POST['preview_only'] ) && '1' === $_POST['preview_only'] ) {
		$valid = snowlight_validate_local_avatar_attachment( $attachment_id, true );
		if ( ! $valid ) {
			wp_send_json_error( array( 'message' => snowlight_avatar_source_error( $attachment_id )->get_error_message() ), 400 );
		}
		$file = get_attached_file( $valid, true );
		$url = snowlight_avatar_attachment_local_url( $valid );
		$dimensions = is_string( $file ) ? wp_getimagesize( $file ) : false;
		if ( '' === $url || ! is_array( $dimensions ) ) {
			wp_send_json_error( array( 'message' => __( '所选文件不是有效的本地位图图片（不支持 SVG 或外链）。', 'snowlight' ) ), 400 );
		}
		wp_send_json_success( array( 'attachment_id' => $valid, 'url' => $url, 'width' => (int) $dimensions[0], 'height' => (int) $dimensions[1] ) );
	}

	$crop = array(
		'x'      => isset( $_POST['crop_x'] ) ? wp_unslash( $_POST['crop_x'] ) : null,
		'y'      => isset( $_POST['crop_y'] ) ? wp_unslash( $_POST['crop_y'] ) : null,
		'width'  => isset( $_POST['crop_width'] ) ? wp_unslash( $_POST['crop_width'] ) : null,
		'height' => isset( $_POST['crop_height'] ) ? wp_unslash( $_POST['crop_height'] ) : null,
	);

	$result = snowlight_create_derived_square_avatar( $attachment_id, $target_user_id, $crop );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}

	// Clean up an earlier unsaved cropped draft from the same editing session if provided.
	$discard_pending = isset( $_POST['previous_pending_id'] ) ? snowlight_parse_positive_int( wp_unslash( $_POST['previous_pending_id'] ) ) : 0;
	$saved_id        = snowlight_get_local_user_avatar_id( $target_user_id );
	if ( $discard_pending > 0 && $discard_pending !== $saved_id && $discard_pending !== $result['attachment_id'] ) {
		snowlight_maybe_delete_derived_avatar( $discard_pending, $target_user_id, $result['attachment_id'] );
	}

	wp_send_json_success(
		array(
			'attachment_id' => $result['attachment_id'],
			'url'           => $result['url'],
		)
	);
}
add_action( 'wp_ajax_snowlight_crop_user_avatar', 'snowlight_ajax_crop_user_avatar' );

/**
 * Persists or removes a user's SnowLight local avatar meta on WordPress profile update.
 * Enforces capability checks, bound nonce, raster validation, and derived-only cleanup.
 *
 * @param int $user_id Target user ID.
 * @return bool True when handled cleanly, false when skipped/rejected.
 */
function snowlight_save_user_avatar_profile( $user_id ): bool {
	$target_user_id = snowlight_parse_positive_int( $user_id );
	if ( $target_user_id <= 0 || snowlight_has_external_avatar_plugin() ) {
		return false;
	}

	if ( ! current_user_can( 'edit_user', $target_user_id ) ) {
		return false;
	}

	if ( ! isset( $_POST['snowlight_user_avatar_nonce'] ) || ! is_string( $_POST['snowlight_user_avatar_nonce'] ) ) {
		return false;
	}
	$nonce = wp_unslash( $_POST['snowlight_user_avatar_nonce'] );
	if ( ! wp_verify_nonce( $nonce, 'snowlight_user_avatar_save_' . $target_user_id ) ) {
		return false;
	}

	$previous_id = (int) get_user_meta( $target_user_id, SNOWLIGHT_LOCAL_AVATAR_META_KEY, true );
	$raw_action  = isset( $_POST['snowlight_local_avatar_action'] ) && is_string( $_POST['snowlight_local_avatar_action'] )
		? sanitize_key( wp_unslash( $_POST['snowlight_local_avatar_action'] ) )
		: 'keep';
	$raw_id      = isset( $_POST['snowlight_local_avatar_id'] ) ? wp_unslash( $_POST['snowlight_local_avatar_id'] ) : '';
	$pending_id  = isset( $_POST['snowlight_local_avatar_pending_id'] ) ? snowlight_parse_positive_int( wp_unslash( $_POST['snowlight_local_avatar_pending_id'] ) ) : 0;

	if ( 'remove' === $raw_action || '0' === (string) $raw_id || 0 === $raw_id ) {
		delete_user_meta( $target_user_id, SNOWLIGHT_LOCAL_AVATAR_META_KEY );
		if ( $previous_id > 0 ) {
			snowlight_maybe_delete_derived_avatar( $previous_id, $target_user_id, 0 );
		}
		if ( $pending_id > 0 && $pending_id !== $previous_id ) {
			snowlight_maybe_delete_derived_avatar( $pending_id, $target_user_id, 0 );
		}
		return true;
	}

	$submitted_id = snowlight_parse_positive_int( $raw_id );
	if ( $submitted_id <= 0 ) {
		return false;
	}

	// Preserve an unchanged existing avatar even if the user lacks upload_files.
	if ( $submitted_id === $previous_id && 'keep' === $raw_action ) {
		if ( $pending_id > 0 && $pending_id !== $previous_id ) {
			snowlight_maybe_delete_derived_avatar( $pending_id, $target_user_id, $previous_id );
		}
		return true;
	}

	// Setting a new local avatar strictly requires upload_files capability.
	if ( ! current_user_can( 'upload_files' ) ) {
		return false;
	}

	$valid_id = snowlight_validate_local_avatar_attachment( $submitted_id, true );
	if ( $valid_id <= 0 ) {
		return false;
	}

	$final_id    = $valid_id;
	$derived_for = (int) get_post_meta( $valid_id, SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META, true );
	if ( $derived_for !== $target_user_id ) {
		// Create an independent square derived attachment without modifying the original upload.
		$derived = snowlight_create_derived_square_avatar( $valid_id, $target_user_id, null );
		if ( is_wp_error( $derived ) || empty( $derived['attachment_id'] ) ) {
			return false; // Preserve the existing avatar when a real crop cannot be completed.
		}
		$final_id = (int) $derived['attachment_id'];
	}

	update_user_meta( $target_user_id, SNOWLIGHT_LOCAL_AVATAR_META_KEY, $final_id );

	if ( $previous_id > 0 && $previous_id !== $final_id ) {
		snowlight_maybe_delete_derived_avatar( $previous_id, $target_user_id, $final_id );
	}
	if ( $pending_id > 0 && $pending_id !== $final_id && $pending_id !== $previous_id ) {
		snowlight_maybe_delete_derived_avatar( $pending_id, $target_user_id, $final_id );
	}

	return true;
}
add_action( 'personal_options_update', 'snowlight_save_user_avatar_profile', 20 );
add_action( 'edit_user_profile_update', 'snowlight_save_user_avatar_profile', 20 );
