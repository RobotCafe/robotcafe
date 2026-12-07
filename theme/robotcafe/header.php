<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header" id="top">
	<div class="wrap bar">
		<a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo robotcafe_robot_svg( 'rc-robot-mini', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?><span><?php bloginfo( 'name' ); ?></span></a>
		<button class="nav-toggle" aria-expanded="false" aria-controls="main-nav"><span class="nav-toggle-label">Menu</span><i aria-hidden="true"></i></button>
		<nav class="main-nav" id="main-nav" aria-label="Main">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 1,
				'fallback_cb'    => 'robotcafe_fallback_menu',
			) );
			?>
		</nav>
	</div>
	<div class="laser-line" aria-hidden="true"></div>
</header>
<main id="main">
