<?php
/**
 * Dashboard-only code: Settings → Castellers API, its form handlers and the Plugins-screen link.
 * Loaded from the main plugin file only when is_admin() is true.
 *
 * All user-visible strings use the "castellers-api" text domain (English source, Catalan bundled).
 */
final class CCCC_Admin {

	const GROUP = 'cccc_api';

	public static function register() {
		add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
		add_action( 'admin_post_cccc_api_clear_cache', [ __CLASS__, 'handle_clear_cache' ] );
		add_action( 'admin_post_cccc_api_test', [ __CLASS__, 'handle_test' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( CCCC_API_FILE ), [ __CLASS__, 'action_links' ] );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( CCCC_Settings::settings_url() ) . '">' . esc_html__( 'Settings', 'castellers-api' ) . '</a>' );
		return $links;
	}

	public static function add_menu() {
		add_options_page( 'Castellers API', 'Castellers API', 'manage_options', CCCC_Settings::PAGE_SLUG, [ __CLASS__, 'render_page' ] );
	}

	public static function register_settings() {
		register_setting( self::GROUP, CCCC_Settings::OPTION, [
			'type'              => 'array',
			'sanitize_callback' => [ __CLASS__, 'sanitize' ],
			'default'           => [],
		] );
	}

	public static function sanitize( $in ) {
		$out = CCCC_Settings::saved();
		$in  = is_array( $in ) ? $in : [];

		// Fields locked by a wp-config constant are not submitted, so the saved value is kept as is.
		if ( isset( $in['token_id'] ) ) {
			$out['token_id'] = sanitize_text_field( $in['token_id'] );
		}
		if ( isset( $in['token_key'] ) && '' !== trim( (string) $in['token_key'] ) ) { // blank = keep the saved key
			$out['token_key'] = sanitize_text_field( $in['token_key'] );
		}
		if ( isset( $in['colla_id'] ) ) {
			$out['colla_id'] = absint( $in['colla_id'] ) ?: 46;
		}
		if ( isset( $in['own_name'] ) ) {
			$out['own_name'] = sanitize_text_field( $in['own_name'] );
		}

		// A checkbox is absent from the POST when unchecked; a locked one is never submitted.
		if ( ! CCCC_Settings::is_locked( 'short_names' ) ) {
			$out['short_names'] = empty( $in['short_names'] ) ? '' : '1';
		}

		CCCC_Settings::bump_cache(); // new credentials or colla: drop cached responses
		return $out;
	}

	/** Prints a "defined in wp-config.php" note for a locked field. */
	private static function locked_note( $key, $what ) {
		echo '<p class="description">' . sprintf(
			/* translators: 1: PHP constant name, 2: "field" or "checkbox" */
			esc_html__( 'Defined in wp-config.php (%1$s); this value takes priority over the %2$s.', 'castellers-api' ),
			'<code>' . esc_html( CCCC_Settings::constant_name( $key ) ) . '</code>',
			esc_html( $what )
		) . '</p>';
	}

	/** Prints one <tr> of the settings form. Label and help arrive already translated from the view. */
	public static function render_field( $key, $label, $type, $help ) {
		$saved  = CCCC_Settings::saved();
		$locked = CCCC_Settings::is_locked( $key );
		$secret = 'token_key' === $key;

		$value = '';
		if ( ! $secret ) {
			$value = $locked ? (string) CCCC_Settings::get( $key ) : ( isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '' );
		}
		$placeholder = ( $secret && ( $locked || ! empty( $saved['token_key'] ) ) )
			? '••••••••  ' . __( '(saved — leave blank to keep)', 'castellers-api' )
			: '';

		printf(
			'<tr><th scope="row"><label for="cccc-%1$s">%2$s</label></th><td><input id="cccc-%1$s" name="%3$s[%1$s]" type="%4$s" class="regular-text" value="%5$s" placeholder="%6$s" autocomplete="off"%7$s />',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( CCCC_Settings::OPTION ),
			esc_attr( $type ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			$locked ? ' disabled' : ''
		);
		if ( $locked ) {
			self::locked_note( $key, __( 'field', 'castellers-api' ) );
		}
		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}

	/** Prints one checkbox <tr> of the settings form. Label and help arrive already translated. */
	public static function render_checkbox( $key, $label, $help ) {
		$locked  = CCCC_Settings::is_locked( $key );
		$checked = filter_var( CCCC_Settings::get( $key, '' ), FILTER_VALIDATE_BOOLEAN );

		printf(
			'<tr><th scope="row">%2$s</th><td><label for="cccc-%1$s"><input id="cccc-%1$s" name="%3$s[%1$s]" type="checkbox" value="1"%4$s%5$s /> %6$s</label>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( CCCC_Settings::OPTION ),
			$checked ? ' checked' : '',
			$locked ? ' disabled' : '',
			esc_html__( 'Enabled', 'castellers-api' )
		);
		if ( $locked ) {
			self::locked_note( $key, __( 'checkbox', 'castellers-api' ) );
		}
		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$msg     = isset( $_GET['cccc_msg'] ) ? sanitize_key( wp_unslash( $_GET['cccc_msg'] ) ) : '';
		$n       = isset( $_GET['cccc_n'] ) ? absint( $_GET['cccc_n'] ) : 0;
		$notices = [
			'cache_cleared' => [ 'success', __( 'Cache cleared.', 'castellers-api' ) ],
			'test_ok'       => [
				'success',
				sprintf(
					/* translators: %d: number of upcoming events returned by the API */
					_n( 'Connection OK — %d upcoming event returned.', 'Connection OK — %d upcoming events returned.', $n, 'castellers-api' ),
					$n
				),
			],
			'test_fail'     => [ 'error', __( 'Connection failed. Check the token, the colla ID and that the server can reach castellscat.cat.', 'castellers-api' ) ],
		];

		include CCCC_API_DIR . 'admin/views/settings-page.php';
	}

	private static function back( $msg, array $extra = [] ) {
		wp_safe_redirect( add_query_arg( array_merge( [ 'page' => CCCC_Settings::PAGE_SLUG, 'cccc_msg' => $msg ], $extra ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function handle_clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'castellers-api' ), 403 );
		}
		check_admin_referer( 'cccc_api_clear_cache' );
		CCCC_Settings::bump_cache();
		self::back( 'cache_cleared' );
	}

	public static function handle_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'castellers-api' ), 403 );
		}
		check_admin_referer( 'cccc_api_test' );
		$xml = CCCC_Client::fetch( 'agenda', [], true );
		if ( null === $xml ) {
			self::back( 'test_fail' );
		}
		self::back( 'test_ok', [ 'cccc_n' => count( $xml->diada ) ] );
	}
}
