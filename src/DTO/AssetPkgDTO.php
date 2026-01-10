<?php

namespace Kriss\ComposerAssetsPlugin\DTO;

class AssetPkgDTO extends BaseDTO
{
    /**
     * download url
     */
    public string $url = '';

    /**
     * path to save
     * relative to extra['assets-dir']
     */
    public string $save_path = '';

    /**
     * which composer require/require-dev dependent
     * skip install if dep not exist in require/require-dev
     */
    public string $dep = '';

    /**
     * only need files after download
     * support fileNames and path
     * @var array<string>
     */
    public array $only_files = [];
}