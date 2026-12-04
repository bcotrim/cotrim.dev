# Cotrim Azulejo

A quiet, crafted WordPress block theme for [cotrim.dev](https://cotrim.dev). Child of **Twenty Twenty-Five**. No build step.

- **Light and dark** start from the OS setting; the header toggle switches Light / Dark and remembers your choice. Warm paper, ink, and one accent: cobalt, the blue of Portuguese azulejos.
- **Type.** Geist + JetBrains Mono, self-hosted in `assets/fonts/`. An oversized, tightly tracked display name with a cobalt full stop, and a `cotrim.dev` mono wordmark.
- **Signature.** The home page holds a wall of Truchet azulejo tiles. It ripples once on load, and each tile turns a quarter when you move across it or tap it. Shuffle / Tidy up gives keyboard users the same toy. The 404 is the same wall with one tile missing.
- **Reading.** A 680px column, numbered posts, tables with tabular figures and right-aligned numbers, code blocks with a copy button, sidenotes from core footnotes at ≥1240px, `#` heading anchors, a scroll-linked progress hairline, cross-document view transitions on post titles.

## Install

1. Install **Twenty Twenty-Five**.
2. Put this folder in `wp-content/themes/` and activate it.
3. Create a page with the slug `now`. It picks up `templates/page-now.html` automatically.

See [`CLAUDE.md`](./CLAUDE.md) for the architecture.
