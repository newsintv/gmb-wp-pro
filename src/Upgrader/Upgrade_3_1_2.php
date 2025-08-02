<?php

namespace PGMB\Upgrader;

use PGMB\Premium\PostTypes\PostCampaign;

class Upgrade_3_1_2  implements Upgrade {

	public function run() {
		if(mbp_fs()->is_plan_or_trial__premium_only('business')){
			$campaigns = get_posts([
				'post_type' => PostCampaign::POST_TYPE,
				'posts_per_page' => -1,
			]);

			foreach($campaigns as $campaign){
				$this->update_terms__premium_only($campaign->ID, 'category', 'pgmb_campaign_categories');
				$this->update_terms__premium_only($campaign->ID, 'post_tag', 'pgmb_campaign_tags');
			}
		}
	}

	private function update_terms__premium_only($post_id, $from, $to){
		$terms = get_the_terms($post_id, $from);
		$term_ids = [];
		if(!empty($terms)){
			foreach($terms as $term){
				$term_exists = term_exists($term->name, $to);
				if($term_exists === null){
//					$old_term = get_term($term->term_id, $from, ARRAY_A);

					$new_term = wp_insert_term($term->name, $to);
					if(is_wp_error($new_term)){
						continue;
					}
					$term_id = $new_term['term_id'];
				}else{
					$term_id = $term_exists['term_id'];
				}
				$term_ids[] = (int)$term_id;
			}
			return wp_set_object_terms($post_id, $term_ids, $to);
		}
		return false;
	}
}