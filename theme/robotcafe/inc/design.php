<?php
/**
 * Design settings: one list of options drives the Customizer panel
 * (Appearance > Customize > Robot Café design), the CSS variables, the script settings
 * and the Design guide page (Appearance > Design guide).
 */

defined( 'ABSPATH' ) || exit;

/** Fonts that can be chosen. Name => Google Fonts weights. All sans serif. */
function robotcafe_font_choices() {
	return array(
		'Chakra Petch'  => 'wght@500;600;700',
		'Sora'          => 'wght@400;600;700',
		'Space Grotesk' => 'wght@400;500;700',
		'Archivo'       => 'wght@400;600;700',
		'Rubik'         => 'wght@400;500;700',
		'DM Sans'       => 'wght@400;500;700',
		'Inter'         => 'wght@400;500;700',
		'IBM Plex Sans' => 'wght@400;500;700',
	);
}

/**
 * Every design setting: key => [label, type, default, extra, group, why].
 * type: color | range | toggle | font | text. extra: [min, max, step, unit] for range.
 */
function robotcafe_design_settings() {
	return array(
		'rc_accent'       => array( 'Accent colour', 'color', '#c63f5c', null, 'Colour', 'Raspberry, the body of the Robot Café robot. Buttons, links, the laser line under the header and the engraved headings.' ),
		'rc_spark'        => array( 'Spark colour', 'color', '#ef9631', null, 'Colour', 'Orange, the robot\'s antenna and eyes. The laser dot, its glow and the scan line over photos.' ),
		'rc_ink'          => array( 'Text colour', 'color', '#211b19', null, 'Colour', 'Near-black with a little warmth, like scorched wood.' ),
		'rc_paper'        => array( 'Page background', 'color', '#f6f2ea', null, 'Colour', 'Warm off-white, like birch plywood or kraft paper, so the workshop photos feel at home.' ),
		'rc_dark'         => array( 'Dark section background', 'color', '#1d1917', null, 'Colour', 'The quote section and the footer.' ),
		'rc_grid_color'   => array( 'Blueprint grid colour', 'color', '#2f6fde', null, 'Blueprint', 'Blueprint blue. The faint grid behind the page and the cursor coordinates.' ),
		'rc_grid'         => array( 'Blueprint grid strength', 'range', 100, array( 0, 300, 10, '%' ), 'Blueprint', 'A CAD-style grid behind everything. 100% is barely there; 0% turns it off.' ),
		'rc_coords'       => array( 'Coordinates next to the cursor', 'toggle', 1, null, 'Blueprint', 'Tiny X/Y numbers follow the mouse, like a machine\'s readout. Mouse only.' ),
		'rc_radius'       => array( 'Corner roundness', 'range', 10, array( 0, 32, 1, 'px' ), 'Shape', 'Photos, buttons, form fields and the menu.' ),
		'rc_cursor'       => array( 'Laser cursor', 'toggle', 1, null, 'Laser', 'The mouse pointer becomes a glowing laser dot. Over links and buttons it turns into a crosshair. Mouse only; off for visitors who ask for reduced motion.' ),
		'rc_cursor_size'  => array( 'Laser dot size', 'range', 9, array( 4, 20, 1, 'px' ), 'Laser', 'The crosshair over links is about 4 times this.' ),
		'rc_trail'        => array( 'Scorch trail length', 'range', 450, array( 0, 1500, 50, ' ms' ), 'Laser', 'How long the faint burn line behind the dot lasts. 0 = no trail.' ),
		'rc_engrave'      => array( 'Headings engrave in', 'toggle', 1, null, 'Motion', 'Section headings appear as an outline, then a laser pass fills them in, once, as they scroll into view.' ),
		'rc_engrave_ms'   => array( 'Engraving speed', 'range', 1300, array( 400, 3000, 100, ' ms' ), 'Motion', 'Time for one laser pass across a heading.' ),
		'rc_scan'         => array( 'Scan line over photos', 'toggle', 1, null, 'Motion', 'A line of light sweeps down a photo when the mouse goes over it (on phones: when it reaches the middle of the screen).' ),
		'rc_robot'        => array( 'Robot blinks and watches', 'toggle', 1, null, 'Motion', 'The robot next to "We ❤️ Robots" blinks now and then and its eyes follow the cursor.' ),
		'rc_tap_burn'     => array( 'Tap leaves a burn mark', 'toggle', 1, null, 'Mobile', 'Touch screens: a small laser flash where you tap, fading to a scorch mark. The phone version of the laser cursor.' ),
		'rc_tile_focus'   => array( 'Photos scan as you scroll', 'toggle', 1, null, 'Mobile', 'Touch screens: the photo in the middle of the screen gets the scan line, since a phone has no hover.' ),
		'rc_head_font'    => array( 'Heading font', 'font', 'Chakra Petch', null, 'Type', 'Headings, the logo and the menu. Squared-off letters with a machined feel, still sans serif and easy to read.' ),
		'rc_body_font'    => array( 'Body font', 'font', 'DM Sans', null, 'Type', 'Running text, form and captions. A calm, round sans serif.' ),
		'rc_map'          => array( 'Map location', 'text', 'Denman Island, BC', null, 'Contact', 'What the map next to the quote form shows: an address or a place name. Empty = no map.' ),
	);
}

function robotcafe_design( $key ) {
	$all = robotcafe_design_settings();
	return get_theme_mod( $key, $all[ $key ][2] );
}

function robotcafe_hex_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return implode( ' ', array_map( 'hexdec', str_split( str_pad( $hex, 6, '0' ), 2 ) ) );
}

/** Google Fonts URL for the chosen fonts. */
function robotcafe_fonts_url() {
	$choices = robotcafe_font_choices();
	$fams    = array_unique( array( robotcafe_design( 'rc_head_font' ), robotcafe_design( 'rc_body_font' ) ) );
	$parts   = array();
	foreach ( $fams as $f ) {
		if ( isset( $choices[ $f ] ) ) {
			$parts[] = 'family=' . str_replace( ' ', '+', $f ) . ':' . $choices[ $f ];
		}
	}
	return 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap';
}

function robotcafe_font_stack( $name ) {
	return '"' . $name . '", "Helvetica Neue", Arial, sans-serif';
}

/** CSS variables and script settings, printed in <head> after the stylesheet. */
add_action( 'wp_head', function () {
	$col  = function ( $key ) {
		$all = robotcafe_design_settings();
		return sanitize_hex_color( robotcafe_design( $key ) ) ?: $all[ $key ][2];
	};
	$vars = array(
		'--accent'     => $col( 'rc_accent' ),
		'--accent-rgb' => robotcafe_hex_rgb( $col( 'rc_accent' ) ),
		'--spark'      => $col( 'rc_spark' ),
		'--spark-rgb'  => robotcafe_hex_rgb( $col( 'rc_spark' ) ),
		'--ink'        => $col( 'rc_ink' ),
		'--ink-rgb'    => robotcafe_hex_rgb( $col( 'rc_ink' ) ),
		'--paper'      => $col( 'rc_paper' ),
		'--dark'       => $col( 'rc_dark' ),
		'--grid-rgb'   => robotcafe_hex_rgb( $col( 'rc_grid_color' ) ),
		'--grid'       => round( (int) robotcafe_design( 'rc_grid' ) / 100, 2 ),
		'--radius'     => (int) robotcafe_design( 'rc_radius' ) . 'px',
		'--engrave-ms' => (int) robotcafe_design( 'rc_engrave_ms' ) . 'ms',
		'--head'       => robotcafe_font_stack( robotcafe_design( 'rc_head_font' ) ),
		'--sans'       => robotcafe_font_stack( robotcafe_design( 'rc_body_font' ) ),
	);
	$css = '';
	foreach ( $vars as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	$classes = array();
	foreach ( array( 'rc_engrave' => 'rc-engrave', 'rc_scan' => 'rc-scan', 'rc_robot' => 'rc-robot-on' ) as $k => $c ) {
		if ( robotcafe_design( $k ) ) {
			$classes[] = $c;
		}
	}
	$cfg = array(
		'cursor'     => (bool) robotcafe_design( 'rc_cursor' ),
		'cursorSize' => (int) robotcafe_design( 'rc_cursor_size' ),
		'trail'      => (int) robotcafe_design( 'rc_trail' ),
		'coords'     => (bool) robotcafe_design( 'rc_coords' ),
		'robot'      => (bool) robotcafe_design( 'rc_robot' ),
		'tapBurn'    => (bool) robotcafe_design( 'rc_tap_burn' ),
		'tileFocus'  => (bool) robotcafe_design( 'rc_tile_focus' ),
	);
	// Values are numbers, sanitized colours and font names from a fixed list; strip <> anyway.
	echo '<style id="robotcafe-design">:root{' . str_replace( array( '<', '>' ), '', $css ) . "}</style>\n";
	echo '<script>window.RC=' . wp_json_encode( $cfg ) . ';' . ( $classes ? 'document.documentElement.classList.add(' . implode( ',', array_map( 'wp_json_encode', $classes ) ) . ');' : '' ) . "</script>\n";
}, 20 );

/** Customizer panel. */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'robotcafe_design', array(
		'title'       => 'Robot Café design',
		'priority'    => 25,
		'description' => 'Colours, blueprint grid, laser cursor, motion, fonts and the map. Changes show in the preview; nothing is live until you press Publish. Appearance > Design guide explains each choice and shows its default.',
	) );
	$fonts    = array_keys( robotcafe_font_choices() );
	$sanitize = array(
		'color'  => 'sanitize_hex_color',
		'range'  => 'absint',
		'toggle' => function ( $v ) {
			return $v ? 1 : 0;
		},
		'font'   => function ( $v ) use ( $fonts ) {
			return in_array( $v, $fonts, true ) ? $v : 'DM Sans';
		},
		'text'   => 'sanitize_text_field',
	);
	foreach ( robotcafe_design_settings() as $key => $d ) {
		list( $label, $type, $default, $extra, $group, $why ) = $d;
		$wp_customize->add_setting( $key, array(
			'default'           => $default,
			'sanitize_callback' => $sanitize[ $type ],
			'transport'         => 'refresh',
		) );
		$args = array(
			'label'       => $group . ': ' . $label,
			'section'     => 'robotcafe_design',
			'description' => $why . ( 'range' === $type ? ' Default ' . $default . $extra[3] . '.' : '' ),
		);
		if ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, $args ) );
		} elseif ( 'range' === $type ) {
			$wp_customize->add_control( $key, $args + array(
				'type'        => 'range',
				'input_attrs' => array( 'min' => $extra[0], 'max' => $extra[1], 'step' => $extra[2] ),
			) );
		} elseif ( 'toggle' === $type ) {
			$wp_customize->add_control( $key, $args + array( 'type' => 'checkbox' ) );
		} elseif ( 'font' === $type ) {
			$wp_customize->add_control( $key, $args + array( 'type' => 'select', 'choices' => array_combine( $fonts, $fonts ) ) );
		} else {
			$wp_customize->add_control( $key, $args + array( 'type' => 'text' ) );
		}
	}
} );

/** Appearance > Design guide: the current design at a glance, with a button to change it. */
add_action( 'admin_menu', function () {
	add_theme_page( 'Design guide', 'Design guide', 'edit_theme_options', 'robotcafe-design', 'robotcafe_design_guide' );
} );

function robotcafe_design_guide() {
	$set  = robotcafe_design_settings();
	$edit = admin_url( 'customize.php?autofocus[section]=robotcafe_design' );
	$d    = function ( $k ) {
		return robotcafe_design( $k );
	};
	$fmt  = function ( $key, $v ) use ( $set ) {
		$s = $set[ $key ];
		if ( 'toggle' === $s[1] ) {
			return $v ? 'On' : 'Off';
		}
		if ( 'range' === $s[1] ) {
			return $v . $s[3][3];
		}
		return '' === $v ? '(empty)' : $v;
	};
	$grid = robotcafe_hex_rgb( $d( 'rc_grid_color' ) );
	$ga   = 0.09 * (int) $d( 'rc_grid' ) / 100;
	?>
	<link rel="stylesheet" href="<?php echo esc_url( robotcafe_fonts_url() ); ?>">
	<style>
		.rc-guide { max-width: 1000px; --r: <?php echo (int) $d( 'rc_radius' ); ?>px; }
		.rc-guide h2 { margin-top: 36px; }
		.rc-guide .swatches { display: flex; flex-wrap: wrap; gap: 16px; }
		.rc-guide .sw { width: 140px; font-size: 12px; }
		.rc-guide .sw i { display: block; height: 64px; border-radius: 10px; border: 1px solid #ccc; margin-bottom: 6px; }
		.rc-guide .stage { border-radius: 12px; overflow: hidden; border: 1px solid #ddd; color: <?php echo esc_attr( $d( 'rc_ink' ) ); ?>;
			background-color: <?php echo esc_attr( $d( 'rc_paper' ) ); ?>;
			background-image: linear-gradient(rgb(<?php echo esc_attr( $grid ); ?> / <?php echo esc_attr( $ga ); ?>) 1px, transparent 1px), linear-gradient(90deg, rgb(<?php echo esc_attr( $grid ); ?> / <?php echo esc_attr( $ga ); ?>) 1px, transparent 1px);
			background-size: 24px 24px; }
		.rc-guide .hdr { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; background: <?php echo esc_attr( $d( 'rc_dark' ) ); ?>; color: #fff; font-family: "<?php echo esc_attr( $d( 'rc_head_font' ) ); ?>"; font-weight: 700; letter-spacing: .08em; border-bottom: 2px solid <?php echo esc_attr( $d( 'rc_accent' ) ); ?>; }
		.rc-guide .hdr span { font-weight: 500; letter-spacing: .04em; font-size: 13px; }
		.rc-guide .type { padding: 28px 24px; }
		.rc-guide .type .h { font-family: "<?php echo esc_attr( $d( 'rc_head_font' ) ); ?>"; font-size: 40px; font-weight: 700; margin: 0 0 12px; text-transform: uppercase; letter-spacing: .02em; }
		.rc-guide .type .h em { font-style: normal; color: transparent; -webkit-text-stroke: 1px <?php echo esc_attr( $d( 'rc_ink' ) ); ?>; }
		.rc-guide .type .b { font-family: "<?php echo esc_attr( $d( 'rc_body_font' ) ); ?>"; font-size: 16px; line-height: 1.6; max-width: 600px; margin: 0 0 18px; }
		.rc-guide .btn { display: inline-block; padding: 12px 20px; border-radius: var(--r); background: <?php echo esc_attr( $d( 'rc_accent' ) ); ?>; color: #fff; font-family: "<?php echo esc_attr( $d( 'rc_head_font' ) ); ?>"; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; }
		.rc-guide .dot { display: inline-block; width: <?php echo (int) $d( 'rc_cursor_size' ); ?>px; height: <?php echo (int) $d( 'rc_cursor_size' ); ?>px; border-radius: 50%; background: #fff; box-shadow: 0 0 0 2px <?php echo esc_attr( $d( 'rc_spark' ) ); ?>, 0 0 14px 4px <?php echo esc_attr( $d( 'rc_spark' ) ); ?>; vertical-align: middle; margin: 0 14px; }
		.rc-guide .reticle { display: inline-block; width: <?php echo (int) $d( 'rc_cursor_size' ) * 4; ?>px; height: <?php echo (int) $d( 'rc_cursor_size' ) * 4; ?>px; border: 1.5px solid <?php echo esc_attr( $d( 'rc_accent' ) ); ?>; border-radius: 50%; vertical-align: middle; position: relative; }
		.rc-guide .reticle::before, .rc-guide .reticle::after { content: ""; position: absolute; background: <?php echo esc_attr( $d( 'rc_accent' ) ); ?>; }
		.rc-guide .reticle::before { left: 50%; top: -6px; bottom: -6px; width: 1.5px; transform: translateX(-50%); }
		.rc-guide .reticle::after { top: 50%; left: -6px; right: -6px; height: 1.5px; transform: translateY(-50%); }
		.rc-guide .coords { font: 11px/1 ui-monospace, Consolas, monospace; color: rgb(<?php echo esc_attr( $grid ); ?>); margin-left: 10px; }
		.rc-guide .tile { width: 150px; height: 112px; border-radius: var(--r); background: linear-gradient(135deg, #8a6a4a, #3b2f28); display: inline-block; position: relative; overflow: hidden; vertical-align: middle; }
		.rc-guide .tile::after { content: ""; position: absolute; left: 0; right: 0; top: 40%; height: 26%; background: linear-gradient(to bottom, transparent, rgb(<?php echo esc_attr( robotcafe_hex_rgb( $d( 'rc_spark' ) ) ); ?> / .5) 90%, #fff 94%, transparent); }
		.rc-guide table { border-collapse: collapse; width: 100%; background: #fff; }
		.rc-guide th, .rc-guide td { text-align: left; vertical-align: top; padding: 8px 10px; border-bottom: 1px solid #e2e2e2; }
		.rc-guide td.v { white-space: nowrap; font-weight: 600; }
	</style>
	<div class="wrap rc-guide">
		<h1>Robot Café design guide</h1>
		<p>The look of the site in one place. Everything below can be changed without code:
			<a class="button button-primary" href="<?php echo esc_url( $edit ); ?>">Change the design</a>
			(opens a live preview; nothing changes for visitors until you press Publish).</p>

		<h2>Header, type and button</h2>
		<div class="stage">
			<div class="hdr"><?php echo robotcafe_robot_svg( 'rc-robot-mini', 22 ); // phpcs:ignore ?> ROBOT CAFÉ <span>Home &nbsp; Gallery &nbsp; Services &nbsp; Contact &nbsp; Community</span></div>
			<div class="type">
				<p class="h">We <em>❤️ Robots</em></p>
				<p class="b">Heading: <?php echo esc_html( $d( 'rc_head_font' ) ); ?>. Body: <?php echo esc_html( $d( 'rc_body_font' ) ); ?>.
					Headings arrive as an outline (shown on the right half above) and a laser pass fills them in.</p>
				<span class="btn">Ask about engraving</span>
			</div>
		</div>

		<h2>Laser cursor</h2>
		<p>Dot <span class="dot"></span> over links becomes <span class="reticle"></span> <span class="coords">X 0412 · Y 0233</span></p>
		<p>Scan line over a photo: <span class="tile"></span></p>

		<h2>Colours</h2>
		<div class="swatches">
			<?php
			foreach ( array( 'rc_accent', 'rc_spark', 'rc_ink', 'rc_paper', 'rc_dark', 'rc_grid_color' ) as $k ) {
				printf( '<div class="sw"><i style="background:%1$s"></i><b>%2$s</b> %1$s</div>', esc_attr( $d( $k ) ), esc_html( $set[ $k ][0] ) );
			}
			?>
		</div>

		<h2>All settings</h2>
		<table>
			<tr><th>Setting</th><th>Now</th><th>Default</th><th>Why</th></tr>
			<?php foreach ( $set as $key => $s ) : ?>
				<tr>
					<td><?php echo esc_html( $s[4] . ': ' . $s[0] ); ?></td>
					<td class="v"><?php echo esc_html( $fmt( $key, $d( $key ) ) ); ?></td>
					<td><?php echo esc_html( $fmt( $key, $s[2] ) ); ?></td>
					<td><?php echo esc_html( $s[5] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h2>Design choices</h2>
		<ul style="list-style:disc;padding-left:20px;max-width:760px">
			<li><b>Made by machines, with a sense of humour.</b> The laser cursor, engraved headings, blueprint grid and scan lines borrow from the tools the studio uses. The robot is the old site's mascot.</li>
			<li><b>Workshop materials.</b> A warm plywood-paper background; raspberry and orange come from the robot.</li>
			<li><b>Same addresses as the Strikingly site.</b> <code>/</code> and <code>/gallery</code>; the old menu links <code>/#2</code> and <code>/#4</code> still land on Services and Contact.</li>
			<li><b>Each part of the home page is its own page in Pages:</b> Home (top), Services (the intro above the tiles), About and Contact. The tiles are under Services in the left menu. Photos for the gallery go in the Gallery page.</li>
			<li><b>Motion is a bonus.</b> The cursor is mouse-only. Cursor, engraving and scan lines are off for visitors who set "reduce motion"; everything reads without them.</li>
			<li><b>Readable type.</b> Sans serif throughout.</li>
		</ul>
		<p>Developers: the same reference is in <code>DESIGN.md</code> in the GitHub repo. Settings live in <code>theme/robotcafe/inc/design.php</code>.</p>
	</div>
	<?php
}
