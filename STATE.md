# State
Updated: 2026-12-30 by Claude (Opus 5.6)

## Now
0.3.2 is the latest release (tag `0.3.2`, 2026-12-30): on PHP older than 8.1 the plugin turns itself off with a Dashboard notice instead of a fatal. To make that work the code moved from `mai-embed-fixer.php` to `inc/functions.php` and `inc/classes/Network.php`, unchanged. Checked before release: embed output for Instagram, X, and other links is byte-identical to 0.3.1, and local pages with embeds load clean.

0.3.1 (tag `0.3.1`, 2026-12-09): the plugin updater moved to version 6.0, plus the fleet pass (exclusion lists, PHPStan level 5 with an empty baseline, `config.platform.php` pinned to `Requires PHP` 8.1). The 72 sites that run Mai Performance Media update themselves from the tag; no push. Smoke-tested on a local copy before release: a post with account-name, reels and plain Instagram links plus an `[embed]` shortcode rendered byte-identical to 0.3.0, and all four Instagram embeds loaded in headless Chrome with no JS errors.

## Next
- Confirm the site from the original Instagram support ticket has updated to 0.3.0, then tell the client the draft can be published. The site and ticket are in this file's git history before 2026-12-08.
- Decide whether to raise `Requires PHP` from 8.1 to 8.2. Web PHP per site is set in nginx and wasn't checked.

## Blocked / waiting on
Nothing.

## Verify
- `composer install && composer stan` reports no errors (do it in a throwaway copy, or rerun `composer install --no-dev && composer dump-autoload --no-dev` after).
- On a local copy with a post full of Instagram embeds, some with account-name links, render it with `wp eval` and check every `data-instgrm-permalink` is `/p/{id}/`. Load the rendered HTML with embed.js in headless Chrome. Every iframe should be taller than 2px.

## Gotchas
- Public repo: never name a client site, person or ticket here or in a commit.
- The [embed] shortcode's url is in its content or `src` attribute. Never read it from the output, where the first link can be a hashtag.
- Core's embed block stores `providerNameSlug`, never `provider`. Match on the url host instead.
- `wp ... --skip-themes` on Mai sites fatals in mai-performance-images (`mai_get_breakpoints()`). That's the flag, not a bug.
- Don't add SRI hashes to the Instagram or Twitter script tags. Both scripts change without notice and SRI would block them.
