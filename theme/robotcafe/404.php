<?php
get_header();
?>
<div class="section page-layout not-found"><div class="wrap">
	<?php echo robotcafe_robot_svg( 'rc-robot', 96 ); // phpcs:ignore ?>
	<h1 class="page-title">Page not found</h1>
	<p>Our robots looked everywhere. Try the <a href="<?php echo esc_url( home_url( '/' ) ); ?>">home page</a> or the <a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>">gallery</a>.</p>
</div></div>
<?php
get_footer();
