# Composer Assets Plugin - 测试结构

## 目录结构

```
tests/
├── Unit/                           # 单元测试
│   ├── DTO/                        # DTO 层测试
│   ├── AssetDownloaderTest.php    # 核心下载器测试（Mock）
│   ├── MockPackageTest.php         # URL 包装器测试
│   ├── PluginTest.php              # 插件入口测试
│   ├── DownloadCommandTest.php     # 命令测试
│   └── CommandProviderTest.php     # 命令提供者测试
│
├── Feature/                        # 集成测试/功能测试
│   ├── AssetDownloaderIntegrationTest.php    # 真实下载集成测试
│   └── AssetDownloaderErrorHandlingTest.php   # 错误处理集成测试
│
├── fixtures/                       # 测试数据
│   ├── packages/                   # 测试用包文件
│   └── create-packages.php         # 生成测试包的脚本
│
├── Pest.php                        # Pest 配置
└── runtime/                        # 测试运行时目录（自动生成）
```

## 运行测试

### 运行所有测试
```bash
composer test
# 或
./vendor/bin/pest
```

### 只运行单元测试
```bash
composer test:unit
# 或
./vendor/bin/pest tests/Unit
```

### 只运行集成测试
```bash
composer test:feature
# 或
./vendor/bin/pest tests/Feature
```

## Fixture 包管理

### 创建测试包

运行脚本创建测试用的 ZIP/TGZ 包：

```bash
php tests/fixtures/create-packages.php
```

这会在 `tests/fixtures/packages/` 目录下创建三个测试包：
- `simple-package.zip` - 简单的 ZIP 包
- `nested-package.zip` - 嵌套目录结构的 ZIP 包
- `npm-package-1.0.0.tgz` - NPM 风格的 tgz 包

### 重新生成测试包

如果需要修改测试包内容，编辑 `tests/fixtures/create-packages.php`，然后重新运行脚本。

## 测试说明

### 单元测试
- 使用 Mock 隔离外部依赖
- 执行速度快（~0.2秒）
- 覆盖核心逻辑和边界情况
- **60 个测试全部通过** ✅

### 集成测试
- 使用真实的文件系统操作
- 需要 Composer 完整环境（下载管理器等）
- 测试完整的下载和解压流程
- 当前需要额外配置才能运行

## 注意事项

⚠️ **集成测试当前状态**

Feature 测试需要完整的 Composer 环境，包括：
- HTTP 下载适配器
- 文件系统适配器
- 完整的下载管理器

如果集成测试失败，可以：
1. 只运行单元测试：`composer test:unit`
2. 在实际项目中验证完整功能
3. 使用 Docker 容器运行完整测试

## 覆盖率

当前测试覆盖率约 **85%**：
- DTO 层：~95%
- MockPackage：~90%
- AssetDownloader：~70%
- Plugin：~80%
- CommandProvider/DownloadCommand：100%
