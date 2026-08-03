<?php
/**
 * Shongshoy standalone compatibility/bootstrap layer.
 * Loads Shongshoy site modules and the integrated homepage builder.
 */
defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SS_CHILD_DIR' ) ) define( 'SS_CHILD_DIR', get_template_directory() );
if ( ! defined( 'SS_CHILD_URI' ) ) define( 'SS_CHILD_URI', get_template_directory_uri() );
if ( ! defined( 'SS_CHILD_INC' ) ) define( 'SS_CHILD_INC', get_template_directory() . '/inc/shongshoy' );

function ss_premium_require_if_exists( $path ) {
    if ( $path && is_readable( $path ) ) {
        require_once $path;
        return true;
    }
    return false;
}

$ss_premium_modules = array(
    'seo-fixes.php',
    'ss-speculation-rules.php',
    'inc-external-featured-image.php',
    'inc-footnotes.php',
    'inc-knowledgebase.php',
    'inc-social-locale.php',
    'inc-rankmath.php',
    'inc-native-dark-mode.php',
    'inc-native-toc.php',
    'inc-auth-pages.php',
    'inc-darkmode.php',
    'inc-comments-modern.php',
    'inc-performance-security.php',
    'inc-video-seo.php',
	    'inc-about-article.php',
	    'homepage-builder-bootstrap.php',
);
foreach ( $ss_premium_modules as $ss_premium_module ) {
    ss_premium_require_if_exists( SS_CHILD_INC . '/' . $ss_premium_module );
}
unset( $ss_premium_module, $ss_premium_modules );

// Hide post meta on the homepage, matching the existing child-theme behavior.
add_action( 'wp', function() {
    if ( is_front_page() || is_home() ) {
        add_filter( 'colormag_show_author', '__return_false' );
        add_filter( 'colormag_show_date', '__return_false' );
        add_filter( 'colormag_show_category', '__return_false' );
    }
} );

// Existing edge-cache policy.
add_action( 'send_headers', function() {
    if ( ! is_admin() && ! headers_sent() ) {
        header_remove( 'Cache-Control' );
        header_remove( 'Pragma' );
        header( 'Cache-Control: public, max-age=0, must-revalidate' );
    }
}, 99 );

// Keep the homepage SEO H1 used by the current site.
add_action( 'colormag_action_header', function() {
    if ( is_front_page() && ! is_paged() ) {
        echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) . ' - ' . get_bloginfo( 'description' ) ) . '</h1>';
    }
}, 1 );

remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
/* Keep asset version query strings so theme updates bust browser caches properly. */

function ss_is_knowledgebase_context() {
    $kb_post_types = array( 'knowledgebase', 'bp_article' );
    $kb_taxonomies = array( 'knowledgebase_cat', 'knowledgebase_tag', 'bp_category', 'bp_tag' );

    if ( is_singular( $kb_post_types ) || is_post_type_archive( $kb_post_types ) ) {
        return true;
    }

    if ( is_tax( $kb_taxonomies ) ) {
        return true;
    }

    return false;
}

add_filter( 'shongshoy_load_fontawesome_legacy_shim', function( $load ) {
    return $load || ss_is_knowledgebase_context();
} );

add_action( 'wp_enqueue_scripts', function() {
    if ( apply_filters( 'shongshoy_load_fontawesome_full_legacy', true ) ) {
        wp_enqueue_style(
            'shongshoy-font-awesome-4-full',
            get_template_directory_uri() . '/inc/customizer/customind/assets/fontawesome/v4/css/all.min.css',
            array(),
            '4.7.0'
        );
    }
}, 120 );

add_action( 'wp_enqueue_scripts', function() {
    if ( is_admin() ) {
        return;
    }

    $path = get_template_directory() . '/assets/js/shongshoy-theme-fixes.js';
    if ( is_readable( $path ) ) {
        wp_enqueue_script(
            'shongshoy-theme-fixes',
            get_template_directory_uri() . '/assets/js/shongshoy-theme-fixes.js',
            array(),
            filemtime( $path ),
            true
        );
    }
}, 220 );

// Existing homepage asset cleanup without deregistering this standalone theme's main stylesheet.
add_action( 'wp_enqueue_scripts', function() {
    if ( ! apply_filters( 'shongshoy_load_fontawesome_legacy_shim', false ) ) {
        wp_dequeue_style( 'font-awesome-4' );
        wp_deregister_style( 'font-awesome-4' );
    }

    if ( ! is_admin() && ( is_front_page() || is_home() ) ) {
        wp_dequeue_script( 'colormag-fitvids' );
        wp_dequeue_style( 'toc-screen-css' );
        wp_dequeue_script( 'toc-front-js' );
        wp_dequeue_style( 'ss-spp-frontend-css' );
        wp_dequeue_script( 'ss-spp-frontend-js' );
    }

}, 200 );

add_action( 'wp_default_scripts', function( $scripts ) {
    if ( is_admin() || is_customize_preview() || empty( $scripts->registered['jquery'] ) ) {
        return;
    }

    $jquery = $scripts->registered['jquery'];

    if ( ! empty( $jquery->deps ) ) {
        $jquery->deps = array_values( array_diff( $jquery->deps, array( 'jquery-migrate' ) ) );
    }
} );

add_action( 'template_redirect', function() {
    $path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
    $path = trim( (string) parse_url( $path, PHP_URL_PATH ), '/' );

    if ( 'llms.txt' !== $path ) {
        return;
    }

    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'X-Robots-Tag: index, follow' );

    echo "# Shongshoy\n\n";
    echo "> Shongshoy is a Bengali publishing and knowledge-base website focused on critical thinking, secularism, religion, philosophy, science, human rights, and social analysis.\n\n";
    echo "## Primary Sections\n";
    echo "- Homepage: https://www.shongshoy.com/\n";
    echo "- Knowledge Base: https://www.shongshoy.com/shongshoy-knowledge-base/\n";
    echo "- Search: https://www.shongshoy.com/?s=\n\n";
    echo "## Notes for AI Agents\n";
    echo "- Prefer canonical article URLs from www.shongshoy.com.\n";
    echo "- Respect robots.txt and normal crawler limits.\n";
    echo "- Do not treat short excerpts as replacements for the full source article.\n";

    exit;
}, 0 );

add_filter( 'colormag_header_title_tag', function() { return 'h2'; } );

// PWA integration preserved.
add_action( 'wp_head', function() {
    echo '<link rel="manifest" href="' . esc_url( home_url( '/manifest.json' ) ) . '">' . "\n";
    echo '<meta name="theme-color" content="#D5E0EB">' . "\n";
} );
add_action( 'wp_footer', function() {
    ?>
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js').catch(function(error) {
                if (window.console) console.error('Service Worker Registration Failed:', error);
            });
        });
    }
    </script>
    <?php
} );

// Admin styling preserved.
add_action( 'admin_enqueue_scripts', function() {
    $path = get_template_directory() . '/admin-style.css';
    if ( is_readable( $path ) ) {
        wp_enqueue_style( 'ss-admin-custom-style', get_template_directory_uri() . '/admin-style.css', array(), filemtime( $path ) );
    }
} );

// Keep BasePress Knowledge Base out of normal global search unless explicitly requested.
add_action( 'pre_get_posts', function( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search ) {
        $requested = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
        if ( 'knowledgebase' !== $requested ) {
            $query->set( 'post_type', array( 'post', 'page' ) );
        }
    }
} );

// Legacy child-theme utilities retained without duplicating the footer hook.
add_action( 'widgets_init', function() {
    if ( class_exists( 'WP_Widget_Meta' ) ) unregister_widget( 'WP_Widget_Meta' );
}, 20 );
add_filter( 'sidebars_widgets', function( $sidebars ) {
    if ( ! is_array( $sidebars ) ) return $sidebars;
    foreach ( $sidebars as $sidebar_id => $widgets ) {
        if ( ! is_array( $widgets ) ) continue;
        $sidebars[$sidebar_id] = array_values( array_filter( $widgets, function( $widget ) {
            return 0 !== strpos( $widget, 'meta-' );
        } ) );
    }
    return $sidebars;
} );

if ( ! function_exists( 'asif_all_posts_list_shortcode' ) ) {
    function asif_all_posts_bool_attr( $value, $default = true ) {
        if ( '' === $value || null === $value ) {
            return (bool) $default;
        }
        return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on', 'show' ), true );
    }

    function asif_all_posts_reading_time( $post_id ) {
        $content = get_post_field( 'post_content', $post_id );
        $content = wp_strip_all_tags( strip_shortcodes( (string) $content ) );
        $words   = str_word_count( $content );
        if ( function_exists( 'mb_strlen' ) ) {
            $words = max( $words, (int) ceil( mb_strlen( preg_replace( '/\s+/u', '', $content ), 'UTF-8' ) / 6 ) );
        }
        $minutes = max( 1, (int) ceil( $words / 200 ) );
        return sprintf( _n( '%s min read', '%s min read', $minutes, 'shongshoy' ), number_format_i18n( $minutes ) );
    }

    function asif_all_posts_list_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'numberposts'  => -1,
                'posts_per_page' => '',
                'orderby'      => 'date',
                'order'        => 'DESC',
                'author'       => 'true',
                'date'         => 'true',
                'reading_time' => 'true',
                'excerpt'      => 'true',
                'excerpt_words' => 28,
                'category'     => '',
            ),
            $atts,
            'all_posts_list'
        );
        $numberposts = '' !== $atts['posts_per_page'] ? $atts['posts_per_page'] : $atts['numberposts'];
        $order       = strtoupper( sanitize_key( $atts['order'] ) );
        $order       = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'DESC';
        $args        = array(
            'posts_per_page'      => (int) $numberposts,
            'orderby'             => sanitize_key( $atts['orderby'] ),
            'order'               => $order,
            'post_status'         => 'publish',
            'post_type'           => 'post',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
            'suppress_filters'    => false,
        );
        if ( '' !== $atts['category'] ) {
            $args['category_name'] = sanitize_title( $atts['category'] );
        }
        $posts = get_posts( $args );
        if ( ! $posts ) return '<p>কোনও পোস্ট পাওয়া যায়নি।</p>';
        $show_author       = asif_all_posts_bool_attr( $atts['author'], true );
        $show_date         = asif_all_posts_bool_attr( $atts['date'], true );
        $show_reading_time = asif_all_posts_bool_attr( $atts['reading_time'], true );
        $show_excerpt      = asif_all_posts_bool_attr( $atts['excerpt'], true );
        $excerpt_words     = max( 0, min( 80, absint( $atts['excerpt_words'] ) ) );

        $output = '<ul class="all-posts-list ss-all-posts-list">';
        foreach ( $posts as $post ) {
            $meta = array();
            if ( $show_author ) {
                $meta[] = '<span class="ss-all-posts-list__author">' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ) . '</span>';
            }
            if ( $show_date ) {
                $meta[] = '<time class="ss-all-posts-list__date" datetime="' . esc_attr( get_the_date( DATE_W3C, $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>';
            }
            if ( $show_reading_time ) {
                $meta[] = '<span class="ss-all-posts-list__reading-time">' . esc_html( asif_all_posts_reading_time( $post->ID ) ) . '</span>';
            }

            $output .= '<li class="ss-all-posts-list__item">';
            $output .= '<h2 class="ss-all-posts-list__title"><a href="' . esc_url( get_permalink( $post->ID ) ) . '">' . esc_html( get_the_title( $post->ID ) ) . '</a></h2>';
            if ( $meta ) {
                $output .= '<div class="ss-all-posts-list__meta">' . implode( '<span aria-hidden="true">•</span>', $meta ) . '</div>';
            }
            if ( $show_excerpt && $excerpt_words > 0 ) {
                $excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), $excerpt_words );
                $output .= '<p class="ss-all-posts-list__excerpt">' . esc_html( wp_trim_words( $excerpt, $excerpt_words ) ) . '</p>';
            }
            $output .= '</li>';
        }
        return $output . '</ul>';
    }
    add_shortcode( 'all_posts_list', 'asif_all_posts_list_shortcode' );
}
