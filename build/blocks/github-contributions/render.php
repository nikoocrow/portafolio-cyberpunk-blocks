<?php
/**
 * github-contributions/render.php
 *
 * Server-side render for nikocrow/github-contributions.
 * Variables available: $attributes, $content, $block.
 *
 * Data source: https://github-contributions-api.jogruber.de/v4/{username}?y=last
 * Levels: 0 = none, 1 = low, 2 = medium, 3 = high, 4 = max
 * Caches: 6 h on success, 5 min on error.
 */

$username  = sanitize_text_field( $attributes['username']  ?? 'nikoocrow' );
$heading   = esc_html( $attributes['heading']   ?? 'Code Activity' );
$sub_label = esc_html( $attributes['subLabel']  ?? 'github contributions' );

if ( ! $username ) {
	echo '<p class="nk-gh-contributions--empty">Set a GitHub username in the block settings sidebar.</p>';
	return;
}

// ── Fetch contribution data (cached) ────────────────────────────
$cache_key = 'nkb_ghc_' . md5( $username );
$data      = get_transient( $cache_key );

if ( false === $data ) {
	$api_url  = 'https://github-contributions-api.jogruber.de/v4/' . rawurlencode( $username ) . '?y=last';
	$response = wp_remote_get( $api_url, [
		'timeout' => 10,
		'headers' => [ 'Accept' => 'application/json', 'User-Agent' => 'nikocrow-blocks/1.0' ],
	] );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		$data = [ 'error' => true, 'contributions' => [], 'total' => [] ];
		set_transient( $cache_key, $data, 5 * MINUTE_IN_SECONDS );
	} else {
		$parsed = json_decode( wp_remote_retrieve_body( $response ), true );
		$data   = ( is_array( $parsed ) && isset( $parsed['contributions'] ) )
			? $parsed
			: [ 'error' => true, 'contributions' => [], 'total' => [] ];
		set_transient( $cache_key, $data, isset( $data['error'] ) ? 5 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS );
	}
}

// ── Build lookup: date string → contrib ─────────────────────────
$lookup = [];
foreach ( ( $data['contributions'] ?? [] ) as $c ) {
	$lookup[ $c['date'] ] = $c;
}

// ── Year total ───────────────────────────────────────────────────
$year_total = 0;
foreach ( ( $data['total'] ?? [] ) as $count ) {
	$year_total += (int) $count;
}

// ── Stats ────────────────────────────────────────────────────────
$today = new DateTime( 'today' );

// Current streak
$current_streak = 0;
$streak_check   = clone $today;
while ( true ) {
	$ds = $streak_check->format( 'Y-m-d' );
	if ( isset( $lookup[ $ds ] ) && (int) $lookup[ $ds ]['count'] > 0 ) {
		$current_streak++;
		$streak_check->modify( '-1 day' );
	} else {
		break;
	}
}

// Longest streak in last year
$longest_streak = 0;
$cur_run        = 0;
$sorted         = $data['contributions'] ?? [];
usort( $sorted, fn( $a, $b ) => strcmp( $a['date'], $b['date'] ) );
foreach ( $sorted as $c ) {
	if ( (int) $c['count'] > 0 ) {
		$cur_run++;
		$longest_streak = max( $longest_streak, $cur_run );
	} else {
		$cur_run = 0;
	}
}

// Most active day of week
$dow_totals = [ 0, 0, 0, 0, 0, 0, 0 ]; // Sun–Sat
foreach ( $data['contributions'] ?? [] as $c ) {
	try {
		$dow_totals[ (int) ( new DateTime( $c['date'] ) )->format( 'w' ) ] += (int) $c['count'];
	} catch ( Exception $e ) {} // phpcs:ignore
}
$best_dow_idx  = (int) array_keys( $dow_totals, max( $dow_totals ) )[0];
$dow_names     = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
$best_dow_name = $dow_names[ $best_dow_idx ];

// ── Build 53-week grid ───────────────────────────────────────────
$start_date = ( clone $today )->modify( '-52 weeks' );
$dow        = (int) $start_date->format( 'w' );
if ( $dow !== 0 ) {
	$start_date->modify( '-' . $dow . ' days' );
}

$grid         = [];
$month_labels = [];
$current      = clone $start_date;
$prev_month   = -1;
$peak_week    = 0;

while ( $current <= $today ) {
	$week      = [];
	$week_sum  = 0;
	for ( $d = 0; $d < 7; $d++ ) {
		$date_str = $current->format( 'Y-m-d' );
		$month    = (int) $current->format( 'n' );

		if ( 0 === $d && $month !== $prev_month ) {
			$month_labels[ count( $grid ) ] = $current->format( 'M' );
			$prev_month                     = $month;
		}

		$contrib           = $lookup[ $date_str ] ?? [ 'date' => $date_str, 'count' => 0, 'level' => 0 ];
		$contrib['future'] = ( $current > $today );
		$week_sum         += (int) $contrib['count'];
		$week[]            = $contrib;

		$current->modify( '+1 day' );
	}
	$peak_week = max( $peak_week, $week_sum );
	$grid[]    = $week;
}

?>
<section class="nk-gh-contributions">

	<header class="nk-section-header">
		<span class="nk-label">// section — <?php echo esc_html( strtolower( $sub_label ) ); ?></span>
		<h2><?php echo $heading; ?></h2>
		<div class="nk-section-header__line">
			<span>github.com/<?php echo esc_html( $username ); ?></span>
		</div>
	</header>

	<?php if ( ! empty( $data['error'] ) ) : ?>
		<div class="nk-ghc__error">
			<span>// API_ERROR — could not fetch data for <strong><?php echo esc_html( $username ); ?></strong>. Will retry in 5 min.</span>
		</div>
	<?php else : ?>

	<div class="nk-ghc__container">

		<!-- Animated scanline -->
		<div class="nk-ghc__scanline" aria-hidden="true"></div>

		<!-- Corner accents -->
		<div class="nk-ghc__corner nk-ghc__corner--tl" aria-hidden="true"></div>
		<div class="nk-ghc__corner nk-ghc__corner--tr" aria-hidden="true"></div>
		<div class="nk-ghc__corner nk-ghc__corner--bl" aria-hidden="true"></div>
		<div class="nk-ghc__corner nk-ghc__corner--br" aria-hidden="true"></div>

		<!-- Graph side (scrollable) -->
		<div class="nk-ghc__graph-section">

			<!-- Month labels -->
			<div class="nk-ghc__months" aria-hidden="true">
				<div class="nk-ghc__days-spacer"></div>
				<div class="nk-ghc__month-track">
					<?php foreach ( $grid as $col_idx => $week ) : ?>
						<div class="nk-ghc__month-cell">
							<?php if ( isset( $month_labels[ $col_idx ] ) ) : ?>
								<span><?php echo esc_html( $month_labels[ $col_idx ] ); ?></span>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Day labels + contribution grid -->
			<div class="nk-ghc__body">
				<div class="nk-ghc__days" aria-label="Day of week">
					<span class="nk-ghc__day"></span>
					<span class="nk-ghc__day">Mon</span>
					<span class="nk-ghc__day"></span>
					<span class="nk-ghc__day">Wed</span>
					<span class="nk-ghc__day"></span>
					<span class="nk-ghc__day">Fri</span>
					<span class="nk-ghc__day"></span>
				</div>

				<div class="nk-ghc__grid"
					 role="grid"
					 aria-label="<?php echo esc_attr( sprintf( 'Contribution graph for %s', $username ) ); ?>">
					<?php foreach ( $grid as $week ) : ?>
						<div class="nk-ghc__col" role="row">
							<?php foreach ( $week as $day ) : ?>
								<?php
								$level     = (int) ( $day['level'] ?? 0 );
								$count     = (int) ( $day['count'] ?? 0 );
								$date_str  = esc_attr( $day['date'] ?? '' );
								$is_future = ! empty( $day['future'] );

								$tooltip = $is_future
									? ''
									: ( 0 === $count
										? 'No contributions on ' . $date_str
										: sprintf( '%d contribution%s on %s', $count, $count > 1 ? 's' : '', $date_str )
									);
								?>
								<div class="nk-ghc__cell<?php echo $is_future ? ' nk-ghc__cell--future' : ''; ?>"
									 data-level="<?php echo $level; ?>"
									 role="gridcell"
									 aria-label="<?php echo esc_attr( $tooltip ); ?>">
									<?php if ( $tooltip ) : ?>
										<span class="nk-ghc__tip"><?php echo esc_html( $tooltip ); ?></span>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div><!-- /.nk-ghc__body -->

			<!-- Footer: legend + total -->
			<footer class="nk-ghc__footer">
				<span class="nk-ghc__total">
					<span class="nk-ghc__total-count"><?php echo number_format( $year_total ); ?></span>
					contributions in the last year
				</span>
				<div class="nk-ghc__legend" aria-hidden="true">
					<span>Less</span>
					<?php for ( $l = 0; $l <= 4; $l++ ) : ?>
						<div class="nk-ghc__cell" data-level="<?php echo $l; ?>"></div>
					<?php endfor; ?>
					<span>More</span>
				</div>
			</footer>

		</div><!-- /.nk-ghc__graph-section -->

		<!-- Stats panel (right side) -->
		<aside class="nk-ghc__stats" aria-label="Contribution statistics">

			<div class="nk-ghc__stats-header">// METRICS</div>

			<div class="nk-ghc__stat">
				<span class="nk-ghc__stat-label">Current Streak</span>
				<span class="nk-ghc__stat-value">
					<?php echo $current_streak; ?><small> days</small>
				</span>
				<div class="nk-ghc__stat-bar" style="--bar-pct: <?php echo min( 100, $current_streak * 10 ); ?>%"></div>
			</div>

			<div class="nk-ghc__stat">
				<span class="nk-ghc__stat-label">Best Streak</span>
				<span class="nk-ghc__stat-value">
					<?php echo $longest_streak; ?><small> days</small>
				</span>
				<div class="nk-ghc__stat-bar" style="--bar-pct: <?php echo min( 100, $longest_streak * 10 ); ?>%"></div>
			</div>

			<div class="nk-ghc__stat">
				<span class="nk-ghc__stat-label">Top Day</span>
				<span class="nk-ghc__stat-value"><?php echo esc_html( $best_dow_name ); ?></span>
				<div class="nk-ghc__stat-dots">
					<?php for ( $di = 0; $di < 7; $di++ ) : ?>
						<div class="nk-ghc__stat-dot<?php echo $di === $best_dow_idx ? ' is-active' : ''; ?>"></div>
					<?php endfor; ?>
				</div>
			</div>

			<div class="nk-ghc__stat">
				<span class="nk-ghc__stat-label">Peak Week</span>
				<span class="nk-ghc__stat-value">
					<?php echo $peak_week; ?><small> commits</small>
				</span>
				<div class="nk-ghc__stat-bar" style="--bar-pct: <?php echo $peak_week > 0 ? min( 100, round( $peak_week / 14 * 100 ) ) : 0; ?>%"></div>
			</div>

			<div class="nk-ghc__stats-divider" aria-hidden="true"></div>

			<a class="nk-ghc__stats-link"
			   href="https://github.com/<?php echo esc_attr( $username ); ?>"
			   target="_blank"
			   rel="noopener noreferrer">
				↗ <?php echo esc_html( $username ); ?>
			</a>

		</aside><!-- /.nk-ghc__stats -->

	</div><!-- /.nk-ghc__container -->

	<?php endif; ?>

</section>

<script>
(function () {
	/* Glitch effect: triggered on mouseenter, plays once then settles */
	document.querySelectorAll( '.nk-ghc__grid .nk-ghc__cell:not(.nk-ghc__cell--future)' ).forEach( function ( cell ) {
		cell.addEventListener( 'mouseenter', function () {
			this.classList.remove( 'is-glitching' );
			/* Force reflow so the animation re-triggers if re-hovered */
			void this.offsetWidth;
			this.classList.add( 'is-glitching' );
		} );
		cell.addEventListener( 'animationend', function () {
			this.classList.remove( 'is-glitching' );
		} );
	} );
}());
</script>
