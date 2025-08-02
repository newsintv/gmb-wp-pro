<?php


namespace PGMB\Premium\PostTypes;


use PGMB\PostTypes\PostTypeDefinition;

class PostCampaign implements PostTypeDefinition {
	const POST_TYPE = 'mbp-google-posts';

	public static function post_type_args(){
		return
			 [
				'labels' => [
					'name' => __('Post campaigns', 'post-to-google-my-business'),
					'singular_name' => __('Post campaign', 'post-to-google-my-business'),
					'add_new' => __('New', 'post-to-google-my-business'),
					'add_new_item' => __('Add new GMB campaign', 'post-to-google-my-business'),
					'edit' => __('Edit', 'post-to-google-my-business'),
					'edit_item' => __('Edit GMB post campaign', 'post-to-google-my-business'),
					'new_item' => __('New GMB post campaign', 'post-to-google-my-business'),
					'view' => __('View', 'post-to-google-my-business'),
					'view_item' => __('View GMB post campaign', 'post-to-google-my-business'),
					'search_items' => __('Find GMB post campaign', 'post-to-google-my-business'),
					'not_found' => __('No GMB post campaigns found', 'post-to-google-my-business'),
					'not_found_in_trash' => __('No GMB post campaigns found in the trash', 'post-to-google-my-business')
				],
				'public' => false,
				'show_ui' => true,
				'hierarchical' => false,
				'has_archive' => false,
				'exclude_from_search' => true,
				'publicly_queryable' => false,
				'show_in_nav_menus' => false,
				'show_in_menu' => 'post_to_google_my_business',
				'supports' => [
					'title'
				],
//				'taxonomies' => [ 'category', 'post_tag' ],
				'can_export' => true
			 ];
	}
}
