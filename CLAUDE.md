# CLAUDE.md

Guidance for Claude Code (claude.ai/code) when working in this repo.

## Project Overview

WordPress block theme **Cotrim TUI (Opus)** (`cotrim-tui-opus`, child of **Twenty Twenty-Five**) for [cotrim.dev](https://cotrim.dev). Direction: a modern text UI in the spirit of lazygit / helix / btop. Rounded panes with their title set into the top border, a helix-style status line, keyboard-first navigation that also works fully with mouse and touch, and ⌘K as the hub. Dark-only. Geist for prose and headlines, JetBrains Mono for all chrome. Phosphor green (`#3FE07B`) marks the active pane, selection and mode.

No build tooling: symlink or copy into `wp-content/themes/cotrim-tui-opus/` and activate. The parent theme's stylesheet is not enqueued.

## Architecture

1. **`theme.json`**: palette slugs `bg`, `pane`, `raised`, `code-bg`, `line`, `line-bold`, `ink`, `mute`, `dim`, `faint`, `green`, `cyan`, `amber`, `violet`, `red`; Geist + JetBrains Mono self-hosted via `fontFace` (`assets/fonts/`); registers the `page-now` custom template.

2. **`assets/css/tui.css`**: every visual rule, scoped under the `.cotrim-tui` body class. Aliases the presets as `--bg`, `--ink`, … plus derived `--sel`, `--green-hi`, `--green-lo`. Building blocks:
   - `.tui-pane` + `.tui-pane-title` (title on the top border) + `.tui-pane-foot` (bottom-right border, lazygit's "n of N"). `:focus-within` / `.is-active` turns the pane green.
   - `.tui-row` list rows (number, title, date, read time) with the `.is-sel` selection bar; they collapse to two lines below 760px.
   - `.tui-status` (status line: mode pill `NOR`/`READ`/`ERR`, path, key hints, `Top/NN%/Bot`, Lisbon clock, uptime) and `.tui-whichkey` (the `g` popup).
   - Reading view `.tui-read`: sticky outline pane on the left, 700px article, sidenote gutter on the right at ≥1240px. Headings get markdown `##` prefixes; code blocks and tables are panes; `.hljs-*` token colors live here.

3. **`assets/js/tui.js`**: vanilla IIFE, deferred. Clock + uptime tick; ⌘K palette lazy loader; preview pane (each row carries a `<template>` with its preview, swapped on hover/focus); blog filter (`[data-tui-filter]`, `/` focuses it on archives); status-line position; outline active-section tracking; code copy buttons; keyboard focus for sideways-scrolling code/tables; the key map:
   - `j`/`k` move through rows (or scroll on reading pages), `[`/`]` previous/next section, `g g` / `G` top/bottom, `g h|b|n` home/blog/now (shows which-key), `1`–`9` focus pane `[n]`, `/` filter or hub, `?` hub help, ⌘K / ctrl K hub, Esc blur.
   - **⌘K hub**: `assets/js/palette.js` + `assets/css/palette.css`, data from `window.cotrimPalette` (printed by `cotrim_tui_palette_data()`). `cfg.open(command)` opens the hub and optionally runs a command.

4. **`functions.php`**: enqueue, content filters, post numbers and the shortcode layer. Templates use shortcodes instead of Query Loop because rows, previews and stats need post-processing.
   - Chrome: `[tui_tabs]` (aria-current computed server-side), `[tui_status]`.
   - Home: `[tui_portrait]` (ASCII from `assets/portrait.txt`), `[tui_posts count]`, `[tui_preview]`, `[tui_stats]` (kv rows: post count, words, latest, 12-month sparkline, PRs, uptime).
   - Blog/archives: `[tui_archive_header]`, `[tui_archive]` (filter + year `<details>` tree).
   - Post: `[tui_outline]`, `[tui_post_head]`, `[tui_post_dek]`, `[tui_post_tags]`, `[tui_post_prevnext]`.
   - 404: `[tui_404]` echoes the path and ranks posts by slug similarity ("did you mean").
   - Helpers: `cotrim_tui_post_ids()`, `cotrim_tui_row()`, `cotrim_tui_preview()`, `cotrim_tui_headings()` (its id generation must match `cotrim_tui_heading_anchor()`), `cotrim_tui_words()`, `cotrim_tui_minutes()`.
   - **Post numbers** live in the `cotrim_number` meta (shared with the previous theme, same backfill option `cotrimdev_numbers_backfilled`).
   - **Reading filters**: `cotrim_tui_sidenotes()` copies core footnotes into `span.tui-sidenote`; `cotrim_tui_heading_anchor()` adds ids + `#` anchors to h2–h4.
   - The Syntax-highlighting Code Block plugin's styling is disabled (`syntax_highlighting_code_block_styling`); Jetpack Open Graph is forced on.

### Templates

`front-page` (whoami neofetch pane, recent posts, preview, projects), `home` / `archive` / `index` (archive tree + preview), `single`, `page`, `page-now` (applies automatically to the page with slug `now`), `404`. `parts/header.html` is the tab bar, `parts/footer.html` the status line + which-key popup.

## Conventions

- No Query Loop for post lists; extend the shortcodes.
- Colors only through palette slugs / `var(--slug)`; no hex in markup.
- Every animation has a reduced-motion fallback (global kill switch at the end of `tui.css`).
- Facts only: unknown project dates, links and all /now items stay as `.tui-todo` `TODO:` markers.
- Bump `Version:` in `style.css` to cache-bust assets.

## Commands

- Lint PHP: `php -l functions.php`.
