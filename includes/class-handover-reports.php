<?php
/**
 * Reports: created from a template, filled in on the edit screen, previewed and exported as a PDF.
 *
 * A report keeps its own copy of the template definition (_handover_definition), taken when it's created, so later
 * template edits never change it. Its values are one array (_handover_values, keyed by block id) and its cover
 * details another (_handover_details).
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reports.
 */
final class Handover_Reports {

	const META_TEMPLATE = '_handover_template_id';
	const META_DEF      = '_handover_definition';
	const META_VALUES   = '_handover_values';
	const META_DETAILS  = '_handover_details';

	/** Hooks. */
	public static function init() {
		add_action( 'admin_post_handover_new_report', array( __CLASS__, 'handle_new' ) );
		add_action( 'admin_post_handover_preview', array( __CLASS__, 'handle_preview' ) );
		add_action( 'admin_post_handover_pdf', array( __CLASS__, 'handle_pdf' ) );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'load-post-new.php', array( __CLASS__, 'redirect_new' ) );
		add_action( 'add_meta_boxes_' . Handover_Post_Types::REPORT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . Handover_Post_Types::REPORT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . Handover_Post_Types::REPORT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Handover_Post_Types::REPORT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'edit_form_after_title', array( __CLASS__, 'after_title' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'saved_status' ), 10, 2 );
	}

	/**
	 * A report saved from its screen is "published": reports are never public, and this keeps "Draft" off the list.
	 * Whether it's ready to send is the review status (Handover_Review), not the post status.
	 */
	public static function saved_status( $data, $postarr ) {
		if ( Handover_Post_Types::REPORT === $data['post_type'] && isset( $postarr['handover_nonce'] ) && in_array( $data['post_status'], array( 'auto-draft', 'draft', 'pending', 'future' ), true ) ) {
			$data['post_status'] = 'publish';
		}
		return $data;
	}

	/* ------------------------------------------------------------------ data */

	/** A report's definition (its copy of the template). */
	public static function definition( $post_id ) {
		$def = get_post_meta( $post_id, self::META_DEF, true );
		return is_array( $def ) ? $def : array(
			'sections' => array(),
			'cover'    => '',
			'name'     => '',
		);
	}

	/** A report's values, keyed by block id. */
	public static function values( $post_id ) {
		$values = get_post_meta( $post_id, self::META_VALUES, true );
		return is_array( $values ) ? $values : array();
	}

	/** A report's cover details. */
	public static function details( $post_id ) {
		$details = get_post_meta( $post_id, self::META_DETAILS, true );
		return array_merge(
			array(
				'client'   => '',
				'website'  => '',
				'date'     => '',
				'period'   => '',
				'prepared' => '',
			),
			is_array( $details ) ? $details : array()
		);
	}

	/* ------------------------------------------------------------------ creating a report */

	/** post-new.php for reports goes to the template chooser, which creates the report with its template. */
	public static function redirect_new() {
		if ( Handover_Post_Types::REPORT === sanitize_key( wp_unslash( $_GET['post_type'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing
			wp_safe_redirect( Handover_Plugin::url( 'handover-add' ) );
			exit;
		}
	}

	/** Reports › Add report: pick a template. */
	public static function chooser_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$templates = Handover_Templates::all( true );
		?>
		<div class="wrap handover-wrap">
			<h1><?php esc_html_e( 'Add report', 'handover-reports' ); ?></h1>
			<?php if ( ! $templates ) : ?>
				<div class="handover-empty">
					<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'No templates yet', 'handover-reports' ); ?></h2>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<p><?php esc_html_e( 'A report is made from a template: the sections and blocks your team fills in. Start from a ready-made one or build your own.', 'handover-reports' ); ?></p>
						<p><a class="button button-primary button-hero" href="<?php echo esc_url( Handover_Plugin::url( 'handover-templates', array( 'action' => 'new' ) ) ); ?>"><?php esc_html_e( 'Create a template', 'handover-reports' ); ?></a></p>
					<?php else : ?>
						<p><?php esc_html_e( 'An administrator needs to create a template first, in Reports › Templates.', 'handover-reports' ); ?></p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<p class="handover-lead"><?php esc_html_e( 'Which template is this report for?', 'handover-reports' ); ?></p>
				<div class="handover-cards">
					<?php foreach ( $templates as $template ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="handover-card">
							<input type="hidden" name="action" value="handover_new_report">
							<input type="hidden" name="template" value="<?php echo esc_attr( (string) $template['id'] ); ?>">
							<?php wp_nonce_field( 'handover_new_report' ); ?>
							<h2 class="handover-card-title"><?php echo esc_html( $template['name'] ); ?></h2>
							<?php if ( '' !== $template['description'] ) : ?>
								<p class="handover-card-text"><?php echo esc_html( $template['description'] ); ?></p>
							<?php endif; ?>
							<p class="handover-card-meta">
								<?php
								/* translators: %d: number of sections */
								echo esc_html( sprintf( _n( '%d section', '%d sections', count( $template['sections'] ), 'handover-reports' ), count( $template['sections'] ) ) );
								?>
							</p>
							<button type="submit" class="button button-primary">
								<?php esc_html_e( 'Start report', 'handover-reports' ); ?>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: template name */
									echo esc_html( sprintf( __( 'from %s', 'handover-reports' ), $template['name'] ) );
									?>
								</span>
							</button>
						</form>
					<?php endforeach; ?>
				</div>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<p><a href="<?php echo esc_url( Handover_Plugin::url( 'handover-templates' ) ); ?>"><?php esc_html_e( 'Manage templates', 'handover-reports' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Creates a draft report from a template and opens it. */
	public static function handle_new() {
		check_admin_referer( 'handover_new_report' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You can\'t add reports.', 'handover-reports' ), 403 );
		}
		$template = Handover_Templates::get( absint( $_POST['template'] ?? 0 ) );
		if ( ! $template || ! $template['active'] ) {
			wp_die( esc_html__( 'That template isn\'t available.', 'handover-reports' ), 404 );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => Handover_Post_Types::REPORT,
				'post_status' => 'auto-draft', // a real report on its first save; WordPress clears abandoned ones after a week
				'post_title'  => '',
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		$def    = array(
			'name'     => $template['name'],
			'cover'    => $template['cover'],
			'sections' => $template['sections'],
		);
		$values = array();
		foreach ( $def['sections'] as $section ) {
			foreach ( $section['blocks'] as $block ) {
				$default = Handover_Blocks::default_value( $block );
				if ( null !== $default && array() !== $default && '' !== $default ) {
					$values[ $block['id'] ] = $default;
				}
			}
		}
		update_post_meta( $id, self::META_TEMPLATE, $template['id'] );
		update_post_meta( $id, self::META_DEF, wp_slash( $def ) );
		update_post_meta( $id, self::META_VALUES, wp_slash( $values ) );
		update_post_meta( $id, self::META_DETAILS, array( 'date' => wp_date( 'Y-m-d' ) ) );
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		exit;
	}

	/* ------------------------------------------------------------------ edit screen */

	/** Scripts and styles for the report screen. */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || Handover_Post_Types::REPORT !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_dequeue_script( 'autosave' ); // reports save their own fields on Save; a browser backup of the title only confuses
		wp_enqueue_media();
		wp_enqueue_script( 'handover-report', HANDOVER_URL . 'assets/js/report.js', array( 'jquery' ), Handover_Plugin::ver( 'assets/js/report.js' ), true );
		wp_localize_script(
			'handover-report',
			'handoverReport',
			array(
				'choose' => __( 'Add images', 'handover-reports' ),
				'use'    => __( 'Add to report', 'handover-reports' ),
			)
		);
	}

	/** One box for the cover details, one per section, and the side box with preview and PDF. */
	public static function meta_boxes( $post ) {
		remove_meta_box( 'submitdiv', Handover_Post_Types::REPORT, 'side' );
		add_meta_box( 'handover-report', __( 'Report', 'handover-reports' ), array( __CLASS__, 'box_report' ), null, 'side', 'high' );
		add_meta_box( 'handover-details', __( 'Client and report', 'handover-reports' ), array( __CLASS__, 'box_details' ), null, 'normal', 'high' );
		foreach ( self::definition( $post->ID )['sections'] as $section ) {
			add_meta_box( 'handover-' . $section['id'], $section['title'], array( __CLASS__, 'box_section' ), null, 'normal', 'high', array( 'section' => $section ) );
		}
	}

	/** Template name under the title. */
	public static function after_title( $post ) {
		if ( Handover_Post_Types::REPORT !== $post->post_type ) {
			return;
		}
		$def = self::definition( $post->ID );
		if ( '' !== (string) ( $def['name'] ?? '' ) ) {
			/* translators: %s: template name */
			echo '<p class="handover-template-name">' . esc_html( sprintf( __( 'Template: %s', 'handover-reports' ), $def['name'] ) ) . '</p>';
		}
	}

	/** Side box: save, preview, PDF, trash. */
	public static function box_report( $post ) {
		$saved = 'auto-draft' !== $post->post_status;
		$can   = Handover_Review::can_edit( $post->ID );
		wp_nonce_field( 'handover_save_' . $post->ID, 'handover_nonce' );
		echo '<div class="handover-report-box">';
		if ( $can ) {
			echo '<p><button type="submit" name="save" id="publish" class="button button-primary button-large handover-save">' . esc_html__( 'Save report', 'handover-reports' ) . '</button></p>';
		}
		do_action( 'handover_report_box', $post );
		if ( $saved ) {
			echo '<p class="handover-actions">';
			echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( self::action_url( 'handover_preview', $post->ID ) ) . '">' . esc_html__( 'Preview', 'handover-reports' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'handover-reports' ) . '</span></a> ';
			echo '<a class="button" href="' . esc_url( self::action_url( 'handover_pdf', $post->ID ) ) . '">' . esc_html__( 'Download PDF', 'handover-reports' ) . '</a>';
			echo '</p>';
			echo '<p class="description">' . esc_html__( 'Preview and PDF show the last saved version.', 'handover-reports' ) . '</p>';
		}
		if ( current_user_can( 'delete_post', $post->ID ) ) {
			echo '<p class="handover-trash"><a class="submitdelete" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to Trash', 'handover-reports' ) . '</a></p>';
		}
		echo '</div>';
	}

	/** Cover details. */
	public static function box_details( $post ) {
		$d    = self::details( $post->ID );
		$lock = ! Handover_Review::can_edit( $post->ID );
		$rows = array(
			'client'   => array( __( 'Client', 'handover-reports' ), 'text', __( 'Acme Bakery', 'handover-reports' ) ),
			'website'  => array( __( 'Website', 'handover-reports' ), 'url', 'https://' ),
			'date'     => array( __( 'Report date', 'handover-reports' ), 'date', '' ),
			'period'   => array( __( 'Period', 'handover-reports' ), 'text', __( 'e.g. October 2026', 'handover-reports' ) ),
			'prepared' => array( __( 'Prepared by', 'handover-reports' ), 'text', (string) Handover_Settings::get( 'company' ) ),
		);
		echo '<fieldset' . ( $lock ? ' disabled' : '' ) . '><table class="handover-facts-input"><tbody>';
		foreach ( $rows as $key => $row ) {
			printf(
				'<tr><th scope="row"><label for="handover-d-%1$s">%2$s</label></th><td><input type="%3$s" class="regular-text" id="handover-d-%1$s" name="handover[d][%1$s]" value="%4$s" placeholder="%5$s"></td></tr>',
				esc_attr( $key ),
				esc_html( $row[0] ),
				esc_attr( $row[1] ),
				esc_attr( $d[ $key ] ),
				esc_attr( $row[2] )
			);
		}
		echo '</tbody></table></fieldset>';
	}

	/** One section's blocks. */
	public static function box_section( $post, $box ) {
		$section = $box['args']['section'];
		$values  = self::values( $post->ID );
		$lock    = ! Handover_Review::can_edit( $post->ID );
		if ( '' !== $section['intro'] ) {
			echo '<p class="handover-section-intro">' . esc_html( $section['intro'] ) . '</p>';
		}
		if ( ! $section['blocks'] ) {
			echo '<p class="description">' . esc_html__( 'This section has no blocks.', 'handover-reports' ) . '</p>';
		}
		echo '<fieldset' . ( $lock ? ' disabled' : '' ) . '>';
		foreach ( $section['blocks'] as $block ) {
			echo '<div class="handover-block handover-block-' . esc_attr( $block['type'] ) . '">';
			if ( '' !== $block['label'] ) {
				echo '<h3 class="handover-block-label">' . esc_html( $block['label'] ) . '</h3>';
			}
			if ( '' !== $block['help'] ) {
				echo '<p class="description handover-block-help">' . esc_html( $block['help'] ) . '</p>';
			}
			Handover_Blocks::input( $block, $values[ $block['id'] ] ?? null, 'handover[v][' . $block['id'] . ']' );
			echo '</div>';
		}
		echo '</fieldset>';
	}

	/** Saves the cover details and values, each cleaned against the report's own definition. */
	public static function save( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! isset( $_POST['handover_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['handover_nonce'] ) ), 'handover_save_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! Handover_Review::can_edit( $post_id ) ) {
			return;
		}
		$posted = isset( $_POST['handover'] ) && is_array( $_POST['handover'] ) ? wp_unslash( $_POST['handover'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned below, by its block type

		$d       = is_array( $posted['d'] ?? null ) ? $posted['d'] : array();
		$details = array(
			'client'   => Handover_Blocks::line( $d['client'] ?? '' ),
			'website'  => Handover_Blocks::url( $d['website'] ?? '' ),
			'date'     => Handover_Blocks::date( $d['date'] ?? '' ),
			'period'   => Handover_Blocks::line( $d['period'] ?? '', 100 ),
			'prepared' => Handover_Blocks::line( $d['prepared'] ?? '' ),
		);
		update_post_meta( $post_id, self::META_DETAILS, wp_slash( $details ) );

		$raw    = is_array( $posted['v'] ?? null ) ? $posted['v'] : array();
		$values = array();
		foreach ( self::definition( $post_id )['sections'] as $section ) {
			foreach ( $section['blocks'] as $block ) {
				$value = Handover_Blocks::sanitize_value( $block, $raw[ $block['id'] ] ?? null );
				if ( null !== $value && array() !== $value && '' !== $value ) {
					$values[ $block['id'] ] = $value;
				}
			}
		}
		update_post_meta( $post_id, self::META_VALUES, wp_slash( $values ) );

		// A report with no title is named after its client and template.
		if ( '' === trim( $post->post_title ) ) {
			$def   = self::definition( $post_id );
			$title = trim( implode( ' – ', array_filter( array( $details['client'] ? $details['client'] : ( $details['website'] ? wp_parse_url( $details['website'], PHP_URL_HOST ) : '' ), $def['name'] ?? '' ) ) ) );
			if ( '' !== $title ) {
				remove_action( 'save_post_' . Handover_Post_Types::REPORT, array( __CLASS__, 'save' ), 10 );
				wp_update_post(
					array(
						'ID'         => $post_id,
						'post_title' => $title,
					)
				);
				add_action( 'save_post_' . Handover_Post_Types::REPORT, array( __CLASS__, 'save' ), 10, 2 );
			}
		}
		do_action( 'handover_report_saved', $post_id );
	}

	/** Title placeholder. */
	public static function title_placeholder( $text, $post ) {
		return Handover_Post_Types::REPORT === $post->post_type ? __( 'Report title (left empty: client and template)', 'handover-reports' ) : $text;
	}

	/** "Report saved." messages. */
	public static function messages( $messages ) {
		$saved                                   = __( 'Report saved.', 'handover-reports' );
		$messages[ Handover_Post_Types::REPORT ] = array_fill( 1, 10, $saved );
		return $messages;
	}

	/* ------------------------------------------------------------------ list */

	/** Columns: title, template, client, website, date. */
	public static function columns( $columns ) {
		$out = array(
			'cb'                => $columns['cb'] ?? '',
			'title'             => __( 'Report', 'handover-reports' ),
			'handover_template' => __( 'Template', 'handover-reports' ),
			'handover_client'   => __( 'Client', 'handover-reports' ),
			'handover_website'  => __( 'Website', 'handover-reports' ),
			'handover_date'     => __( 'Report date', 'handover-reports' ),
		);
		return apply_filters( 'handover_report_columns', $out );
	}

	/** One column's cell. */
	public static function column( $column, $post_id ) {
		$details = self::details( $post_id );
		switch ( $column ) {
			case 'handover_template':
				echo esc_html( (string) ( self::definition( $post_id )['name'] ?? '' ) );
				break;
			case 'handover_client':
				echo esc_html( '' !== $details['client'] ? $details['client'] : '—' );
				break;
			case 'handover_website':
				echo $details['website'] ? '<a href="' . esc_url( $details['website'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) wp_parse_url( $details['website'], PHP_URL_HOST ) ) . '</a>' : '—';
				break;
			case 'handover_date':
				echo esc_html( $details['date'] ? date_i18n( get_option( 'date_format' ), strtotime( $details['date'] ) ) : '—' );
				break;
		}
		do_action( 'handover_report_column', $column, $post_id );
	}

	/** Preview and PDF in the list's row actions. */
	public static function row_actions( $actions, $post ) {
		if ( Handover_Post_Types::REPORT !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		$actions['handover_preview'] = '<a href="' . esc_url( self::action_url( 'handover_preview', $post->ID ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'handover-reports' ) . '</a>';
		$actions['handover_pdf']     = '<a href="' . esc_url( self::action_url( 'handover_pdf', $post->ID ) ) . '">' . esc_html__( 'PDF', 'handover-reports' ) . '</a>';
		return $actions;
	}

	/* ------------------------------------------------------------------ preview and PDF */

	/** Nonced admin-post URL for preview or PDF. */
	public static function action_url( $action, $post_id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&report=' . (int) $post_id ), $action . '_' . (int) $post_id );
	}

	/** The report a preview or PDF request is for, after the nonce and capability checks. */
	private static function requested_report( $action ) {
		$post_id = absint( $_GET['report'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked on the next line
		check_admin_referer( $action . '_' . $post_id );
		$post = get_post( $post_id );
		if ( ! $post || Handover_Post_Types::REPORT !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You can\'t view this report.', 'handover-reports' ), 403 );
		}
		return $post_id;
	}

	/** The report in the browser. */
	public static function handle_preview() {
		$post_id = self::requested_report( 'handover_preview' );
		nocache_headers();
		echo Handover_PDF::render_html( Handover_Render::data( $post_id ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the report template escapes every value
		exit;
	}

	/** The report as a PDF download. */
	public static function handle_pdf() {
		Handover_PDF::download( Handover_Render::data( self::requested_report( 'handover_pdf' ) ) );
	}
}
