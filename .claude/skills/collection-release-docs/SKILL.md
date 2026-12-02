---
name: collection-release-docs
description: Build the Collection class reference, prepare a Collection release, or move DiscordPHP onto a new Collection version. Use for phpDocumentor/gh-pages docs, version tags, release notes, and the discord-php-helpers/collection constraint in DiscordPHP's composer.json.
---

# Docs and releases

## Class reference (phpDocumentor)

`.github/workflows/docs.yml` builds `src/` with `phpdoc.dist.xml` and publishes `build/` to the `gh-pages` branch. It runs on a published release, a manual dispatch, or a push whose head commit message contains `build docs`. To rebuild after a docblock-only change, include `build docs` in the commit message or trigger the workflow by hand.

Local preview:

```bash
phive install phpDocumentor   # writes ./tools/phpDocumentor (gitignored)
./tools/phpDocumentor --config phpdoc.dist.xml --no-interaction
```

Output goes to `build/` (gitignored). Never commit `build/`, `tools/`, `.phive/`, `vendor/` or `composer.lock`.

The user guide is not in this repo. It lives at `guide/collection.rst` in discord-php/DiscordPHP and is published at https://discord-php.github.io/DiscordPHP/guide/collection.html. A user-visible API change needs a matching PR there.

## Releasing

Tags so far are `v8.0.0` and `v8.4.0`; the major/minor track the minimum PHP version. Ask the maintainer for the version number rather than picking one.

1. Make sure `main` passes the `collection-verify` checks, including DiscordPHP's tests.
2. Collect the changes since the last tag: `git log --oneline <last-tag>..main`.
3. Draft release notes grouped as Added / Changed / Fixed / Deprecated. Call out anything that adds a method to `CollectionInterface` or `ExCollectionInterface`, since custom implementations must add it too.
4. Publish the release on GitHub with tag `vX.Y.Z` targeting `main`. If you cannot publish (for example, a token without release rights), give the maintainer a prefilled link instead: `https://github.com/discord-php/Collection/releases/new?tag=vX.Y.Z&target=main&title=vX.Y.Z` and paste the notes in your reply.
5. Publishing the release triggers the docs workflow.

## Updating DiscordPHP

DiscordPHP requires `"discord-php-helpers/collection": "dev-main || ^8.4 || ^8.0"`. When a release raises the minimum PHP version or changes behaviour DiscordPHP relies on, open a PR to discord-php/DiscordPHP that:

- adjusts that constraint in `composer.json`,
- updates `guide/collection.rst` for user-visible changes,
- updates `.agents/skills/helpers-and-infra-keeper/SKILL.md` there if the Collection contract changed.

Do not edit DiscordPHP's `AbstractRepositoryTrait` alias list unless a trait method was added that repositories must override; plain new methods are inherited automatically.
