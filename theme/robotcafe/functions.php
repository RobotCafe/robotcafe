<?php
/**
 * Robot Café theme setup.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/design.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	register_nav_menus( array( 'primary' => 'Main menu' ) );
	add_image_size( 'rc-card', 900, 675, true );
} );

$GLOBALS['content_width'] = 1100;

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'robotcafe-fonts', robotcafe_fonts_url(), array(), null );
	wp_enqueue_style( 'robotcafe', get_stylesheet_uri(), array( 'robotcafe-fonts' ), $v );
	wp_enqueue_script( 'robotcafe', get_template_directory_uri() . '/assets/site.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

// "js" class as early as possible, so effects that hide things first only apply when scripts run.
add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('js');</script>\n";
}, 1 );

/**
 * The Robot Café robot (the old site's mascot), drawn in SVG so it can blink and look around.
 * Colours are fixed: they are the robot's own.
 */
function robotcafe_robot_svg( $class = 'rc-robot', $height = 64 ) {
	return sprintf(
		'<svg class="%s" viewBox="0 0 86 112" height="%d" width="%d" aria-hidden="true" focusable="false">' .
		'<circle class="rc-ant" cx="43" cy="9.7" r="5.7" fill="#e0446a"/>' .
		'<rect x="41.1" y="14" width="3.8" height="18" fill="#e09133"/>' .
		'<circle cx="43" cy="39.5" r="9" fill="#8b3358"/>' .
		'<path d="M6.8 70.5a36.2 36.2 0 0 1 72.4 0V92H6.8z" fill="#c03f5a"/>' .
		'<rect x="6.8" y="87.8" width="72.4" height="3.8" fill="#ae2e4f"/>' .
		'<rect x="3" y="91.6" width="80" height="19" fill="#b83d5c"/>' .
		'<g class="rc-eyes"><circle cx="27.7" cy="66.8" r="9.5" fill="#ebebeb"/><circle cx="58.2" cy="66.8" r="9.5" fill="#ebebeb"/>' .
		'<g class="rc-pupils"><circle cx="27.7" cy="66.8" r="2.4" fill="#e09133"/><circle cx="58.2" cy="66.8" r="2.4" fill="#e09133"/></g></g>' .
		'</svg>',
		esc_attr( $class ),
		(int) $height,
		(int) round( $height * 86 / 112 )
	);
}

/** Menu as on the Strikingly site, used until a menu is set in Appearance > Menus. */
function robotcafe_fallback_menu() {
	$items = array(
		array( home_url( '/' ), 'Home', false ),
		array( home_url( '/gallery/' ), 'Gallery', false ),
		array( home_url( '/#services' ), 'Services', false ),
		array( home_url( '/#contact' ), 'Contact', false ),
		array( 'https://www.instagram.com/uwin3dp/', 'Community', true ),
	);
	echo '<ul>';
	foreach ( $items as $it ) {
		printf(
			'<li><a href="%s"%s>%s%s</a></li>',
			esc_url( $it[0] ),
			$it[2] ? ' target="_blank" rel="noopener"' : '',
			esc_html( $it[1] ),
			$it[2] ? ' <span class="ext" aria-label="(opens Instagram)">↗</span>' : ''
		);
	}
	echo '</ul>';
}

/** A page by slug, or null. */
function robotcafe_page( $slug ) {
	$p = get_page_by_path( $slug );
	return ( $p && 'publish' === $p->post_status ) ? $p : null;
}

/** A page's content, formatted. */
function robotcafe_page_content( $page ) {
	return $page ? apply_filters( 'the_content', $page->post_content ) : ''; // phpcs:ignore
}

/** Google map of the place set in the Customizer (no API key, loads only when scrolled to). */
function robotcafe_map() {
	$q = trim( (string) robotcafe_design( 'rc_map' ) );
	if ( '' === $q ) {
		return '';
	}
	return sprintf(
		'<div class="rc-map"><iframe title="%s" src="%s" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>',
		esc_attr( 'Map: ' . $q ),
		esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $q ) . '&z=11&output=embed' )
	);
}

/** Open Graph tags and a description, so shared links show a picture. */
add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
		return; // an SEO plugin handles this.
	}
	$desc  = get_bloginfo( 'description' );
	$img   = '';
	$url   = home_url( '/' );
	$front = (int) get_option( 'page_on_front' );
	if ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();
		$url  = get_permalink( $post );
		$img  = get_the_post_thumbnail_url( $post, 'large' );
	}
	if ( ! $img && $front ) {
		$img = get_the_post_thumbnail_url( $front, 'large' );
	}
	if ( is_page( 'gallery' ) ) {
		$desc = 'Photos from past Robot Café projects: laser cutting, engraving, CNC and 3D printing.';
	}
	printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( wp_get_document_title() ) );
	printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
	echo "<meta property=\"og:type\" content=\"website\">\n";
	printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
	if ( $img ) {
		printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $img ) );
		echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
	}
}, 5 );

// page-slug-<slug> body class.
add_filter( 'body_class', function ( $classes ) {
	if ( is_page() ) {
		$classes[] = 'page-slug-' . sanitize_html_class( get_post_field( 'post_name', get_queried_object_id() ) );
	}
	return $classes;
} );

// Section headings (h1/h2) in page content get the engrave effect.
add_filter( 'render_block_core/heading', function ( $html, $block ) {
	$level = $block['attrs']['level'] ?? 2;
	if ( $level <= 2 && false === strpos( $html, 'rc-engrave-h' ) ) {
		$html = preg_replace( '/<h([12])(\s+class="([^"]*)")?/', '<h$1 class="$3 rc-engrave-h"', $html, 1 );
	}
	return $html;
}, 10, 2 );

// Gallery photos open in the theme's lightbox: make sure every gallery image links to the image file.
add_filter( 'render_block_core/gallery', function ( $html ) {
	return str_replace( '<figure class="wp-block-gallery', '<figure data-lightbox class="wp-block-gallery', $html );
} );

/* Workshop CRM: quotes and invoices use the site's colours and fonts (CRM settings can override). */
add_filter( 'wcrm_doc_style', function ( $st ) {
	return array_merge(
		$st,
		array(
			'accent'    => robotcafe_design( 'rc_accent' ),
			'highlight' => robotcafe_design( 'rc_spark' ),
			'ink'       => robotcafe_design( 'rc_ink' ),
			'paper'     => robotcafe_design( 'rc_paper' ),
			'dark'      => robotcafe_design( 'rc_dark' ),
			'head_font' => robotcafe_design( 'rc_head_font' ),
			'body_font' => robotcafe_design( 'rc_body_font' ),
		)
	);
} );
