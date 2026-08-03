<?php
/**
 * Module: Video SEO + Nastikya oEmbed Integration
 * -----------------------------------------------------------------------------
 * Responsibilities:
 * 1. Register Nastikya.com as a trusted custom oEmbed provider.
 * 2. Add optional custom SEO attributes to the core/video block.
 * 3. Load the optional block-editor UI for those attributes.
 * 4. Build conservative VideoObject JSON-LD with automatic fallbacks.
 * 5. Append valid, de-duplicated VideoObject schema after core/video blocks.
 *
 * Place as: /inc/inc-video-seo.php
 * Optional editor UI: /js/video-seo-block.js
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* --------------------------------------------------------------------------
 * 1. Nastikya.com oEmbed provider
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_register_nastikya_oembed_provider' ) ) {
    /**
     * Register Nastikya video URLs with the Nastikya oEmbed endpoint.
     */
    function ss_register_nastikya_oembed_provider() {
        $providers = array(
            array(
                'format'   => 'https://www.nastikya.com/videos/*',
                'endpoint' => 'https://www.nastikya.com/api/oembed',
            ),
            array(
                'format'   => 'https://nastikya.com/videos/*',
                'endpoint' => 'https://nastikya.com/api/oembed',
            ),
        );

        /**
         * Filter the Nastikya oEmbed provider definitions.
         *
         * @param array $providers Provider definitions.
         */
        $providers = apply_filters( 'ss_nastikya_oembed_providers', $providers );

        if ( empty( $providers ) || ! is_array( $providers ) ) {
            return;
        }

        foreach ( $providers as $provider ) {
            if ( ! is_array( $provider ) ) {
                continue;
            }

            $format   = isset( $provider['format'] ) ? trim( (string) $provider['format'] ) : '';
            $endpoint = isset( $provider['endpoint'] ) ? esc_url_raw( (string) $provider['endpoint'] ) : '';

            if ( '' === $format || '' === $endpoint ) {
                continue;
            }

            wp_oembed_add_provider( $format, $endpoint, false );
        }
    }
}
add_action( 'init', 'ss_register_nastikya_oembed_provider', 5 );

/* --------------------------------------------------------------------------
 * 2. Custom core/video block attributes
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_video_seo_attribute_schema' ) ) {
    /**
     * Custom attributes stored on core/video blocks.
     *
     * Keep these names in sync with /js/video-seo-block.js.
     *
     * @return array
     */
    function ss_video_seo_attribute_schema() {
        return array(
            'videoSEOTitle'      => array( 'type' => 'string', 'default' => '' ),
            'videoSEODesc'       => array( 'type' => 'string', 'default' => '' ),
            'videoSEOThumb'      => array( 'type' => 'string', 'default' => '' ),
            'videoSEODate'       => array( 'type' => 'string', 'default' => '' ),
            'videoSEOUrl'        => array( 'type' => 'string', 'default' => '' ),
            'videoSEOEmbedUrl'   => array( 'type' => 'string', 'default' => '' ),
            'videoSEODuration'   => array( 'type' => 'string', 'default' => '' ),
            'videoSEOExpires'    => array( 'type' => 'string', 'default' => '' ),
            'videoSEOTranscript' => array( 'type' => 'string', 'default' => '' ),
        );
    }
}

if ( ! function_exists( 'ss_video_seo_register_block_attributes' ) ) {
    /**
     * Register the custom attributes server-side for core/video.
     *
     * @param array  $args       Block type arguments.
     * @param string $block_type Block type name.
     * @return array
     */
    function ss_video_seo_register_block_attributes( $args, $block_type ) {
        if ( 'core/video' !== $block_type ) {
            return $args;
        }

        if ( empty( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
            $args['attributes'] = array();
        }

        foreach ( ss_video_seo_attribute_schema() as $name => $schema ) {
            if ( ! isset( $args['attributes'][ $name ] ) ) {
                $args['attributes'][ $name ] = $schema;
            }
        }

        return $args;
    }
}
add_filter( 'register_block_type_args', 'ss_video_seo_register_block_attributes', 10, 2 );

/* --------------------------------------------------------------------------
 * 3. Optional editor UI
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_video_seo_enqueue_editor_assets' ) ) {
    /**
     * Load the optional block editor controls for the custom video SEO fields.
     */
    function ss_video_seo_enqueue_editor_assets() {
        if ( ! defined( 'SS_CHILD_DIR' ) || ! defined( 'SS_CHILD_URI' ) ) {
            return;
        }

        $js_path = trailingslashit( SS_CHILD_DIR ) . 'js/video-seo-block.js';
        $js_uri  = trailingslashit( SS_CHILD_URI ) . 'js/video-seo-block.js';

        if ( ! is_readable( $js_path ) ) {
            return;
        }

        wp_enqueue_script(
            'ss-video-block-seo',
            $js_uri,
            array(
                'wp-blocks',
                'wp-element',
                'wp-components',
                'wp-compose',
                'wp-hooks',
                'wp-i18n',
                'wp-block-editor',
            ),
            (string) filemtime( $js_path ),
            true
        );
    }
}
add_action( 'enqueue_block_editor_assets', 'ss_video_seo_enqueue_editor_assets' );

/* --------------------------------------------------------------------------
 * 4. Helpers
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_video_seo_clean_text' ) ) {
    /**
     * Convert arbitrary text-like input into compact plain text.
     *
     * @param mixed $value Input value.
     * @return string
     */
    function ss_video_seo_clean_text( $value ) {
        if ( ! is_scalar( $value ) ) {
            return '';
        }

        $value = (string) $value;
        $value = strip_shortcodes( $value );
        $value = wp_strip_all_tags( $value, true );

        $charset = get_bloginfo( 'charset' );
        $charset = $charset ? $charset : 'UTF-8';

        $value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, $charset );
        $value = preg_replace( '/\s+/u', ' ', $value );

        return trim( (string) $value );
    }
}

if ( ! function_exists( 'ss_video_seo_first_non_empty' ) ) {
    /**
     * Return the first non-empty scalar value as a trimmed string.
     *
     * @param mixed ...$values Candidate values.
     * @return string
     */
    function ss_video_seo_first_non_empty( ...$values ) {
        foreach ( $values as $value ) {
            if ( ! is_scalar( $value ) ) {
                continue;
            }

            $value = trim( (string) $value );

            if ( '' !== $value ) {
                return $value;
            }
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_sanitize_http_url' ) ) {
    /**
     * Sanitize a URL and allow only HTTP(S).
     *
     * @param mixed $url URL candidate.
     * @return string
     */
    function ss_video_seo_sanitize_http_url( $url ) {
        if ( ! is_scalar( $url ) ) {
            return '';
        }

        $url = trim( (string) $url );

        if ( '' === $url ) {
            return '';
        }

        $url = esc_url_raw( $url, array( 'http', 'https' ) );

        if ( ! $url ) {
            return '';
        }

        $scheme = wp_parse_url( $url, PHP_URL_SCHEME );
        $host   = wp_parse_url( $url, PHP_URL_HOST );

        if ( ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) || empty( $host ) ) {
            return '';
        }

        return $url;
    }
}

if ( ! function_exists( 'ss_video_seo_extract_attr_from_html' ) ) {
    /**
     * Extract and sanitize a URL-valued HTML attribute.
     *
     * @param string $html      HTML fragment.
     * @param string $attribute Attribute name.
     * @return string
     */
    function ss_video_seo_extract_attr_from_html( $html, $attribute ) {
        if ( ! is_string( $html ) || '' === $html || ! is_string( $attribute ) || '' === $attribute ) {
            return '';
        }

        $attribute = preg_quote( $attribute, '/' );

        if ( preg_match( '/\s' . $attribute . '\s*=\s*(["\'])(.*?)\1/isu', $html, $matches ) ) {
            $charset = get_bloginfo( 'charset' );
            $charset = $charset ? $charset : 'UTF-8';

            return ss_video_seo_sanitize_http_url(
                html_entity_decode( $matches[2], ENT_QUOTES | ENT_HTML5, $charset )
            );
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_extract_source_from_html' ) ) {
    /**
     * Extract the first usable video/source URL from rendered video HTML.
     *
     * @param string $html HTML fragment.
     * @return string
     */
    function ss_video_seo_extract_source_from_html( $html ) {
        if ( ! is_string( $html ) || '' === $html ) {
            return '';
        }

        $patterns = array(
            '/<video\b[^>]*\ssrc\s*=\s*(["\'])(.*?)\1/isu',
            '/<source\b[^>]*\ssrc\s*=\s*(["\'])(.*?)\1/isu',
        );

        $charset = get_bloginfo( 'charset' );
        $charset = $charset ? $charset : 'UTF-8';

        foreach ( $patterns as $pattern ) {
            if ( preg_match( $pattern, $html, $matches ) ) {
                $url = html_entity_decode( $matches[2], ENT_QUOTES | ENT_HTML5, $charset );
                $url = ss_video_seo_sanitize_http_url( $url );

                if ( $url ) {
                    return $url;
                }
            }
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_normalize_date' ) ) {
    /**
     * Normalize a date into ISO 8601 / DATE_ATOM.
     *
     * @param mixed    $date               Date string or timestamp-like value.
     * @param int|null $fallback_timestamp Optional fallback Unix timestamp.
     * @return string
     */
    function ss_video_seo_normalize_date( $date, $fallback_timestamp = null ) {
        $timestamp = 0;

        if ( is_numeric( $date ) && (int) $date > 0 ) {
            $timestamp = (int) $date;
        } elseif ( is_string( $date ) && '' !== trim( $date ) ) {
            $parsed = strtotime( trim( $date ) );

            if ( false !== $parsed ) {
                $timestamp = (int) $parsed;
            }
        }

        if ( ! $timestamp && is_numeric( $fallback_timestamp ) && (int) $fallback_timestamp > 0 ) {
            $timestamp = (int) $fallback_timestamp;
        }

        return $timestamp ? wp_date( DATE_ATOM, $timestamp ) : '';
    }
}

if ( ! function_exists( 'ss_video_seo_duration_to_iso8601' ) ) {
    /**
     * Convert seconds, MM:SS, HH:MM:SS, or an existing ISO-8601 duration.
     *
     * @param mixed $duration Duration value.
     * @return string
     */
    function ss_video_seo_duration_to_iso8601( $duration ) {
        if ( is_string( $duration ) ) {
            $duration = trim( $duration );

            if ( '' === $duration ) {
                return '';
            }

            // Accept common ISO-8601 video durations such as PT2M15S or PT1H3M.
            if ( preg_match( '/^PT(?=\d)(?:\d+H)?(?:\d+M)?(?:\d+(?:\.\d+)?S)?$/i', $duration ) ) {
                return strtoupper( $duration );
            }

            // HH:MM:SS or MM:SS.
            if ( preg_match( '/^\d{1,3}:\d{2}(?::\d{2})?$/', $duration ) ) {
                $parts = array_map( 'intval', explode( ':', $duration ) );

                if ( 2 === count( $parts ) ) {
                    $duration = ( $parts[0] * MINUTE_IN_SECONDS ) + $parts[1];
                } else {
                    $duration = ( $parts[0] * HOUR_IN_SECONDS ) + ( $parts[1] * MINUTE_IN_SECONDS ) + $parts[2];
                }
            }
        }

        if ( ! is_numeric( $duration ) ) {
            return '';
        }

        $total_seconds = (int) round( (float) $duration );

        if ( $total_seconds <= 0 ) {
            return '';
        }

        $hours   = (int) floor( $total_seconds / HOUR_IN_SECONDS );
        $remain  = $total_seconds % HOUR_IN_SECONDS;
        $minutes = (int) floor( $remain / MINUTE_IN_SECONDS );
        $seconds = $remain % MINUTE_IN_SECONDS;

        $iso = 'PT';

        if ( $hours > 0 ) {
            $iso .= $hours . 'H';
        }

        if ( $minutes > 0 ) {
            $iso .= $minutes . 'M';
        }

        if ( $seconds > 0 || 'PT' === $iso ) {
            $iso .= $seconds . 'S';
        }

        return $iso;
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_metadata' ) ) {
    /**
     * Safely return attachment metadata.
     *
     * @param int $attachment_id Attachment ID.
     * @return array
     */
    function ss_video_seo_attachment_metadata( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        if ( ! $attachment_id ) {
            return array();
        }

        $metadata = wp_get_attachment_metadata( $attachment_id );

        return is_array( $metadata ) ? $metadata : array();
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_duration' ) ) {
    /**
     * Read video duration from WordPress attachment metadata.
     *
     * @param int $attachment_id Attachment ID.
     * @return string
     */
    function ss_video_seo_attachment_duration( $attachment_id ) {
        $metadata = ss_video_seo_attachment_metadata( $attachment_id );

        if ( empty( $metadata ) ) {
            return '';
        }

        if ( ! empty( $metadata['length'] ) ) {
            return ss_video_seo_duration_to_iso8601( $metadata['length'] );
        }

        if ( ! empty( $metadata['length_formatted'] ) ) {
            return ss_video_seo_duration_to_iso8601( $metadata['length_formatted'] );
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_dimensions' ) ) {
    /**
     * Read video dimensions from attachment metadata.
     *
     * @param int $attachment_id Attachment ID.
     * @return array
     */
    function ss_video_seo_attachment_dimensions( $attachment_id ) {
        $metadata = ss_video_seo_attachment_metadata( $attachment_id );
        $result   = array();

        if ( ! empty( $metadata['width'] ) && is_numeric( $metadata['width'] ) ) {
            $result['width'] = absint( $metadata['width'] );
        }

        if ( ! empty( $metadata['height'] ) && is_numeric( $metadata['height'] ) ) {
            $result['height'] = absint( $metadata['height'] );
        }

        return $result;
    }
}

if ( ! function_exists( 'ss_video_seo_post_thumbnail_url' ) ) {
    /**
     * Resolve the best available thumbnail for the containing post.
     *
     * @param int $post_id Post ID.
     * @return string
     */
    function ss_video_seo_post_thumbnail_url( $post_id ) {
        $post_id = absint( $post_id );

        if ( ! $post_id ) {
            return '';
        }

        $thumbnail = get_the_post_thumbnail_url( $post_id, 'full' );
        $thumbnail = ss_video_seo_sanitize_http_url( $thumbnail );

        if ( $thumbnail ) {
            return $thumbnail;
        }

        // Compatibility with the existing external featured image module.
        if ( function_exists( 'ss_ext_fi_get_url' ) ) {
            $external = ss_video_seo_sanitize_http_url( ss_ext_fi_get_url( $post_id ) );

            if ( $external ) {
                return $external;
            }
        }

        return ss_video_seo_sanitize_http_url(
            apply_filters( 'ss_video_seo_default_thumbnail_url', '', $post_id )
        );
    }
}

if ( ! function_exists( 'ss_video_seo_description_fallback' ) ) {
    /**
     * Build a sensible description without emitting unresolved SEO variables.
     *
     * @param int    $post_id Post ID.
     * @param string $caption Optional video caption.
     * @return string
     */
    function ss_video_seo_description_fallback( $post_id, $caption = '' ) {
        $post_id     = absint( $post_id );
        $description = ss_video_seo_clean_text( $caption );

        if ( $description ) {
            return $description;
        }

        // Rank Math compatibility. Skip templates containing unresolved %variables%.
        $rank_math_description = get_post_meta( $post_id, 'rank_math_description', true );

        if ( '' === $rank_math_description ) {
            $rank_math_description = get_post_meta( $post_id, '_rank_math_description', true );
        }

        $rank_math_description = ss_video_seo_clean_text( $rank_math_description );

        if ( $rank_math_description && false === strpos( $rank_math_description, '%' ) ) {
            return $rank_math_description;
        }

        if ( has_excerpt( $post_id ) ) {
            $description = ss_video_seo_clean_text( get_the_excerpt( $post_id ) );

            if ( $description ) {
                return $description;
            }
        }

        $post = get_post( $post_id );

        if ( $post instanceof WP_Post ) {
            $description = ss_video_seo_clean_text( $post->post_content );

            if ( $description ) {
                return wp_trim_words( $description, 38, '' );
            }
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_title' ) ) {
    /**
     * Get a clean attachment title.
     *
     * @param int $attachment_id Attachment ID.
     * @return string
     */
    function ss_video_seo_attachment_title( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        return $attachment_id ? ss_video_seo_clean_text( get_the_title( $attachment_id ) ) : '';
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_date' ) ) {
    /**
     * Get the attachment publication time as DATE_ATOM.
     *
     * @param int $attachment_id Attachment ID.
     * @return string
     */
    function ss_video_seo_attachment_date( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        if ( ! $attachment_id ) {
            return '';
        }

        $timestamp = get_post_time( 'U', true, $attachment_id );

        return $timestamp ? wp_date( DATE_ATOM, (int) $timestamp ) : '';
    }
}

if ( ! function_exists( 'ss_video_seo_attachment_thumbnail' ) ) {
    /**
     * Resolve a thumbnail associated with a video attachment, if available.
     *
     * @param int $attachment_id Attachment ID.
     * @return string
     */
    function ss_video_seo_attachment_thumbnail( $attachment_id ) {
        $attachment_id = absint( $attachment_id );

        if ( ! $attachment_id ) {
            return '';
        }

        // Some video attachments may have a poster/featured image assigned.
        $thumbnail_id = get_post_thumbnail_id( $attachment_id );

        if ( $thumbnail_id ) {
            $url = wp_get_attachment_image_url( $thumbnail_id, 'full' );
            $url = ss_video_seo_sanitize_http_url( $url );

            if ( $url ) {
                return $url;
            }
        }

        $image = wp_get_attachment_image_src( $attachment_id, 'full' );

        if ( is_array( $image ) && ! empty( $image[0] ) ) {
            return ss_video_seo_sanitize_http_url( $image[0] );
        }

        return '';
    }
}

if ( ! function_exists( 'ss_video_seo_post_upload_date' ) ) {
    /**
     * Use the containing post's publication date as the final date fallback.
     *
     * @param int $post_id Post ID.
     * @return string
     */
    function ss_video_seo_post_upload_date( $post_id ) {
        $post_id = absint( $post_id );

        if ( ! $post_id ) {
            return '';
        }

        $timestamp = get_post_time( 'U', true, $post_id );

        return $timestamp ? wp_date( DATE_ATOM, (int) $timestamp ) : '';
    }
}

if ( ! function_exists( 'ss_video_seo_current_language' ) ) {
    /**
     * Resolve the current page language.
     *
     * @return string
     */
    function ss_video_seo_current_language() {
        if ( function_exists( 'ss_seo_current_html_lang' ) ) {
            $language = ss_video_seo_clean_text( ss_seo_current_html_lang() );

            if ( $language ) {
                return $language;
            }
        }

        return str_replace( '_', '-', get_locale() );
    }
}

/* --------------------------------------------------------------------------
 * 5. VideoObject schema builder
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_video_seo_build_schema' ) ) {
    /**
     * Build conservative VideoObject schema for a core/video block.
     *
     * @param string $block_content Rendered block HTML.
     * @param array  $block         Parsed block data.
     * @param int    $post_id       Containing post ID.
     * @return array
     */
    function ss_video_seo_build_schema( $block_content, $block, $post_id ) {
        $post_id = absint( $post_id );

        if ( ! $post_id || ! is_array( $block ) ) {
            return array();
        }

        $attrs         = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
        $attachment_id = ! empty( $attrs['id'] ) ? absint( $attrs['id'] ) : 0;
        $caption       = isset( $attrs['caption'] ) ? ss_video_seo_clean_text( $attrs['caption'] ) : '';

        $content_url = ss_video_seo_first_non_empty(
            isset( $attrs['videoSEOUrl'] ) ? $attrs['videoSEOUrl'] : '',
            isset( $attrs['src'] ) ? $attrs['src'] : '',
            $attachment_id ? wp_get_attachment_url( $attachment_id ) : '',
            ss_video_seo_extract_source_from_html( $block_content )
        );
        $content_url = ss_video_seo_sanitize_http_url( $content_url );

        $embed_url = ss_video_seo_sanitize_http_url(
            isset( $attrs['videoSEOEmbedUrl'] ) ? $attrs['videoSEOEmbedUrl'] : ''
        );

        $thumbnail = ss_video_seo_first_non_empty(
            isset( $attrs['videoSEOThumb'] ) ? $attrs['videoSEOThumb'] : '',
            isset( $attrs['poster'] ) ? $attrs['poster'] : '',
            ss_video_seo_extract_attr_from_html( $block_content, 'poster' ),
            ss_video_seo_attachment_thumbnail( $attachment_id ),
            ss_video_seo_post_thumbnail_url( $post_id )
        );
        $thumbnail = ss_video_seo_sanitize_http_url( $thumbnail );

        $title = ss_video_seo_first_non_empty(
            ss_video_seo_clean_text( isset( $attrs['videoSEOTitle'] ) ? $attrs['videoSEOTitle'] : '' ),
            $caption,
            ss_video_seo_attachment_title( $attachment_id ),
            ss_video_seo_clean_text( get_the_title( $post_id ) )
        );
        $title = ss_video_seo_clean_text( $title );

        $description = ss_video_seo_first_non_empty(
            ss_video_seo_clean_text( isset( $attrs['videoSEODesc'] ) ? $attrs['videoSEODesc'] : '' ),
            ss_video_seo_description_fallback( $post_id, $caption )
        );
        $description = ss_video_seo_clean_text( $description );

        $upload_date = ss_video_seo_first_non_empty(
            ss_video_seo_normalize_date( isset( $attrs['videoSEODate'] ) ? $attrs['videoSEODate'] : '' ),
            ss_video_seo_attachment_date( $attachment_id ),
            ss_video_seo_post_upload_date( $post_id )
        );

        $duration = ss_video_seo_first_non_empty(
            ss_video_seo_duration_to_iso8601( isset( $attrs['videoSEODuration'] ) ? $attrs['videoSEODuration'] : '' ),
            ss_video_seo_attachment_duration( $attachment_id )
        );

        $expires = ss_video_seo_normalize_date(
            isset( $attrs['videoSEOExpires'] ) ? $attrs['videoSEOExpires'] : ''
        );

        // Avoid outputting incomplete/weak VideoObject markup.
        if ( '' === $title || '' === $thumbnail || '' === $upload_date || ( '' === $content_url && '' === $embed_url ) ) {
            return array();
        }

        $permalink = get_permalink( $post_id );
        $permalink = ss_video_seo_sanitize_http_url( $permalink );

        if ( ! $permalink ) {
            return array();
        }

        $identity_source = $content_url ? $content_url : $embed_url;
        $schema_id       = trailingslashit( $permalink ) . '#video-' . md5( $identity_source . '|' . $title );

        $schema = array(
            '@context'         => 'https://schema.org',
            '@type'            => 'VideoObject',
            '@id'              => $schema_id,
            'name'             => $title,
            'description'      => $description ? $description : $title,
            'thumbnailUrl'     => $thumbnail,
            'uploadDate'       => $upload_date,
            'url'              => $permalink,
            'mainEntityOfPage' => $permalink,
            'inLanguage'       => ss_video_seo_current_language(),
        );

        if ( $content_url ) {
            $schema['contentUrl'] = $content_url;
        }

        if ( $embed_url ) {
            $schema['embedUrl'] = $embed_url;
        }

        if ( $duration ) {
            $schema['duration'] = $duration;
        }

        if ( $expires ) {
            $schema['expires'] = $expires;
        }

        $transcript = ss_video_seo_clean_text(
            isset( $attrs['videoSEOTranscript'] ) ? $attrs['videoSEOTranscript'] : ''
        );

        if ( $transcript ) {
            $schema['transcript'] = $transcript;
        }

        $dimensions = ss_video_seo_attachment_dimensions( $attachment_id );

        if ( ! empty( $dimensions['width'] ) ) {
            $schema['width'] = $dimensions['width'];
        }

        if ( ! empty( $dimensions['height'] ) ) {
            $schema['height'] = $dimensions['height'];
        }

        $publisher_logo = ss_video_seo_sanitize_http_url( get_site_icon_url( 512 ) );

        if ( $publisher_logo ) {
            $schema['publisher'] = array(
                '@type' => 'Organization',
                'name'  => ss_video_seo_clean_text( get_bloginfo( 'name' ) ),
                'logo'  => array(
                    '@type' => 'ImageObject',
                    'url'   => $publisher_logo,
                ),
            );
        }

        /**
         * Filter the final VideoObject schema.
         *
         * Return an empty array to suppress schema for the current block.
         *
         * @param array $schema  VideoObject schema.
         * @param array $block   Parsed block.
         * @param int   $post_id Post ID.
         */
        $schema = apply_filters( 'ss_video_seo_schema', $schema, $block, $post_id );

        return is_array( $schema ) ? $schema : array();
    }
}

/* --------------------------------------------------------------------------
 * 6. Frontend schema output
 * -------------------------------------------------------------------------- */

if ( ! function_exists( 'ss_video_seo_render_schema' ) ) {
    /**
     * Append VideoObject JSON-LD after each valid core/video block.
     *
     * @param string        $block_content Rendered block HTML.
     * @param array         $block         Parsed block data.
     * @param WP_Block|null $instance      Block instance.
     * @return string
     */
    function ss_video_seo_render_schema( $block_content, $block, $instance = null ) {
        unset( $instance );

        if ( is_admin() || is_feed() || ! is_singular() ) {
            return $block_content;
        }

        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return $block_content;
        }

        $post_id = get_the_ID();

        if ( ! $post_id ) {
            global $post;
            $post_id = ( $post instanceof WP_Post ) ? $post->ID : 0;
        }

        $post_id = absint( $post_id );

        if ( ! $post_id ) {
            return $block_content;
        }

        /**
         * Filter whether VideoObject schema is enabled for this block.
         *
         * @param bool  $enabled Whether schema is enabled.
         * @param array $block   Parsed block.
         * @param int   $post_id Post ID.
         */
        if ( ! apply_filters( 'ss_video_seo_enable_schema', true, $block, $post_id ) ) {
            return $block_content;
        }

        $schema = ss_video_seo_build_schema( $block_content, $block, $post_id );

        if ( empty( $schema ) || empty( $schema['@id'] ) ) {
            return $block_content;
        }

        // Prevent duplicate JSON-LD when the same block is rendered more than once
        // during a single request (for example by theme/plugin secondary rendering).
        static $rendered_schema_ids = array();

        $schema_id = (string) $schema['@id'];

        if ( isset( $rendered_schema_ids[ $schema_id ] ) ) {
            return $block_content;
        }

        $json = wp_json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );

        if ( ! $json ) {
            return $block_content;
        }

        $rendered_schema_ids[ $schema_id ] = true;

        return $block_content
            . "\n"
            . '<script type="application/ld+json" class="ss-video-seo-schema">'
            . $json
            . '</script>'
            . "\n";
    }
}
add_filter( 'render_block_core/video', 'ss_video_seo_render_schema', 10, 3 );