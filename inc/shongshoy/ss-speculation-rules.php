<?php
/**
 * SS Speculation Rules (Prefetch Guard)
 * Blocks problematic speculative prefetches to avoid Cloudflare 503 "prefetch refused" logs,
 * without affecting normal navigation or PWA behavior.
 *
 * Usage: Keep this file at: your-theme/inc/ss-speculation-rules.php
 * and ensure functions.php includes:
 *   require_once get_stylesheet_directory() . '/inc/ss-speculation-rules.php';
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('ss_output_speculation_rules')) {
    function ss_output_speculation_rules() {
        if (is_admin()) {
            return; // avoid wp-admin
        }

        if ( function_exists( 'wp_print_speculation_rules' ) || function_exists( 'wp_get_speculation_rules_configuration' ) ) {
            return;
        }

        // Build Speculation Rules to skip specific URLs from speculative prefetch
        $rules = [
            'prefetch' => [[
                'source'    => 'document',
                'where'     => [
                    'and' => [
                        ['not' => ['href_matches' => '*/page/*']],
                        ['not' => ['href_matches' => '*?ss_print=*']],
                    ]
                ],
                // eagerness: conservative | moderate | eager
                'eagerness' => 'moderate',
            ]],
        ];

        echo "\n<script type=\"speculationrules\">\n" . wp_json_encode($rules, JSON_UNESCAPED_SLASHES) . "\n</script>\n";
    }
    add_action('wp_head', 'ss_output_speculation_rules', 99);
}
