# Webview Extension for PHP

**EN** | [中文](./README_CN.md)

A native PHP extension built with the [phpz](https://github.com/happystraw/phpz) framework for Zig. It provides lightweight, cross-platform embedded browser capabilities with window management features. Built on top of [zig-webview](https://github.com/happystraw/zig-webview), this extension enables developers to create desktop applications using web technologies.

For the C implementation, see tag [`0.3.1`](https://github.com/happystraw/php-ext-webview/tree/0.3.1).

Perfect for building single-file GUI applications when combined with [static-php-cli](https://github.com/crazywhalecc/static-php-cli) and [phpmicro](https://github.com/dixyes/phpmicro).

| Windows | macOS | Linux |
|---------|-------|-------|
| ![Windows](https://github.com/user-attachments/assets/ecf8c335-b2ad-46cb-8083-9509525b0801) | ![macOS](https://github.com/user-attachments/assets/7521f6d6-bad0-41ea-80e7-0b8a27b9ea02) | ![Linux](https://github.com/user-attachments/assets/89c42bc8-b91c-4585-b362-1347b643bcb4) |

## Quick Start

```php
<?php

$window = new Webview\Webview();
$window->setTitle('Hello');
$window->setSize(800, 600);
$window->setHtml('<h1>Hello from PHP!</h1>');
$window->run();
```

## Features

- Requires a 64-bit build of PHP 8.2 through 8.6.
- **Cross-platform**: Native support for Windows, macOS, and Linux
- **Lightweight**: Minimal overhead with native webview components
- **Window Management**:
  - `maximize()` / `unmaximize()` - Window maximization control
  - `minimize()` / `unminimize()` - Window minimization control
  - `hide()` / `show()` - Window visibility control
  - `fullscreen()` / `unfullscreen()` - Fullscreen mode control
- **State Monitoring**: Real-time window state queries (maximized, minimized, visible, fullscreen)
- **PHP Integration**: Native extension with proper error handling and type safety

> **API Reference**: See [webview.stub.php](./webview.stub.php) for complete method documentation.

## Installation with PIE

Install the extension for your PHP CLI with [PIE](https://github.com/php/pie). On Linux and macOS, follow the [source build prerequisites](#prerequisites) first, including the [macOS SDK setting](#building-with-phpize) for PIE.

```sh
pie install happystraw/webview
php --ri webview
```

## Building from Source

### Prerequisites

Install Zig 0.17.1 and ensure you have the required dependencies for your platform:

- **Linux**: GTK and WebKitGTK development packages
- **macOS**: Xcode command line tools
- **Windows**: PHP and Windows SDKs (the build script can download both)

> **Detailed Requirements**: See [zig-webview](https://github.com/happystraw/zig-webview) for platform-specific prerequisites.

### Building with Zig (recommended)

From the repository root, use the `php-config` that matches your PHP CLI.

**Linux**

```sh
zig build -Doptimize=ReleaseSafe -Dphp-include-dir="$(php-config --include-dir)"
```

**macOS**

```sh
zig build -Doptimize=ReleaseSafe -Dphp-include-dir="$(php-config --include-dir)" -Dmacos-sdk="$(xcrun --sdk macosx --show-sdk-path)"
```

On either platform, verify the resulting extension with `php -n -d extension=./modules/webview.so --ri webview`.

**Windows**

You can cross-compile `modules/php_webview.dll` for Windows x64 from Linux or macOS, or build it on Windows. Both build scripts are copied from [phpz](https://github.com/happystraw/phpz). Set the PHP version to match your target installation.

- Bash ([scripts/build.sh](./scripts/build.sh)): `./scripts/build.sh --target x86_64-windows-msvc --php-version 8.6.0`
- PowerShell ([scripts/build.ps1](./scripts/build.ps1)): `./scripts/build.ps1 -Target x86_64-windows-msvc -PhpVersion 8.6.0`

Both default to NTS. For thread-safe PHP, add `--zts` in Bash or `-Zts` in PowerShell.

### Building with phpize

For PIE and phpize builds on Linux and macOS, set the `WEBVIEW_ZIG_FLAGS` environment variable to override the default Zig build flags (`-Doptimize=ReleaseSafe`). On macOS, run this in the same shell before `pie install` or `./configure` to keep the default optimization and select the macOS SDK:

```sh
export WEBVIEW_ZIG_FLAGS="-Doptimize=ReleaseSafe -Dmacos-sdk=$(xcrun --sdk macosx --show-sdk-path)"
```

```bash
phpize
./configure --enable-webview
make
make install
```

## Static builds with static-php-cli

The [SPC workflow](.github/workflows/build-all.yml) builds webview into the PHP executable. Choose CLI to run PHP scripts, or Micro to package a PHP script as a single executable. On Linux, the resulting program still uses the system GTK and WebKitGTK libraries.

### Building with GitHub Actions

Open **Actions → Build PHP CLI and Micro with SPC → Run workflow**. The defaults build PHP 8.6 with webview on Linux and macOS (x64 and ARM64) and Windows (x64), in both NTS and ZTS modes. Each job tests its binaries and uploads a downloadable archive under **Artifacts**. Windows archives include `php.exe`, `micro-console.sfx`, and `micro-gui.sfx` by default.

Choose a PHP series (8.2–8.6) or exact patch, platform, thread-safety mode, and executable. The extensions field accepts comma-separated SPC extension names. Webview is always included. By default, the workflow runs the full PHPT suite in `tests/`. Select `smoke-only` for startup checks only. PHPT uses a CLI built with the selected configuration, including for Micro-only downloads. Each selected Micro variant also executes an appended PHP probe.

This command runs the full suite and packages the Windows GUI Micro stub.

```bash
gh workflow run build-all.yml --ref zig-rework \
  -f php-version=8.5.6 -f platform=windows-x86_64 -f mode=zts \
  -f sapi=micro-gui -f extensions=webview,mbstring
```

### Using the pre-built runtimes

Download the runtime for your OS and architecture from [Releases](https://github.com/happystraw/php-ext-webview/releases). The pre-built runtimes include webview and a small selection of PHP extensions, including curl, mbstring and OpenSSL. These example filenames use webview 0.4.0 and PHP 8.6.0 NTS. For a thread-safe runtime, choose the corresponding `-zts` archive.

| Platform | Example download filename | Archive contents |
|---|---|---|
| Linux x64 | `webview-0.4.0-php-8.6.0-linux-x86_64-nts.tar.gz` | `php`, `micro.sfx`, `license/` |
| Linux ARM64 | `webview-0.4.0-php-8.6.0-linux-aarch64-nts.tar.gz` | `php`, `micro.sfx`, `license/` |
| macOS Intel | `webview-0.4.0-php-8.6.0-macos-x86_64-nts.tar.gz` | `php`, `micro.sfx`, `license/` |
| macOS Apple Silicon | `webview-0.4.0-php-8.6.0-macos-aarch64-nts.tar.gz` | `php`, `micro.sfx`, `license/` |
| Windows x64 | `webview-0.4.0-php-8.6.0-windows-x86_64-nts.zip` | `php.exe`, `micro-console.sfx`, `micro-gui.sfx`, `license/` |

For an existing Windows PHP installation, choose the `php_webview-*.zip` matching its PHP series, thread mode and compiler. For example, with tag `v0.4.0`, `php_webview-v0.4.0-8.6-nts-vs18-x86_64.zip` contains only the DLL of the same basename. Thread-safe DLL archives use `-ts-`.

#### Linux/macOS

**CLI:**

```bash
# 1. Download the PHP runtime archive for your architecture (.tar.gz)
# 2. Extract and set execution permissions
# 3. Run examples
chmod +x ./php
./php examples/basic.php
```

**Micro:**

```bash
# 1. Download the PHP runtime archive for your architecture (.tar.gz)
# 2. Extract and set execution permissions
# 3. Merge into single file program and run
cat micro.sfx examples/basic.php > basic
chmod +x basic
./basic
```

#### Windows

**CLI:**

```cmd
REM 1. Download the Windows x64 PHP runtime archive (.zip)
REM 2. Extract to any directory
REM 3. Run examples
.\php.exe examples\basic.php
```

**Micro:**

```cmd
REM 1. Download the Windows x64 PHP runtime archive (.zip)
REM 2. Extract to any directory
REM 3. Merge into single file program and run
COPY /b micro-gui.sfx + examples\basic.php basic.exe
.\basic.exe
```

## License

Licensed under the [MIT License](./LICENSE).
