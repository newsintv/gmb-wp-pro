<?php

namespace PGMB\Premium\Subscribers;

use PGMB\API\CachedGoogleMyBusiness;
use PGMB\ApiCache\LocationCacheRepository;
use PGMB\EventManagement\SubscriberInterface;
use PGMB\Google\NormalizeLocationName;
use PGMB\GoogleUserManager;
use PGMB\PostTypes\GooglePostEntityRepository;

class CSVAdminPostSubscriber implements SubscriberInterface {

	/**
	 * @var GooglePostEntityRepository
	 */
	private $repository;
	/**
	 * @var CachedGoogleMyBusiness
	 */
	private $location_repository;
	/**
	 * @var GoogleUserManager
	 */
	private $user_manager;

	public function __construct(GooglePostEntityRepository $repository, LocationCacheRepository $location_repository, GoogleUserManager $user_manager){

		$this->repository          = $repository;
		$this->location_repository = $location_repository;
		$this->user_manager        = $user_manager;
	}

	public static function get_subscribed_hooks() {
		return [
			'admin_post_pgmb_entity_download_csv' => 'return_csv'
		];
	}

	public function return_csv(){
		if(!current_user_can('read_private_posts')){ wp_die(__('You do not have permission to do this', 'post-to-google-my-business')); }

		$for_post_id = (int)$_REQUEST['pgmb_parent_post_id'];

		$entities = $this->repository->find_by_parent($for_post_id)->limit(-1)->find();

		$data = [
			[
				__('Account', 'post-to-google-my-business'),
				__('ID', 'post-to-google-my-business'),
				__('Storecode', 'post-to-google-my-business'),
				__('Location', 'post-to-google-my-business'),
				__('State', 'post-to-google-my-business'),
				__('URL', 'post-to-google-my-business'),
			]
		];

		$map_location_ids = [];
		foreach($entities as $entity){
			$map_location_ids[$entity->get_location_id()] = NormalizeLocationName::from_with_account($entity->get_location_id())->without_account_id();
		}

		$location_data = $this->location_repository->get_locations_by_google_ids(array_values($map_location_ids));

		$accounts = $this->user_manager->get_accounts();

		foreach($entities as $entity){
			$location_id = $entity->get_location_id();
			$google_id = $map_location_ids[$location_id];

			if(isset($location_data[$google_id])){
				$location = $location_data[$google_id];
				$location_title = $location->get_title();
				$location_storecode = $location->get_storeCode();
			}else{
				$location_title = __('Unknown location', 'post-to-google-my-business');
				$location_storecode = '';
			}

			$account = $accounts[$entity->get_user_key()];

			if($account && $account['owner'] != get_current_user_id() && !current_user_can('pgmb_see_others_accounts')){
				continue;
			}

			$data[] = [
				$account && !empty($account['email']) ? $account['email'] : '',
				$entity->get_post_name() ?: '',
				$location_storecode,
				$location_title,
				$entity->get_post_state() ?: $entity->get_post_error() ?: __('Unknown', 'post-to-google-my-business'),
				$entity->get_searchUrl() ?: '',
			];
		}

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="export.csv"' );

		$output = fopen( 'php://output', 'w' );

		// Loop through data and write to CSV
		foreach ( $data as $row ) {
			fputcsv( $output, $row );
		}

		fclose( $output );

		exit;
	}
}