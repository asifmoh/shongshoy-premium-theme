<?php
/**
 * Module: Dark Mode plugin conditional dequeue
 * -------------------------------------------------------
 * Disables Dark Mode assets on Homepage for non-logged-in users (Performance).
 */
if ( ! defined('ABSPATH') ) { exit; }

if ( ! defined('SHY_DISABLE_DARK_MODE_ON_HOMEPAGE') ) {
    define('SHY_DISABLE_DARK_MODE_ON_HOMEPAGE', true);
}

add_action('wp_enqueue_scripts', function () {
    if ( SHY_DISABLE_DARK_MODE_ON_HOMEPAGE && is_front_page() && ! is_user_logged_in() ) {
        $css_handles = array('wp-dark-mode-css','wp-dark-mode-inline-css');
        $js_handles  = array('wp-dark-mode-automatic-js','wp-dark-mode-js');

        foreach ($css_handles as $h) {
            if ( wp_style_is($h, 'enqueued') || wp_style_is($h, 'registered') ) {
                wp_dequeue_style($h);
                wp_deregister_style($h);
            }
        }
        foreach ($js_handles as $h) {
            if ( wp_script_is($h, 'enqueued') || wp_script_is($h, 'registered') ) {
                wp_dequeue_script($h);
                wp_deregister_script($h);
            }
        }
        // Hide floating switch if markup exists
        add_action('wp_head', function(){
            echo '<style>.wp-dark-mode-floating-switch{display:none!important;visibility:hidden!important;}</style>';
        }, 999);
    }
}, 200);