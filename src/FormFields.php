<?php


namespace PGMB;


class FormFields {
	public static $fields = [
		'mbp_attachment_type'   => 'PHOTO',
		'mbp_topic_type'        => 'STANDARD',
		'mbp_alert_type'        => 'COVID_19',
		'mbp_post_attachment'   => '',
		'mbp_post_text'         => 'New post: %post_title% - %post_content%',
		'mbp_event_all_day'     => false,
		'mbp_event_title'       => '',
		'mbp_event_start_date'  => '',
		'mbp_event_end_date'    => '',
		'mbp_offer_title'       => '',
		'mbp_offer_coupon'      => '',
		'mbp_offer_redeemlink'  => '',
		'mbp_offer_terms'       => '',
		'mbp_button'            => true,
		'mbp_button_type'       => false,
		'mbp_button_url'        => '%post_permalink%',
		'mbp_schedule'          => false,
		'mbp_scheduled_date'    => '',
		'mbp_cron_schedule'     => '0 12 * * 1',
		'mbp_repost'            => false,
		'mbp_repost_stop_after' => 'executions',
		'mbp_repost_stop_date'  => '',
		'mbp_reposts'           => 1,
		'mbp_selected_location' => [],
		'mbp_content_image'     => false,
		'mbp_featured_image'    => true,
		'mbp_link_parsing_mode' => 'inline',
	];

	public static function default_autopost_fields(){
		$fields = self::$fields;
		if(mbp_fs()->is__premium_only()){
			$fields = array_merge($fields, [
				'mbp_product_description'  => '%wc_product_description%',
				'mbp_product_name'         => '%wc_product_name%',
				'mbp_product_minprice'      => '%wc_product_regular_price%',
				'mbp_product_maxprice'      => '%wc_variation_max_current_price%',
				'mbp_product_category'      => 'parent',
			]);
		}
		return $fields;
	}

	public static function default_post_fields(){
		//placeholder for future development
		$fields = self::$fields;
		$fields['mbp_post_text'] = '';
		return $fields;
	}

	public static function default_fields__premium_only($defaultLocations = []){
		$fields = self::default_post_fields();
		$fields['mbp_selected_location'] = $defaultLocations;
		$fields['mbp_product_name'] = '';
		$fields['mbp_product_minprice'] = '';
		$fields['mbp_product_maxprice'] = '';
		$fields['mbp_product_pricerange'] = false;
		$fields['mbp_product_description'] = '';
		$fields['mbp_product_category'] = 'custom';
		$fields['mbp_product_cat_custom'] = '';

		return $fields;
	}

	public static function default_autopost_fields_locations__premium_only($default_locations = []){
		$fields = self::default_autopost_fields();
		$fields['mbp_selected_location'] = $default_locations;
		return $fields;
	}

	/**
	 * Return the fields array with all checkboxes disabled,
	 * for storing checkbox state with default featured image
	 * checkbox turned off.
	 *
	 * @return array
	 */
	public static function empty_post_fields(){
		$fields = self::default_autopost_fields();
		$fields['mbp_featured_image'] = false;
		return $fields;
	}
}
