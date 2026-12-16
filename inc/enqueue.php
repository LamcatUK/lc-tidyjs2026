<?php
/**
 * Enqueue theme CSS/JS. filemtime versioning, no dependencies (no jQuery,
 * no Bootstrap JS) — plain vanilla output, loads immediately.
 *
 * @package lc-tidyjs2026
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a stylesheet handle is non-critical, i.e. safe to load without
 * blocking first paint. Matches exact handles or, for plugins that suffix a
 * hash/ID onto theirs, a handle prefix.
 *
 * - fontawesome: only affects icon glyphs.
 * - swiper-style: the review/latest-guides sliders sit below the fold.
 * - contact-form-7: validation/ajax-state styling only, no layout.
 * - trustindex-widget-css-*: the Google reviews widget, below the fold.
 *
 * theme.min.css stays render-blocking deliberately (below), and the
 * Complianz banner stylesheets are left alone — they belong to the cookie
 * banner, which must not flash unstyled.
 *
 * @param string $handle Style handle.
 * @return bool
 */
function lc_tidyjs2026_is_deferred_style( $handle ) {
	$exact = array( 'fontawesome', 'swiper-style', 'contact-form-7' );

	return in_array( $handle, $exact, true ) || 0 === strpos( $handle, 'trustindex-widget-css' );
}

/**
 * Load non-critical stylesheets non-render-blocking via the standard
 * preload-then-swap technique, with a <noscript> fallback for JS-disabled
 * browsers. theme.min.css stays render-blocking deliberately — it defines
 * layout/colour for the whole page, and this Grid-based theme doesn't
 * tolerate a flash of unstyled content well — but the stylesheets matched
 * by lc_tidyjs2026_is_deferred_style() only affect things below the fold or
 * cosmetic states, so loading them a beat late takes them out of the
 * critical rendering path on every page that uses them.
 *
 * @param string $html   Existing <link> tag markup.
 * @param string $handle Style handle being filtered.
 * @return string
 */
function lc_tidyjs2026_defer_noncritical_css( $html, $handle ) {
	if ( ! lc_tidyjs2026_is_deferred_style( $handle ) ) {
		return $html;
	}

	$preload = preg_replace(
		"/rel=(['\"])stylesheet\\1/",
		'rel="preload" as="style" onload="this.onload=null;this.rel=\'stylesheet\'"',
		$html
	);

	return $preload . '<noscript>' . $html . '</noscript>';
}
add_filter( 'style_loader_tag', 'lc_tidyjs2026_defer_noncritical_css', 10, 2 );

/**
 * Enqueue theme.min.css.
 *
 * @return void
 */
function lc_tidyjs2026_enqueue_styles() {
	$rel = '/css/theme.min.css';
	$abs = get_stylesheet_directory() . $rel;
	if ( file_exists( $abs ) ) {
		wp_enqueue_style( 'lc-skeleton-theme', get_stylesheet_directory_uri() . $rel, array(), filemtime( $abs ) );
	}
}
add_action( 'wp_enqueue_scripts', 'lc_tidyjs2026_enqueue_styles' );

/**
 * Enqueue a file from js/vendor/, filemtime-versioned like everything else.
 *
 * Third-party libraries a project needs should be vendored into js/vendor/
 * and committed, the same convention the compiled css/ and js/ output
 * already follows, rather than loaded from a CDN — that avoids extra DNS/TLS
 * handshakes and keeps a vendored stylesheet off a third-party origin. Note
 * the file the upstream version came from in a comment near the call site
 * (e.g. gsap.min.js 3.12.7 cdn.jsdelivr.net/npm/gsap) since it's vendored by
 * hand rather than tracked in package.json.
 *
 * @param string $handle Handle to register under.
 * @param string $file   Filename within js/vendor/.
 * @param bool   $is_css True to enqueue as a stylesheet rather than a script.
 * @return void
 */
function lc_tidyjs2026_enqueue_vendor( $handle, $file, $is_css = false ) {
	$rel = '/js/vendor/' . $file;
	$abs = get_stylesheet_directory() . $rel;
	if ( ! file_exists( $abs ) ) {
		return;
	}
	$url = get_stylesheet_directory_uri() . $rel;
	if ( $is_css ) {
		wp_enqueue_style( $handle, $url, array(), filemtime( $abs ) );
	} else {
		wp_enqueue_script( $handle, $url, array(), filemtime( $abs ), true );
	}
}

/**
 * Enqueue the lazy Swiper loader instead of swiper-bundle.min.js itself.
 *
 * Both slider blocks sit below the fold, so the ~52KB bundle (and its
 * parse/init cost) shouldn't be on the critical path. js/vendor/swiper-lazy.js
 * exposes window.lcWhenVisible( selector, init ), which fetches the file at
 * lcSwiperSrc only once the slider is near the viewport, then calls init.
 * The stylesheet is still enqueued normally (and deferred above).
 *
 * @return void
 */
function lc_tidyjs2026_enqueue_swiper_lazy() {
	$swiper_rel = '/js/vendor/swiper-bundle.min.js';
	$swiper_abs = get_stylesheet_directory() . $swiper_rel;
	$lazy_rel   = '/js/vendor/swiper-lazy.js';
	$lazy_abs   = get_stylesheet_directory() . $lazy_rel;
	if ( ! file_exists( $swiper_abs ) || ! file_exists( $lazy_abs ) ) {
		return;
	}

	lc_tidyjs2026_enqueue_vendor( 'swiper-style', 'swiper-bundle.min.css', true );

	if ( ! wp_script_is( 'lc-swiper-lazy', 'enqueued' ) ) {
		wp_enqueue_script( 'lc-swiper-lazy', get_stylesheet_directory_uri() . $lazy_rel, array(), filemtime( $lazy_abs ), true );
		wp_add_inline_script(
			'lc-swiper-lazy',
			'window.lcSwiperSrc=' . wp_json_encode( get_stylesheet_directory_uri() . $swiper_rel . '?ver=' . filemtime( $swiper_abs ) ) . ';',
			'before'
		);
	}
}

/**
 * Enqueue theme.min.js.
 *
 * @return void
 */
function lc_tidyjs2026_enqueue_scripts() {

	// lc_tidyjs2026_enqueue_vendor( 'gsap', 'gsap.min.js' );

	// Lenis 1.3.11, vendored (js/vendor/lenis.min.js — same file lc-tidy2026
	// used). Recommended Lenis CSS is inlined in src/css/base.css rather
	// than a separate stylesheet. initLenis() (src/js/lenis-init.js) is
	// bundled into theme.min.js, so that script must load after this one —
	// hence the 'lenis' dependency below.
	lc_tidyjs2026_enqueue_vendor( 'lenis', 'lenis.min.js' );

	// Font Awesome 6.7.2 Free, vendored (js/vendor/fontawesome.min.css + js/webfonts/).
	// Icons are used widely across blocks and editor content, so this theme
	// carries an explicit exception to the "no icon font" rule in CLAUDE.md.
	lc_tidyjs2026_enqueue_vendor( 'fontawesome', 'fontawesome.min.css', true );

	// Swiper 11.2.10, vendored (js/vendor/swiper-bundle.min.{js,css}, from
	// cdn.jsdelivr.net/npm/swiper@11), loaded lazily — only on pages actually
	// using the lc-review-slider block, rather than sitewide.
	if ( is_singular() && has_block( 'lc-tidyjs2026/lc-review-slider' ) ) {
		lc_tidyjs2026_enqueue_swiper_lazy();

		$init_rel = '/js/vendor/review-slider-init.js';
		$init_abs = get_stylesheet_directory() . $init_rel;
		if ( file_exists( $init_abs ) ) {
			// Only depend on 'lc-swiper-lazy' if it's actually registered — a
			// script enqueued with a dependency on an unregistered handle is
			// silently dropped by WP entirely (no error), not just missing that
			// one dependency. Learned that the hard way: a missing vendor file
			// once took out this whole script's own enqueue, not just Swiper's.
			$deps = wp_script_is( 'lc-swiper-lazy', 'registered' ) ? array( 'lc-swiper-lazy' ) : array();
			wp_enqueue_script( 'lc-tidyjs2026-review-slider', get_stylesheet_directory_uri() . $init_rel, $deps, filemtime( $init_abs ), true );
		}
	}

	// lc-latest-guides can sit on an ordinary singular page/post, but is
	// just as likely to be placed on the "Posts page" itself (Settings →
	// Reading) — is_singular() is false there (it's rendering as the post
	// archive), so has_block() has to be pointed at that page's own post
	// explicitly rather than relying on its default "current post" lookup.
	$has_latest_guides = false;
	if ( is_singular() && has_block( 'lc-tidyjs2026/lc-latest-guides' ) ) {
		$has_latest_guides = true;
	} elseif ( is_home() && ! is_front_page() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		if ( $posts_page_id && has_block( 'lc-tidyjs2026/lc-latest-guides', $posts_page_id ) ) {
			$has_latest_guides = true;
		}
	}

	if ( $has_latest_guides ) {
		lc_tidyjs2026_enqueue_swiper_lazy();

		$init_rel = '/js/vendor/latest-guides-init.js';
		$init_abs = get_stylesheet_directory() . $init_rel;
		if ( file_exists( $init_abs ) ) {
			$deps = wp_script_is( 'lc-swiper-lazy', 'registered' ) ? array( 'lc-swiper-lazy' ) : array();
			wp_enqueue_script( 'lc-tidyjs2026-latest-guides', get_stylesheet_directory_uri() . $init_rel, $deps, filemtime( $init_abs ), true );
		}
	}

	$rel = '/js/theme.min.js';
	$abs = get_stylesheet_directory() . $rel;
	if ( file_exists( $abs ) ) {
		// Same reasoning as above: don't let a missing/un-deployed lenis.min.js
		// silently take the entire theme bundle (nav toggle, dropdowns,
		// dialogs, reveal animations, everything) down with it.
		$deps = wp_script_is( 'lenis', 'registered' ) ? array( 'lenis' ) : array();
		wp_enqueue_script( 'lc-skeleton-theme', get_stylesheet_directory_uri() . $rel, $deps, filemtime( $abs ), true );

		// Site-Wide Settings > CF7 Redirect URL, read by src/js/cf7-redirect.js.
		wp_localize_script(
			'lc-skeleton-theme',
			'lcTidyjs2026Cf7',
			array( 'redirectUrl' => lc_tidyjs2026_get_setting( 'cf7_redirect_url', '/contact/thank-you/' ) )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'lc_tidyjs2026_enqueue_scripts' );

/**
 * Hold back the Trustindex reviews loader until the widget is near the
 * viewport. The plugin enqueues cdn.trustindex.io/loader.js async in the
 * footer, which still downloads and runs during page load even though the
 * widget is far below the fold. Rewriting src to data-lc-src stops the
 * browser fetching it; src/js/lazy-trustindex.js restores it on demand.
 * Runs after the plugin's own script_loader_tag filters (priority 9999999).
 *
 * @param string $tag    Script tag markup.
 * @param string $handle Script handle.
 * @return string
 */
function lc_tidyjs2026_lazy_trustindex_loader( $tag, $handle ) {
	if ( 'trustindex-loader-js' !== $handle || is_admin() ) {
		return $tag;
	}

	return preg_replace( '/ src=([\'"])/', ' data-lc-src=$1', $tag, 1 );
}
add_filter( 'script_loader_tag', 'lc_tidyjs2026_lazy_trustindex_loader', 10000000, 2 );

/**
 * Take the Trustindex widget's own loader and stylesheet off the critical path.
 *
 * The widget markup the plugin's shortcode returns carries two things that
 * undo the deferral above: an inline "fallback" script that injects
 * loader.js on DOMContentLoaded, and a plain <link rel="stylesheet"> that
 * Lighthouse counts as render-blocking. The fallback is dropped (the loader
 * is restored by src/js/lazy-trustindex.js), and the stylesheet is switched
 * to the media="print" onload swap, with the original link in <noscript>.
 *
 * @param string $output Shortcode output.
 * @return string
 */
function lc_tidyjs2026_defer_trustindex_widget( $output ) {
	if ( false === strpos( $output, 'ti-widget' ) ) {
		return $output;
	}

	$output = preg_replace( '#<script[^>]*>\s*\(function \(\) \{ if \(window\.tiLoaderFallback\).*?</script>#s', '', $output );

	return preg_replace_callback(
		'#<link\b(?=[^>]*rel=["\']stylesheet["\'])(?=[^>]*trustindex)[^>]*>#',
		static function ( $m ) {
			$deferred = preg_replace( '/media=(["\'])all\1/', 'media="print" onload="this.onload=null;this.media=\'all\'"', $m[0] );
			return $deferred . '<noscript>' . $m[0] . '</noscript>';
		},
		$output
	);
}
add_filter( 'do_shortcode_tag', 'lc_tidyjs2026_defer_trustindex_widget' );
