<?php
/**
 * Pricing calculators.
 *
 * A calculator turns a few job inputs (minutes, grams, pieces...) and a rate card into quote
 * lines. The shared rules (rush, quantity breaks, credit, minimum, tax) are applied afterwards by
 * wcrm_price(), so a calculator only describes its own trade.
 *
 * Adding one, without touching this plugin: put a PHP file in wp-content/workshop-crm-calculators/
 * that returns an object of a class extending WCRM_Calculator. Example:
 *
 *   <?php
 *   defined( 'ABSPATH' ) || exit;
 *   return new class() extends WCRM_Calculator {
 *       public function id() { return 'cnc'; }
 *       public function label() { return 'CNC milling'; }
 *       public function rates() { return array(
 *           'machine_rate' => array( 'label' => 'Machine rate ($/hr)', 'default' => 80 ),
 *       ); }
 *       public function inputs() { return array(
 *           'pieces'  => array( 'label' => 'Number of pieces', 'default' => 1, 'step' => 1 ),
 *           'minutes' => array( 'label' => 'Machine time (min, all pieces)', 'default' => 0 ),
 *       ); }
 *       public function lines( array $in, array $r ) { return array(
 *           array( 'desc' => 'CNC machining', 'amount' => $in['minutes'] / 60 * $r['machine_rate'] ),
 *       ); }
 *   };
 *
 * Another plugin can also add one with the 'wcrm_calculators' filter.
 */

defined( 'ABSPATH' ) || defined( 'WCRM_TESTING' ) || exit;

abstract class WCRM_Calculator {
	/** Short id, letters/digits/underscore, unique. Stored with each quote. */
	abstract public function id();

	/** Name shown in the calculator menu. */
	abstract public function label();

	/**
	 * Rate card: key => [label, default, help]. Edited in CRM > Settings; values are numbers.
	 * Percentages are whole numbers (15 = 15 %).
	 */
	abstract public function rates();

	/**
	 * Job inputs: key => [label, default, type ('number' or 'yesno'), step, help].
	 * An input called 'pieces' is used for quantity breaks.
	 */
	abstract public function inputs();

	/**
	 * Quote lines for these inputs and rates: list of ['desc' => ..., 'amount' => ...].
	 * Zero-amount lines are dropped automatically.
	 */
	abstract public function lines( array $in, array $r );

	/** Extra terms printed on the quote for these inputs (e.g. a liability note). */
	public function terms( array $in, array $r ) {
		return array();
	}

	/** Inputs with defaults filled in and types cleaned. */
	public function clean_inputs( array $raw ) {
		$out = array();
		foreach ( $this->inputs() as $key => $f ) {
			$type = $f['type'] ?? 'number';
			$v    = $raw[ $key ] ?? ( $f['default'] ?? ( 'yesno' === $type ? 'no' : 0 ) );
			if ( 'yesno' === $type ) {
				$out[ $key ] = ( 'yes' === $v || true === $v || '1' === (string) $v ) ? 'yes' : 'no';
			} else {
				$out[ $key ] = max( 0, (float) str_replace( array( '$', ',' ), '', (string) $v ) );
			}
		}
		return $out;
	}

	/** Rate card with defaults filled in. */
	public function clean_rates( array $saved ) {
		$out = array();
		foreach ( $this->rates() as $key => $f ) {
			$out[ $key ] = isset( $saved[ $key ] ) && '' !== $saved[ $key ] ? (float) $saved[ $key ] : (float) $f['default'];
		}
		return $out;
	}

	/** Lines + pieces + terms for raw inputs and a saved rate card. */
	public function run( array $raw_inputs, array $saved_rates ) {
		$in = $this->clean_inputs( $raw_inputs );
		$r  = $this->clean_rates( $saved_rates );
		return array(
			'inputs' => $in,
			'lines'  => $this->lines( $in, $r ),
			'pieces' => (int) ( $in['pieces'] ?? 0 ),
			'terms'  => $this->terms( $in, $r ),
		);
	}
}

/** Format a count for a line description: 3 -> "3", 2.5 -> "2.5". */
function wcrm_num( $n ) {
	return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
}

/**
 * Laser cutting & engraving. Same formulas as the "Laser Job Quote Calculator" spreadsheet
 * (sheets Quote and Rates).
 */
class WCRM_Calc_Laser extends WCRM_Calculator {
	public function id() {
		return 'laser';
	}
	public function label() {
		return 'Laser cutting & engraving';
	}
	public function rates() {
		return array(
			'machine_rate'    => array( 'label' => 'Machine rate ($/hr)', 'default' => 95, 'help' => '90 W gantry; suggested $80-110/hr' ),
			'buffer_pct'      => array( 'label' => 'Loading/focus buffer (% of machine time)', 'default' => 15, 'help' => 'Add 10-15 % to the software time estimate' ),
			'setup_fee'       => array( 'label' => 'Setup / file prep fee ($ per setup)', 'default' => 15, 'help' => 'Flat fee for ready-to-cut files; suggested $15-25' ),
			'handling_fee'    => array( 'label' => 'Handling fee, customer-supplied material ($)', 'default' => 5, 'help' => 'Small fee when the customer provides stock' ),
			'material_markup' => array( 'label' => 'Material markup (x cost)', 'default' => 2.5, 'help' => 'Suggested 2-3x on material you supply (also jig material)' ),
			'design_rate'     => array( 'label' => 'Design / vector cleanup ($/hr)', 'default' => 65, 'help' => 'Suggested $50-80/hr' ),
			'labour_rate'     => array( 'label' => 'Cleanup / finishing ($/hr)', 'default' => 60, 'help' => 'Hands-on finishing and cleanup' ),
		);
	}
	public function inputs() {
		return array(
			'pieces'            => array( 'label' => 'Number of pieces', 'default' => 1, 'step' => 1 ),
			'machine_min'       => array( 'label' => 'Engraving / cutting time (min, all pieces)', 'default' => 0, 'step' => 0.5 ),
			'cleanup_min'       => array( 'label' => 'Cleanup / finishing time (min)', 'default' => 0, 'step' => 1 ),
			'setups'            => array( 'label' => 'Number of setups', 'default' => 1, 'step' => 1, 'help' => 'Separate runs; nested pieces share one. A piece needing the vise or another fixture gets its own setup.' ),
			'customer_material' => array( 'label' => 'Customer supplies material?', 'type' => 'yesno', 'default' => 'no' ),
			'material_cost'     => array( 'label' => 'Material cost if you supply it ($)', 'default' => 0, 'step' => 0.01 ),
			'design_hrs'        => array( 'label' => 'Design / vector cleanup (hrs)', 'default' => 0, 'step' => 0.25 ),
		);
	}
	public function lines( array $in, array $r ) {
		$own_material = 'yes' !== $in['customer_material'];
		$setups       = $in['setups'];
		return array(
			array(
				'desc'   => 'Engraving / cutting (' . wcrm_num( $in['pieces'] ) . ( 1.0 === (float) $in['pieces'] ? ' piece)' : ' pieces)' ),
				'amount' => $in['machine_min'] * ( 1 + $r['buffer_pct'] / 100 ) / 60 * $r['machine_rate'],
			),
			array( 'desc' => 'Finishing & cleanup', 'amount' => $in['cleanup_min'] / 60 * $r['labour_rate'] ),
			array(
				'desc'   => 'Setup & file preparation' . ( $setups > 1 ? ' (' . wcrm_num( $setups ) . ' setups)' : '' ),
				'amount' => $r['setup_fee'] * $setups,
			),
			array( 'desc' => 'Material handling', 'amount' => $own_material ? 0 : $r['handling_fee'] ),
			array( 'desc' => 'Material', 'amount' => $own_material ? $in['material_cost'] * $r['material_markup'] : 0 ),
			array( 'desc' => 'Design work', 'amount' => $in['design_hrs'] * $r['design_rate'] ),
		);
	}
	public function terms( array $in, array $r ) {
		return 'yes' === $in['customer_material']
			? array( 'Customer-supplied material: not liable for scorching, burn-through or warping.' )
			: array();
	}
}

/**
 * 3D printing (FDM). Starting rates only: adjust them in CRM > Settings to real costs.
 */
class WCRM_Calc_3DPrint extends WCRM_Calculator {
	public function id() {
		return 'print3d';
	}
	public function label() {
		return '3D printing';
	}
	public function rates() {
		return array(
			'machine_rate'    => array( 'label' => 'Printer rate ($/hr)', 'default' => 6, 'help' => 'Wear, power and machine time; large-format printers cost more' ),
			'material_kg'     => array( 'label' => 'Filament cost ($/kg)', 'default' => 30, 'help' => 'What you pay; PLA/PETG about $25-40/kg' ),
			'material_markup' => array( 'label' => 'Material markup (x cost)', 'default' => 2.5, 'help' => 'Suggested 2-3x' ),
			'failure_pct'     => array( 'label' => 'Failure / support buffer (%)', 'default' => 10, 'help' => 'Added to print time and material' ),
			'setup_fee'       => array( 'label' => 'Setup / slicing fee ($ per plate)', 'default' => 10, 'help' => 'Slicing, bed prep, first-layer check' ),
			'labour_rate'     => array( 'label' => 'Post-processing ($/hr)', 'default' => 60, 'help' => 'Support removal, sanding, finishing' ),
			'design_rate'     => array( 'label' => 'Design / CAD ($/hr)', 'default' => 65, 'help' => 'Suggested $50-80/hr' ),
		);
	}
	public function inputs() {
		return array(
			'pieces'            => array( 'label' => 'Number of pieces', 'default' => 1, 'step' => 1 ),
			'print_hrs'         => array( 'label' => 'Print time (hrs, all plates)', 'default' => 0, 'step' => 0.25, 'help' => 'From the slicer' ),
			'grams'             => array( 'label' => 'Filament (grams, all pieces)', 'default' => 0, 'step' => 1, 'help' => 'From the slicer, supports included' ),
			'plates'            => array( 'label' => 'Number of plates (print runs)', 'default' => 1, 'step' => 1 ),
			'customer_material' => array( 'label' => 'Customer supplies filament?', 'type' => 'yesno', 'default' => 'no' ),
			'post_min'          => array( 'label' => 'Post-processing time (min)', 'default' => 0, 'step' => 1 ),
			'design_hrs'        => array( 'label' => 'Design / CAD (hrs)', 'default' => 0, 'step' => 0.25 ),
		);
	}
	public function lines( array $in, array $r ) {
		$buffer = 1 + $r['failure_pct'] / 100;
		$plates = $in['plates'];
		return array(
			array(
				'desc'   => '3D printing (' . wcrm_num( $in['pieces'] ) . ( 1.0 === (float) $in['pieces'] ? ' piece, ' : ' pieces, ' ) . wcrm_num( $in['print_hrs'] ) . ' h)',
				'amount' => $in['print_hrs'] * $buffer * $r['machine_rate'],
			),
			array(
				'desc'   => 'Material (' . wcrm_num( $in['grams'] ) . ' g)',
				'amount' => 'yes' === $in['customer_material'] ? 0 : $in['grams'] / 1000 * $r['material_kg'] * $r['material_markup'] * $buffer,
			),
			array(
				'desc'   => 'Setup & slicing' . ( $plates > 1 ? ' (' . wcrm_num( $plates ) . ' plates)' : '' ),
				'amount' => $r['setup_fee'] * $plates,
			),
			array( 'desc' => 'Post-processing & finishing', 'amount' => $in['post_min'] / 60 * $r['labour_rate'] ),
			array( 'desc' => 'Design work', 'amount' => $in['design_hrs'] * $r['design_rate'] ),
		);
	}
}

/**
 * All calculators, by id. Built-ins first, then drop-in files, then the 'wcrm_calculators' filter.
 *
 * @return WCRM_Calculator[]
 */
function wcrm_calculators() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$found = array( new WCRM_Calc_Laser(), new WCRM_Calc_3DPrint() );
	if ( defined( 'WP_CONTENT_DIR' ) ) {
		foreach ( glob( WP_CONTENT_DIR . '/workshop-crm-calculators/*.php' ) ?: array() as $file ) {
			$calc = include $file;
			if ( $calc instanceof WCRM_Calculator ) {
				$found[] = $calc;
			}
		}
	}
	if ( function_exists( 'apply_filters' ) ) {
		$found = apply_filters( 'wcrm_calculators', $found );
	}
	$list = array();
	foreach ( $found as $calc ) {
		if ( $calc instanceof WCRM_Calculator && preg_match( '/^[a-z0-9_]+$/', $calc->id() ) ) {
			$list[ $calc->id() ] = $calc;
		}
	}
	return $list;
}

/** One calculator by id, or null. */
function wcrm_calculator( $id ) {
	$all = wcrm_calculators();
	return $all[ $id ] ?? null;
}
