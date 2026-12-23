<?php
/**
 * Settings page.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page based on the Settings API, for single sites and networks.
 */
class Admin {

	/**
	 * Menu slug of the settings page.
	 */
	const PAGE = 'vereinsflieger-login';

	/**
	 * Action name for saving network settings.
	 */
	const NETWORK_ACTION = 'vereinsflieger_login';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		if ( $this->settings->is_network() ) {
			add_action( 'network_admin_menu', array( $this, 'add_menu' ) );
			add_action( 'network_admin_edit_' . self::NETWORK_ACTION, array( $this, 'save_network_settings' ) );
			add_filter( 'network_admin_plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( $this, 'add_action_link' ) );
		} else {
			add_action( 'admin_menu', array( $this, 'add_menu' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), array( $this, 'add_action_link' ) );
		}
	}

	/**
	 * Returns the URL of the settings page.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	public function get_page_url( $tab = '' ) {
		$url = $this->settings->is_network()
			? network_admin_url( 'settings.php?page=' . self::PAGE )
			: admin_url( 'options-general.php?page=' . self::PAGE );

		return $tab ? add_query_arg( 'tab', $tab, $url ) : $url;
	}

	/**
	 * Adds the settings page to the menu.
	 */
	public function add_menu() {
		add_submenu_page(
			$this->settings->is_network() ? 'settings.php' : 'options-general.php',
			__( 'Vereinsflieger Login', 'vereinsflieger-login' ),
			__( 'Vereinsflieger Login', 'vereinsflieger-login' ),
			$this->get_capability(),
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Adds a "Settings" link to the plugin list.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( $this->get_page_url() ), esc_html__( 'Settings', 'vereinsflieger-login' ) )
		);

		return $links;
	}

	/**
	 * Registers the setting, sections and fields.
	 */
	public function register_settings() {
		register_setting(
			Settings::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->settings, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);

		foreach ( $this->get_tabs() as $tab => $tab_config ) {
			foreach ( $tab_config['sections'] as $section_id => $section ) {
				add_settings_section(
					$section_id,
					$section['title'],
					static function () use ( $section ) {
						if ( ! empty( $section['description'] ) ) {
							echo '<p>' . wp_kses_post( $section['description'] ) . '</p>';
						}
					},
					self::PAGE . '-' . $tab
				);

				foreach ( $section['fields'] as $key => $field ) {
					add_settings_field(
						$key,
						$field['label'],
						array( $this, 'render_field' ),
						self::PAGE . '-' . $tab,
						$section_id,
						array_merge( $field, array( 'key' => $key ) )
					);
				}
			}
		}
	}

	/**
	 * Saves the settings of the network settings page.
	 */
	public function save_network_settings() {
		check_admin_referer( Settings::GROUP . '-options' );

		if ( ! current_user_can( $this->get_capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these settings.', 'vereinsflieger-login' ), 403 );
		}

		// Sanitized field by field in Settings::sanitize().
		$input = isset( $_POST[ Settings::OPTION ] ) ? wp_unslash( $_POST[ Settings::OPTION ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$this->settings->update( $this->settings->sanitize( $input ) );

		$redirect = wp_get_referer() ? wp_get_referer() : $this->get_page_url();
		wp_safe_redirect( add_query_arg( 'updated', 'true', $redirect ) );
		exit;
	}

	/**
	 * Renders the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( $this->get_capability() ) ) {
			return;
		}

		$tabs = $this->get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects the visible tab.
		$active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( ! isset( $tabs[ $active ] ) ) {
			$active = 'general';
		}

		$action = $this->settings->is_network()
			? network_admin_url( 'edit.php?action=' . self::NETWORK_ACTION )
			: admin_url( 'options.php' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php $this->render_notices(); ?>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Secondary menu', 'vereinsflieger-login' ); ?>">
				<?php foreach ( $tabs as $tab => $tab_config ) : ?>
					<a href="<?php echo esc_url( $this->get_page_url( $tab ) ); ?>" class="nav-tab<?php echo $tab === $active ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $active ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $tab_config['title'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<?php
				settings_fields( Settings::GROUP );
				do_settings_sections( self::PAGE . '-' . $active );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders a settings field.
	 *
	 * @param array $args Field configuration.
	 */
	public function render_field( $args ) {
		$key   = $args['key'];
		$name  = Settings::OPTION . '[' . $key . ']';
		$value = $this->settings->get( $key );

		switch ( $args['type'] ) {
			case 'checkbox':
				printf( '<input type="hidden" name="%s" value="0" />', esc_attr( $name ) );
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $key ),
					esc_attr( $name ),
					checked( $value, true, false ),
					esc_html( $args['text'] )
				);
				break;

			case 'select':
				printf( '<select id="%s" name="%s">', esc_attr( $key ), esc_attr( $name ) );
				foreach ( $args['choices'] as $choice => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;

			case 'role':
				printf( '<select id="%s" name="%s">', esc_attr( $key ), esc_attr( $name ) );
				wp_dropdown_roles( $value );
				echo '</select>';
				break;

			case 'number':
				printf( '<input type="number" min="0" class="small-text" id="%s" name="%s" value="%s" />', esc_attr( $key ), esc_attr( $name ), esc_attr( $value ) );
				break;

			case 'meta':
				printf(
					'<textarea id="%s" name="%s" rows="8" cols="50" class="large-text code">%s</textarea>',
					esc_attr( $key ),
					esc_attr( $name ),
					esc_textarea( Settings::format_user_meta_data( $value ) )
				);
				break;

			case 'fixed_meta':
				$pairs = array();
				foreach ( Settings::FIXED_USER_META as $attribute => $meta_key ) {
					$pairs[] = array( $attribute, $meta_key );
				}
				printf(
					'<textarea id="%s" rows="2" cols="50" class="large-text code" readonly="readonly">%s</textarea>',
					esc_attr( $key ),
					esc_textarea( Settings::format_user_meta_data( $pairs ) )
				);
				break;

			case 'url':
				printf(
					'<input type="text" id="%s" class="large-text code" value="%s" readonly="readonly" onfocus="this.select();" />',
					esc_attr( $key ),
					esc_attr( Sso_Endpoint::get_url() )
				);
				break;

			default:
				printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s" />', esc_attr( $key ), esc_attr( $name ), esc_attr( $value ) );
		}

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Renders notices on the settings page.
	 */
	private function render_notices() {
		// options.php adds its notice itself; edit.php in the network admin does not.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $this->settings->is_network() && isset( $_GET['updated'] ) ) {
			wp_admin_notice(
				__( 'Settings saved.', 'vereinsflieger-login' ),
				array(
					'type'        => 'success',
					'dismissible' => true,
				)
			);
		}

		if ( ! $this->settings->get( 'enabled' ) ) {
			wp_admin_notice( __( 'Login with Vereinsflieger is disabled.', 'vereinsflieger-login' ), array( 'type' => 'warning' ) );
		}
	}

	/**
	 * Returns the capability needed to manage the settings.
	 *
	 * @return string
	 */
	private function get_capability() {
		return $this->settings->is_network() ? 'manage_network_options' : 'manage_options';
	}

	/**
	 * Returns the tabs with their sections and fields.
	 *
	 * @return array
	 */
	private function get_tabs() {
		$name_choices = array(
			'first_lastname' => __( 'First name and last name', 'vereinsflieger-login' ),
			'firstname'      => __( 'First name', 'vereinsflieger-login' ),
			'lastname'       => __( 'Last name', 'vereinsflieger-login' ),
			'email'          => __( 'Email address', 'vereinsflieger-login' ),
		);

		$vfl_choices = array(
			'uid'      => __( 'User ID [uid]', 'vereinsflieger-login' ),
			'memberid' => __( 'Member number [memberid]', 'vereinsflieger-login' ),
			'email'    => __( 'Email address [email]', 'vereinsflieger-login' ),
		);

		return array(
			'general' => array(
				'title'    => __( 'General', 'vereinsflieger-login' ),
				'sections' => array(
					'vfl_general' => array(
						'title'       => __( 'Connection', 'vereinsflieger-login' ),
						'description' => __( 'Without these settings users cannot log in with Vereinsflieger.', 'vereinsflieger-login' ),
						'fields'      => array(
							'enabled' => array(
								'label' => __( 'Enable', 'vereinsflieger-login' ),
								'type'  => 'checkbox',
								'text'  => __( 'Authenticate logins against Vereinsflieger.', 'vereinsflieger-login' ),
							),
							'api'     => array(
								'label'     => __( 'Service', 'vereinsflieger-login' ),
								'type'      => 'select',
								'label_for' => 'api',
								'choices'   => array(
									'vereinsflieger' => 'Vereinsflieger.de',
									'flightcenter'   => 'Flightcenter Plus',
								),
							),
							'cid'     => array(
								'label'       => __( 'Club ID', 'vereinsflieger-login' ),
								'type'        => 'number',
								'label_for'   => 'cid',
								'description' => __( 'Only needed if members belong to more than one club. 0 means not set.', 'vereinsflieger-login' ),
							),
							'appkey'  => array(
								'label'       => __( 'App key', 'vereinsflieger-login' ),
								'type'        => 'text',
								'label_for'   => 'appkey',
								'description' => __( 'Create the app key in Vereinsflieger under Settings &rarr; REST Interface. Vereinsflieger allows 500 requests per app key and day.', 'vereinsflieger-login' ),
							),
							'sso_url' => array(
								'label'       => __( 'Integration URL', 'vereinsflieger-login' ),
								'type'        => 'url',
								'label_for'   => 'sso_url',
								'description' => __( 'Enter this URL in Vereinsflieger to open the site from the club overview with automatic login.', 'vereinsflieger-login' ),
							),
						),
					),
				),
			),
			'login'   => array(
				'title'    => __( 'Login', 'vereinsflieger-login' ),
				'sections' => array(
					'vfl_login' => array(
						'title'       => __( 'Login', 'vereinsflieger-login' ),
						'description' => __( 'Only usernames that are an email address or have the format "AB12345" are checked against Vereinsflieger.', 'vereinsflieger-login' ),
						'fields'      => array(
							'order'         => array(
								'label'       => __( 'Order', 'vereinsflieger-login' ),
								'type'        => 'select',
								'label_for'   => 'order',
								'choices'     => array(
									'first'   => __( 'First (priority 1)', 'vereinsflieger-login' ),
									'default' => __( 'Default (priority 10)', 'vereinsflieger-login' ),
									'last'    => __( 'Last (priority 100)', 'vereinsflieger-login' ),
								),
								'description' => __( 'Priority of the Vereinsflieger check among other authentication methods.', 'vereinsflieger-login' ),
							),
							'compare_vfl'   => array(
								'label'     => __( 'Vereinsflieger field', 'vereinsflieger-login' ),
								'type'      => 'select',
								'label_for' => 'compare_vfl',
								'choices'   => $vfl_choices,
							),
							'compare_wp'    => array(
								'label'       => __( 'Matching WordPress field', 'vereinsflieger-login' ),
								'type'        => 'select',
								'label_for'   => 'compare_wp',
								'choices'     => array(
									'login' => __( 'Username', 'vereinsflieger-login' ),
									'email' => __( 'Email address', 'vereinsflieger-login' ),
									'slug'  => __( 'Slug', 'vereinsflieger-login' ),
									'id'    => __( 'ID', 'vereinsflieger-login' ),
								),
								'description' => __( 'Used to find an existing WordPress user that is not linked to Vereinsflieger yet. Linked users are always found by their Vereinsflieger user ID.', 'vereinsflieger-login' ),
							),
							'high_security' => array(
								'label'       => __( 'Vereinsflieger only', 'vereinsflieger-login' ),
								'type'        => 'checkbox',
								'text'        => __( 'Do not fall back to the WordPress password if Vereinsflieger rejects the login.', 'vereinsflieger-login' ),
								'description' => __( 'Administrators can always log in with their WordPress password.', 'vereinsflieger-login' ),
							),
						),
					),
				),
			),
			'users'   => array(
				'title'    => __( 'Users', 'vereinsflieger-login' ),
				'sections' => array(
					'vfl_users' => array(
						'title'  => __( 'New users', 'vereinsflieger-login' ),
						'fields' => array(
							'create_users'      => array(
								'label' => __( 'Create users', 'vereinsflieger-login' ),
								'type'  => 'checkbox',
								'text'  => __( 'Create a WordPress user on the first login with Vereinsflieger.', 'vereinsflieger-login' ),
							),
							'role'              => array(
								'label'     => __( 'Role', 'vereinsflieger-login' ),
								'type'      => 'role',
								'label_for' => 'role',
							),
							'user_login'        => array(
								'label'     => __( 'Username', 'vereinsflieger-login' ),
								'type'      => 'select',
								'label_for' => 'user_login',
								'choices'   => $vfl_choices,
							),
							'user_nicename'     => array(
								'label'     => __( 'Slug', 'vereinsflieger-login' ),
								'type'      => 'select',
								'label_for' => 'user_nicename',
								'choices'   => $name_choices,
							),
							'user_display_name' => array(
								'label'     => __( 'Display name', 'vereinsflieger-login' ),
								'type'      => 'select',
								'label_for' => 'user_display_name',
								'choices'   => $name_choices,
							),
						),
					),
					'vfl_meta'  => array(
						'title'       => __( 'User meta data', 'vereinsflieger-login' ),
						'description' => __( 'Vereinsflieger attributes that are stored as user meta data on every login. One entry per line in the format <code>vereinsflieger_attribute:meta_key</code>, for example <code>status:vfl_status</code> or <code>roles:vfl_roles</code>.', 'vereinsflieger-login' ),
						'fields'      => array(
							'fixed_meta'     => array(
								'label'     => __( 'Always stored', 'vereinsflieger-login' ),
								'type'      => 'fixed_meta',
								'label_for' => 'fixed_meta',
							),
							'user_meta_data' => array(
								'label'     => __( 'Additional', 'vereinsflieger-login' ),
								'type'      => 'meta',
								'label_for' => 'user_meta_data',
							),
						),
					),
				),
			),
		);
	}
}
