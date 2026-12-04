<?php
/**
 * Cotrim Editorial (Opus) theme functions.
 *
 * @package Cotrim_Editorial_Opus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrimed_enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );
	$base    = get_stylesheet_directory_uri();

	wp_dequeue_style( 'twentytwentyfive-style' );
	wp_enqueue_style( 'cotrim-editorial-opus', $base . '/style.css', array(), $version );
	wp_style_add_data( 'cotrim-editorial-opus', 'path', get_stylesheet_directory() . '/style.css' );
	wp_enqueue_script(
		'cotrim-editorial-opus',
		$base . '/assets/js/editorial.js',
		array(),
		$version,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cotrimed_enqueue_assets', 20 );

add_filter(
	'styles_inline_size_limit',
	function () {
		return 40000;
	}
);
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

function cotrimed_preload_font() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_stylesheet_directory_uri() . '/assets/fonts/newsreader-latin-wght-normal.woff2' )
	);
}
add_action( 'wp_head', 'cotrimed_preload_font', 1 );

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

function cotrimed_register_now_pattern() {
	register_block_pattern(
		'cotrim-editorial-opus/now',
		array(
			'title'      => __( 'Now page', 'cotrim-editorial-opus' ),
			'postTypes'  => array( 'page' ),
			'blockTypes' => array( 'core/post-content' ),
			'categories' => array( 'text' ),
			'content'    => cotrimed_now_pattern_content(),
		)
	);
}
add_action( 'init', 'cotrimed_register_now_pattern' );

function cotrimed_now_pattern_content() {
	$sections = array(
		'Working on' => 'TODO: what you are building at work and on the side this month.',
		'Reading'    => 'TODO: the book, paper or blog you are reading.',
		'Doing'      => 'TODO: life outside the screen. Family, the dog, the weekend.',
		'Where'      => 'Portugal. TODO: city, or what is around right now.',
	);
	$out = '';
	foreach ( $sections as $heading => $body ) {
		$out .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$heading}</h2>\n<!-- /wp:heading -->\n\n";
		$body = str_replace( 'TODO:', '<mark>TODO</mark>:', $body );
		$out .= "<!-- wp:paragraph -->\n<p>{$body}</p>\n<!-- /wp:paragraph -->\n\n";
	}
	return $out;
}

function cotrimed_post_title_transition( $content ) {
	if ( ! is_singular( 'post' ) ) {
		return $content;
	}
	return preg_replace( '/^<h1\b/', '<h1 style="view-transition-name:ed-post-' . (int) get_queried_object_id() . '"', ltrim( $content ), 1 );
}
add_filter( 'render_block_core/post-title', 'cotrimed_post_title_transition' );

function cotrimed_sidenotes( $content ) {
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
			return $m[0] . '<span class="ed-sidenote" role="note"><span class="ed-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
		},
		$content
	);
}
add_filter( 'render_block_core/post-content', 'cotrimed_sidenotes' );

function cotrimed_heading_id( $base, $keep = false ) {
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

function cotrimed_reset_heading_ids( $pre, $block ) {
	if ( 'core/post-content' === $block['blockName'] ) {
		cotrimed_heading_id( null );
	}
	return $pre;
}
add_filter( 'pre_render_block', 'cotrimed_reset_heading_ids', 10, 2 );

function cotrimed_heading_anchor( $html ) {
	if ( ! is_singular() || ! preg_match( '#^\s*<h([2-4])\b([^>]*)>(.*)</h\1>\s*$#s', $html, $m ) ) {
		return $html;
	}
	$attrs = $m[2];
	$label = trim( wp_strip_all_tags( $m[3] ) );
	if ( preg_match( '#\bid="([^"]+)"#', $attrs, $existing ) ) {
		$id = cotrimed_heading_id( $existing[1], true );
	} else {
		$id    = cotrimed_heading_id( sanitize_title( $label ) );
		$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
	}
	return sprintf(
		'<h%1$s%2$s>%3$s<a class="ed-anchor" href="#%4$s" aria-label="%5$s">§</a></h%1$s>',
		$m[1],
		$attrs,
		$m[3],
		esc_attr( $id ),
		esc_attr( 'Link to section: ' . $label )
	);
}
add_filter( 'render_block_core/heading', 'cotrimed_heading_anchor' );

function cotrimed_register_post_meta() {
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
	cotrimed_backfill_post_numbers();
}
add_action( 'init', 'cotrimed_register_post_meta' );

function cotrimed_backfill_post_numbers() {
	global $wpdb;
	if ( get_option( 'cotrimdev_numbers_backfilled' ) ) {
		return;
	}
	$numbered = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	if ( 0 === $numbered ) {
		foreach ( cotrimed_post_ids( 'ASC' ) as $i => $id ) {
			update_post_meta( $id, 'cotrim_number', $i + 1 );
		}
	}
	update_option( 'cotrimdev_numbers_backfilled', 1 );
}

function cotrimed_assign_post_number( $new_status, $old_status, $post ) {
	global $wpdb;
	if ( 'publish' !== $new_status || 'publish' === $old_status || 'post' !== $post->post_type ) {
		return;
	}
	cotrimed_backfill_post_numbers();
	if ( (int) get_post_meta( $post->ID, 'cotrim_number', true ) > 0 ) {
		return;
	}
	$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	update_post_meta( $post->ID, 'cotrim_number', $max + 1 );
}
add_action( 'transition_post_status', 'cotrimed_assign_post_number', 10, 3 );

function cotrimed_post_ids( $order = 'DESC', $extra = array() ) {
	return get_posts(
		array_merge(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => $order,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			),
			$extra
		)
	);
}

function cotrimed_post_number( $post_id ) {
	$stored = (int) get_post_meta( $post_id, 'cotrim_number', true );
	if ( $stored > 0 ) {
		return $stored;
	}
	static $map = null;
	if ( null === $map ) {
		$map = array_flip( array_map( 'intval', cotrimed_post_ids( 'ASC' ) ) );
	}
	return isset( $map[ (int) $post_id ] ) ? $map[ (int) $post_id ] + 1 : 0;
}

function cotrimed_no( $post_id ) {
	return sprintf( 'No.&nbsp;%03d', cotrimed_post_number( $post_id ) );
}

function cotrimed_reading_time( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) ceil( $words / 230 ) ) . '&nbsp;min read';
}

function cotrimed_excerpt( $post_id, $words = 42 ) {
	$excerpt = get_post_field( 'post_excerpt', $post_id );
	if ( '' === $excerpt ) {
		$excerpt = excerpt_remove_blocks( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) );
	}
	$text    = wp_strip_all_tags( $excerpt );
	$trimmed = wp_trim_words( $text, $words, '' );
	return $trimmed === trim( preg_replace( '/\s+/', ' ', $text ) ) ? $trimmed : preg_replace( '/[.,;:\s—–]+$/u', '', $trimmed ) . '…';
}

/**
 * An azulejo tile drawn from a seed (the issue number): a corner, edge and rosette
 * motif repeated with four-fold rotation, so adjacent tiles join into larger figures.
 */
function cotrimed_tile( $seed, $class = '' ) {
	$s    = ( (int) $seed * 2654435761 + 1013904223 ) & 0x7fffffff;
	$pick = function ( $options ) use ( &$s ) {
		$s = ( $s * 1103515245 + 12345 ) & 0x7fffffff;
		return $options[ ( $s >> 16 ) % count( $options ) ];
	};

	$r     = $pick( array( 14, 18, 22, 26 ) );
	$r2    = $r + $pick( array( 5, 7 ) );
	$e     = $pick( array( 7, 9, 11 ) );
	$len   = $pick( array( 24, 28, 32 ) );
	$w     = $pick( array( 7, 10, 13 ) );
	$core  = $pick( array( 6, 8, 10 ) );
	$quad  = '';

	switch ( $pick( array( 'disc', 'ring', 'diamond', 'fan' ) ) ) {
		case 'disc':
			$quad .= "<path class=\"f1\" d=\"M0 0H{$r}A{$r} {$r} 0 0 1 0 {$r}Z\"/>";
			break;
		case 'ring':
			$quad .= "<path class=\"f1\" d=\"M0 0H{$r}A{$r} {$r} 0 0 1 0 {$r}Z\"/><path class=\"f2\" d=\"M{$r2} 0A{$r2} {$r2} 0 0 1 0 {$r2}V" . ( $r + 2 ) . 'A' . ( $r + 2 ) . ' ' . ( $r + 2 ) . ' 0 0 0 ' . ( $r + 2 ) . ' 0Z"/>';
			break;
		case 'diamond':
			$quad .= "<path class=\"f1\" d=\"M0 0H{$r2}L0 {$r2}Z\"/><path class=\"f0\" d=\"M0 0H{$r}L0 {$r}Z\" transform=\"scale(.55)\"/>";
			break;
		default:
			$quad .= "<path class=\"f2\" d=\"M0 0H{$r2}A{$r2} {$r2} 0 0 1 0 {$r2}Z\"/><path class=\"f1\" d=\"M0 0L{$r2} 6Q{$r} {$r} 6 {$r2}Z\"/>";
	}

	switch ( $pick( array( 'arch', 'wedge', 'dot' ) ) ) {
		case 'arch':
			$quad .= '<path class="f2" d="M' . ( 50 - $e ) . ' 0A' . $e . ' ' . $e . ' 0 0 0 ' . ( 50 + $e ) . ' 0Z"/>';
			break;
		case 'wedge':
			$quad .= '<path class="f1" d="M' . ( 50 - $e ) . ' 0L50 ' . round( $e * 1.4 ) . 'L' . ( 50 + $e ) . ' 0Z"/>';
			break;
		default:
			$quad .= '<circle class="f1" cx="50" cy="' . ( $e + 4 ) . '" r="' . round( $e / 2.5, 1 ) . '"/>';
	}

	$tip  = round( 50 - $len / M_SQRT2, 2 );
	$mid  = ( 50 + $tip ) / 2;
	$off  = round( $w / M_SQRT2, 2 );
	$leaf = sprintf( '<path class="f1" d="M50 50Q%1$s %2$s %3$s %3$sQ%2$s %1$s 50 50Z"/>', $mid + $off, $mid - $off, $tip );
	$axis = '<path class="f2" d="M50 50Q' . ( 50 + $w ) . ' ' . ( 50 - $len / 2 ) . ' 50 ' . ( 50 - $len * 0.8 ) . 'Q' . ( 50 - $w ) . ' ' . ( 50 - $len / 2 ) . ' 50 50Z"/>';
	switch ( $pick( array( 'diag', 'axis', 'both' ) ) ) {
		case 'diag':
			$quad .= $leaf;
			break;
		case 'axis':
			$quad .= str_replace( 'class="f2"', 'class="f1"', $axis );
			break;
		default:
			$quad .= $axis . $leaf;
	}

	$body = '';
	for ( $k = 0; $k < 4; $k++ ) {
		$body .= 0 === $k ? "<g>{$quad}</g>" : '<g transform="rotate(' . ( 90 * $k ) . ' 50 50)">' . $quad . '</g>';
	}
	$body .= "<circle class=\"f1\" cx=\"50\" cy=\"50\" r=\"{$core}\"/><circle class=\"f0\" cx=\"50\" cy=\"50\" r=\"" . round( $core / 2.6, 1 ) . '"/>';

	return '<svg class="ed-tile ' . esc_attr( $class ) . '" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><rect class="f0" width="100" height="100"/><g class="m">' . $body . '</g></svg>';
}

function cotrimed_sc_mark() {
	return '<a class="ed-mark" href="' . esc_url( home_url( '/' ) ) . '">' . cotrimed_tile( 0 ) . '<span>cotrim.dev</span></a>';
}
add_shortcode( 'ed_mark', 'cotrimed_sc_mark' );

function cotrimed_sc_nav() {
	$items = array(
		array( 'Writing', home_url( '/blog/' ), is_home() || is_singular( 'post' ) || is_archive() ),
	);
	if ( get_page_by_path( 'now' ) ) {
		$items[] = array( 'Now', home_url( '/now/' ), is_page( 'now' ) );
	}
	$links = '';
	foreach ( $items as $item ) {
		$links .= sprintf( '<a href="%s"%s>%s</a>', esc_url( $item[1] ), $item[2] ? ' aria-current="page"' : '', esc_html( $item[0] ) );
	}
	return '<nav class="ed-nav" aria-label="Primary">' . $links . '</nav>';
}
add_shortcode( 'ed_nav', 'cotrimed_sc_nav' );

function cotrimed_sc_clock() {
	$now = new DateTime( 'now', new DateTimeZone( 'Europe/Lisbon' ) );
	return '<time data-clock datetime="' . esc_attr( $now->format( 'c' ) ) . '">' . esc_html( $now->format( 'H:i' ) ) . '</time>';
}
add_shortcode( 'ed_clock', 'cotrimed_sc_clock' );

function cotrimed_sc_wall( $atts ) {
	$atts   = shortcode_atts( array( 'broken' => '0' ), $atts, 'ed_wall' );
	$broken = '1' === (string) $atts['broken'];
	$ids    = cotrimed_post_ids( 'ASC' );
	$ids    = count( $ids ) > 8 ? array_slice( $ids, -8 ) : $ids;
	$slots  = array();

	foreach ( $ids as $id ) {
		$tile = cotrimed_tile( cotrimed_post_number( $id ) );
		if ( $broken ) {
			$slots[] = array( '', $tile );
			continue;
		}
		$title   = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$no      = html_entity_decode( cotrimed_no( $id ), ENT_QUOTES, 'UTF-8' );
		$slots[] = array(
			sprintf( ' href="%s" aria-label="%s" data-caption="%s"', esc_url( get_permalink( $id ) ), esc_attr( $no . ': ' . $title ), esc_attr( $no . ' — ' . $title ) ),
			$tile,
		);
	}
	if ( count( $slots ) < 9 ) {
		$next    = $ids ? cotrimed_post_number( end( $ids ) ) + 1 : 1;
		$slots[] = array( ' data-next', $broken ? '' : cotrimed_tile( $next, 'ed-tile--ghost' ) );
	}
	while ( count( $slots ) < 9 ) {
		$slots[] = array( ' data-blank', '' );
	}
	if ( $broken ) {
		$slots[4] = array( ' data-gap', '' );
	}

	$html = '';
	foreach ( $slots as $i => $slot ) {
		$tag   = 0 === strpos( $slot[0], ' href' ) ? 'a' : 'span';
		$html .= sprintf( '<%1$s class="ed-wall-slot" style="--i:%2$d"%3$s>%4$s</%1$s>', $tag, $i, $slot[0], $slot[1] );
	}

	if ( $broken ) {
		return '<div class="ed-wall-figure ed-wall-figure--broken" aria-hidden="true"><div class="ed-wall">' . $html . '</div><span class="ed-fallen">' . cotrimed_tile( 404 ) . '</span></div>';
	}
	return '<figure class="ed-wall-figure"><div class="ed-wall" data-wall>' . $html . '</div><figcaption class="ed-wall-caption" data-wall-caption>One tile per issue, drawn from its number.</figcaption></figure>';
}
add_shortcode( 'ed_wall', 'cotrimed_sc_wall' );

function cotrimed_render_row( $id ) {
	return sprintf(
		'<li class="ed-row"><a href="%1$s">%2$s<span class="ed-row-no">%3$s</span><span class="ed-row-title" style="view-transition-name:ed-post-%7$d">%4$s</span><span class="ed-row-meta"><time datetime="%5$s">%6$s</time></span></a></li>',
		esc_url( get_permalink( $id ) ),
		cotrimed_tile( cotrimed_post_number( $id ) ),
		cotrimed_no( $id ),
		esc_html( get_the_title( $id ) ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'j M Y', $id ) ),
		(int) $id
	);
}

function cotrimed_sc_lead() {
	$ids = cotrimed_post_ids( 'DESC', array( 'posts_per_page' => 1 ) );
	if ( ! $ids ) {
		return '';
	}
	$id = $ids[0];
	return sprintf(
		'<article class="ed-lead"><a class="ed-lead-tile" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a><div><p class="ed-kicker"><span>Latest</span> %3$s · <time datetime="%4$s">%5$s</time> · %6$s</p><h3 class="ed-lead-title"><a href="%1$s" style="view-transition-name:ed-post-%9$d">%7$s</a></h3><p class="ed-lead-dek">%8$s</p></div></article>',
		esc_url( get_permalink( $id ) ),
		cotrimed_tile( cotrimed_post_number( $id ) ),
		cotrimed_no( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'j F Y', $id ) ),
		cotrimed_reading_time( $id ),
		esc_html( get_the_title( $id ) ),
		esc_html( cotrimed_excerpt( $id ) ),
		(int) $id
	);
}
add_shortcode( 'ed_lead', 'cotrimed_sc_lead' );

function cotrimed_sc_index( $atts ) {
	$atts  = shortcode_atts(
		array(
			'count'   => -1,
			'offset'  => 0,
			'group'   => '0',
			'archive' => '0',
		),
		$atts,
		'ed_index'
	);
	$query = array(
		'posts_per_page' => (int) $atts['count'],
		'offset'         => (int) $atts['offset'],
	);
	if ( '1' === (string) $atts['archive'] ) {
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
	if ( (int) $atts['offset'] > 0 && -1 === (int) $atts['count'] ) {
		$query['posts_per_page'] = 999;
	}
	$ids = cotrimed_post_ids( 'DESC', $query );
	if ( ! $ids ) {
		return '<p class="ed-empty">Nothing here yet.</p>';
	}

	if ( '1' !== (string) $atts['group'] ) {
		return '<ol class="ed-index" role="list">' . implode( '', array_map( 'cotrimed_render_row', $ids ) ) . '</ol>';
	}

	$groups = array();
	foreach ( $ids as $id ) {
		$groups[ get_the_date( 'Y', $id ) ][] = $id;
	}
	$out = '';
	foreach ( $groups as $year => $group ) {
		$count = count( $group );
		$out  .= sprintf(
			'<section class="ed-year" aria-labelledby="y%1$s"><h2 class="ed-year-label" id="y%1$s">%1$s <span>%2$d %3$s</span></h2><ol class="ed-index" role="list">%4$s</ol></section>',
			esc_attr( $year ),
			$count,
			1 === $count ? 'issue' : 'issues',
			implode( '', array_map( 'cotrimed_render_row', $group ) )
		);
	}
	return $out;
}
add_shortcode( 'ed_index', 'cotrimed_sc_index' );

function cotrimed_sc_archive_dek() {
	$ids   = cotrimed_post_ids( 'ASC' );
	$total = count( $ids );
	if ( ! $total ) {
		return '';
	}
	return sprintf(
		'<p class="ed-page-dek">%1$d %2$s since %3$s, on building developer tools, working with AI agents, and the numbers behind both.</p>',
		$total,
		1 === $total ? 'issue' : 'issues',
		esc_html( get_the_date( 'F Y', $ids[0] ) )
	);
}
add_shortcode( 'ed_archive_dek', 'cotrimed_sc_archive_dek' );

function cotrimed_sc_post_kicker() {
	$id = get_the_ID();
	return sprintf(
		'<p class="ed-kicker ed-post-kicker">%1$s<span>%2$s</span> · <time datetime="%3$s">%4$s</time> · %5$s</p>',
		cotrimed_tile( cotrimed_post_number( $id ), 'ed-kicker-tile' ),
		cotrimed_no( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'j F Y', $id ) ),
		cotrimed_reading_time( $id )
	);
}
add_shortcode( 'ed_post_kicker', 'cotrimed_sc_post_kicker' );

function cotrimed_sc_post_rail() {
	$tile = cotrimed_tile( cotrimed_post_number( get_the_ID() ) );
	return sprintf(
		'<aside class="ed-rail" aria-label="Issue navigation"><div class="ed-rail-inner"><a class="ed-back" href="%1$s">← All writing</a><div class="ed-progress-tile" data-progress-tile>%2$s%3$s</div><nav class="ed-toc" aria-labelledby="ed-toc-label" hidden><p class="ed-toc-label" id="ed-toc-label">In this issue</p><ol role="list"></ol></nav></div></aside>',
		esc_url( home_url( '/blog/' ) ),
		str_replace( 'class="ed-tile ', 'class="ed-tile ed-tile--ghost ', $tile ),
		str_replace( 'class="ed-tile ', 'class="ed-tile ed-tile--glaze ', $tile )
	);
}
add_shortcode( 'ed_post_rail', 'cotrimed_sc_post_rail' );

function cotrimed_sc_post_dek() {
	$excerpt = get_post_field( 'post_excerpt', get_the_ID() );
	return $excerpt ? '<p class="ed-post-dek">' . esc_html( $excerpt ) . '</p>' : '';
}
add_shortcode( 'ed_post_dek', 'cotrimed_sc_post_dek' );

function cotrimed_sc_post_end() {
	$id    = get_the_ID();
	$out   = '<div class="ed-end" aria-hidden="true">' . cotrimed_tile( cotrimed_post_number( $id ) ) . '</div>';
	$terms = get_the_terms( $id, 'post_tag' );
	if ( is_array( $terms ) && $terms ) {
		$links = array();
		foreach ( $terms as $t ) {
			$links[] = '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
		}
		$out .= '<p class="ed-filed">Filed under ' . implode( ', ', $links ) . '</p>';
	}

	$cards = '';
	foreach ( array( 'prev' => get_previous_post(), 'next' => get_next_post() ) as $rel => $p ) {
		if ( ! $p ) {
			$cards .= '<span></span>';
			continue;
		}
		$cards .= sprintf(
			'<a class="ed-pn ed-pn--%1$s" href="%2$s" rel="%1$s">%3$s<span class="ed-pn-label">%4$s · %5$s</span><span class="ed-pn-title" style="view-transition-name:ed-post-%7$d">%6$s</span></a>',
			$rel,
			esc_url( get_permalink( $p ) ),
			cotrimed_tile( cotrimed_post_number( $p->ID ) ),
			'prev' === $rel ? 'Previous' : 'Next',
			cotrimed_no( $p->ID ),
			esc_html( get_the_title( $p ) ),
			(int) $p->ID
		);
	}
	if ( '<span></span><span></span>' !== $cards ) {
		$out .= '<nav class="ed-prevnext" aria-label="More issues">' . $cards . '</nav>';
	}
	return $out;
}
add_shortcode( 'ed_post_end', 'cotrimed_sc_post_end' );

function cotrimed_sc_updated() {
	return '<p class="ed-kicker">Updated <time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date( 'j F Y' ) ) . '</time></p>';
}
add_shortcode( 'ed_updated', 'cotrimed_sc_updated' );
