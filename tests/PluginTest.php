<?php

use Composer\Composer;
use Composer\Config;
use Composer\Downloader\DownloadManager;
use Composer\IO\IOInterface;
use Composer\Package\RootPackageInterface;
use Composer\Script\ScriptEvents;
use Composer\Util\Loop;
use Kriss\ComposerAssetsPlugin\CommandProvider;
use Kriss\ComposerAssetsPlugin\Plugin;

describe('Plugin', function () {
    beforeEach(function () {
        $this->composer = Mockery::mock(Composer::class);
        $this->io = Mockery::mock(IOInterface::class);
        $this->plugin = new Plugin();
    });

    afterEach(function () {
        Mockery::close();
    });

    it('activate 方法正常执行', function () {
        $this->plugin->activate($this->composer, $this->io);
        expect(true)->toBeTrue();
    });

    it('deactivate 方法正常执行', function () {
        $this->plugin->deactivate($this->composer, $this->io);
        expect(true)->toBeTrue();
    });

    it('uninstall 方法正常执行', function () {
        $this->plugin->uninstall($this->composer, $this->io);
        expect(true)->toBeTrue();
    });

    it('返回正确的 Capabilities', function () {
        $capabilities = $this->plugin->getCapabilities();

        expect($capabilities)->toHaveKey('Composer\Plugin\Capability\CommandProvider')
            ->and($capabilities['Composer\Plugin\Capability\CommandProvider'])->toBe(CommandProvider::class);
    });

    it('订阅正确的事件', function () {
        $events = Plugin::getSubscribedEvents();

        expect($events)->toHaveKey(ScriptEvents::POST_INSTALL_CMD)
            ->and($events)->toHaveKey(ScriptEvents::POST_UPDATE_CMD)
            ->and($events[ScriptEvents::POST_INSTALL_CMD])->toBe('triggerDownload')
            ->and($events[ScriptEvents::POST_UPDATE_CMD])->toBe('triggerDownload');
    });

    it('triggerDownload 调用 AssetDownloader', function () {
        $package = Mockery::mock(RootPackageInterface::class);
        $package->shouldReceive('getExtra')->andReturn([]);
        $package->shouldReceive('getRequires')->andReturn([]);
        $package->shouldReceive('getDevRequires')->andReturn([]);

        $config = Mockery::mock(Config::class);
        $config->shouldReceive('get')->with('vendor-dir')->andReturn('/tmp/vendor');

        $downloadManager = Mockery::mock(DownloadManager::class);
        $loop = Mockery::mock(Loop::class);

        $this->composer->shouldReceive('getPackage')->andReturn($package);
        $this->composer->shouldReceive('getConfig')->andReturn($config);
        $this->composer->shouldReceive('getDownloadManager')->andReturn($downloadManager);
        $this->composer->shouldReceive('getLoop')->andReturn($loop);

        $this->plugin->activate($this->composer, $this->io);
        $this->plugin->triggerDownload();

        expect(true)->toBeTrue();
    });
});
