--TEST--
An exit in a PHP binding unwinds run without returning to the caller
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

$w->bind('quit', static function () { exit("binding exit\n"); });
$w->setHtml('<script>quit()</script>');
$w->run();
echo "unexpected return\n";
?>
--EXPECT--
binding exit
