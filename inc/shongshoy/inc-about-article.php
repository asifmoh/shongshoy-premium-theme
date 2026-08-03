<?php
/**
 * Shongshoy — About This Article Section
 * --------------------------------------
 * Default section + per-post override for post and BasePress knowledgebase items.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Default About This Article content.
 */
function ss_get_default_about_article_section() {
    return '
    <section class="shongshoy-about-article" style="margin-top: 30px;">
        <h2>About This Article</h2>
        <p><strong>Genre:</strong> Semi-Academic Skeptical Analysis</p>
        <p><strong>Epistemic Position:</strong> Scientific Skepticism and Secular Humanist Ethics</p>
        <p>This article belongs to the skeptical-rationalist analytical tradition of Shongshoy.com.</p>
        <p>Its purpose is not theological neutrality or artificial both-sides balance, but evidence-based critical examination of religious, philosophical, moral, and historical claims.</p>
        <p>Neutrality here means methodological fairness: accurate use of sources, logical rigor, evidentiary discipline, and factual consistency. It does not mean moral indifference or equal treatment between harmful doctrines and their criticism.</p>
        <p>Strong criticism should not be mistaken for bias if it is supported by evidence and sound reasoning.</p>
        <p>This article should be evaluated through source quality, evidentiary strength, logical rigor, factual consistency, and fairness in representing opposing claims—not through theological sensitivity, apologetic expectations, or demand for rhetorical softness.</p>
    </section>';
}

/**
 * Add editor meta box.
 */
add_action( 'add_meta_boxes', function() {
    add_meta_box(
        'ss_about_article_meta_box',
        'About This Article Settings',
        'ss_render_about_article_meta_box',
        array( 'post', 'knowledgebase' ),
        'normal',
        'default'
    );
});

/**
 * Render editor meta box fields.
 */
function ss_render_about_article_meta_box( $post ) {
    wp_nonce_field( 'ss_save_about_article_meta', 'ss_about_article_nonce' );

    $mode   = get_post_meta( $post->ID, '_ss_about_article_mode', true );
    $custom = get_post_meta( $post->ID, '_ss_about_article_custom', true );

    if ( empty( $mode ) ) {
        $mode = 'default';
    }
    ?>

    <p>
        <label for="ss_about_article_mode"><strong>Display Mode</strong></label><br>
        <select name="ss_about_article_mode" id="ss_about_article_mode" style="width: 100%; max-width: 400px;">
            <option value="default" <?php selected( $mode, 'default' ); ?>>Use Default About Section</option>
            <option value="custom" <?php selected( $mode, 'custom' ); ?>>Use Custom About Section</option>
            <option value="hide" <?php selected( $mode, 'hide' ); ?>>Hide About Section</option>
        </select>
    </p>

    <p>
        <label for="ss_about_article_custom"><strong>Custom About Section HTML</strong></label><br>
        <textarea
            name="ss_about_article_custom"
            id="ss_about_article_custom"
            rows="10"
            style="width: 100%; font-family: monospace;"
            placeholder="Write custom About This Article section here. You may use basic HTML such as <section>, <h2>, <p>, <strong>."
        ><?php echo esc_textarea( $custom ); ?></textarea>
    </p>

    <p style="color:#666;">
        ডিফল্ট রাখতে চাইলে <strong>Use Default</strong> রাখুন। নির্দিষ্ট পোস্টে বদলাতে চাইলে <strong>Use Custom</strong> নির্বাচন করে নিচে HTML লিখুন। কোনো পোস্টে এই অংশ না দেখাতে চাইলে <strong>Hide</strong> নির্বাচন করুন।
    </p>

    <?php
}

/**
 * Save editor meta box fields.
 */
add_action( 'save_post', function( $post_id ) {
    if ( ! isset( $_POST['ss_about_article_nonce'] ) ) {
        return;
    }

    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ss_about_article_nonce'] ) ), 'ss_save_about_article_meta' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $allowed_modes = array( 'default', 'custom', 'hide' );

    $mode = isset( $_POST['ss_about_article_mode'] )
        ? sanitize_text_field( wp_unslash( $_POST['ss_about_article_mode'] ) )
        : 'default';

    if ( ! in_array( $mode, $allowed_modes, true ) ) {
        $mode = 'default';
    }

    update_post_meta( $post_id, '_ss_about_article_mode', $mode );

    if ( isset( $_POST['ss_about_article_custom'] ) ) {
        update_post_meta(
            $post_id,
            '_ss_about_article_custom',
            wp_kses_post( wp_unslash( $_POST['ss_about_article_custom'] ) )
        );
    }
});

/**
 * Append About This Article section to single post/knowledgebase content.
 */
function shongshoy_add_about_section_to_content( $content ) {
    if ( is_singular( array( 'post', 'knowledgebase' ) ) && in_the_loop() && is_main_query() ) {
        $post_id = get_the_ID();

        $mode   = get_post_meta( $post_id, '_ss_about_article_mode', true );
        $custom = get_post_meta( $post_id, '_ss_about_article_custom', true );

        if ( empty( $mode ) ) {
            $mode = 'default';
        }

        if ( 'hide' === $mode ) {
            return $content;
        }

        if ( 'custom' === $mode && '' !== trim( (string) $custom ) ) {
            $content .= wp_kses_post( $custom );
            return $content;
        }

        $content .= ss_get_default_about_article_section();
    }

    return $content;
}
add_filter( 'the_content', 'shongshoy_add_about_section_to_content' );
