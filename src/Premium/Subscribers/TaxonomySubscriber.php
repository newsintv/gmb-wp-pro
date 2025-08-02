<?php


namespace PGMB\Premium\Subscribers;


use PGMB\EventManagement\AbstractEventManagerAwareSubscriber;

use PGMB\Premium\PostTypes\PostCampaign;
use PGMB\Premium\Taxonomies\ListedTaxonomyField;
use PGMB\Premium\Taxonomies\TaxonomyInterface;

class TaxonomySubscriber extends AbstractEventManagerAwareSubscriber {

	/**
	 * @var TaxonomyInterface[] Collection of taxonomies
	 */
	private $taxonomies;

	public static function get_subscribed_hooks() {
		return [
			'admin_init'                => 	'register_enabled_taxonomies',
			'init'                      => 'register_custom_taxonomies',
			'restrict_manage_posts'     => 'custom_tax_filter',
			'parse_query'               => 'custom_taxonomy_filter_posts',
		];
	}

	private $enabled_post_types;

	private $taxonomy_fields;

	private $enabled_taxonomies;


	/**
	 * @param $enabled_post_types
	 * @param $taxonomies TaxonomyInterface[]
	 */
	public function __construct( $enabled_post_types, array $taxonomies){
		$this->enabled_post_types = $enabled_post_types;
		$this->taxonomies = $taxonomies;
	}

	public function register_custom_taxonomies(){
		foreach($this->taxonomies as $taxonomy){
			register_taxonomy($taxonomy->get_taxonomy_key(), $taxonomy->get_object_type(),$taxonomy->get_args());
		}
	}

	/**
	 * Register the taxonomies for which the plugin is enabled
	 *
	 * @since 2.2.11
	 */
	public function register_enabled_taxonomies(){
		$taxonomies = [];
		foreach($this->enabled_post_types as $post_type){
			$taxonomies = array_merge($taxonomies, get_object_taxonomies($post_type, 'objects'));
		}

		if(!$taxonomies = $this->event_manager->filter('mbp_taxonomies', $taxonomies)){
			return;
		}

		$this->enabled_taxonomies = $taxonomies;
		$this->register_taxonomy_fields();
	}

	/**
	 * Register the taxonomy fields to enable autopost on a per-term basis
	 *
	 * @since 2.2.11
	 */
	public function register_taxonomy_fields(){
		if(empty($this->enabled_taxonomies)){ return; }

		foreach($this->enabled_taxonomies as $taxonomy){
			$taxonomy_field = ListedTaxonomyField::init(
				$taxonomy->name,
				'mbp_autopost_term',
				'singlecheck',
				__('Autopost to GMB', 'post-to-google-my-business'),
				/* translators: %s refers to category/categories tag/tags or other terms */
				sprintf(__('Automatically post items with this %s to GMB. Autopost will only occur once, even when this option is enabled for multiple %s.', 'post-to-google-my-business'), strtolower($taxonomy->labels->singular_name), strtolower($taxonomy->labels->name))
			);
			$this->event_manager->add_callback("{$taxonomy->name}_add_form_fields", [$taxonomy_field, 'draw_add_field'], 10,2);
			$this->event_manager->add_callback("{$taxonomy->name}_edit_form_fields", [$taxonomy_field, 'draw_edit_field'], 10,2);
			$this->event_manager->add_callback("edited_{$taxonomy->name}", [$taxonomy_field, 'save_field'], 10,2);
			$this->event_manager->add_callback("created_{$taxonomy->name}", [$taxonomy_field, 'save_field'], 10,2);
			$this->event_manager->add_callback("manage_edit-{$taxonomy->name}_columns", [$taxonomy_field, 'add_column'] );
			$this->event_manager->add_callback("manage_{$taxonomy->name}_custom_column", [$taxonomy_field, 'add_column_content'], 10, 3);

			$this->taxonomy_fields[] = $taxonomy_field;
		}
	}

	public function custom_tax_filter(){
		global $typenow;

		if( $typenow == PostCampaign::POST_TYPE && mbp_fs()->is_plan_or_trial('business')){
			foreach($this->taxonomies as $taxonomy){
				$key = $taxonomy->get_taxonomy_key();
				$filter = get_taxonomy($key);
				wp_dropdown_categories( array(
					'show_option_all' =>  sprintf(__('Show all %s', 'text_domain'), $filter->label),
					'taxonomy'        =>  $key,
					'name'            =>  'pgmb_tax[' . $key . ']',
					'orderby'         =>  'name',
					'selected'        => $_GET['pgmb_tax'][ $key ] ?? '',
					'hierarchical'    =>  $filter->hierarchical,
					'show_count'      =>  true,
					'hide_empty'      =>  true,
				) );
			}
		}
	}

	function custom_taxonomy_filter_posts( $query ) {
		global $pagenow;
		if(!is_admin() || $pagenow !=='edit.php' || !isset($_GET['post_type']) || $_GET['post_type'] !== PostCampaign::POST_TYPE || !isset( $_GET[ 'pgmb_tax' ] ) || !mbp_fs()->is_plan_or_trial('business')){
			return;
		}

		$tax_query_vars = [];
		foreach($this->taxonomies as $taxonomy){
			$key = $taxonomy->get_taxonomy_key();
			if (  isset( $_GET[ 'pgmb_tax' ][ $key ] ) && is_numeric( $_GET[ 'pgmb_tax' ][ $key ] ) && $_GET[ 'pgmb_tax' ][ $key ]) {
				$tax_query_vars[] = [
					'taxonomy' => $key,
					'field' => 'id',
					'terms' => array( intval( $_GET[ 'pgmb_tax' ][ $key ] ) )
				];
			}
		}
		if(!empty($tax_query_vars)){
			$query->query_vars[ 'tax_query' ] = [$tax_query_vars];
		}


	}
	/**
	 * Get an array of registered taxonomy fields so they can be referenced/removed outside of the plugin
	 *
	 * @return array Registered taxonomy fields
	 *
	 * @since 2.2.11
	 */
	public function get_registered_taxonomy_fields(){
		return $this->taxonomy_fields;
	}


}
