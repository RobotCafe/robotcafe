<?php
/**
 * Admin: CRM menu, dashboard, edit screens for clients, leads, quotes and invoices, and the
 * steps between them (lead -> quote -> invoice -> paid).
 */

defined( 'ABSPATH' ) || exit;

/* Menu --------------------------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page( 'CRM', 'CRM', 'manage_options', 'wcrm', 'wcrm_dashboard_page', 'dashicons-clipboard', 26 );
	add_submenu_page( 'wcrm', 'CRM dashboard', 'Dashboard', 'manage_options', 'wcrm', 'wcrm_dashboard_page', 0 );
	add_submenu_page( 'wcrm', 'CRM settings', 'Settings', 'manage_options', 'wcrm-settings', 'wcrm_settings_page', 99 );
}, 9 ); // Before WordPress adds the post type lists under it.

/* The post type lists sit under CRM; keep the menu open on their screens. */
add_filter( 'parent_file', function ( $file ) {
	$screen = get_current_screen();
	return $screen && in_array( $screen->post_type, WCRM_TYPES, true ) ? 'wcrm' : $file;
} );

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! $screen || ( ! in_array( $screen->post_type, WCRM_TYPES, true ) && false === strpos( (string) $screen->id, 'wcrm' ) ) ) {
		return;
	}
	$deps = array();
	if ( false !== strpos( (string) $screen->id, 'wcrm-settings' ) ) {
		wp_enqueue_media(); // Logo picker.
		$deps[] = 'media-views';
	}
	wp_enqueue_style( 'wcrm-admin', WCRM_URL . 'assets/admin.css', array(), WCRM_VERSION );
	wp_enqueue_script( 'wcrm-admin', WCRM_URL . 'assets/admin.js', $deps, WCRM_VERSION, true );
	wp_localize_script( 'wcrm-admin', 'WCRM', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wcrm_preview' ) ) );
} );

/* Notices after an action (one per user, shown once). */
function wcrm_notice( $text, $type = 'success' ) {
	set_transient( 'wcrm_notice_' . get_current_user_id(), array( $text, $type ), 60 );
}
add_action( 'admin_notices', function () {
	$n = get_transient( 'wcrm_notice_' . get_current_user_id() );
	if ( $n ) {
		delete_transient( 'wcrm_notice_' . get_current_user_id() );
		echo '<div class="notice notice-' . esc_attr( $n[1] ) . ' is-dismissible"><p>' . wp_kses( $n[0], array( 'a' => array( 'href' => true, 'target' => true ) ) ) . '</p></div>';
	}
} );

/* Dashboard ---------------------------------------------------------------------------------- */

function wcrm_dashboard_page() {
	$q = function ( $type, $statuses, $n = 20 ) {
		return get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'posts_per_page' => $n,
				'meta_query'     => array( array( 'key' => '_wcrm_status', 'value' => (array) $statuses, 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	};
	$new_leads = $q( 'wcrm_lead', 'new' );
	$open_q    = $q( 'wcrm_quote', array( 'draft', 'sent', 'accepted' ) );
	$unpaid    = $q( 'wcrm_invoice', array( 'draft', 'sent' ), 100 );
	$paid      = get_posts(
		array(
			'post_type'      => 'wcrm_invoice',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_wcrm_status', 'value' => 'paid' ),
				array( 'key' => '_wcrm_paid_on', 'value' => wp_date( 'Y' ) . '-01-01', 'compare' => '>=' ),
			),
		)
	);
	$sum = fn( $ids ) => array_sum( array_map( fn( $p ) => (float) wcrm_get( is_object( $p ) ? $p->ID : $p, 'total', 0 ), $ids ) );
	$table = function ( $title, $posts, $type, $empty ) {
		echo '<div class="wcrm-card"><h2>' . esc_html( $title ) . '</h2>';
		if ( ! $posts ) {
			echo '<p class="description">' . esc_html( $empty ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped"><tbody>';
		foreach ( $posts as $p ) {
			$st = wcrm_get( $p->ID, 'status' );
			echo '<tr><td><a href="' . esc_url( wcrm_admin_link( $p->ID ) ) . '">' . esc_html( wcrm_get( $p->ID, 'number' ) ?: get_the_title( $p ) ) . '</a>';
			$client = wcrm_client_label( (int) wcrm_get( $p->ID, 'client_id' ) );
			if ( $client && 'wcrm_lead' !== $type ) {
				echo '<br><span class="description">' . esc_html( $client ) . '</span>';
			}
			echo '</td><td>' . esc_html( wp_date( 'M j', strtotime( $p->post_date_gmt . ' UTC' ) ) ) . '</td>';
			if ( 'wcrm_lead' !== $type ) {
				echo '<td class="num">' . esc_html( wcrm_price_text( (float) wcrm_get( $p->ID, 'total', 0 ) ) ) . '</td>';
			}
			echo '<td><span class="wcrm-badge wcrm-' . esc_attr( $st ) . '">' . esc_html( wcrm_statuses( $type )[ $st ] ?? $st ) . '</span></td></tr>';
		}
		echo '</tbody></table></div>';
	};
	?>
	<div class="wrap wcrm">
		<h1>CRM</h1>
		<div class="wcrm-stats">
			<div><strong><?php echo count( $new_leads ); ?></strong><span>new leads</span></div>
			<div><strong><?php echo count( $open_q ); ?></strong><span>open quotes</span></div>
			<div><strong><?php echo esc_html( wcrm_price_text( $sum( $unpaid ) ) ); ?></strong><span>unpaid (<?php echo count( $unpaid ); ?> invoices)</span></div>
			<div><strong><?php echo esc_html( wcrm_price_text( $sum( $paid ) ) ); ?></strong><span>paid in <?php echo esc_html( wp_date( 'Y' ) ); ?></span></div>
		</div>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcrm_quote' ) ); ?>">New quote</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcrm_client' ) ); ?>">New client</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wcrm_lead' ) ); ?>">New lead (phone, walk-in)</a>
		</p>
		<div class="wcrm-cards">
			<?php
			$table( 'New leads', $new_leads, 'wcrm_lead', 'No new requests. Quote requests from the website appear here.' );
			$table( 'Open quotes', $open_q, 'wcrm_quote', 'No open quotes.' );
			$table( 'Unpaid invoices', $unpaid, 'wcrm_invoice', 'Everything is paid.' );
			?>
		</div>
	</div>
	<?php
}

/* Edit screens ------------------------------------------------------------------------------- */

add_filter( 'enter_title_here', function ( $text, $post ) {
	return 'wcrm_client' === $post->post_type ? 'Client name' : ( in_array( $post->post_type, WCRM_TYPES, true ) ? 'Title (filled in automatically)' : $text );
}, 10, 2 );

/* New records are private: never public, even by mistake. */
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( in_array( $data['post_type'], WCRM_TYPES, true ) && ! in_array( $data['post_status'], array( 'auto-draft', 'trash', 'draft' ), true ) ) {
		$data['post_status'] = 'private';
	}
	return $data;
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'wcrm_client', 'Contact', 'wcrm_box_client', 'wcrm_client', 'normal', 'high' );
	add_meta_box( 'wcrm_history', 'History', 'wcrm_box_history', 'wcrm_client', 'normal' );
	add_meta_box( 'wcrm_lead', 'Request', 'wcrm_box_lead', 'wcrm_lead', 'normal', 'high' );
	add_meta_box( 'wcrm_lead_next', 'Next step', 'wcrm_box_lead_next', 'wcrm_lead', 'side', 'high' );
	add_meta_box( 'wcrm_quote', 'Quote', 'wcrm_box_quote', 'wcrm_quote', 'normal', 'high' );
	add_meta_box( 'wcrm_invoice', 'Invoice', 'wcrm_box_invoice', 'wcrm_invoice', 'normal', 'high' );
	foreach ( array( 'wcrm_quote', 'wcrm_invoice' ) as $t ) {
		add_meta_box( 'wcrm_preview', 'What the client sees', 'wcrm_box_preview', $t, 'normal' );
		add_meta_box( 'wcrm_send', 'Send', 'wcrm_box_send', $t, 'side', 'high' );
	}
	foreach ( WCRM_TYPES as $t ) {
		remove_meta_box( 'slugdiv', $t, 'normal' );
	}
} );

function wcrm_input( $name, $value, $type = 'text', $attrs = '' ) {
	printf( '<input type="%s" name="wcrm[%s]" value="%s" %s>', esc_attr( $type ), esc_attr( $name ), esc_attr( $value ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput
}

function wcrm_status_select( $type, $current ) {
	echo '<select name="wcrm[status]">';
	foreach ( wcrm_statuses( $type ) as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $current, $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
}

function wcrm_client_select( $current ) {
	$clients = get_posts( array( 'post_type' => 'wcrm_client', 'post_status' => 'any', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
	echo '<select name="wcrm[client_id]" class="wcrm-client"><option value="0">Choose a client</option>';
	foreach ( $clients as $c ) {
		echo '<option value="' . (int) $c->ID . '"' . selected( (int) $current, $c->ID, false ) . '>' . esc_html( wcrm_client_label( $c->ID ) . ' ' . wcrm_get( $c->ID, 'email' ) ) . '</option>';
	}
	echo '</select> <a href="' . esc_url( admin_url( 'post-new.php?post_type=wcrm_client' ) ) . '" target="_blank">New client</a>';
}

function wcrm_box_client( $post ) {
	wp_nonce_field( 'wcrm_save', 'wcrm_nonce' );
	echo '<table class="form-table wcrm-form">';
	foreach ( array( 'email' => array( 'Email', 'email' ), 'phone' => array( 'Phone', 'text' ), 'company' => array( 'Company', 'text' ) ) as $k => $f ) {
		echo '<tr><th>' . esc_html( $f[0] ) . '</th><td>';
		wcrm_input( $k, wcrm_get( $post->ID, $k ), $f[1], 'class="regular-text"' );
		echo '</td></tr>';
	}
	echo '<tr><th>Address</th><td><textarea name="wcrm[address]" rows="3" class="large-text">' . esc_textarea( wcrm_get( $post->ID, 'address' ) ) . '</textarea></td></tr>';
	echo '<tr><th>Notes</th><td><textarea name="wcrm[notes]" rows="4" class="large-text">' . esc_textarea( wcrm_get( $post->ID, 'notes' ) ) . '</textarea><p class="description">Private, never shown to the client.</p></td></tr>';
	echo '</table>';
}

function wcrm_box_history( $post ) {
	$rows = get_posts(
		array(
			'post_type'      => array( 'wcrm_lead', 'wcrm_quote', 'wcrm_invoice' ),
			'post_status'    => 'any',
			'posts_per_page' => 100,
			'meta_key'       => '_wcrm_client_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $post->ID, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( ! $rows ) {
		echo '<p class="description">Nothing yet.</p>';
		return;
	}
	$kinds = array( 'wcrm_lead' => 'Lead', 'wcrm_quote' => 'Quote', 'wcrm_invoice' => 'Invoice' );
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rows as $r ) {
		$st = wcrm_get( $r->ID, 'status' );
		echo '<tr><td>' . esc_html( $kinds[ $r->post_type ] ) . '</td><td><a href="' . esc_url( wcrm_admin_link( $r->ID ) ) . '">' . esc_html( wcrm_get( $r->ID, 'number' ) ?: get_the_title( $r ) ) . '</a></td><td>' . esc_html( get_the_date( 'M j, Y', $r ) ) . '</td><td class="num">' . ( 'wcrm_lead' === $r->post_type ? '' : esc_html( wcrm_price_text( (float) wcrm_get( $r->ID, 'total', 0 ) ) ) ) . '</td><td>' . esc_html( wcrm_statuses( $r->post_type )[ $st ] ?? $st ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function wcrm_box_lead( $post ) {
	wp_nonce_field( 'wcrm_save', 'wcrm_nonce' );
	$id = $post->ID;
	echo '<table class="form-table wcrm-form">';
	echo '<tr><th>Status</th><td>';
	wcrm_status_select( 'wcrm_lead', wcrm_get( $id, 'status', 'new' ) );
	echo '</td></tr>';
	foreach ( array( 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone' ) as $k => $label ) {
		echo '<tr><th>' . esc_html( $label ) . '</th><td>';
		wcrm_input( $k, wcrm_get( $id, $k ), 'email' === $k ? 'email' : 'text', 'class="regular-text"' );
		if ( 'email' === $k && wcrm_get( $id, 'email' ) ) {
			echo ' <a href="mailto:' . esc_attr( wcrm_get( $id, 'email' ) ) . '">Write</a>';
		}
		echo '</td></tr>';
	}
	$client = (int) wcrm_get( $id, 'client_id' );
	echo '<tr><th>Client</th><td>' . ( $client ? '<a href="' . esc_url( wcrm_admin_link( $client ) ) . '">' . esc_html( wcrm_client_label( $client ) ) . '</a>' . ( wcrm_client_is_new( $client ) ? ' <span class="wcrm-badge wcrm-new">new client</span>' : '' ) : '<span class="description">Made when you save, from the name and email.</span>' ) . '</td></tr>';
	echo '<tr><th>Message</th><td><textarea name="wcrm[message]" rows="8" class="large-text">' . esc_textarea( wcrm_get( $id, 'message' ) ) . '</textarea></td></tr>';
	$files = (array) wcrm_get( $id, 'files', array() );
	if ( $files ) {
		echo '<tr><th>Files</th><td>';
		foreach ( $files as $i => $f ) {
			echo '<a class="button" href="' . esc_url( wcrm_file_url( $id, $i ) ) . '">Download ' . esc_html( $f['name'] ) . '</a> <span class="description">' . esc_html( size_format( (int) $f['size'] ) ) . '</span><br>';
		}
		echo '</td></tr>';
	}
	$source = wcrm_get( $id, 'source' );
	if ( $source ) {
		echo '<tr><th>Came from</th><td>' . esc_html( $source ) . ', ' . esc_html( get_the_date( 'M j, Y g:i a', $post ) ) . '</td></tr>';
	}
	echo '</table>';
}

function wcrm_box_lead_next( $post ) {
	$quotes = get_posts( array( 'post_type' => 'wcrm_quote', 'post_status' => 'any', 'meta_key' => '_wcrm_lead_id', 'meta_value' => $post->ID, 'posts_per_page' => 20 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $quotes as $q ) {
		echo '<p><a href="' . esc_url( wcrm_admin_link( $q->ID ) ) . '">' . esc_html( wcrm_get( $q->ID, 'number' ) ) . '</a> ' . esc_html( wcrm_price_text( (float) wcrm_get( $q->ID, 'total', 0 ) ) ) . '</p>';
	}
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p class="description">Save the lead first, then make a quote from it.</p>';
		return;
	}
	echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wcrm_new_quote&lead=' . $post->ID ), 'wcrm_new_quote_' . $post->ID ) ) . '">' . ( $quotes ? 'Make another quote' : 'Make a quote' ) . '</a></p>';
}

/** Options block shared by quotes and invoices: rush, breaks, credit, minimum, taxes. */
function wcrm_options_rows( $id, array $opts, $client_id ) {
	$s = wcrm_settings();
	echo '<tr><th>Rush</th><td><label><input type="checkbox" name="wcrm[opts][rush]" value="1"' . checked( ! empty( $opts['rush'] ), true, false ) . '> Rush job (+' . esc_html( wcrm_num( $s['rush_pct'] ) ) . ' %)</label></td></tr>';
	echo '<tr><th>Quantity breaks</th><td><label><input type="checkbox" name="wcrm[opts][breaks_on]" value="1"' . checked( ! empty( $opts['breaks_on'] ), true, false ) . '> Apply (' . esc_html( $s['breaks'] ) . ': from pieces : % off)</label></td></tr>';
	$is_new = wcrm_client_is_new( $client_id );
	echo '<tr><th>New client credit ($)</th><td>';
	wcrm_input( 'opts][credit', $opts['credit'] ?? 0, 'number', 'step="any" min="0" class="small-text"' );
	echo $client_id ? ( $is_new ? ' <span class="wcrm-badge wcrm-new">new client</span> <span class="description">No paid invoice yet.</span>' : ' <span class="description">Returning client.</span>' ) : '';
	echo '</td></tr>';
	echo '<tr><th>Minimum order</th><td><label><input type="checkbox" name="wcrm[opts][minimum_on]" value="1"' . checked( ! empty( $opts['minimum_on'] ), true, false ) . '> Raise to ' . esc_html( wcrm_price_text( $s['minimum'] ) ) . ' if below</label> <span class="description">Untick to charge the actual price.</span></td></tr>';
	$taxes = wcrm_taxes();
	echo '<tr><th>Tax</th><td>';
	if ( ! $taxes ) {
		echo '<span class="description">No taxes set up (Settings &gt; Pricing &amp; tax).</span>';
	}
	foreach ( $taxes as $i => $t ) {
		echo '<label class="wcrm-tax"><input type="checkbox" name="wcrm[opts][taxes][]" value="' . (int) $i . '"' . checked( in_array( (int) $i, array_map( 'intval', (array) ( $opts['taxes'] ?? array() ) ), true ), true, false ) . '> ' . esc_html( $t['label'] . ' ' . wcrm_num( $t['rate'] ) . ' %' ) . '</label> ';
	}
	if ( $taxes ) {
		echo '<p class="description">BC: GST 5 % and PST 7 %, on the price after discounts and the minimum. Only charge a tax you are registered for.</p>';
	}
	echo '</td></tr>';
}

/** Defaults for a new quote's options. */
function wcrm_default_opts() {
	$s     = wcrm_settings();
	$taxes = array();
	foreach ( wcrm_taxes() as $i => $t ) {
		if ( ! empty( $t['default'] ) ) {
			$taxes[] = $i;
		}
	}
	return array(
		'rush'       => 0,
		'breaks_on'  => (int) $s['breaks_default'],
		'credit'     => 0,
		'minimum_on' => (int) $s['minimum_default'],
		'taxes'      => $taxes,
	);
}

function wcrm_box_quote( $post ) {
	wp_nonce_field( 'wcrm_save', 'wcrm_nonce' );
	$id     = $post->ID;
	$s      = wcrm_settings();
	$fresh  = '' === wcrm_get( $id, 'status' );
	$opts   = $fresh ? wcrm_default_opts() : (array) wcrm_get( $id, 'opts', array() );
	$calc   = $fresh ? $s['default_calculator'] : wcrm_get( $id, 'calculator' );
	$inputs = (array) wcrm_get( $id, 'inputs', array() );
	$extra  = (array) wcrm_get( $id, 'extra', array() );
	$client = (int) wcrm_get( $id, 'client_id' );
	$today  = wp_date( 'Y-m-d' );
	echo '<table class="form-table wcrm-form">';
	echo '<tr><th>Number</th><td><strong>' . esc_html( wcrm_get( $id, 'number', 'given when saved' ) ) . '</strong></td></tr>';
	echo '<tr><th>Status</th><td>';
	wcrm_status_select( 'wcrm_quote', wcrm_get( $id, 'status', 'draft' ) );
	$lead = (int) wcrm_get( $id, 'lead_id' );
	if ( $lead ) {
		echo ' <a href="' . esc_url( wcrm_admin_link( $lead ) ) . '">From this request</a>';
	}
	$inv = (int) wcrm_get( $id, 'invoice_id' );
	if ( $inv && get_post( $inv ) ) {
		echo ' &nbsp; <a href="' . esc_url( wcrm_admin_link( $inv ) ) . '">Invoice ' . esc_html( wcrm_get( $inv, 'number' ) ) . '</a>';
	}
	echo '</td></tr>';
	echo '<tr><th>Client</th><td>';
	wcrm_client_select( $client );
	echo '</td></tr>';
	echo '<tr><th>Job</th><td>';
	wcrm_input( 'job', wcrm_get( $id, 'job' ), 'text', 'class="large-text" placeholder="e.g. 3 piece engraving job"' );
	echo '</td></tr>';
	$date = wcrm_get( $id, 'date', $today );
	echo '<tr><th>Date</th><td>';
	wcrm_input( 'date', $date, 'date' );
	echo ' &nbsp; Valid until ';
	wcrm_input( 'valid_until', wcrm_get( $id, 'valid_until', wp_date( 'Y-m-d', strtotime( $date . ' +' . (int) $s['quote_valid_days'] . ' days' ) ) ), 'date' );
	echo '</td></tr>';

	// Calculator.
	echo '<tr><th>Calculator</th><td><select name="wcrm[calculator]" class="wcrm-calc-select"><option value="">None (type the lines below)</option>';
	foreach ( wcrm_calculators() as $c ) {
		echo '<option value="' . esc_attr( $c->id() ) . '"' . selected( $calc, $c->id(), false ) . '>' . esc_html( $c->label() ) . '</option>';
	}
	echo '</select> <a href="' . esc_url( admin_url( 'admin.php?page=wcrm-settings&tab=pricing' ) ) . '" target="_blank" class="description">Rates</a></td></tr>';
	echo '</table>';

	foreach ( wcrm_calculators() as $c ) {
		$vals = $calc === $c->id() ? $c->clean_inputs( $inputs ) : $c->clean_inputs( array() );
		echo '<fieldset class="wcrm-calc" data-calc="' . esc_attr( $c->id() ) . '"' . ( $calc === $c->id() ? '' : ' hidden disabled' ) . '><legend>' . esc_html( $c->label() ) . '</legend><div class="wcrm-grid">';
		foreach ( $c->inputs() as $key => $f ) {
			echo '<label><span>' . esc_html( $f['label'] ) . '</span>';
			if ( 'yesno' === ( $f['type'] ?? 'number' ) ) {
				echo '<select name="wcrm[inputs][' . esc_attr( $key ) . ']"><option value="no"' . selected( $vals[ $key ], 'no', false ) . '>No</option><option value="yes"' . selected( $vals[ $key ], 'yes', false ) . '>Yes</option></select>';
			} else {
				echo '<input type="number" min="0" step="' . esc_attr( $f['step'] ?? 'any' ) . '" name="wcrm[inputs][' . esc_attr( $key ) . ']" value="' . esc_attr( wcrm_num( $vals[ $key ] ) ) . '">';
			}
			if ( ! empty( $f['help'] ) ) {
				echo '<small>' . esc_html( $f['help'] ) . '</small>';
			}
			echo '</label>';
		}
		echo '</div></fieldset>';
	}
	echo '<fieldset class="wcrm-calc wcrm-nocalc" data-calc=""' . ( '' === $calc ? '' : ' hidden disabled' ) . '><legend>Pieces</legend><label>Number of pieces (for quantity breaks) <input type="number" min="0" step="1" name="wcrm[pieces]" value="' . esc_attr( (int) ( $opts['pieces'] ?? 0 ) ) . '"></label></fieldset>';

	wcrm_extra_lines( $extra, 'Extra lines', 'Anything the calculator does not cover: other services, parts, delivery. Quantity x unit price.' );

	echo '<table class="form-table wcrm-form">';
	wcrm_options_rows( $id, $opts, $client );
	echo '</table>';
}

/** Editable lines table: description, quantity, unit price. */
function wcrm_extra_lines( array $rows, $title, $help ) {
	echo '<h4 class="wcrm-h">' . esc_html( $title ) . '</h4><p class="description">' . esc_html( $help ) . '</p>';
	echo '<table class="widefat wcrm-lines"><thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Unit price ($)</th><th></th></tr></thead><tbody>';
	$rows[] = array( 'desc' => '', 'qty' => 1, 'unit' => '' ); // One empty row to type into.
	foreach ( array_values( $rows ) as $i => $r ) {
		printf(
			'<tr><td><input name="wcrm[extra][%1$d][desc]" value="%2$s" class="large-text"></td><td class="num"><input type="number" step="any" min="0" name="wcrm[extra][%1$d][qty]" value="%3$s" class="small-text"></td><td class="num"><input type="number" step="any" name="wcrm[extra][%1$d][unit]" value="%4$s" class="small-text"></td><td><button type="button" class="button-link wcrm-del" aria-label="Remove line">Remove</button></td></tr>',
			(int) $i,
			esc_attr( $r['desc'] ?? '' ),
			esc_attr( $r['qty'] ?? 1 ),
			esc_attr( $r['unit'] ?? '' )
		);
	}
	echo '</tbody></table><p><button type="button" class="button wcrm-add">Add a line</button></p>';
}

function wcrm_box_invoice( $post ) {
	wp_nonce_field( 'wcrm_save', 'wcrm_nonce' );
	$id     = $post->ID;
	$s      = wcrm_settings();
	$fresh  = '' === wcrm_get( $id, 'status' );
	$opts   = $fresh ? wcrm_default_opts() : (array) wcrm_get( $id, 'opts', array() );
	$client = (int) wcrm_get( $id, 'client_id' );
	$today  = wp_date( 'Y-m-d' );
	echo '<table class="form-table wcrm-form">';
	echo '<tr><th>Number</th><td><strong>' . esc_html( wcrm_get( $id, 'number', 'given when saved' ) ) . '</strong>';
	$quote = (int) wcrm_get( $id, 'quote_id' );
	if ( $quote && get_post( $quote ) ) {
		echo ' &nbsp; <a href="' . esc_url( wcrm_admin_link( $quote ) ) . '">From quote ' . esc_html( wcrm_get( $quote, 'number' ) ) . '</a>';
	}
	echo '</td></tr>';
	echo '<tr><th>Status</th><td>';
	wcrm_status_select( 'wcrm_invoice', wcrm_get( $id, 'status', 'draft' ) );
	echo '</td></tr>';
	echo '<tr class="wcrm-paid"><th>Paid</th><td>On ';
	wcrm_input( 'paid_on', wcrm_get( $id, 'paid_on', $today ), 'date' );
	echo ' by <select name="wcrm[paid_by]">';
	foreach ( wcrm_pay_methods() as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( wcrm_get( $id, 'paid_by', 'etransfer' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select> <span class="description">Used when the status is Paid.</span></td></tr>';
	echo '<tr><th>Client</th><td>';
	wcrm_client_select( $client );
	echo '</td></tr>';
	echo '<tr><th>Job</th><td>';
	wcrm_input( 'job', wcrm_get( $id, 'job' ), 'text', 'class="large-text"' );
	echo '</td></tr>';
	$date = wcrm_get( $id, 'date', $today );
	echo '<tr><th>Date</th><td>';
	wcrm_input( 'date', $date, 'date' );
	$due_days = (int) $s['invoice_due_days'];
	echo ' &nbsp; Due ';
	wcrm_input( 'due', wcrm_get( $id, 'due', $due_days ? wp_date( 'Y-m-d', strtotime( $date . ' +' . $due_days . ' days' ) ) : '' ), 'date' );
	echo ' <span class="description">Empty = on pickup/delivery.</span></td></tr>';
	echo '<tr><th>Pieces</th><td><input type="number" min="0" step="1" name="wcrm[pieces]" value="' . esc_attr( (int) ( $opts['pieces'] ?? 0 ) ) . '" class="small-text"> <span class="description">For quantity breaks.</span></td></tr>';
	echo '</table>';
	$lines = array_map(
		fn( $l ) => array( 'desc' => $l['desc'], 'qty' => 1, 'unit' => $l['amount'] ),
		(array) wcrm_get( $id, 'lines', array() )
	);
	wcrm_extra_lines( $lines, 'Lines', 'Copied from the quote; change them if the job changed.' );
	echo '<table class="form-table wcrm-form">';
	wcrm_options_rows( $id, $opts, $client );
	echo '</table>';
}

function wcrm_box_preview( $post ) {
	echo '<div class="wcrm-preview" data-type="' . esc_attr( $post->post_type ) . '">';
	if ( wcrm_get( $post->ID, 'result' ) ) {
		echo wcrm_render_doc( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo '<p class="description">Fill in the job; the price updates as you type.</p>';
	}
	echo '</div>';
}

function wcrm_box_send( $post ) {
	$id   = $post->ID;
	$kind = 'wcrm_quote' === $post->post_type ? 'quote' : 'invoice';
	if ( ! wcrm_get( $id, 'number' ) ) {
		echo '<p class="description">Save first; then you can send, print or open it in Gmail.</p>';
		return;
	}
	$client = (int) wcrm_get( $id, 'client_id' );
	$email  = wcrm_get( $client, 'email' );
	$s      = wcrm_settings();
	echo '<p><button type="submit" name="wcrm_do" value="send" class="button button-primary wcrm-send"' . ( $email ? '' : ' disabled' ) . ' data-confirm="' . esc_attr( 'Save and email this ' . $kind . ' to ' . $email . '?' ) . '">Save and send to client</button></p>';
	echo '<p class="description">' . ( $email ? 'To ' . esc_html( $email ) . ', from ' . esc_html( $s['from_email'] ) . '. Replies go to ' . esc_html( wcrm_reply_to_owner( $s ) ? $s['owner_email'] : $s['from_email'] ) . ', and you get a copy.' : 'The client has no email address.' ) . '</p>';
	echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( wcrm_gmail_url( $id ) ) . '">Open in Gmail</a> <a class="button" target="_blank" href="' . esc_url( wcrm_print_url( $id ) ) . '">Print / PDF</a></p>';
	echo '<p class="description">Gmail opens a draft in your own account to send personally; save the PDF from Print and attach it. Save changes here first.</p>';
	$sent = wcrm_get( $id, 'sent_at' );
	if ( $sent ) {
		echo '<p class="description">Last emailed ' . esc_html( wp_date( 'M j, Y g:i a', (int) $sent ) ) . '.</p>';
	}
	if ( 'wcrm_quote' === $post->post_type ) {
		$inv = (int) wcrm_get( $id, 'invoice_id' );
		echo '<hr>';
		if ( $inv && get_post( $inv ) ) {
			echo '<p><a class="button" href="' . esc_url( wcrm_admin_link( $inv ) ) . '">Go to invoice ' . esc_html( wcrm_get( $inv, 'number' ) ) . '</a></p>';
		} else {
			echo '<p><button type="submit" name="wcrm_do" value="invoice" class="button">Save and make invoice</button></p><p class="description">Copies the lines into a new invoice. The quote is marked Invoiced.</p>';
		}
	} elseif ( 'paid' !== wcrm_get( $id, 'status' ) ) {
		echo '<hr><p><button type="submit" name="wcrm_do" value="paid" class="button">Mark paid today</button></p>';
	}
}

/* Building a document from the form ------------------------------------------------------- */

/**
 * Turn posted fields into [lines, opts, calc_terms, inputs, extra] for a quote or invoice.
 * Used when saving and for the live preview.
 */
function wcrm_build( $type, array $in ) {
	$s     = wcrm_settings();
	$extra = array();
	foreach ( (array) ( $in['extra'] ?? array() ) as $row ) {
		$desc = sanitize_text_field( $row['desc'] ?? '' );
		$unit = (float) ( $row['unit'] ?? 0 );
		$qty  = '' === (string) ( $row['qty'] ?? '' ) ? 1 : (float) $row['qty'];
		if ( '' === $desc && 0.0 === $unit ) {
			continue;
		}
		$extra[] = array( 'desc' => $desc, 'qty' => $qty, 'unit' => $unit );
	}
	$lines  = array();
	$terms  = array();
	$inputs = array();
	$pieces = (int) ( $in['pieces'] ?? 0 );
	$calc   = 'wcrm_quote' === $type ? wcrm_calculator( sanitize_key( $in['calculator'] ?? '' ) ) : null;
	if ( $calc ) {
		$run    = $calc->run( (array) ( $in['inputs'] ?? array() ), wcrm_rates( $calc->id() ) );
		$lines  = $run['lines'];
		$terms  = $run['terms'];
		$inputs = $run['inputs'];
		$pieces = $run['pieces'];
	}
	foreach ( $extra as $e ) {
		$lines[] = array(
			'desc'   => $e['desc'] . ( 1.0 !== (float) $e['qty'] ? ' (' . wcrm_num( $e['qty'] ) . ' x ' . wcrm_price_text( $e['unit'] ) . ')' : '' ),
			'amount' => $e['qty'] * $e['unit'],
		);
	}
	if ( 'wcrm_invoice' === $type ) {
		// Invoice lines are amounts already (qty 1); keep the description as typed.
		$lines = array_map( fn( $e ) => array( 'desc' => $e['desc'], 'amount' => $e['qty'] * $e['unit'] ), $extra );
	}
	$o    = (array) ( $in['opts'] ?? array() );
	$opts = array(
		'rush'       => empty( $o['rush'] ) ? 0 : 1,
		'rush_pct'   => (float) $s['rush_pct'],
		'pieces'     => $pieces,
		'breaks_on'  => empty( $o['breaks_on'] ) ? 0 : 1,
		'breaks'     => $s['breaks'],
		'credit'     => max( 0, (float) ( $o['credit'] ?? 0 ) ),
		'minimum_on' => empty( $o['minimum_on'] ) ? 0 : 1,
		'minimum'    => (float) $s['minimum'],
		'taxes'      => array_map( 'intval', (array) ( $o['taxes'] ?? array() ) ),
	);
	return array( $lines, $opts, $terms, $inputs, $extra );
}

/* Live preview of the totals while typing. */
add_action( 'wp_ajax_wcrm_preview', function () {
	check_ajax_referer( 'wcrm_preview', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error();
	}
	$type = 'wcrm_invoice' === ( $_POST['type'] ?? '' ) ? 'wcrm_invoice' : 'wcrm_quote';
	$in   = wp_unslash( (array) ( $_POST['wcrm'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$id   = (int) ( $_POST['post_id'] ?? 0 );
	if ( $id && get_post_type( $id ) !== $type ) {
		$id = 0;
	}
	list( $lines, $opts, $terms ) = wcrm_build( $type, $in );
	$taxes = array();
	foreach ( wcrm_taxes() as $i => $t ) {
		if ( in_array( $i, $opts['taxes'], true ) ) {
			$taxes[] = $t;
		}
	}
	$r = wcrm_price( $lines, array( 'breaks' => wcrm_parse_breaks( $opts['breaks'] ), 'taxes' => $taxes ) + $opts );
	ob_start();
	echo '<table class="wcrm-mini"><tbody>';
	foreach ( $r['lines'] as $l ) {
		echo '<tr><td>' . esc_html( $l['desc'] ) . '</td><td class="num">' . esc_html( wcrm_price_text( $l['amount'] ) ) . '</td></tr>';
	}
	foreach ( wcrm_total_rows( $r ) as $row ) {
		echo '<tr class="' . esc_attr( $row[2] ) . '"><td>' . esc_html( $row[0] ) . '</td><td class="num">' . esc_html( wcrm_price_text( $row[1] ) ) . '</td></tr>';
	}
	echo '</tbody></table><p class="description">Not saved yet: click Update to keep changes.</p>';
	$mini = ob_get_clean();
	// The full client view with the unsaved values (number, status and payment stay as saved).
	$date = fn( $k ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in[ $k ] ?? '' ) ? $in[ $k ] : '';
	$doc  = $id ? wcrm_render_doc(
		$id,
		array(
			'type'       => $type,
			'client_id'  => (int) ( $in['client_id'] ?? 0 ),
			'result'     => $r,
			'calc_terms' => $terms,
			'date'       => $date( 'date' ),
			'until'      => $date( 'wcrm_quote' === $type ? 'valid_until' : 'due' ),
			'job'        => sanitize_text_field( $in['job'] ?? '' ),
		)
	) : '';
	wp_send_json_success( array( 'html' => $mini, 'doc' => $doc, 'total' => $r['total'] ) );
} );

/* Saving ------------------------------------------------------------------------------------- */

add_action( 'save_post', function ( $id, $post ) {
	if ( ! in_array( $post->post_type, WCRM_TYPES, true ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	if ( ! isset( $_POST['wcrm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrm_nonce'] ) ), 'wcrm_save' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// Only the record whose form was submitted: an invoice made while saving a quote fires
	// save_post too, with the quote's fields still in $_POST.
	if ( (int) ( $_POST['post_ID'] ?? 0 ) !== (int) $id ) {
		return;
	}
	$in   = wp_unslash( (array) ( $_POST['wcrm'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$type = $post->post_type;
	$txt  = fn( $k ) => sanitize_text_field( $in[ $k ] ?? '' );
	$date = fn( $k ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in[ $k ] ?? '' ) ? $in[ $k ] : '';
	$title = null;

	if ( 'wcrm_client' === $type ) {
		wcrm_set( $id, 'email', strtolower( sanitize_email( $in['email'] ?? '' ) ) );
		wcrm_set( $id, 'phone', $txt( 'phone' ) );
		wcrm_set( $id, 'company', $txt( 'company' ) );
		wcrm_set( $id, 'address', sanitize_textarea_field( $in['address'] ?? '' ) );
		wcrm_set( $id, 'notes', sanitize_textarea_field( $in['notes'] ?? '' ) );
	} elseif ( 'wcrm_lead' === $type ) {
		foreach ( array( 'name', 'phone' ) as $k ) {
			wcrm_set( $id, $k, $txt( $k ) );
		}
		wcrm_set( $id, 'email', sanitize_email( $in['email'] ?? '' ) );
		wcrm_set( $id, 'message', sanitize_textarea_field( $in['message'] ?? '' ) );
		wcrm_set( $id, 'status', array_key_exists( $in['status'] ?? '', wcrm_statuses( $type ) ) ? $in['status'] : 'new' );
		if ( 'spam' !== wcrm_get( $id, 'status' ) && ! (int) wcrm_get( $id, 'client_id' ) && ( wcrm_get( $id, 'email' ) || wcrm_get( $id, 'name' ) ) ) {
			wcrm_set( $id, 'client_id', wcrm_client_for( wcrm_get( $id, 'name' ), wcrm_get( $id, 'email' ), wcrm_get( $id, 'phone' ) ) );
		}
		if ( ! wcrm_get( $id, 'source' ) ) {
			wcrm_set( $id, 'source', 'Added by hand' );
		}
		$title = ( wcrm_get( $id, 'name' ) ?: wcrm_get( $id, 'email' ) ) . ' — ' . wp_trim_words( wcrm_get( $id, 'message' ), 8, '…' );
	} else {
		list( $lines, $opts, $terms, $inputs, $extra ) = wcrm_build( $type, $in );
		wcrm_set( $id, 'client_id', (int) ( $in['client_id'] ?? 0 ) );
		wcrm_set( $id, 'job', $txt( 'job' ) );
		wcrm_set( $id, 'date', $date( 'date' ) ?: wp_date( 'Y-m-d' ) );
		wcrm_set( $id, 'lines', $lines );
		wcrm_set( $id, 'opts', $opts );
		if ( 'wcrm_quote' === $type ) {
			wcrm_set( $id, 'valid_until', $date( 'valid_until' ) );
			wcrm_set( $id, 'calculator', sanitize_key( $in['calculator'] ?? '' ) );
			wcrm_set( $id, 'inputs', $inputs );
			wcrm_set( $id, 'extra', $extra );
			wcrm_set( $id, 'calc_terms', $terms );
		} else {
			wcrm_set( $id, 'due', $date( 'due' ) );
			wcrm_set( $id, 'paid_on', $date( 'paid_on' ) );
			wcrm_set( $id, 'paid_by', array_key_exists( $in['paid_by'] ?? '', wcrm_pay_methods() ) ? $in['paid_by'] : 'etransfer' );
		}
		$status = array_key_exists( $in['status'] ?? '', wcrm_statuses( $type ) ) ? $in['status'] : 'draft';
		wcrm_set( $id, 'status', $status );
		if ( ! wcrm_get( $id, 'number' ) ) {
			wcrm_set( $id, 'number', wcrm_next_number( $type ) );
		}
		wcrm_compute( $id );
		$client = wcrm_client_label( (int) wcrm_get( $id, 'client_id' ) );
		$title  = wcrm_get( $id, 'number' ) . ( $client ? ' — ' . $client : '' ) . ( wcrm_get( $id, 'job' ) ? ' — ' . wcrm_get( $id, 'job' ) : '' );
	}

	if ( null !== $title && $title !== $post->post_title ) {
		wcrm_set_title( $id, $title );
	}

	// Buttons in the Send box.
	$do = sanitize_key( $_POST['wcrm_do'] ?? '' );
	if ( 'send' === $do ) {
		$ok = wcrm_send_doc( $id );
		if ( true === $ok ) {
			wcrm_set( $id, 'sent_at', time() );
			if ( 'draft' === wcrm_get( $id, 'status' ) ) {
				wcrm_set( $id, 'status', 'sent' );
			}
			wcrm_notice( 'Saved and emailed to ' . esc_html( wcrm_get( (int) wcrm_get( $id, 'client_id' ), 'email' ) ) . '. A copy went to you.' );
		} else {
			wcrm_notice( 'Saved, but not sent: ' . esc_html( $ok ), 'error' );
		}
	} elseif ( 'invoice' === $do && 'wcrm_quote' === $type ) {
		$inv = wcrm_make_invoice( $id );
		if ( $inv ) {
			wcrm_notice( 'Invoice ' . esc_html( wcrm_get( $inv, 'number' ) ) . ' made from this quote.' );
			$GLOBALS['wcrm_redirect'] = wcrm_admin_link( $inv );
		}
	} elseif ( 'paid' === $do && 'wcrm_invoice' === $type ) {
		wcrm_set( $id, 'status', 'paid' );
		wcrm_set( $id, 'paid_on', wcrm_get( $id, 'paid_on' ) ?: wp_date( 'Y-m-d' ) );
		wcrm_compute( $id );
		wcrm_notice( 'Marked paid.' );
	}
	if ( 'wcrm_invoice' === $type && 'paid' === wcrm_get( $id, 'status' ) ) {
		$quote = (int) wcrm_get( $id, 'quote_id' );
		$lead  = $quote ? (int) wcrm_get( $quote, 'lead_id' ) : 0;
		if ( $lead ) {
			wcrm_set( $lead, 'status', 'won' );
		}
	}
}, 10, 2 );

add_filter( 'redirect_post_location', function ( $loc ) {
	return $GLOBALS['wcrm_redirect'] ?? $loc;
} );

/** Set a record's title without firing save_post again. */
function wcrm_set_title( $id, $title ) {
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_title' => $title ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	clean_post_cache( $id );
}

/** Copy a quote into a new invoice. Returns the invoice id. */
function wcrm_make_invoice( $quote_id ) {
	$inv = wp_insert_post( array( 'post_type' => 'wcrm_invoice', 'post_status' => 'private', 'post_title' => 'Invoice' ) );
	if ( ! $inv || is_wp_error( $inv ) ) {
		return 0;
	}
	$s     = wcrm_settings();
	$today = wp_date( 'Y-m-d' );
	foreach ( array( 'client_id', 'job', 'lines', 'opts', 'calc_terms' ) as $k ) {
		wcrm_set( $inv, $k, wcrm_get( $quote_id, $k ) );
	}
	wcrm_set( $inv, 'quote_id', $quote_id );
	wcrm_set( $inv, 'date', $today );
	wcrm_set( $inv, 'due', (int) $s['invoice_due_days'] ? wp_date( 'Y-m-d', strtotime( '+' . (int) $s['invoice_due_days'] . ' days' ) ) : '' );
	wcrm_set( $inv, 'status', 'draft' );
	wcrm_set( $inv, 'number', wcrm_next_number( 'wcrm_invoice' ) );
	wcrm_compute( $inv );
	$client = wcrm_client_label( (int) wcrm_get( $inv, 'client_id' ) );
	wcrm_set_title( $inv, wcrm_get( $inv, 'number' ) . ( $client ? ' — ' . $client : '' ) . ( wcrm_get( $inv, 'job' ) ? ' — ' . wcrm_get( $inv, 'job' ) : '' ) );
	wcrm_set( $quote_id, 'invoice_id', $inv );
	wcrm_set( $quote_id, 'status', 'invoiced' );
	return (int) $inv;
}

/* Lead -> new quote. */
add_action( 'admin_post_wcrm_new_quote', function () {
	$lead = (int) ( $_GET['lead'] ?? 0 );
	if ( ! current_user_can( 'manage_options' ) || 'wcrm_lead' !== get_post_type( $lead ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'wcrm_new_quote_' . $lead );
	$s  = wcrm_settings();
	$id = wp_insert_post( array( 'post_type' => 'wcrm_quote', 'post_status' => 'private', 'post_title' => 'Quote' ) );
	if ( ! $id || is_wp_error( $id ) ) {
		wp_die( 'Could not make the quote.' );
	}
	$client = (int) wcrm_get( $lead, 'client_id' );
	$today  = wp_date( 'Y-m-d' );
	wcrm_set( $id, 'lead_id', $lead );
	wcrm_set( $id, 'client_id', $client );
	wcrm_set( $id, 'job', '' ); // The owner names the job; the request text stays on the lead.
	wcrm_set( $id, 'date', $today );
	wcrm_set( $id, 'valid_until', wp_date( 'Y-m-d', strtotime( '+' . (int) $s['quote_valid_days'] . ' days' ) ) );
	wcrm_set( $id, 'calculator', $s['default_calculator'] );
	wcrm_set( $id, 'opts', wcrm_default_opts() );
	wcrm_set( $id, 'lines', array() );
	wcrm_set( $id, 'status', 'draft' );
	wcrm_set( $id, 'number', wcrm_next_number( 'wcrm_quote' ) );
	wcrm_compute( $id );
	wcrm_set_title( $id, wcrm_get( $id, 'number' ) . ' — ' . wcrm_client_label( $client ) );
	wcrm_set( $lead, 'status', 'quoted' );
	wp_safe_redirect( wcrm_admin_link( $id ) );
	exit;
} );

/* Leads list: show new ones first and the status filter links. */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( in_array( $post->post_type, WCRM_TYPES, true ) ) {
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
	}
	return $actions;
}, 10, 2 );
