<?php
/**
 * Minimal stand-ins for the WordPress functions the plugin calls, so the plugin can be
 * exercised from the command line without WordPress. NOT a WordPress emulator: it only
 * implements what this plugin uses. Used by tests/smoke-test.php.
 *
 * State lives in $GLOBALS['cccc_test']:
 *   locale   'en' | 'ca'   drives determine_locale(), month names and translations
 *   options  array         the option store
 *   cache    array         the transient store
 *   http     'ok'|'fail'   what wp_remote_get() returns
 *   empty    bool          serve an empty <agenda/> / <ranking/>
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

define( 'ABSPATH', sys_get_temp_dir() . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['cccc_test'] = [ 'locale' => 'en', 'options' => [], 'cache' => [], 'ttls' => [], 'scripts' => [], 'hooks' => [], 'shortcodes' => [], 'http' => 'ok', 'empty' => false, 'mo' => [], 'requests' => [] ];

/* ---------- translations: a tiny .mo reader, so Catalan can be tested ---------- */

function cccc_test_load_mo( $file ) {
	$d     = file_get_contents( $file );
	$magic = unpack( 'V', substr( $d, 0, 4 ) )[1];
	$f     = ( 0x950412de === $magic ) ? 'V' : 'N';
	$h     = unpack( "{$f}rev/{$f}n/{$f}o/{$f}t", substr( $d, 4, 16 ) );
	$map   = [];
	for ( $i = 0; $i < $h['n']; $i++ ) {
		$o = unpack( "{$f}len/{$f}off", substr( $d, $h['o'] + 8 * $i, 8 ) );
		$t = unpack( "{$f}len/{$f}off", substr( $d, $h['t'] + 8 * $i, 8 ) );
		$k = substr( $d, $o['off'], $o['len'] );
		if ( '' !== $k ) {
			$map[ $k ] = substr( $d, $t['off'], $t['len'] );
		}
	}
	return $map;
}

function cccc_test_set_locale( $locale ) {
	$GLOBALS['cccc_test']['locale'] = $locale;
	$GLOBALS['cccc_test']['mo']     = 'ca' === $locale ? cccc_test_load_mo( __DIR__ . '/../languages/castellers-api-ca.mo' ) : [];
}

function cccc_test_reset( array $options = [] ) {
	$GLOBALS['cccc_test']['options']  = $options;
	$GLOBALS['cccc_test']['cache']    = [];
	$GLOBALS['cccc_test']['ttls']     = [];
	$GLOBALS['cccc_test']['scripts']  = [];
	$GLOBALS['cccc_test']['http']     = 'ok';
	$GLOBALS['cccc_test']['empty']    = false;
	$GLOBALS['cccc_test']['requests'] = [];
	$_GET = [];
}

function __( $s, $d = '' ) {
	$m = $GLOBALS['cccc_test']['mo'];
	return ( isset( $m[ $s ] ) && '' !== $m[ $s ] ) ? $m[ $s ] : $s;
}
function _n( $a, $b, $n, $d = '' ) {
	$m = $GLOBALS['cccc_test']['mo'];
	if ( isset( $m[ $a . "\0" . $b ] ) ) {
		$parts = explode( "\0", $m[ $a . "\0" . $b ] );
		return $parts[ 1 == $n ? 0 : 1 ] ?? $a;
	}
	return 1 == $n ? $a : $b;
}
function esc_html__( $s, $d = '' ) { return esc_html( __( $s ) ); }
function esc_html_e( $s, $d = '' ) { echo esc_html( __( $s ) ); }

/* ---------- escaping and sanitising ---------- */

function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_html( $s ); }
function absint( $v ) { return abs( (int) $v ); }
function wp_unslash( $v ) { return $v; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function sanitize_html_class( $s ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', $s ); }
function selected( $a, $b, $echo = true ) { return (string) $a === (string) $b ? ' selected' : ''; }

/* ---------- hooks, options, cache ---------- */

function add_action( $h, $cb ) { $GLOBALS['cccc_test']['hooks'][ $h ][] = $cb; }
function add_filter( $h, $cb ) {}
function add_shortcode( $n, $cb ) { $GLOBALS['cccc_test']['shortcodes'][ $n ] = $cb; }
function shortcode_atts( $d, $a ) { return array_merge( $d, array_intersect_key( (array) $a, $d ) ); }
function get_option( $k, $d = false ) { return $GLOBALS['cccc_test']['options'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['cccc_test']['options'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['cccc_test']['cache'][ $k ] ?? false; }
function set_transient( $k, $v, $expire = 0 ) { $GLOBALS['cccc_test']['cache'][ $k ] = $v; $GLOBALS['cccc_test']['ttls'][ $k ] = $expire; return true; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_enqueue_script( $handle, $src = '', $deps = [], $ver = false, $in_footer = false ) {
	$GLOBALS['cccc_test']['scripts'][] = [ 'handle' => $handle, 'src' => $src, 'deps' => $deps, 'ver' => $ver, 'in_footer' => $in_footer ];
}
function plugins_url( $path = '', $plugin = '' ) { return 'https://example.test/wp-content/plugins/castellers-api/' . ltrim( $path, '/' ); }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_basename( $f ) { return 'castellers-api/castellers-api.php'; }
function load_plugin_textdomain() { return true; }
function current_user_can( $c ) { return true; }
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function is_admin() { return true; }

/* ---------- HTTP: serves the sample files in docs/samples ---------- */

function wp_remote_get( $url ) {
	$t = &$GLOBALS['cccc_test'];
	$t['requests'][] = $url;
	if ( 'fail' === $t['http'] ) {
		return [ 'code' => 500, 'body' => '' ];
	}
	$agenda = false !== strpos( $url, '/agenda' );
	if ( $t['empty'] ) {
		return [ 'code' => 200, 'body' => $agenda ? '<agenda></agenda>' : '<ranking></ranking>' ];
	}
	return [ 'code' => 200, 'body' => file_get_contents( __DIR__ . '/../docs/samples/' . ( $agenda ? 'agenda' : 'results' ) . '.sample.xml' ) ];
}
function is_wp_error( $x ) { return false; }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }

/* ---------- dates and locale ---------- */

function wp_timezone() { return new DateTimeZone( 'Europe/Madrid' ); }
function determine_locale() { return 'ca' === $GLOBALS['cccc_test']['locale'] ? 'ca' : 'en_US'; }
function wp_date( $f, $ts = null ) {
	$ts = $ts ?? time();
	$d  = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( wp_timezone() );
	if ( 'F' === $f && 'ca' === $GLOBALS['cccc_test']['locale'] ) {
		$m = [ 1 => 'gener', 'febrer', 'març', 'abril', 'maig', 'juny', 'juliol', 'agost', 'setembre', 'octubre', 'novembre', 'desembre' ];
		return $m[ (int) $d->format( 'n' ) ];
	}
	return $d->format( $f );
}

/* ---------- admin helpers (output markers only) ---------- */

function add_options_page() {}
function register_setting() {}
function settings_fields( $g ) { echo "[settings_fields:$g]"; }
function wp_nonce_field( $a ) { echo "[nonce:$a]"; }
function submit_button( $t = '', $type = '', $name = '', $wrap = true ) { echo '<button>' . esc_html( $t ?: 'Save Changes' ) . '</button>'; }
