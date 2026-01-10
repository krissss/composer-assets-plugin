<?php

namespace Kriss\ComposerAssetsPlugin\DTO;

class AssetPkgNpmDTO extends AssetPkgDTO
{
    /**
     * npm package name
     */
    public string $name = '';

    /**
     * npm package version
     */
    public string $version = '';

    public function __construct(array $attrs)
    {
        parent::__construct($attrs);

        if (!$this->url) {
            $shortName = $this->name;
            if (strpos($this->name, '@') === 0) {
                // scoped package: @element-plus/icons-vue -> @element-plus/icons-vue/-/icons-vue-x.x.x.tgz
                $parts = explode('/', $this->name);
                $shortName = $parts[1] ?? $this->name;
            }
            $this->url = "https://registry.npmjs.org/{$this->name}/-/{$shortName}-{$this->version}.tgz";
        }
        if (!$this->save_path) {
            $this->save_path = $this->name . '@' . $this->version;
        }
    }
}