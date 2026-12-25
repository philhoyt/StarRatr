# StarRatr

- Slug and text domain: `starratr`. Namespace: `StarRatr\`, PSR-4 under `includes/` (file name = class name).
- Main file: `starratr.php`. Version constant: `STARRATR_VERSION`. Versions also live in `package.json`, `readme.txt` (Stable tag) and `src/blocks/rating/block.json`.
- PHP minimum 8.1, WordPress minimum 6.7, tested up to 7.2.
- Distribution: GitHub releases with Plugin Update Checker (`lib/`, copied from `vendor/` by Composer, committed).
- Companion to QuickPostr; the contract is `EXTENSIONS.md` in that repository. Works without it.

## Commands

```bash
npm run build          # required after any change under src/
composer lint          # PHPCS
composer analyse       # PHPStan
npm run lint:js && npm run lint:css
npm run test:unit      # Jest
npm run test:php       # PHPUnit in wp-env (npm run env:start first)
```

## Rules

- The rating term is the source of truth. `starratr_rating` post meta is a mirror written only by `StarRatr\Meta`.
- A term's slug (`1-star`, `2-stars` … `5-stars`) is what maps it to a number.
- `package.json` pins `overrides.prettier` to `wp-prettier`. Do not remove it, or ESLint rejects WordPress paren spacing.
- Never add Claude as a co-author in commit messages.
