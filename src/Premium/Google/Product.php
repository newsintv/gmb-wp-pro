<?php


namespace PGMB\Premium\Google;


class Product implements \JsonSerializable {
	private $product_name;
	private $product_description;
	private $product_price;
	private $product_category;

	private $product_high_price;
	private $product_currency;

	private $image_data;

	private $product_cta;

	private $product_id = null;

	public function __construct($product_name, $product_description, $product_price, $product_category, $product_currency = 'USD'){
		if(empty($product_name)){
			throw new \InvalidArgumentException(__("Product name can't be empty", 'post-to-google-my-business'));
		}

		if(!empty($product_price) && !is_numeric($product_price)){
			throw new \InvalidArgumentException(__('Invalid product price', 'post-to-google-my-business'));
		}

		if(empty($product_category)){
			throw new \InvalidArgumentException(__("Product category can't be empty", 'post-to-google-my-business'));
		}

		$this->product_name = $product_name;
		$this->product_description = $product_description;
		$this->product_price = $product_price;
		$this->product_category = $product_category;
		$this->product_currency = $product_currency;
	}

	public function add_image($image_data){
		$this->image_data = $image_data;
	}

	public function add_CTA($url){
		$this->product_cta = [
			$url,
			'VISIT_SITE'
		];
	}


	private function get_product_price($higher = false){
		$price = $higher && $this->product_high_price ? $this->product_high_price : $this->product_price;
		$parts = explode( '.', (string)$price);

		$before_sep = (int)$parts[0];
		$after_sep = isset($parts[1]) ? (int)substr($parts[1].'000000000', 0, 9 ) : null;

		return [
			$this->product_currency,
			$before_sep,
			$after_sep
		];
	}

	public function set_currency($currency){
		$this->product_currency = $currency;
	}

	public function set_product_id($product_id){
		$this->product_id = $product_id;
	}

	public function set_price_range($higher){
		if(!is_numeric($higher)){
			throw new \InvalidArgumentException(__('Max price is not a number', 'post-to-google-my-business'));
		}
		$this->product_high_price = $higher;
	}

	public function jsonSerialize() {
		if(!$this->image_data){
			throw new \Exception(__('No image, image is required for Products', 'post-to-google-my-business'));
		}
		return [
			$this->product_id,
			$this->product_name,
			$this->product_description ?: null,
			$this->product_category,
			$this->product_price ? [
				$this->get_product_price(),
				$this->get_product_price(true)
			]: null,
			$this->image_data,
			( $this->product_cta ?: null )
		];
	}
}
