# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

WordPress block theme (`cotrimdev-console`, child of **Twenty Twenty-Five**) for [cotrim.dev](https://cotrim.dev). The visual direction follows the **Cotrim design system** (the `cotrim-design` skill): a neutral charcoal surface (`#0D0D0D` bg, Geist + JetBrains Mono), hairline borders, a single phosphor-green accent (`#3FE07B`) used sparingly. Terminal voice (`~ $` prompts, mono labels, numbered posts) without fake-terminal chrome. Dark-only, no theme toggle.

No build tooling: copy/symlink into `wp-content/themes/` and activate.

## Architecture

Visual + content rendering is split across four systems — understand their division of labor before editing:

1. **`theme.json`** — FSE tokens. Palette slugs (`bg`, `surface`, `ink`, `mute`, `dim`, `faint`, `line`, `line-bold`, `green`, `blue`, `amber`, `pink` — `blue` holds cyan, `pink` holds violet; slugs kept for back-compat), Geist + JetBrains Mono font families (self-hosted variable woff2 in `assets/fonts/`, loaded only via `fontFace` with `file:./` paths; OFL licenses sit next to them), 4px-based spacing scale, and block-level defaults. Colors flow out as `var(--wp--preset--color--*)` custom properties. Registers `customTemplates` for `page-projects` and `page-now`.

2. **`assets/css/terminal.css`** — all visual system rules. Scoped under `.cotrimdev-retro-theme` (body class added by `cotrimdev_body_class()` in `functions.php`) so nothing leaks into wp-admin. Defines CSS custom properties that alias the theme.json presets (`--bg: var(--wp--preset--color--bg)` …) plus derived tokens (`--green-wash`, `--glow`, radii, motion) — use these inside CSS, use `var(--wp--preset--color--*)` inside block markup. Contains all the chrome/layout classes: `.con-shell`, `.con-status`, `.con-prompt`, `.con-eyebrow`, `.con-postlist`, `.con-badge`, `.con-kv`, `.con-project-card`, `.con-now-grid`, `.con-404-*`, the reading view (`.con-rail`, `.con-sidenote`, `.con-anchor`, footnotes, image-list gallery grid), the `.hljs-*` token colors, plus `@keyframes con-pulse`, `con-blink` and `con-progress`. The filename is historical — do not rename without also bumping the enqueue handle in `functions.php`.

3. **`assets/js/console.js`** — vanilla IIFE, no framework. Behaviors: live `uptime` tick (`[data-con-uptime]`, driven by `data-since`) and Lisbon clock (`[data-con-clock][data-tz]`, `Intl.DateTimeFormat`); active-nav marker via `is-current` (single posts mark `blog`); blog tag filter (`.con-chip[data-filter]` with `aria-pressed`, shareable via `?tag=` read on load and written with `history.replaceState`, plus a `.con-empty` "no posts tagged X yet" state); reading-progress JS fallback (the bar is CSS `animation-timeline: scroll(root)`; JS only runs when that is unsupported); the ⌘K palette loader; the hero boot + portrait + 404 glyph hooks. Pulse and caret are CSS-only.
   - **⌘K palette** — `assets/js/palette.js` + `assets/css/palette.css`, lazy-loaded by `initPalette()` on ⌘K / Ctrl-K / `/` (when not typing) or the header `[data-palette-open]` button (`hidden` until JS unhides it; `[data-palette-key]` shows ⌘K or "ctrl K"). Data comes from `window.cotrimPalette` (`posts`, `links`, `blog`, `assets`), printed by `cotrimdev_palette_data()` via `wp_add_inline_script`; `palette.js` attaches `cotrimPalette.open`. History lives in `sessionStorage`. The `rm -rf` egg links the post with slug `the-day-an-ai-agent-wiped-my-branch` when it exists.
   - **ASCII WebGL** — `assets/js/ascii.js` (raw WebGL, no deps) exposes `window.cotrimAscii` (`mount`, `fromAsciiText`, `fromText`). Enqueued only on `is_front_page() || is_404()` as a dependency of `console.js`. The portrait mounts when the boot reveals `[data-con-portrait]` (83-column grid, same density as `assets/portrait.txt`) and fades the text `pre` via `.is-gl`; the 404 renders `[data-con-glyph]` from its own text and fades the span on `.is-live`. No WebGL or reduced motion → the text animation / static text stays.

4. **`functions.php`** — enqueue order (parent style → child style → terminal.css → [ascii.js] → console.js + inline palette data), content filters, post-number meta, **and** the shortcode layer. The block templates defer post-list rendering to shortcodes instead of Query Loop blocks, because the Console row (post number, excerpt, year grouping, primary tag badge) cannot be expressed in stock Post Template children. Shortcodes live here:
    - `[con_postlist count="N"]` — flat recent posts (home)
    - `[con_archive_header]`, `[con_archive_list]` — blog archive with year groups
    - `[con_post_rail]` (sticky left-gutter meta rail), `[con_post_breadcrumbs]` (renders the `~ $ cd ..` back link), `[con_post_meta]`, `[con_post_dek]`, `[con_post_tags]`, `[con_post_prevnext]` — single-post chrome
    - `[con_portrait]` — `div[data-con-portrait][role=img]` wrapping an `aria-hidden` `pre` of `assets/portrait.txt`
  
   The shared helpers `cotrimdev_render_row()`, `cotrimdev_post_number()`, `cotrimdev_reading_time()`, `cotrimdev_primary_tag()` feed all of these.

   **Post numbers** live in the `cotrim_number` post meta (integer, `show_in_rest`). A post gets `max + 1` on its first publish and is never renumbered. A one-time backfill (guarded by the `cotrimdev_numbers_backfilled` option) assigns 1..N by date when no post has the meta yet. `cotrimdev_post_number()` reads the meta and falls back to the date order.

   **Reading-view filters** (single posts only): `cotrimdev_sidenotes()` on `render_block_core/post-content` copies each core Footnotes entry (`ol.wp-block-footnotes li`, minus the ↩ backlink) into an inline `span.con-sidenote[role=note]` after its `sup[data-fn]`; `cotrimdev_heading_anchor()` on `render_block_core/heading` adds `#` anchors to h2–h4 and generates deduped ids when missing (reset per post-content render). At ≥1240px the rail and sidenotes sit in the gutters outside the 720px column and the inline back link, meta strip and footnote list hide; below that the normal footnote list shows.

   **Code highlighting** depends on the **Syntax-highlighting Code Block (with Server-side Rendering)** plugin (`syntax-highlighting-code-block`, highlight.php classes). Its bundled theme CSS is disabled with the `syntax_highlighting_code_block_styling` filter; `terminal.css` supplies the structural rules and Cotrim token colors. Code blocks need plain `<pre class="wp-block-code"><code>` markup for the plugin to match.

### Templates & parts

- `templates/front-page.html` — home (whoami + ASCII portrait + recent posts shortcode + project rows reusing `.con-postlist`)
- `templates/home.html` — blog archive page (prompt + H1 shortcode + filter pills + year-grouped list shortcode)
- `templates/archive.html` — category/tag archives (same list shortcode)
- `templates/single.html` — post reading view (shortcodes for rail, back link, meta, dek, tags, prev/next; `[data-con-progress]` bar sits between header and article)
- `templates/page-projects.html`, `templates/page-now.html` — custom page templates, registered via `customTemplates` in theme.json
- `templates/404.html` — giant `404` numeral (`[data-con-glyph]`, WebGL glyphs when available) + `cd` chips
- `parts/header.html` — sticky bar: `~ $ cotrim.dev` mark with blinking caret | `.con-shell-end` flex group with the WP navigation block (no overlay menu) and the ⌘K palette button
- `parts/footer.html` — `● online` + live uptime, `portugal · <time data-con-clock>`, and the version string (keep it in sync with `style.css` `Version` and `theme.json` `custom.version`)

### Post taxonomy expectations

Posts must be tagged with one of **`essay`**, **`note`**, or **`link`** — the row colors and filter pills depend on those exact slugs. `cotrimdev_primary_tag()` picks the first matching one, falling back to `essay`.

## Conventions

- **Don't reintroduce Query Loop blocks for the post list.** The current row grid (number, reading time, tag color, year-grouped) is not expressible without post-processing. Extend the shortcodes instead, or wrap in a block binding if a future need warrants it.
- **Colors**: reference palette slugs through `var(--wp--preset--color--<slug>)` in block markup, and the matching `var(--<slug>)` in `terminal.css`. Do not hardcode hex.
- **No drop shadows** — separation comes from hairlines (`--line`, `--line-bold`) and background contrast. The only `box-shadow`s allowed are the phosphor `--glow` (interactive card hover) and the `--focus` ring.
- **Pulse dots** must animate `opacity` only (`@keyframes con-pulse`), never `transform: scale` — it causes baseline jitter next to monospace text.
- **Fonts**: self-hosted latin variable woff2 in `assets/fonts/`. Keep the `fontFace` block in `theme.json` in sync with the files; no third-party font requests or preconnects.
- **Editor experience**: most content is in raw `wp:html` blocks or shortcodes, so the Site Editor shows placeholder text for those sections — this is intentional. The reading view (`single.html`) is still block-editable via `wp:post-content`.

## Commands

No npm, no composer, no build step:

- **Deploy locally**: symlink repo into `wp-content/themes/cotrimdev-console/` (directory name must match `style.css`'s `Text Domain` if you slug-match, otherwise any name), make sure **Twenty Twenty-Five** is installed, activate.
- **Cache-bust CSS/JS**: bump `Version:` in `style.css` — assets inherit that via `$theme->get('Version')` in `functions.php`.
- **Lint PHP**: `php -l functions.php` from the theme root. Without a native `php`, use the Studio site: `cd ~/Studio/cotrim-dev && studio wp eval 'token_get_all(file_get_contents("wp-content/themes/cotrimdev-console/functions.php"), TOKEN_PARSE); echo "ok";'`.
