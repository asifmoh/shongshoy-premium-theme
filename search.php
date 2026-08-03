<?php
/**
 * The template for displaying search results using Google PSE (Child Theme)
 */

get_header(); ?>

<div id="cm-content" class="cm-content">
	<div class="cm-container">
        <div class="cm-row ss-search-layout">
            <div id="cm-primary" class="cm-primary">
                <section class="widget" style="padding: 20px; background: #fff; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                    
                    <header class="page-header" style="margin-bottom: 20px; border-bottom: 2px solid #20619c; padding-bottom: 10px;">
                        <div style="font-size: 22px; font-weight: bold; color: #333;">
                            অনুসন্ধানের ফলাফল: "<?php echo esc_html( get_search_query() ); ?>"
                        </div>
                    </header>

<form role="search" method="get" class="ss-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" style="margin-bottom: 20px;">
    <input 
        type="search" 
        class="ss-search-input" 
        name="s" 
        value="<?php echo esc_attr( get_search_query() ); ?>" 
        placeholder="নতুন করে অনুসন্ধান করুন..." 
        aria-label="Search"
    >
    <button type="submit" class="ss-search-button">অনুসন্ধান</button>
</form>

                    <script async src="https://cse.google.com/cse.js?cx=855cb588ef003492a"></script>
                    <div class="gcse-searchresults-only" data-queryParameterName="s"></div>

                </section>
            </div>

            <?php get_sidebar(); ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>