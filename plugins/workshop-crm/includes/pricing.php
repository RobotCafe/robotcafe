<?php
/**
 * Price maths. Plain PHP with no WordPress calls, so tests/pricing-test.php can run it alone.
 *
 * Order (same as the laser quote spreadsheet, with its bugs fixed):
 *   lines            from the calculator and any extra lines, each rounded to cents
 *   subtotal         sum of lines
 *   rush             subtotal x rush %                      (if rush)
 *   full price       subtotal + rush
 *   quantity break   full price x break %, by pieces        (if on; e.g. 10-49: 10 %, 50+: 15 %)
 *   credit           new-client credit, a fixed amount
 *   price            full - break - credit, never below 0
 *   minimum          if on and price < minimum: price = minimum, shown as "Minimum order"
 *   taxes            each ticked tax x price (GST and PST are both on the price, not on each other)
 *   total            price + taxes
 */

defined( 'ABSPATH' ) || defined( 'WCRM_TESTING' ) || exit;

/** Round money to cents (half up, like a spreadsheet). */
function wcrm_money( $n ) {
	return round( (float) $n + 0.0, 2 );
}

/**
 * Parse quantity breaks: "10:10, 50:15" -> [[10, 10.0], [50, 15.0]] sorted by pieces.
 * Each pair is "from this many pieces : percent off".
 */
function wcrm_parse_breaks( $text ) {
	$out = array();
	foreach ( preg_split( '/[\s,;]+/', (string) $text ) as $pair ) {
		if ( preg_match( '/^(\d+)\s*:\s*(\d+(?:\.\d+)?)%?$/', trim( $pair ), $m ) ) {
			$out[] = array( (int) $m[1], (float) $m[2] );
		}
	}
	usort( $out, fn( $a, $b ) => $a[0] <=> $b[0] );
	return $out;
}

/** The break percent for a number of pieces (0 if none applies). */
function wcrm_break_pct( $pieces, array $breaks ) {
	$pct = 0.0;
	foreach ( $breaks as $b ) {
		if ( $pieces >= $b[0] ) {
			$pct = $b[1];
		}
	}
	return $pct;
}

/**
 * Work out a quote or invoice.
 *
 * @param array $lines Each: ['desc' => string, 'amount' => float] (amount already qty x unit).
 * @param array $o     Options:
 *   rush (bool), rush_pct (float %), pieces (int), breaks_on (bool), breaks (array from
 *   wcrm_parse_breaks), credit (float), minimum_on (bool), minimum (float),
 *   taxes (list of ['label' => 'GST', 'rate' => 5.0]).
 * @return array Everything needed to show the document; all amounts in dollars, rounded to cents.
 */
function wcrm_price( array $lines, array $o ) {
	$o = array_merge(
		array(
			'rush'       => false,
			'rush_pct'   => 0,
			'pieces'     => 0,
			'breaks_on'  => false,
			'breaks'     => array(),
			'credit'     => 0,
			'minimum_on' => false,
			'minimum'    => 0,
			'taxes'      => array(),
		),
		$o
	);
	$clean = array();
	foreach ( $lines as $l ) {
		$amount = wcrm_money( $l['amount'] ?? 0 );
		if ( 0.0 === $amount && empty( $l['keep'] ) ) {
			continue; // Like the spreadsheet: empty lines are not shown.
		}
		$clean[] = array( 'desc' => (string) ( $l['desc'] ?? '' ), 'amount' => $amount );
	}
	$subtotal = wcrm_money( array_sum( array_column( $clean, 'amount' ) ) );
	$rush     = $o['rush'] ? wcrm_money( $subtotal * (float) $o['rush_pct'] / 100 ) : 0.0;
	$full     = wcrm_money( $subtotal + $rush );

	$break_pct = $o['breaks_on'] ? wcrm_break_pct( (int) $o['pieces'], $o['breaks'] ) : 0.0;
	$break     = wcrm_money( $full * $break_pct / 100 );
	$credit    = wcrm_money( min( max( 0, (float) $o['credit'] ), $full - $break ) );
	$price     = wcrm_money( max( 0, $full - $break - $credit ) );

	$minimum_applied = false;
	if ( $o['minimum_on'] && (float) $o['minimum'] > 0 && $price < (float) $o['minimum'] ) {
		$price           = wcrm_money( $o['minimum'] );
		$minimum_applied = true;
	}

	$taxes = array();
	foreach ( $o['taxes'] as $t ) {
		$taxes[] = array(
			'label'  => (string) $t['label'],
			'rate'   => (float) $t['rate'],
			'number' => (string) ( $t['number'] ?? '' ),
			'amount' => wcrm_money( $price * (float) $t['rate'] / 100 ),
		);
	}
	$total = wcrm_money( $price + array_sum( array_column( $taxes, 'amount' ) ) );

	return array(
		'lines'           => $clean,
		'subtotal'        => $subtotal,
		'rush'            => $rush,
		'rush_pct'        => (float) $o['rush_pct'],
		'full'            => $full,
		'break_pct'       => $break_pct,
		'break'           => $break,
		'pieces'          => (int) $o['pieces'],
		'credit'          => $credit,
		'price'           => $price,
		'minimum_applied' => $minimum_applied,
		'minimum'         => (float) $o['minimum'],
		'taxes'           => $taxes,
		'total'           => $total,
	);
}
