<?php

use Kriss\ComposerAssetsPlugin\DownloadCommand;

describe('DownloadCommand', function () {
    it('命令名称为 assets-download', function () {
        $command = new DownloadCommand();

        expect($command->getName())->toBe('assets-download');
    });

    it('命令已正确配置', function () {
        $command = new DownloadCommand();

        expect($command->getName())->not->toBeNull()
            ->and($command->getName())->toBe('assets-download');
    });
});
