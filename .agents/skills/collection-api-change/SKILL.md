---
name: collection-api-change
description: Add, change, or fix a method on the DiscordPHP Collection (CollectionTrait, CollectionInterface, ExCollectionInterface, Collection). Use for any edit under src/Discord/Helpers, including bug fixes, new helpers, signature or return-type changes, and discrim/class handling.
---

# Changing the Collection API

Collection is consumed by every DiscordPHP repository through `CollectionTrait`. Treat each edit as a public API change.

## Read first

1. `src/Discord/Helpers/CollectionTrait.php`: the implementation. Find the closest existing method and copy its shape.
2. The interface that declares (or will declare) the method: `CollectionInterface.php` for the core surface, `ExCollectionInterface.php` for array-style helpers.
3. `src/Discord/Helpers/Collection.php`: the three properties and the `from()` / `for()` factories.
4. If a DiscordPHP checkout is available, `src/Discord/Repository/AbstractRepositoryTrait.php` there: it re-imports this trait and aliases methods by name. Methods aliased as `__Collection__*` (`get`, `set`, `pull`, `pushItem`, `first`, `last`, `has`, `filter`, `find`, `clear`, `toArray`, `keys`, `offset*`, `jsonSerialize`, `getIterator`) are overridden by repositories, which call the trait version as a "parent". A behaviour change to those methods reaches every cached Discord object.

## Decide where it goes

| Change | Where |
| --- | --- |
| New helper that reads or derives from items | `CollectionTrait` + `ExCollectionInterface` |
| New core accessor that repositories should also expose | `CollectionTrait` + `CollectionInterface` (rare; confirm with the maintainer first) |
| New constructor-style factory | `Collection` as a `static` method, like `from()` / `for()` |
| Bug fix in existing behaviour | `CollectionTrait` only; keep the signature |

Adding a method to either interface breaks third-party classes that implement it (DiscordPHP's `collection` option accepts any `ExCollectionInterface`). Say so in the PR description.

Never rename or remove a trait method, and never narrow a parameter type or widen a return type on an existing one. Deprecate instead: keep the method, add `@deprecated <version> Use \`newMethod\``, and delegate (see `toArray()` → `jsonSerialize()`).

## Implementation rules

- **Return a new collection** for derived results: `return new Collection($items, $this->discrim, $this->class);`. Mutate `$this->items` and `return $this;` only for methods whose name says they mutate (`push`, `fill`, `merge`, `splice`, …).
- **Accept both arrays and collections** where an argument is a set of items: normalise with `$items instanceof CollectionInterface ? $items->jsonSerialize() : $items`, then throw `\InvalidArgumentException` if the result is not an array (see `fill()` / `merge()`).
- **Honour `$discrim`.** When inserting, key by `$item[$this->discrim]` (arrays) or `$item->{$this->discrim}` (objects); append when the key is `null` (keying on `null` is deprecated in PHP 8.5). When `$this->discrim === null`, the collection is a plain list.
- **Honour `$class`.** Drop items that are not `instanceof $this->class` when it is set. Do not throw.
- **Preserve keys** unless the method is explicitly a re-index (`values()`, `jsonSerialize(false)`). `map()` shows how to transform values while keeping keys.
- **Prefer native array functions**, including PHP 8.4–8.5+ ones (`array_first`, `array_last`, `array_find`, `array_find_key`, `array_any`, `array_all`). Do not add Composer dependencies.
- **Type new code** with native parameter types. Existing untyped methods stay untyped for BC; their docblocks carry the types. Where a return type cannot be added yet, follow the existing `@todo This method will be typed to return ... in v11` note.

## Docblocks

Every public method needs a one-line summary, `@param` for each argument, and `@return`. Derived collections return `@return ExCollectionInterface`. New API adds `@since <next version>` (ask the maintainer for the number; tags so far are `v8.0.0` and `v8.4.0`). Interface docblocks are short; put detail on the trait method.

## Companion updates

1. Add a demonstration to `examples/collection_usage.php` for any new public method, with the expected result in a trailing `// =>` comment.
2. Regenerate `examples/collection_usage_output.md` (see `collection-verify`).
3. If the change is user-visible, note that DiscordPHP's `guide/collection.rst` should be updated in a follow-up PR to discord-php/DiscordPHP.

Then run the `collection-verify` skill.
