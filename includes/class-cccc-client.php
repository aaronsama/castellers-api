<?php
/**
 * Talks to the castellscat.cat API: HTTP request, caching and XML parsing.
 */
final class CCCC_Client {

	const BASE       = 'https://castellscat.cat/api/colla/';
	const FRESH_TTL  = 15 * MINUTE_IN_SECONDS;
	const STALE_TTL  = 7 * DAY_IN_SECONDS; // last good copy, used if the API is down
	const CLOSED_TTL = 30 * DAY_IN_SECONDS; // results whose range ended more than a year ago

	/**
	 * Whether a request is closed history: results (actuacions) whose date range ended
	 * more than one year ago in the site timezone. Agenda and current/previous year stay open.
	 */
	public static function is_closed( $endpoint, array $query = [] ) {
		if ( 'actuacions' !== $endpoint || ! isset( $query['date_end'] ) || ! is_scalar( $query['date_end'] ) ) {
			return false;
		}
		$end = (string) $query['date_end'];
		if ( ! CCCC_Format::valid_date( $end ) ) {
			return false;
		}
		$tz     = wp_timezone();
		$closed = DateTimeImmutable::createFromFormat( '!Y-m-d', $end, $tz );
		$cutoff = ( new DateTimeImmutable( 'today', $tz ) )->modify( '-1 year' );
		return false !== $closed && $closed < $cutoff;
	}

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
				$fresh_ttl = self::is_closed( $endpoint, $query ) ? self::CLOSED_TTL : self::FRESH_TTL;
				$stale_ttl = max( self::STALE_TTL, $fresh_ttl );
				set_transient( $key, $body, $fresh_ttl );
				set_transient( $key . '_stale', $body, $stale_ttl );
				return $xml;
			}
		}

		$stale = get_transient( $key . '_stale' );
		return false !== $stale ? self::parse( $stale ) : null;
	}
}
