=== StarRatr ===
Contributors: philhoyt
Tags: rating, stars, review, taxonomy, block
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rate posts from one to five stars, stored as a taxonomy.

== Description ==

StarRatr adds a rating of one to five whole stars to posts.

* The rating is a term in the `starratr_rating` taxonomy. Each of the five terms has an archive at `/rating/{term}/` and can filter a Query Loop.
* The rating is mirrored to the `starratr_rating` post meta as an integer, so a query can order posts by rating.
* The Rating block shows five stars and the text "Rated 4 out of 5" for screen readers. It can link to the rating's archive.
* With QuickPostr 0.21.0 or later active, the front-end composer gets a Rating chip.

A post has one rating. Assigning a second replaces the first.

Ordering a query by the meta leaves unrated posts out of the result. The core Query Loop block has no control for ordering by a custom field; the README on GitHub shows two ways to add one.

== Installation ==

1. Download `starratr.zip` from the Releases page on GitHub.
2. Upload it under Plugins > Add New > Upload Plugin.
3. Activate the plugin.

== Frequently Asked Questions ==

= Does it need QuickPostr? =

No. Without QuickPostr, set a rating in the Ratings panel of the block editor. QuickPostr adds the composer chip.

= Who can rate a post? =

Anyone who can edit posts. Only administrators can rename or delete the five rating terms, and nobody can add more.

= What happens to ratings when I delete the plugin? =

They stay. Deleting the plugin removes only its own option. Define `STARRATR_REMOVE_DATA` as true in `wp-config.php` before deleting to remove the terms and the meta as well.

== Changelog ==

= 0.1.2 =
* The Rating chip has a translatable name in QuickPostr's Chip Order setting (QuickPostr 0.24.0 or later).

= 0.1.1 =
* Hovering a star in the composer chip previews the rating: that star and the ones before it light up.

= 0.1.0 =
* Initial release: rating taxonomy with five fixed terms, post meta mirror, Rating block, QuickPostr composer chip.
