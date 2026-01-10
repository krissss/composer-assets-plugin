<?php

use Kriss\ComposerAssetsPlugin\DTO\BaseDTO;

describe('BaseDTO', function () {
    it('可以通过构造函数设置属性', function () {
        $dto = new class(['foo' => 'bar', 'baz' => 123]) extends BaseDTO {
            public $foo;
            public $baz;
        };

        expect($dto->foo)->toBe('bar')
            ->and($dto->baz)->toBe(123);
    });

    it('忽略未定义的属性', function () {
        $dto = new class(['foo' => 'bar', 'unknown' => 'value']) extends BaseDTO {
            public $foo;
        };

        expect($dto->foo)->toBe('bar')
            ->and(property_exists($dto, 'unknown'))->toBeFalse();
    });

    it('自动将连字符转换为下划线', function () {
        $dto = new class(['foo-bar' => 'value', 'baz-qux' => 123]) extends BaseDTO {
            public $foo_bar;
            public $baz_qux;
        };

        expect($dto->foo_bar)->toBe('value')
            ->and($dto->baz_qux)->toBe(123);
    });

    it('空数组时保留默认值', function () {
        $dto = new class([]) extends BaseDTO {
            public $foo = 'default';
        };

        expect($dto->foo)->toBe('default');
    });
});
