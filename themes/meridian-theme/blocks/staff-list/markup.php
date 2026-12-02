<?php
/**
 * Staff List block markup.
 *
 * Renders current staff as a grid of cards. Each card is produced by the same
 * presenter the Staff Card block uses, so a person looks identical in both
 * places. With a positive `maxPosts` the block is a teaser — it shows that many
 * people and links to the full `/team/` directory when more exist.
 *
 * With `showDepartmentFilter` enabled (the `/team/` archive), visitors can narrow
 * the list to one department. The selection lives in the URL
 * (`?department={slug}`) so it can be shared and reloaded; an unknown department
 * falls back to the full list. Blocks without the setting ignore the URL, so the
 * filter never affects other listings.
 *
 * @package MeridianTheme
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

use MeridianTheme\People\DepartmentFilter;

$meridian_raw        = $attributes['maxPosts'] ?? 0;
$meridian_max        = is_numeric( $meridian_raw ) ? max( 0, (int) $meridian_raw ) : 0;
$meridian_limited    = $meridian_max > 0;
$meridian_filterable = ! empty( $attributes['showDepartmentFilter'] );

$meridian_departments = [];
$meridian_selected    = null;

if ( $meridian_filterable ) {
	// Only departments that currently have published staff are offered.
	$meridian_terms = get_terms(
		[
			'taxonomy'   => 'staff_department',
			'hide_empty' => true,
			'orderby'    => 'name',
		]
	);

	if ( is_array( $meridian_terms ) ) {
		$meridian_departments = array_filter(
			$meridian_terms,
			static fn ( $term ): bool => $term instanceof WP_Term
		);
	}

	$meridian_slug = get_query_var( DepartmentFilter::QUERY_VAR );

	if ( is_string( $meridian_slug ) && '' !== $meridian_slug ) {
		$meridian_term = get_term_by( 'slug', $meridian_slug, 'staff_department' );

		// A department that doesn't exist falls back to the full directory.
		if ( $meridian_term instanceof WP_Term ) {
			$meridian_selected = $meridian_term;
		}
	}
}

$meridian_query_args = [
	'post_type'           => 'staff_member',
	'post_status'         => 'publish',
	'posts_per_page'      => $meridian_limited ? $meridian_max : 100,
	'orderby'             => 'title',
	'order'               => 'ASC',
	// Only need the total when limiting, to decide whether to show the "view all" link.
	'no_found_rows'       => ! $meridian_limited,
	'ignore_sticky_posts' => true,
];

if ( $meridian_selected instanceof WP_Term ) {
	// Narrowing by department is a taxonomy query by design (ADR-004).
	$meridian_query_args['tax_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		[
			'taxonomy' => 'staff_department',
			'field'    => 'term_id',
			'terms'    => $meridian_selected->term_id,
		],
	];
}

$meridian_query = new WP_Query( $meridian_query_args );

$meridian_cards = '';

foreach ( $meridian_query->posts as $meridian_member ) {
	if ( $meridian_member instanceof WP_Post ) {
		$meridian_cards .= \MeridianTheme\People\StaffCard::render( $meridian_member->ID );
	}
}

// With no one to show and no filter applied, render nothing (as before). A
// filtered view with no matches still renders, to explain the empty result.
if ( '' === $meridian_cards && ! $meridian_selected instanceof WP_Term ) {
	return;
}

// Filter links are built on the current URL, minus any existing selection.
$meridian_filter = '';
$meridian_empty  = '';

if ( $meridian_filterable ) {
	$meridian_base_url = remove_query_arg( DepartmentFilter::QUERY_VAR );

	if ( ! empty( $meridian_departments ) ) {
		$meridian_items = sprintf(
			'<li class="meridian-staff-filter__item"><a class="meridian-staff-filter__link" href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $meridian_base_url ),
			null === $meridian_selected ? ' aria-current="page"' : '',
			esc_html__( 'All departments', 'meridian-theme' )
		);

		foreach ( $meridian_departments as $meridian_department ) {
			$meridian_is_current = $meridian_selected instanceof WP_Term && $meridian_selected->term_id === $meridian_department->term_id;

			$meridian_items .= sprintf(
				'<li class="meridian-staff-filter__item"><a class="meridian-staff-filter__link" href="%1$s"%2$s>%3$s</a></li>',
				esc_url( add_query_arg( DepartmentFilter::QUERY_VAR, $meridian_department->slug, $meridian_base_url ) ),
				$meridian_is_current ? ' aria-current="page"' : '',
				esc_html( $meridian_department->name )
			);
		}

		$meridian_filter = sprintf(
			'<nav class="meridian-staff-filter" aria-label="%1$s"><ul class="meridian-staff-filter__list">%2$s</ul></nav>',
			esc_attr__( 'Filter the team by department', 'meridian-theme' ),
			$meridian_items
		);
	}

	if ( '' === $meridian_cards && $meridian_selected instanceof WP_Term ) {
		$meridian_empty = sprintf(
			'<p class="meridian-staff-list__empty">%1$s <a class="meridian-staff-list__empty-link" href="%2$s">%3$s</a></p>',
			esc_html(
				sprintf(
					/* translators: %s: department name. */
					__( 'There is no one in %s at the moment.', 'meridian-theme' ),
					$meridian_selected->name
				)
			),
			esc_url( $meridian_base_url ),
			esc_html__( 'View the full team', 'meridian-theme' )
		);
	}
}

// In teaser mode, link to the full directory when more staff exist than are shown.
$meridian_more = '';
if ( $meridian_limited && $meridian_query->found_posts > $meridian_query->post_count ) {
	$meridian_archive_url = get_post_type_archive_link( 'staff_member' );

	if ( $meridian_archive_url ) {
		$meridian_more = sprintf(
			'<p class="meridian-staff-list__more"><a class="meridian-staff-list__more-link" href="%1$s">%2$s</a></p>',
			esc_url( $meridian_archive_url ),
			esc_html__( 'View the full team →', 'meridian-theme' )
		);
	}
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-generated attribute string. ?>>
	<?php echo $meridian_filter; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url(), esc_html() and esc_attr__() above. ?>
	<?php if ( '' !== $meridian_cards ) : ?>
		<div class="meridian-staff-list">
			<?php echo $meridian_cards; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- StaffCard::render() escapes every dynamic value. ?>
		</div>
	<?php else : ?>
		<?php echo $meridian_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_html() and esc_url() above. ?>
	<?php endif; ?>
	<?php echo $meridian_more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from esc_url() and esc_html__() above. ?>
</div>
