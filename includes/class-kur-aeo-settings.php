<?php
/**
 * Admin Settings Page for KUR AEO & JSON-LD Schema Suite.
 *
 * @package KUR_AEO_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KUR_AEO_Settings
 */
class KUR_AEO_Settings {

	/**
	 * Option key name.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'kur_aeo_options';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_form_submission' ) );
	}

	/**
	 * Register Settings submenu under Settings.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_options_page(
			__( 'AEO & Schema Settings', 'kur-aeo-schema' ),
			__( 'AEO & Schema', 'kur-aeo-schema' ),
			'manage_options',
			'kur-aeo-schema',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Handle secure POST submission with nonce and capability checks.
	 *
	 * @return void
	 */
	public function handle_form_submission() {
		if ( ! isset( $_POST['kur_aeo_save_settings'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'kur-aeo-schema' ) );
		}

		if (
			! isset( $_POST['kur_aeo_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kur_aeo_nonce'] ) ), 'kur_aeo_save_action' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'kur-aeo-schema' ) );
		}

		$org_name    = isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : '';
		$org_summary = isset( $_POST['org_summary'] ) ? sanitize_textarea_field( wp_unslash( $_POST['org_summary'] ) ) : '';
		$enable_llms = isset( $_POST['enable_llms'] ) ? 1 : 0;
		$enable_json = isset( $_POST['enable_json'] ) ? 1 : 0;

		$logo_url    = isset( $_POST['logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['logo_url'] ), array( 'http', 'https' ) ) : '';
		$social_raw  = isset( $_POST['social_urls'] ) ? sanitize_textarea_field( wp_unslash( $_POST['social_urls'] ) ) : '';
		$social_urls = array();

		foreach ( preg_split( '/\R/', $social_raw ) as $line ) {
			$url = esc_url_raw( trim( $line ), array( 'http', 'https' ) );
			if ( '' !== $url ) {
				$social_urls[] = $url;
			}
		}

		$sanitized = array(
			'org_name'    => $org_name,
			'org_summary' => $org_summary,
			'logo_url'    => $logo_url,
			'social_urls' => array_values( array_unique( $social_urls ) ),
			'enable_llms' => $enable_llms,
			'enable_json' => $enable_json,
		);

		update_option( self::OPTION_KEY, $sanitized );

		add_settings_error(
			'kur_aeo_messages',
			'kur_aeo_saved',
			__( 'AEO & Schema settings saved successfully.', 'kur-aeo-schema' ),
			'updated'
		);
	}

	/**
	 * Render admin page HTML.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$defaults = array(
			'org_name'    => get_bloginfo( 'name' ),
			'org_summary' => get_bloginfo( 'description' ),
			'logo_url'    => '',
			'social_urls' => array(),
			'enable_llms' => 1,
			'enable_json' => 1,
		);
		$options  = wp_parse_args( get_option( self::OPTION_KEY, array() ), $defaults );

		// WordPress prints settings_errors() itself on pages under Settings.
		$seo_plugin = KUR_AEO_Schema::get_active_seo_plugin();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'KUR AEO & JSON-LD Schema Suite', 'kur-aeo-schema' ); ?></h1>

			<form method="post" action="">
				<?php wp_nonce_field( 'kur_aeo_save_action', 'kur_aeo_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="kur_org_name"><?php echo esc_html__( 'Brand / Organization Name', 'kur-aeo-schema' ); ?></label>
						</th>
						<td>
							<input type="text" id="kur_org_name" name="org_name" class="regular-text" value="<?php echo esc_attr( $options['org_name'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kur_org_summary"><?php echo esc_html__( 'AI Context Summary (for /llms.txt)', 'kur-aeo-schema' ); ?></label>
						</th>
						<td>
							<textarea id="kur_org_summary" name="org_summary" rows="4" class="large-text"><?php echo esc_textarea( $options['org_summary'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kur_logo_url"><?php echo esc_html__( 'Logo URL', 'kur-aeo-schema' ); ?></label>
						</th>
						<td>
							<input type="url" id="kur_logo_url" name="logo_url" class="regular-text" value="<?php echo esc_url( $options['logo_url'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'Leave empty to use the theme logo or site icon.', 'kur-aeo-schema' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="kur_social_urls"><?php echo esc_html__( 'Social Profile URLs', 'kur-aeo-schema' ); ?></label>
						</th>
						<td>
							<textarea id="kur_social_urls" name="social_urls" rows="4" class="large-text"><?php echo esc_textarea( implode( "\n", (array) $options['social_urls'] ) ); ?></textarea>
							<p class="description"><?php echo esc_html__( 'One URL per line.', 'kur-aeo-schema' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable Dynamic /llms.txt', 'kur-aeo-schema' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_llms" value="1" <?php checked( 1, absint( $options['enable_llms'] ) ); ?> />
								<?php echo esc_html__( 'Serve clean Markdown summary at /llms.txt', 'kur-aeo-schema' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable JSON-LD Schema', 'kur-aeo-schema' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_json" value="1" <?php checked( 1, absint( $options['enable_json'] ) ); ?> />
								<?php echo esc_html__( 'Output Organization & Article structured data in wp_head', 'kur-aeo-schema' ); ?>
							</label>
							<?php if ( '' !== $seo_plugin ) : ?>
								<p class="description">
									<?php
									/* translators: %s: name of the active SEO plugin. */
									echo esc_html( sprintf( __( 'Paused: %s is active and prints its own schema, so this would duplicate it.', 'kur-aeo-schema' ), $seo_plugin ) );
									?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Settings', 'kur-aeo-schema' ), 'primary', 'kur_aeo_save_settings' ); ?>
			</form>
		</div>
		<?php
	}
}
