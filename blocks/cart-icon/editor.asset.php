<?php
/**
 * Editor script dependencies for the Cart Icon block (no build step).
 *
 * @package Cartexa
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array(
		'wp-block-editor',
		'wp-blocks',
		'wp-components',
		'wp-element',
		'wp-i18n',
		'wp-server-side-render',
	),
	'version'      => CARTEXA_VERSION,
);
