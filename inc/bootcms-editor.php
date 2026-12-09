<?php
/**
 * WordPress classic theme
 * inc/bootcms-editor.php
 * @link https://github.com/netbuddy-net/BootCMS
 * @package BootCMS
 * @since 2.2
 */
defined( 'ABSPATH' ) || exit; // Exit if accessed directly
/* =========================================================
   BootCMS Large Editor
   ========================================================= */ 

class BootCMS_Large_Editor_Widget extends WP_Widget {
  public function __construct() {
	parent::__construct(
	  'bootcms_large_editor',
	  __( 'BootCMS Large HTML Editor', 'bootcms' ),
	  array(
		'description' => __( 'BootCMS large HTML editor for use in widget areas.', 'bootcms' ),
	  )
	);
  }
  public function widget( $args, $instance ) {
	echo $args['before_widget'];
	if ( ! empty( $instance['title'] ) ) {
	  echo $args['before_title'];
	  echo esc_html( $instance['title'] );
	  echo $args['after_title'];
	}
    if ( ! empty( $instance['content'] ) ) {
      echo $instance['content'];
    }
	echo $args['after_widget'];
  }
  public function form( $instance ) {
	$title   = ! empty( $instance['title'] ) ? $instance['title'] : '';
	$content = ! empty( $instance['content'] ) ? $instance['content'] : '';
?>
<p>
  <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
  <?php esc_html_e( 'Title:', 'bootcms' ); ?>
  </label>
  <input
	class="widefat"
	id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
	name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
	type="text"
	value="<?php echo esc_attr( $title ); ?>" >
</p>
<p>
  <button type="button" class="button button-secondary bootcms-open-large-editor"
	data-textarea="<?php echo esc_attr( $this->get_field_id( 'content' ) ); ?>" 
	data-editor-mode="widget">
	<?php esc_html_e( 'Open Large HTML Editor', 'bootcms' ); ?>
  </button>
</p>
<textarea
  class="bootcms-widget-content sync-input"
  id="<?php echo esc_attr( $this->get_field_id( 'content' ) ); ?>"
  name="<?php echo esc_attr( $this->get_field_name( 'content' ) ); ?>"
  style="display:none;" ><?php echo esc_textarea( $content ); ?>
</textarea>
<?php
  }
  public function update( $new_instance, $old_instance ) {
	$instance = array();
	$instance['title'] = sanitize_text_field(
	  $new_instance['title'] ?? ''
	);
    $content = $new_instance['content'] ?? '';
    if ( current_user_can( 'unfiltered_html' ) ) {
     $instance['content'] = $content;
    } else {
     $instance['content'] = wp_kses_post( $content );
    }
	return $instance;
  }
}
// Editor in Customizer
if ( ! class_exists( 'WP_Customize_Control' ) ) {
  require_once ABSPATH . WPINC . '/class-wp-customize-control.php';
}
class BootCMS_Large_Editor_Control extends WP_Customize_Control {
  public $type = 'bootcms_large_editor';
  public $editor_mode = 'customizer';
  public function render_content() {
?>
<textarea
  id="<?php echo esc_attr( $this->id ); ?>"
  class="bootcms-customizer-editor sync-input"
  style="display:none;" >
  <?php echo esc_textarea( 'javascript-global' === $this->editor_mode ? '' : $this->value() ); ?>
</textarea>
<button
  type="button"
  class="button button-secondary bootcms-open-large-editor"
  data-textarea="<?php echo esc_attr( $this->id ); ?>"
  data-editor-mode="<?php echo esc_attr( $this->editor_mode ); ?>" >
  <?php esc_html_e( 'Open Script Editor', 'bootcms' ); ?>
</button>
<?php
  }
}
/**
 * Register BootCMS Large Editor App
 */
function bootcms_register_large_editor_widget() {
  register_widget( 'BootCMS_Large_Editor_Widget' );
}
add_action( 'widgets_init', 'bootcms_register_large_editor_widget' );

/* Reactivate large editor widgets after theme reactivation */
function bootcms_restore_large_editor_widgets() {
  $saved = get_theme_mod( 'sidebars_widgets', array() );
  if ( empty( $saved['data'] ) || ! is_array( $saved['data'] ) ) {
    return; }
  $sidebars_widgets = wp_get_sidebars_widgets();
  $registered_sidebars = $GLOBALS['wp_registered_sidebars'];
  $registered_widgets = $GLOBALS['wp_registered_widgets'];
  foreach ( $saved['data'] as $sidebar_id => $saved_widget_ids ) {
    if (
      ! isset( $registered_sidebars[$sidebar_id] ) ||
      ! is_array( $saved_widget_ids )
    ) { continue; }
    $restore_ids = array();
    foreach ( $saved_widget_ids as $widget_id ) {
      if (
        strpos( $widget_id, 'bootcms_large_editor-' ) === 0 &&
        isset( $registered_widgets[$widget_id] )
      ) { $restore_ids[] = $widget_id; } }
    if ( empty( $restore_ids ) ) { continue; }
    // Remove these widgets from their current locations.
    foreach ( $sidebars_widgets as $current_sidebar => $current_ids ) {
      if ( is_array( $current_ids ) ) {
        $sidebars_widgets[$current_sidebar] = array_values(
          array_diff( $current_ids, $restore_ids )
    ); } }
    $current_ids = $sidebars_widgets[$sidebar_id] ?? array();
    $restored_ids = array();
    // Restore the original order, retaining existing widgets.
    foreach ( $saved_widget_ids as $widget_id ) {
      if (
        in_array( $widget_id, $restore_ids, true ) ||
        in_array( $widget_id, $current_ids, true )
      ) {
        if ( ! in_array( $widget_id, $restored_ids, true ) ) {
          $restored_ids[] = $widget_id;
    } } }
    // Preserve any additional widgets added since.
    foreach ( $current_ids as $widget_id ) {
      if ( ! in_array( $widget_id, $restored_ids, true ) ) {
        $restored_ids[] = $widget_id;
    } }
    $sidebars_widgets[$sidebar_id] = $restored_ids;
  }
  wp_set_sidebars_widgets( $sidebars_widgets );
}
add_action( 'after_switch_theme', 'bootcms_restore_large_editor_widgets', 20 );

function bootcms_large_editor_modal() {
?>
<div id="bootcms-modal-backdrop"></div>
  <div id="bootcms-large-editor-modal" class="bootcms-editor-modal" style="display:none;">
	<div class="bootcms-editor-window">
	  <div class="bootcms-editor-header">
		<span><?php esc_html_e( 'BootCMS Large Editor', 'bootcms' ); ?></span>
		<span>
		  <button type="button" class="bootcms-modal-minimise">&minus;</button>
		  <button type="button" class="bootcms-modal-maximise">&#9633;</button>
		  <button type="button" class="bootcms-editor-close" aria-label="<?php esc_attr_e( 'Close', 'bootcms' ); ?>">
			&times;
		  </button>
		</span>
	  </div>
	  <div class="bootcms-editor-content">
          <div id="bootcms-editor-toolbar-container">
            <button type="button" id="bootcms-editor-toolbar-toggle" title="Show editing toolbar" aria-label="Show editing toolbar">
                <svg width="24px" height="24px" fill="gray" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="m14.4 2.43c0.877 0.0775 2.01-0.00904 2.61 0.756 0.48 0.661 0.0793 1.5-0.504 1.94-0.693 0.72-1.45 1.39-2.1 2.15-0.768 1.05 0.119 2.7 1.42 2.64 1.03 0.00489 1.58-0.965 2.28-1.57 0.546-0.489 0.983-1.13 1.65-1.46 0.749-0.273 1.59 0.318 1.66 1.1 0.802 3.13-0.832 6.65-3.73 8.08-1.65 0.854-3.64 1.02-5.41 0.467-1.45 1.44-2.87 2.9-4.34 4.32-1.5 1.3-4.07 0.842-5.02-0.9-0.867-1.4-0.47-3.33 0.788-4.36 1.27-1.27 2.55-2.55 3.82-3.82-0.978-3 0.312-6.54 3-8.2 1.15-0.741 2.52-1.14 3.88-1.14zm-5.21 7.21c-0.0459 0.802 0.28 1.55 0.432 2.32-0.0206 0.855-0.86 1.3-1.36 1.89-1.19 1.22-2.44 2.39-3.6 3.64-0.652 0.888 0.18 2.27 1.27 2.11 0.817-0.106 1.25-0.895 1.83-1.39 1.21-1.18 2.37-2.42 3.61-3.57 0.742-0.542 1.55 0.137 2.33 0.17 2.48 0.388 5.05-1.29 5.7-3.72 0.0796-0.35 0.481-1.87-0.103-1.11-0.819 0.844-1.69 1.78-2.94 1.9-2.08 0.365-4.19-1.38-4.23-3.49-0.102-1.28 0.606-2.44 1.54-3.25 0.232-0.232 0.464-0.465 0.697-0.697-2.63-0.0478-5.02 2.18-5.16 4.81-0.0101 0.133-0.0151 0.266-0.0151 0.399z" fill="gray"/></svg>
            </button>
            <div id="bootcms-editor-toolbar" hidden>
              <button id="bootcms-editor-copy" class="toolbar-button" type="button" title="Copy" aria-label="Copy">
                  <svg width="24px" height="24px" fill="gray" stroke-width="0" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="m12.8 2c1.97 0.0296 3.94-0.0753 5.91 0.09 1.88 0.214 3.35 1.99 3.31 3.87 0.0451 2.36 0.0453 4.73 0 7.09 0.0556 2.03-1.68 3.89-3.72 3.91-0.723 0.0246-1.55-0.134-1.27 0.866 0.0754 1.67-0.942 3.33-2.54 3.9-1.57 0.44-3.23 0.228-4.85 0.277-1.62-0.0428-3.26 0.137-4.86-0.215-1.69-0.493-2.81-2.23-2.73-3.96-0.0178-2.36-0.0525-4.72 0.0256-7.07 0.0266-2.01 1.84-3.74 3.84-3.71 0.718 0.0286 1.37 0.0593 1.13-0.856-0.0753-1.67 0.942-3.33 2.54-3.9 1.03-0.343 2.14-0.257 3.2-0.277zm-3.76 5c1.69 0.0392 3.39-0.116 5.06 0.165 1.7 0.394 2.94 2.06 2.91 3.79 0.0538 1.35 0.0203 2.69 0.0296 4.04 0.918-0.0089 2.05 0.0601 2.62-0.822 0.587-0.93 0.31-2.1 0.383-3.15-0.0296-1.84 0.0751-3.69-0.0894-5.53-0.171-1.01-1.23-1.56-2.19-1.48-2.27-0.016-4.54-0.0445-6.81 0.0214-1.06-0.0277-1.94 0.942-1.88 1.99-0.0209 0.325-0.0248 0.651-0.0275 0.976zm-3.09 2.04c-1.09-0.03-1.96 0.986-1.89 2.05-0.0335 2.33-0.05 4.67 0.0122 7-0.03 1.09 0.986 1.96 2.05 1.89 2.33 0.0336 4.67 0.0501 7-0.0122 1.09 0.0301 1.96-0.986 1.89-2.05 0.0336-2.33 0.0501-4.67-0.0122-7 0.0301-1.09-0.986-1.96-2.05-1.89-2.33-0.0335-4.67-0.05-7 0.0122z"/></svg>
              </button>
              <button id="bootcms-editor-paste" class="toolbar-button" type="button" title="Paste" aria-label="Paste">
                <svg xmlns="http://www.w3.org/2000/svg" width="22px" height="20px" viewBox="0 0 24 24" stroke="gray" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-d-component="icon"><path d="M15 2H9a1 1 0 0 0-1 1v2c0 .6.4 1 1 1h6c.6 0 1-.4 1-1V3c0-.6-.4-1-1-1Z" fill="none"></path><path d="M8 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2M16 4h2a2 2 0 0 1 2 2v2M11 14h10" fill="none"></path><path d="m17 10 4 4-4 4" fill="none"></path></svg>
              </button>
              <button id="bootcms-editor-cut" class="toolbar-button" type="button" title="Cut" aria-label="Cut">
                <svg width="23px" height="24px" viewBox="0 0 24 24" fill="gray" stroke-width="0" data-d-component="icon"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.5 6C5.67157 6 5 6.67157 5 7.5C5 8.32843 5.67157 9 6.5 9C7.32843 9 8 8.32843 8 7.5C8 6.67157 7.32843 6 6.5 6ZM3 7.5C3 5.567 4.567 4 6.5 4C8.433 4 10 5.567 10 7.5C10 7.80866 9.96004 8.108 9.88502 8.3931L13.4 10.7897L19.4367 6.67377C19.893 6.36265 20.5151 6.48035 20.8262 6.93666C21.1374 7.39298 21.0196 8.0151 20.5633 8.32623L13.9826 12.8131C13.9701 12.8221 13.9574 12.8307 13.9445 12.8391L9.88502 15.6069C9.96004 15.892 10 16.1913 10 16.5C10 18.433 8.433 20 6.5 20C4.567 20 3 18.433 3 16.5C3 14.567 4.567 13 6.5 13C7.40012 13 8.22087 13.3398 8.841 13.8981L11.6249 12L8.841 10.1019C8.22087 10.6602 7.40012 11 6.5 11C4.567 11 3 9.433 3 7.5ZM6.5 15C5.67157 15 5 15.6716 5 16.5C5 17.3284 5.67157 18 6.5 18C7.32843 18 8 17.3284 8 16.5C8 15.6716 7.32843 15 6.5 15ZM15.8738 13.6867C16.1849 13.2304 16.807 13.1126 17.2633 13.4238L20.5633 15.6738C21.0196 15.9849 21.1374 16.607 20.8262 17.0633C20.5151 17.5196 19.893 17.6374 19.4367 17.3262L16.1367 15.0762C15.6804 14.7651 15.5626 14.143 15.8738 13.6867Z"></path></svg>
               </button>
                <div class="tb-separator"> | </div>
                <button id="bootcms-editor-undo" class="toolbar-button" type="button" title="Undo" aria-label="Undo">
                  <svg width="24px" height="24px" viewBox="0 0 24 24" fill="gray" stroke-width="0" data-d-component="icon"><path d="M8.70711 2.29289C9.09763 2.68342 9.09763 3.31658 8.70711 3.70711L6.41421 6H14C17.866 6 21 9.13401 21 13C21 16.866 17.866 20 14 20H10C9.44772 20 9 19.5523 9 19C9 18.4477 9.44772 18 10 18H14C16.7614 18 19 15.7614 19 13C19 10.2386 16.7614 8 14 8H6.41421L8.70711 10.2929C9.09763 10.6834 9.09763 11.3166 8.70711 11.7071C8.31658 12.0976 7.68342 12.0976 7.29289 11.7071L3.29289 7.70711C2.90237 7.31658 2.90237 6.68342 3.29289 6.29289L7.29289 2.29289C7.68342 1.90237 8.31658 1.90237 8.70711 2.29289Z"></path></svg>
                </button>
                <button id="bootcms-editor-redo" class="toolbar-button" type="button" title="Redo" aria-label="Redo">
                   <svg width="24px" height="24px" fill="gray" stroke-width="0" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="m15.3 2.29c-0.391 0.391-0.391 1.02 0 1.41l2.29 2.29h-7.59c-3.87 0-7 3.13-7 7 0 3.87 3.13 7 7 7h4c0.552 0 1-0.448 1-1s-0.448-1-1-1h-4c-2.76 0-5-2.24-5-5s2.24-5 5-5h7.59l-2.29 2.29c-0.391 0.39-0.391 1.02 0 1.41 0.391 0.39 1.02 0.39 1.41 0l4-4c0.391-0.391 0.391-1.02 0-1.41l-4-4c-0.391-0.391-1.02-0.391-1.41 0z"/></svg>
                </button>
                <div class="tb-separator"> | </div>
                <button id="bootcms-editor-select" class="toolbar-button" type="button" title="Multi-Select" aria-label="Multi-Select">
                  <svg width="24px" height="24px" fill="gray" stroke-width="0" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="m3.1 6.29c-0.612-1.51 0.654-3.34 2.28-3.34 0.963 0.0376 1.83 0.516 2.74 0.792 3.65 1.29 7.3 2.57 10.9 3.87 1.54 0.602 1.98 2.83 0.815 3.99-0.811 0.771-4.24 1.16-6.83 1.84-0.463 0.688 0.0305 4.51-1.08 6.01-0.898 1.46-3.29 1.43-4.16-0.038-0.469-0.916-0.721-1.93-1.09-2.89zm2.52-1.3c-0.761-0.18-0.723 0.708-0.456 1.15l4.26 12.1c0.367 0.733 1.04 0.0824 1.16-0.451 0.172-1.65 0.0053-3.99 0.736-6.06 1.89-0.566 5.6-1.22 7.06-1.43 0.494-0.563-0.264-0.933-0.74-1.03z"/></svg>
                </button>
                <button id="bootcms-editor-selectAll" class="toolbar-button" type="button" title="Select All" aria-label="Select All">
                   <svg width="22px" height="22px" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" stroke="gray"><rect x="2.57" y="2.65" width="18.8" height="17.3" rx="3.57" ry="3.27" fill="none" stroke-dasharray="10.9,4.4" stroke-dashoffset="5.24" stroke-linejoin="round" stroke-width="2.18"/><path d="m13.9 21.7c2.09-0.637 1.6-3.81 1.94-5.62 1.78-0.68 5.96-0.297 5.97-2.74-0.134-1.23-0.189-1.3-1.53-1.81-2.41-0.933-6.26-2.3-8.71-3.03-1.08-0.322-1.85-0.681-2.68 0.248-0.766 0.94-0.456 1.56-0.243 2.3 0.469 1.63 2.34 7.15 3.38 9.48 0.459 1.03 1.15 1.18 1.86 1.18z" fill="white" stroke-width="2.18"/></svg>
                </button>
                <div class="tb-separator"> | </div>
                <button id="bootcms-editor-find" class="toolbar-button" type="button" title="Find" aria-label="Find">
                    <svg width="24px" height="24px" viewBox="0 0 24 24" fill="gray" data-d-component="icon" xmlns="http://www.w3.org/2000/svg" stroke-width="0" ><path fill-rule="evenodd" clip-rule="evenodd" d="M10.875 4.5C7.35418 4.5 4.5 7.35418 4.5 10.875C4.5 14.3958 7.35418 17.25 10.875 17.25C14.3958 17.25 17.25 14.3958 17.25 10.875C17.25 7.35418 14.3958 4.5 10.875 4.5ZM2.5 10.875C2.5 6.24962 6.24962 2.5 10.875 2.5C15.5004 2.5 19.25 6.24962 19.25 10.875C19.25 12.8273 18.582 14.6236 17.462 16.0478L21.2071 19.7929C21.5976 20.1834 21.5976 20.8166 21.2071 21.2071C20.8166 21.5976 20.1834 21.5976 19.7929 21.2071L16.0478 17.462C14.6236 18.582 12.8273 19.25 10.875 19.25C6.24962 19.25 2.5 15.5004 2.5 10.875Z"></path></svg>
                </button>
                <button id="bootcms-editor-replace" class="toolbar-button" type="button" title="Replace" aria-label="Replace">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none" stroke="gray" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-d-component="icon"><path d="M14 4a2 2 0 0 1 2-2"></path><path d="M16 10a2 2 0 0 1-2-2" fill="none" ></path><path d="M20 2a2 2 0 0 1 2 2" fill="none"></path><path d="M22 8a2 2 0 0 1-2 2" fill="none"></path><path d="m3 7 3 3 3-3" fill="none"></path><path d="M6 10V5a3 3 0 0 1 3-3h1" fill="none"></path><rect x="2" y="14" width="8" height="8" rx="2" fill="none"></rect></svg>
                </button>
                <div class="tb-separator"> | </div>
                <button id="bootcms-editor-indent" class="toolbar-button" type="button" title="Indent" aria-label="Indent">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none" stroke="gray" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-d-component="icon"><path d="M21 12H11" fill="none"></path><path d="M21 18H11" fill="none"></path><path d="M21 6H11" fill="none"></path><path d="m3 8 4 4-4 4" fill="none"></path></svg>
                </button>
                <button id="bootcms-editor-outdent" class="toolbar-button" type="button" title="Outdent" aria-label="Outdent">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none" stroke="gray" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-d-component="icon"><path d="M21 12H11" fill="none"></path><path d="M21 18H11" fill="none"></path><path d="M21 6H11" fill="none"></path><path d="m7 8-4 4 4 4" fill="none"></path></svg>
                </button>
                <button id="bootcms-editor-comment" class="toolbar-button" type="button" title="Comment" aria-label="Comment">
                  <svg width="24px" height="24px" fill="none" data-d-component="icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" stroke="gray" ><path d="m3.71 3.72h16.4v10.9h-8l-5.13 5.55-5e-7 -5.55h-3.33z" fill="none" stroke-linejoin="round" stroke-miterlimit="1" stroke-width="2"/></svg>
                </button>
                <div class="tb-separator"> | </div>
                <button id="bootcms-editor-guide" class="toolbar-button" type="button" title="Guide" aria-label="Guide">
                    <svg width="22px" height="20px" viewBox="0 0 24 24" fill="gray"  stroke-width="0" xmlns="http://www.w3.org/2000/svg"><path d="m11.2 17.5c-1.47-0.0561-2.66 1.55-2.17 2.94 0.384 1.41 2.25 2.07 3.43 1.21 1.24-0.771 1.34-2.74 0.175-3.63-0.401-0.334-0.92-0.52-1.44-0.518z"/><path d="m17.3 5.37c-1.25-2.34-4.15-3.51-6.73-3.07-1.61 0.222-3.27 0.92-4.2 2.3-0.296 0.731 0.608 1.11 1.05 1.51 0.42 0.515 1.2 0.797 1.64 0.145 1.12-0.953 2.81-1.13 4.15-0.547 0.836 0.366 1.61 1.22 1.4 2.18-0.164 0.964-0.989 1.63-1.83 2.03-1.11 0.57-2.38 1.12-2.92 2.31-0.425 0.866-0.452 1.87-0.353 2.81 0.26 0.641 1.08 0.437 1.63 0.462 0.637 0.0951 1.63-0.0033 1.53-0.87-0.197-0.751 0.22-1.35 0.936-1.58 1.36-0.644 2.72-1.48 3.48-2.81 0.873-1.45 1.07-3.36 0.234-4.88z"/></svg>
                </button>
              <button type="button" id="bootcms-editor-toolbar-close" title="Close toolbar" aria-label="Close toolbar">&times;</button>
            </div>
            <div id="bootcms-editor-find-popover" hidden>
              <input type="text" id="bootcms-editor-find-input"
                placeholder="Find..." aria-label="Find text">
              <button type="button" id="bootcms-editor-find-prev">
                Find Previous
              </button>
              <button type="button" id="bootcms-editor-find-next">
                Find Next
              </button>
              <button type="button" id="bootcms-editor-find-close"
                title="Close Find" aria-label="Close Find">&times;</button>
            </div>
            <div id="bootcms-editor-replace-popover" hidden>
              <div class="replace-inputs">
                <input type="text" id="bootcms-editor-replace-find"
                  placeholder="Find this..." aria-label="Find text">
                <input type="text" id="bootcms-editor-replace-with"
                  placeholder="Replace with..." aria-label="Replace with">
              </div>
              <div class="replace-buttons">
                <button type="button" id="bootcms-editor-replace-btn">Replace</button>
                <button type="button" id="bootcms-editor-replace-next">Next</button>
                <button type="button" id="bootcms-editor-replace-all">Replace All</button>
              </div>
              <div class="replace-buttons">
                <button type="button" id="bootcms-editor-replace-close">&times;</button>
              </div>
            </div>
            <div id="bootcms-editor-guide-popover" hidden>
              <div class="bootcms-editor-guide-content">
                <span>From left to right:</span>
                <ul>
                <li><b>Copy</b>: Select text, then click button.</li>
                <li><b>Paste</b>: Click button to paste at cursor.</li>
                <li><b>Cut</b>: Select text, then click button.</li>
                <li><b>Undo</b>: Click button to undo last action.</li>
                <li><b>Redo</b>: Click button to redo last action.</li>
                <li><b>Multi-Select</b>: Click button, then select text in multiple places. Click button again to start over. Press 'Esc' to cancel.</li>
                <li><b>Select All</b>: Click button.</li>
                <li><b>Find</b>: Click button to open popup. Enter a text to highlight all matches. Click 'Find Next' or 'Find Previous' to select.</li>
                <li><b>Replace</b>: Click button to open popup. Enter a text to find and its replacement. Leave the replacement empty to delete the selected text. Click 'Replace' to replace the current match and move to the next. Click 'Next' to skip a match or 'Replace All' to replace every match.</li>
                 <li><b>Indent</b>: Click button to indent the line by two spaces.</li>
                 <li><b>Outdent</b>: Click button to outdent the line by two spaces.</li>
                 <li><b>Comment</b>: Click button to comment out the whole line. Select text first to comment out only the selection.</li>
                </ul>
              </div>
              <div id="bootcms-editor-guide-close-div">
                <button type="button" id="bootcms-editor-guide-close" aria-label="Close guide"> &times; </button>
              </div>
            </div>
          </div>
		<textarea id="bootcms-large-editor" name="bootcms_large_editor"></textarea>
	  </div>
	  <div class="bootcms-editor-footer">
		<div id="bootcms-global-javascript-buttons">
  <button type="button" class="button button-secondary bootcms-global-javascript-load">
    <?php esc_html_e( 'Load', 'bootcms' ); ?>
  </button>
  <button type="button" class="button button-secondary bootcms-global-javascript-save">
    <?php esc_html_e( 'Save', 'bootcms' ); ?>
  </button> 
		</div>
		<button type="button" class="button button-secondary bootcms-modal-close" aria-label="<?php esc_attr_e( 'Close', 'bootcms' ); ?>" >
		  <span>Close</span>
		</button>
	  </div>
	</div>
  </div>
<?php
}
add_action( 'admin_footer-widgets.php', 'bootcms_large_editor_modal' );
add_action( 'customize_controls_print_footer_scripts', 'bootcms_large_editor_modal' );

function bootcms_large_editor_script() {
  static $loaded = false;
  if ( $loaded ) { return; }
  $loaded = true;
?>
  <script>
  	var bootcmsEditorAjax = { 
	  url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
	  nonce: '<?php echo esc_js( wp_create_nonce( 'bootcms_custom_javascript' ) ); ?>'
	};
	jQuery(function($) {
	  var $modal = $('#bootcms-large-editor-modal');
	  var bootcmsSavedJavascript = '';
function bootcmsLoadCustomJavascript() {
  $.post(bootcmsEditorAjax.url, {
    action: 'bootcms_get_custom_javascript',
    nonce: bootcmsEditorAjax.nonce
  }, function(response) {
    if (response.success) {		
      window.bootcmsEditor.codemirror.setValue(response.data.content);
      window.bootcmsEditor.codemirror.refresh();
	  bootcmsSavedJavascript = response.data.content;
    } else {
      console.error('Load failed:', response.data);
    }
  });
}	  
	  
$(document).on('click', '.bootcms-open-large-editor', function() {
  var textarea = $('#' + $(this).data('textarea'));
  var mode = $(this).data('editor-mode');

  $modal.data('textarea', textarea);
  $modal.data('editor-mode', mode);

  $('#bootcms-global-javascript-buttons').hide();

  window.bootcmsEditor.codemirror.setOption(
    'mode',
    mode === 'javascript-global' ? 'javascript' : 'htmlmixed'
  );

  $modal.show();
  $('#bootcms-large-editor-modal').addClass('bootcms-modal-ismaximised');
  $('#bootcms-modal-backdrop').show();

  if ( mode === 'javascript-global' ) {
    $('#bootcms-global-javascript-buttons').show();
    window.bootcmsEditor.codemirror.setValue('');
    bootcmsLoadCustomJavascript();
  } else {
    setTimeout(function() {
      window.bootcmsEditor.codemirror.setValue(textarea.val());
      window.bootcmsEditor.codemirror.refresh();
    }, 0);
  }
});

$(document).on('click', '.bootcms-global-javascript-load', function() {
  bootcmsLoadCustomJavascript();
});

$(document).on('click', '.bootcms-global-javascript-save', function() {
  var content = window.bootcmsEditor.codemirror.getValue();

  $.post(bootcmsEditorAjax.url, {
    action: 'bootcms_save_custom_javascript',
    nonce: bootcmsEditorAjax.nonce,
    content: content
  }, function(response) {
    if (response.success) {
	  bootcmsSavedJavascript = content;
      alert('<?php echo esc_js( __( 'JavaScript saved', 'bootcms' ) ); ?>');
    } else {
      console.error(
        '<?php echo esc_js( __( 'Save failed:', 'bootcms' ) ); ?>',
        response.data
      );
    }
  });
});
	  bootcmsEditor.codemirror.on("change", function() {
		var textarea = $modal.data("textarea");
		if ( textarea ) {
		  textarea.val(bootcmsEditor.codemirror.getValue());
		  textarea.trigger("change");
		}
	  });
$(document).on('click', '.bootcms-editor-close, .bootcms-modal-close', function() {

  if (
    $modal.data('editor-mode') === 'javascript-global' &&
    window.bootcmsEditor.codemirror.getValue() !== bootcmsSavedJavascript
  ) {
    if ( ! confirm(
	  '<?php echo esc_js( __( 'You have unsaved changes. Close without saving?', 'bootcms' ) ); ?>'
	) ) {
      return;
    }
  }

  $('#bootcms-modal-backdrop').hide();
  $('#bootcms-large-editor-modal')
    .attr('class', 'bootcms-editor-modal')
    .removeAttr('style')
    .hide();
});  
	  $(document).on('click', '.bootcms-modal-minimise', function() {  
		$modal.css({'transform': 'translate(-45%, 30%) scale(0.07)'}); 
		if ($('#bootcms-large-editor-modal').hasClass('bootcms-modal-ismaximised')) {
		  $('#bootcms-large-editor-modal').removeClass('bootcms-modal-ismaximised');
		}		
		$modal.addClass('bootcms-modal-isminimised');
		$('.bootcms-editor-window').hide();
		$('#bootcms-modal-backdrop').hide();
		const rect = $modal[0].getBoundingClientRect();
		let x = 0;
		let y = 0;
		if (rect.left < 0) {
          x = -rect.left;
		}
		if (rect.right > window.innerWidth) {
          x = window.innerWidth - rect.right;
		}
		if (rect.top < 0) {
          y = -rect.top;
		}
		if (rect.bottom > window.innerHeight) {
          y = window.innerHeight - rect.bottom;
		}
		if (x || y) {
          $modal[0].style.transform = `translate(calc(-45% + ${x}px), calc(30% + ${y}px)) scale(0.07)`;
		}				
	  });	  
	  $(document).on('click', '#bootcms-large-editor-modal.bootcms-modal-isminimised', function() {
		$(this).css({'transform': 'translate(0, 0) scale(1)'}); 
		$(this).removeClass('bootcms-modal-isminimised');
		$('.bootcms-editor-window').show();
		if ($(this).hasClass('bootcms-modal-moved') || $(this).hasClass('bootcms-modal-resized')) {
		  $('#bootcms-modal-backdrop').hide();
		} else {
		  $('#bootcms-modal-backdrop').show();
		  $(this).addClass('bootcms-modal-ismaximised');		
		}	
	  });	  
	  $(document).on('click', '.bootcms-modal-maximise', function() {
		$modal.removeClass('bootcms-modal-moved');
		$modal.removeClass('bootcms-modal-resized');
		$modal.removeAttr('style'); 
		$('#bootcms-modal-backdrop').show();
	  }); 	
	  let isDragging = false;
	  let offsetX = 0;
	  let offsetY = 0;
	  $(document).on('mousedown', '.bootcms-editor-header', function(e) {
		e.stopPropagation();
		isDragging = true;
		offsetX = e.clientX - $modal.offset().left;
		offsetY = e.clientY - $modal.offset().top;
		e.preventDefault();
	  });
	  $(document).on('mousemove', function(e) {
		if (!isDragging) return;
		$('#bootcms-large-editor-modal').addClass('bootcms-modal-moved');
		$('#bootcms-modal-backdrop').hide();
		$('#bootcms-large-editor-modal').css({
          left: e.clientX - offsetX,
          top: e.clientY - offsetY
		});
	  });
	  $(document).on('mouseup', function() {
		isDragging = false;
	  });
	  $(document).on('mousedown', '#bootcms-large-editor-modal', function(e) {
		const rect = this.getBoundingClientRect();
		if ( e.clientX >= rect.right - 20 && e.clientY >= rect.bottom - 20 ) {
          $('#bootcms-modal-backdrop').hide();
		  $(this).removeClass('bootcms-modal-ismaximised');
          $(this).addClass('bootcms-modal-resized');
		}
	  });
	});
  </script>
<?php
}
add_action( 'admin_footer-widgets.php', 'bootcms_large_editor_script' );
add_action( 'customize_controls_print_footer_scripts', 'bootcms_large_editor_script' );

function bootcms_get_custom_javascript() {
  if ( ! current_user_can( 'edit_theme_options' ) ||
       ! current_user_can( 'unfiltered_html' ) ) {
    wp_send_json_error( 'Permission denied.', 403 );
  }
  check_ajax_referer( 'bootcms_custom_javascript', 'nonce' );
  wp_send_json_success(
    array(
      'content' => get_option( 'bootcms_custom_javascript', '' ),
    )
  );
}
add_action( 'wp_ajax_bootcms_get_custom_javascript', 'bootcms_get_custom_javascript' );

function bootcms_save_custom_javascript() {
  check_ajax_referer( 'bootcms_custom_javascript', 'nonce' );
  if ( ! current_user_can( 'edit_theme_options' )  ||
       ! current_user_can( 'unfiltered_html' ) ) {
    wp_send_json_error( 'Permission denied.', 403 );
  }
  $content = isset( $_POST['content'] )
    ? wp_unslash( $_POST['content'] )
    : '';
  update_option( 'bootcms_custom_javascript', $content );
  wp_send_json_success();
}
add_action( 'wp_ajax_bootcms_save_custom_javascript', 'bootcms_save_custom_javascript' );

function bootcms_output_custom_javascript() {
  $content = get_option( 'bootcms_custom_javascript', '' );
  if ( '' === trim( $content ) ) {
    return;
  }
  wp_print_inline_script_tag(
    $content,
    array(
      'id' => 'bootcms-custom-javascript',
    )
  );
}
add_action( 'wp_footer', 'bootcms_output_custom_javascript', 100 );

function bootcms_large_editor_assets() {
  $settings = wp_enqueue_code_editor(
	array(
	  'type'       => 'text/html',
	  'codemirror' => array(
	  'indentUnit' => 2,
	  'tabSize'    => 2,
	  ),
	)
  );
  if ( false === $settings ) {
	return;
  }
  wp_add_inline_script(
    'code-editor',
	sprintf(
      /** @lang JavaScript */
      'jQuery(function($) {
		var bootcmsEditor = window.bootcmsEditor = wp.codeEditor.initialize(
		  "bootcms-large-editor", %s );
        var cm = bootcmsEditor.codemirror;

        cm.setOption("matchBrackets", {
          bracketRegex: /[(){}[\]<>]/
        });

        const quoteChars = [String.fromCharCode(39), "\"", "\x60"];
        const quoteMarks = [];
        function clearQuoteMarks() {
          quoteMarks.forEach(function(mark) {
            mark.clear(); });
          quoteMarks.length = 0; }

        cm.on("cursorActivity", function() {
        clearQuoteMarks();
        const cursorIndex = cm.indexFromPos(cm.getCursor());
        const text = cm.getValue();
        let quoteIndex = -1;
        let quote = "";
        const before = text.charAt(cursorIndex - 1);
        const after = text.charAt(cursorIndex);
        if (quoteChars.includes(before)) {
            quote = before;
            quoteIndex = cursorIndex - 1;
        } else if (quoteChars.includes(after)) {
            quote = after;
            quoteIndex = cursorIndex;
        }
        if (quoteIndex === -1) return;
        let occurrencesBefore = 0;
        for (let i = 0; i < quoteIndex; i++) {
            if (text.charAt(i) === quote) {
                occurrencesBefore++; }
        }
        const matchIndex = occurrencesBefore %% 2 === 0
            ? text.indexOf(quote, quoteIndex + 1)
            : text.lastIndexOf(quote, quoteIndex - 1);
        if (matchIndex === -1) return;
        cm.operation(function() {
            quoteMarks.push(
                cm.markText(
                    cm.posFromIndex(quoteIndex),
                    cm.posFromIndex(quoteIndex + 1),
                    {className: "bootcms-match-quote"}
                ),
                cm.markText(
                    cm.posFromIndex(matchIndex),
                    cm.posFromIndex(matchIndex + 1),
                    {className: "bootcms-match-quote"}
            ) );
        }); });

        var multiSelect = false;
        cm.setOption("configureMouse", function() {
          return multiSelect ? { addNew: true } : {}; });
        let marks = [];
        $("#bootcms-editor-find-input").on("input", function () {
          cm.operation(() => {
            marks.forEach(m => m.clear());
            marks = [];
            if (!this.value) return;
            const cursor = cm.getSearchCursor(this.value, null, { caseFold: true });
            while (cursor.findNext()) {
                marks.push(cm.markText(cursor.from(), cursor.to(), { className: "cm-word-match" }));
            } });
        });
        function bootcmsEditorFindNext(query) {
            if (!query) return;
            const cursor = cm.getSearchCursor(
              query, cm.getCursor("head"),
                { caseFold: true } );
            if (cursor.findNext()) {
              cm.setSelection(cursor.from(), cursor.to());
              cm.focus();
            } else {
              const first = cm.getSearchCursor(
                query, { line: 0, ch: 0 }, { caseFold: true } );
            if (first.findNext()) {
              cm.setSelection(first.from(), first.to());
                cm.focus(); } } }

        function markCurrentSelection() {
          clearCurrent();
          if (cm.somethingSelected()) {
            currentMark = cm.markText(
              cm.getCursor("from"), cm.getCursor("to"),
              { className: "cm-replace-current" }
        ); } }
        $("#bootcms-editor-find-next").on("click", function() {
          bootcmsEditorFindNext($("#bootcms-editor-find-input").val());
        });
        $("#bootcms-editor-replace-next").on("click", function() {
          bootcmsEditorFindNext($("#bootcms-editor-replace-find").val());
          markCurrentSelection();
		});

        $("#bootcms-editor-find-prev").on("click", function() {
            const query = $("#bootcms-editor-find-input").val();
            if (!query) return;
            const cursor = cm.getSearchCursor(
              query, cm.getCursor("from"), { caseFold: true } );
            if (cursor.findPrevious()) {
              cm.setSelection(cursor.from(), cursor.to());
              cm.focus();
            } else {
              const lastLine = cm.lastLine();
              const last = cm.getSearchCursor(
                query,
                { line: lastLine, ch: cm.getLine(lastLine).length },
                { caseFold: true });
              if (last.findPrevious()) {
                cm.setSelection(last.from(), last.to());
                cm.focus(); } }
        });

        let currentMark = null;
        function clearCurrent() {
          if (currentMark) { currentMark.clear(); currentMark = null; } }
        function selectNext(fromPos) {
          clearCurrent();
          const word = $("#bootcms-editor-replace-find").val();
          if (!word) return false;
          const opts = { caseFold: true };
          let cursor = cm.getSearchCursor(word, fromPos, opts);
          if (!cursor.findNext()) {
            cursor = cm.getSearchCursor(word, { line: 0, ch: 0 }, opts);
            if (!cursor.findNext()) return false; }
          cm.setSelection(cursor.from(), cursor.to());
          currentMark = cm.markText(cursor.from(), cursor.to(), { className: "cm-replace-current" });
          cm.scrollIntoView({ from: cursor.from(), to: cursor.to() }, 50);
          return true;
        }
        $("#bootcms-editor-replace-find").on("input", function () {
          selectNext(cm.getCursor("from"));
        });
        $("#bootcms-editor-replace-btn").on("click", function () {
          const word = $("#bootcms-editor-replace-find").val();
          if (word && cm.getSelection().toLowerCase() === word.toLowerCase()) {
            clearCurrent();
            cm.replaceSelection($("#bootcms-editor-replace-with").val()); }
          selectNext(cm.getCursor("to"));
        });
        let allMarks = [];
        function clearAllMarks() {
          allMarks.forEach(m => m.clear());
          allMarks = [];
        }

        $("#bootcms-editor-replace-all").on("click", function () {
          const word = $("#bootcms-editor-replace-find").val();
          const newWord = $("#bootcms-editor-replace-with").val();
          if (!word) return;
          clearCurrent();
          clearAllMarks();
          const opts = { caseFold: true };
          const cursor = cm.getSearchCursor(word, { line: 0, ch: 0 }, opts);
          let first = null;
          cm.operation(() => {
            while (cursor.findNext()) {
              if (!first) first = { from: cursor.from(), to: cursor.to() };
              allMarks.push(cm.markText(cursor.from(), cursor.to(), { className: "cm-replace-current" }));
            }
          });
          if (!allMarks.length) return;
          cm.scrollIntoView(first, 50);
          setTimeout(function () {
            const ok = confirm("Replace " + allMarks.length + " occurrence(s) of (" + word + ") with (" + newWord + ") ?");
            if (ok) {
              clearAllMarks();
              cm.operation(() => {
                const c = cm.getSearchCursor(word, { line: 0, ch: 0 }, opts);
                while (c.findNext()) {
                  c.replace(newWord); }
              });
            } else {
              clearAllMarks();
            } }, 50);
        });

        $("#bootcms-editor-copy")
          .on("mousedown", function(e) { e.preventDefault();  })
          .on("click", function() { document.execCommand("copy"); });
        $("#bootcms-editor-paste")
          .on("mousedown", function(e) { e.preventDefault(); })
          .on("click", function() {
            navigator.clipboard.readText().then(function(text) {
              cm.replaceSelection(text); cm.focus(); }); });
        $("#bootcms-editor-cut")
          .on("mousedown", function(e) { e.preventDefault(); })
          .on("click", function() {
            navigator.clipboard.writeText(cm.getSelection()).then(function() {
              cm.replaceSelection(""); cm.focus(); }); });
        $("#bootcms-editor-undo").on("click", function() { cm.undo(); });
        $("#bootcms-editor-redo").on("click", function() { cm.redo(); });
        $("#bootcms-editor-select").on("click", function() {
          cm.setCursor(cm.getCursor()); multiSelect = true; cm.focus(); });
        $("#bootcms-editor-toolbar").on("click", "button:not(#bootcms-editor-select)", function() { multiSelect = false; });
        cm.on("inputRead", function() { multiSelect = false; });
        $("#bootcms-editor-selectAll").on("click", function() {
          cm.execCommand("selectAll"); cm.focus(); });
        cm.on("keydown", function(cm, e) {
    if (e.key === "Escape" && multiSelect) {
        e.preventDefault();
        multiSelect = false;
        cm.setCursor(cm.getCursor());
        cm.focus();
    }
});
        const findPopover = $("#bootcms-editor-find-popover");
        $("#bootcms-editor-find").on("click", function(e) {
          e.preventDefault();
          findPopover.prop("hidden", !findPopover.prop("hidden"));
          if (!findPopover.prop("hidden")) {
            $("#bootcms-editor-find-input").trigger("focus"); }
        });
        $("#bootcms-editor-find-close").on("click", function() {
          $("#bootcms-editor-find-input").val("").trigger("input");
          findPopover.prop("hidden", true);
          cm.focus();
        });
        const replacePopover = $("#bootcms-editor-replace-popover");
        $("#bootcms-editor-replace").on("click", function(e) {
          e.preventDefault();
          replacePopover.prop("hidden", !replacePopover.prop("hidden"));
          if (!replacePopover.prop("hidden")) {
            $("#bootcms-editor-replace-find").trigger("focus"); }
        });
        $("#bootcms-editor-replace-close").on("click", function() {
          $("#bootcms-editor-replace-find").val("");
          $("#bootcms-editor-replace-with").val("");
          replacePopover.prop("hidden", true);
          cm.focus();
        });
        $("#bootcms-editor-indent").on("click", function(e) {
          e.preventDefault();
          bootcmsEditor.codemirror.execCommand("indentMore");
        });
        $("#bootcms-editor-outdent").on("click", function(e) {
          e.preventDefault();
          bootcmsEditor.codemirror.execCommand("indentLess");
        });
        /* Line comment is not used yet */
        $("#bootcms-editor-comment").on("click", function(e) {
          e.preventDefault();
          const selection = cm.getSelection();
          if (!selection) {
            cm.execCommand("toggleComment");
            return; }
          const mode = cm.getModeAt(cm.getCursor("from"));
          let commentStart = "";
          let commentEnd = "";
          if (mode.name === "htmlmixed" || mode.name === "xml") {
            commentStart = "<!-- ";
            commentEnd = " -->";
          } else {
            commentStart = "/* ";
            commentEnd = " */"; }
          cm.replaceSelection(commentStart + selection + commentEnd);
        });

        const guide = $("#bootcms-editor-guide-popover");
        $("#bootcms-editor-guide").on("click", function(e) {
          e.preventDefault();
          guide.prop("hidden", !guide.prop("hidden"));
        });
        $("#bootcms-editor-guide-close").on("click", function() {
          guide.prop("hidden", true);
          cm.focus();
        });

        const toolbar = $("#bootcms-editor-toolbar");
        const toggle = $("#bootcms-editor-toolbar-toggle");
        toggle.on("click", function() {
          toolbar.prop("hidden", !toolbar.prop("hidden"));
        });
        $("#bootcms-editor-toolbar-close").on("click", function() {
          toolbar.prop("hidden", true);
        });
        cm.on("change", function() {
          const modal = $("#bootcms-large-editor-modal");
          const widget = modal.data("widget");
          if ( widget ) {
            const textarea = widget.find(".bootcms-widget-content");
            textarea.val(cm.getValue());
            textarea.trigger("change"); }
		});
	  });',
	  wp_json_encode( $settings )
	)
  );
}
add_action( 'admin_enqueue_scripts', function( $hook ) {
  if ( 'widgets.php' !== $hook ) {
        return;
  }
    bootcms_large_editor_assets();
} );
function bootcms_large_editor_style() {
  ?>
  <style>
	#bootcms-large-editor-modal {
	  resize: both;
	  overflow: auto;
	  transition: transform 0.5s ease;
	  position: fixed;
      width: 90%;
      height: 90%;
      top: 5%;
      left: 5%;
	  z-index: 999;
	  background: rgba(0,0,0,.6);
	}
	.bootcms-editor-window {
	  position: absolute;
	  top: 5px;
	  left: 5px;
	  width: calc(100% - 10px);
	  height: calc(100% - 10px);
	  background: #fff;
	}
	.bootcms-editor-header {
	  height: 40px;
	  padding: 25px;
	  display: flex;
	  align-items: center;
	  justify-content: space-between;
	  background: #f0f0f1;
	  border-bottom: 1px solid #ccc;
	  box-sizing: border-box;
	  cursor: all-scroll;
	}
	.bootcms-editor-header button {
	  cursor: pointer;
	}
	.bootcms-editor-footer {
	  height: 60px;
	  padding: 0 30px;
	  display: flex;
	  align-items: center;
	  justify-content: space-between;
	  border-bottom: 1px solid #ccc;
	  box-sizing: border-box;
	}
	.bootcms-modal-minimise,
	.bootcms-modal-maximise,
	.bootcms-editor-close {
	  border: 0;
	  background: none;
	  font-size: 24px;
	  cursor: pointer;
	}
	.bootcms-modal-close {
	  height: 25px;	
	}
	.bootcms-editor-content {
	  padding: 15px 30px 5px 30px;
	  height: calc(100% - 110px);
	  box-sizing: border-box;
	}
	#bootcms-large-editor {
	  width: 100%;
	  height: 100%;
	}
	.CodeMirror-gutter.CodeMirror-linenumbers {
	  width: 30px !important;	
	}		
	[class*="bootcms_large_editor-"] .widget-title::before,
	[class*="bootcms_large_editor-"] h3,
	[class*="bootcms_large_editor-"] div.widget-description {
	  color: maroon !important;	
	}
	.CodeMirror-wrap {
	  border: 1px solid lightgrey;	
	}
	.bootcms-editor-content .CodeMirror {
	  height: calc(100% - 40px) !important;
	}
	#bootcms-large-editor-modal.bootcms-modal-isminimised {
	  background: white;
	  border: 40px solid darkgray;
	  box-shadow: 105px 105px 105px 0px rgba(0, 0, 0, 0.1);
	  border-radius: 3px;
	  cursor: pointer;
	}
	#bootcms-large-editor-modal.bootcms-modal-isminimised::before {
	  content: "📝";
	  display: block;
	  font-size: 70cqh;
	  position: absolute;
	  left: 50%;
	  top: 50%;
	  transform: translate(-50%, -50%);
	}
	#bootcms-large-editor-modal::after {
	  content: "\00A0↘";
	  color: white;
	  background: red;
	  font-weight: bold;
	  position: absolute;
	  right: 5px;
	  bottom: 4px;
	  font-size: 15px;
	  line-height: 15px;
	  pointer-events: none;
	  border-top-left-radius: 3px;
	}
	#bootcms-modal-backdrop {
	  display: none;
	  position: fixed;
	  inset: 0;
	  background: rgba(0, 0, 0, 0.6);
	  z-index: 995;
	}
    #bootcms-editor-toolbar-container {
        display: grid;
        grid-template-columns: max-content minmax(0, 1fr);
        position: relative;
        width: fit-content;
        max-width: 100%;
        align-items: center;
        gap: 0;
        margin-bottom: 5px;
        border: 1px solid lightgray;
        border-radius: 3px;
    }
    #bootcms-editor-toolbar-toggle {
        flex: 0 0 27px;
        width: 27px;
        height: 27px;
        padding: 0 3px 3px 0;
        border: 1px solid lightgray;
        cursor: pointer;
    }
    #bootcms-editor-toolbar-toggle:hover {
        background: lightgray;
    }
    #bootcms-editor-toolbar {
        display: flex;
        flex-wrap: wrap;
        max-width: 100%;
        margin-left: 2em;
        align-items: center;
        flex: 1 1 auto;
        min-width: 0;
        gap: 5px;
        padding: 0;
    }
    #bootcms-editor-toolbar[hidden] {
        display: none;
    }
    #bootcms-editor-toolbar button {
        display: flex;
        color: gray;
        width: 24px;
        height: 24px;
        align-self: center;
        align-items: center;
        justify-content: center;
        padding: 0;
        background: none;
        border: 0;
        cursor: pointer;
    }
    #bootcms-editor-toolbar button:hover svg,
    #bootcms-editor-toolbar-close:hover {
        color: black;
        stroke: black;
        fill: black;
    }

    #bootcms-editor-toolbar-close {
        font-size: 24px;
        line-height: 24px;
        padding-bottom: 6px !important;
        margin-left: 2em;
    }
    .tb-separator {
        color: gray;
        font-weight: bold;
    }
    #bootcms-editor-toolbar {
        position: relative;
    }

    #bootcms-editor-find-popover {
        position: absolute;
        left: 0;
        bottom: 0;
        z-index: 1100;
        width: 260px;
        padding: 5px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
    }
    #bootcms-editor-find-popover:not([hidden]) {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    #bootcms-editor-find-input {
        width: 100%;
        box-sizing: border-box;
    }
    #bootcms-editor-replace-close,
    #bootcms-editor-find-close {
     font-size: 16px;
     font-weight: bold;
     padding: 4px 8px;
     margin-top: 5px;
     margin-left: auto;
     background:  LightPink;
     border: 0;
    }
    #bootcms-editor-find-prev,
    #bootcms-editor-find-next {
      font-size: 14px;
      font-weight: normal;
      padding: 4px 8px;
      margin-top: 5px;
      background:  Khaki;
      border: 0;
    }
    #bootcms-editor-find-prev:hover,
    #bootcms-editor-find-next:hover {
      background: color-mix(in srgb, black 10%, Khaki);
      cursor: pointer;
    }
    #bootcms-editor-find-close:hover {
      background: color-mix(in srgb, black 15%, LightPink);
      cursor: pointer;
    }
    .cm-word-match { background: #ffe066; color: #000; }

    #bootcms-editor-replace-popover {
      grid-template-columns: 1fr auto auto;
      gap: 8px;
      position: absolute;
      left: -25px;
      bottom: -6px;
      z-index: 1100;
      width: 320px;
      padding: 5px;
      background: #fff;
      border: 1px solid #ccc;
      border-radius: 4px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
    }
    #bootcms-editor-replace-popover:not([hidden]) {
      display: grid;
    }
    .replace-inputs,
    .replace-buttons {
      display: flex;
      flex-direction: column;
      gap: 6px;
      justify-content: center;
    }
    .replace-inputs input {
      width: 100%;
      box-sizing: border-box;
    }
    #bootcms-editor-replace-btn,
    #bootcms-editor-replace-next,
    #bootcms-editor-replace-all {
      padding: 4px 6px;
      background:  Khaki;
      border: 0;
    }
    #bootcms-editor-replace-close {
      padding: 4px ;
      margin-top: 0;
      background:  LightPink;
      border: 0;
      height: 100%;
    }
    #bootcms-editor-replace-close:hover {
      background: color-mix(in srgb, black 15%, LightPink);
      cursor: pointer;
    }
    #bootcms-editor-replace-btn:hover,
    #bootcms-editor-replace-next:hover,
    #bootcms-editor-replace-all:hover {
      background: color-mix(in srgb, black 10%, Khaki);
      cursor: pointer;
    }
    .cm-replace-current {
        background: Chocolate !important;
        color: white !important;
        border-radius: 2px;
        outline: 1px solid Chocolate;
    }
    .cm-replace-current::selection,
    .cm-replace-current *::selection {
        background: transparent !important;
    }
    .cm-replace-current::-moz-selection,
    .cm-replace-current *::-moz-selection {
        background: transparent !important;
    }
    .bootcms-match-quote,
    .CodeMirror-matchingbracket {
        background-color: gold;
        color: black !important;
    }
    .CodeMirror-matchingtag {
        background-color: LemonChiffon;
    }

    #bootcms-editor-guide-popover {
        position: absolute;
        top: 27px;
        left: calc(50% - 30px);
        transform: translate(-50%, 0);
        grid-template-columns: max-content max-content;
        gap: 5px;
        background: white;
        width: fit-content;
        height: fit-content;
        padding: 10px;
        align-items: start;
        border: 1px solid darkgray;
        border-radius: 8px;
        box-shadow: 0 4px 18px rgb(0 0 0 / 20%);
        z-index: 1200;
    }
    #bootcms-editor-guide-popover:not([hidden]) {
        display: grid;
    }
    #bootcms-editor-guide-popover > div {
        max-width: 330px;
    }
    #bootcms-editor-guide-close-div {
        margin: 0;
        padding: 0;
    }
    #bootcms-editor-guide-close {
        border: 0;
        background: transparent;
        font-size: 22px;
        line-height: 1;
        padding-bottom: 10px;
        cursor: pointer;
    }

  </style>
  <?php
}
add_action( 'admin_footer-widgets.php', 'bootcms_large_editor_style' );