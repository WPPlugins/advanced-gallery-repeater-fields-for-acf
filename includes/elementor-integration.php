<?php
/**
 * Elementor Integration
 *
 * Adds support for Enhanced Gallery and Enhanced Repeater fields in Elementor
 *
 * @package AGRFUXD_Gallery_Repeater_Addon
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tell Elementor that enhanced_gallery should be treated as a gallery field
 */
add_filter('elementor/acf/field_groups', function($field_groups) {
    if (is_array($field_groups)) {
        foreach ($field_groups as &$group) {
            if (isset($group['fields']) && is_array($group['fields'])) {
                foreach ($group['fields'] as &$field) {
                    if (isset($field['type']) && $field['type'] === 'enhanced_gallery') {
                        // Tell Elementor this is a gallery field
                        $field['elementor_type'] = 'gallery';
                    }
                    if (isset($field['type']) && $field['type'] === 'enhanced_repeater') {
                        // Tell Elementor this is a repeater field
                        $field['elementor_type'] = 'repeater';
                    }
                }
            }
        }
    }
    return $field_groups;
}, 10, 1);

/**
 * Map field types for Elementor widgets
 */
add_filter('elementor/widgets/acf/fields', function($fields) {
    if (!is_array($fields)) {
        $fields = array();
    }

    // Add our field types with proper categorization
    $fields['enhanced_gallery'] = array(
        'type' => 'gallery',
        'widget' => 'gallery',
    );

    $fields['enhanced_repeater'] = array(
        'type' => 'repeater',
        'widget' => 'repeater',
    );

    return $fields;
}, 10, 1);
