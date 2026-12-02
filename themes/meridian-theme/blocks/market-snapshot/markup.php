<?php
/**
 * Market Snapshot block markup.
 *
 * Shows the latest level and daily change of a few headline indices, fetched at
 * request time from Yahoo Finance's public, keyless chart endpoint and cached
 * briefly. It is a low-key credibility signal, so it is labelled as delayed and
 * informational, and it must never break the homepage: a slow, unavailable or
 * incomplete source degrades to "unavailable" per index rather than erroring.
 *
 * @package MeridianTheme
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

// Symbol => display label. The labels are ours rather than the API's, so they
// stay short, stable and translatable.
$meridian_indices = [
	'^DJI'  => __( 'Dow Jones', 'meridian-theme' ),
	'^GSPC' => __( 'S&P 500', 'meridian-theme' ),
	'^IXIC' => __( 'Nasdaq', 'meridian-theme' ),
];

$meridian_cache_key = 'meridian_market_snapshot';
$meridian_snapshot  = get_transient( $meridian_cache_key );

if ( ! is_array( $meridian_snapshot ) ) {
	$meridian_snapshot  = [];
	$meridian_reachable = true;

	foreach ( array_keys( $meridian_indices ) as $meridian_symbol ) {
		$meridian_snapshot[ $meridian_symbol ] = null;

		// If the source has already failed to respond, don't make this visitor
		// wait on it again for the remaining indices.
		if ( ! $meridian_reachable ) {
			continue;
		}

		$meridian_response = wp_remote_get(
			'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode( $meridian_symbol ) . '?range=1d&interval=1d',
			[ 'timeout' => 3 ]
		);

		if ( is_wp_error( $meridian_response ) ) {
			$meridian_reachable = false;
			continue;
		}

		if ( 200 !== wp_remote_retrieve_response_code( $meridian_response ) ) {
			continue;
		}

		// The values live under chart.result[0].meta.
		$meridian_meta = json_decode( wp_remote_retrieve_body( $meridian_response ), true );

		foreach ( [ 'chart', 'result', 0, 'meta' ] as $meridian_key ) {
			$meridian_meta = is_array( $meridian_meta ) ? ( $meridian_meta[ $meridian_key ] ?? null ) : null;
		}

		if ( ! is_array( $meridian_meta ) ) {
			continue;
		}

		$meridian_price    = $meridian_meta['regularMarketPrice'] ?? null;
		$meridian_previous = $meridian_meta['chartPreviousClose'] ?? null;
		$meridian_time     = $meridian_meta['regularMarketTime'] ?? null;

		// Incomplete data leaves this index unavailable rather than guessed.
		if (
			! is_numeric( $meridian_price ) || (float) $meridian_price <= 0
			|| ! is_numeric( $meridian_previous ) || (float) $meridian_previous <= 0
			|| ! is_numeric( $meridian_time )
		) {
			continue;
		}

		$meridian_snapshot[ $meridian_symbol ] = [
			'price'    => (float) $meridian_price,
			'previous' => (float) $meridian_previous,
			'time'     => (int) $meridian_time,
		];
	}

	// A complete snapshot is reused for 15 minutes (the figures are delayed
	// anyway). After any failure, retry sooner, but not on every page view.
	set_transient(
		$meridian_cache_key,
		$meridian_snapshot,
		in_array( null, $meridian_snapshot, true ) ? 2 * MINUTE_IN_SECONDS : 15 * MINUTE_IN_SECONDS
	);
}

$meridian_items  = '';
$meridian_latest = null;

foreach ( $meridian_indices as $meridian_symbol => $meridian_label ) {
	$meridian_data = $meridian_snapshot[ $meridian_symbol ] ?? null;

	// Re-check what comes out of the cache with the same rules used on fetch,
	// so a bad cache entry can never break the page (e.g. divide by zero).
	if (
		! is_array( $meridian_data )
		|| ! is_numeric( $meridian_data['price'] ?? null ) || (float) $meridian_data['price'] <= 0
		|| ! is_numeric( $meridian_data['previous'] ?? null ) || (float) $meridian_data['previous'] <= 0
		|| ! is_numeric( $meridian_data['time'] ?? null )
	) {
		$meridian_items .= sprintf(
			'<div class="meridian-markets__item"><dt class="meridian-markets__label">%1$s</dt><dd class="meridian-markets__value">—</dd><dd class="meridian-markets__change">%2$s</dd></div>',
			esc_html( $meridian_label ),
			esc_html__( 'Unavailable', 'meridian-theme' )
		);
		continue;
	}

	$meridian_price    = (float) $meridian_data['price'];
	$meridian_previous = (float) $meridian_data['previous'];
	$meridian_change   = $meridian_price - $meridian_previous;
	$meridian_percent  = $meridian_change / $meridian_previous * 100;

	// Direction is shown by sign and arrow only, in a neutral colour, so the
	// band reads as information rather than a trading signal.
	if ( round( $meridian_change, 2 ) > 0 ) {
		$meridian_sign  = '+';
		$meridian_arrow = '▲';
	} elseif ( round( $meridian_change, 2 ) < 0 ) {
		$meridian_sign  = '−';
		$meridian_arrow = '▼';
	} else {
		$meridian_sign  = '';
		$meridian_arrow = '';
	}

	$meridian_items .= sprintf(
		'<div class="meridian-markets__item"><dt class="meridian-markets__label">%1$s</dt><dd class="meridian-markets__value">%2$s</dd><dd class="meridian-markets__change">%3$s%4$s</dd></div>',
		esc_html( $meridian_label ),
		esc_html( number_format_i18n( $meridian_price, 2 ) ),
		'' !== $meridian_arrow ? '<span aria-hidden="true">' . esc_html( $meridian_arrow ) . '</span> ' : '',
		esc_html(
			sprintf(
				/* translators: 1: sign, 2: points changed, 3: sign, 4: percent changed. */
				__( '%1$s%2$s (%3$s%4$s%%)', 'meridian-theme' ),
				$meridian_sign,
				number_format_i18n( abs( $meridian_change ), 2 ),
				$meridian_sign,
				number_format_i18n( abs( $meridian_percent ), 2 )
			)
		)
	);

	$meridian_latest = max( (int) $meridian_latest, (int) $meridian_data['time'] );
}

if ( null === $meridian_latest ) {
	$meridian_note = __( 'Market data is temporarily unavailable.', 'meridian-theme' );
} else {
	// All three are US indices, so their time is given in New York time.
	$meridian_note = sprintf(
		/* translators: %s: date and time of the latest index level, e.g. "Dec 1, 4:50 PM EST". */
		__( 'Delayed index levels as of %s. For information only; not a quote, offer or investment advice.', 'meridian-theme' ),
		wp_date( __( 'M j, g:i A T', 'meridian-theme' ), $meridian_latest, new DateTimeZone( 'America/New_York' ) )
	);
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-generated attribute string. ?>>
	<dl class="meridian-markets__grid">
		<?php echo $meridian_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every dynamic value is escaped above. ?>
	</dl>
	<p class="meridian-markets__note"><?php echo esc_html( $meridian_note ); ?></p>
</div>
