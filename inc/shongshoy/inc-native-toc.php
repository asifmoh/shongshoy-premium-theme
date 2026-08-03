<?php
/**
 * Module: Shongshoy native table of contents.
 *
 * A lightweight native front-end table of contents module:
 * automatic insertion, [toc]/[no_toc], heading IDs, hierarchy/numbering,
 * collapsible display, smooth scrolling and Customizer-controlled styling.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'ss_native_toc_customize_register', 36 );
add_action( 'init', 'ss_native_toc_register_shortcodes', 50 );
add_filter( 'the_content', 'ss_native_toc_filter_content', 9 );
add_action( 'wp_enqueue_scripts', 'ss_native_toc_assets', 140 );
add_action( 'wp_enqueue_scripts', 'ss_native_toc_dequeue_plugin_assets', 221 );
add_action( 'wp_footer', 'ss_native_toc_footer_script', 42 );
add_filter( 'rank_math/researches/toc_plugins', 'ss_native_toc_rank_math_support' );

function ss_native_toc_bool( $key, $default = false ) {
	return (bool) get_theme_mod( $key, $default );
}

function ss_native_toc_select( $value, $allowed, $fallback ) {
	return in_array( $value, $allowed, true ) ? $value : $fallback;
}

function ss_native_toc_sanitize_position( $value ) {
	return ss_native_toc_select( $value, array( 'before_first_heading', 'after_first_paragraph', 'top', 'shortcode_only' ), 'before_first_heading' );
}

function ss_native_toc_sanitize_theme( $value ) {
	return ss_native_toc_select( $value, array( 'modern', 'classic', 'minimal' ), 'modern' );
}

function ss_native_toc_sanitize_width_mode( $value ) {
	return ss_native_toc_select( $value, array( 'full', 'auto', 'custom' ), 'full' );
}

function ss_native_toc_sanitize_numbering( $value ) {
	return ss_native_toc_select( $value, array( 'hierarchical', 'decimal', 'none' ), 'hierarchical' );
}

function ss_native_toc_sanitize_levels( $value ) {
	$value  = is_string( $value ) ? $value : '';
	$levels = ss_native_toc_parse_levels( $value );

	return $levels ? implode( ',', $levels ) : '2,3,4';
}

function ss_native_toc_sanitize_textarea( $value ) {
	return sanitize_textarea_field( $value );
}

function ss_native_toc_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'ss_native_toc',
		array(
			'title'       => __( 'Native Table of Contents', 'shongshoy' ),
			'description' => __( 'Built-in table of contents controls for Shongshoy articles and knowledge-base pages.', 'shongshoy' ),
			'panel'       => 'shongshoy_premium_panel',
			'priority'    => 91,
		)
	);

	$add_checkbox = function ( $id, $label, $default, $description = '' ) use ( $wp_customize ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => 'shongshoy_premium_sanitize_checkbox',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'type'        => 'checkbox',
				'label'       => $label,
				'description' => $description,
				'section'     => 'ss_native_toc',
			)
		);
	};

	$add_number = function ( $id, $label, $default, $min, $max, $description = '' ) use ( $wp_customize ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => 'absint',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'type'        => 'number',
				'label'       => $label,
				'description' => $description,
				'section'     => 'ss_native_toc',
				'input_attrs' => array(
					'min'  => $min,
					'max'  => $max,
					'step' => 1,
				),
			)
		);
	};

	$add_color = function ( $id, $label, $default ) use ( $wp_customize ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$id,
				array(
					'label'   => $label,
					'section' => 'ss_native_toc',
				)
			)
		);
	};

	$add_checkbox( 'ss_native_toc_enabled', __( 'Enable theme table of contents', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_auto', __( 'Auto insert on selected content', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_replace_plugin', __( 'Use theme TOC shortcodes on public pages', 'shongshoy' ), true, __( 'Keeps [toc] and [no_toc] handled by the theme and avoids duplicate TOC output.', 'shongshoy' ) );
	$add_checkbox( 'ss_native_toc_post_type_post', __( 'Show on posts', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_post_type_page', __( 'Show on pages', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_post_type_knowledgebase', __( 'Show on knowledge base articles', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_post_type_bp_article', __( 'Show on BasePress articles', 'shongshoy' ), true );

	$add_number( 'ss_native_toc_min_headings', __( 'Minimum headings before showing', 'shongshoy' ), 3, 1, 20 );
	$add_number( 'ss_native_toc_scroll_offset', __( 'Smooth scroll offset (px)', 'shongshoy' ), 82, 0, 240 );
	$add_number( 'ss_native_toc_custom_width', __( 'Custom width (px)', 'shongshoy' ), 760, 260, 1200 );

	$wp_customize->add_setting(
		'ss_native_toc_title',
		array(
			'default'           => 'সূচিপত্র',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_title',
		array(
			'type'    => 'text',
			'label'   => __( 'TOC title', 'shongshoy' ),
			'section' => 'ss_native_toc',
		)
	);

	$wp_customize->add_setting(
		'ss_native_toc_levels',
		array(
			'default'           => '2,3,4',
			'sanitize_callback' => 'ss_native_toc_sanitize_levels',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_levels',
		array(
			'type'        => 'text',
			'label'       => __( 'Heading levels', 'shongshoy' ),
			'description' => __( 'Comma separated heading levels, for example 2,3,4.', 'shongshoy' ),
			'section'     => 'ss_native_toc',
		)
	);

	$wp_customize->add_setting(
		'ss_native_toc_position',
		array(
			'default'           => 'before_first_heading',
			'sanitize_callback' => 'ss_native_toc_sanitize_position',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_position',
		array(
			'type'    => 'select',
			'label'   => __( 'Auto insert position', 'shongshoy' ),
			'section' => 'ss_native_toc',
			'choices' => array(
				'before_first_heading'  => __( 'Before first heading', 'shongshoy' ),
				'after_first_paragraph' => __( 'After first paragraph', 'shongshoy' ),
				'top'                   => __( 'Top of content', 'shongshoy' ),
				'shortcode_only'        => __( 'Shortcode only', 'shongshoy' ),
			),
		)
	);

	$wp_customize->add_setting(
		'ss_native_toc_theme',
		array(
			'default'           => 'modern',
			'sanitize_callback' => 'ss_native_toc_sanitize_theme',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_theme',
		array(
			'type'    => 'select',
			'label'   => __( 'TOC design', 'shongshoy' ),
			'section' => 'ss_native_toc',
			'choices' => array(
				'modern'  => __( 'Modern card', 'shongshoy' ),
				'classic' => __( 'Classic box', 'shongshoy' ),
				'minimal' => __( 'Minimal', 'shongshoy' ),
			),
		)
	);

	$wp_customize->add_setting(
		'ss_native_toc_width_mode',
		array(
			'default'           => 'full',
			'sanitize_callback' => 'ss_native_toc_sanitize_width_mode',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_width_mode',
		array(
			'type'    => 'select',
			'label'   => __( 'TOC width', 'shongshoy' ),
			'section' => 'ss_native_toc',
			'choices' => array(
				'full'   => __( 'Full content width', 'shongshoy' ),
				'auto'   => __( 'Auto', 'shongshoy' ),
				'custom' => __( 'Custom px', 'shongshoy' ),
			),
		)
	);

	$wp_customize->add_setting(
		'ss_native_toc_numbering',
		array(
			'default'           => 'hierarchical',
			'sanitize_callback' => 'ss_native_toc_sanitize_numbering',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_numbering',
		array(
			'type'    => 'select',
			'label'   => __( 'Numbering style', 'shongshoy' ),
			'section' => 'ss_native_toc',
			'choices' => array(
				'hierarchical' => __( 'Hierarchical', 'shongshoy' ),
				'decimal'      => __( 'Simple decimal', 'shongshoy' ),
				'none'         => __( 'No numbers', 'shongshoy' ),
			),
		)
	);

	$add_checkbox( 'ss_native_toc_show_title', __( 'Show title', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_collapsible', __( 'Allow collapse/expand', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_collapsed', __( 'Collapsed by default', 'shongshoy' ), false );
	$add_checkbox( 'ss_native_toc_hierarchy', __( 'Show visual hierarchy', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_smooth_scroll', __( 'Enable smooth scroll', 'shongshoy' ), true );
	$add_checkbox( 'ss_native_toc_sitemap_shortcodes', __( 'Enable sitemap shortcodes', 'shongshoy' ), true, __( 'Keeps lightweight compatibility for [sitemap], [sitemap_pages], [sitemap_posts] and [sitemap_categories].', 'shongshoy' ) );

	$wp_customize->add_setting(
		'ss_native_toc_exclude',
		array(
			'default'           => '',
			'sanitize_callback' => 'ss_native_toc_sanitize_textarea',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'ss_native_toc_exclude',
		array(
			'type'        => 'textarea',
			'label'       => __( 'Exclude headings', 'shongshoy' ),
			'description' => __( 'One phrase or wildcard pattern per line. Example: Related*', 'shongshoy' ),
			'section'     => 'ss_native_toc',
		)
	);

	$add_color( 'ss_native_toc_bg', __( 'TOC background', 'shongshoy' ), '#f8fafc' );
	$add_color( 'ss_native_toc_border', __( 'TOC border', 'shongshoy' ), '#dbeafe' );
	$add_color( 'ss_native_toc_title_color', __( 'TOC title color', 'shongshoy' ), '#0f172a' );
	$add_color( 'ss_native_toc_link_color', __( 'TOC link color', 'shongshoy' ), '#1d6fa5' );
	$add_color( 'ss_native_toc_accent', __( 'TOC accent color', 'shongshoy' ), '#0ea5e9' );
}

function ss_native_toc_enabled() {
	return ss_native_toc_bool( 'ss_native_toc_enabled', true );
}

function ss_native_toc_post_type_allowed( $post_type ) {
	$map = array(
		'post'          => 'ss_native_toc_post_type_post',
		'page'          => 'ss_native_toc_post_type_page',
		'knowledgebase' => 'ss_native_toc_post_type_knowledgebase',
		'bp_article'    => 'ss_native_toc_post_type_bp_article',
	);

	if ( ! isset( $map[ $post_type ] ) ) {
		return false;
	}

	return ss_native_toc_bool( $map[ $post_type ], true );
}

function ss_native_toc_parse_levels( $value = '' ) {
	$value = '' === $value ? get_theme_mod( 'ss_native_toc_levels', '2,3,4' ) : $value;
	$raw   = preg_split( '/[^1-6]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
	$out   = array();

	foreach ( $raw as $level ) {
		$level = absint( $level );
		if ( $level >= 1 && $level <= 6 ) {
			$out[] = $level;
		}
	}

	$out = array_values( array_unique( $out ) );
	sort( $out );

	return $out;
}

function ss_native_toc_exclusions() {
	$value = (string) get_theme_mod( 'ss_native_toc_exclude', '' );
	$lines = preg_split( '/\R+/', $value );
	$out   = array();

	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}

	return $out;
}

function ss_native_toc_heading_excluded( $text, $patterns ) {
	$text_lc = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	foreach ( $patterns as $pattern ) {
		$pattern_lc = function_exists( 'mb_strtolower' ) ? mb_strtolower( $pattern ) : strtolower( $pattern );
		if ( false !== strpos( $pattern_lc, '*' ) ) {
			$regex = '/^' . str_replace( '\*', '.*', preg_quote( $pattern_lc, '/' ) ) . '$/u';
			if ( preg_match( $regex, $text_lc ) ) {
				return true;
			}
			continue;
		}
		if ( false !== strpos( $text_lc, $pattern_lc ) ) {
			return true;
		}
	}

	return false;
}

function ss_native_toc_register_shortcodes() {
	if ( ss_native_toc_bool( 'ss_native_toc_replace_plugin', true ) ) {
		remove_shortcode( 'toc' );
		remove_shortcode( 'no_toc' );
	}

	add_shortcode( 'toc', 'ss_native_toc_shortcode' );
	add_shortcode( 'no_toc', 'ss_native_toc_no_shortcode' );

	if ( ss_native_toc_bool( 'ss_native_toc_sitemap_shortcodes', true ) ) {
		add_shortcode( 'sitemap', 'ss_native_toc_sitemap_shortcode' );
		add_shortcode( 'sitemap_pages', 'ss_native_toc_sitemap_pages_shortcode' );
		add_shortcode( 'sitemap_posts', 'ss_native_toc_sitemap_posts_shortcode' );
		add_shortcode( 'sitemap_categories', 'ss_native_toc_sitemap_categories_shortcode' );
	}
}

function ss_native_toc_shortcode() {
	return '<!--shongshoy-native-toc-->';
}

function ss_native_toc_no_shortcode() {
	return '';
}

function ss_native_toc_filter_content( $content ) {
	if ( is_admin() || is_feed() || ! ss_native_toc_enabled() || ! is_string( $content ) || '' === trim( $content ) ) {
		return $content;
	}

	$has_no_toc = has_shortcode( $content, 'no_toc' );
	if ( $has_no_toc ) {
		return preg_replace( '/\[no_toc[^\]]*\]/i', '', $content );
	}

	$has_shortcode = has_shortcode( $content, 'toc' );
	$auto_enabled  = ss_native_toc_bool( 'ss_native_toc_auto', true );
	$position      = ss_native_toc_sanitize_position( get_theme_mod( 'ss_native_toc_position', 'before_first_heading' ) );

	if ( ! $has_shortcode ) {
		if ( ! $auto_enabled || 'shortcode_only' === $position || ! is_singular() ) {
			return $content;
		}
		$post_type = get_post_type();
		if ( ! $post_type || ! ss_native_toc_post_type_allowed( $post_type ) ) {
			return $content;
		}
	}

	$prepared = ss_native_toc_prepare_content( $content );
	if ( empty( $prepared['items'] ) ) {
		return str_replace( '<!--shongshoy-native-toc-->', '', $prepared['content'] );
	}

	$minimum = max( 1, absint( get_theme_mod( 'ss_native_toc_min_headings', 3 ) ) );
	if ( ! $has_shortcode && count( $prepared['items'] ) < $minimum ) {
		return $prepared['content'];
	}

	$toc = ss_native_toc_render( $prepared['items'] );

	if ( $has_shortcode ) {
		$content = preg_replace_callback(
			'/\[toc[^\]]*\]/i',
			function () use ( $toc ) {
				return $toc;
			},
			$prepared['content'],
			1
		);
		return str_replace( '<!--shongshoy-native-toc-->', $toc, $content );
	}

	if ( 'top' === $position ) {
		return $toc . $prepared['content'];
	}

	if ( 'after_first_paragraph' === $position ) {
		$inserted = preg_replace_callback(
			'/(<p\b[^>]*>.*?<\/p>)/is',
			function ( $matches ) use ( $toc ) {
				return $matches[1] . $toc;
			},
			$prepared['content'],
			1,
			$count
		);
		return $count ? $inserted : $toc . $prepared['content'];
	}

	$inserted = preg_replace_callback(
		'/(<h[1-6]\b[^>]*>)/i',
		function ( $matches ) use ( $toc ) {
			return $toc . $matches[1];
		},
		$prepared['content'],
		1,
		$count
	);

	return $count ? $inserted : $toc . $prepared['content'];
}

function ss_native_toc_prepare_content( $content ) {
	$levels     = ss_native_toc_parse_levels();
	$exclusions = ss_native_toc_exclusions();
	$used_ids   = array();
	$items      = array();
	$index      = 0;

	$content = preg_replace_callback(
		'/<h([1-6])([^>]*)>(.*?)<\/h\1>/is',
		function ( $matches ) use ( $levels, $exclusions, &$used_ids, &$items, &$index ) {
			$level = absint( $matches[1] );
			$attrs = $matches[2];
			$inner = $matches[3];

			if ( ! in_array( $level, $levels, true ) ) {
				return $matches[0];
			}

			$text = trim( wp_strip_all_tags( strip_shortcodes( $inner ) ) );
			if ( '' === $text || ss_native_toc_heading_excluded( $text, $exclusions ) ) {
				return $matches[0];
			}

			$index++;
			$id = '';
			if ( preg_match( '/\sid=(["\'])(.*?)\1/i', $attrs, $id_match ) ) {
				$id = sanitize_title( $id_match[2] );
			}
			if ( '' === $id ) {
				$id = sanitize_title( $text );
			}
			if ( '' === $id ) {
				$id = 'i-' . $index;
			}

			$base = $id;
			$n    = 2;
			while ( isset( $used_ids[ $id ] ) ) {
				$id = $base . '-' . $n;
				$n++;
			}
			$used_ids[ $id ] = true;

			if ( preg_match( '/\sid=(["\'])(.*?)\1/i', $attrs ) ) {
				$attrs = preg_replace( '/\sid=(["\'])(.*?)\1/i', ' id="' . esc_attr( $id ) . '"', $attrs, 1 );
			} else {
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$items[] = array(
				'level' => $level,
				'id'    => $id,
				'text'  => $text,
			);

			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$content
	);

	return array(
		'content' => $content,
		'items'   => $items,
	);
}

function ss_native_toc_render( $items ) {
	$title       = get_theme_mod( 'ss_native_toc_title', 'সূচিপত্র' );
	$theme       = ss_native_toc_sanitize_theme( get_theme_mod( 'ss_native_toc_theme', 'modern' ) );
	$width       = ss_native_toc_sanitize_width_mode( get_theme_mod( 'ss_native_toc_width_mode', 'full' ) );
	$collapsible = ss_native_toc_bool( 'ss_native_toc_collapsible', true );
	$collapsed   = $collapsible && ss_native_toc_bool( 'ss_native_toc_collapsed', false );
	$hierarchy   = ss_native_toc_bool( 'ss_native_toc_hierarchy', true );
	$numbering   = ss_native_toc_sanitize_numbering( get_theme_mod( 'ss_native_toc_numbering', 'hierarchical' ) );
	$show_title  = ss_native_toc_bool( 'ss_native_toc_show_title', true );
	$min_level   = min( wp_list_pluck( $items, 'level' ) );
	$counters    = array();
	$count       = 0;

	$classes = array(
		'shongshoy-toc',
		'ss-toc-theme-' . $theme,
		'ss-toc-width-' . $width,
	);
	if ( $collapsible ) {
		$classes[] = 'is-collapsible';
	}
	if ( $collapsed ) {
		$classes[] = 'is-collapsed';
	}

	$output  = '<nav id="toc_container" class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-label="' . esc_attr__( 'Table of contents', 'shongshoy' ) . '" data-ss-toc>';
	$output .= '<div class="ss-toc-header">';
	if ( $show_title ) {
		$output .= '<p class="toc_title ss-toc-title">' . esc_html( $title ) . '</p>';
	}
	if ( $collapsible ) {
		$output .= '<button type="button" class="ss-toc-toggle" aria-expanded="' . ( $collapsed ? 'false' : 'true' ) . '">' . esc_html( $collapsed ? __( 'Show', 'shongshoy' ) : __( 'Hide', 'shongshoy' ) ) . '</button>';
	}
	$output .= '</div>';
	$output .= '<ul class="toc_list ss-toc-list">';

	foreach ( $items as $item ) {
		$count++;
		$level = absint( $item['level'] );
		$depth = max( 0, $level - $min_level );

		if ( 'none' !== $numbering ) {
			if ( 'decimal' === $numbering ) {
				$number = (string) $count;
			} else {
				if ( ! isset( $counters[ $level ] ) ) {
					$counters[ $level ] = 0;
				}
				$counters[ $level ]++;
				foreach ( array_keys( $counters ) as $counter_level ) {
					if ( $counter_level > $level ) {
						unset( $counters[ $counter_level ] );
					}
				}
				$number_parts = array();
				for ( $i = $min_level; $i <= $level; $i++ ) {
					if ( isset( $counters[ $i ] ) ) {
						$number_parts[] = $counters[ $i ];
					}
				}
				$number = implode( '.', $number_parts );
			}
			$number_html = '<span class="toc_number toc-depth-' . esc_attr( $depth ) . '" aria-hidden="true" data-nosnippet>' . esc_html( $number ) . '.</span>';
		} else {
			$number_html = '';
		}

		$output .= '<li class="toc-level-' . esc_attr( $level ) . ( $hierarchy ? ' has-hierarchy' : '' ) . '" style="--ss-toc-depth:' . esc_attr( $depth ) . '">';
		$output .= '<a href="#' . esc_attr( $item['id'] ) . '">' . $number_html . '<span class="toc_text">' . esc_html( $item['text'] ) . '</span></a>';
		$output .= '</li>';
	}

	$output .= '</ul></nav>';

	return $output;
}

function ss_native_toc_assets() {
	if ( is_admin() || ! ss_native_toc_enabled() ) {
		return;
	}

	$bg        = get_theme_mod( 'ss_native_toc_bg', '#f8fafc' ) ?: '#f8fafc';
	$border    = get_theme_mod( 'ss_native_toc_border', '#dbeafe' ) ?: '#dbeafe';
	$title     = get_theme_mod( 'ss_native_toc_title_color', '#0f172a' ) ?: '#0f172a';
	$link      = get_theme_mod( 'ss_native_toc_link_color', '#1d6fa5' ) ?: '#1d6fa5';
	$accent    = get_theme_mod( 'ss_native_toc_accent', '#0ea5e9' ) ?: '#0ea5e9';
	$width     = max( 260, min( 1200, absint( get_theme_mod( 'ss_native_toc_custom_width', 760 ) ) ) );
	$offset    = max( 0, min( 240, absint( get_theme_mod( 'ss_native_toc_scroll_offset', 82 ) ) ) );

	$css = sprintf(
		'
#toc_container.shongshoy-toc {
	--ss-toc-bg: %1$s;
	--ss-toc-border: %2$s;
	--ss-toc-title: %3$s;
	--ss-toc-link: %4$s;
	--ss-toc-accent: %5$s;
	--ss-toc-scroll-offset: %7$dpx;
	box-sizing: border-box !important;
	width: 100%% !important;
	max-width: none !important;
	margin: 24px 0 !important;
	padding: 0 !important;
	color: #1f2937 !important;
	background: var(--ss-toc-bg) !important;
	border: 1px solid var(--ss-toc-border) !important;
	border-radius: 12px !important;
	box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important;
	overflow: hidden;
}
#toc_container.shongshoy-toc.ss-toc-width-auto { width: auto !important; display: table; }
#toc_container.shongshoy-toc.ss-toc-width-custom { max-width: %6$dpx !important; }
#toc_container.shongshoy-toc.ss-toc-theme-classic { border-radius: 4px !important; box-shadow: none !important; }
#toc_container.shongshoy-toc.ss-toc-theme-minimal { background: transparent !important; box-shadow: none !important; border-width: 0 0 1px !important; border-radius: 0 !important; }
#toc_container.shongshoy-toc .ss-toc-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 14px;
	padding: 14px 18px 10px !important;
	border-bottom: 1px solid var(--ss-toc-border);
}
#toc_container.shongshoy-toc .toc_title,
#toc_container.shongshoy-toc p.toc_title {
	margin: 0 !important;
	padding: 0 !important;
	color: var(--ss-toc-title) !important;
	font-size: 2.2rem !important;
	font-weight: 700 !important;
	line-height: 1.25 !important;
}
#toc_container.shongshoy-toc .ss-toc-toggle {
	flex: 0 0 auto;
	padding: 5px 10px;
	color: var(--ss-toc-link);
	background: rgba(14,165,233,0.08);
	border: 1px solid rgba(14,165,233,0.24);
	border-radius: 999px;
	font-size: 13px;
	font-weight: 700;
	line-height: 1.2;
	cursor: pointer;
}
#toc_container.shongshoy-toc .ss-toc-list {
	display: block;
	margin: 0 !important;
	padding: 12px 18px 16px !important;
	list-style: none !important;
}
#toc_container.shongshoy-toc.is-collapsed .ss-toc-list { display: none; }
#toc_container.shongshoy-toc li {
	margin: 0 !important;
	padding: 0 !important;
	line-height: 1.32 !important;
	list-style: none !important;
}
#toc_container.shongshoy-toc li.has-hierarchy {
	margin-left: calc(var(--ss-toc-depth, 0) * 16px) !important;
}
#toc_container.shongshoy-toc a {
	display: flex;
	align-items: flex-start;
	gap: 4px;
	padding: 3px 0;
	color: var(--ss-toc-link) !important;
	text-decoration: none !important;
	border-radius: 6px;
}
#toc_container.shongshoy-toc a:hover {
	color: var(--ss-toc-accent) !important;
}
#toc_container.shongshoy-toc .toc_number {
	flex: 0 0 auto;
	min-width: 1.45em;
	color: var(--ss-toc-accent);
	font-weight: 700;
}
.ss-native-sitemap {
	--ss-toc-bg: %1$s;
	--ss-toc-border: %2$s;
	--ss-toc-title: %3$s;
	--ss-toc-link: %4$s;
	display: grid;
	gap: 18px;
	margin: 24px 0;
}
.ss-native-sitemap-section {
	padding: 18px;
	background: var(--ss-toc-bg);
	border: 1px solid var(--ss-toc-border);
	border-radius: 12px;
}
.ss-native-sitemap-section h2 {
	margin: 0 0 12px !important;
	color: var(--ss-toc-title) !important;
	font-size: 2.2rem !important;
}
.ss-native-sitemap-section ul {
	margin: 0 !important;
	padding-left: 1.25rem !important;
}
.ss-native-sitemap-section li {
	margin: 0 0 8px !important;
}
.ss-native-sitemap-section a {
	color: var(--ss-toc-link);
	text-decoration: none;
}
html.ss-dark-mode .ss-native-sitemap-section {
	background: var(--ss-surface, #182230);
	border-color: var(--ss-border, #334155);
}
html.ss-dark-mode #toc_container.shongshoy-toc {
	--ss-toc-bg: var(--ss-surface, #182230);
	--ss-toc-border: var(--ss-border, #334155);
	--ss-toc-title: var(--ss-text, #e5edf6);
	--ss-toc-link: var(--ss-accent-dark, #7dd3fc);
	--ss-toc-accent: var(--ss-accent, #38bdf8);
}
@media (max-width: 768px) {
	#toc_container.shongshoy-toc { margin: 18px 0 !important; border-radius: 10px !important; }
	#toc_container.shongshoy-toc .ss-toc-header { padding: 12px 14px 9px !important; }
	#toc_container.shongshoy-toc .ss-toc-list { padding: 10px 14px 14px !important; }
	#toc_container.shongshoy-toc .toc_title,
	#toc_container.shongshoy-toc p.toc_title { font-size: 1.9rem !important; }
	#toc_container.shongshoy-toc li.has-hierarchy { margin-left: calc(var(--ss-toc-depth, 0) * 10px) !important; }
}
',
		esc_html( $bg ),
		esc_html( $border ),
		esc_html( $title ),
		esc_html( $link ),
		esc_html( $accent ),
		$width,
		$offset
	);

	$handle = 'colormag_style';
	if ( ! wp_style_is( $handle, 'enqueued' ) ) {
		$handle = 'ss-native-toc';
		wp_register_style( $handle, false, array(), wp_get_theme()->get( 'Version' ) );
		wp_enqueue_style( $handle );
	}
	wp_add_inline_style( $handle, $css );
}

function ss_native_toc_dequeue_plugin_assets() {
	if ( is_admin() || ! ss_native_toc_enabled() || ! ss_native_toc_bool( 'ss_native_toc_replace_plugin', true ) ) {
		return;
	}

	$style_handles = array( 'toc-screen', 'toc-screen-css', 'table-of-contents-plus', 'table-of-contents-plus-css' );
	$script_handles = array( 'toc-front', 'toc-front-js', 'table-of-contents-plus', 'table-of-contents-plus-js' );

	foreach ( $style_handles as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
	foreach ( $script_handles as $handle ) {
		wp_dequeue_script( $handle );
		wp_deregister_script( $handle );
	}
}

function ss_native_toc_sitemap_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'pages'      => '1',
			'posts'      => '1',
			'categories' => '1',
		),
		$atts,
		'sitemap'
	);

	$output = '<div class="ss-native-sitemap">';
	if ( '0' !== (string) $atts['pages'] ) {
		$output .= ss_native_toc_sitemap_pages_shortcode();
	}
	if ( '0' !== (string) $atts['categories'] ) {
		$output .= ss_native_toc_sitemap_categories_shortcode();
	}
	if ( '0' !== (string) $atts['posts'] ) {
		$output .= ss_native_toc_sitemap_posts_shortcode();
	}
	$output .= '</div>';

	return $output;
}

function ss_native_toc_sitemap_pages_shortcode( $atts = array() ) {
	$pages = get_pages(
		array(
			'sort_column' => 'menu_order,post_title',
			'post_status' => 'publish',
		)
	);

	if ( ! $pages ) {
		return '';
	}

	$output = '<section class="ss-native-sitemap-section"><h2>' . esc_html__( 'Pages', 'shongshoy' ) . '</h2><ul>';
	foreach ( $pages as $page ) {
		$output .= '<li><a href="' . esc_url( get_permalink( $page->ID ) ) . '">' . esc_html( get_the_title( $page->ID ) ) . '</a></li>';
	}
	$output .= '</ul></section>';

	return $output;
}

function ss_native_toc_sitemap_posts_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'limit' => 100,
		),
		$atts,
		'sitemap_posts'
	);
	$query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 500, absint( $atts['limit'] ) ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);

	if ( ! $query->have_posts() ) {
		return '';
	}

	$output = '<section class="ss-native-sitemap-section"><h2>' . esc_html__( 'Posts', 'shongshoy' ) . '</h2><ul>';
	while ( $query->have_posts() ) {
		$query->the_post();
		$output .= '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
	}
	wp_reset_postdata();
	$output .= '</ul></section>';

	return $output;
}

function ss_native_toc_sitemap_categories_shortcode( $atts = array() ) {
	$categories = get_categories(
		array(
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( ! $categories ) {
		return '';
	}

	$output = '<section class="ss-native-sitemap-section"><h2>' . esc_html__( 'Categories', 'shongshoy' ) . '</h2><ul>';
	foreach ( $categories as $category ) {
		$output .= '<li><a href="' . esc_url( get_category_link( $category->term_id ) ) . '">' . esc_html( $category->name ) . '</a></li>';
	}
	$output .= '</ul></section>';

	return $output;
}

function ss_native_toc_footer_script() {
	if ( is_admin() || ! ss_native_toc_enabled() ) {
		return;
	}

	$config = array(
		'smooth' => ss_native_toc_bool( 'ss_native_toc_smooth_scroll', true ),
		'offset' => max( 0, min( 240, absint( get_theme_mod( 'ss_native_toc_scroll_offset', 82 ) ) ) ),
	);
	?>
	<script>
	(function(){
		var config = <?php echo wp_json_encode( $config ); ?>;
		document.addEventListener('click', function(event){
			var toggle = event.target.closest ? event.target.closest('[data-ss-toc] .ss-toc-toggle') : null;
			if (toggle) {
				var box = toggle.closest('[data-ss-toc]');
				var collapsed = !box.classList.contains('is-collapsed');
				box.classList.toggle('is-collapsed', collapsed);
				toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
				toggle.textContent = collapsed ? '<?php echo esc_js( __( 'Show', 'shongshoy' ) ); ?>' : '<?php echo esc_js( __( 'Hide', 'shongshoy' ) ); ?>';
				return;
			}
			if (!config.smooth) return;
			var link = event.target.closest ? event.target.closest('[data-ss-toc] a[href^="#"]') : null;
			if (!link) return;
			var id = decodeURIComponent(link.getAttribute('href').slice(1));
			var target = document.getElementById(id);
			if (!target) return;
			event.preventDefault();
			var top = target.getBoundingClientRect().top + window.pageYOffset - config.offset;
			window.history.pushState(null, '', '#' + encodeURIComponent(id));
			window.scrollTo({ top: top, behavior: 'smooth' });
		});
	})();
	</script>
	<?php
}

function ss_native_toc_rank_math_support( $plugins ) {
	if ( ! is_array( $plugins ) ) {
		$plugins = array();
	}
	$plugins['shongshoy-native-toc'] = 'Shongshoy Native Table of Contents';

	return $plugins;
}
