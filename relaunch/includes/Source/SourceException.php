<?php
namespace Relaunch\Source;

defined( 'ABSPATH' ) || exit;

class SourceException extends \RuntimeException {

	/** @var string */
	public $error_code;

	public function __construct( $message, $error_code = '', $http_status = 0 ) {
		parent::__construct( $message, (int) $http_status );
		$this->error_code = $error_code;
	}
}
