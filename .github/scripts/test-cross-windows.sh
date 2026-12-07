#!/usr/bin/env bash
set -euo pipefail

failed=0
for version in $PHP_VERSIONS; do
    case "$version" in
        8.2.*|8.3.*) vs=16 ;;
        8.4.*|8.5.*) vs=17 ;;
        8.6.*) vs=18 ;;
        *) echo "Unsupported PHP version: $version" >&2; exit 1 ;;
    esac
    for mode in nts zts; do
        if [[ "$PHP_MODE" != both && "$PHP_MODE" != "$mode" ]]; then continue; fi
        echo "::group::Install PHP $version $mode"
        suffix=
        if [[ "$mode" == nts ]]; then suffix=-nts; fi
        zip="php-$version$suffix-Win32-vs$vs-x64.zip"
        runtime="$RUNNER_TEMP/php-$version-$mode"
        mkdir -p "$runtime"
        base=https://downloads.php.net/~windows
        if [[ "$version" =~ (alpha|beta|RC) ]]; then
            curl -fsSL --retry 3 "$base/qa/$zip" -o "$runtime/php.zip"
        else
            curl -fsSL --retry 3 "$base/releases/$zip" -o "$runtime/php.zip" ||
                curl -fsSL --retry 3 "$base/releases/archives/$zip" -o "$runtime/php.zip"
        fi
        unzip -q "$runtime/php.zip" -d "$runtime"
        php="$runtime/php.exe"
        echo "::endgroup::"

        for host in $BUILD_HOSTS; do
            echo "::group::$host to Windows x64 / PHP $version $mode"
            root="dist/$host-to-windows-x64"
            dll=$(cygpath -aw "$root/$version/$mode/php_webview.dll")
            if ! "$php" -n -d "extension=$dll" --ri webview ||
                ! "$php" -n "$root/run-tests.php" -P -n -q -j1 --show-diff --set-timeout 45 -d "extension=$dll" tests; then
                echo "::error::$host DLL failed on PHP $version $mode"
                failed=1
            fi
            echo "::endgroup::"
        done
    done
done
exit "$failed"
