<?php
/**
 * Price maths tests, no WordPress needed:
 *   php -n plugins/workshop-crm/tests/pricing-test.php
 * The first case is the example in the laser quote spreadsheet (3 pieces, total $63.21).
 */

define( 'WCRM_TESTING', true );
require __DIR__ . '/../includes/pricing.php';
require __DIR__ . '/../includes/calculators.php';

$fails = 0;
function check( $name, $got, $want ) {
	global $fails;
	$ok = abs( (float) $got - (float) $want ) < 0.001;
	if ( ! $ok ) {
		++$fails;
	}
	printf( "%s %-58s got %8.2f  want %8.2f\n", $ok ? 'ok  ' : 'FAIL', $name, $got, $want );
}

$laser  = new WCRM_Calc_Laser();
$rates  = array(); // Defaults = the spreadsheet's Rate Card.
$rules  = array( 'rush_pct' => 25, 'breaks_on' => true, 'breaks' => wcrm_parse_breaks( '10:10, 50:15' ), 'minimum_on' => true, 'minimum' => 40 );
$bc_tax = array( array( 'label' => 'GST', 'rate' => 5 ), array( 'label' => 'PST', 'rate' => 7 ) );

// 1. Spreadsheet example: 3 pieces, 10 min engraving, 10 min cleanup, 2 setups, customer material.
$job = $laser->run( array( 'pieces' => 3, 'machine_min' => 10, 'cleanup_min' => 10, 'setups' => 2, 'customer_material' => 'yes' ), $rates );
$p   = wcrm_price( $job['lines'], $rules + array( 'pieces' => $job['pieces'] ) );
check( 'spreadsheet example: machine time line', $p['lines'][0]['amount'], 18.21 );
check( 'spreadsheet example: lines', count( $p['lines'] ), 4 );
check( 'spreadsheet example: total', $p['total'], 63.21 );
check( 'spreadsheet example: minimum not applied', (int) $p['minimum_applied'], 0 );

// 2. Small job under the minimum: total shows the $40 minimum.
$job = $laser->run( array( 'pieces' => 1, 'machine_min' => 5, 'setups' => 1, 'customer_material' => 'yes' ), $rates );
$p   = wcrm_price( $job['lines'], $rules + array( 'pieces' => 1 ) );
check( 'small job: price before minimum (9.10+15+5)', $p['full'], 29.10 );
check( 'small job: minimum applied', (int) $p['minimum_applied'], 1 );
check( 'small job: total = minimum', $p['total'], 40 );

// 3. Same job with the minimum turned off: actual price.
$p = wcrm_price( $job['lines'], array( 'minimum_on' => false ) + $rules + array( 'pieces' => 1 ) );
check( 'minimum off: total = actual price', $p['total'], 29.10 );

// 4. Quantity breaks: 10-49 pieces 10 %, 50+ 15 %, 9 pieces none.
foreach ( array( 9 => 0, 10 => 10, 49 => 10, 50 => 15, 200 => 15 ) as $n => $pct ) {
	check( "break for $n pieces (%)", wcrm_break_pct( $n, $rules['breaks'] ), $pct );
}
$job = $laser->run( array( 'pieces' => 50, 'machine_min' => 100, 'setups' => 1 ), $rates );
$p   = wcrm_price( $job['lines'], $rules + array( 'pieces' => 50 ) );
// 100 min x 1.15 / 60 x 95 = 182.08; + setup 15 = 197.08; 15 % off = 29.56; 167.52
check( '50 pieces: subtotal', $p['subtotal'], 197.08 );
check( '50 pieces: 15 % break', $p['break'], 29.56 );
check( '50 pieces: total', $p['total'], 167.52 );

// 5. Rush, credit, BC taxes on the price after discounts (not on the discount).
$p = wcrm_price( $job['lines'], array( 'rush' => true, 'credit' => 20, 'taxes' => $bc_tax ) + $rules + array( 'pieces' => 50 ) );
// 197.08 + 25 % = 246.35; 15 % = 36.95; -20 credit = 189.40; GST 9.47; PST 13.26; total 212.13
check( 'rush: full price', $p['full'], 246.35 );
check( 'rush: break', $p['break'], 36.95 );
check( 'rush + credit: price', $p['price'], 189.40 );
check( 'GST 5 %', $p['taxes'][0]['amount'], 9.47 );
check( 'PST 7 %', $p['taxes'][1]['amount'], 13.26 );
check( 'total with tax', $p['total'], 212.13 );

// 6. Minimum then tax: tax is on the $40.
$job = $laser->run( array( 'pieces' => 1, 'machine_min' => 5, 'setups' => 1 ), $rates );
$p   = wcrm_price( $job['lines'], array( 'taxes' => $bc_tax ) + $rules + array( 'pieces' => 1 ) );
check( 'minimum + tax: total = 40 x 1.12', $p['total'], 44.80 );

// 7. 3D printing: 4 h, 120 g, 1 plate, 15 min post.
$print = new WCRM_Calc_3DPrint();
$job   = $print->run( array( 'pieces' => 2, 'print_hrs' => 4, 'grams' => 120, 'plates' => 1, 'post_min' => 15 ), array() );
$p     = wcrm_price( $job['lines'], array( 'minimum_on' => false ) + $rules + array( 'pieces' => 2 ) );
// 4 x 1.1 x 6 = 26.40; 0.12 x 30 x 2.5 x 1.1 = 9.90; setup 10; post 15.00 -> 61.30
check( '3D print: machine', $p['lines'][0]['amount'], 26.40 );
check( '3D print: material', $p['lines'][1]['amount'], 9.90 );
check( '3D print: total', $p['total'], 61.30 );

// 8. Credit can't make a price negative.
$p = wcrm_price( array( array( 'desc' => 'x', 'amount' => 10 ) ), array( 'credit' => 50 ) );
check( 'credit larger than price: total 0', $p['total'], 0 );

echo $fails ? "\n$fails FAILED\n" : "\nall passed\n";
exit( $fails ? 1 : 0 );
