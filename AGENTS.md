# Collection Agent Guide

This is the operating manual for AI coding agents (Codex, Claude Code, OpenCode, and anything else that reads `AGENTS.md`). Task playbooks live in `.agents/skills/<name>/SKILL.md` and load automatically when relevant.

## What this repo is

`discord-php-helpers/collection` is the keyed collection type used throughout [DiscordPHP](https://github.com/discord-php/DiscordPHP). It is small, but it is a load-bearing dependency: every DiscordPHP repository mixes in `CollectionTrait`, so a change here is a change to DiscordPHP's public API.

| File | Role |
| --- | --- |
| `src/Discord/Helpers/CollectionInterface.php` | Core contract (`ArrayAccess`, `JsonSerializable`, `IteratorAggregate`, `Countable`) plus `get`/`set`/`push`/`filter`/`map`/… |
| `src/Discord/Helpers/ExCollectionInterface.php` | Extended contract: the array-style helpers (`shift`, `search`, `splice`, `slice`, `sort`, `diff`, `intersect`, `walk`, `reduce`, `unique`, `keys`, `values`, …) |
| `src/Discord/Helpers/CollectionTrait.php` | The only implementation of both contracts. All behaviour lives here. |
| `src/Discord/Helpers/Collection.php` | Thin class: declares `$discrim`, `$items`, `$class`, the constructor, and the `from()` / `for()` factories. |
| `examples/collection_usage.php` | Runnable tour of the API; `examples/collection_usage_output.md` is its captured output. |
| `phpdoc.dist.xml`, `.github/workflows/docs.yml` | phpDocumentor class reference published to `gh-pages`. |

Namespace `Discord\` maps to `src/Discord/` (PSR-4). PHP `>=8.6` is required on `main` (legacy `8.4` and `8.0` branches target older PHP lines); the trait uses PHP 8.4–8.5+ native functions (`array_first`, `array_last`, `array_find`, `array_find_key`, `array_any`, `array_all`).

## Non-negotiable rules

1. **Every PHP file starts with `declare(strict_types=1);`** followed by the DiscordPHP license header block. Copy both from an existing file.
2. **Behaviour goes in `CollectionTrait`, contracts go in the interfaces.** `Collection` only holds state and factories. DiscordPHP's `AbstractRepositoryTrait` uses the same trait, so anything added to `Collection` itself is invisible to repositories.
3. **Never rename or remove a trait method.** DiscordPHP's `src/Discord/Repository/AbstractRepositoryTrait.php` aliases trait methods by name (`get as __Collection__get`, `filter as __Collection__filter`, …). A missing method is a fatal error at class load in every DiscordPHP install.
4. **Adding a method to an interface is a breaking change** for anyone who implements `ExCollectionInterface` themselves (DiscordPHP lets users swap the collection class through the `collection` option). Prefer adding to `ExCollectionInterface`, document it, and flag it in the PR.
5. **Respect `$discrim` and `$class`.** Items are keyed by their discriminator (`id` by default, `null` means a plain list), and when `$class` is set, non-instances are silently dropped. New methods that build or insert items must honour both.
6. **Derived collections are new instances** built with `new Collection($items, $this->discrim, $this->class)`. Only `fill`, `push`, `pushItem`, `merge`, `splice`, `clear`, `set`, `pull`, `shift`, `unserialize` / `__unserialize` and the `offset*` methods mutate in place. Keep that split.
7. **Docblocks are documentation.** The phpDocumentor reference and DiscordPHP's IDE hints are generated from them. Every public method needs `@param` / `@return` and, for new API, `@since <version>`.

## Workflow

- Changing or adding API: load the `collection-api-change` skill.
- Before any commit or PR: load the `collection-verify` skill and run its checks.
- Docs, releases, or bumping DiscordPHP to a new Collection version: load `collection-release-docs`.

There is no test suite or style config in this repo yet. Verification is `php -l`, running the example on PHP 8.6, and loading the change inside a DiscordPHP checkout (see `collection-verify`). Match DiscordPHP's style (`! $x` with a space, short arrays, aligned docblock columns); its `.php-cs-fixer.dist.php` is the reference.

## Skills: one source, three agents

| Agent | Instructions file | Skills directory |
| --- | --- | --- |
| Codex | `AGENTS.md` | `.agents/skills/` |
| OpenCode | `AGENTS.md` | `.agents/skills/` (also reads `.claude/skills/`; the `.agents` copy wins on a matching name) |
| Claude Code | `CLAUDE.md` (imports this file) | `.claude/skills/` |

`.agents/skills/` is the source of truth. `.claude/skills/` holds byte-identical copies (real files rather than symlinks, so checkouts on Windows without `core.symlinks` still work). After editing or adding a skill:

```bash
php scripts/sync-agent-skills.php          # copy .agents/skills -> .claude/skills
php scripts/sync-agent-skills.php --check  # what CI runs; fails on drift
```

A skill is `<name>/SKILL.md` with YAML frontmatter containing only `name` (lowercase kebab-case, equal to the directory name) and `description` (when to use it). Keep extra fields out so all three agents parse it the same way.
