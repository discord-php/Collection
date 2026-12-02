---
name: collection-verify
description: Verify a change to the DiscordPHP Collection before committing or opening a PR. Runs syntax lint, the usage example, and DiscordPHP's own Collection and repository tests against this checkout. Use after any edit to src/, examples/, or the skills.
---

# Verifying a Collection change

This repo has no test suite of its own. The real tests live in DiscordPHP (`tests/CollectionsTest.php` and the repository tests, which exercise `CollectionTrait` through `AbstractRepositoryTrait`). Run the steps in order and report which ones ran; say so plainly when one could not run.

All commands need **PHP 8.4 or newer** (`php -v`). The trait calls `array_find`, `array_any` and friends, so PHP 8.3 can lint but cannot run anything.

## 1. Lint

```bash
for f in src/Discord/Helpers/*.php examples/*.php; do php -l "$f" || exit 1; done
```

Also confirm every file in `src/` still starts with `declare(strict_types=1);` and the license header.

## 2. Run the example

```bash
composer install --no-interaction --no-dev   # only needs the autoloader
php examples/collection_usage.php
```

It must finish with `Done.` and no warnings or deprecations. If you changed behaviour or added a demonstration, regenerate the captured output and update its `Run date:` line:

```bash
php examples/collection_usage.php > /tmp/collection_out.txt
```

Paste the new output into the fenced block in `examples/collection_usage_output.md`. Review the diff: every changed line should be explained by your change.

## 3. Run DiscordPHP's tests against this checkout

Use a DiscordPHP clone next to this repo (`../DiscordPHP`). Point its Collection dependency at this checkout with a path repository that reports itself as `dev-main`, so DiscordPHP's existing constraint matches:

```bash
cd ../DiscordPHP
composer config repositories.collection '{"type":"path","url":"../Collection","options":{"symlink":true,"versions":{"discord-php-helpers/collection":"dev-main"}}}'
COMPOSER_ROOT_VERSION=dev-master composer update discord-php-helpers/collection --no-interaction
ls -la vendor/discord-php-helpers/collection    # must be a symlink to this checkout
./vendor/bin/phpunit --filter CollectionsTest
./vendor/bin/phpunit tests/Repository
```

Run without `DISCORD_TOKEN` set; these tests then use a mock client and need no network. Then run the full `composer unit` once, because Parts and Builders also hold collections.

That `composer config` line edits DiscordPHP's `composer.json`. Do not commit it there. If the maintainer's checkout already has path-repo wiring for Collection, reuse it instead of adding a second entry.

If you added a method to an interface, also grep DiscordPHP for classes that implement `CollectionInterface` or `ExCollectionInterface` without using `CollectionTrait`; each one needs the new method.

## 4. Skills mirror

If you touched anything under `.agents/skills/`:

```bash
php scripts/sync-agent-skills.php
php scripts/sync-agent-skills.php --check
```

## Report

In the PR description, list which of steps 1 to 4 ran, on which PHP version, and their results. If step 3 was skipped (no DiscordPHP checkout or no PHP 8.4), say so; the maintainer will run it.
