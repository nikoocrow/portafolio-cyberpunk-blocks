<?php
/**
 * developer-stack/render.php
 *
 * Server-side render for nikocrow/developer-stack.
 * Variables available: $attributes, $content, $block.
 */

$heading  = esc_html( $attributes['heading']  ?? 'WordPress Developer Stack' );
$sub      = esc_html( $attributes['subLabel'] ?? 'Technologies I use every day' );
$columns  = (int) ( $attributes['columns']    ?? 7 );
$limit    = (int) ( $attributes['limit']      ?? 0 );

$query = new WP_Query( [
	'post_type'      => 'nk_stack_item',
	'posts_per_page' => $limit > 0 ? $limit : -1,
	'orderby'        => 'menu_order',
	'order'          => 'ASC',
	'post_status'    => 'publish',
] );

$grid_style = sprintf( '--nk-stack-cols: %d;', $columns );
?>

<section class="nk-dev-stack">

	<!-- Decorative background glow -->
	<div class="nk-dev-stack__glow" aria-hidden="true"></div>

	<header class="nk-section-header">
		<span class="nk-label">// section_02 — stack</span>
		<h2><?php echo $heading; ?></h2>
		<div class="nk-section-header__line">
			<span><?php echo $sub; ?></span>
		</div>
	</header>

	<?php if ( $query->have_posts() ) : ?>
		<div class="nk-stack-grid" style="<?php echo esc_attr( $grid_style ); ?>">
			<?php while ( $query->have_posts() ) : $query->the_post(); ?>
				<?php
				$icon_type  = get_post_meta( get_the_ID(), 'nk_icon_type',  true ) ?: 'devicon';
				$icon_class = get_post_meta( get_the_ID(), 'nk_icon_class', true );
				$icon_svg   = get_post_meta( get_the_ID(), 'nk_icon_svg',   true );
				$icon_color = get_post_meta( get_the_ID(), 'nk_icon_color', true ) ?: '#ffffff';
				?>
				<div class="nk-skill-card">
					<div class="nk-skill-card__icon" style="color: <?php echo esc_attr( $icon_color ); ?>">
						<?php if ( $icon_type === 'svg' && $icon_svg ) : ?>
							<?php
							echo wp_kses( $icon_svg, [
								'svg'    => [
									'viewbox' => true,
									'width'   => true,
									'height'  => true,
									'fill'    => true,
									'xmlns'   => true,
									'aria-hidden' => true,
								],
								'circle' => [
									'cx'           => true,
									'cy'           => true,
									'r'            => true,
									'stroke'       => true,
									'stroke-width' => true,
									'fill'         => true,
									'opacity'      => true,
									'stroke-dasharray' => true,
								],
								'path'   => [
									'd'                => true,
									'stroke'           => true,
									'stroke-width'     => true,
									'stroke-linecap'   => true,
									'stroke-linejoin'  => true,
									'fill'             => true,
									'opacity'          => true,
								],
								'rect'   => [
									'x'            => true,
									'y'            => true,
									'width'        => true,
									'height'       => true,
									'rx'           => true,
									'stroke'       => true,
									'stroke-width' => true,
									'fill'         => true,
									'opacity'      => true,
								],
							] );
							?>
						<?php elseif ( $icon_class ) : ?>
							<i class="<?php echo esc_attr( $icon_class ); ?>"></i>
						<?php endif; ?>
					</div>
					<span class="nk-skill-card__name"><?php the_title(); ?></span>
					<div class="nk-skill-card__corner" aria-hidden="true"></div>
				</div>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p class="nk-dev-stack__empty">
			<?php esc_html_e( 'No stack items found. Add some via Stack Items → Add New.', 'nikocrow-blocks' ); ?>
		</p>
	<?php endif; ?>

</section>
