/**
 * The rating value, shared by the composer chip and the block editor.
 *
 * A rating is a whole number from MIN to MAX; "no rating" is null.
 */

export const MIN = 1;
export const MAX = 5;

/** Every rating, lowest first. */
export const RATINGS = [1, 2, 3, 4, 5];

/**
 * Whether a value is a rating.
 *
 * @param {unknown} value Anything.
 * @return {boolean} True for an integer from MIN to MAX.
 */
export function isRating(value) {
	return Number.isInteger(value) && value >= MIN && value <= MAX;
}

/**
 * Whether the composer should leave the value out of the request.
 *
 * @param {unknown} value The chip's value.
 * @return {boolean} True unless the value is a rating.
 */
export function isEmpty(value) {
	return !isRating(value);
}

/**
 * The value sent as `quickpostr_ext.rating`.
 *
 * @param {unknown} value The chip's value.
 * @return {number|undefined} The rating, or undefined to send nothing.
 */
export function serialize(value) {
	return isRating(value) ? value : undefined;
}

/**
 * The rating a key press moves a radio group to.
 *
 * Follows the radio group pattern: Right and Down go up one and wrap, Left
 * and Up go down one and wrap, Home and End jump to the ends. With nothing
 * selected, forward keys start at MIN and backward keys at MAX.
 *
 * @param {number|null} current The selected rating, or null.
 * @param {string}      key     `KeyboardEvent.key`.
 * @return {number|null} The new rating, or null when the key is not handled.
 */
export function nextRating(current, key) {
	const selected = isRating(current) ? current : null;
	const up = selected === null || selected === MAX ? MIN : selected + 1;
	const down = selected === null || selected === MIN ? MAX : selected - 1;
	const moves = {
		ArrowRight: up,
		ArrowDown: up,
		ArrowLeft: down,
		ArrowUp: down,
		Home: MIN,
		End: MAX,
	};

	return Object.hasOwn(moves, key) ? moves[key] : null;
}

/**
 * The rating a term slug stands for: `1-star`, `2-stars` … `5-stars`.
 *
 * @param {string} slug Term slug.
 * @return {number|null} The rating, or null for any other slug.
 */
export function ratingFromSlug(slug) {
	const match = /^([1-5])-stars?$/.exec(String(slug));
	if (!match) {
		return null;
	}

	const rating = Number(match[1]);
	const expected = rating === 1 ? '1-star' : `${rating}-stars`;

	return slug === expected ? rating : null;
}
