<?php
/**
 * Plugin Name:       Handover – Service Reports for Agencies
 * Plugin URI:        https://github.com/ethicaladitya/wp-handover-reports
 * Description:       Build report templates from simple blocks, fill them in for each client and send a branded PDF.
 * Version:           1.1.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Aditya Shah
 * Author URI:        https://github.com/ethicaladitya
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       handover-reports
 * Domain Path:       /languages
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

define( 'HANDOVER_VERSION', '1.1.1' );
define( 'HANDOVER_FILE', __FILE__ );
define( 'HANDOVER_PATH', plugin_dir_path( __FILE__ ) );
define( 'HANDOVER_URL', plugin_dir_url( __FILE__ ) );

require_once HANDOVER_PATH . 'includes/class-handover-plugin.php';

register_activation_hook( __FILE__, array( 'Handover_Plugin', 'activate' ) );

Handover_Plugin::init();
