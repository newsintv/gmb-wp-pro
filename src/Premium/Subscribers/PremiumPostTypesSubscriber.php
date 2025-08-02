<?php


namespace PGMB\Premium\Subscribers;


use PGMB\Premium\PostTypes\PostTypeAutoPostTemplate;
use PGMB\Premium\PostTypes\PostCampaign;
use PGMB\Subscriber\PostTypesSubscriber;

class PremiumPostTypesSubscriber extends PostTypesSubscriber {

	private $dashicon;

	public function __construct($dashicon){
		$this->dashicon = $dashicon;
	}
	public function register_post_types() {
		parent::register_post_types();
		if(mbp_fs()->is_plan_or_trial__premium_only('business')) {
			register_post_type(PostCampaign::POST_TYPE, PostCampaign::post_type_args($this->dashicon));
		}
		register_post_type(PostTypeAutoPostTemplate::POST_TYPE, PostTypeAutoPostTemplate::post_type_args());
		//remove_post_type_support(PostCampaign::POST_TYPE, 'title');
	}
}
