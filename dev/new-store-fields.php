<?php
/**
 * Plugin Name: Relaunch dev – new store fields
 * Description: The custom fields the redesigned (new) test store was built with. Loaded as a must-use plugin.
 */
add_action(
	'acf/include_fields',
	function () {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'      => 'group_bvd_product',
				'title'    => 'Product details',
				'fields'   => array(
					array( 'key' => 'field_bvd_width', 'name' => 'width_cm', 'label' => 'Width (cm)', 'type' => 'number' ),
					array( 'key' => 'field_bvd_height', 'name' => 'height_cm', 'label' => 'Height (cm)', 'type' => 'number' ),
					array(
						'key'     => 'field_bvd_allergens',
						'name'    => 'allergens',
						'label'   => 'Allergens',
						'type'    => 'checkbox',
						'choices' => array( 'gluten' => 'Gluten', 'egg' => 'Egg', 'milk' => 'Milk', 'nuts' => 'Nuts', 'sesame' => 'Sesame', 'soy' => 'Soy' ),
					),
					array( 'key' => 'field_bvd_shelf', 'name' => 'shelf_life_days', 'label' => 'Shelf life in days', 'type' => 'number' ),
					array( 'key' => 'field_bvd_seasonal', 'name' => 'seasonal', 'label' => 'Seasonal product', 'type' => 'true_false' ),
					array( 'key' => 'field_bvd_from', 'name' => 'available_from', 'label' => 'Available from', 'type' => 'date_picker', 'return_format' => 'Y-m-d' ),
					array( 'key' => 'field_bvd_tip', 'name' => 'baker_tip', 'label' => 'Baker\'s tip', 'type' => 'wysiwyg' ),
					array( 'key' => 'field_bvd_video', 'name' => 'video_url', 'label' => 'Video', 'type' => 'url' ),
					array( 'key' => 'field_bvd_delivery', 'name' => 'delivery_days', 'label' => 'Delivery days', 'type' => 'checkbox', 'choices' => array( 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' ) ),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'product' ) ) ),
			)
		);
	}
);
