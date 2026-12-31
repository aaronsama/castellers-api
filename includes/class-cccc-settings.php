<?php
/**
 * Configuration shared by the admin and public sides.
 *
 * Every value can come from a wp-config.php constant (which wins) or from the saved option.
 */
final class CCCC_Settings {

	const OPTION     = 'cccc_api_settings';
	const VER_OPTION = 'cccc_api_cache_ver';
	const PAGE_SLUG  = 'cccc-api';
	const CONSTANTS  = [
		'token_id'  => 'CCCC_API_TOKEN_ID',
		'token_key' => 'CCCC_API_TOKEN_KEY',
		'colla_id'  => 'CCCC_API_COLLA_ID',
		'own_name'  => 'CCCC_API_OWN_NAME',
		'short_names' => 'CCCC_API_SHORT_NAMES',
	];

	public static function saved() {
		$o = get_option( self::OPTION, [] );
		return is_array( $o ) ? $o : [];
	}

	public static function is_locked( $key ) {
		return defined( self::CONSTANTS[ $key ] );
	}

	public static function constant_name( $key ) {
		return self::CONSTANTS[ $key ];
	}

	public static function get( $key, $default = '' ) {
		if ( self::is_locked( $key ) ) {
			return constant( self::CONSTANTS[ $key ] );
		}
		$o = self::saved();
		return ( isset( $o[ $key ] ) && '' !== $o[ $key ] ) ? $o[ $key ] : $default;
	}

	public static function colla_id() {
		$c = (int) self::get( 'colla_id', 46 );
		return $c > 0 ? $c : 46;
	}

	public static function own_name() {
		return (string) self::get( 'own_name', 'Castellers de Badalona' );
	}

	public static function short_names() {
		return filter_var( self::get( 'short_names', '' ), FILTER_VALIDATE_BOOLEAN );
	}

	public static function has_credentials() {
		return '' !== trim( (string) self::get( 'token_id' ) ) && '' !== trim( (string) self::get( 'token_key' ) );
	}

	public static function settings_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
	}

	/* Cache invalidation: the version is part of every cache key, so bumping it orphans old entries. */

	public static function cache_version() {
		return (int) get_option( self::VER_OPTION, 1 );
	}

	public static function bump_cache() {
		update_option( self::VER_OPTION, self::cache_version() + 1, false );
	}
}
