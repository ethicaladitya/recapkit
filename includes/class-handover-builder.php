<?php
/**
 * Reports › Templates: the list of templates, the starters to begin from, and the template builder.
 *
 * The builder is a script (assets/js/builder.js) that edits the definition as JSON and posts it back here, where it's
 * cleaned by Handover_Templates::sanitize().
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Templates screen.
 */
final class Handover_Builder {

	/** Hooks. */
	public static function init() {
		foreach ( array( 'create', 'save', 'action', 'preview' ) as $action ) {
			add_action( 'admin_post_handover_template_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/** Stops anyone who can't manage templates. */
	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You can\'t manage report templates.', 'handover-reports' ), 403 );
		}
	}

	/** The template being edited, from the URL. */
	private static function editing() {
		return absint( $_GET['template'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen state
	}

	/** The builder script, only on the builder. */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'handover-templates' ) || 'edit' !== sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen state
			return;
		}
		$template = Handover_Templates::get( self::editing() );
		if ( ! $template ) {
			return;
		}
		$types = array();
		foreach ( Handover_Blocks::types() as $key => $type ) {
			$types[ $key ] = array(
				'label' => $type[0],
				'about' => $type[1],
				'icon'  => $type[2],
			);
		}
		wp_enqueue_script( 'handover-builder', HANDOVER_URL . 'assets/js/builder.js', array( 'jquery', 'jquery-ui-sortable', 'wp-a11y' ), Handover_Plugin::ver( 'assets/js/builder.js' ), true );
		wp_localize_script(
			'handover-builder',
			'handoverBuilder',
			array(
				'definition' => array( 'sections' => $template['sections'] ),
				'types'      => $types,
				'limits'     => array(
					'sections' => Handover_Templates::LIMITS['sections'],
					'blocks'   => Handover_Templates::LIMITS['blocks'],
					'items'    => Handover_Blocks::LIMITS['items'],
				),
				'i18n'       => self::strings(),
			)
		);
	}

	/** Builder strings. */
	private static function strings() {
		return array(
			'section'       => __( 'Section', 'handover-reports' ),
			'sectionTitle'  => __( 'Section title', 'handover-reports' ),
			'intro'         => __( 'Introduction (optional, printed under the title)', 'handover-reports' ),
			'addSection'    => __( 'Add section', 'handover-reports' ),
			'addBlock'      => __( 'Add block', 'handover-reports' ),
			'chooseBlock'   => __( 'Choose a block', 'handover-reports' ),
			'cancel'        => __( 'Cancel', 'handover-reports' ),
			'moveUp'        => __( 'Move up', 'handover-reports' ),
			'moveDown'      => __( 'Move down', 'handover-reports' ),
			'remove'        => __( 'Remove', 'handover-reports' ),
			'edit'          => __( 'Edit', 'handover-reports' ),
			'done'          => __( 'Done', 'handover-reports' ),
			'drag'          => __( 'Drag to reorder', 'handover-reports' ),
			'label'         => __( 'Label', 'handover-reports' ),
			'labelHelp'     => __( 'Shown above the block in the report and on the report screen.', 'handover-reports' ),
			'help'          => __( 'Help for whoever fills it in (not printed)', 'handover-reports' ),
			'placeholder'   => __( 'Placeholder', 'handover-reports' ),
			'defaultText'   => __( 'Starting text (each new report begins with it)', 'handover-reports' ),
			'content'       => __( 'Text (the same in every report; basic HTML allowed)', 'handover-reports' ),
			'rows'          => __( 'Rows', 'handover-reports' ),
			'items'         => __( 'Items', 'handover-reports' ),
			'columns'       => __( 'Columns', 'handover-reports' ),
			'measures'      => __( 'Measures', 'handover-reports' ),
			'parties'       => __( 'Who signs', 'handover-reports' ),
			'links'         => __( 'Links every new report starts with', 'handover-reports' ),
			'addRow'        => __( 'Add row', 'handover-reports' ),
			'addItem'       => __( 'Add item', 'handover-reports' ),
			'addColumn'     => __( 'Add column', 'handover-reports' ),
			'addMeasure'    => __( 'Add measure', 'handover-reports' ),
			'addParty'      => __( 'Add person', 'handover-reports' ),
			'addLink'       => __( 'Add link', 'handover-reports' ),
			'notes'         => __( 'Allow a note on each item', 'handover-reports' ),
			'unit'          => __( 'Unit', 'handover-reports' ),
			'better'        => __( 'Better when', 'handover-reports' ),
			'higher'        => __( 'Higher', 'handover-reports' ),
			'lower'         => __( 'Lower', 'handover-reports' ),
			'neither'       => __( 'Neither', 'handover-reports' ),
			'beforeLabel'   => __( 'First column title (default: Before)', 'handover-reports' ),
			'afterLabel'    => __( 'Second column title (default: After)', 'handover-reports' ),
			'perRow'        => __( 'Images per row', 'handover-reports' ),
			'tone'          => __( 'Colour', 'handover-reports' ),
			'tones'         => array(
				'info'    => __( 'Accent', 'handover-reports' ),
				'success' => __( 'Green', 'handover-reports' ),
				'warning' => __( 'Amber', 'handover-reports' ),
				'danger'  => __( 'Red', 'handover-reports' ),
			),
			'title'         => __( 'Title', 'handover-reports' ),
			'url'           => __( 'URL', 'handover-reports' ),
			'empty'         => __( 'No blocks yet.', 'handover-reports' ),
			'noSections'    => __( 'No sections yet. Add one to start.', 'handover-reports' ),
			'confirmRemove' => __( 'Remove this section and its blocks?', 'handover-reports' ),
			'moved'         => __( 'Moved.', 'handover-reports' ),
			'removed'       => __( 'Removed.', 'handover-reports' ),
			'added'         => __( 'Added.', 'handover-reports' ),
			'unsaved'       => __( 'You have unsaved changes.', 'handover-reports' ),
			'limit'         => __( 'Limit reached.', 'handover-reports' ),
			'untitled'      => __( 'Untitled', 'handover-reports' ),
			/* translators: 1: number of sections, 2: number of blocks */
			'counts'        => __( 'Sections: %1$d · Blocks: %2$d', 'handover-reports' ),
		);
	}

	/* ------------------------------------------------------------------ pages */

	/** Reports › Templates: list, starter chooser or builder. */
	public static function page() {
		self::guard();
		$action = sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen state
		if ( 'import' === $action ) {
			Handover_Transfer::page();
			return;
		}
		if ( 'edit' === $action && Handover_Templates::get( self::editing() ) ) {
			self::builder( Handover_Templates::get( self::editing() ) );
			return;
		}
		$templates = Handover_Templates::all();
		if ( 'new' === $action || ! $templates ) {
			self::starters( ! $templates );
			return;
		}
		self::listing( $templates );
	}

	/** Messages after an action. */
	private static function notices() {
		$done = sanitize_key( wp_unslash( $_GET['done'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only
		$text = array(
			'saved'      => __( 'Template saved.', 'handover-reports' ),
			'created'    => __( 'Template created. Shape it below, then save.', 'handover-reports' ),
			'duplicated' => __( 'Template duplicated.', 'handover-reports' ),
			'on'         => __( 'Template turned on: it can be used for new reports.', 'handover-reports' ),
			'off'        => __( 'Template turned off: existing reports keep working.', 'handover-reports' ),
			'deleted'    => __( 'Template deleted.', 'handover-reports' ),
			'imported'   => __( 'Templates imported.', 'handover-reports' ),
			'in_use'     => __( 'Reports use this template, so it was turned off instead of deleted.', 'handover-reports' ),
		);
		if ( isset( $text[ $done ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text[ $done ] ) . '</p></div>';
		}
		do_action( 'handover_templates_notices' );
	}

	/** Pick a starter. */
	private static function starters( $first ) {
		?>
		<div class="wrap handover-wrap">
			<h1><?php echo $first ? esc_html__( 'Create your first template', 'handover-reports' ) : esc_html__( 'Add template', 'handover-reports' ); ?></h1>
			<?php self::notices(); ?>
			<p class="handover-lead"><?php esc_html_e( 'A template is the shape of a report: its sections and the blocks your team fills in. Start from one of these and change anything.', 'handover-reports' ); ?></p>
			<div class="handover-cards">
				<?php foreach ( Handover_Templates::starters() as $key => $starter ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="handover-card<?php echo 'blank' === $key ? ' is-blank' : ''; ?>">
						<input type="hidden" name="action" value="handover_template_create">
						<input type="hidden" name="starter" value="<?php echo esc_attr( $key ); ?>">
						<?php wp_nonce_field( 'handover_template_create' ); ?>
						<h2 class="handover-card-title"><?php echo esc_html( $starter['name'] ); ?></h2>
						<p class="handover-card-text"><?php echo esc_html( $starter['description'] ); ?></p>
						<?php if ( 'blank' !== $key ) : ?>
							<ul class="handover-card-list">
								<?php foreach ( $starter['sections'] as $section ) : ?>
									<li><?php echo esc_html( $section['title'] ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<button type="submit" class="button <?php echo 'blank' === $key ? '' : 'button-primary'; ?>">
							<?php echo 'blank' === $key ? esc_html__( 'Start blank', 'handover-reports' ) : esc_html__( 'Use this template', 'handover-reports' ); ?>
							<?php if ( 'blank' !== $key ) : ?>
								<span class="screen-reader-text"><?php echo esc_html( $starter['name'] ); ?></span>
							<?php endif; ?>
						</button>
					</form>
				<?php endforeach; ?>
			</div>
			<?php do_action( 'handover_templates_after_starters' ); ?>
			<?php if ( ! $first ) : ?>
				<p><a href="<?php echo esc_url( Handover_Plugin::url( 'handover-templates' ) ); ?>">&larr; <?php esc_html_e( 'All templates', 'handover-reports' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/** The templates list. */
	private static function listing( array $templates ) {
		$counts = Handover_Templates::report_counts();
		?>
		<div class="wrap handover-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Templates', 'handover-reports' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( Handover_Plugin::url( 'handover-templates', array( 'action' => 'new' ) ) ); ?>"><?php esc_html_e( 'Add template', 'handover-reports' ); ?></a>
			<?php do_action( 'handover_templates_title_actions' ); ?>
			<hr class="wp-header-end">
			<?php self::notices(); ?>
			<table class="widefat striped handover-templates">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Template', 'handover-reports' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Sections', 'handover-reports' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Reports', 'handover-reports' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'handover-reports' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $templates as $t ) : ?>
						<?php $n = $counts[ $t['id'] ] ?? 0; ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Template', 'handover-reports' ); ?>">
								<strong><a class="row-title" href="
								<?php
								echo esc_url(
									Handover_Plugin::url(
										'handover-templates',
										array(
											'action'   => 'edit',
											'template' => $t['id'],
										)
									)
								);
								?>
																	"><?php echo esc_html( $t['name'] ); ?></a></strong>
								<?php if ( '' !== $t['description'] ) : ?>
									<p class="handover-muted"><?php echo esc_html( $t['description'] ); ?></p>
								<?php endif; ?>
								<div class="handover-row-links">
									<a href="
									<?php
									echo esc_url(
										Handover_Plugin::url(
											'handover-templates',
											array(
												'action'   => 'edit',
												'template' => $t['id'],
											)
										)
									);
									?>
												"><?php esc_html_e( 'Edit', 'handover-reports' ); ?><span class="screen-reader-text"> <?php echo esc_html( $t['name'] ); ?></span></a>
									<?php
									self::action_button( $t['id'], 'duplicate', __( 'Duplicate', 'handover-reports' ), $t['name'] );
									self::action_button( $t['id'], $t['active'] ? 'off' : 'on', $t['active'] ? __( 'Turn off', 'handover-reports' ) : __( 'Turn on', 'handover-reports' ), $t['name'] );
									do_action( 'handover_template_row_actions', $t );
									if ( ! $n ) {
										/* translators: %s: template name */
										self::action_button( $t['id'], 'delete', __( 'Delete', 'handover-reports' ), $t['name'], sprintf( __( 'Delete the template "%s"? This can\'t be undone.', 'handover-reports' ), $t['name'] ) );
									}
									?>
								</div>
							</td>
							<td data-label="<?php esc_attr_e( 'Sections', 'handover-reports' ); ?>"><?php echo esc_html( (string) count( $t['sections'] ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Reports', 'handover-reports' ); ?>"><?php echo esc_html( number_format_i18n( $n ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Status', 'handover-reports' ); ?>"><span class="handover-status handover-status-<?php echo $t['active'] ? 'approved' : 'draft'; ?>"><?php echo $t['active'] ? esc_html__( 'On', 'handover-reports' ) : esc_html__( 'Off', 'handover-reports' ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php do_action( 'handover_templates_after_list' ); ?>
		</div>
		<?php
	}

	/** A small POST form with one button for a template action. */
	private static function action_button( $id, $what, $label, $name, $confirm = '' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="handover-inline-form">
			<input type="hidden" name="action" value="handover_template_action">
			<input type="hidden" name="template" value="<?php echo esc_attr( (string) $id ); ?>">
			<input type="hidden" name="do" value="<?php echo esc_attr( $what ); ?>">
			<?php wp_nonce_field( 'handover_template_' . $id ); ?>
			<button type="submit" class="button-link<?php echo 'delete' === $what ? ' handover-danger' : ''; ?>"<?php echo $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : ''; ?>><?php echo esc_html( $label ); ?><span class="screen-reader-text"> <?php echo esc_html( $name ); ?></span></button>
		</form>
		<?php
	}

	/** The builder. */
	private static function builder( array $t ) {
		$back = Handover_Plugin::url( 'handover-templates' );
		?>
		<div class="wrap handover-wrap handover-builder-wrap">
			<p class="handover-back"><a href="<?php echo esc_url( $back ); ?>">&larr; <?php esc_html_e( 'All templates', 'handover-reports' ); ?></a></p>
			<h1 class="screen-reader-text"><?php esc_html_e( 'Edit template', 'handover-reports' ); ?></h1>
			<?php self::notices(); ?>
			<noscript><div class="notice notice-error"><p><?php esc_html_e( 'The template builder needs JavaScript.', 'handover-reports' ); ?></p></div></noscript>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="handover-builder-form">
				<input type="hidden" name="action" value="handover_template_save">
				<input type="hidden" name="template" value="<?php echo esc_attr( (string) $t['id'] ); ?>">
				<input type="hidden" name="definition" id="handover-definition" value="">
				<?php wp_nonce_field( 'handover_template_save_' . $t['id'] ); ?>
				<div class="handover-builder">
					<div class="handover-builder-main">
						<div class="handover-template-head">
							<label class="screen-reader-text" for="handover-name"><?php esc_html_e( 'Template name', 'handover-reports' ); ?></label>
							<input type="text" id="handover-name" name="name" class="handover-name" value="<?php echo esc_attr( $t['name'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'Template name', 'handover-reports' ); ?>" required>
							<div class="handover-template-fields">
								<p>
									<label for="handover-cover"><?php esc_html_e( 'Cover title', 'handover-reports' ); ?></label>
									<input type="text" id="handover-cover" name="cover" class="widefat" value="<?php echo esc_attr( $t['cover'] ); ?>" maxlength="80" placeholder="<?php esc_attr_e( 'e.g. Website Care Report', 'handover-reports' ); ?>">
								</p>
								<p>
									<label for="handover-description"><?php esc_html_e( 'Description', 'handover-reports' ); ?></label>
									<input type="text" id="handover-description" name="description" class="widefat" value="<?php echo esc_attr( $t['description'] ); ?>" maxlength="300" placeholder="<?php esc_attr_e( 'Shown when picking a template for a new report', 'handover-reports' ); ?>">
								</p>
							</div>
						</div>
						<div id="handover-sections" class="handover-sections" aria-label="<?php esc_attr_e( 'Sections', 'handover-reports' ); ?>"></div>
						<p><button type="button" class="button handover-add-section"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add section', 'handover-reports' ); ?></button></p>
					</div>
					<aside class="handover-builder-side">
						<div class="handover-panel">
							<h2><?php esc_html_e( 'Template', 'handover-reports' ); ?></h2>
							<label class="handover-toggle"><input type="checkbox" name="active" value="1" <?php checked( $t['active'] ); ?>> <?php esc_html_e( 'Can be used for new reports', 'handover-reports' ); ?></label>
							<p class="handover-stats" aria-live="polite"></p>
							<p><button type="submit" class="button button-primary button-large widefat"><?php esc_html_e( 'Save template', 'handover-reports' ); ?></button></p>
							<p><button type="button" class="button widefat handover-preview-template"><?php esc_html_e( 'Preview with sample content', 'handover-reports' ); ?></button></p>
							<p class="description"><?php esc_html_e( 'Reports already written keep the version of the template they were made from.', 'handover-reports' ); ?></p>
						</div>
					</aside>
				</div>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="handover-preview" id="handover-preview-form">
				<input type="hidden" name="action" value="handover_template_preview">
				<input type="hidden" name="definition" value="">
				<input type="hidden" name="name" value="">
				<input type="hidden" name="cover" value="">
				<?php wp_nonce_field( 'handover_template_preview' ); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ handlers */

	/** Creates a template from a starter and opens it in the builder. */
	public static function handle_create() {
		check_admin_referer( 'handover_template_create' );
		self::guard();
		$starter = Handover_Templates::starter( sanitize_key( wp_unslash( $_POST['starter'] ?? '' ) ) );
		if ( ! $starter ) {
			wp_die( esc_html__( 'Unknown starter template.', 'handover-reports' ), 400 );
		}
		$id = Handover_Templates::save( 0, $starter['name'], $starter, true );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		wp_safe_redirect(
			Handover_Plugin::url(
				'handover-templates',
				array(
					'action'   => 'edit',
					'template' => $id,
					'done'     => 'created',
				)
			)
		);
		exit;
	}

	/** Saves the builder. */
	public static function handle_save() {
		$id = absint( $_POST['template'] ?? 0 );
		check_admin_referer( 'handover_template_save_' . $id );
		self::guard();
		if ( ! Handover_Templates::get( $id ) ) {
			wp_die( esc_html__( 'That template no longer exists.', 'handover-reports' ), 404 );
		}
		$def                = self::posted_definition();
		$def['description'] = wp_unslash( $_POST['description'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Handover_Templates::sanitize()
		$def['cover']       = wp_unslash( $_POST['cover'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in Handover_Templates::sanitize()
		$result             = Handover_Templates::save( $id, sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), $def, ! empty( $_POST['active'] ) );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}
		wp_safe_redirect(
			Handover_Plugin::url(
				'handover-templates',
				array(
					'action'   => 'edit',
					'template' => $id,
					'done'     => 'saved',
				)
			)
		);
		exit;
	}

	/** The definition posted by the builder (JSON), decoded; cleaned later. */
	private static function posted_definition() {
		$json = wp_unslash( $_POST['definition'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- JSON, decoded and cleaned by the caller after its nonce check
		if ( ! is_string( $json ) || strlen( $json ) > 1048576 ) {
			return array( 'sections' => array() );
		}
		$def = json_decode( $json, true );
		return is_array( $def ) ? $def : array( 'sections' => array() );
	}

	/** Duplicate, turn on, turn off, delete. */
	public static function handle_action() {
		$id = absint( $_POST['template'] ?? 0 );
		check_admin_referer( 'handover_template_' . $id );
		self::guard();
		$t  = Handover_Templates::get( $id );
		$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		if ( ! $t ) {
			wp_safe_redirect( Handover_Plugin::url( 'handover-templates' ) );
			exit;
		}
		$done = '';
		switch ( $do ) {
			case 'duplicate':
				/* translators: %s: template name */
				Handover_Templates::save( 0, sprintf( __( '%s (copy)', 'handover-reports' ), $t['name'] ), $t, false );
				$done = 'duplicated';
				break;
			case 'on':
			case 'off':
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'on' === $do ? 'publish' : 'draft',
					)
				);
				$done = $do;
				break;
			case 'delete':
				if ( ! empty( Handover_Templates::report_counts()[ $id ] ) ) {
					wp_update_post(
						array(
							'ID'          => $id,
							'post_status' => 'draft',
						)
					);
					$done = 'in_use';
				} else {
					wp_delete_post( $id, true );
					$done = 'deleted';
				}
				break;
		}
		wp_safe_redirect( Handover_Plugin::url( 'handover-templates', $done ? array( 'done' => $done ) : array() ) );
		exit;
	}

	/** The template drawn with sample content, in a new tab. */
	public static function handle_preview() {
		check_admin_referer( 'handover_template_preview' );
		self::guard();
		$def          = Handover_Templates::sanitize( self::posted_definition() );
		$def['name']  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$def['cover'] = sanitize_text_field( wp_unslash( $_POST['cover'] ?? '' ) );
		$values       = array();
		foreach ( $def['sections'] as $section ) {
			foreach ( $section['blocks'] as $block ) {
				$values[ $block['id'] ] = self::sample( $block );
			}
		}
		$details = array(
			'client'   => __( 'Sample Client Ltd', 'handover-reports' ),
			'website'  => 'https://example.com',
			'date'     => wp_date( 'Y-m-d' ),
			'period'   => wp_date( 'F Y' ),
			'prepared' => '',
		);
		/* translators: %s: template name */
		$data = Handover_Render::assemble( 0, sprintf( __( 'Preview: %s', 'handover-reports' ), $def['name'] ), $def, $values, $details, false );
		nocache_headers();
		echo Handover_PDF::render_html( $data, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the report template escapes every value
		exit;
	}

	/** Sample content for a block in the template preview. */
	private static function sample( array $block ) {
		$c = $block['config'];
		switch ( $block['type'] ) {
			case 'text':
				return '' !== $c['default'] ? $c['default'] : '<p>' . esc_html__( 'This is where the report\'s own text goes: what happened, what was found and what it means for the client. A few short paragraphs read best.', 'handover-reports' ) . '</p>';
			case 'facts':
				$out = array();
				foreach ( $c['rows'] as $row ) {
					$out[ $row['id'] ] = '' !== $row['placeholder'] ? $row['placeholder'] : __( 'Sample value', 'handover-reports' );
				}
				return $out;
			case 'checklist':
				$out    = array();
				$states = array( 'done', 'done', 'done', 'todo', 'na' );
				foreach ( $c['items'] as $i => $item ) {
					$out[ $item['id'] ] = array(
						's' => $states[ $i % count( $states ) ],
						'n' => $c['notes'] && 3 === $i % 5 ? __( 'Planned for next month', 'handover-reports' ) : '',
					);
				}
				return $out;
			case 'table':
				$out = array();
				for ( $r = 1; $r <= 3; $r++ ) {
					$row = array();
					foreach ( $c['columns'] as $col ) {
						/* translators: 1: column, 2: row number */
						$row[ $col['id'] ] = sprintf( __( '%1$s %2$d', 'handover-reports' ), $col['label'], $r );
					}
					$out[] = $row;
				}
				return $out;
			case 'metrics':
				$out = array();
				foreach ( $c['metrics'] as $i => $m ) {
					$b               = 40 + 13 * $i;
					$out[ $m['id'] ] = array(
						'b' => (string) $b,
						'a' => (string) ( 'down' === $m['better'] ? $b - 9 : $b + 17 ),
					);
				}
				return $out;
			case 'links':
				return $c['defaults'] ? $c['defaults'] : array(
					array(
						't' => __( 'Example link', 'handover-reports' ),
						'u' => 'https://example.com/',
					),
				);
			case 'callout':
				return '' !== $c['placeholder'] ? $c['placeholder'] : __( 'The one thing the client should take away from this report.', 'handover-reports' );
			case 'signoff':
				return array();
			case 'code':
				return "add_filter( 'example_setting', '__return_true' );\n\n// " . __( 'Code, commands or settings appear exactly as typed.', 'handover-reports' );
		}
		return null;
	}
}
