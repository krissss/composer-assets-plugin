<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

// uses(Tests\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

// expect()->extend('toBeOne', function () {
//     return $this->toBe(1);
// });

/*
|--------------------------------------------------------------------------
| Test Suites
|--------------------------------------------------------------------------
*/

use Pest\TestSuite;

// Unit tests
$unitTests = new TestSuite(__DIR__, __DIR__ . '/Unit');

// Feature/Integration tests
$featureTests = new TestSuite(__DIR__, __DIR__ . '/Feature');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function createTempDir(): string
{
    $runtimeDir = __DIR__ . '/runtime';
    if (!is_dir($runtimeDir)) {
        mkdir($runtimeDir, 0777, true);
    }

    $tempDir = $runtimeDir . '/test-' . uniqid();
    mkdir($tempDir, 0777, true);
    mkdir($tempDir . '/vendor', 0777, true);
    return $tempDir;
}

function removeDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? removeDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

/**
 * 确保 fixture packages 存在
 * 如果不存在则运行创建脚本
 */
function ensureFixturePackages(): void
{
    $packagesDir = __DIR__ . '/fixtures/packages';
    $requiredFiles = [
        'simple-package.zip',
        'nested-package.zip',
        'npm-package-1.0.0.tgz',
    ];

    // 检查是否所有必需的包都存在
    $allExist = true;
    foreach ($requiredFiles as $file) {
        if (!file_exists($packagesDir . '/' . $file)) {
            $allExist = false;
            break;
        }
    }

    // 如果都存在，直接返回
    if ($allExist) {
        return;
    }

    // 否则运行创建脚本
    require __DIR__ . '/fixtures/create-packages.php';
}
