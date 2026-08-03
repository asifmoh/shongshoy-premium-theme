<?php
/**
 * External Featured Image (URL based) — Shongshoy Modern (Full Version with Rank Math Fix)
 * ------------------------------------------------------------------------------------
 */

defined( 'ABSPATH' ) || exit;

// ১. কনস্ট্যান্ট এবং মেটা কি (আপনার মূল ফাইলের সব অপশন রাখা হয়েছে)
if ( ! defined( 'SS_EXT_FI_META_KEY' ) )  define( 'SS_EXT_FI_META_KEY', '_ss_external_featured_image_url' );
if ( ! defined( 'SS_EXT_FI_DUMMY_ID' ) )  define( 'SS_EXT_FI_DUMMY_ID', -1 );
if ( ! defined( 'SS_EXT_FI_ALT_KEY' ) )    define( 'SS_EXT_FI_ALT_KEY', '_ss_external_featured_image_alt' );
if ( ! defined( 'SS_EXT_FI_TITLE_KEY' ) )  define( 'SS_EXT_FI_TITLE_KEY', '_ss_external_featured_image_title' );
if ( ! defined( 'SS_EXT_FI_DESC_KEY' ) )   define( 'SS_EXT_FI_DESC_KEY', '_ss_external_featured_image_desc' );

/* =========================================================
 * Context & Helpers (মূল ফাইলের সব লজিক বজায় রাখা হয়েছে)
 * ======================================================= */

function ss_ext_fi_is_front_context(): bool {
    if ( is_admin() || (defined('REST_REQUEST') && REST_REQUEST) ) return false;
    return true;
}

function ss_ext_fi_get_url( $post_id ): string {
    $url = get_post_meta( (int) $post_id, SS_EXT_FI_META_KEY, true );
    return is_string( $url ) ? esc_url_raw( trim( $url ) ) : '';
}

function ss_ext_fi_get_alt( $post_id ): string {
    $alt = get_post_meta( $post_id, SS_EXT_FI_ALT_KEY, true );
    return is_string( $alt ) && !empty($alt) ? trim( $alt ) : get_the_title( $post_id );
}

function ss_ext_fi_get_title_attr( $post_id ): string {
    $title = get_post_meta( $post_id, SS_EXT_FI_TITLE_KEY, true );
    return is_string( $title ) && !empty($title) ? trim( $title ) : get_the_title( $post_id );
}

function ss_ext_fi_get_desc( $post_id ): string {
    $desc = get_post_meta( $post_id, SS_EXT_FI_DESC_KEY, true );
    return is_string( $desc ) ? trim( $desc ) : '';
}

// সাইজ ডাইমেনশন হেল্পার (মূল ফাইল থেকে নেওয়া)
function ss_ext_fi_get_size_dims( $size ): ?array {
    if ( is_array( $size ) && count( $size ) >= 2 ) return array( (int)$size[0], (int)$size[1] );
    if ( ! is_string( $size ) || $size === '' ) return null;
    $core = array( 'thumbnail', 'medium', 'medium_large', 'large' );
    if ( in_array( $size, $core, true ) ) {
        return array( (int) get_option( "{$size}_size_w" ), (int) get_option( "{$size}_size_h" ) );
    }
    global $_wp_additional_image_sizes;
    if ( isset( $_wp_additional_image_sizes[$size] ) ) {
        return array( (int) $_wp_additional_image_sizes[$size]['width'], (int) $_wp_additional_image_sizes[$size]['height'] );
    }
    return null;
}

function ss_ext_fi_get_post_types(): array {
    return apply_filters( 'ss_ext_fi_post_types', array( 'post', 'knowledgebase' ) );
}

function ss_ext_fi_post_supported( $post_id ): bool {
    $post = get_post( $post_id );
    return $post && in_array( $post->post_type, ss_ext_fi_get_post_types(), true );
}

function ss_ext_fi_home_variants_enabled(): bool {
    if ( ! function_exists( 'shongshoy_premium_is_home_surface' ) || ! shongshoy_premium_is_home_surface() ) {
        return false;
    }

    return (bool) get_theme_mod( 'shongshoy_premium_image_variants_enabled', false );
}

function ss_ext_fi_variant_widths(): array {
    $value = function_exists( 'shongshoy_premium_sanitize_width_list' )
        ? shongshoy_premium_sanitize_width_list( get_theme_mod( 'shongshoy_premium_image_variant_widths', '360,480,640,800,960,1200' ) )
        : '360,480,640,800,960,1200';

    $widths = array_filter( array_map( 'absint', explode( ',', $value ) ) );
    $widths = array_values( array_unique( $widths ) );
    sort( $widths, SORT_NUMERIC );

    return $widths;
}

function ss_ext_fi_variant_separator(): string {
    return '_' === get_theme_mod( 'shongshoy_premium_image_variant_separator', '-' ) ? '_' : '-';
}

function ss_ext_fi_variant_url( $url, $width ): string {
    $width = absint( $width );
    if ( ! $width ) {
        return '';
    }

    $parts = wp_parse_url( $url );
    $path  = is_array( $parts ) && ! empty( $parts['path'] ) ? $parts['path'] : '';
    if ( ! $path || ! preg_match( '/\.(webp|avif|jpe?g|png)$/i', $path ) ) {
        return '';
    }

    $variant_path = preg_replace( '/\.([a-z0-9]+)$/i', ss_ext_fi_variant_separator() . $width . '.$1', $path );
    if ( ! $variant_path || $variant_path === $path ) {
        return '';
    }

    $variant = '';
    if ( ! empty( $parts['scheme'] ) ) {
        $variant .= $parts['scheme'] . '://';
    }
    if ( ! empty( $parts['user'] ) ) {
        $variant .= $parts['user'];
        if ( ! empty( $parts['pass'] ) ) {
            $variant .= ':' . $parts['pass'];
        }
        $variant .= '@';
    }
    if ( ! empty( $parts['host'] ) ) {
        $variant .= $parts['host'];
    }
    if ( ! empty( $parts['port'] ) ) {
        $variant .= ':' . absint( $parts['port'] );
    }
    $variant .= $variant_path;
    if ( ! empty( $parts['query'] ) ) {
        $variant .= '?' . $parts['query'];
    }
    if ( ! empty( $parts['fragment'] ) ) {
        $variant .= '#' . $parts['fragment'];
    }

    return esc_url_raw( $variant );
}

function ss_ext_fi_variant_srcset( $url, $target_width = 0 ): string {
    $widths = ss_ext_fi_variant_widths();
    if ( ! $widths ) {
        return '';
    }

    $target_width = absint( $target_width );
    $max_width    = $target_width ? max( 360, $target_width * 2 ) : 0;
    $srcset       = array();

    foreach ( $widths as $width ) {
        if ( $max_width && $width > $max_width ) {
            continue;
        }
        $variant = ss_ext_fi_variant_url( $url, $width );
        if ( $variant ) {
            $srcset[] = esc_url( $variant ) . ' ' . absint( $width ) . 'w';
        }
    }

    if ( ! $srcset ) {
        $width   = reset( $widths );
        $variant = ss_ext_fi_variant_url( $url, $width );
        if ( $variant ) {
            $srcset[] = esc_url( $variant ) . ' ' . absint( $width ) . 'w';
        }
    }

    return implode( ', ', $srcset );
}

/* =========================================================
 * Metabox (আপনার সব SEO ফিল্ড এবং প্রিভিউ এখানে আছে)
 * ======================================================= */

add_action( 'add_meta_boxes', function() {
    foreach ( ss_ext_fi_get_post_types() as $screen ) {
        add_meta_box( 'ss-ext-featured-image', __( 'External Featured Image (URL)', 'shongshoy' ), 'ss_ext_fi_metabox_callback', $screen, 'side', 'low' );
    }
});

function ss_ext_fi_metabox_callback( $post ) {
    wp_nonce_field( 'ss_ext_fi_save', 'ss_ext_fi_nonce' );
    $url   = ss_ext_fi_get_url( $post->ID );
    $alt   = get_post_meta( $post->ID, SS_EXT_FI_ALT_KEY, true );
    $title = get_post_meta( $post->ID, SS_EXT_FI_TITLE_KEY, true );
    $desc  = get_post_meta( $post->ID, SS_EXT_FI_DESC_KEY, true );
    ?>
    <p><label><b>Image URL:</b></label><input type="url" name="ss_ext_fi_url" value="<?php echo esc_attr( $url ); ?>" style="width:100%;" /></p>
    <?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" style="max-width:100%;height:auto;border:1px solid #ddd;padding:2px;" /><?php endif; ?>
    <div style="margin-top:10px; border-top:1px solid #eee; padding-top:5px;">
        <p><label>Alt Text:</label><input type="text" name="ss_ext_fi_alt" value="<?php echo esc_attr( $alt ); ?>" style="width:100%;" /></p>
        <p><label>Title Attr:</label><input type="text" name="ss_ext_fi_title" value="<?php echo esc_attr( $title ); ?>" style="width:100%;" /></p>
        <p><label>Description (Schema):</label><textarea name="ss_ext_fi_desc" style="width:100%;"><?php echo esc_textarea( $desc ); ?></textarea></p>
    </div>
    <?php
}

add_action( 'save_post', function( $post_id ) {
    if ( ! isset( $_POST['ss_ext_fi_nonce'] ) || ! wp_verify_nonce( $_POST['ss_ext_fi_nonce'], 'ss_ext_fi_save' ) ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    update_post_meta( $post_id, SS_EXT_FI_META_KEY, esc_url_raw( $_POST['ss_ext_fi_url'] ) );
    update_post_meta( $post_id, SS_EXT_FI_ALT_KEY, sanitize_text_field( $_POST['ss_ext_fi_alt'] ) );
    update_post_meta( $post_id, SS_EXT_FI_TITLE_KEY, sanitize_text_field( $_POST['ss_ext_fi_title'] ) );
    update_post_meta( $post_id, SS_EXT_FI_DESC_KEY, sanitize_textarea_field( $_POST['ss_ext_fi_desc'] ) );
});

/* =========================================================
 * Frontend Overrides (Aspect Ratio এবং Home Page লজিক সহ)
 * ======================================================= */

add_filter( 'has_post_thumbnail', function( $has, $post ) {
    if ( $has || ! ss_ext_fi_is_front_context() ) return $has;
    return (bool) ss_ext_fi_get_url( ( $post instanceof WP_Post ) ? $post->ID : $post );
}, 10, 2 );

add_filter( 'post_thumbnail_id', function( $id, $post ) {
    if ( ! ss_ext_fi_is_front_context() || ( ! empty( $id ) && (int) $id > 0 ) ) return $id;
    $post_id = ( $post instanceof WP_Post ) ? $post->ID : $post;
    return ss_ext_fi_get_url( $post_id ) ? SS_EXT_FI_DUMMY_ID : $id;
}, 10, 2 );

add_filter( 'post_thumbnail_html', function( $html, $post_id, $thumb_id, $size, $attr ) {
    if ( ! ss_ext_fi_is_front_context() || (!empty($html) && (int)$thumb_id > 0) ) return $html;
    $url = ss_ext_fi_get_url( $post_id );
    if ( ! $url ) return $html;

    $dims = ss_ext_fi_get_size_dims( $size );
    
    $alt = ss_ext_fi_get_alt( $post_id );
    $title = ss_ext_fi_get_title_attr( $post_id );

    $attr = is_array( $attr ) ? $attr : array();
    $class = 'wp-post-image ss-ext-fi__img';
    if ( ! empty( $attr['class'] ) ) {
        $class = trim( sanitize_html_class( 'wp-post-image' ) . ' ' . $attr['class'] . ' ss-ext-fi__img' );
    }

    $loading = isset( $attr['loading'] ) && in_array( $attr['loading'], array( 'eager', 'lazy' ), true ) ? $attr['loading'] : 'lazy';
    $decoding = isset( $attr['decoding'] ) && in_array( $attr['decoding'], array( 'async', 'sync', 'auto' ), true ) ? $attr['decoding'] : 'async';
    $target_width = ! empty( $attr['data-ss-target-width'] ) ? absint( $attr['data-ss-target-width'] ) : ( $dims ? absint( $dims[0] ) : 0 );
    $image_slot   = ! empty( $attr['data-ss-image-slot'] ) ? sanitize_key( $attr['data-ss-image-slot'] ) : '';
    $srcset       = ss_ext_fi_home_variants_enabled() ? ss_ext_fi_variant_srcset( $url, $target_width ) : '';

    $style = $dims ? ' style="aspect-ratio:'.(int)$dims[0].'/'.(int)$dims[1].';"' : '';
    $img_attr = sprintf( ' src="%s" class="%s" alt="%s" title="%s" loading="%s" decoding="%s"', esc_url( $url ), esc_attr( $class ), esc_attr( $alt ), esc_attr( $title ), esc_attr( $loading ), esc_attr( $decoding ) );
    if ( $dims ) $img_attr .= ' width="'.(int)$dims[0].'" height="'.(int)$dims[1].'"';
    if ( ! empty( $attr['fetchpriority'] ) && in_array( $attr['fetchpriority'], array( 'high', 'low', 'auto' ), true ) ) {
        $img_attr .= ' fetchpriority="' . esc_attr( $attr['fetchpriority'] ) . '"';
    }
    if ( ! empty( $attr['sizes'] ) ) {
        $img_attr .= ' sizes="' . esc_attr( $attr['sizes'] ) . '"';
    }
    if ( $srcset ) {
        $img_attr .= ' srcset="' . esc_attr( $srcset ) . '"';
    }
    if ( $image_slot ) {
        $img_attr .= ' data-ss-image-slot="' . esc_attr( $image_slot ) . '"';
    }
    if ( $target_width ) {
        $img_attr .= ' data-ss-target-width="' . esc_attr( $target_width ) . '"';
    }

    return '<span class="ss-ext-fi"' . $style . '><img' . $img_attr . ' /></span>';
}, 10, 5 );

/* =========================================================
 * Rank Math Integration (The Critical Fix)
 * ======================================================= */

add_filter( 'rank_math/opengraph/facebook/image', 'ss_ext_fi_rankmath_social_img', 20 );
add_filter( 'rank_math/opengraph/twitter/image', 'ss_ext_fi_rankmath_social_img', 20 );
function ss_ext_fi_rankmath_social_img( $image ) {
    if ( is_singular() ) {
        $ext = ss_ext_fi_get_url( get_queried_object_id() );
        if ( $ext ) return $ext;
    }
    return $image;
}

// আপনার সমস্যার মূল সমাধান: Rank Math Schema injection
add_filter( 'rank_math/json_ld', function( $data, $jsonld ) {
    if ( ! is_singular() ) return $data;
    $post_id = get_queried_object_id();
    if ( ! ss_ext_fi_post_supported( $post_id ) ) return $data;
    $ext_url = ss_ext_fi_get_url( $post_id );
    if ( ! $ext_url ) return $data;

    if ( isset( $data['Article'] ) ) {
        $data['Article']['image'] = [
            '@type' => 'ImageObject',
            'url'   => $ext_url,
        ];
    }
    if ( isset( $data['WebPage'] ) ) {
        $data['WebPage']['primaryImageOfPage'] = [
            '@type' => 'ImageObject',
            'url'   => $ext_url,
        ];
    }
    return $data;
}, 30, 2 );
