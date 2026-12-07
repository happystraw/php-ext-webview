<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

$root = dirname(__DIR__, 2);
$spc = $root . '/spc';
require $spc . '/vendor/autoload.php';

function run(array $args, string $cwd, array $env = [], bool $capture = false, ?int $timeout = null): string
{
    $pipes = [];
    $process = proc_open($args, [STDIN, $capture ? ['pipe', 'w'] : STDOUT, STDERR], $pipes, $cwd,
        $env ? array_replace(getenv(), $env) : null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        throw new RuntimeException("Could not start $args[0]");
    }
    $output = '';
    if ($capture) {
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
    }
    if ($timeout !== null) {
        $deadline = time() + $timeout;
        while (proc_get_status($process)['running']) {
            if (time() >= $deadline) {
                proc_terminate($process);
                proc_close($process);
                throw new RuntimeException("$args[0] timed out");
            }
            usleep(100000);
        }
    }
    $status = proc_close($process);
    if ($status !== 0) {
        throw new RuntimeException("$args[0] exited with status $status");
    }
    return $output;
}

function copyExecutable(string $source, string $target): void
{
    if (!copy($source, $target) || (PHP_OS_FAMILY !== 'Windows' && !chmod($target, 0755))) {
        throw new RuntimeException("Could not copy $source to $target");
    }
}

function verifyRuntime(string $json, string $requested, string $mode, array $extensions): string
{
    [$version, $zts, $webview, $loaded] = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    if (($version !== $requested && !(substr_count($requested, '.') === 1 && str_starts_with($version, "$requested.")))
        || (bool) $zts !== ($mode === 'zts') || !$webview) {
        throw new RuntimeException("Unexpected runtime for PHP $requested $mode: $json");
    }
    $missing = array_diff(array_map('strtolower', $extensions), array_map('strtolower', $loaded));
    if ($missing) {
        throw new RuntimeException('Missing extensions: ' . implode(', ', $missing));
    }
    $release = getenv('RELEASE_VERSION');
    if ($release && $webview !== $release) {
        throw new RuntimeException("Expected webview $release, built $webview");
    }
    return $version;
}

function probeMicro(string $stub, string $scratch, bool $windows, bool $gui): string
{
    if ($windows) {
        $file = fopen($stub, 'rb');
        fseek($file, 0x3c);
        $header = unpack('Voffset', fread($file, 4))['offset'];
        fseek($file, $header);
        if (fread($file, 4) !== "PE\0\0") {
            throw new RuntimeException("Invalid PE header in $stub");
        }
        fseek($file, $header + 24 + 68);
        $subsystem = unpack('vsubsystem', fread($file, 2))['subsystem'];
        fclose($file);
        if ($subsystem !== ($gui ? 2 : 3)) {
            throw new RuntimeException("Unexpected PE subsystem $subsystem in $stub");
        }
    }
    $probe = $scratch . ($windows ? '/probe.exe' : '/probe');
    $result = $scratch . ($gui ? '/gui.json' : '/console.json');
    copyExecutable($stub, $probe);
    file_put_contents($probe, '<?php file_put_contents(getenv("SPC_PROBE"), json_encode([PHP_VERSION, PHP_ZTS, phpversion("webview"), get_loaded_extensions()]));', FILE_APPEND);
    run([$probe], $scratch, ['SPC_PROBE' => $result], timeout: 60);
    return file_get_contents($result);
}

$version = (string) getenv('PHP_SERIES');
$mode = getenv('PHP_MODE');
$platform = getenv('PLATFORM');
$windows = $platform === 'windows-x86_64';
$sapi = getenv('SAPI');
if (!preg_match('/^8\.[2-6](?:\.(?:0|[1-9][0-9]*))?$/D', $version)) {
    throw new InvalidArgumentException("Expected a PHP 8.2–8.6 series or patch, got $version");
}
if ($sapi === 'micro-gui' && !$windows) {
    throw new InvalidArgumentException('micro-gui requires windows-x86_64');
}
$extensions = preg_split('/\s*,\s*/', trim((string) getenv('EXTENSIONS')), flags: PREG_SPLIT_NO_EMPTY);
foreach ($extensions as $extension) {
    if (!preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_-]*$/D', $extension)) {
        throw new InvalidArgumentException("Invalid extension name: $extension");
    }
}
$extensions = array_values(array_unique(['webview', ...$extensions]));
$phpt = getenv('CHECKS') === 'smoke-and-phpt';
$cli = in_array($sapi, ['all', 'cli'], true);
$console = in_array($sapi, ['all', 'micro', 'micro-console'], true);
$gui = $windows && in_array($sapi, ['all', 'micro', 'micro-gui'], true);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING);
$url = getenv('GITHUB_SERVER_URL') . '/' . getenv('GITHUB_REPOSITORY') . '/archive/' . getenv('GITHUB_SHA') . '.tar.gz';
$template = file_get_contents(__DIR__ . '/ext-webview.yml');
file_put_contents("$spc/config/pkg/ext/ext-webview.yml", str_replace('@ARCHIVE_URL@', $url, $template));
$zlibPath = "$spc/config/pkg/lib/zlib.yml";
$zlib = Yaml::parseFile($zlibPath);
$zlib['zlib']['artifact']['source-mirror'] = [
    'type' => 'filelist',
    'url' => 'https://zlib.net/',
    'regex' => '/href="(?<file>zlib-(?<version>[0-9]+(?:\.[0-9]+)+)\.tar\.gz)"/i',
];
file_put_contents($zlibPath, Yaml::dump($zlib, 6));
$scratch = (getenv('RUNNER_TEMP') ?: sys_get_temp_dir()) . '/spc-runtime-' . bin2hex(random_bytes(8));
$package = "$scratch/package";
mkdir($package, 0755, true);

$actual = null;
foreach (['console' => $cli || $console, 'gui' => $gui] as $variant => $selected) {
    if (!$selected) {
        continue;
    }
    $guiBuild = $variant === 'gui';
    $buildCli = ($cli || $phpt) && $actual === null;
    $buildMicro = $console || $guiBuild;
    $buildRoot = $spc . ($guiBuild ? '/buildroot-gui' : '/buildroot');
    $source = $spc . ($guiBuild ? '/source-gui' : '/source');
    $config = [
        'php-version' => $actual ?? $version,
        'extensions' => $extensions,
        'sapi' => array_values(array_filter([$buildCli ? 'cli' : null, $buildMicro ? 'micro' : null])),
        'debug' => true,
        'build-options' => ['disable-opcache-jit' => true, 'enable-zts' => $mode === 'zts'],
    ];
    if ($windows) {
        // The workflow runs doctor in its own process before starting craft.
        $config['craft-options'] = ['doctor' => false];
    }
    if ($guiBuild) {
        // The GUI probe reports to a file because the SPC smoke test expects stdout.
        $config['build-options']['enable-micro-win32'] = true;
        $config['build-options']['no-smoke-test'] = 'micro';
    }
    file_put_contents("$spc/craft.yml", Yaml::dump($config, 3));
    run([PHP_BINARY, 'bin/spc', 'craft', 'craft.yml'], $spc, ['BUILD_ROOT_PATH' => $buildRoot, 'SOURCE_PATH' => $source]);
    if ($buildCli) {
        $exe = $buildRoot . ($windows ? '/bin/php.exe' : '/bin/php');
        $probe = run([$exe, '-n', '-r', 'echo json_encode([PHP_VERSION, PHP_ZTS, phpversion("webview"), get_loaded_extensions()]);'], $root, capture: true);
        $actual = verifyRuntime($probe, $version, $mode, $extensions);
        if ($phpt) {
            $command = [PHP_BINARY, "$source/php-src/run-tests.php", '-p', $exe, '-n', '-q', '-j1',
                '--show-diff', '--set-timeout', '45', "$root/tests"];
            if (str_starts_with($platform, 'linux-')) {
                array_unshift($command, 'xvfb-run', '-a');
            }
            run($command, $root, ['GDK_BACKEND' => 'x11']);
        }
        if ($cli) {
            copyExecutable($exe, "$package/" . basename($exe));
        }
    }
    if ($buildMicro) {
        $stub = "$buildRoot/bin/micro.sfx";
        $actual = verifyRuntime(probeMicro($stub, $scratch, $windows, $guiBuild), $actual ?? $version, $mode, $extensions);
        copyExecutable($stub, $windows ? "$package/micro-$variant.sfx" : "$package/micro.sfx");
    }
    $licenses = new RecursiveDirectoryIterator("$buildRoot/license", FilesystemIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($licenses) as $file) {
        $relative = substr($file->getPathname(), strlen($licenses->getPath()) + 1);
        $target = "$package/license/$relative";
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0755, true);
        }
        copy($file->getPathname(), $target);
    }
}
if (!is_dir("$root/dist")) {
    mkdir("$root/dist");
}
$prefix = getenv('RELEASE_VERSION') ? 'webview-' . getenv('RELEASE_VERSION') . '-' : '';
$archive = "$root/dist/{$prefix}php-$actual-$platform-$mode" . ($windows ? '.zip' : '.tar.gz');
run($windows ? ['tar.exe', '-a', '-cf', $archive, '.'] : ['tar', '-czf', $archive, '.'], $package);
echo "Created $archive\n";
