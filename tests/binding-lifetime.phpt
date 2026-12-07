--TEST--
An open window retains callback state until the native window is destroyed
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
// A live window must keep its callbacks alive across collection.
$w = testWindow();
$callback = static function () use ($w) {};
$callbackWeak = WeakReference::create($callback);
$w->bind('retained', $callback);
unset($callback);
gc_collect_cycles();
echo 'live binding: ';
var_dump($callbackWeak->get() !== null);
$w->unbind('retained');
$w->bind('retained', static function () {});
gc_collect_cycles();
echo 'live unbound: ';
var_dump($callbackWeak->get() !== null);
unset($w);
gc_collect_cycles();
echo 'rebound cleanup: ';
var_dump($callbackWeak->get() === null);
?>
--EXPECT--
live binding: bool(true)
live unbound: bool(true)
rebound cleanup: bool(true)
