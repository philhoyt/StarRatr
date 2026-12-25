<?php
/**
 * Front-end markup for the starratr/rating block.
 *
 * Prints nothing for a post without a rating, so an unrated post leaves no
 * empty wrapper behind.
 *
 * @package StarRatr
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Inner content (unused).
 * @var WP_Block             $block      Block instance.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$starratr_post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
$starratr_view    = \StarRatr\RatingBlock::view( $starratr_post_id );

if ( null === $starratr_view ) {
	return;
}

$starratr_link = ! empty( $attributes['linkToArchive'] ) && '' !== $starratr_view['url'];
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'starratr-rating' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>>
	<?php if ( $starratr_link ) : ?>
		<a class="starratr-rating__link" href="<?php echo esc_url( $starratr_view['url'] ); ?>">
	<?php endif; ?>
	<span class="starratr-rating__stars" aria-hidden="true">
		<?php for ( $starratr_star = \StarRatr\Taxonomy::MIN; $starratr_star <= \StarRatr\Taxonomy::MAX; $starratr_star++ ) : ?>
			<span class="starratr-star<?php echo $starratr_star <= $starratr_view['rating'] ? ' starratr-star--on' : ''; ?>">★</span>
		<?php endfor; ?>
	</span>
	<span class="starratr-rating__text"><?php echo esc_html( $starratr_view['label'] ); ?></span>
	<?php if ( $starratr_link ) : ?>
		</a>
	<?php endif; ?>
</div>
