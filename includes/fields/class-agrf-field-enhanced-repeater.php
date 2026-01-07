<?php
/**
 * Enhanced Repeater Field Type
 *
 * Custom ACF field type that extends repeater with layout options
 *
 * @package AGRFUXD_Gallery_Repeater_Addon
 */

if (!defined('ABSPATH')) {
    exit;
}

class AGRFUXD_Field_Enhanced_Repeater extends acf_field {

    /**
     * ACF checks this to determine if field supports sub-fields in the field group editor
     */
    public $supports = array('sub_fields' => true);

    /**
     * Initialize the field type
     */
    public function initialize() {
        $this->name = 'enhanced_repeater';
        $this->label = __('Enhanced Repeater', 'advanced-gallery-repeater-fields-for-acf');
        $this->category = 'layout';
        $this->description = __('Add rows of repeating fields. Works with ACF Free!', 'advanced-gallery-repeater-fields-for-acf');

        // Localization
        $this->l10n = array(
            'min' => __('Minimum rows reached ({min} rows)', 'advanced-gallery-repeater-fields-for-acf'),
            'max' => __('Maximum rows reached ({max} rows)', 'advanced-gallery-repeater-fields-for-acf'),
        );

        // Default field values
        $this->defaults = array(
            'sub_fields' => array(),
            'min' => 0,
            'max' => 0,
            'layout' => 'table',
            'button_label' => __('Add Row', 'advanced-gallery-repeater-fields-for-acf'),
        );
    }

    /**
     * Enqueue scripts for field group admin
     * This ensures ACF's field group JavaScript recognizes our field supports sub-fields
     */
    public function field_group_admin_enqueue_scripts() {
        // Ensure ACF's field group script is loaded
        wp_enqueue_script('acf-field-group');

        // Tell ACF's JavaScript that this field supports sub-fields
        $inline_script = "
        (function($) {
            if (typeof acf !== 'undefined' && acf.getFieldType) {
                var fieldType = acf.getFieldType('enhanced_repeater');
                if (fieldType) {
                    fieldType.supports = fieldType.supports || {};
                    fieldType.supports.sub_fields = true;
                }
            }
        })(jQuery);
        ";

        wp_add_inline_script('acf-field-group', $inline_script);
    }

    /**
     * Enqueue scripts and styles
     * Ensure ACF's repeater functionality is available
     */
    public function input_admin_enqueue_scripts() {
        // Enqueue ACF's core scripts
        wp_enqueue_script('acf-input');
        wp_enqueue_style('acf-input');

        // Enqueue jQuery UI for drag and drop
        wp_enqueue_script('jquery-ui-sortable');

        // Enqueue our custom repeater JavaScript
        wp_enqueue_script(
            'agrfuxd-repeater-field',
            AGRFUXD_PLUGIN_URL . 'assets/js/repeater-field.js',
            array('jquery', 'jquery-ui-sortable', 'acf-input'),
            AGRFUXD_VERSION,
            true
        );

        // Enqueue repeater CSS for styling
        wp_enqueue_style(
            'agrfuxd-repeater-field',
            AGRFUXD_PLUGIN_URL . 'assets/css/repeater-field.css',
            array('acf-input'),
            AGRFUXD_VERSION
        );
    }

    /**
     * Render field settings in ACF admin
     * This is the KEY method that shows the Sub Fields UI!
     */
    public function render_field_settings($field) {
        // Sub Fields section - CRITICAL: This shows the "+ Add Field" UI
        $args = array(
            'fields' => $field['sub_fields'],
            'parent' => $field['ID'],
        );
        ?>
        <div class="acf-field acf-field-setting-sub_fields" data-setting="repeater" data-name="sub_fields">
            <div class="acf-label">
                <label><?php esc_html_e('Sub Fields', 'advanced-gallery-repeater-fields-for-acf'); ?></label>
                <p class="description"></p>
            </div>
            <div class="acf-input acf-input-sub">
                <?php
                acf_get_view('acf-field-group/fields', $args);
                ?>
            </div>
        </div>
        <?php

        // Layout
        acf_render_field_setting($field, array(
            'label' => __('Layout', 'advanced-gallery-repeater-fields-for-acf'),
            'instructions' => '',
            'type' => 'radio',
            'name' => 'layout',
            'layout' => 'horizontal',
            'choices' => array(
                'table' => __('Table', 'advanced-gallery-repeater-fields-for-acf'),
                'block' => __('Block', 'advanced-gallery-repeater-fields-for-acf'),
                'row' => __('Row', 'advanced-gallery-repeater-fields-for-acf'),
            ),
        ));

        // Minimum Rows
        acf_render_field_setting($field, array(
            'label' => __('Minimum Rows', 'advanced-gallery-repeater-fields-for-acf'),
            'instructions' => '',
            'type' => 'number',
            'name' => 'min',
            'placeholder' => '0',
        ));

        // Maximum Rows
        acf_render_field_setting($field, array(
            'label' => __('Maximum Rows', 'advanced-gallery-repeater-fields-for-acf'),
            'instructions' => '',
            'type' => 'number',
            'name' => 'max',
            'placeholder' => '0',
        ));

        // Button Label
        acf_render_field_setting($field, array(
            'label' => __('Button Label', 'advanced-gallery-repeater-fields-for-acf'),
            'instructions' => '',
            'type' => 'text',
            'name' => 'button_label',
            'placeholder' => __('Add Row', 'advanced-gallery-repeater-fields-for-acf'),
        ));
    }


    /**
     * Prepare field for input
     */
    public function prepare_field($field) {
        // Ensure field key exists
        if (empty($field['key'])) {
            return $field;
        }

        // Ensure value is loaded
        if (!isset($field['value'])) {
            $field['value'] = array();
        }

        return $field;
    }

    /**
     * Render the field input in admin
     */
    public function render_field($field) {
        // Get sub fields (let ACF handle loading)
        $sub_fields = acf_get_fields($field);

        // Check for sub-fields
        if (empty($sub_fields)) {
            echo '<p style="padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107;">';
            esc_html_e('Please add sub-fields to this repeater by clicking "+ Add Field" below this field in the field group editor.', 'advanced-gallery-repeater-fields-for-acf');
            echo '</p>';
            return;
        }

        // Get value
        $value = $field['value'];
        if (!is_array($value)) {
            $value = array();
        }

        // Apply min rows
        if ($field['min'] && count($value) < $field['min']) {
            for ($i = count($value); $i < $field['min']; $i++) {
                $value[] = array();
            }
        }

        // Setup vars
        $layout = $field['layout'];
        $button_label = $field['button_label'];

        // Wrapper attributes
        $div = array(
            'class' => 'acf-repeater',
            'data-min' => $field['min'],
            'data-max' => $field['max'],
        );
        ?>
        <div <?php echo acf_esc_attrs($div); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- acf_esc_attrs is a safe escaping function ?> data-type="repeater">
            <table class="acf-table <?php echo esc_attr($layout === 'table' ? '-clear' : ''); ?>">

                <?php if ($layout === 'table') : ?>
                <thead>
                    <tr>
                        <th class="acf-row-handle"></th>
                        <?php foreach ($sub_fields as $sub_field) :
                            $atts = array(
                                'class' => 'acf-th',
                                'data-name' => $sub_field['_name'],
                                'data-type' => $sub_field['type'],
                                'data-key' => $sub_field['key'],
                            );
                            if ($sub_field['required']) {
                                $atts['data-required'] = '1';
                            }
                        ?>
                        <th <?php echo acf_esc_attrs($atts); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- acf_esc_attrs is a safe escaping function ?>>
                            <?php acf_render_field_label($sub_field); ?>
                            <?php if (isset($sub_field['instructions'])) : ?>
                                <p class="description"><?php echo esc_html($sub_field['instructions']); ?></p>
                            <?php endif; ?>
                        </th>
                        <?php endforeach; ?>
                        <th class="acf-row-handle"></th>
                    </tr>
                </thead>
                <?php endif; ?>

                <tbody>
                    <?php if ($value) : ?>
                        <?php foreach ($value as $i => $row) : ?>
                            <?php $this->render_row($field, $sub_fields, $i, $row); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="acf-actions">
                <a href="#" class="acf-button button button-primary" data-event="add-row"><?php echo esc_html($button_label); ?></a>
            </div>

            <script type="text/html" class="tmpl-row">
                <?php $this->render_row($field, $sub_fields, 'acfcloneindex', array()); ?>
            </script>
        </div>
        <?php
    }

    /**
     * Render a single repeater row
     */
    protected function render_row($field, $sub_fields, $i, $value) {
        $attrs = array(
            'class' => 'acf-row',
            'data-id' => $i,
        );

        if ($field['layout'] === 'row') {
            $attrs['class'] .= ' acf-row-layout-row';
        } elseif ($field['layout'] === 'block') {
            $attrs['class'] .= ' acf-row-layout-block';
        }
        ?>
        <tr <?php echo acf_esc_attrs($attrs); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- acf_esc_attrs is a safe escaping function ?>>
            <td class="acf-row-handle order" title="<?php esc_attr_e('Drag to reorder', 'advanced-gallery-repeater-fields-for-acf'); ?>">
                <a class="acf-icon -collapse" href="#" title="<?php esc_attr_e('Click to toggle', 'advanced-gallery-repeater-fields-for-acf'); ?>"></a>
            </td>

            <?php foreach ($sub_fields as $sub_field) :
                // Use cleaner prefix approach (like ACF Pro does)
                $sub_field['prefix'] = $field['name'] . '[' . $i . ']';
                $sub_field['value'] = isset($value[$sub_field['key']]) ? $value[$sub_field['key']] : (isset($value[$sub_field['_name']]) ? $value[$sub_field['_name']] : '');

                // Render field
                acf_render_field_wrap($sub_field, 'td');
            endforeach; ?>

            <td class="acf-row-handle remove">
                <a class="acf-icon -minus small" href="#" data-event="remove-row" title="<?php esc_attr_e('Remove row', 'advanced-gallery-repeater-fields-for-acf'); ?>"></a>
                <a class="acf-icon -plus small" href="#" data-event="duplicate-row" title="<?php esc_attr_e('Duplicate row', 'advanced-gallery-repeater-fields-for-acf'); ?>"></a>
            </td>
        </tr>
        <?php
    }

    /**
     * Format value for frontend
     */
    public function format_value($value, $post_id, $field) {
        // Return empty array if no value
        if (empty($value) || !is_array($value)) {
            return array();
        }

        // Let ACF handle sub-field formatting
        return $value;
    }

    /**
     * Validate value
     */
    public function validate_value($valid, $value, $field, $input) {
        // Check min/max rows
        if (!is_array($value)) {
            $value = array();
        }

        $count = count($value);

        if ($field['min'] && $count < $field['min']) {
            /* translators: %d: minimum number of rows */
            $valid = sprintf(__('Minimum rows reached (%d rows)', 'advanced-gallery-repeater-fields-for-acf'), $field['min']);
            return $valid;
        }

        if ($field['max'] && $count > $field['max']) {
            /* translators: %d: maximum number of rows */
            $valid = sprintf(__('Maximum rows exceeded (%d rows)', 'advanced-gallery-repeater-fields-for-acf'), $field['max']);
            return $valid;
        }

        return $valid;
    }

    /**
     * Update value before saving
     *
     * SIMPLIFIED: Let ACF handle the storage instead of doing it manually
     */
    public function update_value($value, $post_id, $field) {
        // Return null if empty
        if (empty($value) || !is_array($value)) {
            return null;
        }

        // Remove completely empty rows (optional - keeps data clean)
        $value = array_filter($value, function($row) {
            if (!is_array($row)) {
                return false;
            }
            // Check if row has any non-empty values
            foreach ($row as $val) {
                if (!empty($val) || $val === '0' || $val === 0) {
                    return true;
                }
            }
            return false;
        });

        // Reset array indexes to 0, 1, 2... (required for ACF)
        $value = array_values($value);

        return $value;
    }
}
