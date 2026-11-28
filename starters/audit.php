<?php
/**
 * Starter: website audit.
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
	'name'        => __( 'Website audit', 'handover-reports' ),
	'description' => __( 'Findings, scores against targets and what to fix first.', 'handover-reports' ),
	'cover'       => __( 'Website Audit', 'handover-reports' ),
	'sections'    => array(
		array(
			'title'  => __( 'Summary', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'callout',
					'label'  => __( 'Key finding', 'handover-reports' ),
					'config' => array(
						'tone'        => 'warning',
						'placeholder' => __( 'The biggest issue, and why it matters.', 'handover-reports' ),
					),
				),
				array(
					'type'   => 'metrics',
					'label'  => __( 'Scores', 'handover-reports' ),
					'config' => array(
						'before'  => __( 'Now', 'handover-reports' ),
						'after'   => __( 'Target', 'handover-reports' ),
						'metrics' => array(
							array(
								'label'  => __( 'Performance', 'handover-reports' ),
								'unit'   => '',
								'better' => 'up',
							),
							array(
								'label'  => __( 'Accessibility', 'handover-reports' ),
								'unit'   => '',
								'better' => 'up',
							),
							array(
								'label'  => __( 'Search engine basics', 'handover-reports' ),
								'unit'   => '',
								'better' => 'up',
							),
							array(
								'label'  => __( 'Page weight', 'handover-reports' ),
								'unit'   => 'MB',
								'better' => 'down',
							),
						),
					),
				),
			),
		),
		array(
			'title'  => __( 'Findings', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'table',
					'label'  => __( 'Findings', 'handover-reports' ),
					'config' => array( 'columns' => $handover_items( array( __( 'Area', 'handover-reports' ), __( 'Finding', 'handover-reports' ), __( 'Priority', 'handover-reports' ), __( 'Recommendation', 'handover-reports' ) ) ) ),
				),
				array(
					'type'   => 'checklist',
					'label'  => __( 'Checks', 'handover-reports' ),
					'config' => array(
						'notes' => true,
						'items' => $handover_items(
							array(
								__( 'Secure connection (HTTPS) everywhere', 'handover-reports' ),
								__( 'Works well on phones', 'handover-reports' ),
								__( 'Images sized and compressed', 'handover-reports' ),
								__( 'Software up to date', 'handover-reports' ),
								__( 'Backups in place', 'handover-reports' ),
								__( 'Readable text contrast', 'handover-reports' ),
							)
						),
					),
				),
			),
		),
		array(
			'title'  => __( 'Screenshots', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'   => 'images',
					'label'  => __( 'Screenshots', 'handover-reports' ),
					'config' => array( 'columns' => 2 ),
				),
			),
		),
		array(
			'title'  => __( 'Next steps', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'  => 'text',
					'label' => __( 'Plan', 'handover-reports' ),
				),
			),
		),
	),
);
