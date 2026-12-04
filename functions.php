<?php
/**
 * Cotrim TUI (Opus) theme functions.
 *
 * @package Cotrim_TUI_Opus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cotrim_tui_enqueue_assets() {
	$theme   = wp_get_theme();
	$version = $theme->get( 'Version' );
	$uri     = get_stylesheet_directory_uri();

	wp_enqueue_style( 'cotrim-tui-opus', $uri . '/assets/css/tui.css', array(), $version );
	wp_enqueue_script(
		'cotrim-tui-opus',
		$uri . '/assets/js/tui.js',
		array(),
		$version,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'cotrim-tui-opus',
		'window.cotrimPalette = ' . wp_json_encode( cotrim_tui_palette_data( $version ) ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'cotrim_tui_enqueue_assets' );

function cotrim_tui_palette_data( $version ) {
	$posts = array();
	foreach ( cotrim_tui_post_ids() as $id ) {
		$posts[] = array(
			'number' => cotrim_tui_number_label( $id ),
			'title'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'slug'   => get_post_field( 'post_name', $id ),
			'url'    => get_permalink( $id ),
			'tag'    => get_the_date( 'Y.m.d', $id ),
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
		'now'    => home_url( '/now/' ),
		'assets' => array(
			'js'  => add_query_arg( 'ver', $version, $base . 'js/palette.js' ),
			'css' => add_query_arg( 'ver', $version, $base . 'css/palette.css' ),
		),
	);
}

add_filter( 'syntax_highlighting_code_block_styling', '__return_false' );
add_filter( 'jetpack_enable_open_graph', '__return_true' );

function cotrim_tui_body_class( $classes ) {
	$classes[] = 'cotrim-tui';
	return $classes;
}
add_filter( 'body_class', 'cotrim_tui_body_class' );

function cotrim_tui_post_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
	}
	return $ids;
}

function cotrim_tui_words( $post_id ) {
	return str_word_count( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) ) );
}

function cotrim_tui_minutes( $post_id ) {
	return max( 1, (int) ceil( cotrim_tui_words( $post_id ) / 220 ) );
}

function cotrim_tui_number_label( $post_id ) {
	return sprintf( '#%03d', cotrim_tui_post_number( $post_id ) );
}

function cotrim_tui_register_post_meta() {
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
	cotrim_tui_backfill_post_numbers();
}
add_action( 'init', 'cotrim_tui_register_post_meta' );

function cotrim_tui_backfill_post_numbers() {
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

function cotrim_tui_assign_post_number( $new_status, $old_status, $post ) {
	global $wpdb;
	if ( 'publish' !== $new_status || 'publish' === $old_status || 'post' !== $post->post_type ) {
		return;
	}
	cotrim_tui_backfill_post_numbers();
	if ( (int) get_post_meta( $post->ID, 'cotrim_number', true ) > 0 ) {
		return;
	}
	$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cotrim_number' ) );
	update_post_meta( $post->ID, 'cotrim_number', $max + 1 );
}
add_action( 'transition_post_status', 'cotrim_tui_assign_post_number', 10, 3 );

function cotrim_tui_post_number( $post_id ) {
	$stored = (int) get_post_meta( $post_id, 'cotrim_number', true );
	if ( $stored > 0 ) {
		return $stored;
	}
	$asc = array_reverse( cotrim_tui_post_ids() );
	$pos = array_search( (int) $post_id, array_map( 'intval', $asc ), true );
	return false === $pos ? 0 : $pos + 1;
}

function cotrim_tui_headings( $post_id ) {
	$content = get_post_field( 'post_content', $post_id );
	preg_match_all( '#<h([2-4])\b([^>]*)>(.*?)</h\1>#s', $content, $matches, PREG_SET_ORDER );
	$seen = array();
	$out  = array();
	foreach ( $matches as $m ) {
		$label = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
		if ( preg_match( '#\bid="([^"]+)"#', $m[2], $existing ) ) {
			$id = $existing[1];
		} else {
			$base = sanitize_title( $label );
			$base = '' === $base ? 'section' : $base;
			$id   = $base;
			for ( $n = 2; isset( $seen[ $id ] ); $n++ ) {
				$id = $base . '-' . $n;
			}
		}
		$seen[ $id ] = true;
		$out[]       = array(
			'level' => (int) $m[1],
			'id'    => $id,
			'label' => $label,
		);
	}
	return $out;
}

function cotrim_tui_excerpt( $post_id, $words = 48 ) {
	$excerpt = get_post_field( 'post_excerpt', $post_id );
	if ( $excerpt ) {
		return $excerpt;
	}
	$content = get_post_field( 'post_content', $post_id );
	if ( preg_match( '#<p\b[^>]*>(.*?)</p>#s', $content, $p ) ) {
		$content = $p[1];
	}
	return wp_trim_words( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ), $words, '…' );
}

function cotrim_tui_sidenotes( $content ) {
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
			return $m[0] . '<span class="tui-sidenote" role="note"><span class="tui-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
		},
		$content
	);
}
add_filter( 'render_block_core/post-content', 'cotrim_tui_sidenotes' );

function cotrim_tui_heading_id( $base, $keep = false ) {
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

function cotrim_tui_reset_heading_ids( $pre, $block ) {
	if ( 'core/post-content' === $block['blockName'] ) {
		cotrim_tui_heading_id( null );
	}
	return $pre;
}
add_filter( 'pre_render_block', 'cotrim_tui_reset_heading_ids', 10, 2 );

function cotrim_tui_heading_anchor( $html ) {
	if ( ! is_singular( 'post' ) || ! preg_match( '#^\s*<h([2-4])\b([^>]*)>(.*)</h\1>\s*$#s', $html, $m ) ) {
		return $html;
	}
	$attrs = $m[2];
	$label = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
	if ( preg_match( '#\bid="([^"]+)"#', $attrs, $existing ) ) {
		$id = cotrim_tui_heading_id( $existing[1], true );
	} else {
		$id    = cotrim_tui_heading_id( sanitize_title( $label ) );
		$attrs = ' id="' . esc_attr( $id ) . '"' . $attrs;
	}
	return sprintf(
		'<h%1$s%2$s>%3$s<a class="tui-anchor" href="#%4$s" aria-label="%5$s">#</a></h%1$s>',
		$m[1],
		$attrs,
		$m[3],
		esc_attr( $id ),
		esc_attr( 'Link to section: ' . $label )
	);
}
add_filter( 'render_block_core/heading', 'cotrim_tui_heading_anchor' );

function cotrim_tui_sc_tabs() {
	$tabs = array(
		'home' => array( home_url( '/' ), is_front_page() ),
		'blog' => array( home_url( '/blog/' ), is_home() || is_singular( 'post' ) || is_archive() ),
		'now'  => array( home_url( '/now/' ), is_page( 'now' ) || is_page_template( 'page-now' ) ),
	);
	$out = '<nav class="tui-tabs" aria-label="Main"><ul>';
	foreach ( $tabs as $label => $tab ) {
		$out .= sprintf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $tab[0] ),
			$tab[1] ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	return $out . '</ul></nav>';
}
add_shortcode( 'tui_tabs', 'cotrim_tui_sc_tabs' );

function cotrim_tui_status_path() {
	if ( is_404() ) {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return array( 'ERR', '~' . untrailingslashit( sanitize_text_field( (string) $path ) ) );
	}
	if ( is_singular( 'post' ) ) {
		return array( 'READ', '~/blog/' . get_post_field( 'post_name', get_queried_object_id() ) . '.md' );
	}
	if ( is_front_page() ) {
		return array( 'NOR', '~' );
	}
	if ( is_home() ) {
		return array( 'NOR', '~/blog' );
	}
	if ( is_tag() || is_category() ) {
		$term = get_queried_object();
		return array( 'NOR', '~/blog/' . ( is_tag() ? 'tag' : 'category' ) . '/' . $term->slug );
	}
	if ( is_archive() ) {
		return array( 'NOR', '~/blog/archive' );
	}
	if ( is_search() ) {
		return array( 'NOR', '~/search?q=' . get_search_query() );
	}
	if ( is_page( 'now' ) || is_page_template( 'page-now' ) ) {
		return array( 'NOR', '~/now.md' );
	}
	if ( is_page() ) {
		return array( 'READ', '~/' . get_post_field( 'post_name', get_queried_object_id() ) . '.md' );
	}
	return array( 'NOR', '~' );
}

function cotrim_tui_sc_status() {
	list( $mode, $path ) = cotrim_tui_status_path();
	$reading             = 'READ' === $mode;
	$since               = '2024-06-01T00:00:00Z';
	$hints               = $reading
		? '<kbd>j</kbd><kbd>k</kbd> scroll <kbd>[</kbd><kbd>]</kbd> section'
		: '<kbd>j</kbd><kbd>k</kbd> move <kbd>↵</kbd> open';
	return sprintf(
		'<div class="tui-status-l"><span class="tui-mode tui-mode--%1$s">%2$s</span><span class="tui-path">%3$s</span></div><p class="tui-hints">%4$s <kbd>g</kbd> go <kbd>⌘K</kbd> hub <kbd>?</kbd> help</p><div class="tui-status-r">%5$s<span class="tui-clock">lisbon <time data-tui-clock data-tz="Europe/Lisbon">--:--</time></span><span class="tui-up"><span class="tui-dot" aria-hidden="true"></span>up <span data-tui-uptime data-since="%6$s">—</span></span></div>',
		esc_attr( strtolower( $mode ) ),
		esc_html( $mode ),
		esc_html( $path ),
		$hints,
		$reading ? '<span class="tui-pos" data-tui-pos aria-hidden="true">Top</span>' : '',
		esc_attr( $since )
	);
}
add_shortcode( 'tui_status', 'cotrim_tui_sc_status' );

function cotrim_tui_sc_portrait() {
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
	$out = array();
	foreach ( explode( "\n", rtrim( file_get_contents( $path ) ) ) as $line ) {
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
		$out[] = $html . ( $tone ? '<span class="t' . $tone . '">' . esc_html( $run ) . '</span>' : $run );
	}
	return '<div class="tui-portrait" role="img" aria-label="ASCII portrait of Bernardo Cotrim"><pre aria-hidden="true">' . implode( "\n", $out ) . '</pre></div>';
}
add_shortcode( 'tui_portrait', 'cotrim_tui_sc_portrait' );

function cotrim_tui_preview( $post_id ) {
	$outline = '';
	foreach ( cotrim_tui_headings( $post_id ) as $h ) {
		if ( 2 === $h['level'] ) {
			$outline .= '<li>' . esc_html( $h['label'] ) . '</li>';
		}
	}
	return sprintf(
		'<p class="tui-pv-meta"><span class="tui-num">%1$s</span> · <time datetime="%2$s">%3$s</time> · %4$d min · %5$s words</p><h3 class="tui-pv-title"><a href="%6$s" tabindex="-1">%7$s</a></h3><p class="tui-pv-excerpt">%8$s</p>%9$s',
		esc_html( cotrim_tui_number_label( $post_id ) ),
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( 'Y.m.d', $post_id ) ),
		cotrim_tui_minutes( $post_id ),
		esc_html( number_format_i18n( cotrim_tui_words( $post_id ) ) ),
		esc_url( get_permalink( $post_id ) ),
		esc_html( get_the_title( $post_id ) ),
		esc_html( cotrim_tui_excerpt( $post_id ) ),
		$outline ? '<p class="tui-pv-label">outline</p><ol class="tui-pv-outline">' . $outline . '</ol>' : ''
	);
}

function cotrim_tui_row( $post_id ) {
	return sprintf(
		'<li><a class="tui-row" href="%1$s" data-title="%2$s"><span class="tui-num">%3$s</span><span class="tui-row-title">%4$s</span><span class="tui-row-date"><time datetime="%5$s">%6$s</time></span><span class="tui-row-read">%7$dm</span><template>%8$s</template></a></li>',
		esc_url( get_permalink( $post_id ) ),
		esc_attr( strtolower( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) ) ),
		esc_html( cotrim_tui_number_label( $post_id ) ),
		esc_html( get_the_title( $post_id ) ),
		esc_attr( get_the_date( 'c', $post_id ) ),
		esc_html( get_the_date( 'Y.m.d', $post_id ) ),
		cotrim_tui_minutes( $post_id ),
		cotrim_tui_preview( $post_id )
	);
}

function cotrim_tui_sc_posts( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5 ), $atts, 'tui_posts' );
	$ids  = array_slice( cotrim_tui_post_ids(), 0, (int) $atts['count'] );
	if ( ! $ids ) {
		return '<p class="tui-empty">no posts yet.</p>';
	}
	return '<ul class="tui-list" data-tui-list>' . implode( '', array_map( 'cotrim_tui_row', $ids ) ) . '</ul>';
}
add_shortcode( 'tui_posts', 'cotrim_tui_sc_posts' );

function cotrim_tui_archive_ids() {
	if ( ( is_tag() || is_category() ) && get_queried_object() instanceof WP_Term ) {
		$term = get_queried_object();
		return get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => $term->taxonomy,
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		);
	}
	return cotrim_tui_post_ids();
}

function cotrim_tui_sc_preview() {
	$ids = is_front_page() ? cotrim_tui_post_ids() : cotrim_tui_archive_ids();
	return $ids ? '<div class="tui-pv" data-tui-preview>' . cotrim_tui_preview( $ids[0] ) . '</div>' : '';
}
add_shortcode( 'tui_preview', 'cotrim_tui_sc_preview' );

function cotrim_tui_sc_archive() {
	$ids = cotrim_tui_archive_ids();
	if ( ! $ids ) {
		return '<p class="tui-empty">no posts here yet.</p>';
	}
	$groups = array();
	foreach ( $ids as $id ) {
		$groups[ get_the_date( 'Y', $id ) ][] = $id;
	}
	krsort( $groups );
	$total = count( $ids );
	$out   = sprintf(
		'<div class="tui-filter"><label for="tui-filter-input"><span aria-hidden="true">/</span><span class="screen-reader-text">Filter posts by title</span></label><input id="tui-filter-input" type="search" placeholder="filter %1$d posts" autocomplete="off" spellcheck="false" data-tui-filter aria-describedby="tui-filter-count"></div><div class="tui-tree" data-tui-list>',
		$total
	);
	foreach ( $groups as $year => $group ) {
		$count = count( $group );
		$out  .= sprintf(
			'<details open data-tui-group><summary><span class="tui-caret" aria-hidden="true"></span>%1$s <span class="tui-dim">%2$d post%3$s</span></summary><ul class="tui-list">%4$s</ul></details>',
			esc_html( $year ),
			$count,
			1 === $count ? '' : 's',
			implode( '', array_map( 'cotrim_tui_row', $group ) )
		);
	}
	return $out . sprintf( '</div><p class="tui-empty" data-tui-empty hidden>no titles match.</p><p class="tui-pane-foot" id="tui-filter-count" data-tui-count>%1$d of %1$d</p>', $total );
}
add_shortcode( 'tui_archive', 'cotrim_tui_sc_archive' );

function cotrim_tui_sc_archive_header() {
	$ids   = cotrim_tui_post_ids();
	$first = $ids ? get_the_date( 'Y', end( $ids ) ) : gmdate( 'Y' );
	if ( ( is_tag() || is_category() ) && get_queried_object() instanceof WP_Term ) {
		$term = get_queried_object();
		return sprintf(
			'<p class="tui-prompt"><span class="tui-sign">~ $</span> ls blog/ &#45;&#45;%1$s=%2$s</p><h1 class="tui-h1">%3$s</h1><p class="tui-sub">%4$d post%5$s. <a href="%6$s">cd ~/blog</a> for everything.</p>',
			is_tag() ? 'tag' : 'category',
			esc_html( $term->slug ),
			esc_html( $term->name ),
			(int) $term->count,
			1 === (int) $term->count ? '' : 's',
			esc_url( home_url( '/blog/' ) )
		);
	}
	return sprintf(
		'<p class="tui-prompt"><span class="tui-sign">~ $</span> ls &#45;la blog/</p><h1 class="tui-h1">Writing</h1><p class="tui-sub">%1$d posts since %2$s. Mostly about tools, the web, and the craft of shipping small, durable things.</p>',
		count( $ids ),
		esc_html( $first )
	);
}
add_shortcode( 'tui_archive_header', 'cotrim_tui_sc_archive_header' );

function cotrim_tui_sc_stats() {
	$ids   = cotrim_tui_post_ids();
	$words = 0;
	$month = array();
	foreach ( $ids as $id ) {
		$words += cotrim_tui_words( $id );
		$key    = get_the_date( 'Y-m', $id );
		$month[ $key ] = isset( $month[ $key ] ) ? $month[ $key ] + 1 : 1;
	}
	$bars  = array( '▁', '▄', '▆', '▇', '█' );
	$spark = '';
	$label = array();
	$now   = new DateTime( 'first day of this month', wp_timezone() );
	for ( $i = 11; $i >= 0; $i-- ) {
		$m       = ( clone $now )->modify( "-{$i} months" );
		$c       = isset( $month[ $m->format( 'Y-m' ) ] ) ? $month[ $m->format( 'Y-m' ) ] : 0;
		$spark  .= '<span' . ( $c ? ' class="on"' : '' ) . '>' . $bars[ min( $c, 4 ) ] . '</span>';
		$label[] = $m->format( 'M Y' ) . ': ' . $c;
	}
	$last  = $ids ? get_the_date( 'Y.m.d', $ids[0] ) : '—';
	return sprintf(
		'<div><dt>posts</dt><dd>%1$d <span class="tui-dim">· %2$s words</span></dd></div><div><dt>latest</dt><dd>%3$s</dd></div><div><dt>12 mo</dt><dd><span class="tui-spark" role="img" aria-label="%4$s">%5$s</span></dd></div><div><dt>PRs</dt><dd>~670 merged</dd></div><div><dt>uptime</dt><dd data-tui-uptime data-since="2024-06-01T00:00:00Z">—</dd></div>',
		count( $ids ),
		esc_html( number_format_i18n( $words ) ),
		esc_html( $last ),
		esc_attr( 'Posts per month. ' . implode( ', ', $label ) ),
		$spark
	);
}
add_shortcode( 'tui_stats', 'cotrim_tui_sc_stats' );

function cotrim_tui_sc_post_head() {
	$id = get_the_ID();
	return sprintf(
		'<p class="tui-pane-title tui-file"><span class="tui-num">%1$s</span><span class="tui-file-name">%2$s.md</span></p><p class="tui-pane-foot"><time datetime="%3$s">%4$s</time> · %5$d min · %6$s words</p>',
		esc_html( cotrim_tui_number_label( $id ) ),
		esc_html( get_post_field( 'post_name', $id ) ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'Y.m.d', $id ) ),
		cotrim_tui_minutes( $id ),
		esc_html( number_format_i18n( cotrim_tui_words( $id ) ) )
	);
}
add_shortcode( 'tui_post_head', 'cotrim_tui_sc_post_head' );

function cotrim_tui_sc_post_dek() {
	$excerpt = get_post_field( 'post_excerpt', get_the_ID() );
	return $excerpt ? '<p class="tui-dek">' . esc_html( $excerpt ) . '</p>' : '';
}
add_shortcode( 'tui_post_dek', 'cotrim_tui_sc_post_dek' );

function cotrim_tui_sc_outline() {
	$items = '';
	$count = 0;
	foreach ( cotrim_tui_headings( get_the_ID() ) as $h ) {
		if ( $h['level'] > 3 ) {
			continue;
		}
		++$count;
		$items .= sprintf(
			'<li class="tui-ol-h%1$d"><a href="#%2$s">%3$s</a></li>',
			$h['level'],
			esc_attr( $h['id'] ),
			esc_html( $h['label'] )
		);
	}
	$back = sprintf( '<a class="tui-back" href="%s"><span class="tui-sign">~ $</span> cd ..</a>', esc_url( home_url( '/blog/' ) ) );
	if ( ! $count ) {
		return '<aside class="tui-outline" aria-label="Post navigation">' . $back . '</aside>';
	}
	return sprintf(
		'<aside class="tui-outline" aria-label="Post navigation">%1$s<details class="tui-pane tui-ol-pane" data-tui-outline open><summary class="tui-pane-title"><span class="tui-caret" aria-hidden="true"></span>outline <span class="tui-dim">%2$d</span></summary><ol class="tui-ol" data-tui-list>%3$s</ol></details></aside>',
		$back,
		$count,
		$items
	);
}
add_shortcode( 'tui_outline', 'cotrim_tui_sc_outline' );

function cotrim_tui_sc_post_tags() {
	$terms = get_the_terms( get_the_ID(), 'post_tag' );
	if ( ! is_array( $terms ) || ! $terms ) {
		return '';
	}
	$links = '';
	foreach ( $terms as $t ) {
		$links .= sprintf( '<li><a href="%1$s">%2$s</a></li>', esc_url( get_term_link( $t ) ), esc_html( $t->slug ) );
	}
	return '<ul class="tui-tags" aria-label="Tags">' . $links . '</ul>';
}
add_shortcode( 'tui_post_tags', 'cotrim_tui_sc_post_tags' );

function cotrim_tui_sc_post_prevnext() {
	$id    = get_the_ID();
	$cards = '';
	foreach ( array( 'prev' => get_previous_post(), 'next' => get_next_post() ) as $dir => $post ) {
		if ( ! $post ) {
			$cards .= '<span></span>';
			continue;
		}
		$cards .= sprintf(
			'<a class="tui-pane tui-pn tui-pn--%1$s" href="%2$s"><span class="tui-pane-title">%3$s</span><span class="tui-pn-title">%4$s</span><span class="tui-pn-meta">%5$s · %6$s</span></a>',
			esc_attr( $dir ),
			esc_url( get_permalink( $post ) ),
			'prev' === $dir ? '← older' : 'newer →',
			esc_html( get_the_title( $post ) ),
			esc_html( cotrim_tui_number_label( $post->ID ) ),
			esc_html( get_the_date( 'Y.m.d', $post ) )
		);
	}
	return sprintf(
		'<nav class="tui-prevnext" aria-label="More posts">%1$s</nav><p class="tui-eof">&#45;&#45; end of %2$s &#45;&#45;</p>',
		$cards,
		esc_html( cotrim_tui_number_label( $id ) )
	);
}
add_shortcode( 'tui_post_prevnext', 'cotrim_tui_sc_post_prevnext' );

function cotrim_tui_sc_404() {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path = untrailingslashit( sanitize_text_field( (string) $path ) );
	$path = '' === $path ? '/' : $path;
	$slug = strtolower( basename( $path ) );

	$scored = array();
	foreach ( cotrim_tui_post_ids() as $id ) {
		similar_text( $slug, get_post_field( 'post_name', $id ), $pct );
		$scored[ $id ] = $pct;
	}
	arsort( $scored );
	$rows = '';
	foreach ( array_slice( array_keys( $scored ), 0, 3 ) as $id ) {
		$rows .= cotrim_tui_row( $id );
	}
	$rows .= sprintf( '<li><a class="tui-row tui-row--cmd" href="%1$s"><span class="tui-num">cd</span><span class="tui-row-title">~</span><span class="tui-row-date">home</span></a></li>', esc_url( home_url( '/' ) ) );
	$rows .= sprintf( '<li><a class="tui-row tui-row--cmd" href="%1$s"><span class="tui-num">cd</span><span class="tui-row-title">~/blog</span><span class="tui-row-date">all posts</span></a></li>', esc_url( home_url( '/blog/' ) ) );

	return sprintf(
		'<pre class="tui-echo"><span class="tui-sign">~ $</span> cd %1$s
<span class="tui-err">cd: no such file or directory: %1$s</span></pre><h1 class="tui-h1">Nothing lives here.</h1><p class="tui-sub">The page was moved, archived, or never existed. Closest matches:</p><div class="tui-pane tui-pane--picker"><h2 class="tui-pane-title">did you mean</h2><ul class="tui-list" data-tui-list>%2$s</ul></div>',
		esc_html( $path ),
		$rows
	);
}
add_shortcode( 'tui_404', 'cotrim_tui_sc_404' );

