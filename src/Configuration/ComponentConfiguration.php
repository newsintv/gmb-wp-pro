<?php


namespace PGMB\Configuration;


use PGMB\Components\BusinessSelector;
use PGMB\Components\PostEditor;
use PGMB\DependencyInjection\Container;
use PGMB\DependencyInjection\ContainerConfigurationInterface;


class ComponentConfiguration implements ContainerConfigurationInterface {


	public function modify( Container $container ) {
		$container['component.business_selector'] = function(Container $container){
			if(mbp_fs()->is_plan_or_trial__premium_only('starter')){
				return new \PGMB\Premium\Components\MultiAccountBusinessSelector($container['google_my_business_api'], $container['service.location_sync_process'], $container['user_manager'], $container['gmb_cookie_api'], $container['repository.group_cache'], $container['repository.location_cache']);
			}
			return new BusinessSelector($container['google_my_business_api'], $container['service.location_sync_process'], $container['repository.group_cache'], $container['repository.location_cache']);
		};

		$container['component.post_editor'] = function(Container $container){
			if(mbp_fs()->is__premium_only()){
				return new \PGMB\Premium\Components\PremiumPostEditor($container['component.business_selector'],$container['plugin_path'].'templates/admin/');
			}
			return new PostEditor($container['plugin_path'].'templates/admin/');
		};
	}
}
