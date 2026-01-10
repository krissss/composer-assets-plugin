<?php

use Composer\Composer;
use Composer\Config;
use Composer\IO\NullIO;
use Composer\Util\Filesystem;
use Kriss\ComposerAssetsPlugin\AssetDownloader;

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
    $io = new NullIO();
    $httpDownloader = $factory->createHttpDownloader($io, $this->config);
    $processExecutor = new \Composer\Util\ProcessExecutor($io);
    $downloadManager = $factory->createDownloadManager($io, $this->config, $httpDownloader, $processExecutor);
    $loop = new \Composer\Util\Loop($httpDownloader, $processExecutor);
    $this->composer->setDownloadManager($downloadManager);
    $this->composer->setLoop($loop);

    $package = new \Composer\Package\RootPackage('root/package', '1.0.0', '1.0.0');
    $this->composer->setPackage($package);

    $this->io = $io;
    $this->filesystem = new Filesystem();
});

afterEach(function () {
    if (isset($this->tempDir) && is_dir($this->tempDir)) {
        removeDirectory($this->tempDir);
    }
});

describe('AssetDownloader 错误处理集成测试', function () {
    it('下载不存在的 URL 时优雅失败', function () {
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => 'file://' . $this->fixturesDir . '/non-existent.zip',
                    'save_path' => 'test',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);

        // 应该抛出异常
        expect(function () use ($downloader) {
            $downloader->handle();
        })->toThrow(\Exception::class);
    });

    it('下载无效的压缩文件时优雅失败', function () {
        // 创建一个无效的 zip 文件
        $invalidZip = $this->tempDir . '/invalid.zip';
        file_put_contents($invalidZip, 'This is not a valid zip file');

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => 'file://' . $invalidZip,
                    'save_path' => 'test',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);

        // 应该抛出异常
        expect(function () use ($downloader) {
            $downloader->handle();
        })->toThrow(\Exception::class);
    });

    it('文件过滤时文件不存在应该跳过', function () {
        $zipFile = 'file://' . $this->fixturesDir . '/simple-package.zip';

        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => $zipFile,
                    'save_path' => 'filtered',
                    'only_files' => [
                        'README.md',           // 存在
                        'non-existent.js',     // 不存在
                        'dist/app.js',         // 存在
                        'missing/file.txt',    // 不存在
                    ],
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        $targetPath = $this->tempDir . '/assets/filtered';

        // 应该成功创建目录
        expect($targetPath)->toBeDirectory();
        // 存在的文件应该被复制
        expect($targetPath . '/README.md')->toBeFile();
        expect($targetPath . '/dist/app.js')->toBeFile();
        // 不存在的文件不应该影响其他文件的复制
    });


    it('缺少必需配置时输出警告并继续', function () {
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                ['url' => '', 'save_path' => ''],  // 缺少 URL 和 save_path
                [
                    'url' => 'file://' . $this->fixturesDir . '/simple-package.zip',
                    'save_path' => 'valid',
                ],
            ],
        ]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        // 第二个包应该成功下载
        $targetPath = $this->tempDir . '/assets/valid';
        expect($targetPath)->toBeDirectory();
        expect($targetPath . '/README.md')->toBeFile();
    });

    it('多次调用 handle 方法不会冲突', function () {
        // 模拟多次调用 handle 方法
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => 'file://' . $this->fixturesDir . '/simple-package.zip',
                    'save_path' => 'pkg1',
                ],
            ],
        ]);

        $downloader1 = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader1->handle();

        // 更新配置下载第二个包
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'assets',
            'assets_pkgs' => [
                [
                    'url' => 'file://' . $this->fixturesDir . '/nested-package.zip',
                    'save_path' => 'pkg2',
                ],
            ],
        ]);

        $downloader2 = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader2->handle();

        // 两个包都应该成功下载
        expect($this->tempDir . '/assets/pkg1')->toBeDirectory();
        expect($this->tempDir . '/assets/pkg2')->toBeDirectory();
        expect($this->tempDir . '/assets/pkg1/README.md')->toBeFile();
        expect($this->tempDir . '/assets/pkg2/lib/Package.php')->toBeFile();
    });
});
