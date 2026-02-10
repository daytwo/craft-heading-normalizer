# Heading Normalizer

Heading Normalizer is a Craft CMS 5 plugin that keeps heading levels consistent across templates and rich text output. It can enforce a single H1, prevent level skipping, and optionally normalize headings in the full HTML response.

## Features

- Twig helpers for headings and rich text normalization.
- Per-request state tracking (last heading level and H1 usage).
- CP settings for backtracking, skipping, and full-response normalization.
- Optional full-page HTML normalization without template changes.

## Requirements

- Craft CMS 5.x
- PHP 8.2+

## Installation (Craft Plugin Store)

1) Install the plugin from the Craft Plugin Store in the Control Panel.
2) Or via Composer:

```bash
composer require daytwo/heading-normalizer
./craft plugin/install heading-normalizer
```

## Enabling the plugin

Enable it in the control panel under Settings -> Plugins, or via project config.
Once enabled, the plugin auto-registers its Twig functions and response hooks.

## Settings (Control Panel)

- Enforce single H1
	- If enabled, a second request for H1 is bumped to the next valid level.
- Allow heading backtracking
	- If enabled, a later heading can move from a deeper level back to a higher level.
- Allow skipping heading levels
	- If enabled, a heading can jump multiple levels (for example h2 to h4).
- Normalize full HTML responses
	- Parses the full HTML response and rewrites heading tags according to the rules.
	- This runs after rendering and is the only enforcement point if you do not call helpers.
- Stream normalize above bytes
	- Switches to a streaming parser for responses larger than this size.
	- Set to 0 to always use DOM parsing.
- Skip normalization above bytes
	- Skips full-response normalization for responses larger than this size.
	- Set to 0 to disable the upper limit.
- Log normalization events
	- Logs when full-response normalization is skipped or switched to streaming due to size.

## Configuration file

You can override settings in plugins/heading-state/config.php:

```php
<?php

return [
		"enforceSingleH1" => true,
		"allowBacktracking" => false,
		"allowSkipping" => false,
		"normalizeResponse" => false,
		"streamingNormalizeBytes" => 500000,
		"maxNormalizeBytes" => 2000000,
		"logNormalization" => false,
];
```

Environment variables are supported for boolean values in CP.

## Usage (Twig)

### Resolve a safe heading tag

```twig
{% set headingTag = resolveHeading(2) %}
<{{ headingTag }} class="text-d2-xl font-semibold">
	{{ header }}
</{{ headingTag }}>
```

The helper uses the per-request state to decide the safest level based on your settings.

### Normalize rich text output

```twig
<div class="prose">
	{{ resolveRichTextHeading(entry.body) }}
</div>
```

Headings inside the HTML fragment are rewritten according to the current state.

### Optional state helpers

```twig
{{ resetHeadingSequence(0) }}
{{ pushHeadingState() }}
{{ popHeadingState() }}
```

Use these only when you want to manually control the heading sequence.

## Full-response normalization

If Normalize full HTML responses is enabled, the plugin parses the final HTML response
and rewrites all headings at the end of the request. This is useful when templates
render plain h1-h6 tags without calling helpers.

Notes:

- Only runs for site GET requests (not preview, not console, not non-HTML).
- Adds processing overhead on large pages.
- Large responses can switch to a streaming parser or be skipped entirely based on size settings.

## Behavior rules

The core rules are:

- Levels are clamped to h1-h6.
- Optional single H1 enforcement.
- Optional blocking of backtracking (h4 to h2).
- Optional blocking of skipping (h2 to h4).

These rules are applied by Twig helpers and/or full-response normalization.

## Performance considerations

- Twig helpers are fast and only process what you render.
- Full-response normalization uses DOM parsing and is more expensive.
- For best performance, prefer helpers unless you need a single enforcement point.

## Troubleshooting

- Headings are not changing: ensure the plugin is enabled and settings are set.
- Full-response normalization does nothing: confirm the response is HTML and status 200.
- Rich text headings unchanged: use resolveRichTextHeading or enable response normalization.

## Changelog

- 1.0.0: Initial release.

## License

This plugin is proprietary software. Usage requires a valid license purchased via the Craft CMS Plugin Store. See LICENSE for details.

## Support

For support, use the Craft Plugin Store support tab or contact Daytwo AS.
