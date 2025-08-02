<?php

namespace PGMB\Premium\Taxonomies;

use PGMB\Premium\PostTypes\PostCampaign;

class CampaignCategoryTaxonomy implements TaxonomyInterface {

	public function get_args(): array {
		$labels = [
			'name' => __('Campaign categories', 'post-to-google-my-business'),
			'singular_name' => __('Campaign category', 'post-to-google-my-business'),
			'menu_name' => __('Campaign categories', 'post-to-google-my-business'),
			'all_items' => __('All campaign categories', 'post-to-google-my-business'),
			'parent_item' => __('Parent campaign categories', 'post-to-google-my-business'),
			'parent_item_colon' => __('Parent campaign categories:', 'post-to-google-my-business'),
			'new_item_name' => __('New Campaign categories name', 'post-to-google-my-business'),
			'add_new_item' => __('Add new campaign category', 'post-to-google-my-business'),
			'edit_item' => __('Edit campaign category', 'post-to-google-my-business'),
			'update_item' => __('Update campaign category', 'post-to-google-my-business'),
			'view_item' => __('View campaign category', 'post-to-google-my-business'),
			'separate_items_with_commas' => __('Separate campaign categories with commas', 'post-to-google-my-business'),
			'add_or_remove_items' => __('Add or remove campaign categories', 'post-to-google-my-business'),
			'choose_from_most_used' => __('Choose from the most used', 'post-to-google-my-business'),
			'popular_items' => __('Popular campaign categories', 'post-to-google-my-business'),
			'search_items' => __('Search campaign categories', 'post-to-google-my-business'),
			'not_found' => __('Not Found', 'post-to-google-my-business'),
			'no_terms' => __('No campaign categories', 'post-to-google-my-business'),
			'items_list' => __('Campaign category list', 'post-to-google-my-business'),
			'items_list_navigation' => __('Campaign category list navigation', 'post-to-google-my-business'),
		];

		return [
			'labels' => $labels,
			'hierarchical' => true,
			'public' => false,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => true,
		];
	}

	public function get_taxonomy_key(): string {
		return 'pgmb_campaign_categories';
	}

	public function get_object_type(): array {
		return [
			PostCampaign::POST_TYPE,
		];
	}
}