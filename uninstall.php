<?php
/**
 * Removes Horseman settings when the plugin is deleted. Product pages are
 * left in place so links keep working; delete them from Products if wanted.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'horseman_connection' );
