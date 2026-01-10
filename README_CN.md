# kriss/composer-assets-plugin

[英文](./README.md)

插件目的：

php 项目中需要用到静态资源（比如 jquery、bootstrap 等），

不想使用 npm（可能线上环境没有 nodejs），

不想从 npm 或 github 将对应的资源下载再放到项目中（会污染 git 记录，还可能存在开发者会更改了这类资源）

逻辑：使用 composer 插件，通过配置的 url 将资源下载到项目的某个文件夹下，并且可以指定提取部分文件

## Usage

### 1. 安装依赖

```bash
composer require kriss/composer-assets-plugin
```

### 2. 配置需要下载的资源

有两种配置方式：

#### 方式一：在 composer.json 中配置（传统方式）

配置项目根目录下的 `composer.json`，添加如下配置（去掉注释）：

```json5
{
  "extra": {
    "assets-dir": "public/assets", // 相对于 vendor 目录
    "assets-pkgs": [ // 数组
      {
        // 任意 url 的例子，从 github（目前仅支持 .zip/.tar.gz/.tgz 类的资源）
        "url": "https://github.com/baidu/amis/releases/download/v2.2.0/sdk.tar.gz",
        "save_path": "amis@2.2.0", // 将保存到 public/assets/amis@2.2.0 下
      },
      {
        // 任意 url 的例子，从 npm
        "url": "https://registry.npmjs.org/amis/-/amis-2.2.0.tgz",
        "save_path": "amis@2.2.0",
      },
      {
        // npm 的例子（建议）
        "type": "npm",
        "name": "amis", // npm package name
        "version": "2.2.0",
        "only_files": [ // 指定只要哪些文件，更改后需要删除下载后的目录，否则无法更新
          "sdk/thirds",
          "sdk/helper.css",
          "sdk/iconfont.css",
          "sdk/sdk.js"
        ],
        // "save_path": "amis/2.2.0", // 可以覆盖默认的 npm 保存路径地址
      },
      {
        // github 的例子（取的是源码）
        "type": "github",
        "name": "baidu/amis", // github repo
        "version": "v2.2.0" // github tag
      }
    ]
  }
}
```

#### 方式二：使用外部配置文件（推荐）

为了更好的可维护性，可以使用外部配置文件：

**第一步：** 在 composer.json 中添加 `assets-config` 配置：

```json5
{
  "extra": {
    "assets-config": "assets.config.php" // 或 "assets.config.json"
  }
}
```

**第二步：** 在项目根目录创建配置文件：

**选项 A：PHP 配置文件（assets.config.php）**

```php
<?php

return [
    'assets-dir' => 'public/assets',
    'assets-pkgs' => [
        [
            'type' => 'npm',
            'name' => 'vue',
            'version' => '3.4.0',
            'save-path' => 'vue',
            'only-files' => ['dist/vue.global.js'],
        ],
        [
            'type' => 'github',
            'name' => 'twbs/bootstrap',
            'version' => 'v5.3.2',
            'save-path' => 'bootstrap',
        ],
    ],
];
```

**选项 B：JSON 配置文件（assets.config.json）**

```json
{
  "assets-dir": "public/assets",
  "assets-pkgs": [
    {
      "type": "npm",
      "name": "vue",
      "version": "3.4.0",
      "save-path": "vue",
      "only-files": ["dist/vue.global.js"]
    }
  ]
}
```

> **注意：** 配置文件中可以使用 `assets_dir`（下划线）或 `assets-dir`（连字符）两种格式。

### 3. 执行下载

```bash
composer assets-download
# or
composer install # trigger from event
```
