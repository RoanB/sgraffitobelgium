<?php

declare(strict_types=1);

/**
 * Shared response component for API export documents
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Catalogue_Export_Response implements \Skeleton\Application\Api\ComponentInterface {

	/**
	 * Response body
	 *
	 * @access protected
	 * @var string $content
	 */
	protected string $content = '';

	/**
	 * Content-Type header
	 *
	 * @access protected
	 * @var string $content_type
	 */
	protected string $content_type = 'application/json; charset=utf-8';

	/**
	 * Constructor
	 *
	 * @access public
	 * @param string $content Response body
	 */
	public function __construct(string $content = '') {
		$this->content = $content;
	}

	/**
	 * Get the OpenAPI media type
	 *
	 * @access public
	 * @return \Skeleton\Application\Api\Media\Type $media_type
	 */
	public function get_openapi_media_type(): \Skeleton\Application\Api\Media\Type {
		$media_type = new \Skeleton\Application\Api\Media\Type();
		$media_type->type = 'object';
		$media_type->value_type = static::class;
		return $media_type;
	}

	/**
	 * Get the OpenAPI content type
	 *
	 * @access public
	 * @return string $content_type
	 */
	public function get_openapi_content_type(): string {
		return $this->content_type;
	}

	/**
	 * Get the component name
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_openapi_component_name(): string {
		return 'Export';
	}

	/**
	 * Get OpenAPI component properties
	 *
	 * @access public
	 * @return array $properties
	 */
	public function get_openapi_component_properties(): array {
		return [];
	}

	/**
	 * Get additional OpenAPI properties
	 *
	 * @access public
	 * @return \Skeleton\Application\Api\Media\Type|null $properties
	 */
	public function get_openapi_additional_properties(): ?\Skeleton\Application\Api\Media\Type {
		return null;
	}

	/**
	 * Get component description
	 *
	 * @access public
	 * @return string $description
	 */
	public function get_openapi_description(): string {
		return 'Exported catalogue document';
	}

	/**
	 * Get component example
	 *
	 * @access public
	 * @return array $example
	 */
	public function get_openapi_example(): array {
		return [];
	}

	/**
	 * Get component info
	 *
	 * @access public
	 * @return array $info
	 */
	public function get_openapi_component_info(): array {
		return [];
	}

	/**
	 * Output the response
	 *
	 * @access public
	 */
	public function output_openapi_component_info(): void {
		header('Content-Type: ' . $this->content_type);
		echo $this->content;
	}
}
