<?php
declare(strict_types=1);

namespace Cartesian;

/**
 * Compute the Cartesian product of multiple arrays or Traversable objects.
 *
 * Usage:
 *   cartesianProduct([1,2], ['a','b']);
 *   cartesianProduct([1,2], ['a','b'], fn($c) => implode('-', $c));
 *
 * Rules:
 * - Accepts any number of arrays or Traversable objects
 * - If the last argument is callable and NOT an array, it's used as transform callback
 * - If any input is empty -> returns []
 * - If no inputs provided -> returns []
 * - If single input provided -> returns each element wrapped in array
 *
 * @param mixed ...$inputs Arrays/Traversable to combine, optional callable last param
 * @return array
 * @throws \InvalidArgumentException on invalid input types
 */
function cartesianProduct(...$inputs): array 
{
    $transform = null;

    // If last arg is callable and not an array, treat it as transform callback
    if (count($inputs) > 0) {
        $last = end($inputs);
        if (is_callable($last) && !is_array($last)) {
            $transform = $last;
            array_pop($inputs);
        }
    }

    // Convert Traversable to arrays and validate
    $arrays = [];
    foreach ($inputs as $i => $arg) {
        if ($arg instanceof \Traversable) {
            $arg = iterator_to_array($arg, false);
        } elseif (!is_array($arg)) {
            throw new \InvalidArgumentException(
                "Argument #{$i} must be array or Traversable. Got " . gettype($arg)
            );
        }
        // Reindex values for consistency
        $arrays[] = array_values($arg);
    }

    if (count($arrays) === 0) {
        return [];
    }

    // Short-circuit if any input is empty
    foreach ($arrays as $arr) {
        if (count($arr) === 0) {
            return [];
        }
    }

    // Special case: single array input
    if (count($arrays) === 1) {
        $out = [];
        foreach ($arrays[0] as $v) {
            $item = [$v];
            $out[] = $transform ? ($transform($item)) : $item;
        }
        return $out;
    }

    // Iterative index-based approach (avoid recursion)
    $counts = array_map('count', $arrays);
    $indices = array_fill(0, count($arrays), 0);
    $result = [];

    while (true) {
        // Build tuple
        $tuple = [];
        foreach ($indices as $i => $idx) {
            $tuple[] = $arrays[$i][$idx];
        }
        $result[] = $transform ? $transform($tuple) : $tuple;

        // Increment indices (like odometer)
        $pos = count($indices) - 1;
        while ($pos >= 0) {
            $indices[$pos]++;
            if ($indices[$pos] < $counts[$pos]) break;
            $indices[$pos] = 0;
            $pos--;
        }
        if ($pos < 0) break; // Done
    }

    return $result;
}

/**
 * Generator version of Cartesian product. Yields combinations one at a time.
 * Memory-efficient for large products or streaming scenarios.
 *
 * Usage:
 *   foreach (cartesianProductGenerator($a, $b) as $combo) { ... }
 *
 * @param mixed ...$inputs Arrays/Traversable to combine, optional callable last param
 * @return \Generator yields array|mixed (if callback used)
 * @throws \InvalidArgumentException
 */
function cartesianProductGenerator(...$inputs): \Generator
{
    $transform = null;
    if (count($inputs) > 0) {
        $last = end($inputs);
        if (is_callable($last) && !is_array($last)) {
            $transform = $last;
            array_pop($inputs);
        }
    }

    // Convert/validate inputs
    $arrays = [];
    foreach ($inputs as $i => $arg) {
        if ($arg instanceof \Traversable) {
            $arg = iterator_to_array($arg, false);
        } elseif (!is_array($arg)) {
            throw new \InvalidArgumentException(
                "Argument #{$i} must be array or Traversable. Got " . gettype($arg)
            );
        }
        $arrays[] = array_values($arg);
    }

    if (count($arrays) === 0) {
        return; // Empty generator
    }

    // Short-circuit if any empty
    foreach ($arrays as $arr) {
        if (count($arr) === 0) return;
    }

    // Special case: single array
    if (count($arrays) === 1) {
        foreach ($arrays[0] as $v) {
            $tuple = [$v];
            yield $transform ? $transform($tuple) : $tuple;
        }
        return;
    }

    $counts = array_map('count', $arrays);
    $indices = array_fill(0, count($arrays), 0);

    while (true) {
        $tuple = [];
        foreach ($indices as $i => $idx) {
            $tuple[] = $arrays[$i][$idx];
        }
        yield $transform ? $transform($tuple) : $tuple;

        // Increment indices
        $pos = count($indices) - 1;
        while ($pos >= 0) {
            $indices[$pos]++;
            if ($indices[$pos] < $counts[$pos]) break;
            $indices[$pos] = 0;
            $pos--;
        }
        if ($pos < 0) break;
    }
}

/**
 * Yields arrays (chunks) each containing up to $chunkSize combinations.
 * Useful for batch processing of large Cartesian products.
 *
 * @param int $chunkSize Number of combinations per chunk
 * @param callable|null $transform Optional transform for each combination
 * @param array ...$arrays Input arrays/Traversable
 * @return \Generator yields array[] chunks of combinations
 * @throws \InvalidArgumentException
 */
function cartesianProductChunkedGenerator(
    int $chunkSize,
    ?callable $transform = null,
    ...$arrays
): \Generator {
    if ($chunkSize < 1) {
        throw new \InvalidArgumentException("chunkSize must be >= 1");
    }

    $gen = $transform 
        ? cartesianProductGenerator(...array_merge($arrays, [$transform]))
        : cartesianProductGenerator(...$arrays);

    $buffer = [];
    foreach ($gen as $item) {
        $buffer[] = $item;
        if (count($buffer) >= $chunkSize) {
            yield $buffer;
            $buffer = [];
        }
    }
    if (!empty($buffer)) {
        yield $buffer;
    }
}

/**
 * Convenience wrapper for explicit callback-first style.
 * Example: cartesianProductWithCallback(fn($c) => implode('-', $c), [1,2], ['a','b'])
 *
 * @param callable $transform Transform to apply to each combination
 * @param array ...$arrays Input arrays/Traversable
 * @return array
 */
function cartesianProductWithCallback(callable $transform, ...$arrays): array
{
    return cartesianProduct(...array_merge($arrays, [$transform]));
}
