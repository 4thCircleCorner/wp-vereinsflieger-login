<?php
/**
 * Vereinsflieger data in the user profile and user list.
 *
 * @package Vereinsflieger_Login
 */

namespace Vereinsflieger_Login;

use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the Vereinsflieger IDs in the user profile and the user list.
 */
class User_Profile {

	/**
	 * Column name in the user list.
	 */
	const COLUMN = 'vfl_uid';

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'show_user_profile', array( $this, 'render_profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'render_profile_fields' ) );
		add_filter( 'manage_users_columns', array( $this, 'add_column' ) );
		add_filter( 'wpmu_users_columns', array( $this, 'add_column' ) );
		add_filter( 'manage_users_custom_column', array( $this, 'render_column' ), 10, 3 );
	}

	/**
	 * Renders the read-only Vereinsflieger fields in the profile.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function render_profile_fields( $user ) {
		$fields = array(
			'vfl_uid'      => array(
				'label'       => __( 'User ID', 'vereinsflieger-login' ),
				'description' => __( 'Unique ID of the user in Vereinsflieger.', 'vereinsflieger-login' ),
			),
			'vfl_memberid' => array(
				'label'       => __( 'Member number', 'vereinsflieger-login' ),
				'description' => __( 'Member number in the club.', 'vereinsflieger-login' ),
			),
		);
		?>
		<h2><?php esc_html_e( 'Vereinsflieger', 'vereinsflieger-login' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php foreach ( $fields as $meta_key => $field ) : ?>
				<tr>
					<th><label for="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
					<td>
						<input type="text" id="<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( get_user_meta( $user->ID, $meta_key, true ) ); ?>" class="regular-text" readonly="readonly" />
						<p class="description"><?php echo esc_html( $field['description'] ); ?></p>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	/**
	 * Adds the Vereinsflieger ID column to the user list.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public function add_column( $columns ) {
		$columns[ self::COLUMN ] = __( 'Vereinsflieger ID', 'vereinsflieger-login' );

		return $columns;
	}

	/**
	 * Renders the Vereinsflieger ID column.
	 *
	 * @param string $output      Column output.
	 * @param string $column_name Column name.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public function render_column( $output, $column_name, $user_id ) {
		if ( self::COLUMN === $column_name ) {
			return esc_html( get_user_meta( $user_id, 'vfl_uid', true ) );
		}

		return $output;
	}
}
