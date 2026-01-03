<?php
/**
 * Bulk Category Manager Class
 * Handles bulk assignment of image categories to media library images
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class RIGW_Bulk_Category_Manager {

    /**
     * Constructor
     */
    public function __construct() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Add bulk actions to media library
        add_filter('bulk_actions-upload', array($this, 'add_bulk_actions'));
        add_filter('handle_bulk_actions-upload', array($this, 'handle_bulk_actions'), 10, 3);

        // Add admin notices
        add_action('admin_notices', array($this, 'bulk_action_admin_notice'));
    }

    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_media_page(
            __('Bulk Add Image Categories', 'random-image-gallery-widget'),
            __('Bulk Add Categories', 'random-image-gallery-widget'),
            'upload_files',
            'rigw-bulk-categories',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Render the bulk category assignment page
     */
    public function render_admin_page() {
        // Check user capabilities
        if (!current_user_can('upload_files')) {
            wp_die(__('You do not have permission to access this page.', 'random-image-gallery-widget'));
        }

        // Handle form submission
        if (isset($_POST['rigw_bulk_assign_nonce']) && wp_verify_nonce($_POST['rigw_bulk_assign_nonce'], 'rigw_bulk_assign')) {
            $this->process_bulk_assignment();
        }

        // Get all image categories
        $categories = get_terms(array(
            'taxonomy' => 'image_category',
            'hide_empty' => false,
        ));

        ?>
        <div class="wrap">
            <h1><?php _e('Bulk Add Image Categories', 'random-image-gallery-widget'); ?></h1>

            <div class="card" style="max-width: 800px;">
                <h2><?php _e('Assign Categories to Multiple Images', 'random-image-gallery-widget'); ?></h2>

                <form method="post" id="rigw-bulk-category-form">
                    <?php wp_nonce_field('rigw_bulk_assign', 'rigw_bulk_assign_nonce'); ?>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label><?php _e('Select Images', 'random-image-gallery-widget'); ?></label>
                            </th>
                            <td>
                                <p class="description">
                                    <?php _e('Choose one of the following methods to select images:', 'random-image-gallery-widget'); ?>
                                </p>

                                <p>
                                    <label>
                                        <input type="radio" name="selection_method" value="all" checked>
                                        <strong><?php _e('All images in media library', 'random-image-gallery-widget'); ?></strong>
                                    </label>
                                </p>

                                <p>
                                    <label>
                                        <input type="radio" name="selection_method" value="recent">
                                        <strong><?php _e('Recent uploads', 'random-image-gallery-widget'); ?></strong>
                                    </label>
                                    <br>
                                    <label style="margin-left: 25px;">
                                        <?php _e('Last', 'random-image-gallery-widget'); ?>
                                        <input type="number" name="recent_count" value="10" min="1" max="500" style="width: 80px;">
                                        <?php _e('images', 'random-image-gallery-widget'); ?>
                                    </label>
                                </p>

                                <p>
                                    <label>
                                        <input type="radio" name="selection_method" value="ids">
                                        <strong><?php _e('Specific image IDs', 'random-image-gallery-widget'); ?></strong>
                                    </label>
                                    <br>
                                    <textarea name="image_ids" rows="3" class="large-text"
                                              placeholder="<?php esc_attr_e('Enter image IDs separated by commas (e.g., 123, 456, 789)', 'random-image-gallery-widget'); ?>"
                                              style="margin-left: 25px; margin-top: 5px;"></textarea>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label><?php _e('Categories to Add', 'random-image-gallery-widget'); ?></label>
                            </th>
                            <td>
                                <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                                    <fieldset style="border: none; padding: 0;">
                                        <?php foreach ($categories as $category) : ?>
                                            <label style="display: block; margin: 8px 0; cursor: pointer;">
                                                <input type="checkbox"
                                                       name="categories[]"
                                                       value="<?php echo esc_attr($category->term_id); ?>"
                                                       style="width: 16px !important; height: 16px !important; margin-right: 8px !important; vertical-align: middle !important; display: inline-block !important; opacity: 1 !important; visibility: visible !important; position: relative !important;">
                                                <span style="vertical-align: middle;"><?php echo esc_html($category->name); ?></span>
                                                <small class="description" style="vertical-align: middle;">(<?php echo esc_html($category->count); ?> images)</small>
                                            </label>
                                        <?php endforeach; ?>
                                    </fieldset>
                                    <p class="description">
                                        <?php _e('Select one or more categories to add to the selected images.', 'random-image-gallery-widget'); ?>
                                    </p>
                                <?php else : ?>
                                    <p>
                                        <?php _e('No image categories found.', 'random-image-gallery-widget'); ?>
                                        <a href="<?php echo admin_url('edit-tags.php?taxonomy=image_category&post_type=attachment'); ?>">
                                            <?php _e('Create categories first', 'random-image-gallery-widget'); ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label><?php _e('Action', 'random-image-gallery-widget'); ?></label>
                            </th>
                            <td>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="radio" name="action_type" value="add" checked>
                                    <strong><?php _e('Add categories', 'random-image-gallery-widget'); ?></strong>
                                    <span class="description"><?php _e('(add selected categories to images)', 'random-image-gallery-widget'); ?></span>
                                </label>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="radio" name="action_type" value="remove">
                                    <strong><?php _e('Remove categories', 'random-image-gallery-widget'); ?></strong>
                                    <span class="description"><?php _e('(remove selected categories from images)', 'random-image-gallery-widget'); ?></span>
                                </label>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="radio" name="action_type" value="replace">
                                    <strong><?php _e('Replace all categories', 'random-image-gallery-widget'); ?></strong>
                                    <span class="description"><?php _e('(remove all existing categories and set only selected ones)', 'random-image-gallery-widget'); ?></span>
                                </label>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button(__('Assign Categories', 'random-image-gallery-widget'), 'primary', 'submit', false); ?>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Process bulk category assignment
     */
    private function process_bulk_assignment() {
        // Verify nonce
        if (!isset($_POST['rigw_bulk_assign_nonce']) || !wp_verify_nonce($_POST['rigw_bulk_assign_nonce'], 'rigw_bulk_assign')) {
            wp_die(__('Security check failed', 'random-image-gallery-widget'));
        }

        // Check user capabilities
        if (!current_user_can('upload_files')) {
            wp_die(__('You do not have permission to perform this action', 'random-image-gallery-widget'));
        }

        // Get selected categories
        $categories = isset($_POST['categories']) && is_array($_POST['categories'])
            ? array_map('intval', $_POST['categories'])
            : array();

        if (empty($categories)) {
            add_settings_error('rigw_bulk_categories', 'no-categories', __('Please select at least one category.', 'random-image-gallery-widget'), 'error');
            return;
        }

        // Get images based on selection method
        $image_ids = array();
        $selection_method = isset($_POST['selection_method']) ? sanitize_text_field($_POST['selection_method']) : 'all';

        switch ($selection_method) {
            case 'all':
                $images = get_posts(array(
                    'post_type' => 'attachment',
                    'post_mime_type' => 'image',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                ));
                $image_ids = $images;
                break;

            case 'recent':
                $recent_count = isset($_POST['recent_count']) ? absint($_POST['recent_count']) : 10;
                $images = get_posts(array(
                    'post_type' => 'attachment',
                    'post_mime_type' => 'image',
                    'posts_per_page' => $recent_count,
                    'orderby' => 'date',
                    'order' => 'DESC',
                    'fields' => 'ids',
                ));
                $image_ids = $images;
                break;

            case 'ids':
                $ids_input = isset($_POST['image_ids']) ? sanitize_text_field($_POST['image_ids']) : '';
                if (!empty($ids_input)) {
                    $image_ids = array_map('intval', array_filter(explode(',', $ids_input)));
                }
                break;
        }

        if (empty($image_ids)) {
            add_settings_error('rigw_bulk_categories', 'no-images', __('No images found to process.', 'random-image-gallery-widget'), 'error');
            return;
        }

        // Get action type
        $action_type = isset($_POST['action_type']) ? sanitize_text_field($_POST['action_type']) : 'add';

        // Process each image
        $success_count = 0;
        foreach ($image_ids as $image_id) {
            // Verify this is actually an image attachment
            if (get_post_type($image_id) !== 'attachment' || !wp_attachment_is_image($image_id)) {
                continue;
            }

            if ($action_type === 'replace') {
                // Replace: set terms (removes all existing and sets new ones)
                wp_set_object_terms($image_id, $categories, 'image_category', false);
            } elseif ($action_type === 'remove') {
                // Remove: remove selected categories from the image
                wp_remove_object_terms($image_id, $categories, 'image_category');
            } else {
                // Add: append terms (keeps existing)
                wp_set_object_terms($image_id, $categories, 'image_category', true);
            }

            $success_count++;
        }

        // Show success message
        add_settings_error(
            'rigw_bulk_categories',
            'success',
            sprintf(
                _n(
                    '%d image has been updated with the selected categories.',
                    '%d images have been updated with the selected categories.',
                    $success_count,
                    'random-image-gallery-widget'
                ),
                $success_count
            ),
            'success'
        );
    }

    /**
     * Add bulk actions to media library
     */
    public function add_bulk_actions($bulk_actions) {
        $bulk_actions['rigw_add_categories'] = __('Add Image Categories', 'random-image-gallery-widget');
        $bulk_actions['rigw_remove_categories'] = __('Remove Image Categories', 'random-image-gallery-widget');
        return $bulk_actions;
    }

    /**
     * Handle bulk actions in media library
     */
    public function handle_bulk_actions($redirect_to, $action, $post_ids) {
        if ($action !== 'rigw_add_categories' && $action !== 'rigw_remove_categories') {
            return $redirect_to;
        }

        // Check user capabilities
        if (!current_user_can('upload_files')) {
            return $redirect_to;
        }

        // Store selected IDs and action type in transient
        set_transient('rigw_bulk_selected_ids', $post_ids, 60);
        set_transient('rigw_bulk_action_type', $action === 'rigw_remove_categories' ? 'remove' : 'add', 60);

        // Redirect to bulk category page
        $redirect_to = add_query_arg(
            array(
                'page' => 'rigw-bulk-categories',
                'from_media' => '1',
            ),
            admin_url('upload.php')
        );

        return $redirect_to;
    }

    /**
     * Display admin notices
     */
    public function bulk_action_admin_notice() {
        settings_errors('rigw_bulk_categories');

        // If coming from media library, show info about selected images
        if (isset($_GET['from_media']) && $_GET['from_media'] === '1') {
            $selected_ids = get_transient('rigw_bulk_selected_ids');
            $action_type = get_transient('rigw_bulk_action_type');
            if ($selected_ids && is_array($selected_ids)) {
                $action_label = ($action_type === 'remove') ? 'remove categories' : 'add categories';
                ?>
                <div class="notice notice-info">
                    <p>
                        <?php
                        printf(
                            _n(
                                'You have selected %d image. Use the form below to %s.',
                                'You have selected %d images. Use the form below to %s.',
                                count($selected_ids),
                                'random-image-gallery-widget'
                            ),
                            count($selected_ids),
                            $action_label
                        );
                        ?>
                    </p>
                </div>
                <script>
                    // Pre-fill the form with selected IDs and action type
                    document.addEventListener('DOMContentLoaded', function() {
                        var idsField = document.querySelector('textarea[name="image_ids"]');
                        var idsRadio = document.querySelector('input[name="selection_method"][value="ids"]');
                        if (idsField && idsRadio) {
                            idsField.value = '<?php echo implode(', ', array_map('intval', $selected_ids)); ?>';
                            idsRadio.checked = true;
                        }

                        // Pre-select action type
                        var actionRadio = document.querySelector('input[name="action_type"][value="<?php echo esc_js($action_type ? $action_type : 'add'); ?>"]');
                        if (actionRadio) {
                            actionRadio.checked = true;
                        }
                    });
                </script>
                <?php
                delete_transient('rigw_bulk_selected_ids');
                delete_transient('rigw_bulk_action_type');
            }
        }
    }
}
