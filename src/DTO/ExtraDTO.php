<?php

namespace Kriss\ComposerAssetsPlugin\DTO;

class ExtraDTO extends BaseDTO
{
    /**
     * Asset save default path，for all pkgs
     * relative to vendor dir
     */
    public string $assets_dir = '';

    /**
     * asset pkg
     * @var AssetPkgDTO[]
     */
    public array $assets_pkgs = [];

    /**
     * type map
     * @var array<string, string>
     */
    private array $assetPkgTypeMap = [
        'url' => AssetPkgDTO::class,
        'npm' => AssetPkgNpmDTO::class,
        'github' => AssetPkgGithubDTO::class,
    ];

    public function __construct(array $attrs)
    {
        parent::__construct($attrs);

        $this->assets_pkgs = array_map(fn (array $asset): AssetPkgDTO => new ($this->assetPkgTypeMap[$asset['type'] ?? 'url'] ?? AssetPkgDTO::class)($asset), $this->assets_pkgs);
    }
}
