<?php
/**
 * The template for displaying comments.
 *
 * @package Snowlight
 */

if ( post_password_required() ) {
	return;
}
?>

<section id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$snowlight_comment_count = get_comments_number();
			printf(
				esc_html(
					/* translators: %s: comment count number. */
					_nx(
						'%s 条评论',
						'%s 条评论',
						$snowlight_comment_count,
						'comments title',
						'snowlight'
					)
				),
				esc_html( number_format_i18n( $snowlight_comment_count ) )
			);
			?>
		</h2>

		<?php
		$snowlight_show_avatars    = (bool) get_option( 'show_avatars' ) && snowlight_sanitize_comment_device_checkbox( get_theme_mod( 'snowlight_comment_show_avatar', true ) );
		$snowlight_thread_comments = (bool) get_option( 'thread_comments' );
		$snowlight_max_depth       = $snowlight_thread_comments ? (int) get_option( 'thread_comments_depth' ) : -1;
		?>
		<ol class="comment-list<?php echo $snowlight_show_avatars ? ' sl-has-avatars' : ''; ?>">
			<?php
			$snowlight_post           = get_post();
			$snowlight_post_id        = ( $snowlight_post instanceof WP_Post ) ? (int) $snowlight_post->ID : 0;
			$snowlight_post_author_id = ( $snowlight_post instanceof WP_Post ) ? (int) $snowlight_post->post_author : 0;

			$snowlight_get_author_avatar_url = null;
			$snowlight_get_comment_avatar_url = null;
			if ( $snowlight_show_avatars ) {
				$snowlight_avatar_helper_path = get_template_directory() . '/inc/author-avatar.php';
				if ( is_readable( $snowlight_avatar_helper_path ) ) {
					$snowlight_avatar_helper_return = require $snowlight_avatar_helper_path;
					if ( ! is_callable( $snowlight_get_author_avatar_url ) && is_callable( $snowlight_avatar_helper_return ) ) {
						$snowlight_get_author_avatar_url = $snowlight_avatar_helper_return;
					}
				}
			}

			$snowlight_comments_by_id = array();
			global $wp_query;
			if ( isset( $wp_query->comments ) && is_array( $wp_query->comments ) ) {
				foreach ( $wp_query->comments as $visible_comment ) {
					if ( $visible_comment instanceof WP_Comment && '1' === (string) $visible_comment->comment_approved && (int) $visible_comment->comment_post_ID === $snowlight_post_id ) {
						$snowlight_comments_by_id[ (int) $visible_comment->comment_ID ] = $visible_comment;
					}
				}
			}

			// Prime only registered users in the already-fetched approved comment page.
			// The native walker needs these records for comment_class() even without avatars.
			if ( function_exists( 'cache_users' ) ) {
				$snowlight_comment_user_ids = array();
				foreach ( $snowlight_comments_by_id as $visible_comment ) {
					if ( ! in_array( (string) $visible_comment->comment_type, array( '', 'comment' ), true ) || (int) $visible_comment->user_id <= 0 ) {
						continue;
					}
					$snowlight_comment_user_ids[ (int) $visible_comment->user_id ] = (int) $visible_comment->user_id;
					if ( count( $snowlight_comment_user_ids ) >= 100 ) {
						break;
					}
				}
				if ( count( $snowlight_comment_user_ids ) > 1 ) {
					cache_users( array_values( $snowlight_comment_user_ids ) );
				}
			}

			$snowlight_author_meta_filter = static function ( $comment_author_link, $comment_author, $comment_id ) use ( $snowlight_post_id, $snowlight_post_author_id, $snowlight_comments_by_id ) {
				unset( $comment_author );

				if ( $snowlight_post_id <= 0 ) {
					return $comment_author_link;
				}

				$comment = get_comment( $comment_id );
				if ( ! ( $comment instanceof WP_Comment ) ) {
					return $comment_author_link;
				}

				$comment_type = (string) $comment->comment_type;
				if ( '' !== $comment_type && 'comment' !== $comment_type ) {
					return $comment_author_link;
				}

				if ( '1' !== (string) $comment->comment_approved ) {
					return $comment_author_link;
				}

				if ( (int) $comment->comment_post_ID !== $snowlight_post_id ) {
					return $comment_author_link;
				}

				$suffix          = '';
				$comment_user_id = (int) $comment->user_id;
				if ( $snowlight_post_author_id > 0 && $comment_user_id > 0 && $comment_user_id === $snowlight_post_author_id ) {
					$suffix .= ' <span class="comment-author-badge">' . esc_html__( '作者', 'snowlight' ) . '</span>';
				}

				$parent_id = (int) $comment->comment_parent;
				if ( isset( $snowlight_comments_by_id[ $parent_id ] ) ) {
					$parent = $snowlight_comments_by_id[ $parent_id ];
					if ( (int) $parent->comment_parent > 0 && in_array( (string) $parent->comment_type, array( '', 'comment' ), true ) ) {
						$target_name = trim( wp_strip_all_tags( (string) $parent->comment_author ) );
						if ( '' !== $target_name ) {
							$suffix .= ' <span class="sl-comment-reply-target">' . esc_html( sprintf( __( '回复 @%s：', 'snowlight' ), $target_name ) ) . '</span>';
						}
					}
				}

				if ( function_exists( 'snowlight_comment_device_items' ) && function_exists( 'snowlight_comment_device_icon' ) ) {
					$device_meta = snowlight_comment_device_items( $comment );
					if ( $device_meta ) {
						$suffix .= ' <span class="sl-comment-device-meta">';
						foreach ( $device_meta as $item ) {
							$suffix .= '<span class="sl-comment-device-item">' . snowlight_comment_device_icon( $item['icon'] ) . '<span>' . esc_html( $item['label'] ) . '</span></span>';
						}
						$suffix .= '</span>';
					}
				}

				return $comment_author_link . $suffix;
			};

			$snowlight_comment_avatar_filter = static function ( $avatar, $id_or_email, $size, $default_value, $alt, $args ) use ( $snowlight_show_avatars, $snowlight_post_id, $snowlight_get_author_avatar_url, $snowlight_get_comment_avatar_url ) {
				unset( $avatar, $default_value, $alt, $args );

				$avatar_size = (int) $size;
				if ( ! $snowlight_show_avatars || $avatar_size <= 0 ) {
					return '';
				}

				$user_id = 0;
				$is_approved_comment = $id_or_email instanceof WP_Comment && $snowlight_post_id > 0 && (int) $id_or_email->comment_post_ID === $snowlight_post_id && '1' === (string) $id_or_email->comment_approved && in_array( (string) $id_or_email->comment_type, array( '', 'comment' ), true );
				if ( $is_approved_comment ) {
					$user_id = (int) $id_or_email->user_id;
				} elseif ( $id_or_email instanceof WP_User ) {
					$user_id = (int) $id_or_email->ID;
				} elseif ( is_int( $id_or_email ) || ( is_string( $id_or_email ) && ctype_digit( $id_or_email ) ) ) {
					$user_id = (int) $id_or_email;
				}

				$local_url = '';
				if ( $is_approved_comment && is_callable( $snowlight_get_comment_avatar_url ) ) {
					$local_url = $snowlight_get_comment_avatar_url( $id_or_email, $avatar_size );
				} elseif ( $user_id > 0 && is_callable( $snowlight_get_author_avatar_url ) ) {
					$local_url = $snowlight_get_author_avatar_url( $user_id, $avatar_size );
				}
				if ( is_string( $local_url ) && '' !== $local_url ) {
					return sprintf(
						'<span class="avatar avatar-%2$d sl-comment-avatar sl-comment-avatar--fallback sl-comment-avatar--has-photo" aria-hidden="true"><svg class="sl-comment-avatar__svg" viewBox="0 0 32 32" width="%2$d" height="%2$d" focusable="false" aria-hidden="true"><circle cx="16" cy="12" r="5.25" fill="currentColor" opacity="0.72" /><path d="M6.75 26.5c1.35-4.3 4.8-6.75 9.25-6.75s7.9 2.45 9.25 6.75" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" opacity="0.72" /></svg><img src="%1$s" alt="" width="%2$d" height="%2$d" class="photo sl-comment-avatar__img" loading="lazy" decoding="async" referrerpolicy="no-referrer" /></span>',
						esc_url( $local_url ),
						$avatar_size
					);
				}

				return sprintf(
					'<span class="avatar avatar-%1$d sl-comment-avatar sl-comment-avatar--fallback" aria-hidden="true"><svg class="sl-comment-avatar__svg" viewBox="0 0 32 32" width="%1$d" height="%1$d" focusable="false" aria-hidden="true"><circle cx="16" cy="12" r="5.25" fill="currentColor" opacity="0.72" /><path d="M6.75 26.5c1.35-4.3 4.8-6.75 9.25-6.75s7.9 2.45 9.25 6.75" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" opacity="0.72" /></svg></span>',
					$avatar_size
				);
			};

			$snowlight_pre_comment_avatar_filter = static function ( $avatar, $id_or_email, $args ) use ( $snowlight_comment_avatar_filter ) {
				if ( ! ( $id_or_email instanceof WP_Comment ) ) {
					return $avatar;
				}
				return $snowlight_comment_avatar_filter( $avatar, $id_or_email, (int) ( $args['size'] ?? 0 ), '', '', $args );
			};
			add_filter( 'get_comment_author_link', $snowlight_author_meta_filter, 10, 3 );
			add_filter( 'pre_get_avatar', $snowlight_pre_comment_avatar_filter, 10, 3 );
			add_filter( 'get_avatar', $snowlight_comment_avatar_filter, 10, 6 );

			// Preserve core's localized time and moderation/reply markup; remove only the date permalink.
			$snowlight_comment_walker = new class extends Walker_Comment {
				protected function html5_comment( $comment, $depth, $args ) {
					ob_start();
					try {
						parent::html5_comment( $comment, $depth, $args );
					} catch ( \Throwable $e ) {
						ob_end_clean();
						throw $e;
					}
					$markup = ob_get_clean();
					if ( ! is_string( $markup ) ) {
						return;
					}
					$footer_end = strpos( $markup, '</footer>' );
					if ( false === $footer_end ) {
						echo $markup;
						return;
					}
					$header  = substr( $markup, 0, $footer_end );
					$updated = preg_replace(
						'~(<div class="comment-metadata">\s*)<a href="[^"]*">(<time datetime="[^"]*">[\s\S]*?</time>)</a>~',
						'$1$2',
						$header,
						1
					);
					echo ( is_string( $updated ) ? $updated : $header ) . substr( $markup, $footer_end );
				}
			};

			try {
				wp_list_comments(
					array(
						'style'       => 'ol',
						'walker'      => $snowlight_comment_walker,
						'short_ping'  => true,
						'reply_text'  => __( '回复', 'snowlight' ),
						'login_text'  => __( '登录后回复', 'snowlight' ),
						'reply_to_text' => __( '回复 %s', 'snowlight' ),
						'avatar_size' => $snowlight_show_avatars ? 64 : 0,
						'max_depth'   => $snowlight_max_depth,
					)
				);
			} finally {
				remove_filter( 'get_comment_author_link', $snowlight_author_meta_filter, 10 );
				remove_filter( 'pre_get_avatar', $snowlight_pre_comment_avatar_filter, 10 );
				remove_filter( 'get_avatar', $snowlight_comment_avatar_filter, 10 );
			}
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => esc_html__( '较早评论', 'snowlight' ),
				'next_text' => esc_html__( '较新评论', 'snowlight' ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments"><?php esc_html_e( '评论已关闭。', 'snowlight' ); ?></p>
	<?php endif; ?>

	<?php
$sl_comment_args = array();
if ( ! is_user_logged_in() && ! get_option( 'comment_registration' ) ) {
  $sl_comment_args['title_reply_before'] = '<div class="sl-comment-head"><h3 id="reply-title" class="comment-reply-title">';
  $sl_comment_args['title_reply_after']  = '</h3><a class="sl-comment-login" href="' . esc_url( wp_login_url( get_permalink() . '#respond' ) ) . '">' . esc_html__( 'Log in' ) . '</a></div>';
}
comment_form( $sl_comment_args );
?>
</section>
