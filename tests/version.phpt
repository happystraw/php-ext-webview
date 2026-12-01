--TEST--
Extension and native version metadata match their public values
--EXTENSIONS--
webview
--FILE--
<?php
$version = \Webview\Webview::version();

$lib = $version['lib'];
var_dump($version['version'] === phpversion('webview'));
var_dump($lib['version_number'] === implode('.', [$lib['major'], $lib['minor'], $lib['patch']]));
$keys = ['major', 'minor', 'patch', 'version_number'];
if (PHP_OS_FAMILY === 'Linux') {
    $keys[] = 'webkitgtk';
}
var_dump(array_keys($lib) === $keys);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
