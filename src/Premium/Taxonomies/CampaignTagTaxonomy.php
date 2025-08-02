<?php

namespace PGMB\Premium\Taxonomies;

use PGMB\Premium\PostTypes\PostCampaign;

class CampaignTagTaxonomy implements TaxonomyInterface {

	public function get_args(): array {
		$labels = [
			'name' => __('Campaign tags', 'post-to-google-my-business'),
			'singular_name' => __('Campaign tag', 'post-to-google-my-business'),
			'menu_name' => __('Campaign tags', 'post-to-google-my-business'),
			'all_items' => __('All campaign tags', 'post-to-google-my-business'),
			'parent_item' => __('Parent campaign tags', 'post-to-google-my-business'),
			'parent_item_colon' => __('Parent campaign tags:', 'post-to-google-my-business'),
			'new_item_name' => __('New Campaign tags name', 'post-to-google-my-business'),
			'add_new_item' => __('Add new campaign tag', 'post-to-google-my-business'),
			'edit_item' => __('Edit campaign tag', 'post-to-google-my-business'),
			'update_item' => __('Update campaign tag', 'post-to-google-my-business'),
			'view_item' => __('View campaign tag', 'post-to-google-my-business'),
			'separate_items_with_commas' => __('Separate campaign tags with commas', 'post-to-google-my-business'),
			'add_or_remove_items' => __('Add or remove campaign tags', 'post-to-google-my-business'),
			'choose_from_most_used' => __('Choose from the most used', 'post-to-google-my-business'),
			'popular_items' => __('Popular campaign tags', 'post-to-google-my-business'),
			'search_items' => __('Search campaign tags', 'post-to-google-my-business'),
			'not_found' => __('Not Found', 'post-to-google-my-business'),
			'no_terms' => __('No campaign tags', 'post-to-google-my-business'),
			'items_list' => __('Campaign tag list', 'post-to-google-my-business'),
			'items_list_navigation' => __('Campaign tag list navigation', 'post-to-google-my-business'),
		];

		return [
			'labels' => $labels,
			'hierarchical' => false,
			'public' => false,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => true,
		];
	}

	public function get_taxonomy_key() : string{
		return 'pgmb_campaign_tags';
	}

	public function get_object_type() {
		return [
			PostCampaign::POST_TYPE,
		];
	}
}