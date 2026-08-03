<?php

defined( 'ABSPATH' ) || exit;

final class SSHP_Plugin {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'load_textdomain' ) );
        add_action( 'widgets_init', array( $this, 'register_widget_areas' ) );
        add_filter( 'template_include', array( $this, 'template_include' ), 9999 );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 99 );
        add_filter( 'body_class', array( $this, 'body_classes' ) );

        add_action( 'save_post', array( $this, 'invalidate_on_save_post' ), 20, 3 );
        add_action( 'deleted_post', array( $this, 'invalidate_cache' ) );
        add_action( 'set_object_terms', array( $this, 'invalidate_on_set_terms' ), 20, 6 );
        add_action( 'created_term', array( $this, 'invalidate_cache' ) );
        add_action( 'edited_term', array( $this, 'invalidate_cache' ) );
        add_action( 'delete_term', array( $this, 'invalidate_cache' ) );

        if ( is_admin() ) {
            SSHP_Settings::instance();
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain( 'shongshoy-homepage-builder', false, dirname( plugin_basename( SSHP_FILE ) ) . '/languages' );
    }

    public function register_widget_areas() {
        for ( $i = 1; $i <= 4; $i++ ) {
            register_sidebar(
                array(
                    'name'          => sprintf( __( 'Homepage Custom Area %d', 'shongshoy-homepage-builder' ), $i ),
                    'id'            => 'sshp-custom-area-' . $i,
                    'description'   => __( 'Use this area inside a Homepage Builder Widget Area section.', 'shongshoy-homepage-builder' ),
                    'before_widget' => '<div id="%1$s" class="widget %2$s sshp-embedded-widget">',
                    'after_widget'  => '</div>',
                    'before_title'  => '<h3 class="widget-title">',
                    'after_title'   => '</h3>',
                )
            );
        }
    }

    public static function defaults() {
        return array(
            'enabled'               => 1,
            'preset'                => 'hybrid',
            'sidebar'               => 'show',
            'density'               => 'comfortable',
            'accent_color'          => '#1f5f8b',
            'dedupe'                => 1,
            'top_enabled'           => 1,
            'slider_category'       => 'sticky',
            'slider_count'          => 4,
            'beside_category'       => 'sticky-notes',
            'beside_count'          => 4,
            'slider_autoplay'       => 6000,
            'top_show_meta'         => 1,
            'sections'              => self::default_sections(),
        );
    }

    public static function default_sections() {
        return array(
            array(
                'enabled'        => 1,
                'type'           => 'category_directory',
                'title'          => 'বিষয় অনুসারে পড়ুন',
                'width'          => 'full',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => '',
                'count'          => 12,
                'excerpt_words'  => 18,
                'image_mode'     => 'none',
                'columns'        => 4,
                'show_more_text' => '',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => 'islam,science,religion,history,feminism,philosophy',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'category_digest',
                'title'          => 'সম্পাদকের নির্বাচন',
                'width'          => 'full',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => 'editorial',
                'count'          => 6,
                'excerpt_words'  => 28,
                'image_mode'     => 'lead',
                'columns'        => 2,
                'show_more_text' => 'আরও পড়ুন',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'article_list',
                'title'          => 'বিজ্ঞান বিষয়ক প্রবন্ধ',
                'width'          => 'half',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => 'science',
                'count'          => 6,
                'excerpt_words'  => 20,
                'image_mode'     => 'none',
                'columns'        => 1,
                'show_more_text' => 'সব লেখা',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'article_list',
                'title'          => 'ধর্ম ও রাজনীতি',
                'width'          => 'half',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => 'religion',
                'count'          => 6,
                'excerpt_words'  => 20,
                'image_mode'     => 'none',
                'columns'        => 1,
                'show_more_text' => 'সব লেখা',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'article_list',
                'title'          => 'নারীবাদ ও মানবাধিকার',
                'width'          => 'half',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => 'feminism',
                'count'          => 6,
                'excerpt_words'  => 20,
                'image_mode'     => 'none',
                'columns'        => 1,
                'show_more_text' => 'সব লেখা',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'article_list',
                'title'          => 'ইতিহাস ও দর্শন',
                'width'          => 'half',
                'style'          => 'inherit',
                'source'         => 'post',
                'term_slug'      => 'history',
                'count'          => 6,
                'excerpt_words'  => 20,
                'image_mode'     => 'none',
                'columns'        => 1,
                'show_more_text' => 'সব লেখা',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
            array(
                'enabled'        => 1,
                'type'           => 'category_directory',
                'title'          => 'সংশয় জ্ঞানকোষ',
                'width'          => 'full',
                'style'          => 'knowledge',
                'source'         => 'knowledgebase',
                'term_slug'      => '',
                'count'          => 12,
                'excerpt_words'  => 16,
                'image_mode'     => 'none',
                'columns'        => 3,
                'show_more_text' => '',
                'show_more_url'  => '',
                'items'          => '',
                'post_ids'       => '',
                'term_slugs'     => '',
                'block_id'       => 0,
                'widget_area'    => 'sshp-custom-area-1',
            ),
        );
    }

    public static function get_settings() {
        $saved = get_option( SSHP_OPTION, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        $settings = wp_parse_args( $saved, self::defaults() );
        if ( ! array_key_exists( 'sections', $saved ) || ! is_array( $saved['sections'] ) ) {
            $settings['sections'] = self::default_sections();
        } else {
            $settings['sections'] = $saved['sections'];
        }
        return $settings;
    }

    public static function get_cache_generation() {
        return max( 1, absint( get_option( SSHP_CACHE_GENERATION_OPTION, 1 ) ) );
    }

    public static function bump_cache_generation() {
        $generation = self::get_cache_generation() + 1;
        update_option( SSHP_CACHE_GENERATION_OPTION, $generation, false );
        return $generation;
    }

    public static function activate() {
        if ( false === get_option( SSHP_OPTION, false ) ) {
            add_option( SSHP_OPTION, self::defaults() );
        }
        if ( false === get_option( SSHP_CACHE_GENERATION_OPTION, false ) ) {
            add_option( SSHP_CACHE_GENERATION_OPTION, 1, '', 'no' );
        }
    }

    public static function deactivate() {
        self::bump_cache_generation();
    }

    public function invalidate_cache() {
        self::bump_cache_generation();
    }

    public function invalidate_on_save_post( $post_id, $post, $update ) {
        unset( $update );
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! $post instanceof WP_Post ) {
            return;
        }
        if ( in_array( $post->post_type, array( 'post', 'knowledgebase', 'wp_block' ), true ) ) {
            self::bump_cache_generation();
        }
    }

    public function invalidate_on_set_terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
        unset( $terms, $tt_ids, $taxonomy, $append, $old_tt_ids );
        $post_type = get_post_type( $object_id );
        if ( in_array( $post_type, array( 'post', 'knowledgebase' ), true ) ) {
            self::bump_cache_generation();
        }
    }

    public function template_include( $template ) {
        if ( is_admin() || wp_doing_ajax() ) {
            return $template;
        }

        $settings = self::get_settings();
        if ( empty( $settings['enabled'] ) || ! is_front_page() ) {
            return $template;
        }

        $plugin_template = SSHP_DIR . 'templates/front-page.php';
        return file_exists( $plugin_template ) ? $plugin_template : $template;
    }

    public function enqueue_frontend_assets() {
        $settings = self::get_settings();
        if ( empty( $settings['enabled'] ) || ! is_front_page() ) {
            return;
        }

        wp_enqueue_style( 'sshp-frontend', SSHP_URL . 'assets/frontend.css', array(), SSHP_VERSION );
        wp_enqueue_script( 'sshp-frontend', SSHP_URL . 'assets/frontend.js', array(), SSHP_VERSION, true );

        $accent = sanitize_hex_color( $settings['accent_color'] ?? '' );
        if ( ! $accent ) {
            $accent = '#1f5f8b';
        }
        wp_add_inline_style( 'sshp-frontend', ':root{--sshp-accent:' . esc_html( $accent ) . ';}' );
    }

    public function body_classes( $classes ) {
        $settings = self::get_settings();
        if ( ! empty( $settings['enabled'] ) && is_front_page() ) {
            $classes[] = 'sshp-active';
            $classes[] = 'sshp-preset-' . sanitize_html_class( $settings['preset'] ?? 'hybrid' );
            $classes[] = 'sshp-density-' . sanitize_html_class( $settings['density'] ?? 'comfortable' );
            if ( 'hide' === ( $settings['sidebar'] ?? 'show' ) ) {
                $classes[] = 'sshp-no-sidebar';
            }
        }
        return $classes;
    }
}
