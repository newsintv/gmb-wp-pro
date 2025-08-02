<?php

namespace PGMB\Subscriber;

use PGMB\EventManagement\SubscriberInterface;

class BlockEditorAssetSubscriber implements SubscriberInterface {

	private $enabled_post_types;
	private $plugin_url;
	private $plugin_version;
	private $settings_api;

	public static function get_subscribed_hooks() {
		return [
			'enqueue_block_editor_assets'   => 'enqueue_block_editor_assets',
		];
	}

	public function __construct($enabled_post_types, $plugin_url, $plugin_version, $settings_api){
		$this->enabled_post_types = $enabled_post_types;
		$this->plugin_url = $plugin_url;
		$this->plugin_version = $plugin_version;
		$this->settings_api = $settings_api;
	}

	/**
	 * Enqueue assets for the Block Editor
	 *
	 * @return void
	 */
	public function enqueue_block_editor_assets(){
		/*
		 * Not sure why this method of selective loading isn't used in enqueue_metabox_assets(), take care...
		 */
		$post_type = get_post_type();
		if(!in_array($post_type, $this->enabled_post_types) || !post_type_supports($post_type, 'custom-fields')){
			return;
		}
		wp_enqueue_script(
			'pgmb-block-editor',
			$this->plugin_url.'js/block_editor.js',
			['react', 'wp-components', 'wp-data', 'wp-edit-post', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins'],
			$this->plugin_version,
			true
		);
		wp_localize_script('pgmb-block-editor', 'pgmb_block_editor_data', [
			'checkedByDefault' => $this->settings_api->get_option('invert', 'mbp_quick_post_settings', 'off') == 'on'
		]);

		if(mbp_fs()->is__premium_only()){
			wp_enqueue_script(
				'pgmb-premium-block-editor',
				$this->plugin_url.'js/premium/block_editor.js',
				['react', 'wp-components', 'wp-data', 'wp-edit-post', 'wp-hooks', 'wp-i18n', 'wp-plugins'],
				$this->plugin_version,
				true
			);
			$default_templates = (array)$this->settings_api->get_option('post_type_default_templates', 'mbp_quick_post_settings', []);
			$template = array_key_exists($post_type, $default_templates) ? $default_templates[$post_type] : false;
			wp_localize_script('pgmb-premium-block-editor', 'pgmb_block_editor_data', [
				'current_plan'          => mbp_fs()->get_plan_name(),
				'can_use_premium_code'  => mbp_fs()->can_use_premium_code(),
				'is_plan_starter'       => mbp_fs()->is_plan('starter'),
				'is_plan_pro'           => mbp_fs()->is_plan('pro'),
				'is_plan_agency'        => mbp_fs()->is_plan('business'),
				'evergreen_enabled'     => $this->settings_api->get_option('evergreen_enabled','pgmb_evergreen_settings', 'off') === 'on',
				'default_template'      => $template
			]);
		}
	}
}