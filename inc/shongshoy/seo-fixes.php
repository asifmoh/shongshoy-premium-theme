<?php
/**
 * Child Theme functions.php — SEO & Performance Optimized Version
 * ----------------------------------------------------------------
 * Scope: SEO corrections, Performance tweaks, Asset cleanup.
 * * Improvements:
 * - Removed heavy Output Buffering (regex on HTML).
 * - Used native WP filters for meta tags and JSON-LD.
 * - Proper dequeuing of Google Fonts and FA Shims.
 * - Dynamic Social Image Alt Text.
 */

defined( 'ABSPATH' ) || exit;

/* -----------------------------------------------------------
 * 1. Helpers
 * ---------------------------------------------------------*/
if ( ! function_exists( 'ss_is_front_context' ) ) {
    function ss_is_front_context() {
        if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return false;
        }
        return true;
    }
}

if ( ! function_exists( 'ss_rank_math_is_active' ) ) {
    function ss_rank_math_is_active() {
        return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
    }
}

if ( ! function_exists( 'ss_is_hi_landing_request' ) ) {
    function ss_is_hi_landing_request() {
        if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return false;
        }

        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
        $path        = (string) parse_url( $request_uri, PHP_URL_PATH );

        return '/hi' === untrailingslashit( $path );
    }
}

if ( ! function_exists( 'ss_is_valid_public_image_url' ) ) {
    function ss_is_valid_public_image_url( $url ) {
        $url = is_string( $url ) ? trim( $url ) : '';
        if ( '' === $url ) {
            return false;
        }

        $scheme = wp_parse_url( $url, PHP_URL_SCHEME );
        $host   = wp_parse_url( $url, PHP_URL_HOST );

        return in_array( $scheme, array( 'http', 'https' ), true ) && ! empty( $host );
    }
}

if ( ! function_exists( 'ss_get_social_image_alt' ) ) {
    function ss_get_social_image_alt() {
        $alt_text = '';

        if ( is_singular() ) {
            $thumb_id = get_post_thumbnail_id( get_queried_object_id() );
            if ( $thumb_id ) {
                $alt_text = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
            }
        }

        return $alt_text ? $alt_text : wp_get_document_title();
    }
}

add_action( 'template_redirect', function() {
    if ( ss_is_hi_landing_request() ) {
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
}, 0 );

add_filter( 'rank_math/frontend/canonical', function( $canonical ) {
    return ss_is_hi_landing_request() ? home_url( '/' ) : $canonical;
}, 20 );

/* -----------------------------------------------------------
 * 2. Social Image Resolver (Cloudflare R2 + WebP Support)
 * ---------------------------------------------------------*/
if ( ! function_exists( 'ss_r2_webp_target' ) ) {
    function ss_r2_webp_target( $url ) {
        $u = (string) $url;
        if ( strpos( $u, 'assets.shongshoy.com/' ) !== false || preg_match( '/\.webp(\?|$)/i', $u ) ) {
            return $url;
        }
        // Convert WP local uploads to R2 WebP format
        if ( preg_match( '#/wp-content/uploads/(\d{4})/(\d{2})/([^/?#]+?)\.(jpe?g|png)(?:\?([^#]*))?#i', $u, $m ) ) {
            $year  = $m[1];
            $month = $m[2];
            $name  = $m[3];
            $qs    = ( isset( $m[5] ) && $m[5] !== '' ) ? ( '?' . $m[5] ) : '';
            return "https://assets.shongshoy.com/wp-content/uploads/$year/$month/$name.webp" . $qs;
        }
        return $url;
    }
}

if ( ! function_exists( 'ss_resolve_social_image' ) ) {
    function ss_resolve_social_image( $post_id = null ) {
        $url = '';
        $pid = $post_id ?: ( is_singular() ? get_queried_object_id() : 0 );

        if ( $pid ) {
            // 1. Check Featured Image
            $fid = get_post_thumbnail_id( $pid );
            if ( $fid ) {
                $img = wp_get_attachment_image_src( $fid, 'full' );
                if ( is_array( $img ) && ! empty( $img[0] ) ) {
                    $url = $img[0];
                }
            }
            // 2. Fallback: First image in content
            if ( ! $url ) {
                $post = get_post( $pid );
                if ( $post && $post->post_content ) {
                    if ( preg_match( '/<img[^>]+src=[\"\']([^\"\']+)[\"\']/i', $post->post_content, $m ) ) {
                        $url = $m[1];
                    }
                }
            }
        }

        // 3. Fallback: Site Icon
        if ( ! $url ) {
            $icon_id = get_option( 'site_icon' );
            if ( $icon_id ) {
                $img = wp_get_attachment_image_src( $icon_id, 'full' );
                if ( is_array( $img ) && ! empty( $img[0] ) ) {
                    $url = $img[0];
                }
            }
        }

        // 4. Ultimate Fallback (Default Image)
        if ( ! $url ) {
            $url = 'https://assets.shongshoy.com/2022/07/shongshoy_1200x630.png';
        }

        return ss_r2_webp_target( $url );
    }
}

/* -----------------------------------------------------------
 * 3. Rank Math & Schema JSON-LD Adjustments
 * ---------------------------------------------------------*/
add_filter( 'rank_math/json_ld', function( $data, $jsonld ) {
    // Fix Organization Logo Dimensions
    if ( isset( $data['Organization'] ) ) {
        if ( isset( $data['Organization']['logo'] ) && is_array( $data['Organization']['logo'] ) ) {
            $data['Organization']['logo']['width']  = 112;
            $data['Organization']['logo']['height'] = 112;
        }
    }
    
    // Ensure article/page schema nodes have an image.
    $img = ss_resolve_social_image();
    if ( $img && is_array( $data ) ) {
        foreach ( $data as $key => $piece ) {
            if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
                continue;
            }

            $types = is_array( $piece['@type'] ) ? $piece['@type'] : array( $piece['@type'] );
            if ( array_intersect( $types, array( 'Article', 'BlogPosting', 'NewsArticle', 'WebPage' ) ) && empty( $data[ $key ]['image'] ) ) {
                $data[ $key ]['image'] = array( $img );
            }
        }
    }

    return $data;
}, 10, 2 );

/* -----------------------------------------------------------
 * 4. Meta Tags Optimization (Native Hooks)
 * ---------------------------------------------------------*/
add_action( 'wp_head', function() {
    if ( ! ss_is_front_context() ) return;
    if ( ss_rank_math_is_active() ) return;

    // Force og:locale
    // Note: Rank Math usually handles this, but forcing just in case
    echo '<meta property="og:locale" content="bn_BD" />' . "\n";

    $image    = ss_resolve_social_image();
    $alt_text = ss_get_social_image_alt();

    if ( $image ) {
        echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
        echo '<meta property="og:image:secure_url" content="' . esc_url( $image ) . '" />' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
    }

    if ( $alt_text ) {
        echo '<meta name="twitter:image:alt" content="' . esc_attr( $alt_text ) . '">' . "\n";
        echo '<meta property="og:image:alt" content="' . esc_attr( $alt_text ) . '">' . "\n";
    }

}, 5 ); // Priority 5 to run early in wp_head

/* -----------------------------------------------------------
 * 5. Hreflang & x-default (Polylang Support)
 * ---------------------------------------------------------*/
add_action( 'wp_head', function() {
    if ( ! function_exists( 'pll_languages_list' ) ) return;
    if ( function_exists( 'pll_the_languages' ) || ss_rank_math_is_active() ) return;

    $langs = pll_languages_list( array( 'fields' => 'slug' ) );
    if ( empty( $langs ) ) return;

    // Output hreflangs
    foreach ( $langs as $slug ) {
        $url = pll_home_url( $slug );
        $hl  = ( $slug === 'bn' ) ? 'bn-BD' : $slug;
        echo '<link rel="alternate" hreflang="' . esc_attr( $hl ) . '" href="' . esc_url( $url ) . '" />' . "\n";
    }

    // Output x-default
    $def_slug = function_exists( 'pll_default_language' ) ? pll_default_language() : 'bn';
    $def_url  = pll_home_url( $def_slug );
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( home_url( '/' ) ) . '" />' . "\n"; // Home URL as x-default safe bet
}, 1 );

/* -----------------------------------------------------------
 * 6. Asset Cleanup (Performance)
 * ---------------------------------------------------------*/
add_action( 'wp_enqueue_scripts', function() {
    // Disable Google Fonts (Theme loaded)
    wp_dequeue_style( 'colormag-google-fonts' );
    wp_dequeue_style( 'colormag-fonts' );
    
    // Remove FA4 shims outside Knowledge Base pages.
    if ( ! apply_filters( 'shongshoy_load_fontawesome_legacy_shim', false ) ) {
        wp_dequeue_style( 'font-awesome-4' );
        wp_deregister_style( 'font-awesome-4' );
    }
    
}, 100 ); // High priority to ensure they are dequeued last

/* -----------------------------------------------------------
 * 7. Fix Knowledgebase/Missing Social Images via Filter
 * ---------------------------------------------------------*/
// Rank Math Fallback for OG Image
add_filter( 'rank_math/opengraph/facebook/image', function( $image ) {
    if ( ! ss_is_valid_public_image_url( $image ) ) {
        return ss_resolve_social_image();
    }
    return $image;
});

// Rank Math Fallback for Twitter Image
add_filter( 'rank_math/opengraph/twitter/image', function( $image ) {
    if ( ! ss_is_valid_public_image_url( $image ) ) {
        return ss_resolve_social_image();
    }
    return $image;
});

add_filter( 'rank_math/opengraph/twitter/card_type', function( $type ) {
    return 'summary_large_image';
});

add_action( 'template_redirect', function() {
    if ( ! is_front_page() || is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }

    ob_start( function( $html ) {
        return preg_replace( '/<h([1-6])\b([^>]*)>\s*(?:<span\b[^>]*>\s*<\/span>\s*)?<\/h\1>/iu', '', $html );
    } );
}, 2 );
