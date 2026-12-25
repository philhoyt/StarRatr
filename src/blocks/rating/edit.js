import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { useEntityProp, store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';

import { MAX, RATINGS, ratingFromSlug } from '../../rating';

const TAXONOMY = 'starratr_rating';

// Shown in a template, where there is no post to read a rating from.
const PLACEHOLDER_RATING = 4;

/**
 * The rating of the post the block sits in, read from its rating term.
 *
 * @param {string} postType Post type from block context.
 * @param {number} postId   Post ID from block context.
 * @return {number|null|undefined} The rating, null when unrated, undefined without a post.
 */
function usePostRating(postType, postId) {
	const [termIds] = useEntityProp('postType', postType, TAXONOMY, postId);
	const terms = useSelect(
		(select) =>
			select(coreStore).getEntityRecords('taxonomy', TAXONOMY, {
				per_page: 20,
				context: 'view',
			}),
		[]
	);

	if (!postId || !Array.isArray(termIds)) {
		return undefined;
	}

	const term = (terms ?? []).find(
		(candidate) =>
			termIds.includes(candidate.id) &&
			ratingFromSlug(candidate.slug) !== null
	);

	return term ? ratingFromSlug(term.slug) : null;
}

export default function Edit({ attributes, setAttributes, context }) {
	const { linkToArchive } = attributes;
	const postRating = usePostRating(context.postType, context.postId);
	const rating = postRating === undefined ? PLACEHOLDER_RATING : postRating;
	const blockProps = useBlockProps({ className: 'starratr-rating' });

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Settings', 'starratr')}>
					<ToggleControl
						__nextHasNoMarginBottom
						label={__('Link to the rating archive', 'starratr')}
						help={__(
							'Links the stars to the list of posts with the same rating.',
							'starratr'
						)}
						checked={linkToArchive}
						onChange={(value) =>
							setAttributes({ linkToArchive: value })
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div {...blockProps}>
				{rating === null ? (
					<span className="starratr-rating__empty">
						{__('No rating', 'starratr')}
					</span>
				) : (
					<>
						<span
							className="starratr-rating__stars"
							aria-hidden="true"
						>
							{RATINGS.map((star) => (
								<span
									key={star}
									className={
										'starratr-star' +
										(star <= rating
											? ' starratr-star--on'
											: '')
									}
								>
									★
								</span>
							))}
						</span>
						<span className="starratr-rating__text">
							{sprintf(
								/* translators: 1: the post's rating, 2: the highest possible rating. */
								__('Rated %1$d out of %2$d', 'starratr'),
								rating,
								MAX
							)}
						</span>
					</>
				)}
			</div>
		</>
	);
}
