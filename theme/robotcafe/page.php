<?php
/**
 * Pages (Gallery and any new page).
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'section page-layout' ); ?>>
		<div class="wrap">
			<h1 class="page-title rc-engrave-h"><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
