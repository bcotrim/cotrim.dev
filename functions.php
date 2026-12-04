<?php
/**
 * Cotrim Azulejo theme functions.
 *
 * @package Cotrim_Azulejo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrim_craft_assets() {
	$version = wp_get_theme()->get( 'Version' );
	$base    = get_stylesheet_directory_uri() . '/assets/';

	wp_enqueue_style( 'cotrim-azulejo', $base . 'css/craft.css', array(), $version );
	wp_enqueue_script(
		'cotrim-azulejo',
		$base . 'js/craft.js',
		array(),
		$version,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cotrim_craft_assets' );

// Replaces the parent's pluggable enqueue: its style.css forces 1px !important link underlines.
function twentytwentyfive_enqueue_styles() {}

function cotrim_craft_theme_boot() {
	echo "<script>(function(d){d.dataset.js='';var t;try{t=localStorage.getItem('cotrim-theme')}catch(e){}if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';d.dataset.theme=t})(document.documentElement)</script>\n";
}
add_action( 'wp_head', 'cotrim_craft_theme_boot', 1 );

function cotrim_craft_preload_font() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_stylesheet_directory_uri() . '/assets/fonts/geist-latin-wght-normal.woff2' )
	);
}
add_action( 'wp_head', 'cotrim_craft_preload_font', 2 );

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );

function cotrim_craft_body_class( $classes ) {
	$classes[] = 'craft';
	return $classes;
}
add_filter( 'body_class', 'cotrim_craft_body_class' );

function cotrim_craft_post_title( $content ) {
	if ( ! is_singular( 'post' ) ) {
		return $content;
	}
	return preg_replace( '/^<h1\b/', '<h1 style="view-transition-name:craft-post-' . (int) get_queried_object_id() . '"', ltrim( $content ), 1 );
}
add_filter( 'render_block_core/post-title', 'cotrim_craft_post_title' );

function cotrim_craft_sidenotes( $content ) {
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
			return $m[0] . '<span class="craft-sidenote" role="note"><span class="craft-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
		},
		$content
	);
}
add_filter( 'render_block_core/post-content', 'cotrim_craft_sidenotes' );

function cotrim_craft_heading_id( $base, $keep = false ) {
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

function cotrim_craft_reset_heading_ids( $pre, $block ) {
	if ( 'core/post-content' === $block['blockName'] ) {
		cotrim_craft_heading_id( null );
	}
	return $pre;
}
add_filter( 'pre_render_block', 'cotrim_craft_reset_heading_ids', 10, 2 );

function cotrim_craft_heading_anchor( $html ) {
	if ( ! is_singular( 'post' ) || ! preg_match( '#^\s*<h([2-4])\b([^>]*)>(.*)</h\1>\s*$#s', $html, $m ) ) {
		return $html;
	}
	$attrs = $m[2];
	$label = trim( wp_strip_all_tags( $m[3] ) );
	if ( preg_match( '#\bid="([^"]+)"#', $attrs, $existing ) ) {
		$id = cotrim_craft_heading_id( $existing[1], true );
	} else {
		$id    = cotrim_craft_heading_id( sanitize_title( $label ) );
		$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
	}
	return sprintf(
		'<h%1$s%2$s><a class="craft-anchor" href="#%4$s" aria-hidden="true" tabindex="-1">#</a>%3$s</h%1$s>',
		$m[1],
		$attrs,
		$m[3],
		esc_attr( $id )
	);
}
add_filter( 'render_block_core/heading', 'cotrim_craft_heading_anchor' );

function cotrim_craft_reading_time( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) ceil( $words / 220 ) ) . ' min';
}

function cotrim_craft_register_post_meta() {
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
	cotrim_craft_backfill_post_numbers();
}
add_action( 'init', 'cotrim_craft_register_post_meta' );

function cotrim_craft_backfill_post_numbers() {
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

function cotrim_craft_assign_post_number( $new_status, $old_status, $post ) {
	global $wpdb;
	if ( 'publish' !== $new_status || 'publish' === $old_status || 'post' !== $post->post_type ) {
		return;
	}
	cotrim_craft_backfill_post_numbers();
	if ( (int) get_post_meta( $post->ID, 'cotrim_number', true ) > 0 ) {
		return;
	}
	$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	update_post_meta( $post->ID, 'cotrim_number', $max + 1 );
}
add_action( 'transition_post_status', 'cotrim_craft_assign_post_number', 10, 3 );

function cotrim_craft_post_number( $post_id ) {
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
	}
	return isset( $map[ (int) $post_id ] ) ? $map[ (int) $post_id ] + 1 : 0;
}

function cotrim_craft_tile_wall( $atts ) {
	$a     = shortcode_atts(
		array(
			'cols'    => 8,
			'rows'    => 8,
			'missing' => -1,
			'caption' => 'Azulejo. Move across it, or tap, to turn the tiles.',
		),
		$atts,
		'craft_tiles'
	);
	$cols  = max( 1, (int) $a['cols'] );
	$rows  = max( 1, (int) $a['rows'] );
	$tiles = '';
	for ( $y = 0; $y < $rows; $y++ ) {
		for ( $x = 0; $x < $cols; $x++ ) {
			$i      = $y * $cols + $x;
			$tiles .= $i === (int) $a['missing']
				? '<span class="craft-tile is-missing"></span>'
				: '<span class="craft-tile" style="--q:' . ( ( $x + $y ) % 2 ) . '"></span>';
		}
	}
	return sprintf(
		'<figure class="craft-wallwrap"><div class="craft-wall" style="--cols:%1$d" data-craft-wall data-cols="%1$d" role="img" aria-label="A wall of blue and white azulejo tiles. Each tile turns a quarter as you move across it.">%2$s</div><figcaption class="craft-wallcap"><span>%3$s</span><button type="button" class="craft-wallbtn" data-craft-shuffle hidden>Shuffle</button></figcaption></figure>',
		$cols,
		$tiles,
		esc_html( $a['caption'] )
	);
}
add_shortcode( 'craft_tiles', 'cotrim_craft_tile_wall' );

function cotrim_craft_nav() {
	$items = array(
		array( 'Writing', home_url( '/blog/' ), is_home() || is_singular( 'post' ) || is_archive() || is_search() ),
		array( 'Now', home_url( '/now/' ), is_page( 'now' ) ),
	);
	$out = '';
	foreach ( $items as $item ) {
		$out .= sprintf(
			'<a href="%1$s"%2$s>%3$s</a>',
			esc_url( $item[1] ),
			$item[2] ? ' aria-current="page"' : '',
			esc_html( $item[0] )
		);
	}
	return '<nav class="craft-nav" aria-label="Primary">' . $out . '</nav>';
}
add_shortcode( 'craft_nav', 'cotrim_craft_nav' );

function cotrim_craft_row( $post_id, $date_format ) {
	$excerpt = get_post_field( 'post_excerpt', $post_id );
	return sprintf(
		'<li><a class="craft-row" href="%1$s"><span class="craft-row-num" aria-hidden="true">%2$03d</span><span class="craft-row-title"><span style="view-transition-name:craft-post-%3$d">%4$s</span>%5$s</span><span class="craft-row-meta"><time datetime="%6$s">%7$s</time><span aria-hidden="true"> · </span><span>%8$s<span class="screen-reader-text"> read</span></span></span><svg class="craft-row-arrow" viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4"/></svg></a></li>',
		esc_url( get_permalink( $post_id ) ),
		(int) cotrim_craft_post_number( $post_id ),
		(int) $post_id,
		esc_html( get_the_title( $post_id ) ),
		$excerpt ? '<small>' . esc_html( $excerpt ) . '</small>' : '',
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( $date_format, $post_id ) ),
		esc_html( cotrim_craft_reading_time( $post_id ) )
	);
}

function cotrim_craft_posts( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5 ), $atts, 'craft_posts' );
	$ids  = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['count'],
			'fields'         => 'ids',
		)
	);
	if ( ! $ids ) {
		return '<p class="craft-empty">Nothing published yet.</p>';
	}
	$rows = '';
	foreach ( $ids as $id ) {
		$rows .= cotrim_craft_row( $id, 'j M Y' );
	}
	return '<ol class="craft-rows" reversed>' . $rows . '</ol>';
}
add_shortcode( 'craft_posts', 'cotrim_craft_posts' );

function cotrim_craft_archive() {
	$vars = ( is_archive() || is_search() ) ? $GLOBALS['wp_query']->query : array();
	$ids  = get_posts(
		array_merge(
			$vars,
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'paged'          => 0,
				'fields'         => 'ids',
			)
		)
	);
	if ( ! $ids ) {
		return '<p class="craft-empty">Nothing here yet.</p>';
	}
	$groups = array();
	foreach ( $ids as $id ) {
		$groups[ get_the_date( 'Y', $id ) ][] = $id;
	}
	krsort( $groups );
	$out = '';
	foreach ( $groups as $year => $group ) {
		$rows = '';
		foreach ( $group as $id ) {
			$rows .= cotrim_craft_row( $id, 'j M' );
		}
		$count = count( $group );
		$out  .= sprintf(
			'<section class="craft-year" aria-labelledby="y-%1$s"><h2 class="craft-year-label" id="y-%1$s">%1$s <span>%2$d %3$s</span></h2><ol class="craft-rows">%4$s</ol></section>',
			esc_attr( $year ),
			$count,
			1 === $count ? 'post' : 'posts',
			$rows
		);
	}
	return '<div class="craft-archive">' . $out . '</div>';
}
add_shortcode( 'craft_archive', 'cotrim_craft_archive' );

function cotrim_craft_blog_intro() {
	$total = (int) wp_count_posts( 'post' )->publish;
	$first = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);
	$since = $first ? get_the_date( 'F Y', $first[0] ) : '';
	return sprintf(
		'<p class="craft-lede">Build logs from making developer tools, working with AI agents, and the numbers behind both. <span class="craft-count">%1$d %2$s since %3$s.</span></p>',
		$total,
		1 === $total ? 'post' : 'posts',
		esc_html( $since )
	);
}
add_shortcode( 'craft_blog_intro', 'cotrim_craft_blog_intro' );

function cotrim_craft_post_meta() {
	$id     = get_the_ID();
	$author = (int) get_post_field( 'post_author', $id );
	return sprintf(
		'<p class="craft-meta"><a href="%1$s" class="craft-back"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M13 8H3M7 4 3 8l4 4"/></svg>Writing</a><span class="craft-meta-sep" aria-hidden="true"></span><span>No. %2$03d</span><span aria-hidden="true">·</span><time datetime="%3$s">%4$s</time><span aria-hidden="true">·</span><span>%5$s read</span><span aria-hidden="true">·</span><span>by <a href="%6$s">%7$s</a></span></p>',
		esc_url( home_url( '/blog/' ) ),
		(int) cotrim_craft_post_number( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'j F Y', $id ) ),
		esc_html( cotrim_craft_reading_time( $id ) ),
		esc_url( get_author_posts_url( $author ) ),
		esc_html( get_the_author_meta( 'display_name', $author ) )
	);
}
add_shortcode( 'craft_post_meta', 'cotrim_craft_post_meta' );

function cotrim_craft_post_dek() {
	$excerpt = get_post_field( 'post_excerpt', get_the_ID() );
	return $excerpt ? '<p class="craft-dek">' . esc_html( $excerpt ) . '</p>' : '';
}
add_shortcode( 'craft_post_dek', 'cotrim_craft_post_dek' );

function cotrim_craft_post_tags() {
	$terms = get_the_terms( get_the_ID(), 'post_tag' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return '';
	}
	$links = '';
	foreach ( $terms as $t ) {
		$links .= sprintf( '<a href="%1$s">%2$s</a>', esc_url( get_term_link( $t ) ), esc_html( $t->name ) );
	}
	return '<p class="craft-tags"><span class="screen-reader-text">Tags: </span>' . $links . '</p>';
}
add_shortcode( 'craft_post_tags', 'cotrim_craft_post_tags' );

function cotrim_craft_post_nav() {
	$cells = array(
		array( get_previous_post(), 'Older', 'prev' ),
		array( get_next_post(), 'Newer', 'next' ),
	);
	$out   = '';
	foreach ( $cells as $cell ) {
		if ( ! $cell[0] ) {
			$out .= '<span></span>';
			continue;
		}
		$out .= sprintf(
			'<a class="craft-pn craft-pn--%1$s" href="%2$s"><span class="craft-pn-label">%3$s · No. %4$03d</span><span class="craft-pn-title" style="view-transition-name:craft-post-%5$d">%6$s</span></a>',
			$cell[2],
			esc_url( get_permalink( $cell[0] ) ),
			$cell[1],
			(int) cotrim_craft_post_number( $cell[0]->ID ),
			(int) $cell[0]->ID,
			esc_html( get_the_title( $cell[0] ) )
		);
	}
	return '<nav class="craft-postnav" aria-label="More posts">' . $out . '</nav>';
}
add_shortcode( 'craft_post_nav', 'cotrim_craft_post_nav' );

function cotrim_craft_years( $atts ) {
	$since = (int) shortcode_atts( array( 'since' => 2011 ), $atts )['since'];
	return (string) ( (int) wp_date( 'Y' ) - $since );
}
add_shortcode( 'craft_years', 'cotrim_craft_years' );

function cotrim_craft_year() {
	return wp_date( 'Y' );
}
add_shortcode( 'craft_year', 'cotrim_craft_year' );

function cotrim_craft_updated_fallback( $html, $block ) {
	if ( 'modified' !== ( $block['attrs']['displayType'] ?? '' ) || '' !== trim( wp_strip_all_tags( $html ) ) ) {
		return $html;
	}
	$block['attrs']['displayType'] = 'date';
	return render_block( $block );
}
add_filter( 'render_block_core/post-date', 'cotrim_craft_updated_fallback', 10, 2 );

function cotrim_craft_subscribe( $atts ) {
	$form = do_blocks( '<!-- wp:jetpack/subscriptions {"submitButtonText":"Subscribe","subscribePlaceholder":"Your email","showSubscribersTotal":false} /-->' );
	if ( '' === trim( $form ) ) {
		return '';
	}
	$id = shortcode_atts( array( 'id' => '' ), $atts )['id'];
	return sprintf(
		'<div class="craft-subscribe"%1$s><p class="craft-subscribe-label">Get new posts by email.</p>%2$s</div>',
		$id ? ' id="' . esc_attr( $id ) . '"' : '',
		$form
	);
}
add_shortcode( 'craft_subscribe', 'cotrim_craft_subscribe' );

function cotrim_craft_og_card( $tags ) {
	if ( is_singular() && has_post_thumbnail() ) {
		return $tags;
	}
	$card = get_theme_file_uri( 'assets/og.png' );
	$tags['og:image']        = $card;
	$tags['og:image:width']  = 1200;
	$tags['og:image:height'] = 630;
	$tags['og:image:alt']    = 'cotrim.dev: Bernardo Cotrim, software engineer at Automattic';
	$tags['twitter:image']   = $card;
	$tags['twitter:card']    = 'summary_large_image';
	unset( $tags['og:image:secure_url'], $tags['twitter:image:alt'] );
	if ( is_home() && ! is_front_page() ) {
		$tags['og:title'] = 'Writing – cotrim.dev';
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'cotrim_craft_og_card', 20 );
