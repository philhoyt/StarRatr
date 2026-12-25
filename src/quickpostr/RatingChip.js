import { useId, useRef } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

import { MAX, RATINGS, isRating, nextRating } from '../rating';

/**
 * "1 star", "4 stars".
 *
 * @param {number} rating Rating.
 * @return {string} Label.
 */
const starsLabel = (rating) =>
	sprintf(
		/* translators: %d: number of stars. */
		_n('%d star', '%d stars', rating, 'starratr'),
		rating
	);

/**
 * The five stars as a radio group. Selection follows focus: arrow keys move
 * and select in one step, and only the selected star (or the first, when none
 * is) is in the tab order.
 *
 * @param {Object}                   props
 * @param {number|null}              props.rating   Selected rating.
 * @param {(rating: number) => void} props.onChange Called with the new rating.
 * @param {boolean}                  props.disabled Whether the group is disabled.
 */
function StarRadioGroup({ rating, onChange, disabled }) {
	const buttons = useRef([]);
	const tabStop = rating ?? RATINGS[0];

	const onKeyDown = (event) => {
		const next = nextRating(rating, event.key);
		if (next === null) {
			return;
		}

		event.preventDefault();
		onChange(next);
		buttons.current[next]?.focus();
	};

	return (
		// The keys are handled once here for all five radios.
		// eslint-disable-next-line jsx-a11y/interactive-supports-focus
		<div
			className="starratr-chip__stars"
			role="radiogroup"
			aria-label={__('Rating', 'starratr')}
			onKeyDown={onKeyDown}
		>
			{RATINGS.map((star) => (
				<button
					key={star}
					ref={(node) => {
						buttons.current[star] = node;
					}}
					type="button"
					role="radio"
					className={
						'starratr-chip__star starratr-star' +
						(rating !== null && star <= rating
							? ' starratr-star--on'
							: '')
					}
					aria-checked={star === rating}
					aria-label={starsLabel(star)}
					tabIndex={star === tabStop ? 0 : -1}
					disabled={disabled}
					onClick={() => onChange(star)}
				>
					<span aria-hidden="true">★</span>
				</button>
			))}
		</div>
	);
}

/**
 * The Rating chip: a toggle in the composer's meta bar and a panel holding
 * the stars and a Clear button.
 *
 * @param {Object}                       props
 * @param {number|null}                  props.value    The rating, or null.
 * @param {(value: number|null) => void} props.setValue Sets the rating.
 * @param {boolean}                      props.isOpen   Whether this chip's panel is open.
 * @param {() => void}                   props.onToggle Opens or closes the panel.
 * @param {Object}                       props.context  Composer context.
 */
export default function RatingChip({
	value,
	setValue,
	isOpen,
	onToggle,
	context,
}) {
	const panelId = useId();
	const rating = isRating(value) ? value : null;
	const busy = Boolean(context?.busy);

	return (
		<div
			className={
				'qp-chip starratr-chip' + (isOpen ? ' qp-chip--open' : '')
			}
		>
			<div className="qp-chip__header">
				<button
					type="button"
					className={
						'qp-chip__toggle' +
						(rating !== null ? ' qp-chip__toggle--set' : '')
					}
					onClick={onToggle}
					aria-expanded={isOpen}
					aria-controls={panelId}
					aria-label={
						rating !== null
							? sprintf(
									/* translators: 1: the rating, 2: the highest possible rating. */
									__(
										'Rating: %1$d out of %2$d. Change it.',
										'starratr'
									),
									rating,
									MAX
								)
							: __('Add rating', 'starratr')
					}
					disabled={busy}
				>
					<span className="qp-chip__icon" aria-hidden="true">
						★
					</span>
					<span className="qp-chip__label">
						{rating !== null
							? `${rating}/${MAX}`
							: __('Rating', 'starratr')}
					</span>
				</button>
			</div>
			{isOpen && (
				<div className="qp-chip__panel" id={panelId}>
					<div className="qp-chip__panel-row">
						<StarRadioGroup
							rating={rating}
							onChange={setValue}
							disabled={busy}
						/>
						<button
							type="button"
							className="qp-chip__panel-action"
							onClick={() => setValue(null)}
							disabled={busy || rating === null}
						>
							{__('Clear', 'starratr')}
						</button>
					</div>
				</div>
			)}
		</div>
	);
}
