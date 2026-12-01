--TEST--
Webview rejects repeated construction and keeps the window alive during dispatch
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
$window = testWindow();
$weak = WeakReference::create($window);
$window->dispatch(static function () use (&$window, $weak) {
    $window = null;
    gc_collect_cycles();
    echo 'inside: ';
    var_dump($weak->get() !== null);
    $weak->get()->terminate();
});
try {
    $window->__construct();
} catch (\Webview\WebviewException $e) {
    echo $e->getCode(), " ", $e->getMessage(), "\n";
    unset($e);
}
$window->run();
echo 'after: ';
var_dump($weak->get() === null);
$next = testWindow();
echo "reopened\n";
?>
--EXPECT--
-3 Webview is already initialized
inside: bool(true)
after: bool(true)
reopened
