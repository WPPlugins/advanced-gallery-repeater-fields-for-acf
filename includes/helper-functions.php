<?php
/**
 * Helper Functions
 *
 * Standalone helper functions and shortcodes for the plugin
 *
 * @package AGRFUXD_Gallery_Repeater_Addon
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Gallery Shortcode
 *
 * Usage: [agrfuxd_gallery field="field_name" post_id="123"]
 *
 * @param array $atts Shortcode attributes
 * @return string Gallery HTML output
 */
function agrfuxd_gallery_shortcode($atts) {
    $atts = shortcode_atts(array(
        'field' => '',
        'post_id' => null,
    ), $atts);

    if (empty($atts['field'])) {
        return '';
    }

    // Get post ID with multiple fallbacks for Elementor compatibility
    $post_id = null;
    if (!empty($atts['post_id'])) {
        $post_id = intval($atts['post_id']);
    } elseif (get_the_ID()) {
        $post_id = get_the_ID();
    } elseif (isset($GLOBALS['post'])) {
        $post_id = $GLOBALS['post']->ID;
    } elseif (is_singular()) {
        global $wp_query;
        $post_id = $wp_query->get_queried_object_id();
    }

    if (!$post_id) {
        return '<!-- ACF Gallery: No post ID found -->';
    }

    return agrfuxd_render_enhanced_gallery($atts['field'], $post_id);
}
add_shortcode('agrfuxd_gallery', 'agrfuxd_gallery_shortcode');

/**
 * Note: Repeater fields should be used with ACF's standard have_rows() and the_row() functions
 * No separate shortcode is needed for repeater fields.
 */
