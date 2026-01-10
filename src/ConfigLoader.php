<?php

namespace Kriss\ComposerAssetsPlugin;

use Composer\Composer;
use Exception;

class ConfigLoader
{
    private Composer $composer;

    public function __construct(Composer $composer)
    {
        $this->composer = $composer;
    }

    /**
     * Load configuration from composer extra or external config file
     * @return array
     * @throws Exception
     */
    public function load(): array
    {
        $extra = $this->composer->getPackage()->getExtra();
        $configFile = $extra['assets-config'] ?? null;

        if ($configFile) {
            return $this->loadFromFile($configFile);
        }

        // Backward compatibility: load from extra (support both snake_case and kebab-case)
        return [
            'assets-dir' => $extra['assets-dir'] ?? $extra['assets_dir'] ?? '',
            'assets-pkgs' => $extra['assets-pkgs'] ?? $extra['assets_pkgs'] ?? [],
        ];
    }

    /**
     * Load configuration from external file
     * @param string $configFile
     * @return array
     * @throws Exception
     */
    private function loadFromFile(string $configFile): array
    {
        $projectRoot = dirname($this->composer->getConfig()->get('vendor-dir'));
        $configPath = $projectRoot . '/' . ltrim($configFile, '/');

        if (!file_exists($configPath)) {
            throw new Exception("Assets config file not found: {$configPath}");
        }

        $extension = pathinfo($configPath, PATHINFO_EXTENSION);

        return match ($extension) {
            'json' => $this->loadJsonFile($configPath),
            'php' => $this->loadPhpFile($configPath),
            default => throw new Exception("Unsupported config file format: {$extension}. Supported formats: json, php"),
        };
    }

    /**
     * Load JSON configuration file
     * @param string $path
     * @return array
     * @throws Exception
     */
    private function loadJsonFile(string $path): array
    {
        $content = file_get_contents($path);
        $config = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON in config file: " . json_last_error_msg());
        }

        return $this->normalizeConfig($config);
    }

    /**
     * Load PHP configuration file
     * @param string $path
     * @return array
     */
    private function loadPhpFile(string $path): array
    {
        $config = require $path;

        if (!is_array($config)) {
            throw new Exception("PHP config file must return an array: {$path}");
        }

        return $this->normalizeConfig($config);
    }

    /**
     * Normalize configuration keys
     * @param array $config
     * @return array
     */
    private function normalizeConfig(array $config): array
    {
        return [
            'assets-dir' => $config['assets-dir'] ?? $config['assets_dir'] ?? '',
            'assets-pkgs' => $config['assets-pkgs'] ?? $config['assets_pkgs'] ?? [],
        ];
    }
}
