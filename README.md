# cotrim.dev · Phosphor (Opus)

A CRT-terminal WordPress block theme for [cotrim.dev](https://cotrim.dev). Child of **Twenty Twenty-Five**, no build step.

The whole site is a session on a lovingly rendered machine: phosphor bloom, scanlines, a first-visit boot screen, BBS menus with lightbar selection, teletext page codes, and section numbers like an 80s manual.

- **Tubes.** `setup` in the header switches P1 green, P3 amber and P4 white (with a degauss wobble), and turns CRT effects and single-key hotkeys on or off. Saved in `localStorage`.
- **Type.** VT323 (display) + JetBrains Mono (everything else), self-hosted.
- **Pages.** Home (portrait + whoami, writing and projects menus), Blog (year-grouped file listing, tag filter appears once tags exist), Post (numbered sections, contents rail, sidenotes), Now (`page-now.html`, picked automatically for a page with slug `now`), 404.

## Install

1. Install **Twenty Twenty-Five**.
2. Put this folder in `wp-content/themes/` and activate it.
3. Create a page with the slug `now` and fill in the `TODO:` slots in `templates/page-now.html`.

See [`CLAUDE.md`](./CLAUDE.md) for the architecture.
