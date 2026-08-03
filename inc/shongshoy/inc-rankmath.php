<?php
/**
 * Module: Rank Math & SEO Adjunct Tweaks — Production Ready
 * -----------------------------------------------------------------------------
 * - Correct HTML lang/dir attributes, Polylang-aware.
 * - Robots hardening for thin/non-content pages.
 * - Rank Math WebSite/SearchAction integrity without duplicate/conflicting schema.
 * - Safe fallbacks for title/description/schema graph fields.
 *
 * Place as: /inc/inc-rankmath.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'ss_seo_locale_to_html_lang' ) ) {
    /**
     * Convert WP locale format to valid-ish HTML lang format.
     * Example: bn_BD -> bn-BD, en_US -> en-US.
     */
    function ss_seo_locale_to_html_lang( $locale ) {
        $locale = is_string( $locale ) && '' !== trim( $locale ) ? trim( $locale ) : get_locale();
        return str_replace( '_', '-', $locale );
    }
}

if ( ! function_exists( 'ss_seo_current_locale' ) ) {
    /**
     * Get current locale with Polylang awareness.
     */
    function ss_seo_current_locale() {
        $locale = get_locale();

        if ( function_exists( 'pll_current_language' ) ) {
            $pll_locale = pll_current_language( 'locale' );
            if ( is_string( $pll_locale ) && '' !== trim( $pll_locale ) ) {
                $locale = $pll_locale;
            }
        }

        return apply_filters( 'ss_seo_current_locale', $locale );
    }
}

if ( ! function_exists( 'ss_seo_current_html_lang' ) ) {
    function ss_seo_current_html_lang() {
        return ss_seo_locale_to_html_lang( ss_seo_current_locale() );
    }
}

/**
 * HTML language attributes.
 *
 * WordPress normally prints language_attributes() itself, but some multilingual
 * setups can produce stale locale output. This keeps lang + dir explicit and clean.
 */
add_filter(
    'language_attributes',
    function( $output, $doctype = 'html' ) {
        $lang = ss_seo_current_html_lang();
        $dir  = is_rtl() ? 'rtl' : 'ltr';

        return sprintf( 'lang="%s" dir="%s"', esc_attr( $lang ), esc_attr( $dir ) );
    },
    50,
    2
);

/**
 * Robots meta hardening.
 *
 * Search pages, 404 pages, and attachment pages are thin/duplicate-prone.
 * noindex is enough here; nofollow is intentionally avoided so internal link
 * discovery is not weakened unnecessarily.
 */
add_filter(
    'wp_robots',
    function( $robots ) {
        if ( is_search() || is_404() || is_attachment() || ( function_exists( 'ss_is_hi_landing_request' ) && ss_is_hi_landing_request() ) ) {
            $robots['noindex'] = true;
        }

        return $robots;
    },
    20
);

/**
 * Central SearchAction target.
 *
 * Rank Math has its own SearchAction handling. This filter keeps the search URL
 * consistent without forcing a duplicate WebSite schema node.
 */
add_filter(
    'rank_math/json_ld/search_url',
    function( $url ) {
        return home_url( '/?s={search_term_string}' );
    }
);

if ( ! function_exists( 'ss_rankmath_schema_type_contains' ) ) {
    /**
     * Check if a schema piece has a given @type.
     */
    function ss_rankmath_schema_type_contains( $piece, $type ) {
        if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
            return false;
        }

        if ( is_string( $piece['@type'] ) ) {
            return $piece['@type'] === $type;
        }

        return is_array( $piece['@type'] ) && in_array( $type, $piece['@type'], true );
    }
}

if ( ! function_exists( 'ss_rankmath_search_action' ) ) {
    /**
     * Build WebSite SearchAction.
     */
    function ss_rankmath_search_action() {
        return array(
            '@type'       => 'SearchAction',
            'target'      => home_url( '/?s={search_term_string}' ),
            'query-input' => 'required name=search_term_string',
        );
    }
}

if ( ! function_exists( 'ss_rankmath_clean_schema_text' ) ) {
    function ss_rankmath_clean_schema_text( $value ) {
        $value = is_string( $value ) ? $value : '';
        $value = wp_strip_all_tags( strip_shortcodes( $value ) );
        $value = preg_replace( '/\s+/u', ' ', $value );
        return trim( $value );
    }
}

if ( ! function_exists( 'ss_rankmath_post_description_fallback' ) ) {
    /**
     * Build a safe description fallback for Rank Math output when missing.
     */
    function ss_rankmath_post_description_fallback( $post_id ) {
        $description = '';

        $rank_math_description = get_post_meta( $post_id, 'rank_math_description', true );
        if ( '' === $rank_math_description ) {
            $rank_math_description = get_post_meta( $post_id, '_rank_math_description', true );
        }

        if ( is_string( $rank_math_description ) && '' !== trim( $rank_math_description ) ) {
            $description = $rank_math_description;
        }

        if ( '' === trim( $description ) && has_excerpt( $post_id ) ) {
            $description = get_the_excerpt( $post_id );
        }

        if ( '' === trim( $description ) ) {
            $post = get_post( $post_id );
            if ( $post instanceof WP_Post ) {
                $description = wp_trim_words( ss_rankmath_clean_schema_text( $post->post_content ), 34, '' );
            }
        }

        return ss_rankmath_clean_schema_text( $description );
    }
}

/**
 * Keep Rank Math JSON-LD graph consistent.
 *
 * Fixes the common by-value foreach problem: when an existing WebSite node is
 * present but lacks potentialAction, the change must be written back to $data.
 */
add_filter(
    'rank_math/json_ld',
    function( $data, $jsonld ) {
        if ( ! is_array( $data ) ) {
            return $data;
        }

        $has_website = false;

        foreach ( $data as $key => $piece ) {
            if ( ! is_array( $piece ) ) {
                continue;
            }

            if ( ss_rankmath_schema_type_contains( $piece, 'WebSite' ) ) {
                $has_website = true;

                if ( empty( $data[ $key ]['potentialAction'] ) ) {
                    $data[ $key ]['potentialAction'] = ss_rankmath_search_action();
                }

                if ( empty( $data[ $key ]['url'] ) ) {
                    $data[ $key ]['url'] = home_url( '/' );
                }

                if ( empty( $data[ $key ]['name'] ) ) {
                    $data[ $key ]['name'] = get_bloginfo( 'name' );
                }
            }
        }

        if ( ! $has_website ) {
            $data['WebSite'] = array(
                '@type'           => 'WebSite',
                '@id'             => home_url( '/#website' ),
                'url'             => home_url( '/' ),
                'name'            => get_bloginfo( 'name' ),
                'inLanguage'      => ss_seo_current_html_lang(),
                'potentialAction' => ss_rankmath_search_action(),
            );
        }

        if ( is_singular( array( 'post', 'page', 'knowledgebase' ) ) ) {
            $post_id     = get_queried_object_id();
            $description = ss_rankmath_post_description_fallback( $post_id );
            $permalink   = get_permalink( $post_id );

            foreach ( $data as $key => $piece ) {
                if ( ! is_array( $piece ) ) {
                    continue;
                }

                if ( ss_rankmath_schema_type_contains( $piece, 'Article' ) || ss_rankmath_schema_type_contains( $piece, 'BlogPosting' ) ) {
                    if ( empty( $data[ $key ]['headline'] ) ) {
                        $data[ $key ]['headline'] = get_the_title( $post_id );
                    }

                    if ( $description && empty( $data[ $key ]['description'] ) ) {
                        $data[ $key ]['description'] = $description;
                    }

                    if ( empty( $data[ $key ]['mainEntityOfPage'] ) && $permalink ) {
                        $data[ $key ]['mainEntityOfPage'] = array(
                            '@type' => 'WebPage',
                            '@id'   => $permalink,
                        );
                    }
                }

                if ( ss_rankmath_schema_type_contains( $piece, 'WebPage' ) ) {
                    if ( $description && empty( $data[ $key ]['description'] ) ) {
                        $data[ $key ]['description'] = $description;
                    }

                    if ( empty( $data[ $key ]['inLanguage'] ) ) {
                        $data[ $key ]['inLanguage'] = ss_seo_current_html_lang();
                    }
                }
            }
        }

        return $data;
    },
    20,
    2
);
