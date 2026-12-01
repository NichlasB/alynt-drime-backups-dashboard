<?php
/**
 * Fixed definition-only source catalog, not an execution capability.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/** Fixed metadata only; never loads or executes a source member. */
final class ADBP_Definition_Catalog {
	/** Exact ordered include delta; roots are a separate fixed list in the owner. */
	public static function rows() {
		return array(
			'load.php'                     => array( 56475, '3efd0934bd8a454a8d7076fbbd21504ea097a753125a48e64b8a1dad380d357a' ),
			'plugin.php'                   => array( 37123, 'd70b9e18d34ab3fe46e15548a5e8e089ea5920832f06a4d89a9d64b2f7938b0d' ),
			'class-wp-hook.php'            => array( 17584, 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e' ),
			'class-wp-filter-sentinel.php' => array( 760, '68c9c675d3805a343835728d98a0efedf0df9833cb904bebf909c7e0fda5c61c' ),
			'formatting.php'               => array( 357678, '350f6b32303915df970bb0e3ea360fcd54bb0b8a7ecc3d504c3d860ab9468d32' ),
			'functions.php'                => array( 295481, 'cac8a17e293df99f0683a88debd3ba5e5cce274183a4e9fd3c9f18375747f41c' ),
			'option.php'                   => array( 105246, 'fe3f0b7e115b2a50c31162ed6428abe4088c080b0f71b9678d84806168fe90d0' ),
			'cache.php'                    => array( 13486, 'a219c2b57cc9990b560c6b497c877db443b7e29239645a6a79b2d76839c46e19' ),
			'class-wp-object-cache.php'    => array( 17524, '1857b774bd9cfbafbd50a1b1424f7df637d202cf3f2253cda9798d4ad56f3cf0' ),
		);
	}

	/** All checked-out private helpers, including this catalog and manual entry. */
	public static function helpers() {
		return array( 'boundary-source', 'boundary-fields', 'definition-catalog', 'definition-context', 'definition-owner', 'definition-worker' );
	}
}
