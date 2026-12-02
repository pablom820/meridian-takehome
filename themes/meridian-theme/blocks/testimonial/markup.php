<?php
/**
 * Testimonial block markup.
 *
 * Renders the chosen testimonial: the quotation (post content) and its
 * attribution — the person's name (post title), plus their role and/or company
 * when present (BR-007). The block renders nothing when no testimonial is
 * chosen, or when the chosen one is no longer a published testimonial, so a
 * placement never shows an empty or broken unit.
 *
 * @package MeridianTheme
 *
 * @var array{postId?: int} $attributes Block attributes.
 * @var string              $content    Block content.
 * @var WP_Block            $block      Block instance.
 */

use MeridianTheme\PostTypes\Testimonial;

$meridian_post_id = (int) ( $attributes['postId'] ?? 0 );

if ( ! $meridian_post_id ) {
	return;
}

$meridian_testimonial = get_post( $meridian_post_id );

if (
	! $meridian_testimonial instanceof WP_Post
	|| 'testimonial' !== $meridian_testimonial->post_type
	|| 'publish' !== $meridian_testimonial->post_status
) {
	return;
}

// The quotation is presented as plain text so every placement looks the same,
// whatever formatting the testimonial was entered with.
$meridian_quote = trim( wp_strip_all_tags( $meridian_testimonial->post_content ) );
$meridian_name  = trim( get_the_title( $meridian_testimonial ) );

// A testimonial needs both a quote and a name to be shown (BR-006).
if ( '' === $meridian_quote || '' === $meridian_name ) {
	return;
}

// Role and company are optional; join only the parts that are present, so a
// missing value never leaves a stray separator. Company names can contain
// commas, so a middle dot separates the two.
$meridian_details = [];

foreach ( [ Testimonial::ROLE_META_KEY, Testimonial::COMPANY_META_KEY ] as $meridian_meta_key ) {
	$meridian_value = get_post_meta( $meridian_testimonial->ID, $meridian_meta_key, true );

	if ( is_string( $meridian_value ) && '' !== trim( $meridian_value ) ) {
		$meridian_details[] = trim( $meridian_value );
	}
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-generated attribute string. ?>>
	<figure class="meridian-testimonial">
		<blockquote class="meridian-testimonial__quote">
			<p><?php echo esc_html( $meridian_quote ); ?></p>
		</blockquote>
		<figcaption class="meridian-testimonial__attribution">
			<span class="meridian-testimonial__name"><?php echo esc_html( $meridian_name ); ?></span>
			<?php if ( ! empty( $meridian_details ) ) : ?>
				<span class="meridian-testimonial__details"><?php echo esc_html( implode( ' · ', $meridian_details ) ); ?></span>
			<?php endif; ?>
		</figcaption>
	</figure>
</div>
