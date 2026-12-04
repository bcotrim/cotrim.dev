# Cotrim Editorial (Opus)

A reading-first WordPress block theme for [cotrim.dev](https://cotrim.dev): a personal publication where every post is an issue and every issue gets its own azulejo tile. Child of **Twenty Twenty-Five**. No build step.

## Design

- **Paper and ink, OS-following.** Warm paper in light mode, blue-black in dark, one azulejo-cobalt accent.
- **Type.** Newsreader (text and display) + JetBrains Mono (labels, meta, code). Self-hosted variable woff2.
- **Tiles.** `cotrimed_tile()` draws a four-fold azulejo from the issue number. The home hero is the wall of all issues, the post rail tile glazes in as you read, and the 404 is a tile that fell off.
- **Reading view.** 40rem measure, drop cap, contents rail with scrollspy, footnotes as sidenotes on wide screens, booktabs tables, code blocks with a copy button.

## Installation

1. Install **Twenty Twenty-Five** (parent theme) and the **Syntax-highlighting Code Block** plugin.
2. Put this folder in `wp-content/themes/` and activate it.
3. Create a page with the slug `now`. It picks up `page-now.html` and offers the "Now page" pattern with `TODO` slots.

See [`CLAUDE.md`](./CLAUDE.md) for the architecture.
