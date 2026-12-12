<?php
/**
 * Records: clients, leads, quotes, invoices. Private post types (admin only, never on the site),
 * details in post meta prefixed _wcrm_.
 *
 * A quote and an invoice are both "documents": lines (desc, amount) + options (rush, breaks,
 * credit, minimum, taxes) -> wcrm_price() -> a stored result, so what was sent never changes when
 * rates change later. A quote's lines come from its calculator plus extra lines; an invoice
 * starts as a copy of the quote's lines and can be edited.
 */

defined( 'ABSPATH' ) || exit;

const WCRM_TYPES = array( 'wcrm_client', 'wcrm_lead', 'wcrm_quote', 'wcrm_invoice' );

function wcrm_statuses( $type ) {
	$all = array(
		'wcrm_lead'    => array( 'new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost', 'spam' => 'Spam' ),
		'wcrm_quote'   => array( 'draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'declined' => 'Declined', 'invoiced' => 'Invoiced' ),
		'wcrm_invoice' => array( 'draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'void' => 'Void' ),
	);
	return $all[ $type ] ?? array();
}

function wcrm_pay_methods() {
	return array( 'etransfer' => 'e-Transfer', 'cash' => 'Cash', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other' );
}

add_action( 'init', function () {
	$labels = array(
		'wcrm_client'  => array( 'Clients', 'Client' ),
		'wcrm_lead'    => array( 'Leads', 'Lead' ),
		'wcrm_quote'   => array( 'Quotes', 'Quote' ),
		'wcrm_invoice' => array( 'Invoices', 'Invoice' ),
	);
	foreach ( $labels as $type => $l ) {
		register_post_type(
			$type,
			array(
				'labels'              => array(
					'name'          => $l[0],
					'singular_name' => $l[1],
					'add_new'       => 'Add ' . strtolower( $l[1] ),
					'add_new_item'  => 'New ' . strtolower( $l[1] ),
					'edit_item'     => 'Edit ' . strtolower( $l[1] ),
					'all_items'     => $l[0],
					'search_items'  => 'Search ' . strtolower( $l[0] ),
					'not_found'     => 'No ' . strtolower( $l[0] ) . ' yet.',
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'wcrm',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'capabilities'        => array( 'create_posts' => 'manage_options' ),
				'map_meta_cap'        => true,
			)
		);
	}
} );

/** Only administrators see or touch CRM records. */
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
	if ( in_array( $cap, array( 'edit_post', 'delete_post', 'read_post' ), true ) && ! empty( $args[0] ) ) {
		if ( in_array( get_post_type( $args[0] ), WCRM_TYPES, true ) ) {
			return array( 'manage_options' );
		}
	}
	return $caps;
}, 10, 4 );

/* Meta helpers ------------------------------------------------------------------------------ */

function wcrm_get( $id, $key, $default = '' ) {
	$v = get_post_meta( $id, '_wcrm_' . $key, true );
	return '' === $v || null === $v ? $default : $v;
}

function wcrm_set( $id, $key, $value ) {
	update_post_meta( $id, '_wcrm_' . $key, $value );
}

/** Next number for a quote or invoice, e.g. RC-Q-2026-001 / RC-2026-001. Never reused. */
function wcrm_next_number( $type ) {
	$year   = wp_date( 'Y' );
	$key    = 'wcrm_counter_' . ( 'wcrm_quote' === $type ? 'q' : 'i' ) . '_' . $year;
	$n      = (int) get_option( $key, 0 ) + 1;
	update_option( $key, $n, false );
	$prefix = wcrm_setting( 'prefix' ) ?: 'WS';
	return $prefix . ( 'wcrm_quote' === $type ? '-Q-' : '-' ) . $year . '-' . str_pad( (string) $n, 3, '0', STR_PAD_LEFT );
}

/** Find a client by email, or create one. Returns the client id. */
function wcrm_client_for( $name, $email, $phone = '' ) {
	$email = sanitize_email( $email );
	if ( $email ) {
		$found = get_posts(
			array(
				'post_type'      => 'wcrm_client',
				'post_status'    => 'any',
				'meta_key'       => '_wcrm_email', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => strtolower( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $found ) {
			if ( $phone && ! wcrm_get( $found[0], 'phone' ) ) {
				wcrm_set( $found[0], 'phone', $phone );
			}
			return (int) $found[0];
		}
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'wcrm_client',
			'post_status' => 'private',
			'post_title'  => $name ?: $email,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		wcrm_set( $id, 'email', strtolower( $email ) );
		wcrm_set( $id, 'phone', $phone );
		return (int) $id;
	}
	return 0;
}

/** A client counts as new until one of their invoices is paid. */
function wcrm_client_is_new( $client_id ) {
	if ( ! $client_id ) {
		return true;
	}
	$paid = get_posts(
		array(
			'post_type'      => 'wcrm_invoice',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_wcrm_client_id', 'value' => (int) $client_id ),
				array( 'key' => '_wcrm_status', 'value' => 'paid' ),
			),
		)
	);
	return ! $paid;
}

function wcrm_client_label( $client_id ) {
	if ( ! $client_id || ! get_post( $client_id ) ) {
		return '';
	}
	$company = wcrm_get( $client_id, 'company' );
	return get_the_title( $client_id ) . ( $company ? ' (' . $company . ')' : '' );
}

/**
 * Work out a document (quote or invoice) from its stored lines and options, and store the result.
 * Lines: list of ['desc', 'amount']. Options as saved by the edit screen.
 */
function wcrm_compute( $id ) {
	$lines = (array) wcrm_get( $id, 'lines', array() );
	$opts  = (array) wcrm_get( $id, 'opts', array() );
	$s     = wcrm_settings();
	$taxes = array();
	$all   = wcrm_taxes();
	foreach ( (array) ( $opts['taxes'] ?? array() ) as $i ) {
		if ( isset( $all[ $i ] ) ) {
			$taxes[] = $all[ $i ];
		}
	}
	$result = wcrm_price(
		$lines,
		array(
			'rush'       => ! empty( $opts['rush'] ),
			'rush_pct'   => $opts['rush_pct'] ?? $s['rush_pct'],
			'pieces'     => (int) ( $opts['pieces'] ?? 0 ),
			'breaks_on'  => ! empty( $opts['breaks_on'] ),
			'breaks'     => wcrm_parse_breaks( $opts['breaks'] ?? $s['breaks'] ),
			'credit'     => (float) ( $opts['credit'] ?? 0 ),
			'minimum_on' => ! empty( $opts['minimum_on'] ),
			'minimum'    => $opts['minimum'] ?? $s['minimum'],
			'taxes'      => $taxes,
		)
	);
	wcrm_set( $id, 'result', $result );
	wcrm_set( $id, 'total', $result['total'] ); // Plain number for lists and sums.
	return $result;
}

/* List columns ----------------------------------------------------------------------------- */

foreach ( array( 'wcrm_lead', 'wcrm_quote', 'wcrm_invoice', 'wcrm_client' ) as $wcrm_type ) {
	add_filter( "manage_{$wcrm_type}_posts_columns", function ( $cols ) use ( $wcrm_type ) {
		$new = array( 'cb' => $cols['cb'], 'title' => 'wcrm_client' === $wcrm_type ? 'Name' : 'Title' );
		if ( 'wcrm_client' === $wcrm_type ) {
			$new['wcrm_email'] = 'Email';
			$new['wcrm_phone'] = 'Phone';
		} else {
			if ( 'wcrm_lead' !== $wcrm_type ) {
				$new['wcrm_number'] = 'Number';
			}
			$new['wcrm_client'] = 'Client';
			if ( 'wcrm_lead' !== $wcrm_type ) {
				$new['wcrm_total'] = 'Total';
			}
			$new['wcrm_status'] = 'Status';
		}
		$new['date'] = $cols['date'];
		return $new;
	} );
	add_action( "manage_{$wcrm_type}_posts_custom_column", function ( $col, $id ) use ( $wcrm_type ) {
		switch ( $col ) {
			case 'wcrm_email':
			case 'wcrm_phone':
				echo esc_html( wcrm_get( $id, substr( $col, 5 ) ) );
				break;
			case 'wcrm_number':
				echo esc_html( wcrm_get( $id, 'number' ) );
				break;
			case 'wcrm_client':
				echo esc_html( wcrm_client_label( (int) wcrm_get( $id, 'client_id' ) ) );
				break;
			case 'wcrm_total':
				echo esc_html( wcrm_price_text( (float) wcrm_get( $id, 'total', 0 ) ) );
				break;
			case 'wcrm_status':
				$st  = wcrm_get( $id, 'status', array_key_first( wcrm_statuses( $wcrm_type ) ) );
				$lbl = wcrm_statuses( $wcrm_type )[ $st ] ?? $st;
				echo '<span class="wcrm-badge wcrm-' . esc_attr( $st ) . '">' . esc_html( $lbl ) . '</span>';
				break;
		}
	}, 10, 2 );
}

/** $1,234.50 */
function wcrm_price_text( $n ) {
	$neg = $n < 0;
	return ( $neg ? '-' : '' ) . '$' . number_format( abs( (float) $n ), 2 );
}
