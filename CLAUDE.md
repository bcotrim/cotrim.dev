# CLAUDE.md

Guidance for Claude Code when working in this repository.

## Project

**Cotrim Editorial (Opus)** (`cotrim-editorial-opus`): a reading-first block theme for cotrim.dev, child of **Twenty Twenty-Five**. A personal publication: posts are numbered issues, each with a generated azulejo tile. Paper/ink palette with one azulejo-cobalt accent, follows `prefers-color-scheme` (no toggle). Newsreader + JetBrains Mono, self-hosted.

No build step: symlink or copy into `wp-content/themes/cotrim-editorial-opus/` and activate.

## Architecture

1. **`theme.json`**: palette (`paper`, `ink`, `text`, `mute`, `rule`, `accent`, `accent-wash`, `code`, `tile`, `tile-ink`, `tile-wash`), the two font families (`fontFace` with `file:./assets/fonts/…`), `blockGap: 0` (spacing lives in CSS), `customTemplates` for `page-now`.
2. **`style.css`**: the theme header **and** every visual rule. Short aliases on `:root` (`--paper: var(--wp--preset--color--paper)` …); dark mode overrides the `--wp--preset--color--*` values under `html:root` in a `prefers-color-scheme: dark` query, so update both places when changing a color. It is inlined into `<head>` (WordPress `path` style data + `styles_inline_size_limit` raised to 40 KB in `functions.php`). Keep it under that limit or it silently falls back to a blocking `<link>`.
3. **`assets/js/editorial.js`**: deferred vanilla IIFE. Lisbon clock (`[data-clock]`), wall caption on hover/focus (`[data-wall]`, `[data-caption]`), and on posts (`[data-article]`): the `--read` progress variable on `<html>`, the "In this issue" contents list built from `h2[id]` with IntersectionObserver scrollspy, focusable scrolling tables, and code copy buttons.
4. **`functions.php`**: enqueue (dequeues the parent stylesheet, removes wp-emoji), Jetpack OG on, syntax-highlighting plugin CSS off, archive title prefix removed, and the shortcode layer used by the templates (always inside `wp:html` blocks, never `wp:shortcode`, which wraps output in `<p>`):
   - `[ed_mark]`, `[ed_nav]` (Now link only when a page with slug `now` exists), `[ed_clock]`
   - `[ed_wall]` (3×3: last ≤8 issues chronologically, a ghost "next" tile, blanks), `[ed_wall broken="1"]` for the 404
   - `[ed_lead]`, `[ed_index count offset group archive]`, `[ed_archive_dek]`
   - `[ed_post_kicker]`, `[ed_post_rail]`, `[ed_post_dek]`, `[ed_post_end]` (end tile, tags, prev/next), `[ed_updated]`

### Tiles

`cotrimed_tile( $seed, $class )` returns an inline SVG: a deterministic LCG picks a corner, edge and rosette motif, drawn four times at 90° rotations inside `<g class="m">` (CSS animates `.m`; never put a CSS transform on the inner rotated groups). Shapes use classes `f0` (glaze), `f1` (ink), `f2` (wash), colored via `--t-bg/--t-ink/--t-wash`; hovering a link inverts them. Seed 0 is the site mark, 404 is the fallen tile. Changing the generator changes every issue's tile.

### Post numbers

Shared with the other cotrim themes: `cotrim_number` post meta, assigned `max + 1` on first publish, one-time backfill guarded by the `cotrimdev_numbers_backfilled` option. Don't rename either key. Shown as `No. 004`.

### Reading-view filters

`cotrimed_sidenotes()` copies core footnotes into `span.ed-sidenote` after each `sup[data-fn]` (floated into the right margin at ≥78rem, where the footnote list hides). `cotrimed_heading_anchor()` adds `§` anchors and deduped ids to h2–h4 on singular views.

## Templates

`front-page` (hero + wall, lead issue, index, work), `home` (/blog/ index, year groups), `archive` (tag/category), `single`, `page`, `page-now` (post content + `cotrim-editorial-opus/now` pattern with `TODO` marks), `404`. Parts: `header`, `footer`.

## Conventions

- No Query Loop blocks for post lists: extend the shortcodes.
- No hardcoded hex in templates; CSS uses the aliases.
- Every animation sits inside `prefers-reduced-motion: no-preference`.
- `TODO:` marks any fact not confirmed by Bernardo (project years and links, /now items).

## Commands

- Lint: `php -l functions.php`
- Cache-bust: bump `Version` in `style.css`.
