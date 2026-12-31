<?php
/**
 * Stateless text and date helpers.
 */
final class CCCC_Format {

	// Catalan number words used in castell names.
	const NUMBERS = [
		'un' => 1, 'dos' => 2, 'tres' => 3, 'quatre' => 4, 'cinc' => 5,
		'sis' => 6, 'set' => 7, 'vuit' => 8, 'nou' => 9, 'deu' => 10,
	];

	// The API double-encodes entities inside CDATA (e.g. "l&#039;Església"), so decode before escaping.
	public static function text( $v ) {
		return trim( html_entity_decode( (string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	public static function valid_date( $d ) {
		return (bool) preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $d, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	public static function date( $ymd, $format = '' ) {
		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $ymd, wp_timezone() );
		if ( ! $dt ) {
			return (string) $ymd;
		}
		$ts = $dt->getTimestamp();
		if ( '' !== $format ) {
			return wp_date( $format, $ts );
		}
		if ( 0 === strpos( determine_locale(), 'ca' ) ) {
			$month = mb_strtolower( wp_date( 'F', $ts ) );
			$de    = preg_match( '/^[aeiou]/u', $month ) ? 'd’' : 'de ';
			return sprintf( '%d %s%s de %d', wp_date( 'j', $ts ), $de, $month, wp_date( 'Y', $ts ) );
		}
		return wp_date( 'j F Y', $ts );
	}

	public static function sentence_case( $s ) {
		$s = mb_strtolower( $s );
		return mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
	}

	/**
	 * Short form of a castell name, or null when no rule applies.
	 *   "Pilar de N" -> pdN      e.g. "Pilar de quatre per sota" -> "pd4 per sota"
	 *   "N de M"     -> NdM      e.g. "Tres de set amb pilar / agulla" -> "3d7 amb pilar / agulla"
	 * Any text after the name is kept as is (lowercased).
	 */
	public static function castell_short( $name ) {
		$n   = mb_strtolower( trim( (string) $name ) );
		$num = implode( '|', array_keys( self::NUMBERS ) );
		if ( preg_match( '/^pilar de (' . $num . ')(?=\s|$)(.*)$/su', $n, $m ) ) {
			return 'pd' . self::NUMBERS[ $m[1] ] . $m[2];
		}
		if ( preg_match( '/^(' . $num . ') de (' . $num . ')(?=\s|$)(.*)$/su', $n, $m ) ) {
			return self::NUMBERS[ $m[1] ] . 'd' . self::NUMBERS[ $m[2] ] . $m[3];
		}
		return null;
	}

	/** Display name of a castell: short form when enabled and a rule applies, otherwise sentence case. */
	public static function castell( $name, $short = false ) {
		if ( $short ) {
			$s = self::castell_short( $name );
			if ( null !== $s ) {
				return $s;
			}
		}
		return self::sentence_case( $name );
	}

	// Escaped URL; adds https:// when the API gives a bare "www.example.cat".
	public static function url( $web ) {
		$web = trim( (string) $web );
		if ( '' === $web ) {
			return '';
		}
		return esc_url( preg_match( '#^https?://#i', $web ) ? $web : 'https://' . $web );
	}
}
