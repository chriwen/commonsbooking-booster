<?php
// Shows Errors in Backend
use CommonsBooking\Plugin;

add_action( 'admin_notices', array( Plugin::class, 'renderError' ) );

// Initialize booking codes table
register_activation_hook( COMMONSBOOKING_PLUGIN_FILE, array( Plugin::class, 'activation' ) );

// Do action upon module deactivation
register_deactivation_hook( COMMONSBOOKING_PLUGIN_FILE, array( Plugin::class, 'deactivation' ) );

// Booster: deleting the plugin also removes the tables, options and cron jobs of the booster. Data of the original
// (posts, postmeta, options) stays as before, the booster only owns its own tables.
register_uninstall_hook( COMMONSBOOKING_PLUGIN_FILE, array( \CommonsBooking\Service\Booster\Booster::class, 'purge' ) );


$cbPlugin = new Plugin();

require_once __DIR__ . '/Users.php';
require_once __DIR__ . '/TemplateParser.php';
require_once __DIR__ . '/Shortcodes.php';
require_once __DIR__ . '/Template.php';

$cbPlugin->init();
$cbPlugin->initRoutes();
$cbPlugin->initBookingcodes();
