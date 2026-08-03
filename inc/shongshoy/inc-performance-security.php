<?php
/**
 * Module: Performance & Security Enhancements
 * -------------------------------------------------------------------
 * - Disable Emojis
 * - Disable XML-RPC
 * - Block User Enumeration
 * - Remove Global Styles (Gutenberg default)
 * - Add Preconnect/DNS-prefetch for R2 Assets
 * - Accessibility Keyboard Focus
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* -----------------------------------------------------------
 * ১. Performance: Resource Hints (Preconnect for R2)
 * ---------------------------------------------------------*/
add_action( 'wp_head', function() {
    if ( ! is_admin() ) {
        echo "\n";
        echo '<link rel="preconnect" href="https://assets.shongshoy.com" crossorigin />' . "\n";
        echo '<link rel="preconnect" href="https://cdn.shongshoy.com" crossorigin />' . "\n";
        echo '<link rel="dns-prefetch" href="https://assets.shongshoy.com" />' . "\n";
        echo '<link rel="dns-prefetch" href="https://cdn.shongshoy.com" />' . "\n";
    }
}, 1 );

/* -----------------------------------------------------------
 * ২. Performance: Disable WordPress Emojis
 * ---------------------------------------------------------*/
add_action( 'init', function() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
} );

// Remove emoji DNS prefetch
add_filter( 'emoji_svg_url', '__return_false' );

/* -----------------------------------------------------------
 * ৩. Performance: Remove Global Inline Styles
 * ---------------------------------------------------------*/
add_action( 'wp_enqueue_scripts', function() {
    // Gutenberg-এর অপ্রয়োজনীয় গ্লোবাল স্টাইল রিমুভ করা
    wp_dequeue_style( 'global-styles' );
}, 100 );

/* -----------------------------------------------------------
 * ৪. Security: Disable XML-RPC (Block Brute-force & DDoS)
 * ---------------------------------------------------------*/
add_filter( 'xmlrpc_enabled', '__return_false' );

// Remove XML-RPC link from HTTP headers
add_filter( 'wp_headers', function( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
} );

/* -----------------------------------------------------------
 * ৫. Security: Block User Enumeration
 * ---------------------------------------------------------*/
add_action( 'template_redirect', function() {
    // ?author=1 লিংকে গেলে হোমপেজে রিডাইরেক্ট করবে
    if ( is_author() && isset( $_GET['author'] ) && preg_match( '/^\d+$/', $_GET['author'] ) ) {
        wp_safe_redirect( home_url(), 301 );
        exit;
    }
} );

/* -----------------------------------------------------------
 * ৬. Accessibility: Keyboard Navigation Focus (Inline CSS)
 * ---------------------------------------------------------*/
add_action( 'wp_head', function() {
    if ( ! is_admin() ) {
        echo "<style>\n";
        echo "/* SS Accessibility Focus */\n";
        echo ":focus-visible { outline: 2px solid #007aff !important; outline-offset: 2px; }\n";
        echo "</style>\n";
    }
}, 100 );
