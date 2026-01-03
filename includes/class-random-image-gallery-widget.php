<?php
/**
 * Random Image Gallery Widget Class
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Random_Image_Gallery_Widget extends WP_Widget {

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct(
            'random_image_gallery_widget',
            __('Random Image Gallery', 'random-image-gallery-widget'),
            array(
                'description' => __('Displays random thumbnail images from your media library', 'random-image-gallery-widget'),
                'classname' => 'random-image-gallery-widget',
            )
        );
    }

    /**
     * Front-end display of widget
     */
    public function widget($args, $instance) {
        echo $args['before_widget'];

        // Widget title
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        // Get settings
        $number_of_images = !empty($instance['number_of_images']) ? absint($instance['number_of_images']) : 6;
        $thumbnail_size = !empty($instance['thumbnail_size']) ? $instance['thumbnail_size'] : 'thumbnail';
        $columns = !empty($instance['columns']) ? absint($instance['columns']) : 3;
        $image_categories = !empty($instance['image_categories']) ? $instance['image_categories'] : array();

        // Get random images from media library
        $images = $this->get_random_images($number_of_images, $image_categories);

        if (!empty($images)) {
            echo '<div class="rigw-gallery rigw-columns-' . esc_attr($columns) . '">';

            foreach ($images as $image) {
                $image_url = wp_get_attachment_image_url($image->ID, $thumbnail_size);
                $image_alt = get_post_meta($image->ID, '_wp_attachment_image_alt', true);
                $full_image_url = wp_get_attachment_image_url($image->ID, 'full');

                echo '<div class="rigw-gallery-item">';
                echo '<a href="' . esc_url($full_image_url) . '" class="rigw-image-link" target="_blank">';
                echo '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($image_alt) . '" class="rigw-thumbnail" />';
                echo '</a>';
                echo '</div>';
            }

            echo '</div>';
        } else {
            echo '<p>' . __('No images found in media library.', 'random-image-gallery-widget') . '</p>';
        }

        echo $args['after_widget'];
    }

    /**
     * Get random images from WordPress media library
     */
    private function get_random_images($number = 6, $categories = array()) {
        $args = array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => $number,
            'orderby' => 'rand',
        );

        // Add category filter if categories are selected
        if (!empty($categories)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'image_category',
                    'field' => 'term_id',
                    'terms' => $categories,
                ),
            );
        }

        $query = new WP_Query($args);
        return $query->posts;
    }

    /**
     * Back-end widget form
     */
    public function form($instance) {
        // Default values
        $title = !empty($instance['title']) ? $instance['title'] : __('Random Gallery', 'random-image-gallery-widget');
        $number_of_images = !empty($instance['number_of_images']) ? absint($instance['number_of_images']) : 6;
        $thumbnail_size = !empty($instance['thumbnail_size']) ? $instance['thumbnail_size'] : 'thumbnail';
        $columns = !empty($instance['columns']) ? absint($instance['columns']) : 3;
        $image_categories = !empty($instance['image_categories']) ? $instance['image_categories'] : array();

        // Get all image categories
        $all_categories = get_terms(array(
            'taxonomy' => 'image_category',
            'hide_empty' => false,
        ));
        ?>

        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                <?php _e('Title:', 'random-image-gallery-widget'); ?>
            </label>
            <input class="widefat"
                   id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                   name="<?php echo esc_attr($this->get_field_name('title')); ?>"
                   type="text"
                   value="<?php echo esc_attr($title); ?>">
        </p>

        <p>
            <label for="<?php echo esc_attr($this->get_field_id('number_of_images')); ?>">
                <?php _e('Number of Images:', 'random-image-gallery-widget'); ?>
            </label>
            <input class="tiny-text"
                   id="<?php echo esc_attr($this->get_field_id('number_of_images')); ?>"
                   name="<?php echo esc_attr($this->get_field_name('number_of_images')); ?>"
                   type="number"
                   step="1"
                   min="1"
                   max="50"
                   value="<?php echo esc_attr($number_of_images); ?>"
                   size="3">
        </p>

        <p>
            <label for="<?php echo esc_attr($this->get_field_id('columns')); ?>">
                <?php _e('Columns:', 'random-image-gallery-widget'); ?>
            </label>
            <select class="widefat"
                    id="<?php echo esc_attr($this->get_field_id('columns')); ?>"
                    name="<?php echo esc_attr($this->get_field_name('columns')); ?>">
                <option value="1" <?php selected($columns, 1); ?>>1</option>
                <option value="2" <?php selected($columns, 2); ?>>2</option>
                <option value="3" <?php selected($columns, 3); ?>>3</option>
                <option value="4" <?php selected($columns, 4); ?>>4</option>
                <option value="5" <?php selected($columns, 5); ?>>5</option>
                <option value="6" <?php selected($columns, 6); ?>>6</option>
            </select>
        </p>

        <p>
            <label for="<?php echo esc_attr($this->get_field_id('thumbnail_size')); ?>">
                <?php _e('Thumbnail Size:', 'random-image-gallery-widget'); ?>
            </label>
            <select class="widefat"
                    id="<?php echo esc_attr($this->get_field_id('thumbnail_size')); ?>"
                    name="<?php echo esc_attr($this->get_field_name('thumbnail_size')); ?>">
                <option value="thumbnail" <?php selected($thumbnail_size, 'thumbnail'); ?>>
                    <?php _e('Thumbnail (150x150)', 'random-image-gallery-widget'); ?>
                </option>
                <option value="medium" <?php selected($thumbnail_size, 'medium'); ?>>
                    <?php _e('Medium', 'random-image-gallery-widget'); ?>
                </option>
                <option value="medium_large" <?php selected($thumbnail_size, 'medium_large'); ?>>
                    <?php _e('Medium Large', 'random-image-gallery-widget'); ?>
                </option>
                <option value="large" <?php selected($thumbnail_size, 'large'); ?>>
                    <?php _e('Large', 'random-image-gallery-widget'); ?>
                </option>
            </select>
        </p>

        <p>
            <label><?php _e('Image Categories:', 'random-image-gallery-widget'); ?></label><br>
            <?php if (!empty($all_categories) && !is_wp_error($all_categories)) : ?>
                <small><?php _e('Select categories to filter images (leave all unchecked for all images)', 'random-image-gallery-widget'); ?></small><br>
                <?php foreach ($all_categories as $category) : ?>
                    <label style="display: block; margin: 5px 0;">
                        <input type="checkbox"
                               name="<?php echo esc_attr($this->get_field_name('image_categories')); ?>[]"
                               value="<?php echo esc_attr($category->term_id); ?>"
                               <?php checked(in_array($category->term_id, $image_categories)); ?>>
                        <?php echo esc_html($category->name); ?>
                        <small>(<?php echo esc_html($category->count); ?>)</small>
                    </label>
                <?php endforeach; ?>
            <?php else : ?>
                <small>
                    <?php _e('No image categories found.', 'random-image-gallery-widget'); ?>
                    <a href="<?php echo admin_url('edit-tags.php?taxonomy=image_category&post_type=attachment'); ?>" target="_blank">
                        <?php _e('Create categories', 'random-image-gallery-widget'); ?>
                    </a>
                </small>
            <?php endif; ?>
        </p>

        <?php
    }

    /**
     * Sanitize widget form values as they are saved
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['number_of_images'] = (!empty($new_instance['number_of_images'])) ? absint($new_instance['number_of_images']) : 6;
        $instance['thumbnail_size'] = (!empty($new_instance['thumbnail_size'])) ? sanitize_text_field($new_instance['thumbnail_size']) : 'thumbnail';
        $instance['columns'] = (!empty($new_instance['columns'])) ? absint($new_instance['columns']) : 3;

        // Sanitize image categories
        $instance['image_categories'] = array();
        if (!empty($new_instance['image_categories']) && is_array($new_instance['image_categories'])) {
            $instance['image_categories'] = array_map('absint', $new_instance['image_categories']);
        }

        return $instance;
    }
}
