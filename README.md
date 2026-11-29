# Continuum NSFW Filter MediaWiki Extension

Applies the CCRS maturity tiers to pages and files. General content is unrestricted, X-canonical content uses a logged-out age confirmation stored in `ccrs-x-consent` for 30 days, and XXX content requires a logged-in user with the `Allow XXX content` profile opt-in.

Legacy `NSFW: true`, `Category:NSFW`, and `Category:NSFW Files` markers are treated as X-canonical. Use `Category:XXX` or an explicit XXX tier marker for the authenticated hard gate.

- __Replaces restricted media with the configured placeholder until the viewer is authorized.__
- __Keeps the legacy file blur preferences for users who want an additional local blur.__
- __Internationalized with translations for EN, ES, FR, DE, IT, KO, ZH, JA, PT, RU, UK.__

## Installation

1. Clone this repo into your MediaWiki `extensions/` directory.
2. Add to your `LocalSettings.php`:
   ```php
   wfLoadExtension( 'ContinuumNsfwFilter' );
