<?php

namespace PGMB\Premium\BackgroundProcessing;

use PGMB\API\CachedGoogleMyBusiness;
use PGMB\ApiCache\LocationCacheRepository;
use PGMB\BackgroundProcessing\PostPublishProcess;
use PGMB\Google\NormalizeLocationName;
use PGMB\Notices\BrandedStickyNotice;
use PGMB\ParseFormFields;
use PGMB\PostTypes\GooglePostEntity;
use PGMB\PostTypes\GooglePostEntityRepository;
use PGMB\Premium\API\GMBCookieAPI;
use PGMB\Vendor\TypistTech\WPAdminNotices\AbstractNotice;
use PGMB\Vendor\TypistTech\WPAdminNotices\StickyNotice;
use PGMB\Vendor\TypistTech\WPAdminNotices\Store;

class ProductPublishProcess extends PostPublishProcess {

	/**
	 * @var GMBCookieAPI
	 */
	private $cookie_api;
	/**
	 * @var LocationCacheRepository
	 */
	private $location_repository;

	public function __construct( CachedGoogleMyBusiness $api, GooglePostEntityRepository $repository, Store $admin_notice_store, GMBCookieAPI $cookie_api, LocationCacheRepository $location_repository ) {
		parent::__construct( $api, $repository, $location_repository, $admin_notice_store );
		$this->cookie_api = $cookie_api;
		$this->location_repository = $location_repository;
	}

	public function update_status($entity_id){
		$entity = $this->repository->find_by_id((int)$entity_id);

		if(!$entity instanceof GooglePostEntity){ return false; }

		//products currently do not support status updates
		if(!empty($entity->get_post_name()) && strpos($entity->get_post_name(), 'products') !== false){
			return false;
		}

		return parent::update_status($entity_id);
	}

	private function set_api_cookies($user_key){
		$accounts = get_option('pgmb_accounts');
		if(!is_array($accounts) || !array_key_exists($user_key, $accounts)){
			throw new \InvalidArgumentException(__('Invalid user key', 'post-to-google-my-business'));
		}
		$account = $accounts[$user_key];
		if(
			!isset($account['cookie_sid'], $account['cookie_hsid'], $account['cookie_ssid']) ||
			empty($account['cookie_sid']) || empty($account['cookie_hsid']) || empty($account['cookie_ssid'])
		){
			throw new \InvalidArgumentException(__('No cookies set for product creation', 'post-to-google-my-business'));
		}

		$this->cookie_api->set_cookies($account['cookie_sid'], $account['cookie_hsid'], $account['cookie_ssid']);
	}

	public function create_product($for_post_id, $location, $user_key){

		$this->lower_queue_count($for_post_id);

		$form_fields = get_post_meta($for_post_id, 'mbp_form_fields', true);

		$parent_post_id = wp_get_post_parent_id($for_post_id);

		$is_autopost = get_post_meta($for_post_id, '_mbp_is_autopost', true);

		$created_product = $this->repository
			->find_by_parent($for_post_id)
			->find_by_user_key($user_key)
			->find_by_location($location)
			->find_one();

		if(!$created_product){
			$created_product = GooglePostEntity::from_api( $user_key, $location );
			$created_product->set_post_parent($for_post_id);
		}


		try{
			/*
			 * If it is already published as a regular post, delete it
			 */
			$product_name = $created_product->get_post_name();
			if(!empty($product_name) && strpos($product_name, 'products') === false){
				$this->delete_post($user_key,$product_name);
				$product_name = false;
			}

			$this->set_api_cookies($user_key);

			$data = new ParseFormFields($form_fields);
			$location_ent = $this->location_repository->get_location_by_google_id(NormalizeLocationName::from_with_account($location)->without_account_id());

			$product = $data->get_product__premium_only( $location_ent, $parent_post_id, $user_key, $location );

			$frontend_id = $this->cookie_api->get_frontend_id_by_backend_id($location);

			$media = $data->get_media_item($parent_post_id);
			if(!$media){
				throw new \Exception(__('Image is required for Product', 'post-to-google-my-business'));
			}

			$media_url = $media->getArray()['sourceUrl'];

			$parts = explode('/', $location);

// Get the last element of the array
			$backend_id = end($parts);

			$product_image = $this->cookie_api->upload_product_photo($frontend_id, $backend_id, $media_url);
			$product->add_image($product_image);

			$product->set_currency($this->cookie_api->get_default_currency($backend_id));


			if($product_name){
				$product->set_product_id($product_name);
				$product = apply_filters('pgmb_patch_product', $product, $for_post_id, $user_key, $location);
				$result = $this->cookie_api->update_product($frontend_id, $product);
			}else{
				$product = apply_filters('pgmb_create_product', $product, $for_post_id, $user_key, $location, $is_autopost);
				$result = $this->cookie_api->create_product($frontend_id, $product);
			}

			$created_product->set_post_success($result->name, __('Published', 'post-to-google-my-business'), $result->url);

		}catch(\Throwable $e){
			$error = sprintf(__('Failed to create/update product: %s', 'post-to-google-my-business'), $e->getMessage());
			update_post_meta( $for_post_id, 'mbp_last_error', $error );

			$created_product->set_post_failure($error);
			$parent_edit_link = get_edit_post_link($parent_post_id, false);
			if($parent_edit_link){
				$anchor = esc_html__('Go to post', 'post-to-google-my-business');
				$link = sprintf('<a href="%s">%s</a>', esc_url(add_query_arg(['pgmb_edit_post' => true, 'pgmb_post_id' => $for_post_id], $parent_edit_link)), $anchor);
			}

			$error_message = sprintf(__('There recently has been an issue publishing a product to one of your GMB locations: %s.', 'post-to-google-my-business'), $error);
			$this->admin_notice_store->add(new BrandedStickyNotice('product_error', $error_message, $parent_edit_link ? $link : null, AbstractNotice::WARNING));

		}

		$this->repository->persist($created_product);

	}

	public function delete_product($user_key, $post_name){
		try{
			$this->set_api_cookies($user_key);
			$this->cookie_api->delete_product($post_name);
		}catch(\Exception $e){
			error_log(sprintf(__('Failed to delete product from GMB: %s', 'post-to-google-my-business'), $e->getMessage()));
		}
		return false;
	}
}