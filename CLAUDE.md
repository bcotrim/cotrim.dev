# CLAUDE.md

WordPress block theme **Azulejo** (`cotrim-azulejo`, child of **Twenty Twenty-Five**) for [cotrim.dev](https://cotrim.dev). Clean, crafted minimal: warm paper + ink, a single cobalt accent, Geist + JetBrains Mono, oversized tightly tracked display titles, light/dark that follows the OS unless the header toggle overrides it. The delight lives in micro-interactions, chiefly the azulejo tile wall on the home page and 404.

No build tooling: symlink into `wp-content/themes/` and activate.

## Architecture

1. **`theme.json`**: palette (`paper`, `sunk`, `ink`, `text`, `mute`, `line`, `line-strong`, `cobalt`, `glaze`) with **light** values, self-hosted font faces, layout sizes (content 680, wide 1080), `customTemplates` for `page-now`.
2. **`assets/css/craft.css`**: all visual rules. It aliases presets to short tokens (`--paper: var(--wp--preset--color--paper)` …) and flips the presets for dark mode twice, with the same values: under `@media (prefers-color-scheme: dark) { :root:not([data-theme="light"]) }` and under `:root[data-theme="dark"]`, so block styles and theme CSS switch together. Keep both blocks in sync. The theme toggle's label and icon state are CSS-only, keyed on `:root[data-theme]`. Code token colors (`--tok-*`) and `--todo` live here too. `--tile` is the Truchet tile SVG used as a CSS mask by `.craft-tile` and `.craft-glyph`. Pullquotes use the cobalt left rule, like quotes.
3. **`assets/js/craft.js`**: deferred vanilla IIFE. The theme toggle (`[data-craft-mode]`: flips Light ↔ Dark, sets `html[data-theme]`, stores `cotrim-theme` in `localStorage`; the inline head script seeds it from `prefers-color-scheme` when nothing is stored), the tile wall (`[data-craft-wall]`: pointer turns, load ripple, Shuffle/Tidy up button), code copy buttons plus focusable scroll regions, and the Portugal clock in the footer (`[data-craft-clock][data-tz]`).
4. **`functions.php`**: enqueue, the shortcode layer, content filters and post numbers.
   - A tiny inline script at `wp_head` priority 1 applies the stored `cotrim-theme` (or the OS preference when none is stored) to `html[data-theme]` before first paint and sets `html[data-js]` (the toggle stays hidden without JS).
   - It empties the parent's pluggable `twentytwentyfive_enqueue_styles()`, because TT25's style.css forces `!important` 1px link underlines.
   - Shortcodes: `[craft_years since]` (years since a start year, used in the hero), `[craft_year]` (current year, footer), `[craft_tiles cols rows missing caption]`, `[craft_nav]` (server-side `aria-current`), `[craft_posts count]`, `[craft_archive]` (year groups; uses the main query on archive/search, all posts on /blog/), `[craft_blog_intro]`, `[craft_post_meta]`, `[craft_post_dek]`, `[craft_post_tags]`, `[craft_post_nav]`.
   - Post numbers live in the `cotrim_number` meta and are assigned `max + 1` on first publish. A one-time backfill is guarded by the `cotrimdev_numbers_backfilled` option. These names are shared with the previous theme, so the data carries over.
   - Reading filters (single posts): core footnotes are copied into `span.craft-sidenote` after each `sup[data-fn]`, and h2–h4 get a leading `#` anchor (hanging in the margin, inline below 640px) with deduped ids. At ≥1240px `single` shows a sticky "Contents" box (`.craft-toc`, built by `craft.js` from the post's h2s, only when there are two or more) in the left gutter. `assets/og.png` is the link-preview card: a `jetpack_open_graph_tags` filter uses it everywhere except posts with a featured image. The `core/post-date` "modified" display falls back to the publish date when a page has never been edited.
   - Code highlighting depends on the **Syntax-highlighting Code Block** plugin. Its CSS is disabled; `craft.css` styles `.hljs-*`.
   - Jetpack Open Graph is forced on.

## Templates

`front-page` (hero + tile wall, which moves above the name below 860px; writing, building, now teaser, then the subscribe row), `home` (/blog/), `archive`, `search`, `index`, `single`, `page`, `page-now` (title, lede and "Updated" date; the facts live in the page content as `.craft-now-list` > `.craft-now-item` groups, edited in WordPress), `404` (tile wall first in markup, placed right on desktop, like the home hero). Parts: `header` (tile glyph + `cotrim.dev` mono wordmark, nav, theme toggle), `footer` (place + clock, links).

## Conventions

- Reference colors through tokens; never hardcode hex outside the dark-mode block in `craft.css`.
- Display type: h1/post titles use the `title` size, weight 580 and `-0.06em` tracking; the home name goes to 112px at `-0.08em`. One-word page titles end in a cobalt `.craft-stop` full stop.
- No shadows. Separation comes from hairlines and the `sunk` surface.
- Every animation needs a reduced-motion fallback (there's a global one at the end of `craft.css`; the JS skips the ripple).
- Don't reintroduce Query Loop blocks for post lists; extend the shortcodes instead.
- Unknown facts go in `<span class="craft-todo">TODO: …</span>`.
- Bump `Version` in `style.css` to cache-bust assets.

## Commands

- Lint: `php -l functions.php`
