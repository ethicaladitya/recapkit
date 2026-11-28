<?php
/**
 * Starter: blank (one section with a text block).
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

return array(
	'name'        => __( 'Blank', 'handover-reports' ),
	'description' => __( 'One section with a text block. Build the rest yourself.', 'handover-reports' ),
	'cover'       => __( 'Report', 'handover-reports' ),
	'sections'    => array(
		array(
			'title'  => __( 'Summary', 'handover-reports' ),
			'blocks' => array(
				array(
					'type'  => 'text',
					'label' => __( 'Summary', 'handover-reports' ),
				),
			),
		),
	),
);
