<?php

use Kriss\ComposerAssetsPlugin\DTO\AssetPkgDTO;
use Kriss\ComposerAssetsPlugin\DTO\AssetPkgGithubDTO;
use Kriss\ComposerAssetsPlugin\DTO\AssetPkgNpmDTO;
use Kriss\ComposerAssetsPlugin\DTO\ExtraDTO;

describe('ExtraDTO', function () {
    it('有正确的默认值', function () {
        $dto = new ExtraDTO([]);

        expect($dto->assets_dir)->toBe('')
            ->and($dto->assets_pkgs)->toBe([]);
    });

    it('可以设置资源目录', function () {
        $dto = new ExtraDTO([
            'assets_dir' => 'public/assets',
        ]);

        expect($dto->assets_dir)->toBe('public/assets');
    });

    it('支持连字符格式的资源目录键名', function () {
        $dto = new ExtraDTO([
            'assets-dir' => 'public/assets',
        ]);

        expect($dto->assets_dir)->toBe('public/assets');
    });

    it('创建 URL 类型的资源包', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                [
                    'type' => 'url',
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/file',
                ],
            ],
        ]);

        expect($dto->assets_pkgs)->toHaveCount(1)
            ->and($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgDTO::class)
            ->and($dto->assets_pkgs[0]->url)->toBe('https://example.com/file.zip');
    });

    it('创建 NPM 类型的资源包', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                [
                    'type' => 'npm',
                    'name' => 'lodash',
                    'version' => '4.17.21',
                ],
            ],
        ]);

        expect($dto->assets_pkgs)->toHaveCount(1)
            ->and($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgNpmDTO::class)
            ->and($dto->assets_pkgs[0]->name)->toBe('lodash');
    });

    it('创建 GitHub 类型的资源包', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                [
                    'type' => 'github',
                    'name' => 'owner/repo',
                    'version' => 'v1.0.0',
                ],
            ],
        ]);

        expect($dto->assets_pkgs)->toHaveCount(1)
            ->and($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgGithubDTO::class)
            ->and($dto->assets_pkgs[0]->name)->toBe('owner/repo');
    });

    it('未指定类型时默认为 URL 类型', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                [
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/file',
                ],
            ],
        ]);

        expect($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgDTO::class)
            ->and($dto->assets_pkgs[0])->not->toBeInstanceOf(AssetPkgNpmDTO::class)
            ->and($dto->assets_pkgs[0])->not->toBeInstanceOf(AssetPkgGithubDTO::class);
    });

    it('未知类型时默认为 URL 类型', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                [
                    'type' => 'unknown',
                    'url' => 'https://example.com/file.zip',
                    'save_path' => 'lib/file',
                ],
            ],
        ]);

        expect($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgDTO::class);
    });

    it('可以同时创建多种类型的资源包', function () {
        $dto = new ExtraDTO([
            'assets_pkgs' => [
                ['type' => 'url', 'url' => 'https://example.com/file.zip', 'save_path' => 'lib/file'],
                ['type' => 'npm', 'name' => 'lodash', 'version' => '4.17.21'],
                ['type' => 'github', 'name' => 'owner/repo', 'version' => 'v1.0.0'],
            ],
        ]);

        expect($dto->assets_pkgs)->toHaveCount(3)
            ->and($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgDTO::class)
            ->and($dto->assets_pkgs[1])->toBeInstanceOf(AssetPkgNpmDTO::class)
            ->and($dto->assets_pkgs[2])->toBeInstanceOf(AssetPkgGithubDTO::class);
    });

    it('支持连字符格式的资源包键名', function () {
        $dto = new ExtraDTO([
            'assets-pkgs' => [
                ['type' => 'npm', 'name' => 'lodash', 'version' => '4.17.21'],
            ],
        ]);

        expect($dto->assets_pkgs)->toHaveCount(1)
            ->and($dto->assets_pkgs[0])->toBeInstanceOf(AssetPkgNpmDTO::class);
    });
});
