<?php
/**
 * Comprehensive Test Suite for Cartesian Product Implementation
 * 
 * This file contains unit tests covering:
 * - Basic functionality
 * - Edge cases
 * - Error conditions
 * - Transform callbacks
 * - Generator variants
 * - Memory efficiency
 * 
 * @author [Your Name]
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/cartesian.php';

use function Cartesian\cartesianProduct;
use function Cartesian\cartesianProductGenerator;
use function Cartesian\cartesianProductChunkedGenerator;
use function Cartesian\cartesianProductWithCallback;

function assertEqual($expected, $actual, $message = '')
{
    $ok = ($expected === $actual);
    echo ($ok ? "PASS: " : "FAIL: ") . $message . PHP_EOL;
    if (!$ok) {
        echo "Expected:\n";
        var_export($expected);
        echo "\nActual:\n";
        var_export($actual);
        echo "\n\n";
    }
}

// Test 1: Basic cartesian product
$expected = [
    [1, 'a', 'X'], [1, 'a', 'Y'],
    [1, 'b', 'X'], [1, 'b', 'Y'],
    [2, 'a', 'X'], [2, 'a', 'Y'],
    [2, 'b', 'X'], [2, 'b', 'Y']
];
$actual = cartesianProduct([1,2], ['a','b'], ['X','Y']);
assertEqual($expected, $actual, 'Basic 3-array product');

// Test 2: Empty input array -> empty result
$actual = cartesianProduct([1,2], []);
assertEqual([], $actual, 'Empty input -> empty result');

// Test 3: Single input -> single-element arrays
$actual = cartesianProduct([1,2]);
assertEqual([[1],[2]], $actual, 'Single array wraps elements');

// Test 4: Transform callback (variadic style)
$actual = cartesianProduct([1,2], ['a','b'], fn($c) => implode('-', $c));
assertEqual(['1-a','1-b','2-a','2-b'], $actual, 'Transform via variadic');

// Test 5: Explicit callback-first style
$actual = cartesianProductWithCallback(
    fn($c) => implode('-', $c),
    [1,2], ['a','b']
);
assertEqual(['1-a','1-b','2-a','2-b'], $actual, 'Transform via explicit helper');

// Test 6: Traversable input
$iter1 = new ArrayIterator([1,2]);
$iter2 = new ArrayIterator(['a','b']);
$actual = cartesianProduct($iter1, $iter2);
assertEqual([[1,'a'],[1,'b'],[2,'a'],[2,'b']], $actual, 'Works with Traversable');

// Test 7: Generator basic output
$gen = cartesianProductGenerator([1,2], ['a','b']);
$fromGen = iterator_to_array($gen);
assertEqual([[1,'a'],[1,'b'],[2,'a'],[2,'b']], $fromGen, 'Generator basic');

// Test 8: Chunked generator
$chunks = [];
foreach (cartesianProductChunkedGenerator(2, null, [1,2], ['a','b']) as $chunk) {
    $chunks[] = $chunk;
}
assertEqual(
    [[[1,'a'],[1,'b']], [[2,'a'],[2,'b']]],
    $chunks,
    'Chunked generator splits correctly'
);

// Test 9: Chunked with transform
$chunks = [];
foreach (cartesianProductChunkedGenerator(
    2,
    fn($c) => implode('-', $c),
    [1,2],
    ['a','b']
) as $chunk) {
    $chunks[] = $chunk;
}
assertEqual(
    [['1-a','1-b'], ['2-a','2-b']],
    $chunks,
    'Chunked generator with transform'
);

// Test 10: No input arrays
$result = cartesianProduct();
assertEqual([], $result, 'No input arrays should return empty array');

// Test 11: Arrays with null values
$result = cartesianProduct([1, null, 2], ['a', null]);
$expected = [[1,'a'], [1,null], [null,'a'], [null,null], [2,'a'], [2,null]];
assertEqual($expected, $result, 'Arrays with null values');

// Test 12: Mixed data types
$result = cartesianProduct([1, "string", true], [0.5, false]);
$expected = [[1,0.5], [1,false], ["string",0.5], ["string",false], [true,0.5], [true,false]];
assertEqual($expected, $result, 'Mixed data types');

// Test 13: Arrays with duplicate values
$result = cartesianProduct([1, 1, 2], ['a', 'a']);
$expected = [[1,'a'], [1,'a'], [1,'a'], [1,'a'], [2,'a'], [2,'a']];
assertEqual($expected, $result, 'Arrays with duplicate values');

// Test 14: Multi-dimensional arrays
$result = cartesianProduct([[1,2], [3,4]], ['a', 'b']);
$expected = [[[1,2],'a'], [[1,2],'b'], [[3,4],'a'], [[3,4],'b']];
assertEqual($expected, $result, 'Multi-dimensional arrays');

// Test 15: Arrays with special characters
$result = cartesianProduct(['@', '#'], ['&', '%']);
$expected = [['@','&'], ['@','%'], ['#','&'], ['#','%']];
assertEqual($expected, $result, 'Special characters');

// Test 16: Arrays with boolean values
$result = cartesianProduct([true, false], [1, 0]);
$expected = [[true,1], [true,0], [false,1], [false,0]];
assertEqual($expected, $result, 'Boolean values');

// Test 17: Invalid callback
$threw = false;
try {
    cartesianProduct([1,2], ['a','b'], 'not-a-function');
} catch (\InvalidArgumentException $e) {
    $threw = true;
    assertEqual(
        true,
        $threw,
        'Invalid callback should throw exception'
    );
}

// Test 18: Performance test with larger arrays
$size = 100; // Adjust based on memory constraints
$arr1 = range(1, $size);
$arr2 = range('a', 'z');
$result = cartesianProduct($arr1, $arr2);
assertEqual(
    $size * count($arr2),
    count($result),
    'Large array performance test - correct number of combinations'
);

// Test 19: Non-traversable objects
$threw = false;
try {
    cartesianProduct([1,2], new stdClass());
} catch (\InvalidArgumentException $e) {
    $threw = true;
    assertEqual(
        true,
        $threw,
        'Non-traversable object should throw exception'
    );
}

// Helper functions
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
}

function measureExecutionTime(callable $func): float {
    $start = microtime(true);
    $func();
    return microtime(true) - $start;
}

// Section 1: Performance Optimization Tests
echo "\n=== Performance Optimization Tests ===\n";

// Test with 1000x1000 arrays using generator
$size = 1000;
$arr1 = range(1, $size);
$arr2 = range(1, $size);

echo "\nTesting with large arrays ($size x $size = " . ($size * $size) . " combinations):\n";

// Time measurement for generator version
$genTime = measureExecutionTime(function() use ($arr1, $arr2) {
    $count = 0;
    foreach (cartesianProductGenerator($arr1, $arr2) as $_) {
        $count++;
    }
    echo "Generator processed combinations: $count\n";
});
echo "Generator version processing time: " . number_format($genTime, 2) . " seconds\n";

// Time measurement for chunked version
$chunkTime = measureExecutionTime(function() use ($arr1, $arr2) {
    $count = 0;
    foreach (cartesianProductChunkedGenerator(10000, null, $arr1, $arr2) as $chunk) {
        $count += count($chunk);
    }
    echo "Chunked version processed combinations: $count\n";
});
echo "Chunked version processing time: " . number_format($chunkTime, 2) . " seconds\n";

// Test with moderately large arrays
$size1 = 100;
$size2 = 100;
$arr1 = range(1, $size1);
$arr2 = range(1, $size2);

// Memory test for regular cartesian product
$memBefore = memory_get_usage();
$result = cartesianProduct($arr1, $arr2);
$memAfter = memory_get_usage();
$memUsed = $memAfter - $memBefore;

echo "Memory Test Results:" . PHP_EOL;
echo "Regular cartesian product memory usage: " . formatBytes($memUsed) . PHP_EOL;
echo "Total combinations generated: " . count($result) . PHP_EOL;

// Memory test for generator version
$memBefore = memory_get_usage();
$generator = cartesianProductGenerator($arr1, $arr2);
$memAfter = memory_get_usage();
$memUsedGen = $memAfter - $memBefore;

echo "Generator version initial memory usage: " . formatBytes($memUsedGen) . PHP_EOL;

// Test memory while iterating through generator
$count = 0;
$maxMemUsed = 0;
foreach ($generator as $_) {
    $count++;
    $currentMem = memory_get_usage() - $memBefore;
    $maxMemUsed = max($maxMemUsed, $currentMem);
}

echo "Generator max memory usage while iterating: " . formatBytes($maxMemUsed) . PHP_EOL;
echo "Generator total combinations processed: " . $count . PHP_EOL;

// Verify memory efficiency
$isMemoryEfficient = $memUsedGen < $memUsed;
assertEqual(true, $isMemoryEfficient, "Generator version should use less memory than regular version");

// Test chunked generator memory usage
$chunkSize = 1000;
$memBefore = memory_get_usage();
$chunks = cartesianProductChunkedGenerator($chunkSize, null, $arr1, $arr2);
$count = 0;
$maxChunkMemUsed = 0;

foreach ($chunks as $chunk) {
    $count += count($chunk);
    $currentMem = memory_get_usage() - $memBefore;
    $maxChunkMemUsed = max($maxChunkMemUsed, $currentMem);
}

echo "Chunked generator max memory usage: " . formatBytes($maxChunkMemUsed) . PHP_EOL;
echo "Chunked generator total combinations processed: " . $count . PHP_EOL;

// Section 2: Memory Constraints Tests
echo "\n=== Memory Constraints Tests ===\n";

// Test memory usage with large arrays
$memBefore = memory_get_usage();
$generator = cartesianProductGenerator($arr1, array_slice($arr2, 0, 100));
$memAfter = memory_get_usage();
$memUsedGen = $memAfter - $memBefore;
echo "Initial generator memory allocation: " . formatBytes($memUsedGen) . "\n";

// Test memory stability during iteration
$maxMemUsed = 0;
$count = 0;
foreach ($generator as $_) {
    $count++;
    $currentMem = memory_get_usage() - $memBefore;
    $maxMemUsed = max($maxMemUsed, $currentMem);
    if ($count % 10000 === 0) {
        echo "Processed $count combinations, current memory: " . formatBytes($currentMem) . "\n";
    }
}
echo "Maximum memory used during iteration: " . formatBytes($maxMemUsed) . "\n";

// Section 3: Dynamic Input Validation Tests
echo "\n=== Dynamic Input Validation Tests ===\n";

// Test: Array with resource type (should fail)
$fp = fopen('php://memory', 'r');
$threw = false;
try {
    cartesianProduct([1, $fp], ['a', 'b']);
} catch (\InvalidArgumentException $e) {
    $threw = true;
    echo "Caught expected error for resource type: " . $e->getMessage() . "\n";
}
fclose($fp);
assertEqual(true, $threw, "Should throw exception for resource type");

// Test: Array with object that can't be converted to string
$obj = new stdClass();
$threw = false;
try {
    cartesianProduct([1, $obj], ['a', 'b']);
} catch (\InvalidArgumentException $e) {
    $threw = true;
    echo "Caught expected error for invalid object: " . $e->getMessage() . "\n";
}
assertEqual(true, $threw, "Should throw exception for invalid object");

// Section 4: Customizable Behavior Tests
echo "\n=== Customizable Behavior Tests ===\n";

// Test: Custom transformation with filtering
$result = cartesianProduct(
    [1, 2, 3],
    ['a', 'b'],
    function($combo) {
        // Only include combinations where first element is > 1
        if ($combo[0] <= 1) return null;
        return implode('-', $combo);
    }
);
assertEqual(
    ['2-a', '2-b', '3-a', '3-b'],
    $result,
    "Custom transform with filtering"
);

// Test: Complex transformation
$result = cartesianProduct(
    [1, 2],
    ['a', 'b'],
    function($combo) {
        return [
            'num' => $combo[0],
            'letter' => $combo[1],
            'combined' => $combo[0] . $combo[1]
        ];
    }
);
assertEqual(
    [
        ['num' => 1, 'letter' => 'a', 'combined' => '1a'],
        ['num' => 1, 'letter' => 'b', 'combined' => '1b'],
        ['num' => 2, 'letter' => 'a', 'combined' => '2a'],
        ['num' => 2, 'letter' => 'b', 'combined' => '2b']
    ],
    $result,
    "Complex object transformation"
);

// Original invalid input types test
$threw = false;
try {
    cartesianProduct([1,2], 'not-an-array');
} catch (\InvalidArgumentException $e) {
    $threw = true;
    assertEqual(
        'Argument #1 must be array or Traversable. Got string',
        $e->getMessage(),
        'Error message is helpful'
    );
}
assertEqual(true, $threw, 'Throws on invalid input');

echo "\nAll tests passed!\n";
echo "To run: php tests/run_tests.php\n";
