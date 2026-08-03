<?php
if ( ! defined('ABSPATH') ) exit;

/* -----------------------------
 * kb_serial: Metabox + Save
 * ---------------------------*/
add_action('add_meta_boxes', function(){
    add_meta_box(
        'kb_serial_box',
        __('Serial (kb_serial)', 'colormag-child'),
        function($post){
            $v = get_post_meta($post->ID, 'kb_serial', true);
            echo '<label for="kb_serial_field">'.esc_html__('Order:', 'colormag-child').'</label> ';
            echo '<input type="number" id="kb_serial_field" name="kb_serial" value="' . esc_attr($v) . '" style="width:120px;" min="0" step="1" />';
            wp_nonce_field('kb_serial_save', 'kb_serial_nonce');
        },
        'knowledgebase',
        'side',
        'high'
    );
});

// Save logic (Works for both Standard Edit & Quick Edit)
add_action('save_post_knowledgebase', function($post_id){
    // Check nonce (Quick edit sometimes uses different nonces, but we will inject ours)
    if (!isset($_POST['kb_serial_nonce']) || !wp_verify_nonce($_POST['kb_serial_nonce'], 'kb_serial_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['kb_serial']) && $_POST['kb_serial'] !== '') {
        update_post_meta($post_id, 'kb_serial', intval($_POST['kb_serial']));
    } else {
        delete_post_meta($post_id, 'kb_serial');
    }
});

/* ---------------------------------------
 * Admin: column + sortable + QUICK EDIT Support
 * -------------------------------------*/
add_filter('manage_knowledgebase_posts_columns', function($cols){
    $new = [];
    foreach ($cols as $k=>$v){
        $new[$k] = $v;
        if ($k === 'title') $new['kb_serial'] = __('Serial', 'colormag-child');
    }
    if (!isset($new['kb_serial'])) $new['kb_serial'] = __('Serial', 'colormag-child');
    return $new;
});

// Column Content & Hidden Data for JS
add_action('manage_knowledgebase_posts_custom_column', function($col, $post_id){
    if ($col === 'kb_serial') {
        $val = get_post_meta($post_id, 'kb_serial', true);
        echo esc_html($val);
        // Hidden span to pass value to Quick Edit JavaScript
        echo '<span class="hidden kb_serial_val_hidden" style="display:none;">'.esc_attr($val).'</span>';
    }
}, 10, 2);

add_filter('manage_edit-knowledgebase_sortable_columns', function($cols){
    $cols['kb_serial'] = 'kb_serial';
    return $cols;
});

add_action('pre_get_posts', function($q){
    if ( is_admin() && $q->is_main_query() && $q->get('post_type') === 'knowledgebase' && $q->get('orderby') === 'kb_serial' ) {
        $q->set('meta_key', 'kb_serial');
        $q->set('orderby', 'meta_value_num');
    }
});

/* -----------------------------------------------------------
 * Quick Edit Interface & Script
 * -----------------------------------------------------------*/
// 1. Add Field to Quick Edit Box
add_action('quick_edit_custom_box', function($column_name, $post_type){
    if ($column_name !== 'kb_serial' || $post_type !== 'knowledgebase') return;
    ?>
    <fieldset class="inline-edit-col-right inline-edit-book">
        <div class="inline-edit-col">
            <label>
                <span class="title"><?php _e('Serial', 'colormag-child'); ?></span>
                <span class="input-text-wrap">
                    <input type="number" name="kb_serial" class="kb_serial_input" value="" min="0" step="1">
                </span>
            </label>
            <?php wp_nonce_field('kb_serial_save', 'kb_serial_nonce'); ?>
        </div>
    </fieldset>
    <?php
}, 10, 2);

// 2. JavaScript to Populate Quick Edit Field
add_action('admin_footer', function(){
    global $current_screen;
    if (isset($current_screen) && $current_screen->post_type === 'knowledgebase') {
        ?>
        <script type="text/javascript">
        jQuery(function($){
            // When "Quick Edit" is clicked
            $('#the-list').on('click', 'button.editinline', function(){
                // Get the Post ID from the row
                var post_id = $(this).closest('tr').attr('id');
                post_id = post_id.replace('post-', '');

                // Find the serial value from the hidden span in the column
                var serialVal = $('#post-'+post_id+' .kb_serial_val_hidden').text();

                // Populate the input in the Quick Edit box
                // Use a timeout to ensure the row is open
                setTimeout(function(){
                    var editRow = $('#edit-'+post_id);
                    editRow.find('input[name="kb_serial"]').val(serialVal);
                }, 0);
            });
        });
        </script>
        <?php
    }
});

/* -----------------------------------------------------------
 * Frontend: force KB order everywhere (main + secondary queries)
 * -----------------------------------------------------------*/
add_action('pre_get_posts', function($q){
    if (is_admin()) return;
    
    $pt = $q->get('post_type');
    $is_kb = ( $pt === 'knowledgebase' ) || ( is_array($pt) && in_array('knowledgebase', $pt, true) );
    if ( ! $is_kb ) return;

    $q->set('meta_key', 'kb_serial');
    $q->set('orderby', array(
        'meta_value_num' => 'ASC',
        'title'          => 'ASC',
    ));
    $q->set('order', 'ASC');
}, 20);

/* -----------------------------------------------------------
 * Fallback safety: Array sort
 * -----------------------------------------------------------*/
add_filter('the_posts', function($posts, $q){
    if ( is_admin() || empty($posts) ) return $posts;
    $pt = $q->get('post_type');
    $is_kb = ( $pt === 'knowledgebase' ) || ( is_array($pt) && in_array('knowledgebase', $pt, true) );
    if ( ! $is_kb ) return $posts;

    usort($posts, function($a, $b){
        $oa = get_post_meta($a->ID, 'kb_serial', true);
        $ob = get_post_meta($b->ID, 'kb_serial', true);
        $oa = ($oa !== '' && $oa !== null) ? intval($oa) : PHP_INT_MAX;
        $ob = ($ob !== '' && $ob !== null) ? intval($ob) : PHP_INT_MAX;
        if ($oa !== $ob) return $oa <=> $ob;
        return strnatcasecmp($a->post_title, $b->post_title);
    });
    return $posts;
}, 99, 2);

/* -----------------------------------------------------------
 * 1. Enable Support for Author & Thumbnail
 * -----------------------------------------------------------*/
add_action( 'init', function() {
    add_post_type_support( 'knowledgebase', array( 'author', 'thumbnail' ) );
}, 99 );

/* -----------------------------------------------------------
 * 2. Inject Meta (Author, Date, Image) before Content
 * -----------------------------------------------------------*/
add_filter( 'the_content', function( $content ) {
    // শুধুমাত্র সিঙ্গেল নলেজবেইজ পেজে রান করবে
    if ( is_singular( 'knowledgebase' ) && in_the_loop() && is_main_query() ) {
        
        $meta_html = '<div class="kb-header-wrapper" style="margin-bottom: 25px;">';

        // ১. ফিচার্ড ইমেজ (যদি থাকে)
        // আপনার এক্সটার্নাল ইমেজ সিস্টেমের সাথেও এটি কাজ করবে
        if ( has_post_thumbnail() ) {
            $meta_html .= '<div class="kb-featured-image" style="margin-bottom: 15px;">';
            $meta_html .= get_the_post_thumbnail( null, 'full', array( 'style' => 'width:100%; height:auto; border-radius:5px;' ) );
            $meta_html .= '</div>';
        }

        // ২. মেটা তথ্য (লেখক ও তারিখ)
        $meta_html .= '<div class="kb-meta-data" style="font-size: 14px; color: #666; border-bottom: 1px solid #eee; padding-bottom: 10px;">';
        
        // লেখকের নাম
        $meta_html .= '<span class="kb-author" style="margin-right: 15px;">';
        $meta_html .= '<i class="fa fa-user"></i> <strong>লেখক:</strong> ' . get_the_author();
        $meta_html .= '</span>';

        // প্রকাশের তারিখ
        $meta_html .= '<span class="kb-date">';
        $meta_html .= '<i class="fa fa-calendar-alt"></i> <strong>প্রকাশিত:</strong> ' . get_the_date();
        $meta_html .= '</span>';

        $meta_html .= '</div>'; // end .kb-meta-data
        $meta_html .= '</div>'; // end .kb-header-wrapper

        // মূল কন্টেন্টের আগে মেটা যুক্ত করা হলো
        return $meta_html . $content;
    }

    return $content;
});