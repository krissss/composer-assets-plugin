<?php

use Kriss\ComposerAssetsPlugin\DTO\AssetPkgGithubDTO;

describe('AssetPkgGithubDTO', function () {
    it('自动生成 GitHub 下载 URL', function () {
        $dto = new AssetPkgGithubDTO([
            'name' => 'owner/repo',
            'version' => 'v1.0.0',
        ]);

        expect($dto->url)->toBe('https://github.com/owner/repo/archive/refs/tags/v1.0.0.tar.gz');
    });

    it('自动生成保存路径', function () {
        $dto = new AssetPkgGithubDTO([
            'name' => 'owner/repo',
            'version' => 'v1.0.0',
        ]);

        expect($dto->save_path)->toBe('owner/repo@v1.0.0');
    });

    it('自定义 URL 会覆盖自动生成的', function () {
        $dto = new AssetPkgGithubDTO([
            'name' => 'owner/repo',
            'version' => 'v1.0.0',
            'url' => 'https://custom.url/file.tar.gz',
        ]);

        expect($dto->url)->toBe('https://custom.url/file.tar.gz');
    });

    it('自定义保存路径会覆盖自动生成的', function () {
        $dto = new AssetPkgGithubDTO([
            'name' => 'owner/repo',
            'version' => 'v1.0.0',
            'save_path' => 'custom/path',
        ]);

        expect($dto->save_path)->toBe('custom/path');
    });

    it('继承父类属性', function () {
        $dto = new AssetPkgGithubDTO([
            'name' => 'owner/repo',
            'version' => 'v1.0.0',
            'dep' => 'some/package',
            'only_files' => ['dist/main.js'],
        ]);

        expect($dto->dep)->toBe('some/package')
            ->and($dto->only_files)->toBe(['dist/main.js']);
    });

    it('空参数时生成默认格式的 URL 和路径', function () {
        $dto = new AssetPkgGithubDTO([]);

        expect($dto->name)->toBe('')
            ->and($dto->version)->toBe('')
            ->and($dto->url)->toBe('https://github.com//archive/refs/tags/.tar.gz')
            ->and($dto->save_path)->toBe('@');
    });
});
