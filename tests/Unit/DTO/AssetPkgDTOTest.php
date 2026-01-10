<?php

use Kriss\ComposerAssetsPlugin\DTO\AssetPkgDTO;

describe('AssetPkgDTO', function () {
    it('有正确的默认值', function () {
        $dto = new AssetPkgDTO([]);

        expect($dto->url)->toBe('')
            ->and($dto->save_path)->toBe('')
            ->and($dto->dep)->toBe('')
            ->and($dto->only_files)->toBe([]);
    });

    it('可以设置所有属性', function () {
        $dto = new AssetPkgDTO([
            'url' => 'https://example.com/file.zip',
            'save_path' => 'assets/lib',
            'dep' => 'some/package',
            'only_files' => ['dist/main.js', 'dist/style.css'],
        ]);

        expect($dto->url)->toBe('https://example.com/file.zip')
            ->and($dto->save_path)->toBe('assets/lib')
            ->and($dto->dep)->toBe('some/package')
            ->and($dto->only_files)->toBe(['dist/main.js', 'dist/style.css']);
    });

    it('支持连字符格式的键名', function () {
        $dto = new AssetPkgDTO([
            'save-path' => 'assets/lib',
            'only-files' => ['file.js'],
        ]);

        expect($dto->save_path)->toBe('assets/lib')
            ->and($dto->only_files)->toBe(['file.js']);
    });

    it('部分属性设置时其他保持默认值', function () {
        $dto = new AssetPkgDTO([
            'url' => 'https://example.com/file.zip',
        ]);

        expect($dto->url)->toBe('https://example.com/file.zip')
            ->and($dto->save_path)->toBe('')
            ->and($dto->dep)->toBe('')
            ->and($dto->only_files)->toBe([]);
    });
});
