<?php
/**
 * Reports › Settings: branding, the optional review step and data clean-up, all in one option.
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
final class Handover_Settings {

	const OPTION = 'handover_settings';

	/** Hooks. */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/** Defaults, worked out at read time (the company name follows the site title). */
	public static function defaults() {
		return array(
			'company'     => wp_strip_all_tags( (string) get_bloginfo( 'name' ) ),
			'logo'        => 0,
			'accent'      => '#2f5bea',
			'cover'       => 'bold',
			'footer'      => '',
			'review'      => false,
			'approvers'   => array(),
			'watermark'   => __( 'DRAFT', 'handover-reports' ),
			'delete_data' => false,
		);
	}

	/**
	 * One setting, or all of them.
	 *
	 * @param string|null $key Setting key.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		$saved = get_option( self::OPTION, array() ); // cached by WordPress after the first read
		$all   = array_merge(
			self::defaults(),
			is_array( $saved ) ? array_filter(
				$saved,
				static function ( $v ) {
					return '' !== $v && null !== $v; }
			) : array()
		);
		return null === $key ? $all : ( $all[ $key ] ?? null );
	}

	/** The footer line, with {year} and {company} filled in. */
	public static function footer() {
		$footer = (string) self::get( 'footer' );
		if ( '' === $footer ) {
			$footer = '© {year} {company}';
		}
		return strtr(
			$footer,
			array(
				'{year}'    => wp_date( 'Y' ),
				'{company}' => (string) self::get( 'company' ),
			)
		);
	}

	/** Registers the option with its cleaner. */
	public static function register() {
		register_setting(
			'handover_settings',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Cleans the settings, whatever writes them.
	 *
	 * @param mixed $raw Posted settings.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$raw       = is_array( $raw ) ? $raw : array();
		$logo      = absint( $raw['logo'] ?? 0 );
		$approvers = array();
		foreach ( (array) ( $raw['approvers'] ?? array() ) as $user_id ) {
			$user = get_userdata( absint( $user_id ) );
			if ( $user && user_can( $user, 'edit_others_posts' ) ) {
				$approvers[] = $user->ID;
			}
		}
		return array(
			'company'     => Handover_Blocks::line( $raw['company'] ?? '', 120 ),
			'logo'        => $logo && wp_attachment_is_image( $logo ) ? $logo : 0,
			'accent'      => sanitize_hex_color( $raw['accent'] ?? '' ) ? sanitize_hex_color( $raw['accent'] ) : '#2f5bea',
			'cover'       => in_array( $raw['cover'] ?? '', array( 'bold', 'clean' ), true ) ? $raw['cover'] : 'bold',
			'footer'      => Handover_Blocks::line( $raw['footer'] ?? '', 160 ),
			'review'      => ! empty( $raw['review'] ),
			'approvers'   => array_values( array_unique( array_slice( $approvers, 0, 50 ) ) ),
			'watermark'   => Handover_Blocks::line( $raw['watermark'] ?? '', 30 ),
			'delete_data' => ! empty( $raw['delete_data'] ),
		);
	}

	/** The settings page. */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'handover-settings', HANDOVER_URL . 'assets/js/settings.js', array( 'jquery', 'wp-color-picker' ), Handover_Plugin::ver( 'assets/js/settings.js' ), true );
		wp_localize_script(
			'handover-settings',
			'handoverSettings',
			array(
				'choose' => __( 'Choose a logo', 'handover-reports' ),
				'use'    => __( 'Use this logo', 'handover-reports' ),
			)
		);

		$s         = self::get();
		$name      = self::OPTION;
		$logo_url  = $s['logo'] ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
		$approvers = get_users(
			array(
				'capability' => 'edit_others_posts',
				'fields'     => array( 'ID', 'display_name' ),
				'number'     => 200,
				'orderby'    => 'display_name',
			)
		);
		?>
		<div class="wrap handover-wrap">
			<h1><?php esc_html_e( 'Report settings', 'handover-reports' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php" class="handover-settings">
				<?php settings_fields( 'handover_settings' ); ?>

				<h2><?php esc_html_e( 'Branding', 'handover-reports' ); ?></h2>
				<p class="handover-lead"><?php esc_html_e( 'How every report and PDF looks.', 'handover-reports' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="handover-company"><?php esc_html_e( 'Company name', 'handover-reports' ); ?></label></th>
						<td><input type="text" class="regular-text" id="handover-company" name="<?php echo esc_attr( $name ); ?>[company]" value="<?php echo esc_attr( $s['company'] ); ?>" maxlength="120"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Logo', 'handover-reports' ); ?></th>
						<td>
							<div class="handover-logo-field">
								<img class="handover-logo-preview" src="<?php echo esc_url( $logo_url ? $logo_url : '' ); ?>" alt="" <?php echo $logo_url ? '' : 'hidden'; ?>>
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>[logo]" value="<?php echo esc_attr( (string) $s['logo'] ); ?>" class="handover-logo-id">
								<button type="button" class="button handover-logo-choose"><?php esc_html_e( 'Choose logo', 'handover-reports' ); ?></button>
								<button type="button" class="button-link handover-logo-remove" <?php echo $logo_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'handover-reports' ); ?></button>
							</div>
							<p class="description"><?php esc_html_e( 'A PNG or JPG from the media library. Shown on the cover.', 'handover-reports' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="handover-accent"><?php esc_html_e( 'Accent colour', 'handover-reports' ); ?></label></th>
						<td><input type="text" id="handover-accent" class="handover-color" name="<?php echo esc_attr( $name ); ?>[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>" data-default-color="#2f5bea"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Cover', 'handover-reports' ); ?></th>
						<td>
							<fieldset class="handover-cover-choice">
								<legend class="screen-reader-text"><?php esc_html_e( 'Cover', 'handover-reports' ); ?></legend>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[cover]" value="bold" <?php checked( $s['cover'], 'bold' ); ?>> <span class="handover-cover-sample is-bold" style="background:<?php echo esc_attr( $s['accent'] ); ?>;border-color:<?php echo esc_attr( $s['accent'] ); ?>" aria-hidden="true"></span> <?php esc_html_e( 'Bold: the accent colour fills the cover', 'handover-reports' ); ?></label>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[cover]" value="clean" <?php checked( $s['cover'], 'clean' ); ?>> <span class="handover-cover-sample is-clean" style="background:linear-gradient(90deg,<?php echo esc_attr( $s['accent'] ); ?> 0 5px,#fff 5px)" aria-hidden="true"></span> <?php esc_html_e( 'Clean: white, with an accent stripe', 'handover-reports' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="handover-footer"><?php esc_html_e( 'Footer', 'handover-reports' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="handover-footer" name="<?php echo esc_attr( $name ); ?>[footer]" value="<?php echo esc_attr( $s['footer'] ); ?>" placeholder="<?php echo esc_attr( '© {year} {company}' ); ?>" maxlength="160">
							<p class="description"><?php esc_html_e( 'At the bottom of every page. {year} and {company} are filled in.', 'handover-reports' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Review', 'handover-reports' ); ?></h2>
				<p class="handover-lead"><?php esc_html_e( 'Optional: have reports approved before they go out.', 'handover-reports' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Approval', 'handover-reports' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[review]" value="1" <?php checked( $s['review'] ); ?>> <?php esc_html_e( 'Reports need approval before the final PDF', 'handover-reports' ); ?></label>
							<p class="description"><?php esc_html_e( 'Until a report is approved, its PDF carries a watermark. Once approved, only approvers can change it.', 'handover-reports' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Approvers', 'handover-reports' ); ?></th>
						<td>
							<fieldset class="handover-approvers">
								<legend class="screen-reader-text"><?php esc_html_e( 'Approvers', 'handover-reports' ); ?></legend>
								<?php foreach ( $approvers as $user ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[approvers][]" value="<?php echo esc_attr( (string) $user->ID ); ?>" <?php checked( in_array( (int) $user->ID, (array) $s['approvers'], true ) ); ?>> <?php echo esc_html( $user->display_name ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'None ticked: every editor and administrator can approve.', 'handover-reports' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="handover-watermark"><?php esc_html_e( 'Watermark', 'handover-reports' ); ?></label></th>
						<td><input type="text" id="handover-watermark" name="<?php echo esc_attr( $name ); ?>[watermark]" value="<?php echo esc_attr( $s['watermark'] ); ?>" maxlength="30"></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Data', 'handover-reports' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'When deleted', 'handover-reports' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[delete_data]" value="1" <?php checked( $s['delete_data'] ); ?>> <?php esc_html_e( 'Delete all reports, templates and settings when the plugin is deleted', 'handover-reports' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off: they stay in the database, ready if the plugin is installed again.', 'handover-reports' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'handover-reports' ) ); ?>
			</form>
		</div>
		<?php
	}
}
