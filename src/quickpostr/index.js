/**
 * Registers the Rating chip with QuickPostr's composer.
 *
 * QuickPostr enqueues this script, and its registry before it, on pages that
 * render the composer.
 */
import { __ } from '@wordpress/i18n';

import { isEmpty, serialize } from '../rating';
import RatingChip from './RatingChip';

window.quickpostr?.registerExtension('rating', {
	label: __('Rating', 'starratr'),
	// After the built-in title (10), date (20) and location (25) chips.
	priority: 30,
	modes: ['status', 'photo', 'video', 'link'],
	initialValue: () => null,
	isEmpty,
	serialize,
	chip: RatingChip,
});
