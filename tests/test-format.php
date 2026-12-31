<?php
/**
 * Plain-PHP checks for the pure helpers in CCCC_Format (no WordPress needed).
 * Run:  php tests/test-format.php
 * Exits with a non-zero status if any check fails.
 */
require __DIR__ . '/../includes/class-cccc-format.php';

$failures = 0;
function check( $label, $actual, $expected ) {
	global $failures;
	$ok = $actual === $expected;
	if ( ! $ok ) {
		$failures++;
	}
	printf( "%s  %-44s %s\n", $ok ? 'ok  ' : 'FAIL', $label, $ok ? '' : '→ got ' . var_export( $actual, true ) . ', expected ' . var_export( $expected, true ) );
}

// Short castell names.
$short = [
	'Pilar de quatre'                  => 'pd4',
	'PILAR DE CINC'                    => 'pd5',
	'Pilar de quatre per sota'         => 'pd4 per sota',
	'PILAR DE QUATRE CAMINANT'         => 'pd4 caminant',
	'Tres de set'                      => '3d7',
	'Tres de set per sota'             => '3d7 per sota',
	'TRES DE SET AMB PILAR / AGULLA'   => '3d7 amb pilar / agulla',
	'Dos de nou amb folre'             => '2d9 amb folre',
	'TRES DE DEU AMB FOLRE I MANILLES' => '3d10 amb folre i manilles',
	'Set de set'                       => '7d7',
	'Torre de set'                     => null, // no rule: left untouched
	'Vano de cinc'                     => null,
	'Tres de setanta'                  => null, // whole words only
	'Pilar de setze'                   => null,
];
foreach ( $short as $in => $out ) {
	check( "castell_short: $in", CCCC_Format::castell_short( $in ), $out );
}

// Display name with the setting on and off.
check( 'castell (short on, rule applies)', CCCC_Format::castell( 'PILAR DE QUATRE', true ), 'pd4' );
check( 'castell (short on, no rule)', CCCC_Format::castell( 'TORRE DE SET', true ), 'Torre de set' );
check( 'castell (short off)', CCCC_Format::castell( 'PILAR DE QUATRE', false ), 'Pilar de quatre' );

// Text helpers.
check( 'text decodes double-encoded entities', CCCC_Format::text( ' Plaça de l&#039;Església ' ), "Plaça de l'Església" );
check( 'sentence_case', CCCC_Format::sentence_case( 'CINC DE SET' ), 'Cinc de set' );
check( 'valid_date 2026-02-28', CCCC_Format::valid_date( '2026-02-28' ), true );
check( 'valid_date 2026-02-30', CCCC_Format::valid_date( '2026-02-30' ), false );
check( 'valid_date garbage', CCCC_Format::valid_date( '08/11/2026' ), false );

echo $failures ? "\n$failures check(s) failed.\n" : "\nAll checks passed.\n";
exit( $failures ? 1 : 0 );
