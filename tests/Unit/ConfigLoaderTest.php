<?php

use Composer\Composer;
use Composer\Config;
use Composer\Package\RootPackage;
use Kriss\ComposerAssetsPlugin\ConfigLoader;

beforeEach(function () {
    $this->tempDir = createTempDir();

    $this->composer = new Composer();
    $this->config = new Config(false);
    $this->config->merge([
        'config' => [
            'vendor-dir' => $this->tempDir . '/vendor',
        ],
    ]);
    $this->composer->setConfig($this->config);

    $package = new RootPackage('test/package', '1.0.0', '1.0.0');
    $this->composer->setPackage($package);
});

afterEach(function () {
    if (isset($this->tempDir) && is_dir($this->tempDir)) {
        removeDirectory($this->tempDir);
    }
});

describe('ConfigLoader', function () {
    it('从 composer extra 中读取配置（下划线格式）', function () {
        $this->composer->getPackage()->setExtra([
            'assets_dir' => 'public/assets',
            'assets_pkgs' => [
                [
                    'type' => 'npm',
                    'name' => 'vue',
                    'version' => '3.4.0',
                ],
            ],
        ]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config)->toBeArray();
        expect($config['assets-dir'])->toBe('public/assets');
        expect($config['assets-pkgs'])->toHaveCount(1);
        expect($config['assets-pkgs'][0]['type'])->toBe('npm');
    });

    it('从 composer extra 中读取配置（连字符格式）', function () {
        $this->composer->getPackage()->setExtra([
            'assets-dir' => 'assets',
            'assets-pkgs' => [
                [
                    'type' => 'github',
                    'name' => 'twbs/bootstrap',
                    'version' => 'v5.3.2',
                ],
            ],
        ]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config)->toBeArray();
        expect($config['assets-dir'])->toBe('assets');
        expect($config['assets-pkgs'])->toHaveCount(1);
    });

    it('从 JSON 配置文件中读取配置', function () {
        $configFile = $this->tempDir . '/assets.config.json';
        file_put_contents($configFile, json_encode([
            'assets-dir' => 'public/assets',
            'assets-pkgs' => [
                [
                    'type' => 'npm',
                    'name' => 'react',
                    'version' => '18.2.0',
                ],
            ],
        ]));

        $this->composer->getPackage()->setExtra([
            'assets-config' => 'assets.config.json',
        ]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config)->toBeArray();
        expect($config['assets-dir'])->toBe('public/assets');
        expect($config['assets-pkgs'])->toHaveCount(1);
        expect($config['assets-pkgs'][0]['name'])->toBe('react');
    });

    it('从 PHP 配置文件中读取配置', function () {
        $configFile = $this->tempDir . '/assets.config.php';
        file_put_contents($configFile, '<?php
return [
    "assets-dir" => "assets",
    "assets-pkgs" => [
        [
            "type" => "url",
            "url" => "https://example.com/package.zip",
            "save-path" => "custom",
        ],
    ],
];
');

        $this->composer->getPackage()->setExtra([
            'assets-config' => 'assets.config.php',
        ]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config)->toBeArray();
        expect($config['assets-dir'])->toBe('assets');
        expect($config['assets-pkgs'])->toHaveCount(1);
        expect($config['assets-pkgs'][0]['type'])->toBe('url');
    });

    it('配置文件不存在时抛出异常', function () {
        $this->composer->getPackage()->setExtra([
            'assets-config' => 'non-existent.json',
        ]);

        $loader = new ConfigLoader($this->composer);

        expect(function () use ($loader) {
            $loader->load();
        })->toThrow(\Exception::class, 'Assets config file not found');
    });

    it('不支持的文件格式时抛出异常', function () {
        $configFile = $this->tempDir . '/assets.config.txt';
        file_put_contents($configFile, 'invalid content');

        $this->composer->getPackage()->setExtra([
            'assets-config' => 'assets.config.txt',
        ]);

        $loader = new ConfigLoader($this->composer);

        expect(function () use ($loader) {
            $loader->load();
        })->toThrow(\Exception::class, 'Unsupported config file format');
    });

    it('PHP 配置文件不返回数组时抛出异常', function () {
        $configFile = $this->tempDir . '/assets.config.php';
        file_put_contents($configFile, '<?php return "invalid";');

        $this->composer->getPackage()->setExtra([
            'assets-config' => 'assets.config.php',
        ]);

        $loader = new ConfigLoader($this->composer);

        expect(function () use ($loader) {
            $loader->load();
        })->toThrow(\Exception::class, 'must return an array');
    });

    it('配置文件支持下划线格式（snake_case）', function () {
        $configFile = $this->tempDir . '/assets.config.json';
        file_put_contents($configFile, json_encode([
            'assets_dir' => 'public',
            'assets_pkgs' => [],
        ]));

        $this->composer->getPackage()->setExtra([
            'assets-config' => 'assets.config.json',
        ]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config['assets-dir'])->toBe('public');
    });

    it('空配置时返回默认值', function () {
        $this->composer->getPackage()->setExtra([]);

        $loader = new ConfigLoader($this->composer);
        $config = $loader->load();

        expect($config['assets-dir'])->toBe('');
        expect($config['assets-pkgs'])->toBe([]);
    });
});
