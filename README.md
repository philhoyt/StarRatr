# StarRatr

[![CI](https://github.com/philhoyt/StarRatr/actions/workflows/ci.yml/badge.svg)](https://github.com/philhoyt/StarRatr/actions/workflows/ci.yml)

Rate a post from one to five stars. The rating is a taxonomy term, so each rating has an archive and can filter a Query Loop, and it is mirrored to post meta so posts can be ordered by rating.

- **Taxonomy** `starratr_rating` on posts, with five fixed terms: `1-star`, `2-stars`, `3-stars`, `4-stars`, `5-stars`. Archives live at `/rating/4-stars/`.
- **Post meta** `starratr_rating`, an integer from 1 to 5 that always equals the term. The plugin writes it; nothing else can.
- **Block** `starratr/rating` ("Rating"), for templates and Query Loops: five stars and the text "Rated 4 out of 5" for screen readers, with an optional link to the rating's archive. It prints nothing for an unrated post.
- **QuickPostr chip**: with [QuickPostr](https://github.com/philhoyt/QuickPostr) 0.21.0 or later active, the composer gets a Rating chip in all four modes.

A post has one rating. Assigning a second replaces the first, whichever way it is assigned.

## Requirements

- WordPress 6.7 or later
- PHP 8.1 or later
- QuickPostr 0.21.0 or later for the composer chip. Everything else works without it.

## Installation

1. Download `starratr.zip` from the [Releases](https://github.com/philhoyt/StarRatr/releases) page.
2. Upload it under Plugins > Add New > Upload Plugin and activate it.

Updates are delivered through GitHub releases with the Plugin Update Checker library.

## Usage

### Rating a post

- **In the QuickPostr composer**: open the Rating chip and pick a star. Arrow keys move between stars, Home and End jump to one and five, and Clear removes the rating.
- **In the block editor**: open the Ratings panel in the post sidebar and choose one of the five terms.
- **In code**: `wp_set_object_terms( $post_id, array( $term_id ), 'starratr_rating' )`.

Anyone who can edit posts can rate one. Only administrators can rename or delete the five terms, and nobody can add a sixth.

### Showing the rating

Add the **Rating** block to a single-post template or inside a Query Loop's Post Template. Turn on "Link to the rating archive" in the block settings to link the stars to `/rating/{term}/`.

### Query Loop: only posts with a given rating

1. Select the Query Loop block.
2. In the block settings, open **Filters**, add **Taxonomies**, and pick one or more terms under **Ratings**.

The same filter in PHP:

```php
new WP_Query(
	array(
		'tax_query' => array(
			array(
				'taxonomy' => 'starratr_rating',
				'field'    => 'slug',
				'terms'    => array( '4-stars', '5-stars' ),
			),
		),
	)
);
```

### Query Loop: order by rating

The core Query Loop block has no control for ordering by a custom field. Two ways to get it:

**With the [Query Loop Order](https://github.com/philhoyt/Query-Loop-Order) plugin.** Select the Query Loop, open the Ordering panel, and add a sort rule on the custom field `starratr_rating`, compared as a number.

**With a filter.** This orders every Query Loop on the page with the slug `top-rated`, highest rating first:

```php
add_filter(
	'query_loop_block_query_vars',
	function ( array $query ): array {
		if ( is_page( 'top-rated' ) ) {
			$query['meta_key'] = 'starratr_rating';
			$query['orderby']  = array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			);
		}
		return $query;
	}
);
```

The filter runs on the front end only; the editor preview keeps the block's own order.

Ordering a query by `meta_key` leaves out every post that has no value for that key. A query ordered this way lists rated posts only.

In PHP:

```php
new WP_Query(
	array(
		'meta_key' => 'starratr_rating',
		'orderby'  => 'meta_value_num',
		'order'    => 'DESC',
	)
);
```

## Development

```bash
composer install       # PHP tooling; copies Plugin Update Checker into lib/
npm install
npm run build          # or: npm start

composer lint          # PHPCS with WordPress Coding Standards
composer analyse       # PHPStan
npm run lint:js
npm run lint:css
npm run test:unit      # Jest

npm run env:start      # WordPress 7.2 on PHP 8.1 in Docker (wp-env)
npm run test:php       # PHPUnit integration tests, in the wp-env tests site
```

If ports 8888 and 8889 are taken, set `port` and `testsPort` in a `.wp-env.override.json`, which is ignored by git.

The integration tests run without QuickPostr: `tests/stubs/quickpostr-functions.php` stands in for its registration function.

## Releases

Push a version tag to trigger the release workflow:

```bash
git tag v0.1.0 && git push origin v0.1.0
```

The workflow builds the assets, creates `starratr.zip` and publishes a GitHub release with it.

## Uninstalling

Deleting the plugin removes its one option, `starratr_version`. Rating terms and the `starratr_rating` post meta stay, so reinstalling brings every rating back. To remove them too, add this to `wp-config.php` before deleting the plugin:

```php
define( 'STARRATR_REMOVE_DATA', true );
```

## Limitations

- Whole stars only, on the `post` post type only.
- A slug is what makes a term a rating. A term whose slug an administrator changes away from `1-star` … `5-stars` stops counting as one.
- The composer chip sets a rating on a new post. Change a rating later in the block editor.
- Not tested on multisite.
