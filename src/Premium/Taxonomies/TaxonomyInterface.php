<?php

namespace PGMB\Premium\Taxonomies;

interface TaxonomyInterface {

	/**
	 *
	 *
	 * @return array|string
	 */
	public function get_args();

	/**
	 * Taxonomy key, must not exceed 32 characters and may only contain lowercase alphanumeric characters, dashes, and underscores
	 *
	 * @return string
	 */
	public function get_taxonomy_key(): string;

	/**
	 * Object type or array of object types with which the taxonomy should be associated.
	 *
	 * @return array|string
	 */
	public function get_object_type();
}