<?php
/**
 * Unified front-end wallpaper stage layout, theme mod sanitizers,
 * and page-cache-safe gallery candidate runtime.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'snowlight_wallpaper_fit' ) ) {
	function snowlight_wallpaper_fit( $value ) {
		return in_array( $value, array( 'cover', 'contain', 'tile' ), true ) ? $value : 'cover';
	}
}

if ( ! function_exists( 'snowlight_wallpaper_motion' ) ) {
	function snowlight_wallpaper_motion( $value ) {
		return in_array( $value, array( 'fixed', 'scroll' ), true ) ? $value : 'fixed';
	}
}

if ( ! function_exists( 'snowlight_gallery_playback' ) ) {
	function snowlight_gallery_playback( $value ) {
		return in_array( $value, array( 'random', 'timed' ), true ) ? $value : 'random';
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_fit' ) ) {
	function snowlight_wallpaper_get_fit() {
		return snowlight_wallpaper_fit( get_theme_mod( 'snowlight_wallpaper_fit', 'cover' ) );
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_motion' ) ) {
	function snowlight_wallpaper_get_motion() {
		return snowlight_wallpaper_motion( get_theme_mod( 'snowlight_wallpaper_motion', 'fixed' ) );
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_playback' ) ) {
	function snowlight_wallpaper_get_playback( $pool = 'wallpaper' ) {
		$mod = ( 'hero' === $pool ) ? 'snowlight_hero_playback' : 'snowlight_wallpaper_playback';
		return snowlight_gallery_playback( get_theme_mod( $mod, 'random' ) );
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_fetchpriority' ) ) {
	function snowlight_wallpaper_get_fetchpriority( $wallpaper ) {
		if ( is_array( $wallpaper ) && ! empty( $wallpaper['is_synced_front'] ) ) {
			return ( function_exists( 'snowlight_compact_image_priority' ) && snowlight_compact_image_priority() ) ? 'auto' : 'high';
		}
		return 'low';
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_body_classes' ) ) {
	function snowlight_wallpaper_get_body_classes( $wallpaper ) {
		if ( ! is_array( $wallpaper ) ) {
			return array();
		}
		$classes = array(
			'sl-has-wallpaper',
			'sl-has-stage',
			'sl-wallpaper-' . $wallpaper['intensity'],
			'sl-wallpaper-fit-' . snowlight_wallpaper_get_fit(),
			'sl-wallpaper-motion-' . snowlight_wallpaper_get_motion(),
		);
		$effect = snowlight_wallpaper_filter( get_theme_mod( 'snowlight_wallpaper_filter', 'none' ) );
		if ( 'none' !== $effect ) {
			$classes[] = 'sl-wallpaper-filter-' . $effect;
		}
		if ( ! empty( $wallpaper['is_synced_front'] ) ) {
			$classes[] = 'sl-wallpaper-hero-sync';
			if ( 'follow_hero_compact' === snowlight_wallpaper_get_source() ) {
				$classes[] = 'sl-wallpaper-compact';
			}
		}
		return $classes;
	}
}

if ( ! function_exists( 'snowlight_wallpaper_css_url_value' ) ) {
	function snowlight_wallpaper_css_url_value( $url, $is_external = false ) {
		$validated = $is_external
			? snowlight_gallery_external_url( $url )
			: snowlight_gallery_validate_media_url( $url, 'wallpaper' );
		if ( '' === $validated ) {
			return '';
		}
		return 'url("' . $validated . '")';
	}
}

if ( ! function_exists( 'snowlight_wallpaper_validate_gallery_id' ) ) {
	function snowlight_wallpaper_validate_gallery_id( $id, $require_both_scopes = false ) {
		$valid = snowlight_gallery_valid_id( $id, 'wallpaper' );
		if ( $valid <= 0 ) {
			return 0;
		}
		if ( $require_both_scopes && snowlight_gallery_valid_id( $valid, 'hero' ) !== $valid ) {
			return 0;
		}
		return $valid;
	}
}

if ( ! function_exists( 'snowlight_wallpaper_get_gallery_buckets' ) ) {
	/**
	 * Collects bounded, publicly validated wide/long candidate IDs for a gallery pool.
	 * Enforces existing csv/index integrity and validates both scopes on follow mode.
	 */
	function snowlight_wallpaper_get_gallery_buckets( $pool, $require_both_scopes = false ) {
		$empty = array(
			'csv'   => '',
			'index' => array(),
			'wide'  => array(),
			'long'  => array(),
		);
		if ( ! in_array( $pool, array( 'hero', 'wallpaper' ), true ) ) {
			return $empty;
		}
		$source = snowlight_gallery_source( get_theme_mod( "snowlight_{$pool}_source", 'media' ) );
		if ( 'gallery' !== $source ) {
			return $empty;
		}

		$csv = get_theme_mod( "snowlight_{$pool}_gallery_ids", '' );
		if ( ! is_string( $csv ) || '' === $csv || strlen( $csv ) > 1000 ) {
			return $empty;
		}
		if ( 1 !== preg_match( '/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D', $csv ) ) {
			return $empty;
		}

		$index = get_theme_mod( "snowlight_{$pool}_gallery_index", array() );
		if ( ! is_array( $index ) || ( $index['csv'] ?? null ) !== $csv ) {
			return $empty;
		}

		$csv_ids = array_slice( array_values( array_unique( explode( ',', $csv ) ) ), 0, 60 );
		if ( empty( $csv_ids ) ) {
			return $empty;
		}
		// Prime posts and metadata together. Each ID still goes through the
		// visibility, file and URL checks below, including both scopes on sync.
		if ( count( $csv_ids ) > 1 && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( array_map( 'intval', $csv_ids ), false, true );
		}
		$allowed_lookup = array_fill_keys( $csv_ids, true );
		$valid_cache    = array();
		$unique_seen    = array();
		$buckets        = array(
			'wide' => array(),
			'long' => array(),
		);

		foreach ( array( 'wide', 'long' ) as $orientation ) {
			$raw_ids = isset( $index[ $orientation ] ) && is_array( $index[ $orientation ] )
				? array_slice( $index[ $orientation ], 0, 60 )
				: array();
			$bucket_seen = array();
			foreach ( $raw_ids as $raw_id ) {
				if ( count( $unique_seen ) >= 60 ) {
					break;
				}
				if ( ! is_int( $raw_id ) && ! ( is_string( $raw_id ) && 1 === preg_match( '/^[1-9][0-9]*$/D', $raw_id ) ) ) {
					continue;
				}
				$id_str = (string) (int) $raw_id;
				if ( ! isset( $allowed_lookup[ $id_str ] ) || isset( $bucket_seen[ $id_str ] ) ) {
					continue;
				}
				if ( ! array_key_exists( $id_str, $valid_cache ) ) {
					$valid_cache[ $id_str ] = 'hero' === $pool && ! $require_both_scopes
                        ? snowlight_gallery_valid_id( $raw_id, 'hero' )
                        : snowlight_wallpaper_validate_gallery_id( $raw_id, $require_both_scopes );
				}
				$valid_id = $valid_cache[ $id_str ];
				if ( $valid_id <= 0 ) {
					continue;
				}
				$bucket_seen[ $id_str ] = true;
				$unique_seen[ $id_str ] = true;
				$buckets[ $orientation ][] = $valid_id;
			}
		}

		return array(
			'csv'   => $csv,
			'index' => $index,
			'wide'  => $buckets['wide'],
			'long'  => $buckets['long'],
		);
	}
}

if ( ! function_exists( 'snowlight_wallpaper_pick_gallery_media' ) ) {
	/**
	 * Server-side fallback picker enforcing wallpaper (and optionally hero) validation.
	 * Used only on inner follow-mode pages when hero's own pick is disallowed for wallpaper.
	 */
	function snowlight_wallpaper_pick_gallery_media( $pool, $require_both_scopes = false ) {
		$buckets = snowlight_wallpaper_get_gallery_buckets( $pool, $require_both_scopes );
		$wide    = $buckets['wide'];
		$long    = $buckets['long'];
		if ( empty( $wide ) && empty( $long ) ) {
			return null;
		}
		if ( ! empty( $wide ) ) {
			shuffle( $wide );
		}
		if ( ! empty( $long ) ) {
			shuffle( $long );
		}
		$id     = ! empty( $wide ) ? (int) $wide[0] : 0;
		$mobile = ! empty( $long ) ? (int) $long[0] : $id;
		$id     = $id ?: $mobile;
		return $id > 0 ? array( 'id' => $id, 'mobile_id' => $mobile ) : null;
	}
}

if ( ! function_exists( 'snowlight_wallpaper_build_gallery_config' ) ) {
	function snowlight_wallpaper_build_gallery_config( $pool, $fit, $fetchpriority, $require_both_scopes = false ) {
		$buckets = snowlight_wallpaper_get_gallery_buckets( $pool, $require_both_scopes );
		if ( count( $buckets['wide'] ) < 2 && count( $buckets['long'] ) < 2 ) {
			return null;
		}

		$scope = 'hero' === $pool && ! $require_both_scopes ? 'hero' : 'wallpaper';
		$is_tile     = ( 'tile' === $fit );
		$item_cache  = array();
		$export_wide = array();
		$export_long = array();

		foreach ( array( 'wide', 'long' ) as $orientation ) {
			foreach ( $buckets[ $orientation ] as $id ) {
				if ( ! array_key_exists( $id, $item_cache ) ) {
					$full_url = snowlight_gallery_attachment_url( $id, $scope, 'full' );
					if ( '' === $full_url ) {
						$item_cache[ $id ] = null;
						continue;
					}
					if ( $require_both_scopes && '' === snowlight_gallery_validate_media_url( $full_url, 'hero' ) ) {
						$item_cache[ $id ] = null;
						continue;
					}

					if ( $is_tile ) {
						$small_src  = wp_get_attachment_image_src( $id, 'medium_large' );
						$medium_src = wp_get_attachment_image_src( $id, '1536x1536' );
						$small_url  = ( is_array( $small_src ) && ! empty( $small_src[0] ) )
							? snowlight_gallery_validate_media_url( $small_src[0], 'wallpaper' )
							: '';
						$medium_url = ( is_array( $medium_src ) && ! empty( $medium_src[0] ) )
							? snowlight_gallery_validate_media_url( $medium_src[0], 'wallpaper' )
							: '';
						$small_url  = '' !== $small_url ? $small_url : $full_url;
						$medium_url = '' !== $medium_url ? $medium_url : $full_url;
						$entry      = array(
							'id' => (int) $id,
							'u'  => $medium_url,
						);
						if ( $small_url !== $medium_url ) {
							$entry['m'] = $small_url;
						}
					} else {
						$entry  = array(
							'id' => (int) $id,
							'u'  => $full_url,
						);
						$srcset = snowlight_gallery_safe_srcset( $id, 'full', $scope );
						if ( '' !== $srcset ) {
							$entry['s'] = $srcset;
						}
					}
					$item_cache[ $id ] = $entry;
				}

				if ( is_array( $item_cache[ $id ] ) ) {
					if ( 'wide' === $orientation ) {
						$export_wide[] = $item_cache[ $id ];
					} else {
						$export_long[] = $item_cache[ $id ];
					}
				}
			}
		}

		if ( count( $export_wide ) < 2 && count( $export_long ) < 2 ) {
			return null;
		}

		$key_material = $pool . '|' . $buckets['csv'] . '|' . wp_json_encode( $buckets['index'] );
		return array(
			'pool'     => $pool,
			'key'      => substr( hash( 'sha256', $key_material ), 0, 16 ),
			'fit'      => $fit,
			'playback' => snowlight_wallpaper_get_playback( $pool ),
			'interval' => 30000,
			'priority' => $fetchpriority,
			'wide'     => $export_wide,
			'long'     => $export_long,
		);
	}
}

if ( ! function_exists( 'snowlight_wallpaper_build_tile_html' ) ) {
	function snowlight_wallpaper_build_tile_html( $wallpaper ) {
		if ( ! is_array( $wallpaper ) ) {
			return '';
		}
		$is_external = ( is_array( $wallpaper['media'] ?? null ) && ! empty( $wallpaper['media']['desktop'] ) );
		$small_url   = snowlight_wallpaper_css_url_value( (string) ( $wallpaper['small'] ?? '' ), $is_external );
		$medium_url  = snowlight_wallpaper_css_url_value( (string) ( $wallpaper['medium'] ?? '' ), $is_external );
		if ( '' === $small_url && '' === $medium_url ) {
			return '';
		}
		$small_url  = '' !== $small_url ? $small_url : $medium_url;
		$medium_url = '' !== $medium_url ? $medium_url : $small_url;
		$style      = '--sl-tile-sm:' . $small_url . ';';
		if ( $medium_url !== $small_url ) {
			$style .= '--sl-tile-md:' . $medium_url . ';';
		}
		return '<div class="sl-wallpaper-stage__tile" style="' . esc_attr( $style ) . '"></div>';
	}
}

if ( ! function_exists( 'snowlight_wallpaper_stage_inline_js' ) ) {
	function snowlight_wallpaper_stage_inline_js() {
		return <<<'JS'
// Run immediately beside the inert fallback. No initial URL reaches the preload scanner.
(() => {
 const marker = document.currentScript?.previousElementSibling?.matches('[data-sl-wp-cfg]') ? document.currentScript.previousElementSibling : document.querySelector('[data-sl-wp-cfg]:not([data-sl-picked])');
 if (!marker?.hasAttribute('data-sl-wp-cfg')) return;
 if (marker.dataset.slPicked) return;
 marker.dataset.slPicked = '1';
 const cfg = JSON.parse(marker.dataset.slWpCfg);
 const hero = !!cfg.hero;
 const stage = marker.parentElement;
 const mobile = matchMedia('(max-width:768px)').matches;
 const bucket = mobile && cfg.long.length || !cfg.wide.length ? 'long' : 'wide';
 const items = cfg[bucket];
 if (!items.length) return;
 const tile = cfg.fit === 'tile';
 const key = 'sl-image-' + cfg.key + '-' + bucket;
 const reduced = matchMedia('(prefers-reduced-motion: reduce)');
 const timed = cfg.playback === 'timed' && items.length > 1;
 const failed = new Set();
 let previous, active, current, timer, generation = 0, visible = true;
 try { previous = Number(sessionStorage.getItem(key)); } catch {}
 const reload = performance.getEntriesByType?.('navigation')?.[0]?.type === 'reload' || performance.navigation?.type === 1;
 function choose(except) {
   const candidates = items.filter(item => item.id !== except && !failed.has(item.id));
   return candidates[Math.floor(Math.random() * candidates.length)];
 }
 function schedule() {
   clearTimeout(timer);
   if (visible && timed && !document.hidden && !reduced.matches && items.length - failed.size > 1)
     timer = setTimeout(() => load(choose(current)), cfg.interval);
 }
 function load(item) {
   if (!item) return;
   const token = ++generation;
   const initial = !active;
   const img = new Image();
   const url = tile && mobile && item.m ? item.m : item.u;
   img.className = hero ? cfg.hero : 'sl-wallpaper-stage__image';
   img.alt = '';
   img.decoding = 'async';
   img.fetchPriority = initial ? cfg.priority : 'low';
   const remember = () => {
     current = item.id;
     try { sessionStorage.setItem(key, String(current)); } catch {}
   };
   const fail = () => {
     if (token !== generation) return;
     failed.add(item.id);
     if (initial) {
       img.remove();
       const retry = failed.size < 3 && choose(item.id);
       if (retry) load(retry);
       else stage.classList.add('has-image-failed');
     } else schedule();
   };
   img.onerror = fail;
   img.onload = async () => {
     // A responsive image can fire load again after a viewport/DPR change.
     // Complete this transition once, never insert and fade the image over itself.
     img.onload = null;
     if (!initial && img.decode) {
       try { await img.decode(); } catch { fail(); return; }
     }
     if (token !== generation) return;
     // A failed upgrade may be the original full-size URL itself. Return
     // to the variant that actually loaded instead of retrying that URL.
     const loadedSrc = img.currentSrc || img.src;
     img.onerror = () => {
       if (active !== img || !img.srcset) return;
       img.onerror = null;
       img.src = loadedSrc;
       img.removeAttribute('srcset');
     };
     if (!initial && (!visible || document.hidden || reduced.matches)) { schedule(); return; }
     let next = img;
     if (tile) {
       next = document.createElement('div');
       next.className = 'sl-wallpaper-stage__tile';
       next.style.backgroundImage = 'url("' + url + '")';
     }
     if (active) {
       const old = active;
       stage.insertBefore(next, old);
       if (!hero && !reduced.matches && old.animate) {
         const exit = old.animate([{opacity:1},{opacity:0}], {duration:320, easing:'ease-out'});
         exit.onfinish = exit.oncancel = () => old.remove();
       } else old.remove();
     } else if (tile) stage.append(next);
     active = next;
     remember();
     schedule();
   };
   if (!tile && item.s) {
     img.sizes = cfg.sizes || '100vw';
     img.srcset = item.s;
   }
   img.src = url;
   if (initial && !tile) {
     stage.append(img);
     remember();
   }
 }
 const saved = items.find(item => item.id === previous);
 load((!reload && saved) || choose(previous) || items[0]);
 // Some engines suppress the error event for a srcset change on resize.
 // Check just this gallery's current image once the viewport has settled.
 if (!tile && items.some(item => item.s)) {
   let width = innerWidth, ratio = devicePixelRatio, pending;
   window.addEventListener('resize', () => {
     if (width === innerWidth && ratio === devicePixelRatio) return;
     width = innerWidth;
     ratio = devicePixelRatio;
     clearTimeout(pending);
     pending = setTimeout(async () => {
       const img = active;
       if (!img?.srcset) return;
       if (!img.complete && img.decode) {
         try { await img.decode(); } catch {}
       }
       if (img.complete && !img.naturalWidth) img.onerror?.();
     }, 180);
   }, { passive: true });
 }
 if (!timed) return;
 function sync() {
   if (active) { ++generation; schedule(); }
 }
 if ('IntersectionObserver' in window) {
   new IntersectionObserver(([entry]) => {
     visible = entry.isIntersecting;
     sync();
   }).observe(stage);
 }
 document.addEventListener('visibilitychange', sync);
 reduced.addEventListener?.('change', sync);
 window.addEventListener('pagehide', () => { if (active) ++generation; clearTimeout(timer); });
 window.addEventListener('pageshow', e => { if (e.persisted) sync(); });
})();
JS;
	}
}

if ( ! function_exists( 'snowlight_render_wallpaper_stage' ) ) {
	function snowlight_render_wallpaper_stage( $wallpaper ) {
		static $rendered = false;
		if ( $rendered || ! is_array( $wallpaper ) ) {
			return;
		}

		$fit           = snowlight_wallpaper_get_fit();
		$fetchpriority = snowlight_wallpaper_get_fetchpriority( $wallpaper );

		if ( 'tile' === $fit ) {
			$fallback_html = snowlight_wallpaper_build_tile_html( $wallpaper );
		} else {
			$fallback_html = snowlight_gallery_image(
				$wallpaper['media'] ?? null,
				(int) ( $wallpaper['id'] ?? 0 ),
				'full',
				false,
				array(
					'class'         => 'sl-wallpaper-stage__image',
					'alt'           => '',
					'sizes'         => '100vw',
					'loading'       => 'eager',
					'fetchpriority' => $fetchpriority,
					'decoding'      => 'async',
				),
				'wallpaper'
			);
		}

		if ( '' === $fallback_html ) {
			return;
		}

		$gallery_pool = isset( $wallpaper['gallery_pool'] ) ? (string) $wallpaper['gallery_pool'] : '';
		$config       = null;
		if ( 'wallpaper' === $gallery_pool || 'hero' === $gallery_pool ) {
			$require_both = ( 'hero' === $gallery_pool );
			$config       = snowlight_wallpaper_build_gallery_config( $gallery_pool, $fit, $fetchpriority, $require_both );
		}

		$rendered = true;
        $html = $config ? snowlight_gallery_markup( $config, $fallback_html, false ) : $fallback_html;
        echo '<div class="sl-wallpaper-stage" aria-hidden="true">' . $html . '</div>' . "\n";
    }
}

/** Inert until the inline selector chooses one URL. Preserve the server image for no-JS. */
function snowlight_gallery_markup( $config, $fallback, $hero ) {
    $json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    if ( ! $json ) return $fallback;
    $id = $hero ? 'snowlight-hero-pick' : 'snowlight-wallpaper-pick';
    return '<noscript id="' . $id . '" data-sl-wp-cfg="' . esc_attr( $json ) . '">' . $fallback . '</noscript>'
        . wp_get_inline_script_tag( snowlight_wallpaper_stage_inline_js(), array( 'id' => $id . '-js' ) );
}
