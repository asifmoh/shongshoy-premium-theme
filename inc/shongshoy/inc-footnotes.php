<?php
/**
 * Module: Footnotes (( ... )) → endnotes with duplicate handling
 * --------------------------------------
 * Prefix: ss_fn_ (Child Theme Custom Functionality)
 */
if ( ! defined('ABSPATH') ) { exit; }

/**
 * একই টেক্সট একাধিকবার থাকলে একটি নোট তৈরি করবে এবং একাধিক ব্যাকলিঙ্ক দিবে।
 */
function ss_fn_convert_double_parentheses_footnotes( $content ) {
    // শুধুমাত্র সিঙ্গেল পোস্ট/পেজে কাজ করবে এবং যদি (( থাকে
    if ( is_singular() && strpos( $content, '((' ) !== false ) {
        $pattern = '/\(\((.+?)\)\)/u';
        $notes = array(); 
        $seen_notes = array(); 
        $occurrence_count = 0; 

        $content = preg_replace_callback( $pattern, function( $m ) use ( &$notes, &$seen_notes, &$occurrence_count ) {
            $occurrence_count++;
            $note_content = trim( $m[1] );
            $note_hash = md5( $note_content ); 
            
            // আইডিগুলোতে ss-fn প্রিফিক্স ব্যবহার
            $ref_id = 'ss-fn-ref-' . $occurrence_count; 

            if ( isset( $seen_notes[$note_hash] ) ) {
                // ডুপ্লিকেট কন্টেন্ট পাওয়া গেলে
                $index = $seen_notes[$note_hash];
                $notes[$index]['refs'][] = $ref_id;
            } else {
                // নতুন ইউনিক ফুটনোটের ক্ষেত্রে
                $index = count( $notes ) + 1;
                $seen_notes[$note_hash] = $index;
                $notes[$index] = array(
                    'id'    => 'ss-fn-note-' . $index,
                    'refs'  => array( $ref_id ),
                    'html'  => wp_kses_post( $note_content ),
                    'text'  => wp_strip_all_tags( $note_content )
                );
            }

            // মূল কন্টেন্টের ভেতরে ফুটনোট মার্কআপ
            $sup = '<sup class="ss-fn-footnote-sup">';
            $sup .= '<a id="' . esc_attr( $ref_id ) . '" href="#' . esc_attr( $notes[$index]['id'] ) . '" aria-describedby="ss-fn-footnote-label" title="' . esc_attr( $notes[$index]['text'] ) . '">';
            $sup .= '[' . intval( $index ) . ']';
            $sup .= '</a></sup>';
            
            return $sup;
        }, $content );

        if ( ! empty( $notes ) ) {
            $locale = get_locale();
            $heading_text = ( strpos( $locale, 'bn_' ) === 0 ) ? 'তথ্যসূত্রঃ' : ( ( strpos( $locale, 'hi_' ) === 0 ) ? 'संदर्भ:' : 'References' );

            $footnotes  = '<hr class="ss-fn-footnote-sep">';
            $footnotes .= '<section class="ss-fn-footnotes-area" aria-labelledby="ss-fn-footnote-label">';
            $footnotes .= '<h5 id="ss-fn-footnote-label">' . esc_html( $heading_text ) . '</h5>';
            $footnotes .= '<ol class="ss-fn-footnote-list">';
            
            foreach ( $notes as $index => $n ) {
                $footnotes .= '<li id="' . esc_attr( $n['id'] ) . '" class="ss-fn-footnote-item">';
                $footnotes .= $n['html'] . ' ';
                
                // একাধিকবার ব্যবহৃত হলে আলাদা আলাদা ব্যাকলিঙ্ক (১ ২ ৩...) তৈরি
                if ( count( $n['refs'] ) > 1 ) {
                    $footnotes .= '<span class="ss-fn-backrefs">';
                    foreach ( $n['refs'] as $k => $ref ) {
                        $label = ($k + 1);
                        $footnotes .= ' <a class="ss-fn-footnote-backref" href="#' . esc_attr( $ref ) . '" aria-label="Back to content ' . $label . '"><sup>' . $label . '</sup></a>';
                    }
                    $footnotes .= '</span>';
                } else {
                    // একবার ব্যবহৃত হলে সরাসরি ব্যাক-অ্যারো
                    $footnotes .= '<a class="ss-fn-footnote-backref" href="#' . esc_attr( $n['refs'][0] ) . '" aria-label="Back to content">↩︎</a>';
                }
                
                $footnotes .= '</li>';
            }
            
            $footnotes .= '</ol>';
            $footnotes .= '</section>';

            $content .= $footnotes;
        }
    }
    return $content;
}
add_filter( 'the_content', 'ss_fn_convert_double_parentheses_footnotes', 12 );