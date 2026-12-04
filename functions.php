<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrimdev_enqueue_assets() {
	$theme   = wp_get_theme();
	$version = $theme->get( 'Version' );

	wp_enqueue_style(
		'twentytwentyfive-style',
		get_template_directory_uri() . '/style.css',
		array(),
		$theme->parent() ? $theme->parent()->get( 'Version' ) : $version
	);

	wp_enqueue_style(
		'cotrim-editorial-sol-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'twentytwentyfive-style' ),
		$version
	);

	wp_enqueue_style(
		'cotrim-editorial-sol-layout',
		get_stylesheet_directory_uri() . '/assets/css/editorial.css',
		array( 'cotrim-editorial-sol-style' ),
		$version
	);

	if ( is_singular( 'post' ) ) {
		wp_enqueue_script( 'cotrim-editorial-sol-reading', get_stylesheet_directory_uri() . '/assets/js/reading.js', array(), $version, true );
	}
}
add_action( 'wp_enqueue_scripts', 'cotrimdev_enqueue_assets' );

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );

function cotrimdev_body_class( $classes ) {
	$classes[] = 'cotrim-editorial-sol';
	return $classes;
}
add_filter( 'body_class', 'cotrimdev_body_class' );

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
			return $m[0] . '<span class="con-sidenote" role="note"><span class="con-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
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
		'<h%1$s%2$s>%3$s<a class="con-anchor" href="#%4$s" aria-label="%5$s">#</a></h%1$s>',
		$m[1],
		$attrs,
		$m[3],
		esc_attr( $id ),
		esc_attr( 'Link to section: ' . $label )
	);
}
add_filter( 'render_block_core/heading', 'cotrimdev_heading_anchor' );

function cotrimdev_reading_time( $post_id ) {
	$content = get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( $content ) );
	$minutes = max( 1, (int) ceil( $words / 220 ) );
	return $minutes . 'm';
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
		$map = array();
		foreach ( $all as $i => $id ) {
			$map[ (int) $id ] = $i + 1;
		}
	}
	return isset( $map[ (int) $post_id ] ) ? $map[ (int) $post_id ] : 0;
}

function cotrimdev_render_row( $post_id ) {
	return sprintf(
		'<a class="con-row" href="%1$s"><span class="issue">No. %2$03d</span><span class="row-title">%3$s</span><time datetime="%4$s">%5$s</time></a>',
		esc_url( get_permalink( $post_id ) ),
		cotrimdev_post_number( $post_id ),
		esc_html( get_the_title( $post_id ) ),
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( 'j M Y', $post_id ) )
	);
}

function cotrimdev_sc_postlist( $atts ) {
	$atts  = shortcode_atts( array( 'count' => 5 ), $atts, 'con_postlist' );
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['count'],
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
		)
	);

	if ( empty( $posts ) ) {
		return '<div class="con-postlist"><p style="color:var(--mute);font-family:var(--sans)">No posts yet.</p></div>';
	}

	$rows = '';
	foreach ( $posts as $id ) {
		$rows .= cotrimdev_render_row( $id );
	}
	return '<div class="con-postlist">' . $rows . '</div>';
}
add_shortcode( 'con_postlist', 'cotrimdev_sc_postlist' );

function cotrimdev_sc_archive_list( $atts ) {
	$atts = shortcode_atts( array( 'archive' => '0' ), $atts, 'con_archive_list' );

	$query = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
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

	$post_ids = get_posts( $query );

	if ( empty( $post_ids ) ) {
		return '<div class="con-postlist"><p style="color:var(--mute);font-family:var(--sans)">No posts yet.</p></div>';
	}
	$groups = array();
	foreach ( $post_ids as $id ) {
		$y = get_the_date( 'Y', $id );
		$groups[ $y ][] = $id;
	}
	krsort( $groups );

	$out  = '<div class="con-postlist">';
	foreach ( $groups as $year => $ids ) {
		$out  .= sprintf(
			'<div data-year-group="%1$s"><h2 class="con-year">%1$s</h2>',
			esc_attr( $year )
		);
		foreach ( $ids as $id ) {
			$out .= cotrimdev_render_row( $id );
		}
		$out .= '</div>';
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'con_archive_list', 'cotrimdev_sc_archive_list' );


function cotrimdev_sc_post_breadcrumbs() {
	return '<a class="con-back" href="' . esc_url( home_url( '/blog/' ) ) . '">← All issues</a>';
}
add_shortcode( 'con_post_breadcrumbs', 'cotrimdev_sc_post_breadcrumbs' );

function cotrimdev_sc_post_meta() {
	return sprintf(
		'<p class="con-meta"><span class="issue">No. %1$03d</span><time datetime="%2$s">%3$s</time><span>%4$s read</span></p>',
		cotrimdev_post_number( get_the_ID() ),
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date( 'j M Y' ) ),
		esc_html( str_replace( 'm', ' min', cotrimdev_reading_time( get_the_ID() ) ) )
	);
}
add_shortcode( 'con_post_meta', 'cotrimdev_sc_post_meta' );

function cotrimdev_sc_post_dek() {
	$id      = get_the_ID();
	$excerpt = get_post_field( 'post_excerpt', $id );
	if ( empty( $excerpt ) ) {
		return '';
	}
	return '<p class="con-dek">' . esc_html( $excerpt ) . '</p>';
}
add_shortcode( 'con_post_dek', 'cotrimdev_sc_post_dek' );

function cotrimdev_sc_post_tags() {
	$id    = get_the_ID();
	$terms = get_the_terms( $id, 'post_tag' );
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return '';
	}
	$links   = '';
	foreach ( $terms as $t ) {
		$links .= sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( get_term_link( $t ) ),
			esc_html( $t->slug )
		);
	}
	return '<div class="con-post-tags">' . $links . '</div>';
}
add_shortcode( 'con_post_tags', 'cotrimdev_sc_post_tags' );

function cotrimdev_sc_post_prevnext() {
	$prev = get_previous_post();
	$next = get_next_post();
	if ( ! $prev && ! $next ) {
		return '';
	}

	$out = '<nav class="con-prevnext">';
	if ( $prev ) {
		$out .= sprintf(
			'<a class="con-prevnext-card con-prevnext-card--prev" href="%1$s"><span class="con-prevnext-eyebrow">← #%2$03d</span><span class="con-prevnext-title">%3$s</span></a>',
			esc_url( get_permalink( $prev->ID ) ),
			(int) cotrimdev_post_number( $prev->ID ),
			esc_html( get_the_title( $prev->ID ) )
		);
	} else {
		$out .= '<span></span>';
	}
	if ( $next ) {
		$out .= sprintf(
			'<a class="con-prevnext-card con-prevnext-card--next" href="%1$s"><span class="con-prevnext-eyebrow">#%2$03d →</span><span class="con-prevnext-title">%3$s</span></a>',
			esc_url( get_permalink( $next->ID ) ),
			(int) cotrimdev_post_number( $next->ID ),
			esc_html( get_the_title( $next->ID ) )
		);
	} else {
		$out .= '<span></span>';
	}
	$out .= '</nav>';
	return $out;
}
add_shortcode( 'con_post_prevnext', 'cotrimdev_sc_post_prevnext' );

function cotrim_editorial_latest() {
	$posts = get_posts( array( 'posts_per_page' => 1 ) );
	if ( ! $posts ) {
		return '';
	}
	$id = $posts[0]->ID;
	return sprintf(
		'<a class="issue-cover" href="%1$s"><span class="cover-label">Latest issue</span><span class="cover-number" aria-hidden="true">%2$03d</span><span class="cover-title">%3$s <span aria-hidden="true">↗</span></span></a>',
		esc_url( get_permalink( $id ) ),
		cotrimdev_post_number( $id ),
		esc_html( get_the_title( $id ) )
	);
}
add_shortcode( 'editorial_latest', 'cotrim_editorial_latest' );

function cotrim_editorial_link( $atts ) {
	$atts = shortcode_atts( array( 'path' => '/', 'label' => 'Home' ), $atts );
	return '<a href="' . esc_url( home_url( $atts['path'] ) ) . '">' . esc_html( $atts['label'] ) . '</a>';
}
add_shortcode( 'editorial_link', 'cotrim_editorial_link' );
