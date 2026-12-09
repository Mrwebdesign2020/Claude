# Craft Anything — Claude Code plugin

Wraps the open-source [Craft Anything](https://github.com/storytold/craft-anything) engine
(MIT OR Apache-2.0) as a Claude Code plugin:

- **MCP server** `craft-anything` → runs `craft-anything-cli mcp`
- **Skill** `craft-anything` → evidence-first investigation workflow (from `crates/setup/src/skill.md`)

## Vereiste: de CLI moet lokaal geïnstalleerd zijn

De plugin start `craft-anything-cli`; die moet op je PATH staan. Rust 1.97+ nodig (`rustup update`).

```bash
git clone https://github.com/storytold/craft-anything && cd craft-anything
cargo install --path apps/craft-anything-cli
craft-anything-cli doctor
```

Alle tools i.p.v. de kleine core-set: verander in `.mcp.json` de args naar `["mcp", "--all-tools"]`.
Deep mode (leest ook de binnenkant van targets): voeg `"--deep"` toe.

## Installeren in Claude Code

```
/plugin marketplace add mrwebdesign2020/claude
/plugin install craft-anything@mrwebdesign-plugins
```
