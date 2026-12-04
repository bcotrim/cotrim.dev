<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrim_craft_sol_assets() {
	wp_enqueue_style( 'cotrim-craft-sol', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'cotrim_craft_sol_assets' );

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );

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

function cotrimdev_render_row( $post_id ) {
	return sprintf(
		'<a class="con-row" href="%1$s"><span>%2$s</span><time datetime="%3$s">%4$s</time><span class="row-arrow" aria-hidden="true">→</span></a>',
		esc_url( get_permalink( $post_id ) ),
		esc_html( get_the_title( $post_id ) ),
		esc_attr( get_the_date( 'Y-m-d', $post_id ) ),
		esc_html( get_the_date( 'M j, Y', $post_id ) )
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
		return '<div class="con-postlist"><p>No posts yet.</p></div>';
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
		return '<div class="con-postlist"><p>No posts yet.</p></div>';
	}

	$groups = array();
	foreach ( $post_ids as $id ) {
		$y = get_the_date( 'Y', $id );
		$groups[ $y ][] = $id;
	}
	krsort( $groups );

	$out  = '<div class="con-postlist">';
	foreach ( $groups as $year => $ids ) {
		$out .= '<section class="year-group"><h2>' . esc_html( $year ) . '</h2>';
		foreach ( $ids as $id ) {
			$out .= cotrimdev_render_row( $id );
		}
		$out .= '</section>';
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'con_archive_list', 'cotrimdev_sc_archive_list' );

function cotrimdev_sc_post_breadcrumbs() {
	return '<a class="con-back" href="' . esc_url( home_url( '/blog/' ) ) . '">← All writing</a>';
}
add_shortcode( 'con_post_breadcrumbs', 'cotrimdev_sc_post_breadcrumbs' );

function cotrimdev_sc_post_meta() {
	return sprintf(
		'<div class="con-meta"><time datetime="%1$s">%2$s</time> · %3$d min read</div>',
		esc_attr( get_the_date( 'Y-m-d' ) ),
		esc_html( get_the_date( 'F j, Y' ) ),
		(int) cotrimdev_reading_time( get_the_ID() )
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
			esc_html( $t->name )
		);
	}
	return '<div class="con-post-tags">' . $links . '</div>';
}
add_shortcode( 'con_post_tags', 'cotrimdev_sc_post_tags' );

function cotrimdev_sc_post_prevnext() {
	$posts = array( 'Previous post' => get_previous_post(), 'Next post' => get_next_post() );
	$links = '';
	foreach ( $posts as $label => $post ) {
		if ( $post ) {
			$links .= sprintf(
				'<a href="%1$s"><small>%2$s</small>%3$s</a>',
				esc_url( get_permalink( $post ) ),
				esc_html( $label ),
				esc_html( get_the_title( $post ) )
			);
		}
	}
	return $links ? '<nav class="con-prevnext" aria-label="Adjacent posts">' . $links . '</nav>' : '';
}
add_shortcode( 'con_post_prevnext', 'cotrimdev_sc_post_prevnext' );

function cotrim_craft_sol_scroll_regions( $content ) {
	if ( ! is_singular() ) {
		return $content;
	}

	$html = new WP_HTML_Tag_Processor( $content );
	while ( $html->next_tag() ) {
		$is_table = $html->has_class( 'wp-block-table' );
		$is_code  = $html->has_class( 'wp-block-code' ) || $html->has_class( 'wp-block-preformatted' );
		if ( ! $is_table && ! $is_code ) {
			continue;
		}
		$html->set_attribute( 'tabindex', '0' );
		$html->set_attribute( 'role', 'region' );
		$html->set_attribute( 'aria-label', $is_table ? 'Table' : 'Code block' );
	}
	return $html->get_updated_html();
}
add_filter( 'render_block_core/post-content', 'cotrim_craft_sol_scroll_regions' );
