<?php
/**
 * pricing-plans/render.php
 *
 * Server-side render for nikocrow/pricing-plans.
 * Variables: $attributes, $content, $block.
 */

$eyebrow = esc_html( $attributes['eyebrow'] ?? '// SERVICIOS_' );
$heading = esc_html( $attributes['heading'] ?? 'TARIFAS & SERVICIOS' );
$subtext = esc_html( $attributes['subtext'] ?? '' );
$plans   = is_array( $attributes['plans'] ?? null ) ? $attributes['plans'] : [];
?>
<section class="nk-pricing alignfull">

	<div class="nk-pricing__glow" aria-hidden="true"></div>
	<div class="nk-pricing__scanlines" aria-hidden="true"></div>

	<header class="nk-pricing__header">
		<span class="nk-pricing__eyebrow"><?php echo $eyebrow; ?></span>
		<h2 class="nk-pricing__heading"><?php echo $heading; ?></h2>
		<?php if ( $subtext ) : ?>
			<p class="nk-pricing__subtext"><?php echo $subtext; ?></p>
		<?php endif; ?>
		<div class="nk-pricing__header-line" aria-hidden="true"></div>
	</header>

	<?php if ( empty( $plans ) ) : ?>
		<p class="nk-pricing__empty">// No plans configured — edit in Gutenberg.</p>
	<?php else : ?>

	<div class="nk-pricing__grid">
		<?php foreach ( $plans as $plan ) :
			$name       = esc_html( $plan['name']        ?? '' );
			$price      = esc_html( $plan['price']       ?? '0' );
			$price_note = esc_html( $plan['priceNote']   ?? 'desde' );
			$period     = esc_html( $plan['pricePeriod'] ?? '' );
			$desc       = esc_html( $plan['description'] ?? '' );
			$badge      = esc_html( $plan['badge']       ?? '' );
			$featured   = ! empty( $plan['featured'] );
			$btn_label  = esc_html( $plan['buttonLabel'] ?? 'Contratar' );
			$btn_url    = $plan['buttonUrl']    ?? '#';
			$accent     = esc_attr( $plan['accentColor'] ?? '#00ffc8' );

			// Build Telegram URL from telegramParam or fallback name mapping
			$tg_param = $plan['telegramParam'] ?? '';
			if ( ! $tg_param ) {
				$name_map = [
					'WP Maintenance'   => 'maintenance',
					'Web Development'  => 'webdev',
					'AI & Automation'  => 'automation',
				];
				$tg_param = $name_map[ $plan['name'] ?? '' ] ?? '';
			}
			if ( $tg_param ) {
				$bot_username = get_option( 'nktb_bot_username', '' );
				if ( $bot_username ) {
					$btn_url = 'https://t.me/' . $bot_username . '?start=' . $tg_param;
				}
			}

			$btn_url    = esc_url( $btn_url );
			$btn_external = str_starts_with( $btn_url, 'https://' ) || str_starts_with( $btn_url, 'http://' );
			$features   = array_values( array_filter(
				array_map( 'trim', explode( ',', $plan['features'] ?? '' ) )
			) );

			$card_classes = 'nk-pricing__card';
			if ( $featured ) $card_classes .= ' nk-pricing__card--featured';
		?>
		<article
			class="<?php echo $card_classes; ?>"
			style="--pp-accent:<?php echo $accent; ?>"
		>
			<div class="nk-pricing__card-body">

				<?php if ( $badge ) : ?>
					<span class="nk-pricing__badge"><?php echo $badge; ?></span>
				<?php endif; ?>

				<h3 class="nk-pricing__plan-name"><?php echo $name; ?></h3>

				<div class="nk-pricing__price-block">
					<span class="nk-pricing__price-note"><?php echo $price_note; ?></span>
					<div class="nk-pricing__price-row">
						<span class="nk-pricing__currency">$</span>
						<span class="nk-pricing__amount"><?php echo $price; ?></span>
						<?php if ( $period ) : ?>
							<span class="nk-pricing__period"><?php echo $period; ?></span>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $desc ) : ?>
					<p class="nk-pricing__desc"><?php echo $desc; ?></p>
				<?php endif; ?>

				<?php if ( $features ) : ?>
					<ul class="nk-pricing__features" role="list">
						<?php foreach ( $features as $feature ) : ?>
							<li class="nk-pricing__feature">
								<span class="nk-pricing__feature-bullet" aria-hidden="true">▸</span>
								<span><?php echo esc_html( $feature ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<a
					class="nk-pricing__btn<?php echo $featured ? ' nk-pricing__btn--solid' : ''; ?>"
					href="<?php echo $btn_url; ?>"
					<?php if ( $btn_external ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
				>
					<span><?php echo $btn_label; ?></span>
					<span class="nk-pricing__btn-arrow" aria-hidden="true">→</span>
				</a>

			</div><!-- /.nk-pricing__card-body -->

			<?php if ( $featured ) : ?>
				<div class="nk-pricing__featured-glow" aria-hidden="true"></div>
			<?php endif; ?>

			<div class="nk-pricing__corner" aria-hidden="true"></div>
		</article>
		<?php endforeach; ?>
	</div><!-- /.nk-pricing__grid -->

	<?php endif; ?>

</section>
