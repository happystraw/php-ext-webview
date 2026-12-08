# PHP Webview 扩展

[EN](./README.md) | **中文**

这是一个使用 Zig 语言、基于 [phpz](https://github.com/happystraw/phpz) 框架开发的原生 PHP 扩展，提供轻量级、跨平台的嵌入式浏览器功能，具有窗口管理特性。基于 [zig-webview](https://github.com/happystraw/zig-webview) 构建，该扩展使开发者能够使用 Web 技术创建桌面应用程序。

C 实现见 [`0.3.1` 标签](https://github.com/happystraw/php-ext-webview/tree/0.3.1)。

与 [static-php-cli](https://github.com/crazywhalecc/static-php-cli) 和 [phpmicro](https://github.com/dixyes/phpmicro) 结合使用时，非常适合构建单文件 GUI 应用程序。

| Windows | macOS | Linux |
|---------|-------|-------|
| ![Windows](https://github.com/user-attachments/assets/ecf8c335-b2ad-46cb-8083-9509525b0801) | ![macOS](https://github.com/user-attachments/assets/7521f6d6-bad0-41ea-80e7-0b8a27b9ea02) | ![Linux](https://github.com/user-attachments/assets/89c42bc8-b91c-4585-b362-1347b643bcb4) |

## 快速开始

```php
<?php

$window = new Webview\Webview();
$window->setTitle('Hello');
$window->setSize(800, 600);
$window->setHtml('<h1>Hello from PHP!</h1>');
$window->run();
```

## 功能特性

- 需要 64 位 PHP，支持 8.2 至 8.6。
- **跨平台**：原生支持 Windows、macOS 和 Linux
- **轻量级**：使用原生 webview 组件，开销最小
- **窗口管理**：
  - `maximize()` / `unmaximize()` - 窗口最大化控制
  - `minimize()` / `unminimize()` - 窗口最小化控制
  - `hide()` / `show()` - 窗口可见性控制
  - `fullscreen()` / `unfullscreen()` - 进入或退出全屏模式
- **状态监控**：实时窗口状态查询（最大化、最小化、可见、全屏）
- **PHP 集成**：原生扩展，具有适当的错误处理和类型安全

> **API 参考**：查看 [webview.stub.php](./webview.stub.php) 获取完整的方法文档。

## 使用 PIE 安装

使用 [PIE](https://github.com/php/pie) 为 PHP CLI 安装扩展。Linux 和 macOS 用户请先安装[构建依赖](#前置要求)。macOS 用户还需按 [phpize 小节](#使用-phpize-构建)设置 SDK 路径。

```sh
pie install happystraw/webview
php --ri webview
```

## 从源码构建

### 前置要求

安装 Zig 0.17.1，以及当前平台所需的依赖：

- **Linux**：GTK 和 WebKitGTK 开发包
- **macOS**：Xcode 命令行工具
- **Windows**：PHP SDK 和 Windows SDK（构建脚本可下载两者）

> **详细要求**：各平台的依赖见 [zig-webview](https://github.com/happystraw/zig-webview)。

### 使用 Zig 构建（推荐）

在仓库根目录执行对应平台的命令。Linux 和 macOS 上的 `php-config` 应与目标 PHP CLI 匹配。

**Linux**

```sh
zig build -Doptimize=ReleaseSafe -Dphp-include-dir="$(php-config --include-dir)"
```

**macOS**

```sh
zig build -Doptimize=ReleaseSafe -Dphp-include-dir="$(php-config --include-dir)" -Dmacos-sdk="$(xcrun --sdk macosx --show-sdk-path)"
```

两个平台都可以用 `php -n -d extension=./modules/webview.so --ri webview` 验证扩展是否能加载。

**Windows**

可以在 Linux 或 macOS 上为 Windows x64 交叉编译 `modules/php_webview.dll`，也可以在 Windows 本机构建。两个构建脚本均复制自 [phpz](https://github.com/happystraw/phpz)。请将示例中的版本号替换为目标 PHP 版本。

- Bash（[scripts/build.sh](./scripts/build.sh)）：`./scripts/build.sh --target x86_64-windows-msvc --php-version 8.6.0`
- PowerShell（[scripts/build.ps1](./scripts/build.ps1)）：`./scripts/build.ps1 -Target x86_64-windows-msvc -PhpVersion 8.6.0`

两个脚本默认构建 NTS 版本。目标 PHP 为线程安全版本时，Bash 使用 `--zts`，PowerShell 使用 `-Zts`。

### 使用 phpize 构建

在 Linux 和 macOS 上通过 PIE 或 phpize 构建时，可以用环境变量 `WEBVIEW_ZIG_FLAGS` 覆盖默认参数 `-Doptimize=ReleaseSafe`。在 macOS 上，请在运行 `pie install` 或 `./configure` 前，在同一终端执行以下命令，保留默认优化设置并指定 macOS SDK：

```sh
export WEBVIEW_ZIG_FLAGS="-Doptimize=ReleaseSafe -Dmacos-sdk=$(xcrun --sdk macosx --show-sdk-path)"
```

```bash
phpize
./configure --enable-webview
make
make install
```

## 使用 static-php-cli 静态构建

[SPC 工作流](.github/workflows/build-all.yml)会将 webview 扩展编入 PHP 可执行文件。选择 CLI 可以运行 PHP 脚本，选择 Micro 可以将脚本打包为单个可执行文件。在 Linux 上，生成的程序仍需使用系统的 GTK 和 WebKitGTK 库。

### 使用 GitHub Actions 构建

打开 **Actions → Build PHP CLI and Micro with SPC → Run workflow**。默认构建 PHP 8.6，仅指定 webview 扩展，覆盖 Linux 和 macOS 的 x64、ARM64 以及 Windows x64，每个平台都构建 NTS 和 ZTS。每个任务测试通过后，可在运行页面的 **Artifacts** 下载归档。Windows 默认包含 `php.exe`、控制台版 `micro-console.sfx` 和无控制台版 `micro-gui.sfx`。

可选择 PHP 8.2 至 8.6 的分支或具体补丁版本、平台、线程模式和产物。扩展名用逗号分隔，始终包含 webview。默认运行 `tests/` 下的全部 PHPT。选择 `smoke-only` 可只验证启动。即使只下载 Micro，PHPT 也会使用相同配置构建的 CLI 运行。每个选中的 Micro 变体还会实际执行拼接的 PHP 脚本。

以下命令运行完整测试并导出 Windows 无控制台 Micro。

```bash
gh workflow run build-all.yml --ref zig-rework \
  -f php-version=8.5.6 -f platform=windows-x86_64 -f mode=zts \
  -f sapi=micro-gui -f extensions=webview,mbstring
```

### 使用预构建的运行时

从 [Releases](https://github.com/happystraw/php-ext-webview/releases) 下载与系统和架构对应的运行包。预编译运行包除 webview 外，还内置了少量 PHP 扩展，包括 curl、mbstring 和 OpenSSL。下表以 webview 0.4.0、PHP 8.6.0 的 NTS 构建为例。需要线程安全版本时，选择文件名中带 `-zts` 的包。

| 平台 | 下载文件名示例 | 解压内容 |
|---|---|---|
| Linux x64 | `webview-0.4.0-php-8.6.0-linux-x86_64-nts.tar.gz` | `php`、`micro.sfx`、`license/` |
| Linux ARM64 | `webview-0.4.0-php-8.6.0-linux-aarch64-nts.tar.gz` | `php`、`micro.sfx`、`license/` |
| macOS Intel | `webview-0.4.0-php-8.6.0-macos-x86_64-nts.tar.gz` | `php`、`micro.sfx`、`license/` |
| macOS Apple Silicon | `webview-0.4.0-php-8.6.0-macos-aarch64-nts.tar.gz` | `php`、`micro.sfx`、`license/` |
| Windows x64 | `webview-0.4.0-php-8.6.0-windows-x86_64-nts.zip` | `php.exe`、`micro-console.sfx`、`micro-gui.sfx`、`license/` |

若要给已有的 Windows PHP 安装扩展，请选择与 PHP 版本、线程模式和编译器匹配的 `php_webview-*.zip`。例如，tag 为 `v0.4.0` 时，`php_webview-v0.4.0-8.6-nts-vs18-x86_64.zip` 只包含同名的 `.dll` 文件。线程安全 DLL 包使用 `-ts-`。

#### Linux/macOS

**CLI：**

```bash
# 1. 下载对应架构的 PHP 运行时压缩包（.tar.gz）
# 2. 解压并设置执行权限
# 3. 运行示例
chmod +x ./php
./php examples/basic.php
```

**Micro：**

```bash
# 1. 下载对应架构的 PHP 运行时压缩包（.tar.gz）
# 2. 解压并设置执行权限
# 3. 合并成单文件程序并运行
cat micro.sfx examples/basic.php > basic
chmod +x basic
./basic
```

#### Windows

**CLI：**

```cmd
REM 1. 下载Windows x64 的 PHP 运行时压缩包（.zip）
REM 2. 解压到任意目录
REM 3. 运行示例
.\php.exe examples\basic.php
```

**Micro：**

```cmd
REM 1. 下载Windows x64 的 PHP 运行时压缩包（.zip）
REM 2. 解压到任意目录
REM 3. 合并成单文件程序并运行
COPY /b micro-gui.sfx + examples\basic.php basic.exe
.\basic.exe
```

## 许可证

本项目采用 [MIT 许可证](./LICENSE)。
