<?php
/**
 * Home: one long page built from four pages, each edited on its own in Pages:
 *   Home     -> the top (hero). Its featured image is the background photo.
 *   Services -> the intro above the service tiles. Tiles: Services in the left admin menu.
 *   Ideas    -> "who it's for": a heading, then one list per kind of customer (styled as cards).
 *   About    -> the about section. Its featured image shows beside the text.
 *   Contact  -> the quote section ([robotcafe_quote] places the form). Map: Customizer.
 * The empty spans with ids 2 and 4 keep the old Strikingly links /#2 and /#4 working.
 */
get_header();

$home     = 'page' === get_option( 'show_on_front' ) ? get_post( (int) get_option( 'page_on_front' ) ) : null;
$services = robotcafe_page( 'services' );
$ideas    = robotcafe_page( 'ideas' );
$about    = robotcafe_page( 'about' );
$contact  = robotcafe_page( 'contact' );
$hero_img = $home ? (int) get_post_thumbnail_id( $home ) : 0;
?>
<section class="hero<?php echo $hero_img ? ' has-photo' : ''; ?>" id="home">
	<?php if ( $hero_img ) : ?>
		<?php echo wp_get_attachment_image( $hero_img, 'full', false, array( 'class' => 'hero-photo', 'alt' => '', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ); ?>
	<?php endif; ?>
	<div class="wrap hero-inner">
		<div class="hero-panel entry-content">
			<p class="hero-kicker"><?php bloginfo( 'name' ); ?></p>
			<?php echo $home ? robotcafe_page_content( $home ) : '<h1>' . esc_html( get_bloginfo( 'name' ) ) . '</h1>'; // phpcs:ignore ?>
		</div>
	</div>
</section>

<section class="section services" id="services" aria-label="Services">
	<span id="2" class="old-anchor"></span>
	<div class="wrap">
		<div class="section-head">
			<?php echo robotcafe_robot_svg( 'rc-robot', 76 ); // phpcs:ignore ?>
			<div class="entry-content"><?php echo robotcafe_page_content( $services ); // phpcs:ignore ?></div>
		</div>
		<div class="services-grid">
			<?php foreach ( robotcafe_services() as $s ) : ?>
				<article class="service-card">
					<?php if ( has_post_thumbnail( $s ) ) : ?>
						<div class="scan"><?php echo get_the_post_thumbnail( $s, 'rc-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?></div>
					<?php endif; ?>
					<h3><?php echo esc_html( get_the_title( $s ) ); ?></h3>
					<div class="service-text"><?php echo apply_filters( 'the_content', $s->post_content ); // phpcs:ignore ?></div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php if ( $ideas ) : ?>
<section class="section ideas" id="ideas" aria-label="Ideas">
	<div class="wrap entry-content"><?php echo robotcafe_page_content( $ideas ); // phpcs:ignore ?></div>
</section>
<?php endif; ?>

<?php if ( $about ) : ?>
<section class="section about" id="about" aria-label="About">
	<div class="wrap about-grid">
		<div class="entry-content about-text"><?php echo robotcafe_page_content( $about ); // phpcs:ignore ?></div>
		<?php if ( has_post_thumbnail( $about ) ) : ?>
			<div class="about-photo scan"><?php echo get_the_post_thumbnail( $about, 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?></div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<section class="section contact" id="contact" aria-label="Request a quote">
	<span id="4" class="old-anchor"></span>
	<div class="wrap contact-grid<?php echo robotcafe_design( 'rc_map' ) ? ' has-map' : ''; ?>">
		<div class="entry-content">
			<?php echo $contact ? robotcafe_page_content( $contact ) : do_shortcode( '[robotcafe_quote]' ); // phpcs:ignore ?>
		</div>
		<?php echo robotcafe_map(); // phpcs:ignore ?>
	</div>
</section>
<?php
get_footer();
