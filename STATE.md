# State
Updated: 2026-12-08 by Claude (Opus 5.5)

## Now
0.3.0 is the latest release (2026-10-04). It fixes Instagram embeds with account-name links (`instagram.com/{user}/p/{id}/`), adds x.com, converts only single-post links, and keeps a visible link in each embed. Since 2026-11-18 it runs on every site that runs Mai Performance Media, which delays the script the fixer adds until each embed nears the screen. Three dev or staging copies still run 0.2.1 or 0.2.2.

`develop` is ahead of 0.3.0 and unreleased: PUC 6.0, deployable-guard 1.2.0, CHANGES.md, and the fleet "current and consistent" pass (the fleet exclusion list in `.distignore` and `.gitattributes`, PHPStan at level 5 with an empty day-one baseline, `config.platform.php` pinned to `Requires PHP` 8.1).

## Next
- Release `develop` (fleet plan Group B, housekeeping), when Mike approves it. Non-paid: tag only, no GitHub Release.
- Confirm the site from the original Instagram support ticket has updated to 0.3.0, then tell the client the draft can be published. The site and ticket are in this file's git history before 2026-12-08.
- Decide whether to raise `Requires PHP` from 8.1 to 8.2. Web PHP per site is set in nginx and wasn't checked.

## Blocked / waiting on
Nothing.

## Verify
- `zsh ~/Plugins/.agents/audit.sh mai-embed-fixer` prints only the plugin name.
- `composer install && composer stan` reports no errors (do it in a throwaway copy, or rerun `composer install --no-dev && composer dump-autoload --no-dev` after).
- On a local copy with a post full of Instagram embeds, some with account-name links, render it with `wp eval` and check every `data-instgrm-permalink` is `/p/{id}/`. Load the rendered HTML with embed.js in headless Chrome. Every iframe should be taller than 2px.

## Gotchas
- Public repo: never name a client site, person or ticket here or in a commit.
- The [embed] shortcode's url is in its content or `src` attribute. Never read it from the output, where the first link can be a hashtag.
- Core's embed block stores `providerNameSlug`, never `provider`. Match on the url host instead.
- `wp ... --skip-themes` on Mai sites fatals in mai-performance-images (`mai_get_breakpoints()`). That's the flag, not a bug.
- Don't add SRI hashes to the Instagram or Twitter script tags. Both scripts change without notice and SRI would block them.
