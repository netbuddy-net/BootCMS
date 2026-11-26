<?php
/**
 * WordPress classic theme
 * page.php 
 * @link https://github.com/netbuddy-net/BootCMS
 * @package bootcms
 * @since bootcms 2.2
 */
 
get_header(); 
?>

<div class="pages-main-section">
<div class="section-wrapper">
<?php $main_tag_classes = get_theme_mod( 'bootcms_main_tag_classes', '' );
  if ( $main_tag_classes ) { $main_tag_class = $main_tag_classes;} else {$main_tag_class = 'main-tag';} ?>
<main id="main" class="<?php echo esc_attr( $main_tag_class ); ?>" itemprop="mainContentOfPage" itemscope itemtype="https://schema.org/WebPageElement">
    <?php if ( have_posts() ) :
        while ( have_posts() ) : the_post();
            global $wp_query;
            $current_page = (int) $wp_query->get( 'page' );
            $paginated = wp_link_pages( array(
                    'before' => '<nav class="post-pagination"><div class="nav-links"><span class="pagination-label">Page part: </span>',
                    'after'  => '</div></nav>',
                    'echo'   => 0,
            ) ); ?>
            <div class="entry-content<?php echo ( $current_page > 1 ) ? ' continued-content' : ''; ?>">
                <?php
                global $page, $numpages;
                if ( $page > 1 && ! empty( $pages[0] ) ) {
                    if ( preg_match( '/<h[12]\b[^>]*>.*?<\/h[12]>/is', $pages[0], $heading ) ) {
                        echo wp_kses_post( $heading[0] );
                } }
                the_content();
                if ( ! empty( $paginated ) && $page < $numpages ) { ?>
                    <p class="post-continuation"><?php echo wp_kses_post( __( '<small><i>to be continued ...</i></small>', 'bootcms' ) ); ?></p>
                <?php }
                echo $paginated; ?>
            </div>
        <?php endwhile;
    else : ?>
        <p><?php esc_html_e( 'Sorry, no pages matched your criteria.', 'bootcms' ); ?></p>
    <?php endif; ?>
</main>

<?php if ( is_active_sidebar( 'pages-right-sidebar' ) ) : ?>
<aside class="pages-right-sidebar" aria-label="Page sidebar" itemprop="hasPart" itemscope itemtype="https://schema.org/WPSideBar">
  <?php dynamic_sidebar( 'pages-right-sidebar' ); ?>
</aside>
<?php endif; ?>
</div>
</div>

<?php get_footer(); ?>