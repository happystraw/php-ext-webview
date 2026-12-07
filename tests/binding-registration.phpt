--TEST--
Duplicate and missing bindings report native codes and a name can be reused
--EXTENSIONS--
webview
--SKIPIF--
<?php if (!getenv('WEBVIEW_TEST_GUI')) die('skip requires a working display'); ?>
--INI--
zend.signal_check=0
--CAPTURE_STDIO--
STDOUT
--FILE--
<?php
require __DIR__ . '/window.inc';
$w = testWindow();

$w->bind('item', static fn () => 1);
try {
    $w->bind('item', static fn () => 2);
} catch (Webview\WebviewException $e) {
    echo $e->getCode(), ' ', $e->getMessage(), "\n";
}
$w->unbind('item');
try {
    $w->unbind('item');
} catch (Webview\WebviewException $e) {
    echo $e->getCode(), ' ', $e->getMessage(), "\n";
}
$w->bind('item', static fn () => 3);
$w->bind('done', function ($args) use ($w) { echo $args[0]; $w->terminate(); });
$w->setHtml('<script>item().then(done)</script>'); $w->run();
?>
--EXPECT--
1 Binding 'item' already exists
2 Binding 'item' was not found
3
