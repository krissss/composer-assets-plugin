# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 架构概览

该插件通过 Composer 插件机制实现静态资源管理。核心思路是复用 Composer 的下载基础设施，通过 MockPackage 将任意 URL 包装成 Composer 包，从而利用 Composer 的下载管理器处理各种压缩格式。

### 核心组件

**Plugin** (src/Plugin.php)
- 实现 `PluginInterface`、`Capable`、`EventSubscriberInterface` 三个接口
- 注册事件：POST_INSTALL_CMD、POST_UPDATE_CMD 自动触发下载
- 通过 CommandProvider 提供 `composer assets-download` 命令

**AssetDownloader** (src/AssetDownloader.php)
- 核心业务逻辑，协调配置解析、依赖检查、下载、文件过滤
- 使用 ExtraDTO 解析配置，根据 type 创建对应的 AssetPkgDTO 子类
- 通过 MockPackage + Composer DownloadManager 实现下载

**MockPackage** (src/MockPackage.php)
- 继承 `Composer\Package\Package`，将 URL 包装成 Composer 包
- `parseDistType()` 自动识别 zip/tar.gz/tgz 格式
- 设置 installationSource 为 'dist'，触发 Composer 的下载逻辑

**DTO 层** (src/DTO/)
- 策略模式：ExtraDTO 根据 type 字段创建不同的 AssetPkgDTO 实例
- `AssetPkgNpmDTO`: 自动构建 `https://registry.npmjs.org/{name}/-/{name}-{version}.tgz`
- `AssetPkgGithubDTO`: 自动构建 `https://github.com/{name}/archive/refs/tags/{version}.tar.gz`
- 工厂方法在 ExtraDTO 构造函数的 `$assetPkgTypeMap` 中定义

### 核心流程

```
composer install/update/assets-download
    ↓
Plugin.triggerDownload()
    ↓
AssetDownloader.handle()
    ↓
1. ExtraDTO 解析 extra 配置
2. 遍历 assets_pkgs
3. checkDepExist() 检查 composer 依赖
4. 文件存在则跳过
5. MockPackage 包装 URL
6. DownloadManager.download() + install() 到 {path}_temp
7. keepOnlyFiles() 处理文件过滤
8. Filesystem.rename() {path}_temp → {path}
```

### 关键实现细节

**依赖检查** (AssetDownloader.php:77-92)
- 缓存 composer 包的 requires 和 devRequires 到 `$_deps`
- 检查配置的 `dep` 是否在依赖列表中

**文件过滤的原子性** (AssetDownloader.php:119-156)
- 先备份目标目录到 `{path}_bak`
- 从临时目录复制 only_files 指定的文件
- 成功后删除备份和临时目录
- 失败时从备份恢复，重新抛出异常

**避免重复下载** (AssetDownloader.php:46-49)
- 目标路径存在则直接跳过
- 如需更新，需手动删除目标目录

## 代码组织

```
src/
├── Plugin.php              # 插件入口
├── AssetDownloader.php     # 核心逻辑
├── MockPackage.php         # URL 包装器
├── DownloadCommand.php     # CLI 命令
├── CommandProvider.php     # 命令提供者
└── DTO/                    # 数据传输对象
    ├── BaseDTO.php
    ├── ExtraDTO.php        # extra 配置解析
    ├── AssetPkgDTO.php     # 通用 URL 配置
    ├── AssetPkgNpmDTO.php  # NPM 配置
    └── AssetPkgGithubDTO.php # GitHub 配置
```

## 开发注意事项

- 所有文件操作使用 `Composer\Util\Filesystem`
- 错误处理通过 try-catch-finally 确保资源清理
- 配置验证宽松，缺失必需字段时输出 warning 并跳过
- 支持 .zip/.tar.gz/.tgz 三种压缩格式
