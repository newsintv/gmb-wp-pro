<?php

namespace PGMB\Premium\API;

use Exception;


use PGMB\Premium\Google\Product;

class GMBCookieAPI {
	/**
	 * @var \WP_Http
	 */

	private $index_html;
	private $at;
	private $account_data;

	private $cookies;
	private $transport;

	private $debug = false;

	private $debug_data = '';

	public function __construct(\WP_Http $transport){
		$this->transport = $transport;
	}

	public function set_cookies($sid, $hsid, $ssid){
		if(empty($sid) || empty($hsid) || empty($ssid)){
			throw new \InvalidArgumentException('One of the required cookie values is empty');
		}
		$cookies = [
			new \WP_Http_Cookie([
				'name'      => 'SID',
				'value'     => $sid,
				'path'      => '/',
				'domain'    => '.google.com',
			]),
			new \WP_Http_Cookie([
				'name'      => 'HSID',
				'value'     => $hsid,
				'path'      => '/',
				'domain'    => '.google.com',
			]),
			new \WP_Http_Cookie([
				'name'      => 'SSID',
				'value'     => $ssid,
				'path'      => '/',
				'domain'    => '.google.com',
			]),
		];
		$this->cookies = $cookies;
	}

	/**
	 * Perform an HTTP request using the supplied cookies
	 *
	 * @param $method
	 * @param $url
	 * @param array $params
	 *
	 * @return mixed
	 * @throws Exception
	 */
	protected function cookie_request($method, $url, $params = []){
		if(!$this->cookies){
			throw new \InvalidArgumentException('Cookies not set');
		}
		$response = $this->transport->request($url, array_merge_recursive(
			[
				'headers'	    => ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36'],
				'method'        => $method,
				'cookies'       => $this->cookies,
				'redirection'   => 20,
				'timeout'       => 30,
			],
			$params
		));
		if(is_wp_error($response)){
			throw new \Exception(sprintf('The HTTP request failed: %s', $response->get_error_message()));
		}
		return $response['body'];
	}

	/**
	 * @throws Exception
	 */
	protected function batch_execute($request){
		$post = (string)$this->cookie_request('POST', 'https://business.google.com/_/GeoMerchantFrontendUi/data/batchexecute', [
			'body' => [
				'f.req' => json_encode($request, JSON_UNESCAPED_SLASHES),
				'at'    => $this->get_at()
			],
			'headers' => [
				'Content-Type' => 'application/x-www-form-urlencoded;charset=UTF-8',
			]
		] );

		return $this->decode_google_json($post);
	}


	/**
	 * This returns an ID used in the frontend URLs by Google My Business
	 * matched to the backend ID used in the GMB API
	 *
	 * @param $backend_id
	 *
	 * @return mixed
	 * @throws Exception
	 */
	public function get_frontend_id_by_backend_id($backend_id){
		preg_match('/\d*$/m', $backend_id, $matches);
		if(empty($matches[0])){
			throw new \InvalidArgumentException('Invalid backend ID');
		}

		$backend_id = $matches[0];

		$all_locations = $this->get_all_locations();

		if(!array_key_exists($backend_id, $all_locations)){
			throw new Exception(__('Could not match backend ID to frontend ID. Try updating the cookie settings', 'post-to-google-my-business'));
		}

		return $all_locations[$backend_id];
	}

	/**
	 * Get all locations in the Google account
	 *
	 * @param false $flush Flush the API cache
	 *
	 * @return array
	 * @throws Exception
	 */
	public function get_all_locations($flush = false){
		$all_locations = [];

		foreach($this->get_location_groups($flush) as $group_data){
			$locations_in_group = $this->get_group_locations($group_data['group_id']);
			$all_locations = $all_locations + $locations_in_group;
		}

		return $all_locations;
	}

	/**
	 * Get all location groups within the account
	 *
	 * @param false $flush
	 *
	 * @return array
	 * @throws Exception
	 */
	public function get_location_groups($flush = false){
		$html = $this->fetch_index();
		$group_data = $this->get_dataset($html,3);

		if($this->debug){
			$this->debug_data .= "\n\n-- Location groups --\n\n".print_r($group_data, true)."\n\n-- /Location groups --\n\n";
		}

		if(!isset($group_data[0]) || !is_array($group_data[0])){
			return [];
		}

		$groups = $group_data[0];

		$output = [];
		foreach($groups as $group) {
			if(!isset($group[0][0]) || !isset($group[0][1])){
				continue;
			}
			$output[] = [
				'group_id'      => $group[0][0],
				'group_name'    => $group[0][1]
			];
		}

		return $output;
	}

	/**
	 * Get all locations within a group
	 *
	 * @param $group_id
	 * @param false $flush Flush the Cache
	 *
	 * @return array
	 * @throws Exception
	 */
	public function get_group_locations($group_id, $flush = false){
		$nextPageToken = false;
		//$page_request = "[[null,[],\"{$group_id}\",null,null,[],null,[],null,[]],100]";
		$page_request = [
			[
				null,
				[],
				$group_id,
				null,
				null,
				[],
				null,
				[],
				null,
				[]
			],
			100
		];
		$output = [];

		do{
			if($nextPageToken){
				//$page_request = "[null,100,\"{$nextPageToken}\"]";
				$page_request = [
					null,
					100,
					$nextPageToken
				];
			}

			$request = [
				[
					[
						'VlgRab',
						json_encode($page_request),
						null,
						'1'
					]
				]
			];

			$response = (string)$this->cookie_request('POST', 'https://business.google.com/_/GeoMerchantFrontendUi/data/batchexecute', [
				'body'      => ['f.req' => json_encode($request, JSON_UNESCAPED_SLASHES), 'at' => $this->get_at()],
				'headers'   => ['Content-Type' => 'application/x-www-form-urlencoded;charset=UTF-8']
			]);

			if($this->debug){
				$this->debug_data .= "\n\n-- Raw response for group {$group_id} --\n\n".$response."\n\n-- /Raw response for group {$group_id} --\n\n";
			}

			$locations = $this->decode_google_json($response);

			if($this->debug){
				$this->debug_data .= "\n\n-- Decoded group locations for {$group_id} --\n\n".print_r($locations, true)."\n\n-- /Decoded group locations for {$group_id} --\n\n";
			}

			if(is_array($locations) && isset($locations[0]) && is_array($locations[0])){
				foreach($locations[0] as $location_data){
					$output[$location_data[21]] = $location_data[1];
//					$output[] = [
//						'id'       => $location_data[1],
//						'name'     => $location_data[3],
//						'api_id'   => $location_data[0],
//					];
				}
			}

			$nextPageToken = isset($locations[1]) && !empty($locations[1]) ? $locations[1] : false;

		}while($nextPageToken);


		return $output;
	}

	private function fetch_index(){
		if(is_null($this->index_html)){
			$this->index_html = (string)$this->cookie_request('GET', 'https://business.google.com/locations');
		}

		return $this->index_html;
	}

	/**
	 * @throws Exception
	 */
	private function get_account_data(){
		if(!is_null($this->account_data)){
			return $this->account_data;
		}
		$main_page = $this->fetch_index();
		if(!preg_match('/WIZ_global_data = ({.+});/Umi', $main_page, $raw_json)){
			throw new Exception(__('Could not find account data. Cookie settings may be outdated. Try updating the cookie settings', 'post-to-google-my-business'));
		}
		$parsed_json = json_decode($raw_json[1]);

		if(!$parsed_json){
			throw new Exception(sprintf(__('Could not parse account data JSON: %s.', 'post-to-google-my-business'), json_last_error_msg()));
		}

		$this->account_data = $parsed_json;
		return $this->account_data;
	}

	/**
	 * Find the "at" code required for requests within the index page
	 *
	 * @return mixed
	 * @throws Exception
	 */
	private function get_at(){
		if(!is_null($this->at)){
			return $this->at;
		}
		$account_data = $this->get_account_data();
		if(empty($account_data->SNlM0e)){
			throw new Exception(__('Could not detect "at" code. Cookie settings may be outdated. Try updating the cookie settings', 'post-to-google-my-business'));
		}

		$this->at = $account_data->SNlM0e;
		return $this->at;
	}

	/**
	 * @throws Exception
	 * @return string Google account ID
	 */
	public function check_connection(){
		$account_data = $this->get_account_data();
		if(empty($account_data->S06Grb)){
			throw new Exception(__('Could not detect Google account. Double check the cookie values.', 'post-to-google-my-business'));
		}
		return $account_data->S06Grb;
	}

	private function get_dataset($html, $ds){
		if(!preg_match("/'ds:{$ds}', hash: '\d+', data:(\[.+]), s/Umi", $html, $matches)){
			throw new Exception(sprintf('Could not fetch dataset %d', $ds));
		}

		return(json_decode($matches[1], true));
	}

	/**
	 * Gets the product categories currently in the account
	 *
	 * @param $frontend_id
	 *
	 * @return array
	 * @throws Exception
	 */
	public function get_product_categories($frontend_id){
		/*
		 * AF_initDataCallback({key: 'ds:1', hash: '6', data:[[[null,"Onbeperkt 4G voor tablet of MiFi"],[null,"Onbeperkt 4G voor thuis"],[null,"Onbeperkt 4G voor mobiel"]]], sideChannel: {}});
		 */
		$products_html = (string)$this->cookie_request('GET', "https://business.google.com/products/l/{$frontend_id}");

		$product_category_data = $this->get_dataset($products_html, 1);

		$output = [];
		foreach($product_category_data[0] as $category_data){
			$output = [
				'name'  => $category_data[1]
			];
		}
		return $output;
	}

	/**
	 * Returns the default currency of the location
	 *
	 * @param $frontend_id
	 *
	 * @return mixed
	 * @throws Exception
	 */
	public function get_default_currency($backend_id){
		/*
		 * AF_initDataCallback({key: 'ds:0', hash: '6', data:["€","EUR","https://local.google.com/place?id\u003d2167793724746878381\u0026use\u003dsrp#lpc\u003dlpc",[["ORDER","Order online",true,1],["SHOP","Buy",true,1],["LEARN_MORE","Learn more",true,1],["GET_OFFER","Get offer",true,1]],749,null,null,null,null,null,[true,true,true],true,"16924816374562983221","106326803077400323170",[null,null,null,true,true,true,null,true,null,null,4,null,true,null,null,null,true,null,null,null,null,null,null,null,null,null,null,null,true,null,true,null,true,null,null,null,true],"tyCoon Media",["Software company","gcid:software_company",null,[]],[null,null,"https://business.google.com"]], sideChannel: {}});
		 */
		$products_html = (string)$this->cookie_request('GET', "https://www.google.com/local/business/{$backend_id}/editprofile/products");
		$product_creation_data = $this->get_dataset($products_html, '1');

		return $product_creation_data[1];
	}

	/**
	 * Format the product data response into a more readable format
	 *
	 * @param $data
	 * @param $location_ui_id
	 *
	 * @return \stdClass
	 */
	private function format_product_data($data, $location_ui_id){
		$product = new \stdClass();

		$product->name = $data[0];
		$product->title = $data[1];
		$product->description = $data[2];
		$product->category = $data[3];
		if(is_array($data[4]) && !empty($data[4])){
			$product->minprice = $data[4][0];
			$product->maxprice = $data[4][1];
		}
		$product->image = $data[5];
		$product->url = "https://business.google.com/products/l/{$location_ui_id}";

		return $product;
	}

	/**
	 * Decode the garbled json responses from Google
	 *
	 * @param $garbled
	 *
	 * @return array|mixed
	 * @throws Exception
	 */
	protected function decode_google_json($garbled){
		if(!preg_match("/(\[.*])/iu", $garbled, $matches)){
			throw new Exception('Could not find JSON');
		}
		$main_json = json_decode($matches[1], true);
		if(is_null($main_json)){
			throw new Exception(sprintf('Could not decode outer JSON: %s', json_last_error_msg()));
		}
		if(!empty($main_json[0][5])){
			$this->throw_api_error($main_json[0][5]);
		}
		if (!is_array($main_json) || ! isset($main_json[0][2])){
			throw new Exception('Invalid JSON payload');
		}
		$inner_json = json_decode($main_json[0][2], true);
		if(is_null($inner_json)){
			throw new Exception(sprintf('Could not decode inner JSON: %s', json_last_error_msg()));
		}
		return $inner_json;
	}

	/**
	 * @throws Exception
	 */
	protected function throw_api_error($error_data){
		$error_message = '';
		if(!isset($error_data[2])){
			throw new Exception('Unknown api error');
		}
		foreach($error_data[2] as $error){
			$error_type = $error[0];
			$error_message .= $error_type;
			if(!isset($error[1][1])){
				continue;
			}
			$error_message .= ' - ';
			foreach($error[1][1] as $error_details){
				$field = $error_details[1];
				$error_description = $error_details[2];
				$error_message .= sprintf("Field: %s - %s", $field, $error_description);
			}
 		}
		throw new Exception($error_message);
	}

	/**
	 * @param $frontend_id
	 * @param Product $product
	 *
	 * @return \stdClass
	 * @throws Exception
	 */
	public function create_product($frontend_id, Product $product) {
		$request = [
			[
				[
					'u72bYd',
					json_encode(
						[
							(string)$frontend_id,
							$product
						]
					),
					null,
					'generic'
				]
			]
		];


		$result = $this->batch_execute($request);

		return $this->format_product_data($result, $frontend_id);
	}

	/**
	 * Update existing product
	 *
	 * @param $frontend_id - Frontend location ID
	 * @param Product $product
	 *
	 * @return \stdClass
	 * @throws Exception
	 */
	public function update_product($frontend_id, Product $product){
		$request = [
			[
				[
					'qRyN6d',
					json_encode([
						$product
					]),
					null,
					'generic'
				]
			]
		];
		$result = $this->batch_execute($request);

		return $this->format_product_data($result, $frontend_id);

	}

	/**
	 * @param $product_id
	 *
	 * @return array|mixed
	 * @throws Exception
	 */
	public function delete_product($product_id){
		$request = [
			[
				[
					'BWarhc',
					json_encode([$product_id]),
					null,
					'generic'
				]
			]
		];

		return $this->batch_execute($request);
	}

	/**
	 * @param $frontend_id
	 * @param $image_url
	 *
	 * @return array
	 * @throws Exception
	 */
	public function upload_product_photo($frontend_id, $backend_id, $image_url) {
		if(empty($image_url)){
			throw new \InvalidArgumentException('Did not receive image URL', 'post-to-google-my-business');
		}

		$request = (string)$this->cookie_request('GET', "https://www.google.com/local/business/{$backend_id}/editprofile/products");

//		if(!preg_match('/data-mid="([0-9]+)"/', $request, $matches)){
//			throw new Exception('Could not find effective_id');
//		}
//
//		$effective_id = $matches[1];

		$dataset = $this->get_dataset($request, '1');
		if(empty($dataset[13])){
			throw new Exception('Could not find effective_id');
		}
		$effective_id = $dataset[13];

		/*
		 * {"protocolVersion":"0.8","createSessionRequest":{"fields":[{"external":{"name":"file","filename":"DSC_1313.JPG","size":4632264}},{"inlined":{"name":"effective_id","content":"106326803077400323170","contentType":"text/plain"}},{"inlined":{"name":"listing_id","content":"16924816374562983221","contentType":"text/plain"}},{"inlined":{"name":"upload_source","content":"GMB_PRODUCTS_WEB","contentType":"text/plain"}},{"inlined":{"name":"silo_id","content":"7","contentType":"text/plain"}}]}}:
		 */

		$image = $this->transport->get($image_url);
		if($image instanceof \WP_Error || empty($image['body'])){
			throw new Exception('Could not fetch image');
		}

		$image_data = $image['body'];
		//$filename = $image['filename'];
		//$extension = pathinfo($filename, PATHINFO_EXTENSION);


		$request = (string)$this->cookie_request('POST', 'https://business.google.com/local/business/_/upload/dragonfly', [
			'headers' => [
				'X-Goog-Upload-Command' => 'start',
				'Content-Type'          => 'application/x-www-form-urlencoded'
			],
			'body' => json_encode([
				'protocolVersion'      => '0.8',
				'createSessionRequest' => [
					'fields' => [
						[
							'external' => [
								'name'     => 'file',
								'filename' => uniqid('IMG_'),
							],
						],
						[
							'inlined' => [
								'name'        => 'effective_id',
								'content'     => $effective_id,
								'contentType' => 'text/plain',
							],
						],
						[
							'inlined' => [
								'name'        => 'listing_id',
								'content'     => $frontend_id,
								'contentType' => 'text/plain',
							],
						],
						[
							'inlined' => [
								'name'        => 'upload_source',
								'content'     => 'GMB_PRODUCTS_WEB',
								'contentType' => 'text/plain',
							],
						],
						[
							'inlined' => [
								'name'        => 'silo_id',
								'content'     => '7',
								'contentType' => 'text/plain',
							],
						],
					],
				],
			] )
		] );

		$body = json_decode($request, true);
		$upload_url = isset($body['sessionStatus']['externalFieldTransfers'][0]['putInfo']['url']) ? $body['sessionStatus']['externalFieldTransfers'][0]['putInfo']['url'] : false;
		if(!$upload_url){
			throw new Exception('Failed to obtain image upload URL');
		}

		$request = (string)$this->cookie_request( 'PUT', $upload_url, [
			'headers' => [
				'X-Goog-Upload-Command' => 'upload, finalize',
				'Content-Type'          => 'application/x-www-form-urlencoded'
			],
			'body'    => $image_data
		] );

		$body  = json_decode($request, true);
		$media = isset($body['sessionStatus']['additionalInfo']['uploader_service.GoogleRupioAdditionalInfo']['completionInfo']['customerSpecificInfo'] ) ? $body['sessionStatus']['additionalInfo']['uploader_service.GoogleRupioAdditionalInfo']['completionInfo']['customerSpecificInfo'] : false;
		if(!$media){
			throw new Exception('Image upload failed');
		}

		return [
			$media['image_url'],
			null,
			$media['media_key'],
			$media['image_url'],
			$media['image_url']
		];
	}

	public function get_debug_data(){
		$this->debug = true;
		$debug_data = '';
		try{
			$debug_data .= "-- Index --\n\n".$this->fetch_index()."\n\n-- /Index --\n\n";
			$this->get_all_locations();
			$debug_data .= $this->debug_data;
		}catch(Exception $e){
			$debug_data .= "\n\n-- Exception: ".$e->getMessage();
		}

		return $debug_data;
	}
}