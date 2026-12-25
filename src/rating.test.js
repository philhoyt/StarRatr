import {
	isEmpty,
	isRating,
	nextRating,
	ratingFromSlug,
	serialize,
} from './rating';

describe('isEmpty', () => {
	it.each([1, 2, 3, 4, 5])('is false for %d', (value) => {
		expect(isEmpty(value)).toBe(false);
	});

	it.each([null, undefined, '', 0, 6, -1, 2.5, '3', NaN, [], {}])(
		'is true for %p',
		(value) => {
			expect(isEmpty(value)).toBe(true);
		}
	);
});

describe('serialize', () => {
	it('sends the rating as an integer', () => {
		expect(serialize(4)).toBe(4);
		expect(Number.isInteger(serialize(1))).toBe(true);
	});

	it('sends nothing for a value that is not a rating', () => {
		expect(serialize(null)).toBeUndefined();
		expect(serialize(0)).toBeUndefined();
		expect(serialize(6)).toBeUndefined();
		expect(serialize('4')).toBeUndefined();
	});

	it('agrees with isEmpty for every value', () => {
		[null, 0, 1, 3, 5, 6, '2'].forEach((value) => {
			expect(serialize(value) === undefined).toBe(isEmpty(value));
		});
	});
});

describe('isRating', () => {
	it('accepts whole numbers from 1 to 5 only', () => {
		expect([0, 1, 5, 6, 1.5].map(isRating)).toEqual([
			false,
			true,
			true,
			false,
			false,
		]);
	});
});

describe('nextRating', () => {
	it('moves up with Right and Down', () => {
		expect(nextRating(2, 'ArrowRight')).toBe(3);
		expect(nextRating(2, 'ArrowDown')).toBe(3);
	});

	it('moves down with Left and Up', () => {
		expect(nextRating(3, 'ArrowLeft')).toBe(2);
		expect(nextRating(3, 'ArrowUp')).toBe(2);
	});

	it('wraps at both ends', () => {
		expect(nextRating(5, 'ArrowRight')).toBe(1);
		expect(nextRating(1, 'ArrowLeft')).toBe(5);
	});

	it('starts from an end when nothing is selected', () => {
		expect(nextRating(null, 'ArrowRight')).toBe(1);
		expect(nextRating(null, 'ArrowLeft')).toBe(5);
	});

	it('jumps with Home and End', () => {
		expect(nextRating(3, 'Home')).toBe(1);
		expect(nextRating(3, 'End')).toBe(5);
	});

	it('ignores other keys', () => {
		expect(nextRating(3, 'Tab')).toBeNull();
		expect(nextRating(3, 'a')).toBeNull();
	});
});

describe('ratingFromSlug', () => {
	it('reads the five seeded slugs', () => {
		expect(
			['1-star', '2-stars', '3-stars', '4-stars', '5-stars'].map(
				ratingFromSlug
			)
		).toEqual([1, 2, 3, 4, 5]);
	});

	it('rejects anything else', () => {
		['1-stars', '2-star', '6-stars', '0-stars', 'great', ''].forEach(
			(slug) => {
				expect(ratingFromSlug(slug)).toBeNull();
			}
		);
	});
});
