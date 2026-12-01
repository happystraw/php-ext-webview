--TEST--
A PHP exit inside a native dispatch callback unwinds the event loop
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
$w->hide();
$w->dispatch(static function () { exit("exiting\n"); });
$w->dispatch(static fn () => print "unexpected callback\n");
$w->run();
echo "unexpected return\n";
?>
--EXPECT--
exiting
