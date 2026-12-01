# PHP Webview 扩展

[EN](./README.md) | **中文**

一个原生 PHP 扩展，提供轻量级、跨平台的嵌入式浏览器功能，具有窗口管理特性。基于 [webview/webview](https://github.com/webview/webview) 构建，该扩展使开发者能够使用 Web 技术创建桌面应用程序。

与 [static-php-cli](https://github.com/crazywhalecc/static-php-cli) 和 [phpmicro](https://github.com/dixyes/phpmicro) 结合使用时，非常适合构建单文件 GUI 应用程序。

| Windows | macOS | Linux |
|---------|-------|-------|
| ![Windows](./assets/windows.png) | ![macOS](./assets/macos.png) | ![Linux](./assets/linux.png) |

## 功能特性

- 需要 64 位 PHP，支持 8.2 至 8.6。
- **跨平台**：原生支持 Windows、macOS 和 Linux
- **轻量级**：使用原生 webview 组件，开销最小
- **窗口管理**：
  - `maximize()` / `unmaximize()` - 窗口最大化控制
  - `minimize()` / `unminimize()` - 窗口最小化控制
  - `hide()` / `show()` - 窗口可见性控制
  - `fullscreen($enable = true)` - 全屏模式切换
- **状态监控**：实时窗口状态查询（最大化、最小化、可见、全屏）
- **PHP 集成**：原生扩展，具有适当的错误处理和类型安全

> **API 参考**：查看 [webview.stub.php](./webview.stub.php) 获取完整的方法文档。

## 快速开始

为了快速体验 webview 扩展，可以从 [Releases](https://github.com/happystraw/php-ext-webview/releases) 页面下载预构建的 PHP 可执行文件。

> 本构建只包含少量扩展，如需更多功能请参考下方源码构建和 GitHub Actions 构建。

### Linux/macOS

**CLI：**

```bash
# 1. 下载对应架构的 php-cli-8.4-*.zip
# 2. 解压并设置执行权限
# 3. 运行示例
chmod +x ./php
./php examples/basic.php
```

**Micro：**：

```bash
# 1. 下载对应架构的 php-micro-8.4-*.zip
# 2. 解压并设置执行权限
# 3. 合并成单文件程序并运行
cat micro.sfx examples/basic.php > basic
chmod +x basic
./basic
```

### Windows

> **注意**：Windows 版本使用 UPX 压缩，可能触发杀毒软件警报，请添加信任或自行构建。

**CLI：**

```cmd
REM 1. 下载对应架构的 php-cli-8.4-windows-*.zip
REM 2. 解压到任意目录
REM 3. 运行示例
.\php.exe examples\basic.php
```

**Micro：**

```cmd
REM 1. 下载对应架构的 php-micro-8.4-windows-*.zip
REM 2. 解压到任意目录
REM 3. 合并成单文件程序并运行
COPY /b micro.sfx + examples\basic.php basic.exe
.\basic.exe
```

## 从源码构建

### 前置要求

在构建之前，请确保您的平台已安装所需的依赖项：

- **Linux**：GTK 和 WebKitGTK 开发包
- **macOS**：Xcode 命令行工具
- **Windows**：Visual Studio 构建工具

> **详细要求**：查看 [webview/webview](https://github.com/webview/webview) 获取平台特定的前置要求。

### Linux/macOS

```bash
phpize
./configure --enable-webview
make -j$(nproc)
make install
```

### Windows

按照 [PHP Extensions](https://github.com/php/php-windows-builder?tab=readme-ov-file#php-extensions) 指南在 Windows 上构建 PHP 扩展。

## 使用 GitHub Actions 构建

打开 **Actions → Build PHP CLI and Micro with SPC → Run workflow**。默认构建 PHP 8.6，仅指定 webview 扩展，覆盖 Linux 和 macOS 的 x64、ARM64 以及 Windows x64，每个平台都构建 NTS 和 ZTS。每个任务测试通过后，可在运行页面的 **Artifacts** 下载归档。Windows 默认包含 `php.exe`、控制台版 `micro-console.sfx` 和无控制台版 `micro-gui.sfx`。

可选择 PHP 8.2 至 8.6 的分支或具体补丁版本、平台、线程模式和产物。扩展名用逗号分隔，始终包含 webview。默认运行 `tests/` 下的全部 PHPT。选择 `smoke-only` 可只验证启动。即使只下载 Micro，PHPT 也会使用相同配置构建的 CLI 运行。每个选中的 Micro 变体还会实际执行拼接的 PHP 脚本。

以下命令运行完整测试并导出 Windows 无控制台 Micro。

```bash
gh workflow run build-all.yml --ref zig-rework \
  -f php-version=8.5.6 -f platform=windows-x86_64 -f mode=zts \
  -f sapi=micro-gui -f extensions=webview,mbstring
```
