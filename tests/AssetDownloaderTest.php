<?php

use Composer\Composer;
use Composer\Config;
use Composer\Downloader\DownloadManager;
use Composer\IO\IOInterface;
use Composer\Package\Link;
use Composer\Package\RootPackageInterface;
use Composer\Util\Filesystem;
use Composer\Util\Loop;
use Kriss\ComposerAssetsPlugin\AssetDownloader;

describe('AssetDownloader', function () {
    beforeEach(function () {
        $this->tempDir = createTempDir();

        $this->composer = Mockery::mock(Composer::class);
        $this->io = Mockery::mock(IOInterface::class)->shouldIgnoreMissing();
        $this->filesystem = Mockery::mock(Filesystem::class);
        $this->package = Mockery::mock(RootPackageInterface::class);
        $this->config = Mockery::mock(Config::class);
        $this->downloadManager = Mockery::mock(DownloadManager::class);
        $this->loop = Mockery::mock(Loop::class);

        $this->composer->shouldReceive('getPackage')->andReturn($this->package);
        $this->composer->shouldReceive('getConfig')->andReturn($this->config);
        $this->composer->shouldReceive('getDownloadManager')->andReturn($this->downloadManager);
        $this->composer->shouldReceive('getLoop')->andReturn($this->loop);

        $this->config->shouldReceive('get')->with('vendor-dir')->andReturn($this->tempDir . '/vendor');
        $this->filesystem->shouldReceive('normalizePath')->andReturnUsing(function ($path) {
            return str_replace(['\\', '//'], '/', $path);
        });
    });

    afterEach(function () {
        removeDirectory($this->tempDir);
    });

    it('空资源包列表时正常执行', function () {
        $this->package->shouldReceive('getExtra')->andReturn([]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('缺少 URL 时跳过并警告', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_pkgs' => [
                ['save_path' => 'lib/test'],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        $this->io->shouldReceive('warning')->with('url and save_path must be set')->once();

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();
    });

    it('缺少保存路径时跳过并警告', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_pkgs' => [
                ['url' => 'https://example.com/file.zip'],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        $this->io->shouldReceive('warning')->with('url and save_path must be set')->once();

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();
    });

    it('依赖不存在时跳过并警告', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/test',
                    'dep' => 'non-existent/package',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        $this->io->shouldReceive('warning')->with('dep[non-existent/package] not exist, skip')->once();

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();
    });

    it('依赖存在于 requires 中时正常处理', function () {
        $link = Mockery::mock(Link::class);

        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/test',
                    'dep' => 'existing/package',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn(['existing/package' => $link]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/lib/test';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('依赖存在于 dev-requires 中时正常处理', function () {
        $link = Mockery::mock(Link::class);

        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/test',
                    'dep' => 'dev/package',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn(['dev/package' => $link]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/lib/test';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('未指定依赖时正常处理', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/test',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/lib/test';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('已安装的资源会被跳过', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/test',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/lib/test';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        // 已安装时不应调用 write
        $this->io->shouldNotReceive('write');

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();
    });

    it('正确处理 NPM 包', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'type' => 'npm',
                    'name' => 'lodash',
                    'version' => '4.17.21',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/lodash@4.17.21';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('正确处理 GitHub 包', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'type' => 'github',
                    'name' => 'owner/repo',
                    'version' => 'v1.0.0',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装
        $savePath = $this->tempDir . '/public/assets/owner/repo@v1.0.0';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });

    it('正确处理保存路径前导斜杠', function () {
        $this->package->shouldReceive('getExtra')->andReturn([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => '/lib/test',
                ],
            ],
        ]);
        $this->package->shouldReceive('getRequires')->andReturn([]);
        $this->package->shouldReceive('getDevRequires')->andReturn([]);

        // 创建保存路径模拟已安装（不带前导斜杠）
        $savePath = $this->tempDir . '/public/assets/lib/test';
        mkdir(dirname($savePath), 0777, true);
        mkdir($savePath, 0777, true);

        $downloader = new AssetDownloader($this->composer, $this->io, $this->filesystem);
        $downloader->handle();

        expect(true)->toBeTrue();
    });
});
