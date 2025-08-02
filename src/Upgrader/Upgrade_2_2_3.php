<?php


namespace PGMB\Upgrader;


use PGMB\ParseFormFields;
use PGMB\PostTypes\SubPost;

class Upgrade_2_2_3 implements DistributedUpgrade {
	private $background_process;

	public function task( $post_id ) {
		$this->update_created_posts($post_id);
		if(mbp_fs()->is__premium_only()) {
			$this->update_scheduled_posts__premium_only($post_id);
		}
		return false;
	}

	public function run() {

		wp_unschedule_hook('mbp_schedule_post'); //Clear all schedules

		$mbp_posts = get_posts([
			'numberposts'       => -1,
			'post_type'         => SubPost::POST_TYPE,
			'fields'            => 'ids',
		]);

		foreach($mbp_posts as $mbp_post_id){

			$this->background_process->push_to_queue($mbp_post_id, [$this, 'task']);
		}

		$this->background_process->save()->dispatch();

	}



	private function update_created_posts( $post_id ) {
		$created_posts = get_post_meta($post_id, 'mbp_posts', true);
		$updated_created_posts = [];

		if(is_array($created_posts) && !empty($created_posts)){
			foreach($created_posts as $index => $created_post){
				if(empty($created_post['location']) || empty($created_post['url'])){
					$updated_created_posts[$index] = $created_post;
					continue;
				}
				$created_post['searchUrl'] = $created_post['url'];
				$updated_created_posts[$created_post['location']] = $created_post;
			}
			update_post_meta($post_id, 'mbp_posts', $updated_created_posts);
		}

		$errors = get_post_meta($post_id, 'mbp_errors', true);
		if(!$errors || !is_array($errors)){
			update_post_meta($post_id, 'mbp_errors', []); //mbp_errors field is needed for dialog
		}
	}

	private function update_scheduled_posts__premium_only( $post_id ) {
		$form_fields = get_post_meta($post_id, 'mbp_form_fields', true);
		if(!$form_fields || !is_array($form_fields)){ return false; }

		$old_to_cron = [
			'mbp_7_days'    => '0 12 7,14,21,28 * *',
			'mbp_14_days'   => '0 12 14,28 * *',
			'mbp_21_days'   => '0 12 21 * *',
			'mbp_28_days'	=> '0 12 1 * *',
		];
		if(empty($form_fields['mbp_cron_schedule']) && !empty($form_fields['mbp_interval']) && array_key_exists($form_fields['mbp_interval'], $old_to_cron)){
//			$publish_date = new \DateTime();
//			$publish_date->setTimestamp(get_post_time('U', false, $post_id));
//			$day_of_month = $publish_date->format('j');
//			$publish_date

			$form_fields['mbp_cron_schedule'] = $old_to_cron[$form_fields['mbp_interval']];
		}
		$repost_schedule = get_post_meta($post_id, 'mbp_repost', true);
		if($repost_schedule && is_numeric($repost_schedule['remaining'])){
			$remaining = $repost_schedule['remaining'];
		}else{
			$remaining = 0;
		}

		$form_fields['mbp_reposts'] = $remaining;
		$form_fields['mbp_repost_stop_after'] = 'executions';

		if($repost_schedule && $form_fields['mbp_reposts'] === 0){
			$form_fields['mbp_repost_stop_after'] = 'never';
		}

		update_post_meta($post_id, 'mbp_form_fields', $form_fields);

		$data = new ParseFormFields($form_fields);
		if($timestamp = $data->getCronTimestamp__premium_only()){
			$schedule_exists = wp_next_scheduled('mbp_scheduled_google_post', [$post_id]);
			if(!$schedule_exists){
				wp_schedule_single_event($timestamp, 'mbp_scheduled_google_post', [$post_id]);
			}
		}
		return true;
	}

	public function set_background_process( UpgradeBackgroundProcess $upgrader ) {
		$this->background_process = $upgrader;
	}
}
