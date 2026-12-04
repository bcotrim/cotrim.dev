<?php
/**
 * cotrim.dev — Console theme functions.
 *
 * @package Cotrimdev_Console
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue parent/child styles and the console script.
 */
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
		'cotrim-phosphor-sol-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'twentytwentyfive-style' ),
		$version
	);

	wp_enqueue_style(
		'cotrim-phosphor-sol-console',
		get_stylesheet_directory_uri() . '/assets/css/terminal.css',
		array( 'cotrim-phosphor-sol-style' ),
		$version
	);

	$console_deps = array();
	if ( is_404() ) {
		wp_enqueue_script(
			'cotrim-phosphor-sol-ascii',
			get_stylesheet_directory_uri() . '/assets/js/ascii.js',
			array(),
			$version,
			true
		);
		$console_deps[] = 'cotrim-phosphor-sol-ascii';
	}

	wp_enqueue_script(
		'cotrim-phosphor-sol-console',
		get_stylesheet_directory_uri() . '/assets/js/console.js',
		$console_deps,
		$version,
		true
	);

	wp_add_inline_script(
		'cotrim-phosphor-sol-console',
		'window.cotrimPalette = ' . wp_json_encode( cotrimdev_palette_data( $version ) ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'cotrimdev_enqueue_assets' );

function cotrimdev_palette_data( $version ) {
	$posts = array();
	$all   = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	foreach ( wp_list_pluck( $all, 'ID' ) as $id ) {
		$posts[] = array(
			'number' => sprintf( '#%03d', cotrimdev_post_number( $id ) ),
			'title'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'slug'   => get_post_field( 'post_name', $id ),
			'url'    => get_permalink( $id ),
			'tag'    => cotrimdev_primary_tag( $id ),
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
add_filter( 'jetpack_enable_open_graph', '__return_true' );

/**
 * Body class used as the scoping root for console.css.
 */
function cotrimdev_body_class( $classes ) {
	$classes[] = 'cotrimdev-retro-theme';
	return $classes;
}
add_filter( 'body_class', 'cotrimdev_body_class' );

// Runs before first paint so animated elements never flash; the 4s timeout un-hides the hero if console.js fails.
function cotrimdev_motion_flags() {
	$boot = is_front_page() ? 'true' : 'false';
	$js   = "(function(){var d=document.documentElement;if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('con-js');var b={$boot};try{if(localStorage.getItem('cotrim-phosphor-sol-booted'))b=false;}catch(e){b=false;}if(b){d.classList.add('con-boot');setTimeout(function(){d.classList.remove('con-boot');},4000);}})();";
	wp_print_inline_script_tag( $js );
}
add_action( 'wp_head', 'cotrimdev_motion_flags', 1 );

function cotrimdev_post_title_transition( $content ) {
	if ( ! is_singular( 'post' ) ) {
		return $content;
	}
	return preg_replace( '/^<h1\b/', '<h1 style="view-transition-name:con-post-' . (int) get_queried_object_id() . '"', ltrim( $content ), 1 );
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
			return $m[0] . '<span class="con-sidenote" role="note"><span class="con-sidenote-num">' . esc_html( trim( wp_strip_all_tags( $m[0] ) ) ) . '</span> ' . $notes[ $m[1] ] . '</span>';
		},
		$content
	);
}
add_filter( 'render_block_core/post-content', 'cotrimdev_sidenotes' );
add_filter( 'render_block_core/post-content', function ( $html ) {
	if ( ! is_singular() ) {
		return $html;
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		if ( 'PRE' === $tags->get_tag() || $tags->has_class( 'wp-block-table' ) ) {
			if ( null === $tags->get_attribute( 'tabindex' ) ) {
				$tags->set_attribute( 'tabindex', '0' );
			}
		}
	}
	return $tags->get_updated_html();
}, 20 );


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
	return '<div class="con-portrait" data-con-portrait data-boot role="img" aria-label="ASCII portrait of Bernardo Cotrim"><pre aria-hidden="true">' . implode( "\n", $out ) . '</pre></div>';
}
add_shortcode( 'con_portrait', 'cotrimdev_sc_portrait' );

/**
 * Approximate reading time in minutes from a post's content (220 wpm).
 */
function cotrimdev_reading_time( $post_id ) {
	$content = get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( $content ) );
	$minutes = max( 1, (int) ceil( $words / 220 ) );
	return $minutes . 'm';
}

/**
 * Pick one "primary" tag for a post for the console row: essay / note / link.
 * Falls back to the first tag slug, or 'essay' if none.
 */
function cotrimdev_primary_tag( $post_id ) {
	$allowed = array( 'essay', 'note', 'link' );
	$terms   = get_the_terms( $post_id, 'post_tag' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $t ) {
			if ( in_array( $t->slug, $allowed, true ) ) {
				return $t->slug;
			}
		}
		if ( ! empty( $terms ) ) {
			return $terms[0]->slug;
		}
	}
	return 'essay';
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

/**
 * Total published post count.
 */
function cotrimdev_total_posts() {
	$counts = wp_count_posts( 'post' );
	return (int) ( isset( $counts->publish ) ? $counts->publish : 0 );
}

/**
 * Render one styled row for the console post list.
 */
function cotrimdev_render_row( $post_id ) {
	$num     = cotrimdev_post_number( $post_id );
	$date    = get_the_date( 'Y.m.d', $post_id );
	$title   = get_the_title( $post_id );
	$url     = get_permalink( $post_id );
	$tag     = cotrimdev_primary_tag( $post_id );
	$year    = get_the_date( 'Y', $post_id );
	$excerpt = get_post_field( 'post_excerpt', $post_id );

	return sprintf(
		'<a class="con-row" href="%1$s" data-tag="%2$s" data-year="%3$s"><span class="col-num">#%4$03d</span><span class="col-title"><span class="t" style="view-transition-name:con-post-%8$d">%5$s</span>%6$s</span><span class="col-date">%7$s</span></a>',
		esc_url( $url ),
		esc_attr( $tag ),
		esc_attr( $year ),
		(int) $num,
		esc_html( $title ),
		$excerpt ? '<small>' . esc_html( $excerpt ) . '</small>' : '',
		esc_html( $date ),
		(int) $post_id
	);
}

/**
 * [con_postlist count="5"] — flat recent-posts list for the homepage.
 */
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

/**
 * [con_archive_header] — big H1 + subhead used on the blog archive (home.html).
 */
function cotrimdev_sc_archive_header() {
	$total = cotrimdev_total_posts();
	$first = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'ASC', 'fields' => 'ids' ) );
	$start = ! empty( $first ) ? get_the_date( 'Y', $first[0] ) : '';

	ob_start();
	?>
	<p class="con-prompt"><span class="sign">~ $</span> ls &#45;la blog/</p>
	<h1 class="con-h1-page">Writing</h1>
	<p class="con-role"><?php echo (int) $total; ?> posts<?php echo $start ? ' since ' . esc_html( $start ) : ''; ?>.</p>
	<p class="con-subhead">Build logs about developer tools, WordPress, and working with AI.</p>
	<?php
	return ob_get_clean();
}
add_shortcode( 'con_archive_header', 'cotrimdev_sc_archive_header' );

/**
 * [con_archive_list] — year-grouped, filterable list.
 */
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

	// Group by year.
	$groups = array();
	foreach ( $post_ids as $id ) {
		$y = get_the_date( 'Y', $id );
		$groups[ $y ][] = $id;
	}
	krsort( $groups );

	$out  = '<div class="con-postlist">';
	foreach ( $groups as $year => $ids ) {
		$count = count( $ids );
		$out  .= sprintf(
			'<div data-year-group="%1$s"><div class="con-year"><span>%1$s</span><span>%2$d post%3$s</span></div>',
			esc_attr( $year ),
			$count,
			1 === $count ? '' : 's'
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

/**
 * Single-post shortcodes: breadcrumbs, meta strip, dek, tags, prev/next.
 */

function cotrimdev_sc_post_breadcrumbs() {
	return sprintf(
		'<a class="con-back" href="%1$s"><svg class="con-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 19-7-7 7-7M19 12H5"/></svg><span><span class="sign">~ $</span> cd ..</span></a>',
		esc_url( home_url( '/blog' ) )
	);
}
add_shortcode( 'con_post_breadcrumbs', 'cotrimdev_sc_post_breadcrumbs' );

function cotrimdev_sc_post_meta() {
	$id   = get_the_ID();
	$num  = cotrimdev_post_number( $id );
	$date = get_the_date( 'Y.m.d', $id );
	$read = cotrimdev_reading_time( $id );

	return sprintf(
		'<div class="con-meta"><span class="num">#%1$03d</span><span>%2$s</span><span class="dot">·</span><span>%3$s read</span></div>',
		(int) $num,
		esc_html( $date ),
		esc_html( str_replace( 'm', ' min', $read ) )
	);
}
add_shortcode( 'con_post_meta', 'cotrimdev_sc_post_meta' );

function cotrimdev_sc_post_rail() {
	$id  = get_the_ID();

	return sprintf(
		'<aside class="con-rail" aria-label="Post details"><div class="con-rail-inner"><a class="con-back" href="%1$s"><span class="sign">~ $</span> cd ..</a><p class="con-rail-num">#%2$03d</p><dl class="con-rail-meta"><div><dt>date</dt><dd><time datetime="%3$s">%4$s</time></dd></div><div><dt>read</dt><dd>%5$s</dd></div></dl></div></aside>',
		esc_url( home_url( '/blog' ) ),
		(int) cotrimdev_post_number( $id ),
		esc_attr( get_the_date( 'c', $id ) ),
		esc_html( get_the_date( 'Y.m.d', $id ) ),
		esc_html( str_replace( 'm', ' min', cotrimdev_reading_time( $id ) ) )
	);
}
add_shortcode( 'con_post_rail', 'cotrimdev_sc_post_rail' );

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
	$primary = cotrimdev_primary_tag( $id );
	$links   = '';
	foreach ( $terms as $t ) {
		$links .= sprintf(
			'<a class="con-badge con-badge--%1$s" href="%2$s">%3$s</a>',
			$t->slug === $primary ? esc_attr( $primary ) : 'plain',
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
			'<a class="con-prevnext-card con-prevnext-card--prev" href="%1$s"><span class="con-prevnext-eyebrow">← #%2$03d</span><span class="con-prevnext-title" style="view-transition-name:con-post-%4$d">%3$s</span></a>',
			esc_url( get_permalink( $prev->ID ) ),
			(int) cotrimdev_post_number( $prev->ID ),
			esc_html( get_the_title( $prev->ID ) ),
			(int) $prev->ID
		);
	} else {
		$out .= '<span></span>';
	}
	if ( $next ) {
		$out .= sprintf(
			'<a class="con-prevnext-card con-prevnext-card--next" href="%1$s"><span class="con-prevnext-eyebrow">#%2$03d →</span><span class="con-prevnext-title" style="view-transition-name:con-post-%4$d">%3$s</span></a>',
			esc_url( get_permalink( $next->ID ) ),
			(int) cotrimdev_post_number( $next->ID ),
			esc_html( get_the_title( $next->ID ) ),
			(int) $next->ID
		);
	} else {
		$out .= '<span></span>';
	}
	$out .= '</nav>';
	return $out;
}
add_shortcode( 'con_post_prevnext', 'cotrimdev_sc_post_prevnext' );
