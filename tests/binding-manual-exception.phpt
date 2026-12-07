--TEST--
A MANUAL callback exception rejects a pending promise and preserves an earlier response
--EXTENSIONS--
webview
--SKIPIF--
<?php if (!getenv('WEBVIEW_TEST_GUI')) die('skip requires a working display'); ?>
--INI--
zend.signal_check=0
display_errors=0
log_errors=0
--CAPTURE_STDIO--
STDOUT
--FILE--
<?php
require __DIR__ . '/window.inc';
$w = testWindow();
$w->bind('manual', function ($id, $args) use ($w) {
    if ($args[0]) $w->respond($id, 0, '"ok"');
    throw new RuntimeException('failed');
}, Webview\WebviewBindMode::MANUAL);
runBindingTest($w, <<<'JS'
const value = await manual(true);
const rejected = await manual(false).then(() => false, error => String(error).includes('RuntimeException: failed'));
return [value, rejected];
JS);
?>
--EXPECT--
["ok",true]
