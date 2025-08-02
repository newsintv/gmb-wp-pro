<?php

namespace PGMB\Premium\Metabox;

use PGMB\Components\PostEditor;
use PGMB\FormFields;
use PGMB\Metabox\JSMetaboxInterface;
use PGMB\Metabox\MetaboxInterface;
use PGMB\Metabox\StorableDataMetaboxInterface;
use PGMB\ParseFormFields;
use PGMB\Premium\PostTypes\PostTypeAutoPostTemplate;
use WP_Post;

class AutopostTemplateMetabox implements MetaboxInterface, JSMetaboxInterface, StorableDataMetaboxInterface {

	private $post_editor;
	private $plugin_url;
	private $plugin_version;
	private $default_location;
	private $disable_event_selector;

	public function __construct(PostEditor $post_editor, $default_location, $plugin_url, $plugin_version, $disable_event_selector) {
		$this->post_editor = $post_editor;
		$this->plugin_url = $plugin_url;
		$this->plugin_version = $plugin_version;

		$this->post_editor->set_ajax_enabled(false);
		$this->default_location = $default_location;
		$this->disable_event_selector = $disable_event_selector;
	}

	public function get_id(){
		return 'pgmb_aptemplate_metabox';
	}

	public function get_title(){
		return __('Auto-post template', 'post-to-google-my-business');
	}

	public function get_screen(){
		return [PostTypeAutoPostTemplate::POST_TYPE];
	}

	public function enqueue_scripts($hook){
		wp_enqueue_style( 'jquery-ui', $this->plugin_url.'css/jquery-ui.min.css' );
		wp_enqueue_script(
			'pgmb-template-editor',
			$this->plugin_url . 'js/premium/aptemplate_metabox.js',
			['jquery', 'jquery-ui-core', 'jquery-ui-datepicker', 'jquery-ui-slider', 'wp-i18n'],
			$this->plugin_version,
			true
		);
		wp_enqueue_style(
			'pgmb-template-editor',
			$this->plugin_url . 'js/premium/aptemplate_metabox.css'
		);
		$id = get_the_ID();

		$template = get_post_meta($id, '_pgmb_autopost_template', true);
		$selected_locations = $this->default_location;
		if($template && !empty($template['mbp_selected_location'])){
			$selected_locations = $template['mbp_selected_location'];
		}

		wp_localize_script('pgmb-template-editor', 'pgmb_localize_template_editor',
		[
			'locale'    => get_locale(),
			'disable_event_dateselector' => $this->disable_event_selector,
			'selected_locations' => $selected_locations,
			'multiple'              => mbp_fs()->is_plan_or_trial('pro'),
			'nonce'              => wp_create_nonce('pgmb-nonce'),
		]
		);
	}

	public function admin_init(){
		$this->post_editor->register_ajax_callbacks('pgmb_template_editor');
	}

	public function render_meta_box(WP_Post $post){
		$fields = get_post_meta($post->ID, '_pgmb_autopost_template', true);

		if(is_array($fields) && !empty($fields)){
			$this->post_editor->set_values($fields);
		}else{
			$this->post_editor->set_values(FormFields::default_autopost_fields_locations__premium_only($this->default_location));
		}

		echo $this->post_editor->generate();
	}

	public function save_post($post_id){
		if(!isset($_REQUEST['mbp_form_fields'])){ return; }
		$parsed_form_fields = new ParseFormFields((array)$_REQUEST['mbp_form_fields']);
		update_post_meta($post_id, '_pgmb_autopost_template', $parsed_form_fields->sanitize());
	}


}
