<?php
/**
 * Starter: monthly website care report.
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
	'name'        => __( 'Monthly website care', 'handover-reports' ),
	'description' => __( 'What was updated, checked and improved this month, with the numbers.', 'handover-reports' ),
	'cover'       => __( 'Website Care Report', 'handover-reports' ),
	'sections'    => array(
		array(
			'title'  => __( 'This month at a glance', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'callout',
					'label'  => __( 'Highlight', 'handover-reports' ),
					'help'   => __( 'One or two sentences the client should read even if they read nothing else.', 'handover-reports' ),
					'config' => array(
						'tone'        => 'success',
						'placeholder' => __( 'Everything is up to date and the site is 18% faster than last month.', 'handover-reports' ),
					),
				),
				array(
					'type'   => 'facts',
					'label'  => __( 'Plan details', 'handover-reports' ),
					'config' => array( 'rows' => $handover_items( array( __( 'Care plan', 'handover-reports' ), __( 'Hours used', 'handover-reports' ), __( 'Next review', 'handover-reports' ) ) ) ),
				),
				array(
					'type'  => 'text',
					'label' => __( 'Summary', 'handover-reports' ),
				),
			),
		),
		array(
			'title'  => __( 'Updates and maintenance', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'checklist',
					'label'  => __( 'Routine checks', 'handover-reports' ),
					'config' => array(
						'notes' => true,
						'items' => $handover_items(
							array(
								__( 'WordPress updated', 'handover-reports' ),
								__( 'Plugins updated', 'handover-reports' ),
								__( 'Theme updated', 'handover-reports' ),
								__( 'Backups checked and restorable', 'handover-reports' ),
								__( 'Uptime monitored', 'handover-reports' ),
								__( 'Security scan run', 'handover-reports' ),
								__( 'Forms tested', 'handover-reports' ),
								__( 'Broken links checked', 'handover-reports' ),
							)
						),
					),
				),
				array(
					'type'   => 'table',
					'label'  => __( 'Updates applied', 'handover-reports' ),
					'config' => array( 'columns' => $handover_items( array( __( 'Name', 'handover-reports' ), __( 'From', 'handover-reports' ), __( 'To', 'handover-reports' ) ) ) ),
				),
			),
		),
		array(
			'title'  => __( 'Performance', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'metrics',
					'label'  => __( 'Compared with last month', 'handover-reports' ),
					'config' => array(
						'before'  => __( 'Last month', 'handover-reports' ),
						'after'   => __( 'This month', 'handover-reports' ),
						'metrics' => array(
							array(
								'label'  => __( 'Uptime', 'handover-reports' ),
								'unit'   => '%',
								'better' => 'up',
							),
							array(
								'label'  => __( 'Page load time', 'handover-reports' ),
								'unit'   => 's',
								'better' => 'down',
							),
							array(
								'label'  => __( 'Performance score', 'handover-reports' ),
								'unit'   => '',
								'better' => 'up',
							),
							array(
								'label'  => __( 'Visitors', 'handover-reports' ),
								'unit'   => '',
								'better' => 'up',
							),
						),
					),
				),
			),
		),
		array(
			'title'  => __( 'Work done', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'table',
					'label'  => __( 'Tasks', 'handover-reports' ),
					'config' => array( 'columns' => $handover_items( array( __( 'Date', 'handover-reports' ), __( 'Task', 'handover-reports' ), __( 'Time', 'handover-reports' ) ) ) ),
				),
			),
		),
		array(
			'title'  => __( 'Recommendations', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'  => 'text',
					'label' => __( 'What we suggest next', 'handover-reports' ),
				),
				array(
					'type'  => 'links',
					'label' => __( 'Helpful links', 'handover-reports' ),
				),
			),
		),
	),
);
