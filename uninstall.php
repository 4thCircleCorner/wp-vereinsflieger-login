<?php
/**
 * Removes the plugin settings when the plugin is deleted.
 *
 * User meta (vfl_uid, vfl_memberid, ...) is kept, so users stay linked
 * to their Vereinsflieger account if the plugin is installed again.
 *
 * @package Vereinsflieger_Login
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'vfl_settings' );
delete_site_option( 'vfl_settings' );
