<?php
/**
 * Public-facing output: the [castellers_agenda] and [castellers_results] shortcodes.
 */
final class CCCC_Shortcodes {

	public static function register() {
		add_shortcode( 'castellers_agenda', [ __CLASS__, 'agenda' ] );
		add_shortcode( 'castellers_results', [ __CLASS__, 'results' ] );
	}

	private static function unavailable() {
		if ( ! CCCC_Settings::has_credentials() && current_user_can( 'manage_options' ) ) {
			// Only administrators see this hint; visitors get the generic message below.
			$link = '<a href="' . esc_url( CCCC_Settings::settings_url() ) . '">' . esc_html__( 'configure the API credentials', 'castellers-api' ) . '</a>';
			/* translators: %s: link to the plugin settings page */
			return '<p class="cccc-api-error">' . sprintf( esc_html__( 'Castellers API: %s.', 'castellers-api' ), $link ) . '</p>';
		}
		return '<p class="cccc-api-error">' . esc_html__( 'Data is not available right now.', 'castellers-api' ) . '</p>';
	}

	/** GET form with a <select> of years, newest first. Other query args of the page are preserved. */
	private static function year_picker( $selected, $first, $last ) {
		static $n = 0;
		$id  = 'cccc-year-' . ( ++$n );
		wp_enqueue_script( 'castellers-api-year-picker', plugins_url( 'public/js/year-picker.js', CCCC_API_FILE ), [], CCCC_API_VERSION, true );
		$out = '<form class="cccc-year-picker" method="get" action="">';
		foreach ( $_GET as $k => $v ) { // keep e.g. ?page_id=123 on sites with plain permalinks
			if ( 'cb_year' !== $k && is_scalar( $v ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( (string) $v ) ) ) . '" />';
			}
		}
		$out .= '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Year', 'castellers-api' ) . '</label> '
			. '<select id="' . esc_attr( $id ) . '" name="cb_year">';
		for ( $y = $last; $y >= $first; $y-- ) {
			$out .= '<option value="' . (int) $y . '"' . selected( $selected, $y, false ) . '>' . (int) $y . '</option>';
		}
		$out .= '</select><noscript> <button type="submit">' . esc_html__( 'Show', 'castellers-api' ) . '</button></noscript></form>';
		return $out;
	}

	/* [castellers_agenda limit="10" date_format="" show_colles="yes"] */

	public static function agenda( $atts ) {
		$a   = shortcode_atts( [ 'limit' => 0, 'date_format' => '', 'show_colles' => 'yes' ], $atts, 'castellers_agenda' );
		$xml = CCCC_Client::fetch( 'agenda' );
		if ( null === $xml ) {
			return self::unavailable();
		}

		$items = [];
		foreach ( $xml->diada as $d ) {
			$items[] = $d;
		}
		usort( $items, function ( $x, $y ) {
			return strcmp( (string) $x->data, (string) $y->data );
		} );
		if ( absint( $a['limit'] ) > 0 ) {
			$items = array_slice( $items, 0, absint( $a['limit'] ) );
		}
		if ( ! $items ) {
			return '<p class="cccc-agenda-empty">' . esc_html__( 'No upcoming events.', 'castellers-api' ) . '</p>';
		}

		$own = CCCC_Settings::own_name();
		$out = '<div class="cccc-agenda">';
		foreach ( $items as $d ) {
			$out .= '<article class="cccc-diada">';
			$out .= '<h3 class="cccc-diada-title">' . esc_html( CCCC_Format::text( $d->titol ) ) . '</h3>';
			$out .= '<p class="cccc-diada-when"><time datetime="' . esc_attr( (string) $d->data ) . '">'
				. esc_html( CCCC_Format::date( (string) $d->data, $a['date_format'] ) ) . '</time>'
				. ( '' !== trim( (string) $d->hora ) ? ' · ' . esc_html( (string) $d->hora ) . ' h' : '' ) . '</p>';
			$where = array_filter( [ CCCC_Format::text( $d->lloc ), CCCC_Format::text( $d->poblacio ) ] );
			if ( $where ) {
				$out .= '<p class="cccc-diada-where">' . esc_html( implode( ', ', $where ) ) . '</p>';
			}
			if ( '' !== CCCC_Format::text( $d->comentaris ) ) {
				$out .= '<p class="cccc-diada-note">' . esc_html( CCCC_Format::text( $d->comentaris ) ) . '</p>';
			}
			if ( 'yes' === $a['show_colles'] && isset( $d->colles->colla ) ) {
				$names = [];
				foreach ( $d->colles->colla as $c ) {
					$n = CCCC_Format::text( $c->nom );
					if ( '' === $n || 0 === strcasecmp( $n, $own ) ) {
						continue;
					}
					$u       = CCCC_Format::url( $c->web );
					$names[] = $u ? '<a href="' . $u . '" rel="noopener" target="_blank">' . esc_html( $n ) . '</a>' : esc_html( $n );
				}
				if ( $names ) {
					$out .= '<p class="cccc-diada-colles">' . esc_html__( 'With:', 'castellers-api' ) . ' ' . implode( ', ', $names ) . '</p>';
				}
			}
			$out .= '</article>';
		}
		return $out . '</div>';
	}

	/* [castellers_results year="2026" date_start="" date_end="" order="desc" limit="0" date_format="" picker="no" first_year="1997" short_names=""] */

	public static function results( $atts ) {
		$a = shortcode_atts( [
			'year' => '', 'date_start' => '', 'date_end' => '',
			'order' => 'desc', 'limit' => 0, 'date_format' => '',
			'picker' => 'no', 'first_year' => 1997, 'short_names' => '',
		], $atts, 'castellers_results' );

		// Year picker: the visitor's choice (?cb_year=YYYY) replaces year/date_start/date_end.
		$picker_html = '';
		if ( 'yes' === $a['picker'] ) {
			$current = (int) wp_date( 'Y' );
			$first   = max( 1900, min( (int) $a['first_year'], $current ) );
			$sel     = isset( $_GET['cb_year'] ) ? absint( wp_unslash( $_GET['cb_year'] ) ) : 0;
			if ( $sel < $first || $sel > $current ) {
				$default = preg_match( '/^\d{4}$/', (string) $a['year'] ) ? (int) $a['year'] : $current;
				$sel     = ( $default >= $first && $default <= $current ) ? $default : $current;
			}
			$a['year']       = (string) $sel;
			$a['date_start'] = '';
			$a['date_end']   = '';
			$picker_html     = self::year_picker( $sel, $first, $current );
		}

		$year  = preg_match( '/^\d{4}$/', (string) $a['year'] ) ? $a['year'] : '';
		$start = CCCC_Format::valid_date( $a['date_start'] ) ? $a['date_start'] : ( $year ? "$year-01-01" : wp_date( 'Y' ) . '-01-01' );
		$end   = CCCC_Format::valid_date( $a['date_end'] ) ? $a['date_end'] : ( $year ? "$year-12-31" : wp_date( 'Y-m-d' ) );

		$xml = CCCC_Client::fetch( 'actuacions', [ 'date_start' => $start, 'date_end' => $end ] );
		if ( null === $xml ) {
			return $picker_html . self::unavailable();
		}

		$items = [];
		foreach ( $xml->diada as $d ) {
			$items[] = $d;
		}
		usort( $items, function ( $x, $y ) use ( $a ) {
			$c = strcmp( (string) $x->fecha, (string) $y->fecha );
			return 'asc' === strtolower( $a['order'] ) ? $c : -$c;
		} );
		if ( absint( $a['limit'] ) > 0 ) {
			$items = array_slice( $items, 0, absint( $a['limit'] ) );
		}
		if ( ! $items ) {
			return $picker_html . '<p class="cccc-results-empty">' . esc_html__( 'No results for this period.', 'castellers-api' ) . '</p>';
		}

		$short_attr = trim( (string) $a['short_names'] );
		$short      = '' === $short_attr ? CCCC_Settings::short_names() : filter_var( $short_attr, FILTER_VALIDATE_BOOLEAN );
		$out        = $picker_html . '<div class="cccc-results">';
		foreach ( $items as $d ) {
			$out .= '<article class="cccc-diada">';
			$out .= '<h3 class="cccc-diada-title">' . esc_html( CCCC_Format::text( $d->titulo ) ) . '</h3>';
			$out .= '<p class="cccc-diada-when"><time datetime="' . esc_attr( (string) $d->fecha ) . '">'
				. esc_html( CCCC_Format::date( (string) $d->fecha, $a['date_format'] ) ) . '</time></p>';
			$where = array_filter( [ CCCC_Format::text( $d->lugar ), CCCC_Format::text( $d->poblacion ) ] );
			if ( $where ) {
				$out .= '<p class="cccc-diada-where">' . esc_html( implode( ', ', $where ) ) . '</p>';
			}
			$detail = CCCC_Format::text( $d->detalle );
			if ( preg_match( '/[\p{L}\p{N}]/u', $detail ) ) { // API uses "-" / "--" as "empty"
				$out .= '<p class="cccc-diada-note">' . esc_html( $detail ) . '</p>';
			}

			foreach ( $d->resultados as $r ) {
				$rows = [];
				foreach ( $r->actuaciones->actuacion as $act ) {
					$rows[] = $act;
				}
				usort( $rows, function ( $x, $y ) {
					return [ (int) $x->ronda, (int) $x->id ] <=> [ (int) $y->ronda, (int) $y->id ];
				} );
				if ( ! $rows ) {
					continue;
				}
				$out .= '<ol class="cccc-actuacions">';
				foreach ( $rows as $act ) {
					$res   = CCCC_Format::text( $act->resultado );
					$retry = (int) $act->intento > 1 ? ' (' . sprintf( /* translators: %d: attempt number */ __( 'attempt %d', 'castellers-api' ), (int) $act->intento ) . ')' : '';
					$out  .= '<li class="cccc-actuacio cccc-result-' . esc_attr( sanitize_html_class( sanitize_title( $res ) ) ) . '">'
						. '<span class="cccc-castell">' . esc_html( CCCC_Format::castell( CCCC_Format::text( $act->castillo ), $short ) ) . '</span> '
						. '<span class="cccc-resultat">' . esc_html( $res . $retry ) . '</span></li>';
				}
				$out .= '</ol>';
			}
			$out .= '</article>';
		}
		return $out . '</div>';
	}
}
