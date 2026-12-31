<?php
/**
 * Smoke test of the whole plugin (shortcodes, admin page, settings, cache, translations)
 * using the stubs in tests/stubs.php and the sample responses in docs/samples/.
 * No WordPress needed.   Run:  php tests/smoke-test.php
 * It does NOT replace testing inside a real WordPress.
 */
require __DIR__ . '/stubs.php';
require __DIR__ . '/../castellers-api.php';
foreach ( $GLOBALS['cccc_test']['hooks']['plugins_loaded'] as $cb ) {
	$cb();
}

$failures = 0;
function ok( $label, $cond ) {
	global $failures;
	if ( ! $cond ) {
		$failures++;
	}
	printf( "%s  %s\n", $cond ? 'ok  ' : 'FAIL', $label );
}
// Note: output is HTML-escaped, so an apostrophe in expected text must be written as &#039;.
function has( $label, $html, $needle ) { ok( $label, false !== strpos( $html, $needle ) ); }
function lacks( $label, $html, $needle ) { ok( $label, false === strpos( $html, $needle ) ); }
function sc( $name, array $atts = [] ) { return $GLOBALS['cccc_test']['shortcodes'][ $name ]( $atts ); }
function page( $query = [] ) { $_GET = $query; ob_start(); CCCC_Admin::render_page(); return ob_get_clean(); }
function last_ttls() {
	$fresh = null;
	$stale = null;
	foreach ( $GLOBALS['cccc_test']['ttls'] as $k => $ttl ) {
		if ( '_stale' === substr( $k, -6 ) ) {
			$stale = $ttl;
		} else {
			$fresh = $ttl;
		}
	}
	return [ $fresh, $stale ];
}

$creds   = [ 'token_id' => 'tid', 'token_key' => 'tkey' ];
$current = (int) wp_date( 'Y' );

/* ---- agenda ---- */
cccc_test_set_locale( 'ca' ); cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_agenda' );
has( 'agenda: Catalan date', $h, '8 de novembre de 2026' );
has( 'agenda: entity decoded then escaped', $h, 'Plaça de l&#039;Església' );
has( 'agenda: time shown', $h, '11:30 h' );
has( 'agenda: other colla linked with https', $h, 'href="https://www.castellersdecaldes.cat"' );
lacks( 'agenda: own colla hidden from the list', $h, '>Castellers de Badalona<' );
has( 'agenda (ca): label translated', $h, 'Amb:' );
lacks( 'agenda: no contact data rendered', $h, '@' );
has( 'agenda: request carries token and colla 46', implode( ' ', $GLOBALS['cccc_test']['requests'] ), '/colla/46/agenda?api_token_id=tid&api_token_key=tkey' );
cccc_test_set_locale( 'en' ); cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_agenda' );
has( 'agenda (en): date format', $h, '8 November 2026' );
has( 'agenda (en): label', $h, 'With:' );
has( 'agenda: date_format attribute', sc( 'castellers_agenda', [ 'date_format' => 'd/m/Y' ] ), '08/11/2026' );
lacks( 'agenda: show_colles="no" hides colles', sc( 'castellers_agenda', [ 'show_colles' => 'no' ] ), 'cccc-diada-colles' );
lacks( 'agenda: no legacy cb- CSS classes', $h, 'class="cb-' );
$GLOBALS['cccc_test']['empty'] = true; $GLOBALS['cccc_test']['cache'] = [];
has( 'agenda: empty list message', sc( 'castellers_agenda' ), 'No upcoming events.' );

/* ---- results ---- */
cccc_test_set_locale( 'ca' ); cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_results', [ 'year' => '2026' ] );
has( 'results: year → whole-year range', implode( ' ', $GLOBALS['cccc_test']['requests'] ), 'date_start=2026-01-01&date_end=2026-12-31' );
has( 'results: castells sorted by round, sentence case', $h, '<span class="cccc-castell">Cinc de set</span>' );
has( 'results: result class', $h, 'cccc-actuacio cccc-result-descarregat' );
has( 'results: note shown', $h, 'Diada emesa per La Xarxa.' );
lacks( 'results: no picker by default', $h, '<form' );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds + [ 'short_names' => '1' ] ] );
$h = sc( 'castellers_results', [ 'year' => '2026' ] );
has( 'short names: N de M', $h, '<span class="cccc-castell">5d7</span>' );
has( 'short names: extra text kept', $h, '3d7 amb pilar / agulla' );
$h = sc( 'castellers_results', [ 'year' => '2026', 'short_names' => 'no' ] );
has( 'short_names attr: "no" overrides enabled setting', $h, '<span class="cccc-castell">Cinc de set</span>' );
lacks( 'short_names attr: "no" hides short names', $h, '5d7' );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_results', [ 'year' => '2026', 'short_names' => 'yes' ] );
has( 'short_names attr: "yes" overrides disabled setting', $h, '<span class="cccc-castell">5d7</span>' );
has( 'short_names attr: extra text kept', $h, '3d7 amb pilar / agulla' );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_results', [ 'date_start' => '2026-13-45' ] );
has( 'results: invalid date ignored', implode( ' ', $GLOBALS['cccc_test']['requests'] ), 'date_start=' . $current . '-01-01' );

/* ---- year picker ---- */
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_results', [ 'year' => '2026' ] );
ok( 'picker: script not enqueued without picker', [] === $GLOBALS['cccc_test']['scripts'] );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = sc( 'castellers_results', [ 'picker' => 'yes' ] );
ok( 'picker: one option per year, 1997..current', substr_count( $h, '<option' ) === $current - 1997 + 1 );
has( 'picker: current year selected by default', $h, '<option value="' . $current . '" selected>' );
has( 'picker (ca): label', $h, '>Any</label>' );
lacks( 'picker: no inline onchange handler', $h, 'onchange' );
has( 'picker: select id uses cccc prefix', $h, 'id="cccc-year-' );
has( 'picker: form class uses cccc prefix', $h, 'class="cccc-year-picker"' );
has( 'picker: query parameter name kept as cb_year', $h, 'name="cb_year"' );
ok( 'picker: external script enqueued once', 1 === count( $GLOBALS['cccc_test']['scripts'] ) );
if ( isset( $GLOBALS['cccc_test']['scripts'][0] ) ) {
	$s = $GLOBALS['cccc_test']['scripts'][0];
	ok( 'picker: script handle', 'castellers-api-year-picker' === $s['handle'] );
	ok( 'picker: script points to public/js/year-picker.js', false !== strpos( $s['src'], '/public/js/year-picker.js' ) );
	ok( 'picker: script loaded in footer', true === $s['in_footer'] );
}
$_GET = [ 'cb_year' => '2008', 'page_id' => '8168' ];
$h = sc( 'castellers_results', [ 'picker' => 'yes' ] );
has( 'picker: ?cb_year selects the year', $h, '<option value="2008" selected>' );
has( 'picker: requests that year', implode( ' ', $GLOBALS['cccc_test']['requests'] ), 'date_start=2008-01-01&date_end=2008-12-31' );
has( 'picker: other query args preserved', $h, 'name="page_id" value="8168"' );
foreach ( [ '1990', 'abc', (string) ( $current + 1 ) ] as $bad ) {
	$_GET = [ 'cb_year' => $bad ];
	has( "picker: invalid cb_year '$bad' falls back", sc( 'castellers_results', [ 'picker' => 'yes' ] ), '<option value="' . $current . '" selected>' );
}

/* ---- cache TTLs for closed years ---- */
ok( 'closed: two years ago is closed', CCCC_Client::is_closed( 'actuacions', [ 'date_end' => ( $current - 2 ) . '-12-31' ] ) );
ok( 'closed: last year is not closed', ! CCCC_Client::is_closed( 'actuacions', [ 'date_end' => ( $current - 1 ) . '-12-31' ] ) );
ok( 'closed: agenda is never closed', ! CCCC_Client::is_closed( 'agenda', [ 'date_end' => ( $current - 2 ) . '-12-31' ] ) );
ok( 'closed: missing date_end is not closed', ! CCCC_Client::is_closed( 'actuacions', [] ) );
ok( 'closed TTL is 30 days', CCCC_Client::CLOSED_TTL === 30 * DAY_IN_SECONDS );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_results', [ 'year' => (string) ( $current - 2 ) ] );
list( $fresh, $stale ) = last_ttls();
ok( 'cache: closed year fresh TTL is 30 days', CCCC_Client::CLOSED_TTL === $fresh );
ok( 'cache: closed year stale TTL at least 30 days', null !== $stale && $stale >= $fresh );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_results', [ 'year' => (string) $current ] );
list( $fresh, $stale ) = last_ttls();
ok( 'cache: current year fresh TTL is 15 minutes', CCCC_Client::FRESH_TTL === $fresh );
ok( 'cache: current year stale TTL is 7 days', CCCC_Client::STALE_TTL === $stale );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_results', [ 'year' => (string) ( $current - 1 ) ] );
list( $fresh, $stale ) = last_ttls();
ok( 'cache: previous year stays on short TTLs', CCCC_Client::FRESH_TTL === $fresh && CCCC_Client::STALE_TTL === $stale );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_agenda' );
list( $fresh, $stale ) = last_ttls();
ok( 'cache: agenda stays on short TTLs', CCCC_Client::FRESH_TTL === $fresh && CCCC_Client::STALE_TTL === $stale );

/* ---- cache, fallback, configuration ---- */
cccc_test_set_locale( 'en' ); cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
sc( 'castellers_agenda' ); sc( 'castellers_agenda' );
ok( 'cache: second call served from cache', count( $GLOBALS['cccc_test']['requests'] ) === 1 );
foreach ( array_keys( $GLOBALS['cccc_test']['cache'] ) as $k ) { // expire the fresh copy, keep the stale one
	if ( '_stale' !== substr( $k, -6 ) ) { unset( $GLOBALS['cccc_test']['cache'][ $k ] ); }
}
$GLOBALS['cccc_test']['http'] = 'fail';
has( 'fallback: stale copy used when the API fails', sc( 'castellers_agenda' ), 'Caldes de Montbui' );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] ); $GLOBALS['cccc_test']['http'] = 'fail';
has( 'failure without stale copy: message', sc( 'castellers_agenda' ), 'Data is not available right now.' );
cccc_test_reset( [] );
has( 'unconfigured: admin hint', sc( 'castellers_agenda' ), 'configure the API credentials' );
ok( 'unconfigured: no HTTP request made', count( $GLOBALS['cccc_test']['requests'] ) === 0 );
cccc_test_reset( [ CCCC_Settings::OPTION => $creds + [ 'colla_id' => '12' ] ] );
sc( 'castellers_agenda' );
has( 'settings: colla ID used in the URL', implode( ' ', $GLOBALS['cccc_test']['requests'] ), '/colla/12/agenda' );

/* ---- settings sanitising ---- */
cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$v = CCCC_Settings::cache_version();
$o = CCCC_Admin::sanitize( [ 'token_id' => ' new ', 'token_key' => '', 'colla_id' => '0', 'short_names' => '1' ] );
ok( 'sanitize: blank token key keeps the saved one', 'tkey' === $o['token_key'] );
ok( 'sanitize: colla ID 0 falls back to 46', 46 === $o['colla_id'] );
ok( 'sanitize: checkbox ticked', '1' === $o['short_names'] );
ok( 'sanitize: unticked checkbox stores empty', '' === CCCC_Admin::sanitize( [ 'token_id' => 'x' ] )['short_names'] );
ok( 'sanitize: saving bumps the cache version', CCCC_Settings::cache_version() > $v );

/* ---- admin page, English and Catalan ---- */
cccc_test_set_locale( 'en' ); cccc_test_reset( [ CCCC_Settings::OPTION => $creds ] );
$h = page( [ 'cccc_msg' => 'test_ok', 'cccc_n' => '2' ] );
has( 'admin (en): plural notice', $h, 'Connection OK — 2 upcoming events returned.' );
has( 'admin (en): singular notice', page( [ 'cccc_msg' => 'test_ok', 'cccc_n' => '1' ] ), 'Connection OK — 1 upcoming event returned.' );
has( 'admin (en): fields and tools', $h, 'API token ID' );
has( 'admin (en): closed-year cache described', $h, 'results ending more than one year ago are cached for 30 days' );
has( 'admin: AI-assistance notice', $h, 'developed with the assistance of Claude' );
has( 'admin: licence shown', $h, 'MIT licence' );
lacks( 'admin: saved token key never printed', $h, 'tkey' );
cccc_test_set_locale( 'ca' );
$h = page( [ 'cccc_msg' => 'test_ok', 'cccc_n' => '2' ] );
has( 'admin (ca): plural notice', $h, "Connexió correcta — s&#039;han rebut 2 diades properes." );
has( 'admin (ca): singular notice', page( [ 'cccc_msg' => 'test_ok', 'cccc_n' => '1' ] ), "Connexió correcta — s&#039;ha rebut 1 diada propera." );
has( 'admin (ca): section titles', $h, 'Quant a' );
has( 'admin (ca): closed-year cache described', $h, 'resultats que van acabar fa més d&#039;un any es desen durant 30 dies' );
has( 'admin (ca): AI-assistance notice', $h, "desenvolupat amb l&#039;ajuda de Claude" );

echo $failures ? "\n$failures check(s) failed.\n" : "\nAll smoke checks passed.\n";
exit( $failures ? 1 : 0 );
