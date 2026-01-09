<?php

use Kriss\ComposerAssetsPlugin\DTO\AssetPkgNpmDTO;

describe('AssetPkgNpmDTO', function () {
    it('自动生成普通包的下载 URL', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => 'lodash',
            'version' => '4.17.21',
        ]);

        expect($dto->url)->toBe('https://registry.npmjs.org/lodash/-/lodash-4.17.21.tgz');
    });

    it('自动生成 scoped 包的下载 URL', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => '@element-plus/icons-vue',
            'version' => '2.0.0',
        ]);

        expect($dto->url)->toBe('https://registry.npmjs.org/@element-plus/icons-vue/-/icons-vue-2.0.0.tgz');
    });

    it('自动生成保存路径', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => 'lodash',
            'version' => '4.17.21',
        ]);

        expect($dto->save_path)->toBe('lodash@4.17.21');
    });

    it('自动生成 scoped 包的保存路径', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => '@vue/reactivity',
            'version' => '3.0.0',
        ]);

        expect($dto->save_path)->toBe('@vue/reactivity@3.0.0');
    });

    it('自定义 URL 会覆盖自动生成的', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => 'lodash',
            'version' => '4.17.21',
            'url' => 'https://custom.url/file.tgz',
        ]);

        expect($dto->url)->toBe('https://custom.url/file.tgz');
    });

    it('自定义保存路径会覆盖自动生成的', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => 'lodash',
            'version' => '4.17.21',
            'save_path' => 'custom/path',
        ]);

        expect($dto->save_path)->toBe('custom/path');
    });

    it('继承父类属性', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => 'lodash',
            'version' => '4.17.21',
            'dep' => 'some/package',
            'only_files' => ['lodash.min.js'],
        ]);

        expect($dto->dep)->toBe('some/package')
            ->and($dto->only_files)->toBe(['lodash.min.js']);
    });

    it('处理只有 scope 没有包名的边界情况', function () {
        $dto = new AssetPkgNpmDTO([
            'name' => '@scope',
            'version' => '1.0.0',
        ]);

        expect($dto->url)->toBe('https://registry.npmjs.org/@scope/-/@scope-1.0.0.tgz');
    });
});
