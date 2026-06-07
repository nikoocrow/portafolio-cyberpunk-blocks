<?php
/**
 * blender-cards/render.php
 *
 * Server-side render for nikocrow/blender-cards.
 * Variables available: $attributes, $content, $block.
 */

$heading = esc_html( $attributes['heading']  ?? '3D & Motion Work' );
$sub     = esc_html( $attributes['subLabel'] ?? 'Blender & motion design projects' );
$columns = max( 1, min( 6, (int) ( $attributes['columns'] ?? 3 ) ) );
$cards   = is_array( $attributes['cards'] ?? null ) ? $attributes['cards'] : [];

/**
 * Extract an 11-char YouTube video ID from any common URL format.
 * Defined as a closure to avoid redeclaration if block appears twice.
 */
$get_yt_id = static function ( string $url ): string {
	if ( preg_match(
		'~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#&]*&)*v=|embed/|shorts/))([A-Za-z0-9_\-]{11})~',
		$url,
		$m
	) ) {
		return $m[1];
	}
	return '';
};

if ( empty( $cards ) ) : ?>
<section class="nk-blender-cards">
	<div class="nk-dev-stack__glow" aria-hidden="true"></div>
	<header class="nk-section-header">
		<span class="nk-label">// section — blender_work</span>
		<h2><?php echo $heading; ?></h2>
	</header>
	<p class="nk-blender-cards__empty">
		<?php esc_html_e( 'No cards yet — add some in the editor.', 'nikocrow-blocks' ); ?>
	</p>
</section>
<?php return; endif; ?>

<section class="nk-blender-cards">

	<div class="nk-dev-stack__glow" aria-hidden="true"></div>

	<header class="nk-section-header">
		<span class="nk-label">// section — blender_work</span>
		<h2><?php echo $heading; ?></h2>
		<div class="nk-section-header__line">
			<span><?php echo $sub; ?></span>
		</div>
	</header>

	<div class="nk-blender-grid" style="--nk-bc-cols:<?php echo $columns; ?>">
		<?php foreach ( $cards as $card ) :
			$title      = esc_html( $card['title']          ?? '' );
			$desc       = esc_html( $card['description']    ?? '' );
			$tag        = esc_html( $card['tag']             ?? '' );
			$media_type = sanitize_key( $card['mediaType']  ?? 'video' );
			$media_url  = esc_url( $card['mediaUrl']        ?? '' );
			$opacity    = max( 0, min( 100, (int) ( $card['overlayOpacity'] ?? 50 ) ) );
			$link       = esc_url( $card['link']            ?? '' );
			$overlay    = number_format( $opacity / 100, 2 );
		?>
		<article class="nk-blender-card">

			<!-- ── Media background ───────────────────── -->
			<div class="nk-blender-card__media">

				<?php if ( 'video' === $media_type && $media_url ) : ?>
					<video class="nk-blender-card__video"
					       src="<?php echo $media_url; ?>"
					       autoplay muted loop playsinline preload="none">
					</video>

				<?php elseif ( 'youtube' === $media_type && $media_url ) :
					$yt = $get_yt_id( $media_url );
					if ( $yt ) : ?>
						<iframe class="nk-blender-card__yt"
						        src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $yt ); ?>?autoplay=1&mute=1&loop=1&playlist=<?php echo esc_attr( $yt ); ?>&controls=0&modestbranding=1&playsinline=1&rel=0&showinfo=0"
						        frameborder="0"
						        allow="autoplay; encrypted-media"
						        allowfullscreen
						        loading="lazy"
						        title="<?php echo $title ?: 'Background video'; ?>">
						</iframe>
					<?php endif; ?>

				<?php elseif ( 'gif' === $media_type && $media_url ) : ?>
					<img class="nk-blender-card__gif"
					     src="<?php echo $media_url; ?>"
					     alt="<?php echo $title; ?>"
					     loading="lazy">
				<?php endif; ?>

				<!-- dark overlay -->
				<div class="nk-blender-card__overlay"
				     style="--nk-bc-overlay:<?php echo $overlay; ?>">
				</div>
			</div><!-- /.nk-blender-card__media -->

			<!-- ── Text content ───────────────────────── -->
			<div class="nk-blender-card__content">

				<?php if ( $tag ) : ?>
					<span class="nk-blender-card__tag"><?php echo $tag; ?></span>
				<?php endif; ?>

				<?php if ( $title ) : ?>
					<h3 class="nk-blender-card__title"><?php echo $title; ?></h3>
				<?php endif; ?>

				<?php if ( $desc ) : ?>
					<p class="nk-blender-card__desc"><?php echo $desc; ?></p>
				<?php endif; ?>

				<?php if ( $link ) : ?>
					<span class="nk-blender-card__cta" aria-hidden="true">
						<?php esc_html_e( 'View project →', 'nikocrow-blocks' ); ?>
					</span>
				<?php endif; ?>
			</div><!-- /.nk-blender-card__content -->

			<!-- stretched link covers entire card -->
			<?php if ( $link ) : ?>
				<a class="nk-blender-card__link"
				   href="<?php echo $link; ?>"
				   target="_blank"
				   rel="noopener noreferrer"
				   aria-label="<?php echo $title ? esc_attr( $title ) : esc_attr__( 'View project', 'nikocrow-blocks' ); ?>">
				</a>
			<?php endif; ?>

			<!-- cyberpunk corner -->
			<div class="nk-blender-card__corner" aria-hidden="true"></div>

		</article>
		<?php endforeach; ?>
	</div><!-- /.nk-blender-grid -->

</section>
