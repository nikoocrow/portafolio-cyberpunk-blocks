<?php
/**
 * recent-projects/render.php
 *
 * Server-side render for nikocrow/recent-projects.
 * Variables available: $attributes, $content, $block.
 */

$heading      = esc_html( $attributes['heading']     ?? 'Recent Projects' );
$sub          = esc_html( $attributes['subLabel']    ?? 'Selected work' );
$page_size    = (int)    ( $attributes['limit']      ?? 4 ); // visible cards per batch
$taxonomy     = sanitize_key( $attributes['taxonomy']    ?? '' );
$show_all     = (bool)   ( $attributes['showViewAll'] ?? false );
$view_all_url = esc_url( $attributes['viewAllUrl']  ?? '' );

$query_args = [
	'post_type'      => 'nk_project',
	'posts_per_page' => -1,           // fetch ALL — JS paginates client-side
	'orderby'        => [ 'menu_order' => 'ASC', 'date' => 'DESC' ],
	'post_status'    => 'publish',
];

if ( $taxonomy ) {
	$query_args['tax_query'] = [ [
		'taxonomy' => 'nk_project_type',
		'field'    => 'slug',
		'terms'    => $taxonomy,
	] ];
}

$query     = new WP_Query( $query_args );
$total     = (int) $query->found_posts;
$card_idx  = 0;   // zero-based card index (for hidden/visible logic)
$display_n = 1;   // 1-based project number display counter
?>

<section class="nk-recent-projects"
	data-page-size="<?php echo esc_attr( $page_size ); ?>"
	data-total="<?php echo esc_attr( $total ); ?>">

	<header class="nk-section-header">
		<span class="nk-label">// section_03 — projects</span>
		<h2><?php echo $heading; ?></h2>
		<div class="nk-section-header__line">
			<span><?php echo $sub; ?></span>
		</div>
	</header>

	<?php if ( $query->have_posts() ) : ?>
		<div class="nk-projects-grid">
			<?php while ( $query->have_posts() ) : $query->the_post(); ?>
				<?php
				$num      = get_post_meta( get_the_ID(), 'nk_project_number', true )
				            ?: str_pad( $display_n, 2, '0', STR_PAD_LEFT );
				$tag      = get_post_meta( get_the_ID(), 'nk_project_tag',    true );
				$url      = get_post_meta( get_the_ID(), 'nk_project_url',    true );
				$icon_svg = get_post_meta( get_the_ID(), 'nk_project_icon',   true );
				$excerpt  = get_the_excerpt();
				$permalink = get_permalink();

				// Feature image
				$thumb_url = get_the_post_thumbnail_url( get_the_ID(), 'medium_large' );

				// Tech stack icons — comma-separated devicon class names
				// e.g. "devicon-react-original,devicon-wordpress-plain,devicon-javascript-plain"
				$tech_raw   = get_post_meta( get_the_ID(), 'nk_project_tech', true );
				$tech_icons = $tech_raw
					? array_filter( array_map( 'trim', explode( ',', $tech_raw ) ) )
					: [];
				?>
				<?php $hidden_cls = $card_idx >= $page_size ? ' nk-project-card--hidden' : ''; ?>
				<article class="nk-project-card<?php echo $thumb_url ? ' has-thumb' : ''; ?><?php echo $hidden_cls; ?>" data-num="<?php echo esc_attr( $num ); ?>">

					<?php if ( $thumb_url ) : ?>
						<div class="nk-project-card__thumb">
							<img
								src="<?php echo esc_url( $thumb_url ); ?>"
								alt="<?php the_title_attribute(); ?>"
								loading="lazy"
							>
						</div>
					<?php endif; ?>

					<div class="nk-project-card__body">

						<?php if ( $icon_svg ) : ?>
							<div class="nk-project-card__icon">
								<?php echo wp_kses_post( $icon_svg ); ?>
							</div>
						<?php endif; ?>

						<h3><?php the_title(); ?></h3>

						<?php if ( $excerpt ) : ?>
							<p><?php echo wp_kses_post( $excerpt ); ?></p>
						<?php endif; ?>

						<?php if ( $tag ) : ?>
							<span class="nk-project-card__tag"><?php echo esc_html( $tag ); ?></span>
						<?php endif; ?>

					</div><!-- /.nk-project-card__body -->

					<div class="nk-project-card__footer">

						<?php if ( ! empty( $tech_icons ) ) : ?>
							<div class="nk-project-card__stack" aria-label="<?php esc_attr_e( 'Tech stack', 'nikocrow-blocks' ); ?>">
								<?php foreach ( $tech_icons as $icon_class ) : ?>
									<i class="<?php echo esc_attr( $icon_class ); ?>" title="<?php echo esc_attr( ucwords( str_replace( [ 'devicon-', '-plain', '-original', '-colored' ], [ '', '', '', '' ], $icon_class ) ) ); ?>"></i>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<div class="nk-project-card__stack"></div>
						<?php endif; ?>

						<a class="nk-project-card__details"
						   href="<?php echo esc_url( $permalink ); ?>">
							<?php esc_html_e( 'View details →', 'nikocrow-blocks' ); ?>
						</a>

					</div><!-- /.nk-project-card__footer -->

				</article>
				<?php $card_idx++; $display_n++; ?>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		</div>

		<?php if ( $total > $page_size ) : ?>
			<div class="nk-projects-see-more-wrap">

				<button class="nk-projects-see-more" type="button" aria-live="polite">
					<span class="nk-projects-see-more__label">
						<?php esc_html_e( 'See more projects', 'nikocrow-blocks' ); ?>
					</span>
					<span class="nk-projects-see-more__count">
						( +<?php echo esc_html( $total - $page_size ); ?> more )
					</span>
				</button>

				<?php if ( $show_all && $view_all_url ) : ?>
					<a class="nk-recent-projects__view-all"
					   href="<?php echo $view_all_url; ?>">
						<?php esc_html_e( 'View all projects →', 'nikocrow-blocks' ); ?>
					</a>
				<?php endif; ?>

			</div>
		<?php elseif ( $show_all && $view_all_url ) : ?>
			<div class="nk-recent-projects__footer">
				<a class="nk-recent-projects__view-all" href="<?php echo $view_all_url; ?>">
					<?php esc_html_e( 'View all projects →', 'nikocrow-blocks' ); ?>
				</a>
			</div>
		<?php endif; ?>

	<?php else : ?>
		<p class="nk-recent-projects__empty">
			<?php esc_html_e( 'No projects found. Add some via Projects → Add New.', 'nikocrow-blocks' ); ?>
		</p>
	<?php endif; ?>

</section>
