<?php
/**
 * Bootstrap: loads the classes and wires the hooks.
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

/**
 * The plugin.
 */
final class Handover_Plugin {

	/** Parent slug of the plugin's admin pages (the Reports menu). */
	const MENU = 'edit.php?post_type=handover_report';

	/** Starts the plugin. */
	public static function init() {
		$classes = array( 'post-types', 'blocks', 'templates', 'settings', 'render', 'pdf', 'reports', 'review' );
		if ( is_admin() ) {
			$classes = array_merge( $classes, array( 'builder', 'transfer' ) );
		}
		foreach ( $classes as $class ) {
			require_once HANDOVER_PATH . 'includes/class-handover-' . $class . '.php';
		}

		Handover_Post_Types::init();
		Handover_Settings::init();
		Handover_Reports::init();
		Handover_Review::init();
		if ( is_admin() ) {
			Handover_Builder::init();
			Handover_Transfer::init();
			add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( HANDOVER_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/** On activation: register the post types so their screens work at once. */
	public static function activate() {
		require_once HANDOVER_PATH . 'includes/class-handover-post-types.php';
		Handover_Post_Types::register();
		if ( false === get_option( 'handover_settings' ) ) {
			add_option( 'handover_settings', array(), '', false );
		}
	}

	/** Reports › Add report, Templates, Settings. */
	public static function menu() {
		add_submenu_page( self::MENU, __( 'Add report', 'handover-reports' ), __( 'Add report', 'handover-reports' ), 'edit_posts', 'handover-add', array( 'Handover_Reports', 'chooser_page' ), 1 );
		add_submenu_page( self::MENU, __( 'Templates', 'handover-reports' ), __( 'Templates', 'handover-reports' ), 'manage_options', 'handover-templates', array( 'Handover_Builder', 'page' ), 2 );
		add_submenu_page( self::MENU, __( 'Report settings', 'handover-reports' ), __( 'Settings', 'handover-reports' ), 'manage_options', 'handover-settings', array( 'Handover_Settings', 'page' ), 3 );
		remove_submenu_page( self::MENU, 'post-new.php?post_type=handover_report' ); // "Add report" opens the template chooser instead
	}

	/** "Settings" and "Templates" links on the Plugins screen. */
	public static function action_links( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift(
				$links,
				'<a href="' . esc_url( self::url( 'handover-templates' ) ) . '">' . esc_html__( 'Templates', 'handover-reports' ) . '</a>',
				'<a href="' . esc_url( self::url( 'handover-settings' ) ) . '">' . esc_html__( 'Settings', 'handover-reports' ) . '</a>'
			);
		}
		return $links;
	}

	/** URL of one of the plugin's pages. */
	public static function url( $page, array $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'post_type' => 'handover_report',
					'page'      => $page,
				),
				$args
			),
			admin_url( 'edit.php' )
		);
	}

	/** Version string for an asset: the plugin version plus the file's time, so a changed file is never served from cache. */
	public static function ver( $file ) {
		$time = @filemtime( HANDOVER_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just gets the plugin version
		return HANDOVER_VERSION . ( $time ? '.' . $time : '' );
	}

	/** Is this one of the plugin's screens? */
	public static function is_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( 'handover_report' === $screen->post_type || false !== strpos( (string) $screen->id, 'handover-' ) );
	}

	/** The admin stylesheet on the plugin's screens; the scripts load where they're used. */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'handover-admin', HANDOVER_URL . 'assets/css/admin.css', array(), self::ver( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'handover-admin', HANDOVER_URL . 'assets/js/admin.js', array(), self::ver( 'assets/js/admin.js' ), true );
	}
}
