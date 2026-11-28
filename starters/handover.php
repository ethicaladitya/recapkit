<?php
/**
 * Starter: project handover.
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

$handover_items = static function ( array $labels ) {
	return array_map(
		static function ( $label ) {
			return array( 'label' => $label );
		},
		$labels
	);
};

return array(
	'name'        => __( 'Project handover', 'handover-reports' ),
	'description' => __( 'Everything a client needs when a new website goes live.', 'handover-reports' ),
	'cover'       => __( 'Project Handover', 'handover-reports' ),
	'sections'    => array(
		array(
			'title'  => __( 'Project summary', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'facts',
					'label'  => __( 'Project', 'handover-reports' ),
					'config' => array( 'rows' => $handover_items( array( __( 'Project', 'handover-reports' ), __( 'Launch date', 'handover-reports' ), __( 'Live address', 'handover-reports' ), __( 'Hosting', 'handover-reports' ) ) ) ),
				),
				array(
					'type'  => 'text',
					'label' => __( 'Overview', 'handover-reports' ),
				),
			),
		),
		array(
			'title'  => __( 'What was delivered', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'checklist',
					'label'  => __( 'Launch checklist', 'handover-reports' ),
					'config' => array(
						'notes' => true,
						'items' => $handover_items(
							array(
								__( 'Design signed off', 'handover-reports' ),
								__( 'Content added and proofread', 'handover-reports' ),
								__( 'Contact forms tested', 'handover-reports' ),
								__( 'Mobile layouts checked', 'handover-reports' ),
								__( 'Search engine basics set up', 'handover-reports' ),
								__( 'Analytics installed', 'handover-reports' ),
								__( 'Backups scheduled', 'handover-reports' ),
								__( 'Training given', 'handover-reports' ),
							)
						),
					),
				),
			),
		),
		array(
			'title'  => __( 'Accounts and access', 'handover-reports' ),
			'intro'  => __( 'Where each service lives and who owns it. Passwords are shared separately, never in this report.', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'table',
					'label'  => __( 'Services', 'handover-reports' ),
					'help'   => __( 'Never put passwords in a report.', 'handover-reports' ),
					'config' => array( 'columns' => $handover_items( array( __( 'Service', 'handover-reports' ), __( 'Address', 'handover-reports' ), __( 'Account owner', 'handover-reports' ), __( 'Notes', 'handover-reports' ) ) ) ),
				),
			),
		),
		array(
			'title'  => __( 'Looking after your site', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'  => 'text',
					'label' => __( 'How to', 'handover-reports' ),
				),
				array(
					'type'  => 'links',
					'label' => __( 'Guides and recordings', 'handover-reports' ),
				),
				array(
					'type'   => 'note',
					'label'  => __( 'Support', 'handover-reports' ),
					'config' => array( 'content' => __( 'Need a hand? Reply to the email this report came with and we will get back to you within one working day.', 'handover-reports' ) ),
				),
			),
		),
		array(
			'title'  => __( 'Sign-off', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'signoff',
					'label'  => __( 'Sign-off', 'handover-reports' ),
					'config' => array( 'parties' => $handover_items( array( __( 'Delivered by', 'handover-reports' ), __( 'Accepted by', 'handover-reports' ) ) ) ),
				),
			),
		),
	),
);
