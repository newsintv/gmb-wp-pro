<?php

namespace PGMB\Configuration;

use PGMB\DependencyInjection\Container;
use PGMB\DependencyInjection\ContainerConfigurationInterface;
use PGMB\FormFields;
use PGMB\Vendor\WeDevsSettingsAPI;

class SettingsConfiguration implements ContainerConfigurationInterface {

	public function modify( Container $container ) {

		$container['wedevs_settings_api'] = $container->service(function (Container $container) {
			return new WeDevsSettingsAPI();
		});

		$container['setting.default_location'] = function(Container $container){
			return $container['wedevs_settings_api']->get_option('google_location','mbp_google_settings', false );
		};

		$container['setting.invert_checkbox'] = function(Container $container){
			return $container['wedevs_settings_api']->get_option('invert', 'mbp_quick_post_settings', 'off') === 'on';
		};

		$container['setting.default_autopost_template'] = function(Container $container){
			return $container['wedevs_settings_api']->get_option('autopost_template', 'mbp_quick_post_settings', FormFields::default_autopost_fields());
		};

		$container['setting.enabled_request_types'] = function(Container $container){
			return $container['wedevs_settings_api']->get_option('enabled_request_types', 'mbp_quick_post_settings', ['editor' => 'editor']);
		};

		$container['setting.delete_gmb_posts'] = $container->service(function(Container $container){
			return $container['wedevs_settings_api']->get_option('delete_gmb_posts','mbp_misc', 'on') === 'on';
		});

		$container['setting.bypass_wp_cron'] = $container->service(function(Container $container){
			return $container['wedevs_settings_api']->get_option('bypass_wp_cron','mbp_misc', 'on') === 'on';
		});

		$container['setting.enabled_post_types'] = $container->service(function(Container $container){
			$enabled_post_types = array_values((array)$container['wedevs_settings_api']->get_option('post_types','mbp_post_type_settings', [ 'post' ] ));
			if(mbp_fs()->is_plan_or_trial__premium_only('business')){
				if(is_array($enabled_post_types)) {
					$enabled_post_types[] = \PGMB\Premium\PostTypes\PostCampaign::POST_TYPE;
				}else{
					$enabled_post_types = [ \PGMB\Premium\PostTypes\PostCampaign::POST_TYPE ];
				}
			}

			return apply_filters('mbp_post_types', $enabled_post_types);
		});
		
		if(mbp_fs()->is_plan_or_trial__premium_only('pro')) {
			$container['setting.disable_event_dateselector'] = $container->service( function ( Container $container ) {
				return $container['wedevs_settings_api']->get_option( 'disable_event_dateselector', 'mbp_misc' ) === 'on';
			} );

			$container['setting.evergreen_checked_by_default'] = $container->service(function(Container $container){
				return $container['wedevs_settings_api']->get_option('evergreen_default','pgmb_evergreen_settings', 'off') === 'on';
			});
			
			$container['setting.evergreen_enabled'] = $container->service(function(Container $container){
				return $container['wedevs_settings_api']->get_option('evergreen_enabled','pgmb_evergreen_settings', 'off') === 'on';
			});

			$container['setting.default_post_templates'] = $container->service(function(Container $container){
				return $container['wedevs_settings_api']->get_option('post_type_default_templates', 'mbp_quick_post_settings', []);
			});
		}
	}
}