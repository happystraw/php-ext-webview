--TEST--
Webview releases its native window after the event loop returns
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
try {
    serialize($w);
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
    unset($e); // The exception trace can retain the serialize() argument.
}
$weak = WeakReference::create($w);
$w->dispatch($w->terminate(...));
$w->run();
echo "returned\n";
unset($w);
gc_collect_cycles();
var_dump($weak->get() === null);
?>
--EXPECT--
Serialization of 'Webview\Webview' is not allowed
returned
bool(true)
