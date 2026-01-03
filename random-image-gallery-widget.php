<?php
/**
 * Plugin Name: Random Image Gallery Widget
 * Plugin URI: https://connectcomputers.com.au
 * Description: A widget that displays a random selection of thumbnail images from your WordPress media library.
 * Version: 1.0.3
 * Author: Connect Computer Services
 * Author URI: https://connectcomputers.com.au
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: random-image-gallery-widget
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('RIGW_VERSION', '1.0.3');
define('RIGW_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('RIGW_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include the widget class
require_once RIGW_PLUGIN_DIR . 'includes/class-random-image-gallery-widget.php';

// Include the bulk category manager
require_once RIGW_PLUGIN_DIR . 'includes/class-bulk-category-manager.php';

// Register image category taxonomy
function rigw_register_image_taxonomy() {
    $labels = array(
        'name' => __('Image Categories', 'random-image-gallery-widget'),
        'singular_name' => __('Image Category', 'random-image-gallery-widget'),
        'menu_name' => __('Image Categories', 'random-image-gallery-widget'),
        'all_items' => __('All Image Categories', 'random-image-gallery-widget'),
        'edit_item' => __('Edit Image Category', 'random-image-gallery-widget'),
        'view_item' => __('View Image Category', 'random-image-gallery-widget'),
        'update_item' => __('Update Image Category', 'random-image-gallery-widget'),
        'add_new_item' => __('Add New Image Category', 'random-image-gallery-widget'),
        'new_item_name' => __('New Image Category Name', 'random-image-gallery-widget'),
        'search_items' => __('Search Image Categories', 'random-image-gallery-widget'),
    );

    $args = array(
        'labels' => $labels,
        'hierarchical' => true,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'image-category'),
        'show_in_rest' => true,
    );

    register_taxonomy('image_category', 'attachment', $args);
}
add_action('init', 'rigw_register_image_taxonomy');

// Register the widget
function rigw_register_widget() {
    register_widget('Random_Image_Gallery_Widget');
}
add_action('widgets_init', 'rigw_register_widget');

// Initialize bulk category manager (after taxonomy is registered)
function rigw_init_bulk_manager() {
    if (is_admin()) {
        new RIGW_Bulk_Category_Manager();
    }
}
add_action('admin_menu', 'rigw_init_bulk_manager', 5);

// Disable update checks for this custom plugin
function rigw_disable_plugin_updates($value) {
    if (isset($value->response)) {
        $plugin_file = plugin_basename(__FILE__);
        if (isset($value->response[$plugin_file])) {
            unset($value->response[$plugin_file]);
        }
    }
    return $value;
}
add_filter('site_transient_update_plugins', 'rigw_disable_plugin_updates');
add_filter('pre_site_transient_update_plugins', 'rigw_disable_plugin_updates');

// Enqueue styles
function rigw_enqueue_styles() {
    wp_enqueue_style(
        'random-image-gallery-widget',
        RIGW_PLUGIN_URL . 'assets/css/style.css',
        array(),
        RIGW_VERSION
    );
}
add_action('wp_enqueue_scripts', 'rigw_enqueue_styles');
