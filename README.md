# Cotrim TUI (Opus)

A modern text-UI WordPress block theme for [cotrim.dev](https://cotrim.dev). Child of **Twenty Twenty-Five**, no build step.

Panes with box-drawing borders, a status line, and keyboard-first navigation that works just as well with a mouse or a thumb:

| key | does |
|---|---|
| `j` / `k` | move through lists, scroll a post |
| `[` / `]` | previous / next section in a post |
| `g h` · `g b` · `g n` | home, blog, now |
| `g g` · `G` | top / bottom |
| `1`–`9` | jump to a pane |
| `/` | filter the blog list, or open the hub |
| `⌘K` · `ctrl K` | the hub (command palette) |
| `?` | help |

## Install

1. Install **Twenty Twenty-Five**.
2. Put this folder at `wp-content/themes/cotrim-tui-opus/` and activate it.
3. Create a page with the slug `now`; it picks up the Now template automatically.

See [`CLAUDE.md`](./CLAUDE.md) for the architecture.

GPL v2 or later.
