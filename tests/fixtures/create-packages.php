<?php

/**
 * 创建测试用的 fixture 包文件
 */

$fixturesDir = __DIR__;
$packagesDir = $fixturesDir . '/packages';

// 创建 packages 目录
if (!is_dir($packagesDir)) {
    mkdir($packagesDir, 0777, true);
}

// 检查是否所有包都已存在
$allPackagesExist =
    file_exists($packagesDir . '/simple-package.zip') &&
    file_exists($packagesDir . '/nested-package.zip') &&
    file_exists($packagesDir . '/npm-package-1.0.0.tgz');

if ($allPackagesExist) {
    echo "All fixture packages already exist, skipping creation.\n";
    exit(0);
}

echo "Creating fixture packages...\n";

// 1. 创建简单的 ZIP 包
$zip = new ZipArchive();
$zipFile = $packagesDir . '/simple-package.zip';

if (file_exists($zipFile)) {
    unlink($zipFile);
}

$zip->open($zipFile, ZipArchive::CREATE);
$zip->addFromString('README.md', '# Simple Package' . "\n\nThis is a test package.");
$zip->addFromString('src/main.js', 'console.log("Hello from simple package");');
$zip->addFromString('dist/app.js', 'console.log("App bundled");');
$zip->addFromString('dist/style.css', '.app { color: red; }');
$zip->close();

echo "Created: simple-package.zip\n";

// 2. 创建带目录结构的 ZIP 包
$zip2 = new ZipArchive();
$zipFile2 = $packagesDir . '/nested-package.zip';

if (file_exists($zipFile2)) {
    unlink($zipFile2);
}

$zip2->open($zipFile2, ZipArchive::CREATE);
$zip2->addFromString('lib/Package.php', '<?php class Package {}');
$zip2->addFromString('lib/Utils.php', '<?php class Utils {}');
$zip2->addFromString('config/config.php', '<?php return [];');
$zip2->addFromString('docs/README.md', '# Documentation');
$zip2->close();

echo "Created: nested-package.zip\n";

// 3. 创建 NPM 风格的包
$zip3 = new ZipArchive();
$zipFile3 = $packagesDir . '/npm-package-1.0.0.tgz';

if (file_exists($zipFile3)) {
    unlink($zipFile3);
}

$zip3->open($zipFile3, ZipArchive::CREATE);
$zip3->addFromString('package/index.js', 'module.exports = { name: "test-package" };');
$zip3->addFromString('package/package.json', json_encode([
    'name' => 'test-package',
    'version' => '1.0.0',
]));
$zip3->close();

echo "Created: npm-package-1.0.0.tgz\n";

echo "\nAll fixture packages created successfully!\n";
