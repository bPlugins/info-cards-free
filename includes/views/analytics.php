<?php
/**
 * Info Cards — the Analytics screen.
 *
 * The chart is inline SVG built here rather than a charting library: it is a
 * bar per day, it never animates, and shipping a hundred kilobytes of
 * JavaScript to draw thirty rectangles would be the heaviest thing in the
 * plugin.
 *
 * @var array               $series   [{day, value}], oldest first.
 * @var array               $window   The page of card rows being shown.
 * @var array               $rows     Every card row in range.
 * @var int                 $total    Clicks in range.
 * @var int                 $busiest  Highest single day in range.
 * @var int                 $range    Range length in days.
 * @var int                 $paged
 * @var int                 $pages
 * @var DateTimeImmutable   $start
 * @var DateTimeImmutable   $end
 *
 * @var int                 $cards_clicked Cards clicked in range.
 * @var float               $average  Clicks per day.
 * @var bool                $has_previous Whether the previous period is still kept.
 * @var float|null          $total_change Change against the previous period, in percent.
 *
 * @package InfoCards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$infocards_base_url  = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
$infocards_retention = (int) get_option( self::OPTION_RETENTION, 0 );
?>
<div class="wrap infocardsWrap">
	<div class="infocardsHeader">
		<div>
			<h1><?php esc_html_e( 'Info Cards Analytics', 'info-cards' ); ?></h1>
			<p class="infocardsSubtitle">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
				<?php
				printf(
					/* translators: 1: start date, 2: end date. */
					esc_html__( '%1$s to %2$s', 'info-cards' ),
					esc_html( wp_date( get_option( 'date_format' ), $start->getTimestamp() ) ),
					esc_html( wp_date( get_option( 'date_format' ), $end->getTimestamp() ) )
				);
				?>
			</p>
		</div>
	</div>

	<?php
	// Changing the period keeps the sort and the search but drops the
	// page — page four of the last 7 days rarely exists.
	$infocards_keep_args = array_diff_key( $view_args, [ 'range' => 1 ] );
	?>
	<div class="infocardsFilterBar">
		<div class="infocardsSeg" role="group" aria-label="<?php esc_attr_e( 'Date range', 'info-cards' ); ?>">
			<?php foreach ( $periods as $infocards_key => $infocards_preset ) : ?>
				<a class="infocardsSegItem<?php echo (string) $infocards_key === $period['key'] ? ' isActive' : ''; ?>"
					href="<?php echo esc_url( add_query_arg( array_merge( [ 'range' => (string) $infocards_key ], $infocards_keep_args ), $infocards_base_url ) ); ?>"
					<?php echo (string) $infocards_key === $period['key'] ? 'aria-current="true"' : ''; ?>>
					<?php echo esc_html( $infocards_preset['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flags. ?>
	<?php if ( isset( $_GET['cleared'] ) ) : ?>
		<div class="notice notice-success is-dismissible infocardsNotice"><p><?php esc_html_e( 'Analytics cleared.', 'info-cards' ); ?></p></div>
	<?php endif; ?>
	<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible infocardsNotice"><p><?php esc_html_e( 'Retention saved.', 'info-cards' ); ?></p></div>
	<?php endif; ?>

	<div class="infocardsCards">
		<div class="infocardsCard">
			<div class="infocardsCardHeader">
				<span class="infocardsCardLabel"><?php esc_html_e( 'Clicks', 'info-cards' ); ?></span>
				<div class="infocardsCardIcon">
					<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"/></svg>
				</div>
			</div>
			<strong class="infocardsCardValue"><?php echo esc_html( number_format_i18n( $total ) ); ?></strong>
			<?php if ( $has_previous ) : ?>
				<div class="infocardsCardFooter">
					<?php echo wp_kses_post( self::trend_badge( $total_change ) ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="infocardsCard">
			<div class="infocardsCardHeader">
				<span class="infocardsCardLabel"><?php esc_html_e( 'Cards clicked', 'info-cards' ); ?></span>
				<div class="infocardsCardIcon">
					<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
				</div>
			</div>
			<strong class="infocardsCardValue"><?php echo esc_html( number_format_i18n( $cards_clicked ) ); ?></strong>
			<span class="infocardsCardNote"><?php esc_html_e( 'distinct cards in this range', 'info-cards' ); ?></span>
		</div>

		<div class="infocardsCard">
			<div class="infocardsCardHeader">
				<span class="infocardsCardLabel"><?php esc_html_e( 'Busiest day', 'info-cards' ); ?></span>
				<div class="infocardsCardIcon">
					<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
				</div>
			</div>
			<strong class="infocardsCardValue"><?php echo esc_html( number_format_i18n( $busiest ) ); ?></strong>
			<span class="infocardsCardNote"><?php esc_html_e( 'clicks in a single day', 'info-cards' ); ?></span>
		</div>

		<div class="infocardsCard">
			<div class="infocardsCardHeader">
				<span class="infocardsCardLabel"><?php esc_html_e( 'Daily average', 'info-cards' ); ?></span>
				<div class="infocardsCardIcon">
					<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
				</div>
			</div>
			<strong class="infocardsCardValue"><?php echo esc_html( number_format_i18n( $average, $average > 0 && $average < 10 ? 1 : 0 ) ); ?></strong>
			<span class="infocardsCardNote"><?php esc_html_e( 'across the range', 'info-cards' ); ?></span>
		</div>
	</div>

	<div class="infocardsPanel">
		<div class="infocardsPanelTitleRow">
			<div>
				<h2><?php esc_html_e( 'Clicks per day', 'info-cards' ); ?></h2>
				<?php if ( 0 !== $total ) : ?>
					<p class="infocardsChartSub">
						<?php
						printf(
							/* translators: %s: number of clicks in the selected range. */
							esc_html( _n( '%s click recorded', '%s clicks recorded', $total, 'info-cards' ) ),
							'<strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>'
						);
						?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( 0 === $total ) : ?>
			<div class="infocardsEmpty">
				<svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
				<p>
					<?php
					// A quiet week is not the same as a site with no clicks at all.
					echo array_sum( array_map( 'intval', $daily ) ) > 0
						? esc_html__( 'No clicks in this period. Try a longer range.', 'info-cards' )
						: esc_html__( 'No clicks recorded yet. Add an Info Cards block to a page, give its cards real links, and the clicks will show up here.', 'info-cards' );
					?>
				</p>
			</div>
		<?php else : ?>
			<?php
			/*
			 * A line chart. The line and gridlines are an SVG stretched to the
			 * plot (non-scaling strokes keep them crisp); the labels, the end
			 * dot and the hover points are HTML placed by percentage, so text
			 * never stretches with the plot.
			 */
			$infocards_count = count( $series );
			$infocards_last  = max( 1, $infocards_count - 1 );

			// Gridlines on a round step so the axis reads 0, 4, 8, 12 rather
			// than 0, 3.3, 6.7, 10.
			$infocards_raw  = max( 1, $busiest ) / 3;
			$infocards_mag  = $infocards_raw >= 1 ? pow( 10, floor( log10( $infocards_raw ) ) ) : 1;
			$infocards_step = 10 * $infocards_mag;
			foreach ( [ 1, 1.5, 2, 2.5, 4, 5, 7.5, 10 ] as $infocards_multiple ) {
				$infocards_candidate = $infocards_multiple * $infocards_mag;
				if ( $infocards_candidate >= $infocards_raw && floor( $infocards_candidate ) === (float) $infocards_candidate ) {
					$infocards_step = $infocards_candidate;
					break;
				}
			}
			$infocards_step    = max( 1, (int) $infocards_step );
			$infocards_ceiling = $infocards_step * 3;

			$infocards_points = [];
			$infocards_line   = [];
			foreach ( $series as $infocards_index => $infocards_point ) {
				$infocards_x = $infocards_count > 1 ? ( $infocards_index / $infocards_last ) * 100 : 50;
				$infocards_y = 100 - ( ( $infocards_point['value'] / $infocards_ceiling ) * 100 );

				$infocards_points[] = [
					'x'     => $infocards_x,
					'y'     => $infocards_y,
					'value' => (int) $infocards_point['value'],
					'label' => wp_date( 'M j', $start->modify( '+' . $infocards_index . ' days' )->getTimestamp() ),
				];
				$infocards_line[]   = round( $infocards_x * 10, 2 ) . ',' . round( $infocards_y * 2, 2 );
			}

			// Around seven date labels, always ending on the last day shown.
			$infocards_every = max( 1, (int) ceil( $infocards_last / 6 ) );
			$infocards_ticks = $infocards_count > 1 ? range( 0, $infocards_last, $infocards_every ) : [ 0 ];
			if ( $infocards_count > 1 && end( $infocards_ticks ) !== $infocards_last ) {
				if ( ( $infocards_last - end( $infocards_ticks ) ) < ( $infocards_every / 2 ) ) {
					array_pop( $infocards_ticks );
				}
				$infocards_ticks[] = $infocards_last;
			}

			$infocards_end_point = end( $infocards_points );
			?>
			<div class="infocardsLineChart<?php echo 1 === $infocards_count ? ' isSingle' : ''; ?>" role="img" aria-label="<?php esc_attr_e( 'Clicks per day', 'info-cards' ); ?>">
				<div class="infocardsLineYAxis" aria-hidden="true">
					<?php for ( $infocards_tick = 0; $infocards_tick <= 3; $infocards_tick++ ) : ?>
						<span style="bottom: <?php echo esc_attr( round( ( $infocards_tick / 3 ) * 100, 4 ) ); ?>%;"><?php echo esc_html( number_format_i18n( $infocards_tick * $infocards_step ) ); ?></span>
					<?php endfor; ?>
				</div>

				<div class="infocardsLinePlot">
					<svg class="infocardsLineSvg" viewBox="0 0 1000 200" preserveAspectRatio="none" aria-hidden="true" focusable="false">
						<?php for ( $infocards_tick = 0; $infocards_tick <= 3; $infocards_tick++ ) : ?>
							<?php $infocards_grid_y = round( 200 - ( ( $infocards_tick / 3 ) * 200 ), 2 ); ?>
							<line class="infocardsLineGrid" x1="0" y1="<?php echo esc_attr( $infocards_grid_y ); ?>" x2="1000" y2="<?php echo esc_attr( $infocards_grid_y ); ?>" vector-effect="non-scaling-stroke" />
						<?php endfor; ?>
						<polyline class="infocardsLinePath" points="<?php echo esc_attr( implode( ' ', $infocards_line ) ); ?>" vector-effect="non-scaling-stroke" />
					</svg>

					<span class="infocardsLineEndDot" aria-hidden="true" style="left: <?php echo esc_attr( round( $infocards_end_point['x'], 4 ) ); ?>%; top: <?php echo esc_attr( round( $infocards_end_point['y'], 4 ) ); ?>%;"></span>

					<?php foreach ( $infocards_points as $infocards_point ) : ?>
						<div class="infocardsLinePoint" tabindex="0" style="left: <?php echo esc_attr( round( $infocards_point['x'], 4 ) ); ?>%; width: <?php echo esc_attr( round( 100 / ( $infocards_count > 1 ? $infocards_last : 1 ), 4 ) ); ?>%;">
							<span class="infocardsLineDot" style="top: <?php echo esc_attr( round( $infocards_point['y'], 4 ) ); ?>%;"></span>
							<span class="infocardsLineTip" style="top: <?php echo esc_attr( round( $infocards_point['y'], 4 ) ); ?>%;">
								<span class="infocardsLineTipDate"><?php echo esc_html( $infocards_point['label'] ); ?></span>
								<strong>
									<?php
									/* translators: %s: number of clicks. */
									echo esc_html( sprintf( _n( '%s click', '%s clicks', $infocards_point['value'], 'info-cards' ), number_format_i18n( $infocards_point['value'] ) ) );
									?>
								</strong>
							</span>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="infocardsLineXAxis" aria-hidden="true">
					<?php foreach ( $infocards_ticks as $infocards_position => $infocards_tick ) : ?>
						<span class="<?php echo ( $infocards_position % 2 && $infocards_tick !== $infocards_last ) ? 'isAlt' : ''; ?>" style="left: <?php echo esc_attr( round( $infocards_points[ $infocards_tick ]['x'], 4 ) ); ?>%;"><?php echo esc_html( $infocards_points[ $infocards_tick ]['label'] ); ?></span>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<div class="infocardsPanel">
		<div class="infocardsPanelHead">
			<h2><?php esc_html_e( 'Most clicked cards', 'info-cards' ); ?></h2>

			<div class="infocardsPanelTools">
				<form method="get" class="infocardsSearch">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>">
					<?php foreach ( array_diff_key( $view_args, [ 's' => 1 ] ) as $infocards_name => $infocards_value ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $infocards_name ); ?>" value="<?php echo esc_attr( $infocards_value ); ?>">
					<?php endforeach; ?>

					<div class="infocardsSearchInputWrap">
						<svg class="infocardsSearchIcon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
						<label class="screen-reader-text" for="infocardsSearchInput"><?php esc_html_e( 'Search cards', 'info-cards' ); ?></label>
						<input type="search" id="infocardsSearchInput" name="s" value="<?php echo esc_attr( $search ); ?>"
							placeholder="<?php esc_attr_e( 'Search cards…', 'info-cards' ); ?>">
					</div>

					<button type="submit" class="button infocardsBtn infocardsBtnSecondary"><?php esc_html_e( 'Search', 'info-cards' ); ?></button>

					<?php if ( '' !== $search ) : ?>
						<a class="button button-link infocardsBtnClear" href="<?php echo esc_url( add_query_arg( array_diff_key( $view_args, [ 's' => 1 ] ), $infocards_base_url ) ); ?>">
							<?php esc_html_e( 'Clear', 'info-cards' ); ?>
						</a>
					<?php endif; ?>
				</form>

				<?php if ( $rows ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'infocards_export_analytics' ); ?>
						<input type="hidden" name="action" value="infocards_export_analytics">
						<?php // Carried through so the export describes the range on screen. ?>
						<input type="hidden" name="range" value="<?php echo esc_attr( $period['key'] ); ?>">
						<button type="submit" class="button infocardsBtn infocardsBtnPrimary">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
							<?php esc_html_e( 'Export CSV', 'info-cards' ); ?>
						</button>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( ! $window ) : ?>
			<div class="infocardsEmpty">
				<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				<p>
					<?php
					echo '' !== $search
						? esc_html__( 'No cards match that search in this range.', 'info-cards' )
						: esc_html__( 'Nothing clicked in this range.', 'info-cards' );
					?>
				</p>
			</div>
		<?php else : ?>
			<?php
			/**
			 * A sortable column header. Sorting is a link rather than a script:
			 * it survives a reload, it can be bookmarked, and it works before
			 * any JavaScript has run.
			 */
			$infocards_column = static function ( $infocards_key, $infocards_label, $infocards_is_number = false ) use ( $infocards_base_url, $view_args, $sort ) {
				$infocards_url = add_query_arg( array_merge( $view_args, [ 'sort' => $infocards_key ] ), $infocards_base_url );

				printf(
					'<th%1$s><a class="infocardsSort%2$s" href="%3$s">%4$s<span class="infocardsSortMark" aria-hidden="true">%5$s</span></a></th>',
					$infocards_is_number ? ' class="infocardsNum"' : '',
					$sort === $infocards_key ? ' isActive' : '',
					esc_url( $infocards_url ),
					esc_html( $infocards_label ),
					$sort === $infocards_key ? '▾' : ''
				);
			};
	?>
			<div class="infocardsTableWrap">
				<table class="widefat striped infocardsTable">
					<thead>
						<tr>
							<?php $infocards_column( 'title', __( 'Card', 'info-cards' ) ); ?>
							<th>
								<?php
								printf(
									/* translators: %d: number of days in the selected range. */
									esc_html__( 'Last %d days', 'info-cards' ),
									esc_html( $range )
								);
								?>
							</th>
							<?php $infocards_column( 'clicks', __( 'In range', 'info-cards' ), true ); ?>
							<th class="infocardsNum"><?php esc_html_e( 'Trend', 'info-cards' ); ?></th>
							<?php $infocards_column( 'total', __( 'All time', 'info-cards' ), true ); ?>
							<?php $infocards_column( 'last', __( 'Last clicked', 'info-cards' ) ); ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $window as $infocards_row ) : ?>
							<tr>
								<td class="infocardsCellCard">
									<strong class="infocardsCardTitle"><?php echo esc_html( $infocards_row['title'] ); ?></strong>
									<?php if ( $infocards_row['source'] ) : ?>
										<div class="infocardsRowSource">
											<a href="<?php echo esc_url( $infocards_row['source'] ); ?>" target="_blank" rel="noopener noreferrer">
												<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
												<?php echo esc_html( '' !== (string) wp_parse_url( $infocards_row['source'], PHP_URL_PATH ) ? wp_parse_url( $infocards_row['source'], PHP_URL_PATH ) : $infocards_row['source'] ); ?>
											</a>
										</div>
									<?php endif; ?>
								</td>
								<td class="infocardsSparkCell">
									<?php echo wp_kses( self::sparkline( $infocards_row['series'] ), self::SPARKLINE_HTML ); ?>
								</td>
								<td class="infocardsNum infocardsValHighlight"><?php echo esc_html( number_format_i18n( $infocards_row['range'] ) ); ?></td>
								<td class="infocardsNum"><?php echo wp_kses_post( self::trend_badge( $this->delta( $infocards_row['range'], $infocards_row['prev'] ) ) ); ?></td>
								<td class="infocardsNum"><?php echo esc_html( number_format_i18n( $infocards_row['total'] ) ); ?></td>
								<td class="infocardsMuted"><?php echo $infocards_row['last'] ? esc_html( $infocards_row['last'] ) : '&mdash;'; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $pages > 1 ) : ?>
				<div class="infocardsPager">
					<?php for ( $infocards_page_number = 1; $infocards_page_number <= $pages; $infocards_page_number++ ) : ?>
						<?php
						// The sort and the search have to survive paging, or
						// page two quietly answers a different question.
						$infocards_page_url = add_query_arg( array_merge( $view_args, [ 'paged' => $infocards_page_number ] ), $infocards_base_url );
						?>
						<a class="infocardsPage<?php echo $infocards_page_number === $paged ? ' isActive' : ''; ?>" href="<?php echo esc_url( $infocards_page_url ); ?>">
							<?php echo esc_html( $infocards_page_number ); ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="infocardsPanel infocardsPanelSplit">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="infocardsRetention">
			<?php wp_nonce_field( 'infocards_save_retention' ); ?>
			<input type="hidden" name="action" value="infocards_save_retention">

			<label for="infocardsRetention">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
				<?php esc_html_e( 'Keep history for', 'info-cards' ); ?>
			</label>

			<select name="retention" id="infocardsRetention">
				<option value="0" <?php selected( $infocards_retention, 0 ); ?>><?php esc_html_e( 'As long as possible (90 days)', 'info-cards' ); ?></option>
				<option value="7" <?php selected( $infocards_retention, 7 ); ?>><?php esc_html_e( '7 days', 'info-cards' ); ?></option>
				<option value="30" <?php selected( $infocards_retention, 30 ); ?>><?php esc_html_e( '30 days', 'info-cards' ); ?></option>
				<option value="60" <?php selected( $infocards_retention, 60 ); ?>><?php esc_html_e( '60 days', 'info-cards' ); ?></option>
			</select>

			<button type="submit" class="button infocardsBtn infocardsBtnSecondary"><?php esc_html_e( 'Save', 'info-cards' ); ?></button>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
			data-infocards-confirm="<?php esc_attr_e( 'Delete all recorded clicks? This cannot be undone.', 'info-cards' ); ?>">
			<?php wp_nonce_field( 'infocards_clear_analytics' ); ?>
			<input type="hidden" name="action" value="infocards_clear_analytics">
			<button type="submit" class="button button-link-delete infocardsBtnClearAnalytics">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
				<?php esc_html_e( 'Clear analytics', 'info-cards' ); ?>
			</button>
		</form>
	</div>
</div>
