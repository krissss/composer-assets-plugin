<?php

use Kriss\ComposerAssetsPlugin\CommandProvider;
use Kriss\ComposerAssetsPlugin\DownloadCommand;

describe('CommandProvider', function () {
    it('返回 DownloadCommand 命令', function () {
        $provider = new CommandProvider();
        $commands = $provider->getCommands();

        expect($commands)->toHaveCount(1)
            ->and($commands[0])->toBeInstanceOf(DownloadCommand::class);
    });
});
