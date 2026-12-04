<?php
/**
 * cotrim.dev — Phosphor (Opus) theme functions.
 *
 * @package Cotrim_Phosphor_Opus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrimdev_enqueue_assets() {
	$theme   = wp_get_theme();
	$version = $theme->get( 'Version' );
	$base    = get_stylesheet_directory_uri() . '/assets/';

	$defer = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);

	wp_enqueue_style( 'cotrim-phosphor-opus', $base . 'css/phosphor.css', array(), $version );

	$deps = array();
	if ( is_front_page() || is_404() ) {
		wp_enqueue_script( 'cotrim-phosphor-opus-ascii', $base . 'js/ascii.js', array(), $version, $defer );
		$deps[] = 'cotrim-phosphor-opus-ascii';
	}
	wp_enqueue_script( 'cotrim-phosphor-opus', $base . 'js/phosphor.js', $deps, $version, $defer );
	wp_add_inline_script(
		'cotrim-phosphor-opus',
		'window.cotrimPalette = ' . wp_json_encode( cotrimdev_palette_data( $version ) ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'cotrimdev_enqueue_assets' );

function cotrimdev_palette_data( $version ) {
	$posts = array();
	$ids   = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		$tags    = cotrimdev_tags( $id );
		$posts[] = array(
			'number' => sprintf( '#%03d', cotrimdev_post_number( $id ) ),
			'title'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'slug'   => get_post_field( 'post_name', $id ),
			'url'    => get_permalink( $id ),
			'tag'    => $tags ? $tags[0] : get_the_date( 'Y.m.d', $id ),
		);
	}
	$base = get_stylesheet_directory_uri() . '/assets/';
	return array(
		'posts'  => $posts,
		'links'  => array(
			'github'   => 'https://github.com/bcotrim',
			'linkedin' => 'https://linkedin.com/in/bcotrim',
			'mail'     => 'mailto:bernardo@cotrim.dev',
			'rss'      => home_url( '/feed/' ),
		),
		'blog'   => home_url( '/blog/' ),
		'assets' => array(
			'js'  => add_query_arg( 'ver', $version, $base . 'js/palette.js' ),
			'css' => add_query_arg( 'ver', $version, $base . 'css/palette.css' ),
		),
	);
}

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );

function cotrimdev_body_class( $classes ) {
	$classes[] = 'phos';
	return $classes;
}
add_filter( 'body_class', 'cotrimdev_body_class' );

// Runs before first paint so the saved tube colour never flashes and the boot screen covers the page from frame one.
function cotrimdev_head_flags() {
	$front = is_front_page() ? 'true' : 'false';
	$js    = "(function(){var d=document.documentElement,s={};try{s=JSON.parse(localStorage.getItem('phos')||'{}')||{};}catch(e){}d.setAttribute('data-phosphor',/^p[134]$/.test(s.tube)?s.tube:'p1');if(s.fx===false)d.setAttribute('data-fx','off');if(s.keys===false)d.setAttribute('data-keys','off');if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('phos-motion');if(!s.booted){d.classList.add({$front}?'phos-boot':'phos-warm');setTimeout(function(){d.classList.remove('phos-boot');},6000);}})();";
	wp_print_inline_script_tag( $js );
}
add_action( 'wp_head', 'cotrimdev_head_flags', 1 );

function cotrimdev_head_meta() {
	$fonts = get_stylesheet_directory_uri() . '/assets/fonts/';
	foreach ( array( 'jetbrains-mono-latin-wght-normal.woff2', 'vt323-latin-400-normal.woff2' ) as $file ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $fonts . $file ) );
	}
	$desc = is_singular() && ! is_front_page() ? get_the_excerpt( get_queried_object_id() ) : '';
	$desc = $desc ? $desc : get_bloginfo( 'description' );
	$desc = $desc ? $desc : 'Bernardo Cotrim, software engineer at Automattic.';
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( $desc, 30 ) ) );
}
add_action( 'wp_head', 'cotrimdev_head_meta', 2 );

function cotrimdev_post_title_transition( $content ) {
	if ( ! is_singular( 'post' ) ) {
		return $content;
	}
	return preg_replace( '/^<h1\b/', '<h1 style="view-transition-name:phos-post-' . (int) get_queried_object_id() . '"', ltrim( $content ), 1 );
}
add_filter( 'render_block_core/post-title', 'cotrimdev_post_title_transition' );

function cotrimdev_sidenotes( $content ) {
	if ( ! is_singular( 'post' ) || false === strpos( $content, 'data-fn=' ) ) {
		return $content;
	}
	if ( ! preg_match( '#<ol\b[^>]*class="[^"]*\bwp-block-footnotes\b[^"]*"[^>]*>(.*?)</ol>#s', $content, $list ) ) {
		return $content;
	}
	preg_match_all( '#<li\b[^>]*\bid="([^"]+)"[^>]*>(.*?)</li>#s', $list[1], $items, PREG_SET_ORDER );
	$notes = array();
	foreach ( $items as $item ) {
		$backlink          = '#\s*<a\b[^>]*href="\#' . preg_quote( $item[1], '#' ) . '-link"[^>]*>.*?</a>\s*$#s';
		$notes[ $item[1] ] = trim( preg_replace( $backlink, '', $item[2] ) );
	}
	if ( ! $notes ) {
		return $content;
	}
	return preg_replace_callback(
		'#<sup\b[^>]*\bdata-fn="([^"]+)"[^>]*>.*?</sup>#s',
		function ( $m ) use ( $notes ) {
			if ( ! isset( $notes[ $m[1] ] ) ) {
				return $m[0];
			}
			return $m[0] . '<span class="phos-sidenote" role="note"><span class="phos-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
		},
		$content
	);
}
add_filter( 'render_block_core/post-content', 'cotrimdev_sidenotes' );

function cotrimdev_heading_id( $base, $keep = false ) {
	static $seen = array();
	if ( null === $base ) {
		$seen = array();
		return '';
	}
	$base = '' === $base ? 'section' : $base;
	$id   = $base;
	for ( $n = 2; ! $keep && isset( $seen[ $id ] ); $n++ ) {
		$id = $base . '-' . $n;
	}
	$seen[ $id ] = true;
	return $id;
}

function cotrimdev_reset_heading_ids( $pre, $block ) {
	if ( 'core/post-content' === $block['blockName'] ) {
		cotrimdev_heading_id( null );
	}
	return $pre;
}
add_filter( 'pre_render_block', 'cotrimdev_reset_heading_ids', 10, 2 );

function cotrimdev_heading_anchor( $html ) {
	if ( ! is_singular( 'post' ) || ! preg_match( '#^\s*<h([2-4])\b([^>]*)>(.*)</h\1>\s*$#s', $html, $m ) ) {
		return $html;
	}
	$attrs = $m[2];
	$label = trim( wp_strip_all_tags( $m[3] ) );
	if ( preg_match( '#\bid="([^"]+)"#', $attrs, $existing ) ) {
		$id = cotrimdev_heading_id( $existing[1], true );
	} else {
		$id    = cotrimdev_heading_id( sanitize_title( $label ) );
		$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
	}
	return sprintf(
		'<h%1$s%2$s>%3$s<a class="phos-anchor" href="#%4$s" aria-label="%5$s">#</a></h%1$s>',
		$m[1],
		$attrs,
		$m[3],
		esc_attr( $id ),
		esc_attr( 'Link to section: ' . $label )
	);
}
add_filter( 'render_block_core/heading', 'cotrimdev_heading_anchor' );

function cotrimdev_page_code() {
	if ( is_front_page() ) {
		return '100';
	}
	if ( is_404() ) {
		return '404';
	}
	if ( is_page( 'now' ) ) {
		return '300';
	}
	if ( is_home() || is_archive() || is_singular( 'post' ) ) {
		return '200';
	}
	return '900';
}

function cotrimdev_sc_header() {
	$items = array(
		array( 'home', home_url( '/' ), is_front_page() ),
		array( 'blog', home_url( '/blog/' ), is_home() || is_archive() || is_singular( 'post' ) ),
		array( 'now', home_url( '/now/' ), is_page( 'now' ) ),
	);
	$nav = '';
	foreach ( $items as $item ) {
		$nav .= sprintf(
			'<li><a href="%1$s" data-phos-key="%2$s" aria-keyshortcuts="%2$s"%3$s>%4$s</a></li>',
			esc_url( $item[1] ),
			esc_attr( $item[0][0] ),
			$item[2] ? ' aria-current="page"' : '',
			esc_html( $item[0] )
		);
	}
	$progress = is_singular( 'post' ) ? '<div class="phos-progress" data-phos-progress aria-hidden="true"><div class="phos-progress-fill"></div></div>' : '';

	return sprintf(
		'<div class="phos-bar"><a class="phos-mark" href="%1$s"><span class="phos-pcode" aria-hidden="true">P%2$s</span><span class="phos-mark-name">cotrim.dev</span></a><nav class="phos-nav" aria-label="Main"><ul>%3$s</ul></nav><div class="phos-bar-end"><span class="phos-clock"><span class="phos-clock-label">lisbon</span> <time data-phos-clock data-tz="Europe/Lisbon">--:--:--</time></span>%4$s<button class="phos-btn phos-cmd" type="button" data-palette-open aria-keyshortcuts="Meta+K Control+K /" aria-label="command palette" hidden><kbd data-palette-key>⌘K</kbd></button></div></div>%5$s',
		esc_url( home_url( '/' ) ),
		esc_html( cotrimdev_page_code() ),
		$nav,
		cotrimdev_setup_panel(),
		$progress
	);
}
add_shortcode( 'phos_header', 'cotrimdev_sc_header' );

function cotrimdev_setup_panel() {
	$group = function ( $legend, $name, $options ) {
		$out = '<fieldset><legend>' . esc_html( $legend ) . '</legend>';
		foreach ( $options as $value => $label ) {
			$out .= sprintf(
				'<label><input type="radio" name="phos-%1$s" value="%2$s"> <span>%3$s</span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				esc_html( $label )
			);
		}
		return $out . '</fieldset>';
	};
	return '<details class="phos-setup" data-phos-setup hidden><summary class="phos-btn" aria-label="Display setup">setup</summary><div class="phos-setup-panel"><p class="phos-setup-title">display setup</p>'
		. $group( 'phosphor', 'tube', array( 'p1' => 'P1 green', 'p3' => 'P3 amber', 'p4' => 'P4 white' ) )
		. $group( 'crt effects', 'fx', array( 'on' => 'on', 'off' => 'off' ) )
		. $group( 'hotkeys', 'keys', array( 'on' => 'on', 'off' => 'off' ) )
		. '</div></details>';
}

function cotrimdev_sc_portrait() {
	$path = get_stylesheet_directory() . '/assets/portrait.txt';
	if ( ! is_readable( $path ) ) {
		return '';
	}
	$tones = array(
		'.' => 1, ',' => 1, ':' => 1,
		';' => 2, '-' => 2, '~' => 2, '=' => 2,
		'+' => 3, '*' => 3, 'o' => 3,
		'#' => 4, '%' => 4, '@' => 4,
	);
	$lines = explode( "\n", rtrim( file_get_contents( $path ) ) );
	$out   = array();
	foreach ( $lines as $line ) {
		$html = '';
		$run  = '';
		$tone = 0;
		foreach ( str_split( $line ) as $ch ) {
			$t = isset( $tones[ $ch ] ) ? $tones[ $ch ] : 0;
			if ( $t !== $tone ) {
				$html .= $tone ? '<span class="t' . $tone . '">' . esc_html( $run ) . '</span>' : $run;
				$run   = '';
				$tone  = $t;
			}
			$run .= $ch;
		}
		$html .= $tone ? '<span class="t' . $tone . '">' . esc_html( $run ) . '</span>' : $run;
		$out[] = $html;
	}
	return '<div class="phos-portrait" data-phos-portrait role="img" aria-label="ASCII portrait of Bernardo Cotrim"><pre aria-hidden="true">' . implode( "\n", $out ) . '</pre></div>';
}
add_shortcode( 'con_portrait', 'cotrimdev_sc_portrait' );

function cotrimdev_reading_time( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) ceil( $words / 220 ) ) . ' min';
}

function cotrimdev_tags( $post_id ) {
	$terms = get_the_terms( $post_id, 'post_tag' );
	return is_array( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
}

function cotrimdev_register_post_meta() {
	register_post_meta(
		'post',
		'cotrim_number',
		array(
			'type'              => 'integer',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'absint',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
	cotrimdev_backfill_post_numbers();
}
add_action( 'init', 'cotrimdev_register_post_meta' );

function cotrimdev_backfill_post_numbers() {
	global $wpdb;
	if ( get_option( 'cotrimdev_numbers_backfilled' ) ) {
		return;
	}
	$numbered = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	if ( 0 === $numbered ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'ASC',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $i => $id ) {
			update_post_meta( $id, 'cotrim_number', $i + 1 );
		}
	}
	update_option( 'cotrimdev_numbers_backfilled', 1 );
}

function cotrimdev_assign_post_number( $new_status, $old_status, $post ) {
	global $wpdb;
	if ( 'publish' !== $new_status || 'publish' === $old_status || 'post' !== $post->post_type ) {
		return;
	}
	cotrimdev_backfill_post_numbers();
	if ( (int) get_post_meta( $post->ID, 'cotrim_number', true ) > 0 ) {
		return;
	}
	$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	update_post_meta( $post->ID, 'cotrim_number', $max + 1 );
}
add_action( 'transition_post_status', 'cotrimdev_assign_post_number', 10, 3 );

function cotrimdev_post_number( $post_id ) {
	$stored = (int) get_post_meta( $post_id, 'cotrim_number', true );
	if ( $stored > 0 ) {
		return $stored;
	}
	static $map = null;
	if ( null === $map ) {
		$all = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'ASC',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$map = array_flip( array_map( 'intval', $all ) );
		$map = array_map(
			function ( $i ) {
				return $i + 1;
			},
			$map
		);
	}
	return isset( $map[ (int) $post_id ] ) ? $map[ (int) $post_id ] : 0;
}

function cotrimdev_render_row( $post_id, $excerpt = false ) {
	$summary = $excerpt ? get_post_field( 'post_excerpt', $post_id ) : '';
	return sprintf(
		'<li class="phos-row" data-tag="%1$s"><a href="%2$s"><span class="phos-row-num">%3$03d</span><span class="phos-row-title"><span style="view-transition-name:phos-post-%4$d">%5$s</span></span><span class="phos-row-lead" aria-hidden="true"></span><span class="phos-row-meta"><time datetime="%6$s">%7$s</time><span class="phos-row-read">%8$s</span></span></a>%9$s</li>',
		esc_attr( implode( ' ', cotrimdev_tags( $post_id ) ) ),
		esc_url( get_permalink( $post_id ) ),
		(int) cotrimdev_post_number( $post_id ),
		(int) $post_id,
		esc_html( get_the_title( $post_id ) ),
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( 'Y.m.d', $post_id ) ),
		esc_html( cotrimdev_reading_time( $post_id ) ),
		$summary ? '<p class="phos-row-excerpt">' . esc_html( $summary ) . '</p>' : ''
	);
}

function cotrimdev_sc_postlist( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5 ), $atts, 'con_postlist' );
	$ids  = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['count'],
			'fields'         => 'ids',
		)
	);
	if ( empty( $ids ) ) {
		return '<p class="phos-empty">No posts yet.</p>';
	}
	return '<ol class="phos-list" reversed>' . implode( '', array_map( 'cotrimdev_render_row', $ids ) ) . '</ol>';
}
add_shortcode( 'con_postlist', 'cotrimdev_sc_postlist' );

function cotrimdev_sc_archive_header() {
	$total = (int) wp_count_posts( 'post' )->publish;
	$first = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'order' => 'ASC', 'fields' => 'ids' ) );
	$start = $first ? get_the_date( 'Y', $first[0] ) : gmdate( 'Y' );
	return sprintf(
		'<p class="phos-prompt"><span class="phos-sign">~ $</span> ls -l blog/</p><h1 class="phos-h1">Writing</h1><p class="phos-sub">%1$d %2$s since %3$s. Mostly about building developer tools, working with AI agents, and shipping small, durable things.</p>',
		$total,
		1 === $total ? 'file' : 'files',
		esc_html( $start )
	);
}
add_shortcode( 'con_archive_header', 'cotrimdev_sc_archive_header' );

function cotrimdev_sc_filter() {
	$terms = get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$out = '<div class="phos-filter" data-phos-filter role="group" aria-label="Filter posts by tag"><button type="button" class="phos-chip" data-filter="all" aria-pressed="true">all</button>';
	foreach ( $terms as $t ) {
		$out .= sprintf( '<button type="button" class="phos-chip" data-filter="%1$s" aria-pressed="false">%1$s</button>', esc_attr( $t->slug ) );
	}
	return $out . '</div>';
}
add_shortcode( 'phos_filter', 'cotrimdev_sc_filter' );

function cotrimdev_sc_archive_list( $atts ) {
	$atts  = shortcode_atts( array( 'archive' => '0' ), $atts, 'con_archive_list' );
	$query = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	);
	if ( '1' === (string) $atts['archive'] && ( is_tag() || is_category() ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$query['tax_query'] = array(
				array(
					'taxonomy' => $term->taxonomy,
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			);
		}
	}
	$ids = get_posts( $query );
	if ( empty( $ids ) ) {
		return '<p class="phos-empty">No posts yet.</p>';
	}

	$groups = array();
	foreach ( $ids as $id ) {
		$groups[ get_the_date( 'Y', $id ) ][] = $id;
	}
	krsort( $groups );

	$out = '<div class="phos-archive" data-phos-list>';
	foreach ( $groups as $year => $group ) {
		$count = count( $group );
		$out  .= sprintf(
			'<section class="phos-year" data-year-group aria-labelledby="y%1$s"><h2 class="phos-year-head" id="y%1$s"><span>%1$s</span><span class="phos-year-count">%2$d %3$s</span></h2><ol class="phos-list">',
			esc_attr( $year ),
			$count,
			1 === $count ? 'file' : 'files'
		);
		foreach ( $group as $id ) {
			$out .= cotrimdev_render_row( $id, true );
		}
		$out .= '</ol></section>';
	}
	return $out . '</div>';
}
add_shortcode( 'con_archive_list', 'cotrimdev_sc_archive_list' );

function cotrimdev_sc_post_meta() {
	$id = get_the_ID();
	return sprintf(
		'<p class="phos-meta"><span class="phos-meta-num">#%1$03d</span><time datetime="%2$s">%3$s</time><span>%4$s read</span></p>',
		(int) cotrimdev_post_number( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'Y.m.d', $id ) ),
		esc_html( cotrimdev_reading_time( $id ) )
	);
}
add_shortcode( 'con_post_meta', 'cotrimdev_sc_post_meta' );

function cotrimdev_sc_post_rail() {
	$id = get_the_ID();
	return sprintf(
		'<aside class="phos-rail" aria-label="Post details"><div class="phos-rail-inner"><a class="phos-back" href="%1$s"><span class="phos-sign">~ $</span> cd ..</a><p class="phos-rail-num" aria-hidden="true">%2$03d</p><dl class="phos-rail-meta"><div><dt>date</dt><dd><time datetime="%3$s">%4$s</time></dd></div><div><dt>read</dt><dd>%5$s</dd></div></dl><nav class="phos-toc" data-phos-toc aria-label="Contents" hidden><p class="phos-toc-head">contents</p><ol></ol></nav></div></aside>',
		esc_url( home_url( '/blog/' ) ),
		(int) cotrimdev_post_number( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'Y.m.d', $id ) ),
		esc_html( cotrimdev_reading_time( $id ) )
	);
}
add_shortcode( 'con_post_rail', 'cotrimdev_sc_post_rail' );

function cotrimdev_sc_post_breadcrumbs() {
	return sprintf( '<a class="phos-back phos-back--inline" href="%s"><span class="phos-sign">~ $</span> cd ..</a>', esc_url( home_url( '/blog/' ) ) );
}
add_shortcode( 'con_post_breadcrumbs', 'cotrimdev_sc_post_breadcrumbs' );

function cotrimdev_sc_post_dek() {
	$excerpt = get_post_field( 'post_excerpt', get_the_ID() );
	return $excerpt ? '<p class="phos-dek">' . esc_html( $excerpt ) . '</p>' : '';
}
add_shortcode( 'con_post_dek', 'cotrimdev_sc_post_dek' );

function cotrimdev_sc_post_tags() {
	$terms = get_the_terms( get_the_ID(), 'post_tag' );
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return '';
	}
	$links = '';
	foreach ( $terms as $t ) {
		$links .= sprintf( '<a class="phos-chip" href="%1$s">%2$s</a>', esc_url( get_term_link( $t ) ), esc_html( $t->slug ) );
	}
	return '<div class="phos-post-tags"><span class="phos-sign">tags</span>' . $links . '</div>';
}
add_shortcode( 'con_post_tags', 'cotrimdev_sc_post_tags' );

function cotrimdev_sc_post_prevnext() {
	$prev = get_previous_post();
	$next = get_next_post();
	if ( ! $prev && ! $next ) {
		return '';
	}
	$card = function ( $post, $dir ) {
		if ( ! $post ) {
			return '<span></span>';
		}
		return sprintf(
			'<a class="phos-pn phos-pn--%1$s" href="%2$s"><span class="phos-pn-dir">%3$s #%4$03d</span><span class="phos-pn-title" style="view-transition-name:phos-post-%5$d">%6$s</span></a>',
			$dir,
			esc_url( get_permalink( $post->ID ) ),
			'prev' === $dir ? '&larr; prev' : 'next &rarr;',
			(int) cotrimdev_post_number( $post->ID ),
			(int) $post->ID,
			esc_html( get_the_title( $post->ID ) )
		);
	};
	return '<nav class="phos-prevnext" aria-label="More posts">' . $card( $prev, 'prev' ) . $card( $next, 'next' ) . '</nav>';
}
add_shortcode( 'con_post_prevnext', 'cotrimdev_sc_post_prevnext' );

function cotrimdev_sc_404_path() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	return esc_html( $path ? untrailingslashit( $path ) : '/that-page' );
}
add_shortcode( 'phos_404_path', 'cotrimdev_sc_404_path' );

function cotrimdev_sc_modified() {
	return sprintf( '<time datetime="%1$s">%2$s</time>', esc_attr( get_the_modified_date( 'c' ) ), esc_html( get_the_modified_date( 'Y.m.d' ) ) );
}
add_shortcode( 'phos_modified', 'cotrimdev_sc_modified' );
