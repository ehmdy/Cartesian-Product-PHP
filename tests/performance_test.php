<?php
/**
 * Performance Benchmark Suite for Cartesian Product Implementation
 * 
 * This script tests the performance characteristics of different implementation variants:
 * 1. Standard implementation (full result in memory)
 * 2. Generator implementation (memory-efficient)
 * 3. Chunked generator (batch processing)
 * 
 * Metrics measured:
 * - Execution time
 * - Memory usage
 * - Processing speed (combinations/second)
 * - Peak memory consumption
 * 
 * @author [Your Name]
 */

declare(strict_types=1);

require_once __DIR__ . '/../src/cartesian.php';

use function Cartesian\cartesianProduct;
use function Cartesian\cartesianProductGenerator;
use function Cartesian\cartesianProductChunkedGenerator;

// Function to display sample of array
function displayArraySample($arr, $limit = 5) {
    $total = count($arr);
    $sample = array_slice($arr, 0, $limit);
    return '[' . implode(', ', $sample) . ($total > $limit ? ", ... +" . ($total - $limit) . " more]" : "]");
}

// Function to display combination sample
function displayCombinationSample($combinations, $limit = 5) {
    $output = "";
    $count = 0;
    foreach ($combinations as $combo) {
        if ($count >= $limit) break;
        $output .= "    [" . implode(', ', $combo) . "]\n";
        $count++;
    }
    return $output;
}

// Helper function to format memory usage
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
}

// Performance test configuration
$size1 = 1000;
$size2 = 1000;
$expectedCombinations = $size1 * $size2;
$chunkSize = 10000;

echo "=== Performance Test with {$size1}x{$size2} arrays ({$expectedCombinations} combinations) ===\n\n";

// Generate test arrays
$arr1 = range(1, $size1);
$arr2 = range(1, $size2);

// Display input arrays
echo "Input Arrays:\n";
echo "Array 1: " . displayArraySample($arr1) . "\n";
echo "Array 2: " . displayArraySample($arr2) . "\n\n";

// Display sample output using small arrays for demonstration
echo "Sample Output Demonstration (using first 3 elements of each array):\n";
$sampleArr1 = array_slice($arr1, 0, 3);
$sampleArr2 = array_slice($arr2, 0, 3);
$sampleProduct = cartesianProduct($sampleArr1, $sampleArr2);
echo "Cartesian product of [1,2,3] × [1,2,3]:\n";
foreach ($sampleProduct as $combo) {
    echo "    [" . implode(', ', $combo) . "]\n";
}
echo "\n";

// Test 1: Generator Version
echo "1. Testing Generator Version:\n";
$startMemory = memory_get_usage();
$startTime = microtime(true);

$count = 0;
$maxMemory = 0;

foreach (cartesianProductGenerator($arr1, $arr2) as $_) {
    $count++;
    $currentMemory = memory_get_usage() - $startMemory;
    $maxMemory = max($maxMemory, $currentMemory);
    
    // Progress indicator every 10%
    if ($count % ($expectedCombinations / 10) === 0) {
        echo "   Processed: " . number_format($count) . " combinations (" . 
             round(($count / $expectedCombinations) * 100) . "%)\n";
    }
}

$endTime = microtime(true);
$duration = $endTime - $startTime;

echo "Generator Results:\n";
echo "- Time taken: " . number_format($duration, 2) . " seconds\n";
echo "- Memory usage: " . formatBytes($maxMemory) . "\n";
echo "- Combinations processed: " . number_format($count) . "\n";
echo "- Speed: " . number_format($count / $duration) . " combinations/second\n";

// Display first few combinations from generator
echo "\nFirst 5 combinations generated:\n";
$sampleGen = cartesianProductGenerator($arr1, $arr2);
$sampleCount = 0;
foreach ($sampleGen as $combo) {
    if ($sampleCount >= 5) break;
    echo "    [" . implode(', ', $combo) . "]\n";
    $sampleCount++;
}
echo "\n";

// Test 2: Chunked Generator Version
echo "2. Testing Chunked Generator Version:\n";
$startMemory = memory_get_usage();
$startTime = microtime(true);

$count = 0;
$maxMemory = 0;
$chunkCount = 0;

foreach (cartesianProductChunkedGenerator($chunkSize, null, $arr1, $arr2) as $chunk) {
    $chunkCount++;
    $count += count($chunk);
    $currentMemory = memory_get_usage() - $startMemory;
    $maxMemory = max($maxMemory, $currentMemory);
    
    // Progress indicator every 10%
    if ($count % ($expectedCombinations / 10) === 0) {
        echo "   Processed: " . number_format($count) . " combinations (" . 
             round(($count / $expectedCombinations) * 100) . "%)\n";
    }
}

$endTime = microtime(true);
$duration = $endTime - $startTime;

echo "\nChunked Generator Results:\n";
echo "- Time taken: " . number_format($duration, 2) . " seconds\n";
echo "- Memory usage: " . formatBytes($maxMemory) . "\n";
echo "- Combinations processed: " . number_format($count) . "\n";
echo "- Number of chunks: " . number_format($chunkCount) . "\n";
echo "- Speed: " . number_format($count / $duration) . " combinations/second\n";

// Verification
if ($count !== $expectedCombinations) {
    echo "\nWARNING: Expected {$expectedCombinations} combinations but got {$count}\n";
} else {
    echo "\nVerification: ✓ Correct number of combinations generated\n";
}