<?php
/**
 * Plugin Name:       Glass Quick Notes
 * Plugin URI:        https://www.facebook.com/share/1CJkZsQtna/
 * Description:       A fast microblog for WordPress. Post short notes from the dashboard in seconds, get a public notes page, hashtags and its own RSS feed. Created by Dulal Das.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Dulal Das
 * Author URI:        https://www.facebook.com/share/1CJkZsQtna/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       glass-quick-notes
 *
 * @package GlassQuickNotes
 */

defined( 'ABSPATH' ) || exit;

define( 'GQN_VERSION', '1.0.0' );
define( 'GQN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GQN_URL', plugin_dir_url( __FILE__ ) );

require_once GQN_DIR . 'includes/class-gqn-core.php';
require_once GQN_DIR . 'includes/class-gqn-admin.php';
require_once GQN_DIR . 'includes/class-gqn-front.php';

add_action( 'init', array( 'GQN_Core', 'register' ) );
add_action( 'plugins_loaded', function () {
	GQN_Admin::init();
	GQN_Front::init();
} );
register_activation_hook( __FILE__, function () {
	GQN_Core::register();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
