<?php
/**
 * Design settings: one list of options that drives the Customizer panel
 * (Appearance > Customize > GIANT EYE design), the CSS variables, the script settings
 * and the Design guide page (Appearance > Design guide).
 */

defined( 'ABSPATH' ) || exit;

/** Fonts that can be chosen. Name => Google Fonts weights. */
function gianteye_font_choices() {
	return array(
		'Space Grotesk'     => 'wght@400;500;700',
		'Inter'             => 'wght@400;500;700',
		'DM Sans'           => 'wght@400;500;700',
		'Manrope'           => 'wght@400;500;700',
		'IBM Plex Sans'     => 'wght@400;500;700',
		'Archivo'           => 'wght@400;500;700',
		'Playfair Display'  => 'wght@400;700',
	);
}

/**
 * Every design setting: key => [label, type, default, extra, section, why].
 * type: color | range | toggle | font. extra: [min, max, step, unit] for range.
 */
function gianteye_design_settings() {
	return array(
		'ge_accent'       => array( 'Accent colour', 'color', '#5f21ca', null, 'Colour', 'Header gradient, glow and the light line. Violet echoes the purple first seen behind the header and sits opposite the iris yellows.' ),
		'ge_drift'        => array( 'Colour drift while scrolling', 'range', 38, array( 0, 120, 1, '°' ), 'Colour', 'How far the accent turns around the colour wheel from the top of a page to the bottom (38° turns violet to blue).' ),
		'ge_bg'           => array( 'Page background', 'color', '#000000', null, 'Colour', 'Black, as on the Wix site: the artworks are light-based and read best on black.' ),
		'ge_glow2'        => array( 'Second glow colour', 'color', '#18b9cc', null, 'Light', 'The teal of the iris; glows top right.' ),
		'ge_glow'         => array( 'Glow brightness', 'range', 110, array( 0, 300, 5, '%' ), 'Light', 'Light from within: faint glows behind the page. 100% is barely visible; above 200% it starts to compete with the work.' ),
		'ge_glow_motion'  => array( 'Glow drifts and breathes', 'toggle', 1, null, 'Light', 'A 48-second drift, slow enough not to be noticed as movement.' ),
		'ge_mouse_glow'   => array( 'Glow follows the mouse', 'toggle', 1, null, 'Light', 'A soft light that trails the pointer far behind it.' ),
		'ge_radius'       => array( 'Corner roundness', 'range', 14, array( 0, 40, 1, 'px' ), 'Shape', 'Rounded corners mark images that open another page.' ),
		'ge_cursor'       => array( 'Custom cursor', 'toggle', 1, null, 'Motion', 'A dot that shows the negative of whatever is under it. Mouse only; off for visitors who ask for reduced motion.' ),
		'ge_cursor_size'  => array( 'Cursor size', 'range', 14, array( 6, 30, 1, 'px' ), 'Motion', 'Grows 4x over links and about 6x over image tiles.' ),
		'ge_wobble'       => array( 'Cursor wobble', 'range', 100, array( 0, 200, 10, '%' ), 'Motion', 'How much the dot stretches as it moves and bounces when it stops.' ),
		'ge_magnet'       => array( 'Magnetic pull', 'range', 100, array( 0, 200, 10, '%' ), 'Motion', 'How far menu items and tiles lean toward the cursor.' ),
		'ge_tap_ripple'   => array( 'Tap ripple', 'toggle', 1, null, 'Mobile', 'Touch screens: a negative circle blooms where you tap, the phone version of the cursor.' ),
		'ge_tile_focus'   => array( 'Tiles light up as you scroll', 'toggle', 1, null, 'Mobile', 'Touch screens: the tile in the middle of the screen glows in the accent colour and the background light glides toward it, since a phone has no hover.' ),
		'ge_head_font'    => array( 'Heading font', 'font', 'Space Grotesk', null, 'Type', 'Headings, the GIANT EYE logo and tile titles. Sans serif for readability.' ),
		'ge_body_font'    => array( 'Body font', 'font', 'Space Grotesk', null, 'Type', 'Running text, menu and captions.' ),
	);
}

function gianteye_design( $key ) {
	$all = gianteye_design_settings();
	return get_theme_mod( $key, $all[ $key ][2] );
}

/** #rrggbb -> [h (deg), s (%), l (%)] */
function gianteye_hex_hsl( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	list( $r, $g, $b ) = array_map( function ( $c ) {
		return hexdec( $c ) / 255;
	}, str_split( str_pad( $hex, 6, '0' ), 2 ) );
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$l   = ( $max + $min ) / 2;
	$h   = 0;
	$s   = 0;
	if ( $max !== $min ) {
		$d = $max - $min;
		$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
		if ( $max === $r ) {
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		} elseif ( $max === $g ) {
			$h = ( $b - $r ) / $d + 2;
		} else {
			$h = ( $r - $g ) / $d + 4;
		}
		$h *= 60;
	}
	return array( round( $h ), round( $s * 100 ), round( $l * 100 ) );
}

function gianteye_hex_rgb( $hex ) {
	$hex = str_pad( ltrim( (string) $hex, '#' ), 6, '0' );
	return implode( ' ', array_map( 'hexdec', str_split( $hex, 2 ) ) );
}

/** Google Fonts URL for the chosen fonts. */
function gianteye_fonts_url() {
	$choices = gianteye_font_choices();
	$fams    = array_unique( array( gianteye_design( 'ge_head_font' ), gianteye_design( 'ge_body_font' ) ) );
	$parts   = array();
	foreach ( $fams as $f ) {
		if ( isset( $choices[ $f ] ) ) {
			$parts[] = 'family=' . str_replace( ' ', '+', $f ) . ':' . $choices[ $f ];
		}
	}
	return 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap';
}

function gianteye_font_stack( $name ) {
	$serif = 'Playfair Display' === $name;
	return '"' . $name . '", ' . ( $serif ? 'Georgia, "Times New Roman", serif' : '"Helvetica Neue", Arial, sans-serif' );
}

/** CSS variables and script settings, printed early in <head>. */
add_action( 'wp_head', function () {
	list( $h, $s, $l ) = gianteye_hex_hsl( gianteye_design( 'ge_accent' ) );
	$l    = max( 22, min( 58, $l ) ); // keep white menu text readable on the header
	$vars = array(
		'--bg'        => sanitize_hex_color( gianteye_design( 'ge_bg' ) ) ?: '#000000',
		'--violet'    => $h,
		'--sat'       => $s . '%',
		'--lit'       => $l . '%',
		'--drift'     => (int) gianteye_design( 'ge_drift' ),
		'--glow'      => round( (int) gianteye_design( 'ge_glow' ) / 100, 2 ),
		'--glow2-rgb' => gianteye_hex_rgb( gianteye_design( 'ge_glow2' ) ),
		'--radius'    => (int) gianteye_design( 'ge_radius' ) . 'px',
		'--head'      => gianteye_font_stack( gianteye_design( 'ge_head_font' ) ),
		'--sans'      => gianteye_font_stack( gianteye_design( 'ge_body_font' ) ),
	);
	$css = '';
	foreach ( $vars as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	$classes = array();
	if ( ! gianteye_design( 'ge_glow_motion' ) ) {
		$classes[] = 'ge-still';
	}
	$cfg = array(
		'cursor'     => (bool) gianteye_design( 'ge_cursor' ),
		'cursorSize' => (int) gianteye_design( 'ge_cursor_size' ),
		'wobble'     => (int) gianteye_design( 'ge_wobble' ) / 100,
		'magnet'     => (int) gianteye_design( 'ge_magnet' ) / 100,
		'mouseGlow'  => (bool) gianteye_design( 'ge_mouse_glow' ),
		'tapRipple'  => (bool) gianteye_design( 'ge_tap_ripple' ),
		'tileFocus'  => (bool) gianteye_design( 'ge_tile_focus' ),
	);
	// Values are numbers, sanitized colours and font names from a fixed list; strip <> anyway.
	echo '<style id="gianteye-design">:root{' . str_replace( array( '<', '>' ), '', $css ) . "}</style>\n";
	echo '<script>window.GE=' . wp_json_encode( $cfg ) . ';' . ( $classes ? 'document.documentElement.classList.add(' . wp_json_encode( implode( ' ', $classes ) ) . ');' : '' ) . "</script>\n";
}, 20 ); // after the theme stylesheet, so these values win

/** Customizer panel. */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'gianteye_design', array(
		'title'       => 'GIANT EYE design',
		'priority'    => 25,
		'description' => 'Colours, light, shape, motion and fonts. Changes show in the preview; nothing is live until you press Publish. See Appearance > Design guide for what each choice does and its default.',
	) );
	$fonts = array_keys( gianteye_font_choices() );
	foreach ( gianteye_design_settings() as $key => $d ) {
		list( $label, $type, $default, $extra, $group, $why ) = $d;
		$sanitize = array(
			'color'  => 'sanitize_hex_color',
			'range'  => 'absint',
			'toggle' => function ( $v ) {
				return $v ? 1 : 0;
			},
			'font'   => function ( $v ) use ( $fonts ) {
				return in_array( $v, $fonts, true ) ? $v : 'Space Grotesk';
			},
		);
		$wp_customize->add_setting( $key, array(
			'default'           => $default,
			'sanitize_callback' => $sanitize[ $type ],
			'transport'         => 'refresh',
		) );
		$args = array(
			'label'       => $group . ': ' . $label,
			'section'     => 'gianteye_design',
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
		} else {
			$wp_customize->add_control( $key, $args + array( 'type' => 'select', 'choices' => array_combine( $fonts, $fonts ) ) );
		}
	}
} );

/** Appearance > Design guide: the current design at a glance, with a link to change it. */
add_action( 'admin_menu', function () {
	add_theme_page( 'Design guide', 'Design guide', 'edit_theme_options', 'gianteye-design', 'gianteye_design_guide' );
} );

function gianteye_design_guide() {
	$set   = gianteye_design_settings();
	$edit  = admin_url( 'customize.php?autofocus[section]=gianteye_design' );
	list( $h, $s, $l ) = gianteye_hex_hsl( gianteye_design( 'ge_accent' ) );
	$l     = max( 22, min( 58, $l ) );
	$drift = (int) gianteye_design( 'ge_drift' );
	$head  = gianteye_design( 'ge_head_font' );
	$body  = gianteye_design( 'ge_body_font' );
	$bg    = gianteye_design( 'ge_bg' );
	$fmt   = function ( $key, $v ) use ( $set ) {
		$d = $set[ $key ];
		if ( 'toggle' === $d[1] ) {
			return $v ? 'On' : 'Off';
		}
		if ( 'range' === $d[1] ) {
			return $v . $d[3][3];
		}
		return $v;
	};
	?>
	<link rel="stylesheet" href="<?php echo esc_url( gianteye_fonts_url() ); ?>">
	<style>
		.ge-guide { max-width: 980px; }
		.ge-guide h2 { margin-top: 36px; }
		.ge-guide .swatches { display: flex; flex-wrap: wrap; gap: 16px; }
		.ge-guide .sw { width: 150px; font-size: 12px; }
		.ge-guide .sw i { display: block; height: 72px; border-radius: 10px; border: 1px solid #ccc; margin-bottom: 6px; }
		.ge-guide .stage { background: <?php echo esc_attr( $bg ); ?>; color: #fff; border-radius: 12px; overflow: hidden; }
		.ge-guide .hdr { display: flex; justify-content: space-between; padding: 18px 24px; font-family: "<?php echo esc_attr( $head ); ?>"; letter-spacing: .16em; font-weight: 700;
			background: linear-gradient(90deg, hsl(<?php echo (int) $h; ?> <?php echo (int) $s; ?>% <?php echo (int) $l; ?>% / .96), hsl(<?php echo (int) $h; ?> <?php echo (int) $s; ?>% <?php echo (int) $l - 6; ?>% / .6) 38%, transparent); }
		.ge-guide .hdr.end { background: linear-gradient(90deg, hsl(<?php echo (int) ( $h - $drift ); ?> <?php echo (int) $s; ?>% <?php echo (int) $l; ?>% / .96), hsl(<?php echo (int) ( $h - $drift ); ?> <?php echo (int) $s; ?>% <?php echo (int) $l - 6; ?>% / .75) 38%, transparent); }
		.ge-guide .hdr span { font-family: "<?php echo esc_attr( $body ); ?>"; font-weight: 400; letter-spacing: .04em; font-size: 13px; }
		.ge-guide .type { padding: 28px 24px; }
		.ge-guide .type .h { font-family: "<?php echo esc_attr( $head ); ?>"; font-size: 40px; font-weight: 500; margin: 0 0 12px; }
		.ge-guide .type .b { font-family: "<?php echo esc_attr( $body ); ?>"; font-size: 15px; line-height: 1.55; max-width: 560px; margin: 0; }
		.ge-guide .tile { width: 160px; height: 160px; border-radius: <?php echo (int) gianteye_design( 'ge_radius' ); ?>px; background: linear-gradient(135deg, #2b5876, #4e4376); display: inline-flex; align-items: center; justify-content: center; color: #fff; font-family: "<?php echo esc_attr( $head ); ?>"; }
		.ge-guide table { border-collapse: collapse; width: 100%; background: #fff; }
		.ge-guide th, .ge-guide td { text-align: left; vertical-align: top; padding: 8px 10px; border-bottom: 1px solid #e2e2e2; }
		.ge-guide td.v { white-space: nowrap; font-weight: 600; }
	</style>
	<div class="wrap ge-guide">
		<h1>GIANT EYE design guide</h1>
		<p>The look of the site in one place. Everything below can be changed without code:
			<a class="button button-primary" href="<?php echo esc_url( $edit ); ?>">Change the design</a>
			(opens a live preview; nothing changes for visitors until you press Publish).</p>

		<h2>Header and type</h2>
		<div class="stage">
			<div class="hdr">GIANT EYE <span>Work &nbsp; About &nbsp; CV &nbsp; Blog</span></div>
			<div class="type">
				<p class="h">Installations</p>
				<p class="b">Heading: <?php echo esc_html( $head ); ?>. Body: <?php echo esc_html( $body ); ?>.
					Light-based sculptural works designed to house and support complex, time-based digital constructions.</p>
			</div>
			<div class="hdr end">Bottom of a page <span>the accent has drifted <?php echo (int) $drift; ?>°</span></div>
		</div>

		<h2>Colours</h2>
		<div class="swatches">
			<div class="sw"><i style="background:<?php echo esc_attr( gianteye_design( 'ge_accent' ) ); ?>"></i><b>Accent</b> <?php echo esc_html( gianteye_design( 'ge_accent' ) ); ?><br>header, glow, light line</div>
			<div class="sw"><i style="background:hsl(<?php echo (int) ( $h - $drift ); ?> <?php echo (int) $s; ?>% <?php echo (int) $l; ?>%)"></i><b>Accent at page end</b><br>after <?php echo (int) $drift; ?>° drift</div>
			<div class="sw"><i style="background:<?php echo esc_attr( gianteye_design( 'ge_glow2' ) ); ?>"></i><b>Second glow</b> <?php echo esc_html( gianteye_design( 'ge_glow2' ) ); ?></div>
			<div class="sw"><i style="background:hsl(45 90% 55%)"></i><b>Third glow</b> amber, fixed, very faint</div>
			<div class="sw"><i style="background:<?php echo esc_attr( $bg ); ?>"></i><b>Background</b> <?php echo esc_html( $bg ); ?></div>
			<div class="sw"><i style="background:#fff"></i><b>Text</b> #ffffff</div>
			<div class="sw"><i style="background:#b5b5b5"></i><b>Muted text</b> #b5b5b5<br>dates, footer</div>
		</div>

		<h2>Shape</h2>
		<p><span class="tile">Link tile</span> &nbsp; Corner roundness <?php echo (int) gianteye_design( 'ge_radius' ); ?>px on every image that opens another page.</p>

		<h2>All settings</h2>
		<table>
			<tr><th>Setting</th><th>Now</th><th>Default</th><th>Why</th></tr>
			<?php foreach ( $set as $key => $d ) : ?>
				<tr>
					<td><?php echo esc_html( $d[4] . ': ' . $d[0] ); ?></td>
					<td class="v"><?php echo esc_html( $fmt( $key, gianteye_design( $key ) ) ); ?></td>
					<td><?php echo esc_html( $fmt( $key, $d[2] ) ); ?></td>
					<td><?php echo esc_html( $d[5] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h2>Design choices</h2>
		<ul style="list-style:disc;padding-left:20px;max-width:760px">
			<li><b>Image first.</b> Black page, little chrome, large images; text steps back.</li>
			<li><b>Same structure and addresses as the Wix site.</b> Work &gt; collections &gt; artworks; old links still work.</li>
			<li><b>Light from within.</b> The background glows faintly, like the light-based work. Keep it subtle.</li>
			<li><b>Motion is a reward, not a requirement.</b> Cursor, wobble, fade-ins and drifting glow are all off for visitors who set "reduce motion", and the cursor is mouse-only.</li>
			<li><b>Readable type.</b> One sans-serif family; serifs were hard to read on black.</li>
			<li><b>Rounded corners mean "click me".</b> Only linked images are rounded; images inside an artwork page stay square.</li>
		</ul>
		<p>Developers: the same reference is in <code>DESIGN.md</code> in the GitHub repo. The settings live in <code>theme/gianteye/inc/design.php</code>.</p>
	</div>
	<?php
}
