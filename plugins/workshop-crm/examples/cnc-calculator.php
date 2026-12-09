<?php
/**
 * Example drop-in calculator for Workshop CRM: CNC milling.
 *
 * To use it: copy this file into wp-content/workshop-crm-calculators/ on the site (create the
 * folder). It then appears in the quote's Calculator menu and gets its own rate card under
 * CRM > Settings. Copy and rename it to make another calculator (change id() and label()).
 *
 * Rates are starting points, not advice: set real ones in CRM > Settings.
 */

defined( 'ABSPATH' ) || exit;

return new class() extends WCRM_Calculator {

	public function id() {
		return 'cnc'; // Unique, lowercase letters/digits/underscore. Stored with each quote.
	}

	public function label() {
		return 'CNC milling';
	}

	/** Rate card: shown and edited in CRM > Settings > CNC milling. Percent as whole numbers. */
	public function rates() {
		return array(
			'machine_rate'    => array( 'label' => 'Machine rate ($/hr)', 'default' => 80, 'help' => 'Spindle time incl. wear' ),
			'setup_fee'       => array( 'label' => 'Setup / CAM fee ($ per setup)', 'default' => 25, 'help' => 'Toolpaths, fixturing, zeroing' ),
			'tool_wear_pct'   => array( 'label' => 'Tool wear (% of machine time)', 'default' => 5, 'help' => 'Bits and end mills' ),
			'material_markup' => array( 'label' => 'Material markup (x cost)', 'default' => 2, 'help' => 'On stock you supply' ),
			'labour_rate'     => array( 'label' => 'Finishing ($/hr)', 'default' => 60, 'help' => 'Sanding, deburring, oiling' ),
			'design_rate'     => array( 'label' => 'Design / CAD ($/hr)', 'default' => 65, 'help' => '' ),
		);
	}

	/** Job inputs on the quote screen. 'pieces' is used for quantity breaks. */
	public function inputs() {
		return array(
			'pieces'        => array( 'label' => 'Number of pieces', 'default' => 1, 'step' => 1 ),
			'machine_min'   => array( 'label' => 'Machine time (min, all pieces)', 'default' => 0, 'step' => 1, 'help' => 'From the CAM estimate' ),
			'setups'        => array( 'label' => 'Number of setups', 'default' => 1, 'step' => 1, 'help' => 'Each flip or re-fixture is a setup' ),
			'material_cost' => array( 'label' => 'Material cost if you supply it ($)', 'default' => 0, 'step' => 0.01 ),
			'finish_min'    => array( 'label' => 'Finishing time (min)', 'default' => 0, 'step' => 1 ),
			'design_hrs'    => array( 'label' => 'Design / CAD (hrs)', 'default' => 0, 'step' => 0.25 ),
		);
	}

	/** The quote lines. Zero lines are hidden automatically. Rush, breaks, minimum, tax come later. */
	public function lines( array $in, array $r ) {
		$machine = $in['machine_min'] / 60 * $r['machine_rate'];
		return array(
			array( 'desc' => 'CNC machining (' . wcrm_num( $in['pieces'] ) . ' pieces)', 'amount' => $machine * ( 1 + $r['tool_wear_pct'] / 100 ) ),
			array( 'desc' => 'Setup & CAM' . ( $in['setups'] > 1 ? ' (' . wcrm_num( $in['setups'] ) . ' setups)' : '' ), 'amount' => $in['setups'] * $r['setup_fee'] ),
			array( 'desc' => 'Material', 'amount' => $in['material_cost'] * $r['material_markup'] ),
			array( 'desc' => 'Finishing', 'amount' => $in['finish_min'] / 60 * $r['labour_rate'] ),
			array( 'desc' => 'Design work', 'amount' => $in['design_hrs'] * $r['design_rate'] ),
		);
	}

	/** Optional: extra terms printed on the quote. */
	public function terms( array $in, array $r ) {
		return array( 'Wood is a natural material: grain and colour vary from piece to piece.' );
	}
};
