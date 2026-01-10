<?php

use Composer\Composer;
use Composer\Config;
use Composer\IO\NullIO;
use Composer\Util\Filesystem;
use Kriss\ComposerAssetsPlugin\AssetDownloader;
use Kriss\ComposerAssetsPlugin\MockPackage;

beforeEach(function () {
    ensureFixturePackages();

    $this->tempDir = createTempDir();
    $this->fixturesDir = __DIR__ . '/../fixtures/packages';

    // 设置 Composer 环境
    $this->composer = new Composer();
    $this->config = new Config(false);
    $this->config->merge([
        'config' => [
            'vendor-dir' => $this->tempDir . '/vendor',
            'home' => $this->tempDir . '/composer',
        ],
    ]);
    $this->composer->setConfig($this->config);

    // 创建下载管理器和循环
    $factory = new \Composer\Factory();
    $io = $this->io ?? new NullIO();
    $httpDownloader = $factory->createHttpDownloader($io, $this->config);
    $processExecutor = new \Composer\Util\ProcessExecutor($io);
    $downloadManager = $factory->createDownloadManager($io, $this->config, $httpDownloader, $processExecutor);
    $loop = new \Composer\Util\Loop($httpDownloader, $processExecutor);
    $this->composer->setDownloadManager($downloadManager);
    $this->composer->setLoop($loop);

    // 创建一个简单的 RootPackage
    $package = new \Composer\Package\RootPackage('root/package', '1.0.0', '1.0.0');
    $this->composer->setPackage($package);

    $this->io = new NullIO();
    $this->filesystem = new Filesystem();
});

afterEach(function () {
    if (isset($this->tempDir) && is_dir($this->tempDir)) {
        removeDirectory($this->tempDir);
    }
});

describe('AssetDownloader 集成测试', function () {
    it('完整下载并解压 ZIP 包', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'simple',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/public/assets/simple';

        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
        expect($targetPath . '/src/main.js')->toBeFile();
        expect($targetPath . '/dist/app.js')->toBeFile();
        expect($targetPath . '/dist/style.css')->toBeFile();

        // 验证文件内容
        $readmeContent = file_get_contents($targetPath . '/README.md');
        expect($readmeContent)->toContain('Simple Package');
    });

    it('只下载指定文件（only_files）', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'filtered',
                    'only_files' => [
                        'README.md',
                        'dist/app.js',
                    ],
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/public/assets/filtered';

        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
        expect($targetPath . '/dist/app.js')->toBeFile();

        // 不应该包含这些文件
        expect($targetPath . '/src/main.js')->not->toBeFile();
        expect($targetPath . '/dist/style.css')->not->toBeFile();
    });

    it('处理嵌套目录结构的 ZIP 包', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/nested-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'lib',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'nested',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/lib/nested';

        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/lib/Package.php')->toBeFile();
        expect($targetPath . '/lib/Utils.php')->toBeFile();
        expect($targetPath . '/config/config.php')->toBeFile();
        expect($targetPath . '/docs/README.md')->toBeFile();
    });

    it('处理 NPM 风格的包（tgz 格式）', function () {
        $tgzFile = 'file://' . $this->fixturesDir . '/npm-package-1.0.0.tgz';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'node_modules',
            'assets_pkgs' => [
                [
                    'url' => $tgzFile,
                    'save_path' => 'test-package@1.0.0',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/node_modules/test-package@1.0.0';

        expect($targetPath)->toBeDirectory();

        // Composer 会自动将 tgz 包中的 package/ 目录内容提取到目标目录
        expect($targetPath . '/index.js')->toBeFile();
        expect($targetPath . '/package.json')->toBeFile();

        // 验证 package.json 内容
        $packageJson = json_decode(file_get_contents($targetPath . '/package.json'), true);
        expect($packageJson['name'])->toBe('test-package');
    });

    it('多个包可以同时下载', function () {
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'packages',
            'assets_pkgs' => [
                [
                    'url' => 'file://' . $this->fixturesDir . '/simple-package.zip',
                    'save_path' => 'pkg1',
                ],
                [
                    'url' => 'file://' . $this->fixturesDir . '/nested-package.zip',
                    'save_path' => 'pkg2',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect($this->tempDir . '/packages/pkg1')->toBeDirectory();
        expect($this->tempDir . '/packages/pkg2')->toBeDirectory();
        expect($this->tempDir . '/packages/pkg1/README.md')->toBeFile();
        expect($this->tempDir . '/packages/pkg2/lib/Package.php')->toBeFile();
    });

    it('保存路径支持前导斜杠', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => '/leading/slash',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        // 应该去掉前导斜杠
        $targetPath = $this->tempDir . '/assets/leading/slash';
        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
    });

    it('保存路径支持嵌套目录', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'vendors/lib/deep/nested/package',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/assets/vendors/lib/deep/nested/package';
        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
    });

    it('only_files 可以只复制目录', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'only-dist',
                    'only_files' => [
                        'dist',
                    ],
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/assets/only-dist';

        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/dist/app.js')->toBeFile();
        expect($targetPath . '/dist/style.css')->toBeFile();
        expect($targetPath . '/src')->not->toBeDirectory();
        expect($targetPath . '/README.md')->not->toBeFile();
    });

    it('保存路径包含特殊字符时正常处理', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'package@2.0.0-beta.1',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/assets/package@2.0.0-beta.1';
        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
    });
});
