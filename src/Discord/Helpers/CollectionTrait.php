<?php

declare(strict_types=1);

/*
 * This file is a part of the DiscordPHP project.
 *
 * Copyright (c) 2015-present David Cole <david.cole1340@gmail.com>
 *
 * This file is subject to the MIT license that is bundled
 * with this source code in the LICENSE.md file.
 */

namespace Discord\Helpers;

/**
 * Provides the shared implementation for {@see CollectionInterface} /
 * {@see ExCollectionInterface}. The consuming class must declare the three
 * properties below.
 *
 * @property ?string $discrim The key used to index items (`null` = plain list).
 * @property array   $items   The items contained in the collection.
 * @property ?string $class   Class every item must be an instance of, or `null`.
 */
trait CollectionTrait
{
    /**
     * Gets an item from the collection.
     *
     * @param string $discrim
     * @param mixed  $key
     *
     * @return mixed
     */
    public function get(string $discrim, $key)
    {
        if ($key === null) {
            return null;
        }

        if ($discrim === $this->discrim && (is_string($key) || is_int($key)) && isset($this->items[$key])) {
            return $this->items[$key];
        }

        foreach ($this->items as $item) {
            if (is_array($item)) {
                if (($item[$discrim] ?? null) === $key) {
                    return $item;
                }
            } elseif (is_object($item) && isset($item->{$discrim}) && $item->{$discrim} === $key) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Sets a value in the collection.
     *
     * @param mixed $offset
     * @param mixed $value
     */
    public function set($offset, $value)
    {
        // Don't insert elements that are not of type class.
        if (null !== $this->class && ! ($value instanceof $this->class)) {
            return;
        }

        $this->offsetSet($offset, $value);
    }

    /**
     * Pulls an item from the collection.
     *
     * @param mixed $key
     * @param mixed $default
     *
     * @return mixed
     */
    public function pull($key, $default = null)
    {
        if ($key !== null && isset($this->items[$key])) {
            $default = $this->items[$key];
            unset($this->items[$key]);
        }

        return $default;
    }

    /**
     * Shifts an item from the collection.
     *
     * @return mixed
     */
    public function shift()
    {
        $key = array_key_first($this->items);
        if ($key === null) {
            return null;
        }

        return [$key => array_shift($this->items)];
    }

    /**
     * Fills an array of items into the collection.
     *
     * @param ExCollectionInterface|array $items
     *
     * @return self
     */
    public function fill($items): self
    {
        $items = $items instanceof CollectionInterface
            ? $items->jsonSerialize()
            : $items;
        if (! is_array($items)) {
            throw new \InvalidArgumentException('The fill method only accepts arrays or CollectionInterface instances.');
        }

        foreach ($items as $item) {
            $this->pushItem($item);
        }

        return $this;
    }

    /**
     * Pushes items to the collection.
     *
     * @param mixed ...$items
     *
     * @return self
     */
    public function push(...$items): self
    {
        foreach ($items as $item) {
            $this->pushItem($item);
        }

        return $this;
    }

    /**
     * Pushes a single item to the collection.
     *
     * @param mixed $item
     *
     * @return self
     */
    public function pushItem($item): self
    {
        if (null === $this->discrim) {
            $this->items[] = $item;

            return $this;
        }

        if (null !== $this->class && ! ($item instanceof $this->class)) {
            return $this;
        }

        if (is_array($item)) {
            $key = $item[$this->discrim] ?? null;
        } elseif (is_object($item)) {
            $key = $item->{$this->discrim} ?? null;
        } else {
            return $this;
        }

        // Append when the item carries no discriminator value, rather than
        // keying it on `null` (an E_DEPRECATED on PHP >= 8.5).
        if ($key === null) {
            $this->items[] = $item;
        } else {
            $this->items[$key] = $item;
        }

        return $this;
    }

    /**
     * Counts the amount of objects in the collection.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Returns the first element of the collection.
     *
     * @return mixed
     */
    public function first()
    {
        $key = array_key_first($this->items);

        return $key === null ? null : $this->items[$key];
    }

    /**
     * Returns the last element of the collection.
     *
     * @return mixed
     */
    public function last()
    {
        $key = array_key_last($this->items);

        return $key === null ? null : $this->items[$key];
    }

    /**
     * If the collection has an offset.
     *
     * @param mixed $offset
     *
     * @return bool
     */
    public function isset($offset): bool
    {
        return $this->offsetExists($offset);
    }

    /**
     * Checks if the array has multiple offsets.
     *
     * @param string|int ...$keys
     *
     * @return bool
     */
    public function has(...$keys): bool
    {
        foreach ($keys as $key) {
            if ($key === null || ! isset($this->items[$key])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Searches for a given value within the collection and returns the corresponding key if successful.
     *
     * @param mixed $needle
     * @param bool  $strict [optional]
     *
     * @return string|int|false
     */
    public function search(mixed $needle, bool $strict = false): string|int|false
    {
        return array_search($needle, $this->items, $strict);
    }

    /**
     * Runs a filter callback over the collection and returns a new Collection
     * based on the response of the callback.
     *
     * @param callable $callback
     *
     * @return ExCollectionInterface
     *
     * @todo This method will be typed to return a CollectionInterface in v11
     */
    public function filter(callable $callback)
    {
        if ($this->discrim === null) {
            return new Collection(array_values(array_filter($this->items, $callback)), null, $this->class);
        }

        $collection = new Collection([], $this->discrim, $this->class);

        foreach ($this->items as $item) {
            if ($callback($item)) {
                $collection->pushItem($item);
            }
        }

        return $collection;
    }

    /**
     * Runs a filter callback over the collection and returns the first item
     * where the callback returns `true` when given the item.
     *
     * @param callable $callback
     *
     * @return mixed `null` if no items returns `true` when called in the `$callback`.
     */
    public function find(callable $callback)
    {
        foreach ($this->items as $item) {
            if ($callback($item)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Finds the key of the first item that matches the callback.
     *
     * @param callable $callback
     *
     * @return mixed
     */
    public function find_key(callable $callback)
    {
        foreach ($this->items as $key => $item) {
            if ($callback($item)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Checks if any item matches the callback.
     *
     * @param callable $callback
     *
     * @return bool
     */
    public function any(callable $callback): bool
    {
        foreach ($this->items as $item) {
            if ($callback($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if all items match the callback.
     *
     * @param callable $callback
     *
     * @return bool
     */
    public function all(callable $callback): bool
    {
        foreach ($this->items as $item) {
            if (! $callback($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Splices the collection, removing a portion of the items and replacing them with the given replacement.
     *
     * @param int   $offset
     * @param ?int  $length
     * @param mixed $replacement
     *
     * @return self
     */
    public function splice(int $offset, ?int $length, mixed $replacement = []): self
    {
        array_splice($this->items, $offset, $length, $replacement);

        return $this;
    }

    /**
     * Clears the collection.
     */
    public function clear(): void
    {
        $this->items = [];
    }

    /**
     * Slices the collection.
     *
     * @param int  $offset
     * @param ?int $length
     * @param bool $preserve_keys
     *
     * @return ExCollectionInterface
     */
    public function slice(int $offset, ?int $length = null, bool $preserve_keys = false)
    {
        return new Collection(array_slice($this->items, $offset, $length, $preserve_keys), $this->discrim, $this->class);
    }

    /**
     * Sort through each item with a callback, a `SORT_*` flag, or `null` for a
     * default ascending value sort.
     *
     * @param callable|int|null $callback
     *
     * @return ExCollectionInterface
     */
    public function sort(callable|int|null $callback = null)
    {
        $items = $this->items;

        if (is_callable($callback)) {
            uasort($items, $callback);
        } else {
            asort($items, $callback ?? SORT_REGULAR);
        }

        return new Collection($items, $this->discrim, $this->class);
    }

    /**
     * Gets the difference between the items.
     *
     * If a callback is provided and is callable, it uses `array_udiff_assoc` to compute the difference.
     * Otherwise, it uses `array_diff` (which compares elements as strings — pass a
     * callback for collections of objects).
     *
     * @param CollectionInterface|array $items
     * @param ?callable                 $callback
     *
     * @return ExCollectionInterface
     */
    public function diff($items, ?callable $callback = null)
    {
        $items = $items instanceof CollectionInterface
            ? $items->jsonSerialize()
            : $items;

        $diff = $callback !== null
            ? array_udiff_assoc($this->items, $items, $callback)
            : array_diff($this->items, $items);

        return new Collection($diff, $this->discrim, $this->class);
    }

    /**
     * Gets the intersection of the items.
     *
     * If a callback is provided and is callable, it uses `array_uintersect_assoc` to compute the intersection.
     * Otherwise, it uses `array_intersect` (which compares elements as strings — pass
     * a callback for collections of objects).
     *
     * @param CollectionInterface|array $items
     * @param ?callable                 $callback
     *
     * @return ExCollectionInterface
     */
    public function intersect($items, ?callable $callback = null)
    {
        $items = $items instanceof CollectionInterface
            ? $items->jsonSerialize()
            : $items;

        $diff = $callback !== null
            ? array_uintersect_assoc($this->items, $items, $callback)
            : array_intersect($this->items, $items);

        return new Collection($diff, $this->discrim, $this->class);
    }

    /**
     * Applies the given callback function to each item in the collection.
     *
     * @param callable $callback
     * @param mixed    $arg
     *
     * @return ExCollectionInterface
     */
    public function walk(callable $callback, mixed $arg = null)
    {
        $items = $this->items;

        array_walk($items, $callback, $arg);

        return new Collection($items, $this->discrim, $this->class);
    }

    /**
     * Reduces the collection to a single value using a callback function.
     *
     * @param callable $callback `fn ($carry, $item) => $carry`
     * @param mixed    $initial
     *
     * @return mixed The final value of `$carry`.
     */
    public function reduce(callable $callback, $initial = null)
    {
        return array_reduce($this->items, $callback, $initial);
    }

    /**
     * Runs a callback over the collection and creates a new Collection.
     *
     * @param callable $callback
     *
     * @return ExCollectionInterface
     */
    public function map(callable $callback)
    {
        return new Collection(array_map($callback, $this->items), $this->discrim, $this->class);
    }

    /**
     * Returns unique items.
     *
     * @param int $flags
     *
     * @return ExCollectionInterface
     */
    public function unique(int $flags = SORT_STRING)
    {
        return new Collection(array_unique($this->items, $flags), $this->discrim, $this->class);
    }

    /**
     * Merges another collection into this collection.
     *
     * @param ExCollectionInterface|array $collection
     *
     * @return self
     */
    public function merge($collection): self
    {
        $items = $collection instanceof CollectionInterface
            ? $collection->jsonSerialize()
            : $collection;

        if (! is_array($items)) {
            throw new \InvalidArgumentException('The merge method only accepts arrays or CollectionInterface instances.');
        }

        $this->items = array_merge($this->items, $items);

        return $this;
    }

    /**
     * Converts the collection to an array.
     *
     * @param bool $assoc Whether to map keys to values.
     *
     * @deprecated 10.42.0 Use `jsonSerialize`
     *
     * @return array
     */
    public function toArray(bool $assoc = true): array
    {
        return $this->jsonSerialize($assoc);
    }

    /**
     * Converts the items into a new collection.
     *
     * @return ExCollectionInterface
     */
    public function collect()
    {
        return new Collection($this->items, $this->discrim, $this->class);
    }

    /**
     * Get the keys of the items.
     *
     * @since 10.2.0
     *
     * @return int[]|string[]
     */
    public function keys(): array
    {
        return array_keys($this->items);
    }

    /**
     * Get the values of the items.
     *
     * @return array
     */
    public function values(): array
    {
        return array_values($this->items);
    }

    /**
     * If the collection has an offset.
     *
     * @param mixed $offset
     *
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return $offset !== null && isset($this->items[$offset]);
    }

    /**
     * Gets an item from the collection.
     *
     * @param mixed $offset
     *
     * @return mixed
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return $offset === null ? null : ($this->items[$offset] ?? null);
    }

    /**
     * Sets an item into the collection.
     *
     * @param mixed $offset
     * @param mixed $value
     */
    public function offsetSet($offset, $value): void
    {
        // Derive the key from the value's discriminator only when no explicit
        // offset was given (`$c[] = $value`). `empty()` would also hijack a
        // deliberate `$c[0] = $value` and mis-key it on `null`/`''`.
        if ($offset === null && $this->discrim !== null) {
            if (is_array($value) && isset($value[$this->discrim])) {
                $offset = $value[$this->discrim];
            } elseif (is_object($value) && isset($value->{$this->discrim})) {
                $offset = $value->{$this->discrim};
            }
        }

        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    /**
     * Unsets an index from the collection.
     *
     * @param mixed $offset
     */
    public function offsetUnset($offset): void
    {
        if ($offset !== null) {
            unset($this->items[$offset]);
        }
    }

    /**
     * Returns the string representation of the collection.
     *
     * @param int  $flags
     * @param ?int $depth
     *
     * @return string
     */
    public function serialize(int $flags = 0, ?int $depth = 512): string
    {
        return json_encode($this->items, $flags, $depth);
    }

    /**
     * Returns the string representation of the collection.
     *
     * @return array
     */
    public function __serialize(): array
    {
        return $this->items;
    }

    /**
     * Unserializes the collection.
     *
     * @param string $serialized A string produced by {@see serialize()}.
     */
    public function unserialize(string $serialized): void
    {
        $this->items = json_decode($serialized, true);
    }

    /**
     * Unserializes the collection.
     *
     * @param ExCollectionInterface|array $data
     */
    public function __unserialize($data): void
    {
        if ($data instanceof CollectionInterface) {
            $data = $data->jsonSerialize();
        }
        if (! is_array($data)) {
            throw new \InvalidArgumentException('The __unserialize method only accepts arrays or CollectionInterface instances.');
        }

        $this->items = $data;
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     *
     * @param bool $assoc Whether to map keys to values.
     *
     * @return array
     */
    public function jsonSerialize(bool $assoc = true): array
    {
        return $assoc
            ? $this->items
            : array_values($this->items);
    }

    /**
     * Returns an iterator for the collection.
     *
     * @return \Traversable
     */
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }

    /**
     * Returns an item that will be displayed for debugging.
     *
     * @return array
     */
    public function __debugInfo(): array
    {
        return $this->items;
    }
}