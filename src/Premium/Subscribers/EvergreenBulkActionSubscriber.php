<?php

namespace PGMB\Premium\Subscribers;

use PGMB\EventManagement\EventManager;
use PGMB\EventManagement\EventManagerAwareSubscriberInterface;


class EvergreenBulkActionSubscriber implements EventManagerAwareSubscriberInterface {

	private $event_manager;
	private $enabled_post_types;
	private $evergreen_enabled;

	public function __construct($enabled_post_types, $evergreen_enabled){
		$this->enabled_post_types = $enabled_post_types;
		$this->evergreen_enabled = $evergreen_enabled;
	}

	public function register_bulk_actions(){
		if(!$this->evergreen_enabled || empty($this->enabled_post_types)){ return; }
		foreach($this->enabled_post_types as $post_type){

			$this->event_manager->add_callback("bulk_actions-edit-{$post_type}", function($bulk_actions){
				$bulk_actions['pgmb_enable_evergreen'] = __('Add to GMB evergreen content', 'post-to-google-my-business');
				$bulk_actions['pgmb_disable_evergreen'] = __('Remove from GMB evergreen content', 'post-to-google-my-business');
				return $bulk_actions;
			});

			$this->event_manager->add_callback("handle_bulk_actions-edit-{$post_type}", function($redirect_url, $action, $post_ids){
				if($action == 'pgmb_enable_evergreen' || $action == 'pgmb_disable_evergreen'){
					$enable = ($action == 'pgmb_enable_evergreen');
					foreach($post_ids as $post_id){
						update_post_meta($post_id, '_pgmb_is_evergreen', $enable);
					}

					$redirect_url = add_query_arg('pgmb-changed-evergreen', count($post_ids), $redirect_url);
				}
				return $redirect_url;
			}, 10, 3);

			$this->event_manager->add_callback("manage_{$post_type}_posts_columns", function($columns){
				$columns['pgmb_evergreen'] = __('Evergreen', 'post-to-google-my-business');
				return $columns;
			});

			$this->event_manager->add_callback("manage_{$post_type}_posts_custom_column", function($column, $post_id){
				if($column == 'pgmb_evergreen'){
					$evergreen = get_post_meta($post_id, '_pgmb_is_evergreen', true);
					echo $evergreen ? __('Yes', 'post-to-google-my-business') : __('No', 'post-to-google-my-business');
				}
			}, 10, 2);
		}
	}

	public static function get_subscribed_hooks() {
		return [
			'init'  => 'register_bulk_actions',
			'admin_notices' => 'show_notice'
		];
	}

	public function show_notice(){
		if(empty($_REQUEST['pgmb-changed-evergreen'])){ return; }

		$num_changed = (int) $_REQUEST['pgmb-changed-evergreen'];
		printf('<div id="message" class="updated notice is-dismissable"><p>' . __('Changed evergreen status of %d items.', 'post-to-google-my-business') . '</p></div>', $num_changed);
	}

	public function set_event_manager( EventManager $event_manager ) {
		$this->event_manager = $event_manager;
	}
}
