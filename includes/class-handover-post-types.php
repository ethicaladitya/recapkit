<?php
/**
 * The two post types: reports, and the templates they're made from. Neither is public.
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types.
 */
final class Handover_Post_Types {

	const REPORT   = 'handover_report';
	const TEMPLATE = 'handover_template';

	/** Hooks. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/** Registers both post types. */
	public static function register() {
		register_post_type(
			self::REPORT,
			array(
				'labels'              => array(
					'name'               => __( 'Reports', 'handover-reports' ),
					'singular_name'      => __( 'Report', 'handover-reports' ),
					'menu_name'          => __( 'Reports', 'handover-reports' ),
					'all_items'          => __( 'All reports', 'handover-reports' ),
					'add_new'            => __( 'Add report', 'handover-reports' ),
					'add_new_item'       => __( 'Add report', 'handover-reports' ),
					'edit_item'          => __( 'Edit report', 'handover-reports' ),
					'new_item'           => __( 'New report', 'handover-reports' ),
					'search_items'       => __( 'Search reports', 'handover-reports' ),
					'not_found'          => __( 'No reports yet.', 'handover-reports' ),
					'not_found_in_trash' => __( 'No reports in the Trash.', 'handover-reports' ),
					'item_updated'       => __( 'Report saved.', 'handover-reports' ),
					'item_published'     => __( 'Report saved.', 'handover-reports' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false, // the classic edit screen with the report's own fields
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'has_archive'         => false,
				'menu_icon'           => 'dashicons-media-document',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'author', 'revisions' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		register_post_type(
			self::TEMPLATE,
			array(
				'labels'              => array(
					'name'          => __( 'Templates', 'handover-reports' ),
					'singular_name' => __( 'Template', 'handover-reports' ),
				),
				'public'              => false,
				'show_ui'             => false, // edited in Reports › Templates
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'page',
				'capabilities'        => array( 'create_posts' => 'manage_options' ),
				'map_meta_cap'        => true,
			)
		);
	}
}
