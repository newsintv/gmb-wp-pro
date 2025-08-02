<?php

namespace PGMB\Premium\PostTypes;

use PGMB\PostTypes\PostTypeDefinition;

class PostTypeAutoPostTemplate implements PostTypeDefinition {

	const POST_TYPE = 'pgmb_templates';

	public static function post_type_args(){
		return
			[
				'labels' => [
					'name' => __('Auto-post templates', 'post-to-google-my-business'),
					'singular_name' => __('Auto-post template', 'post-to-google-my-business'),
					'add_new' => __('New', 'post-to-google-my-business'),
					'add_new_item' => __('Add new auto-post template', 'post-to-google-my-business'),
					'edit' => __('Edit', 'post-to-google-my-business'),
					'edit_item' => __('Edit auto-post template', 'post-to-google-my-business'),
					'new_item' => __('New auto-post template', 'post-to-google-my-business'),
					'view' => __('View', 'post-to-google-my-business'),
					'view_item' => __('View auto-post template', 'post-to-google-my-business'),
					'search_items' => __('Find auto-post template', 'post-to-google-my-business'),
					'not_found' => __('No auto-post templates found', 'post-to-google-my-business'),
					'not_found_in_trash' => __('No auto-post templates found in the trash', 'post-to-google-my-business')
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
				'show_in_rest' => true,
//				'taxonomies' => [ 'category', 'post_tag' ],
				'can_export' => true
			];
	}
}
