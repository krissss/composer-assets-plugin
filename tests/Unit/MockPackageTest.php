<?php

use Kriss\ComposerAssetsPlugin\MockPackage;

describe('MockPackage', function () {
    it('正确创建 ZIP 格式的包', function () {
        $package = new MockPackage('https://example.com/path/to/file.zip');

        expect($package->getName())->toBe('composer-assets-plugin/example.com-path-to-file.zip')
            ->and($package->getVersion())->toBe('0.0.0')
            ->and($package->getPrettyVersion())->toBe('0.0.0')
            ->and($package->getDistUrl())->toBe('https://example.com/path/to/file.zip')
            ->and($package->getDistType())->toBe('zip')
            ->and($package->getInstallationSource())->toBe('dist');
    });

    it('正确识别 tar.gz 格式', function () {
        $package = new MockPackage('https://example.com/file.tar.gz');

        expect($package->getDistType())->toBe('tar');
    });

    it('正确识别 tgz 格式', function () {
        $package = new MockPackage('https://example.com/file.tgz');

        expect($package->getDistType())->toBe('tar');
    });

    it('支持 HTTP 协议的 URL', function () {
        $package = new MockPackage('http://example.com/file.zip');

        expect($package->getName())->toBe('composer-assets-plugin/example.com-file.zip')
            ->and($package->getDistUrl())->toBe('http://example.com/file.zip');
    });

    it('不支持的归档格式抛出异常', function () {
        expect(function () {
            new MockPackage('https://example.com/file.rar');
        })->toThrow(InvalidArgumentException::class, 'Failed to determine archive type for file.rar');
    });

    it('没有扩展名时抛出异常', function () {
        expect(function () {
            new MockPackage('https://example.com/file');
        })->toThrow(InvalidArgumentException::class, 'Failed to determine archive type for file');
    });

    it('正确处理 NPM 包的复杂 URL', function () {
        $package = new MockPackage('https://registry.npmjs.org/lodash/-/lodash-4.17.21.tgz');

        expect($package->getName())->toBe('composer-assets-plugin/registry.npmjs.org-lodash---lodash-4.17.21.tgz')
            ->and($package->getDistType())->toBe('tar');
    });

    it('正确处理 GitHub 归档 URL', function () {
        $package = new MockPackage('https://github.com/owner/repo/archive/refs/tags/v1.0.0.tar.gz');

        expect($package->getName())->toBe('composer-assets-plugin/github.com-owner-repo-archive-refs-tags-v1.0.0.tar.gz')
            ->and($package->getDistType())->toBe('tar');
    });
});
