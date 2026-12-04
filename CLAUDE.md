# CLAUDE.md

WordPress block theme **Cotrim Craft (Opus)** (`cotrim-craft-opus`, child of **Twenty Twenty-Five**) for [cotrim.dev](https://cotrim.dev). Clean, crafted minimal: warm paper + ink, a single cobalt accent, Geist + JetBrains Mono, OS-following light/dark. The delight lives in micro-interactions, chiefly the azulejo tile wall on the home page and 404.

No build tooling: symlink into `wp-content/themes/` and activate.

## Architecture

1. **`theme.json`**: palette (`paper`, `sunk`, `ink`, `text`, `mute`, `line`, `line-strong`, `cobalt`, `glaze`) with **light** values, self-hosted font faces, layout sizes (content 680, wide 1080), `customTemplates` for `page-now`.
2. **`assets/css/craft.css`**: all visual rules. It aliases presets to short tokens (`--paper: var(--wp--preset--color--paper)` …) and flips the presets for dark mode under `@media (prefers-color-scheme: dark) { :root:root { --wp--preset--color--*: … } }`, so block styles and theme CSS switch together. Code token colors (`--tok-*`) and `--todo` live here too. `--tile` is the Truchet tile SVG used as a CSS mask by `.craft-tile`, `.craft-glyph` and the pullquote mark.
3. **`assets/js/craft.js`**: deferred vanilla IIFE. The tile wall (`[data-craft-wall]`: pointer turns, load ripple, Shuffle/Tidy up button), code copy buttons plus focusable scroll regions, and the Portugal clock in the footer (`[data-craft-clock][data-tz]`).
4. **`functions.php`**: enqueue, the shortcode layer, content filters and post numbers.
   - It empties the parent's pluggable `twentytwentyfive_enqueue_styles()`, because TT25's style.css forces `!important` 1px link underlines.
   - Shortcodes: `[craft_tiles cols rows missing caption]`, `[craft_nav]` (server-side `aria-current`), `[craft_posts count]`, `[craft_archive]` (year groups; uses the main query on archive/search, all posts on /blog/), `[craft_blog_intro]`, `[craft_post_meta]`, `[craft_post_dek]`, `[craft_post_tags]`, `[craft_post_nav]`.
   - Post numbers live in the `cotrim_number` meta and are assigned `max + 1` on first publish. A one-time backfill is guarded by the `cotrimdev_numbers_backfilled` option. These names are shared with the previous theme, so the data carries over.
   - Reading filters (single posts): core footnotes are copied into `span.craft-sidenote` after each `sup[data-fn]`, and h2–h4 get `#` anchors with deduped ids.
   - Code highlighting depends on the **Syntax-highlighting Code Block** plugin. Its CSS is disabled; `craft.css` styles `.hljs-*`.
   - Jetpack Open Graph is forced on.

## Templates

`front-page` (hero + tile wall, writing, building, now teaser), `home` (/blog/), `archive`, `search`, `index`, `single`, `page`, `page-now` (editable TODO scaffold + post content), `404`. Parts: `header` (glyph + name, nav), `footer` (place + clock, links).

## Conventions

- Reference colors through tokens; never hardcode hex outside the dark-mode block in `craft.css`.
- No shadows. Separation comes from hairlines and the `sunk` surface.
- Every animation needs a reduced-motion fallback (there's a global one at the end of `craft.css`; the JS skips the ripple).
- Don't reintroduce Query Loop blocks for post lists; extend the shortcodes instead.
- Unknown facts go in `<span class="craft-todo">TODO: …</span>`.
- Bump `Version` in `style.css` to cache-bust assets.

## Commands

- Lint: `php -l functions.php`
