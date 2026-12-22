<?php
/**
 * Uninstall Info Cards.
 *
 * WordPress runs this file (instead of an uninstall callback) when the plugin is deleted. Version 3.0.6
 * and earlier loaded an SDK that could register an uninstall callback; that code is no longer shipped, so
 * a stale callback would make deleting the plugin fail. When this file exists, WordPress runs it instead.
 *
 * No data is deleted: blocks, ShortCodes, analytics and settings stay, as in every earlier version.
 *
 * @package InfoCards
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
