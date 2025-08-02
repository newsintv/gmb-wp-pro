<?php


namespace PGMB\Premium\Components;


use PGMB\Components\BusinessSelector;
use PGMB\Components\PostEditor;
use PGMB\FormFields;

class PremiumPostEditor extends PostEditor {



	public $business_selector;

	public function __construct(BusinessSelector $business_selector, $template_dir, $isAjax = false, $values = [], $field_name = 'mbp_form_fields' ) {
		parent::__construct($template_dir, $isAjax, $values, $field_name );

		$this->business_selector = $business_selector;
		$this->business_selector->set_field_name("{$field_name}[mbp_selected_location]");
		$this->business_selector->set_selected_locations($this->fields['mbp_selected_location']);

		if(mbp_fs()->is_plan_or_trial('pro') && $this->business_selector instanceof MultiAccountBusinessSelector){
			$this->business_selector->enable_multiple(true);
		}

	}

	public function set_values( $values ) {
		$this->fields = array_merge(FormFields::default_fields__premium_only(), $values);
		if(!$this->business_selector instanceof BusinessSelector){ return; }
		$this->business_selector->set_selected_locations($this->fields['mbp_selected_location']);
	}

	public function set_field_name( $field_name ) {
		parent::set_field_name( $field_name );
		$this->business_selector->set_field_name("{$field_name}[mbp_selected_location]");
	}

	public function register_ajax_callbacks( $prefix ) {
		if(mbp_fs()->is_plan_or_trial__premium_only('starter')) {
			$this->business_selector->register_ajax_callbacks($prefix);
		}
		parent::register_ajax_callbacks( $prefix );
	}


}
