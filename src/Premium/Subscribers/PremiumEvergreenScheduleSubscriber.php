<?php

namespace PGMB\Premium\Subscribers;

use DateTime;
use PGMB\EventManagement\SubscriberInterface;
use PGMB\PostTypes\SubPost;
use PGMB\Util\DateTimeCompat;
use PGMB\Vendor\Cron\CronExpression;
use PGMB\Vendor\Rarst\WordPress\DateTime\WpDateTime;
use PGMB\Vendor\Rarst\WordPress\DateTime\WpDateTimeZone;
use PGMB\Vendor\WeDevsSettingsAPI;
use RuntimeException;

class PremiumEvergreenScheduleSubscriber implements SubscriberInterface {

	private $settings;
	private $enabled_post_types;

	public function __construct(WeDevsSettingsAPI $settings, $enabled_post_types) {
		$this->settings = $settings;
		$this->enabled_post_types = $enabled_post_types;
	}

	public static function get_subscribed_hooks() {
		return [
			'update_option_pgmb_evergreen_settings' => 'check_schedule',
			'pgmb_do_evergreen_post' => 'handle_evergreen_post',
			'wsa_form_bottom_pgmb_evergreen_settings' => 'evergreen_status',
		];
	}

	public function check_schedule() {
		if ( wp_next_scheduled( 'pgmb_do_evergreen_post' ) ) {
			wp_clear_scheduled_hook( 'pgmb_do_evergreen_post' );
		}
		$enabled = $this->settings->get_option( 'evergreen_enabled', 'pgmb_evergreen_settings', 'off' ) == 'on';
		if ( ! $enabled ) {
			return;
		}

		$schedule = $this->settings->get_option( 'evergreen_schedule', 'pgmb_evergreen_settings' );
		if ( ! $schedule || ! CronExpression::isValidExpression( $schedule ) ) {
			return;
		}

		$relative_date = new DateTime( 'now', DateTimeCompat::get_timezone() );

		try {
			$cron        = CronExpression::factory( $schedule );
			$nextRunDate = $cron->getNextRunDate($relative_date);
		} catch(RuntimeException $e) {
			return;
		}


		$nextRunDate->setTimezone(DateTimeCompat::get_timezone());

		wp_schedule_single_event($nextRunDate->getTimestamp(), 'pgmb_do_evergreen_post');
	}

	public function handle_evergreen_post(){
		$previous_posts = get_option('pgmb_evergreen_previous_posts');
		if(!$previous_posts || !is_array($previous_posts)){
			$previous_posts = [];
		}
		//Schedule the next event
		$this->check_schedule();

		$args = [
			'post_type'         => $this->enabled_post_types,
			'orderby'           => 'rand',
			'posts_per_page'    => 1,
			'no_found_rows'     => true,
			'post_status'       => 'publish',
			'post__not_in'      => $previous_posts,
			'meta_query'        => [
				[
					'key'               => '_pgmb_is_evergreen',
					'value'             => true,
				]
			]
		];

		$loop = $this->settings->get_option( 'evergreen_loop', 'pgmb_evergreen_settings', 'off' ) == 'on';

		$query = get_posts($args);

		if(!empty($query)) {
			$evergreen_post = $query[0];
			$post_for_id    = $evergreen_post->ID;
		}elseif( empty($previous_posts) ){
				return;
		}elseif( $loop ){
			$post_for_id = array_shift($previous_posts);
			$previous_post_id = get_post_meta($post_for_id, '_pgmb_last_evergreen_id', true);
			wp_delete_post($previous_post_id, true);
		}else{
			return;
		}

		$subpost = SubPost::create($post_for_id);

		//Todo: remove post level autopost template in favor of custom post type based auto-post templates
		$savedAutopostTemplate = get_post_meta($post_for_id, '_mbp_autopost_template', true);
		if($savedAutopostTemplate){
			$subpost->set_form_fields($savedAutopostTemplate);
		}elseif($template_id = get_post_meta($post_for_id, '_pgmb_ap_template_id', true)){
			$template = get_post_meta($template_id, '_pgmb_autopost_template', true);
			$subpost->set_form_fields($template);
		}else{
			$defaultAutoPostTemplate = $this->settings->get_option('autopost_template', 'mbp_quick_post_settings', \PGMB\FormFields::default_autopost_fields());
			if(empty($defaultAutoPostTemplate)) { $defaultAutoPostTemplate = \PGMB\FormFields::default_autopost_fields(); }
			$subpost->set_form_fields($defaultAutoPostTemplate);
		}

		//Disable schedule and repost
		$fields = $subpost->get_form_fields();
		$fields['mbp_schedule'] = false;
		$fields['mbp_repost'] = false;
		$subpost->set_form_fields($fields);

		if(!$subpost = apply_filters('pgmb_autopost_before_create_evergreen', $subpost)){
			return; //Filter to alter or cancel the evergreen post
		}

		$last_evergreen_post = wp_insert_post($subpost->get_post_data(), true);
		update_post_meta($post_for_id, '_pgmb_last_evergreen_id', $last_evergreen_post);

		$previous_posts[] = $post_for_id;
		update_option('pgmb_evergreen_previous_posts', $previous_posts);
	}

	public function evergreen_status(){
		_e('Evergreen content is currently: ', 'post-to-google-my-business');
		$enabled = $this->settings->get_option('evergreen_enabled', 'pgmb_evergreen_settings', 'off') == 'on';
		if(!$enabled){
			_e('disabled.', 'post-to-google-my-business');
			return;
		}
		$next_scheduled = wp_next_scheduled('pgmb_do_evergreen_post');

		if(!$next_scheduled){
			_e('halted. Error: Could not find the scheduled event.', 'post-to-google-my-business');
			return;
		}

		$next_item_datetime = (new DateTime())->setTimestamp($next_scheduled)->setTimezone(DateTimeCompat::get_timezone());

		_e('enabled.', 'post-to-google-my-business');
		_e(' Next item will be published at: ', 'post-to-google-my-business');
		echo DateTimeCompat::format_date($next_item_datetime) . " " . DateTimeCompat::format_time($next_item_datetime);
	}

}
