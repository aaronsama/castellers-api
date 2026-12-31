<?php
/**
 * Talks to the castellscat.cat API: HTTP request, caching and XML parsing.
 */
final class CCCC_Client {

	const BASE      = 'https://castellscat.cat/api/colla/';
	const FRESH_TTL = 15 * MINUTE_IN_SECONDS;
	const STALE_TTL = 7 * DAY_IN_SECONDS; // last good copy, used if the API is down

	private static function parse( $body ) {
		if ( ! is_string( $body ) || '' === $body ) {
			return null;
		}
		$prev = libxml_use_internal_errors( true );
		$xml  = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		// An empty root element is falsy in PHP, so compare against false explicitly.
		return false === $xml ? null : $xml;
	}

	/**
	 * @param string $endpoint 'agenda' or 'actuacions'.
	 * @param array  $query    Extra query parameters (e.g. date_start, date_end).
	 * @param bool   $force    Skip the fresh cache (used by the "Test connection" button).
	 * @return SimpleXMLElement|null Null when unconfigured, unreachable or invalid.
	 */
	public static function fetch( $endpoint, array $query = [], $force = false ) {
		if ( ! CCCC_Settings::has_credentials() ) {
			return null;
		}
		$colla = CCCC_Settings::colla_id();
		$key   = 'cccc_api_' . md5( $colla . '|' . $endpoint . '|' . wp_json_encode( $query ) . '|' . CCCC_Settings::cache_version() ); // no token in the key

		if ( ! $force ) {
			$cached = get_transient( $key );
			if ( false !== $cached ) {
				return self::parse( $cached );
			}
		}

		$url = self::BASE . $colla . '/' . $endpoint . '?' . http_build_query(
			array_merge(
				[
					'api_token_id'  => (string) CCCC_Settings::get( 'token_id' ),
					'api_token_key' => (string) CCCC_Settings::get( 'token_key' ),
				],
				$query
			)
		);
		$res = wp_remote_get( $url, [ 'timeout' => 8 ] );

		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$body = wp_remote_retrieve_body( $res );
			$xml  = self::parse( $body );
			if ( null !== $xml ) {
				set_transient( $key, $body, self::FRESH_TTL );
				set_transient( $key . '_stale', $body, self::STALE_TTL );
				return $xml;
			}
		}

		$stale = get_transient( $key . '_stale' );
		return false !== $stale ? self::parse( $stale ) : null;
	}
}
