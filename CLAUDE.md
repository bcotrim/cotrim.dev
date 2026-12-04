# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

WordPress block theme **Cotrim Phosphor (Opus)** (`cotrim-phosphor-opus`, child of **Twenty Twenty-Five**) for [cotrim.dev](https://cotrim.dev). Direction: the site is a session on a CRT terminal. Phosphor bloom and scanlines, a first-visit boot screen, BBS menus with reverse-video lightbar selection, teletext page codes in the header (`P100` home, `P200` writing, `P300` now, `P404`), and 80s-manual section numbering in posts. Monochrome: one phosphor colour per tube, hierarchy comes from brightness (`dim` → `ink` → `hi`), reverse video and double-line borders.

No build tooling: copy/symlink into `wp-content/themes/` and activate.

## Architecture

1. **`theme.json`** — palette slugs `bg`, `code`, `surface`, `line`, `dim`, `ink`, `hi` (P1 green values, used by the editor), font families `mono` (JetBrains Mono) and `display` (VT323), self-hosted in `assets/fonts/` via `fontFace` with OFL licenses alongside. Registers the `page-now` custom template.

2. **`assets/css/phosphor.css`** — every visual rule. `:root` re-declares the `--wp--preset--color--*` presets per tube (`:root[data-phosphor="p3"]`, `p4`) and aliases them as `--bg`, `--ink`, `--hi`… Use `var(--ink)` etc. in CSS. `--bloom` is the glow text-shadow, applied to display type only (not body text: page-wide text-shadow cost ~1s of paint in Lighthouse). `[data-fx="off"]` removes bloom, scanlines and the rolling band. Body class `phos`.
   - CRT layers: `body::after` scanlines + vignette, `body::before` rolling refresh band (motion only), `html.phos-boot::after` pre-paint cover for the boot screen, `html.phos-warm::after` slit power-on overlay for a first visit that lands on any other page.
   - Never animate `transform`/`filter` on page content on load: scaling `.wp-site-blocks` suppressed LCP entirely. Load effects live on overlays.

3. **`assets/js/phosphor.js`** — vanilla IIFE, deferred. Setup panel (`[data-phos-setup]` radios → `localStorage.phos` `{tube, fx, keys, booted}` → `data-phosphor` / `data-fx` / `data-keys` on `<html>`, fires `phos-change`, degauss class on tube change), Lisbon clock + uptime, single-key hotkeys (`h`/`b`/`n` from `.phos-nav [data-phos-key]`, `/` and ⌘K for the palette; all single keys obey `data-keys="off"` for WCAG 2.1.4), blog tag filter, reading-progress fallback, contents rail for posts, tabindex on overflowing code/tables, palette loader, boot POST screen, then the WebGL portrait and 404 glyph.
   - `cotrimdev_head_flags()` in `functions.php` prints the inline head script that applies saved settings before first paint and sets `phos-motion` (unless reduced motion) and `phos-boot` (front page) or `phos-warm` (elsewhere) until `booted` is saved.
   - **ASCII WebGL** — `assets/js/ascii.js` exposes `window.cotrimAscii` (`mount`, `fromAsciiText`, `fromText`), front page and 404 only. Colours come from the container's `--ink`/`--hi` and refresh on `phos-change`.
   - **⌘K palette** — `assets/js/palette.js` + `assets/css/palette.css`, lazy-loaded; data from `window.cotrimPalette` (`cotrimdev_palette_data()`).

4. **`functions.php`** — enqueue (phosphor.css, deferred ascii.js + phosphor.js, inline palette data), font preloads + meta description, emoji script removed, content filters, post numbers and the shortcode layer. Templates call shortcodes inside `wp:html` blocks; do not use `wp:shortcode` blocks (`wpautop` mangles the output).
   - `[phos_header]` — page code, mark, nav (`aria-current` set server-side), clock, setup panel, palette button, reading-progress bar on posts.
   - `[con_postlist count]`, `[con_archive_header]`, `[phos_filter]` (renders only when tags have posts), `[con_archive_list archive]` — rows from `cotrimdev_render_row()` (number, title, dot leader, date, read time; `data-tag` holds all tag slugs).
   - `[con_post_rail]` (≥1240px gutter: number, date, read time, contents), `[con_post_breadcrumbs]`, `[con_post_meta]`, `[con_post_dek]`, `[con_post_tags]`, `[con_post_prevnext]`, `[con_portrait]`, `[phos_404_path]`, `[phos_modified]`.
   - **Post numbers** live in `cotrim_number` post meta: `max + 1` on first publish, never renumbered, one-time backfill guarded by `cotrimdev_numbers_backfilled`.
   - **Reading-view filters**: `cotrimdev_sidenotes()` copies core footnotes into `span.phos-sidenote` (shown in the right gutter ≥1240px), `cotrimdev_heading_anchor()` adds `#` anchors and deduped ids to h2–h4.
   - **Code highlighting** depends on the Syntax-highlighting Code Block plugin; its CSS is disabled and `phosphor.css` styles `.hljs-*` monochrome (weight, italics, dotted underline for strings).

### Templates & parts

- `front-page.html` — portrait + `whoami` sysinfo, then two BBS boxes: latest writing and projects (`TODO:` marks for unknown project years/links)
- `home.html` / `archive.html` — file-listing archive grouped by year
- `single.html` — reading view; h2/h3 get `1.0` / `1.1` counters
- `page-now.html` — applies to any page with slug `now`; `TODO:` slots for working on / reading / doing / where, then the page content
- `404.html` — WebGL `404` glyph, hotkey menu
- `parts/header.html`, `parts/footer.html` (status line: online + uptime, links, version)

### Conventions

- `mark.phos-todo` marks every missing fact. Never invent facts.
- Colours only via tokens; every text token is ≥5.7:1 on every surface in all three tubes. Re-check contrast when adding a tube.
- Every animation needs a static fallback (`phos-motion` is absent under reduced motion).
- Don't reintroduce Query Loop blocks for post lists; extend the shortcodes.

## Commands

- **Deploy locally**: symlink the repo into `wp-content/themes/cotrim-phosphor-opus/`, install Twenty Twenty-Five, activate.
- **Cache-bust CSS/JS**: bump `Version:` in `style.css`.
- **Lint PHP**: `php -l functions.php`.
