--TEST--
Webview tracks dispatch callbacks through execution and releases completed calls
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
gc_enable();
require __DIR__ . '/window.inc';
$w = testWindow();
$w->hide();
$weak = WeakReference::create($w);
$callbacks = [];
$calls = 0;
for ($i = 0; $i < 3; ++$i) {
    $callback = static function () use ($w, &$calls) {
        gc_collect_cycles();
        if (++$calls === 3) $w->terminate();
    };
    $callbacks[] = WeakReference::create($callback);
    $w->dispatch($callback);
    unset($callback);
}
gc_collect_cycles();
echo 'pending: ';
var_dump(count(array_filter($callbacks, static fn($weak) => $weak->get() !== null)) === 3);
$w->run();
echo 'completed: ';
var_dump($calls === 3 && count(array_filter($callbacks, static fn($weak) => $weak->get() !== null)) === 0);
unset($w);
gc_collect_cycles();
echo 'window: ';
var_dump($weak->get() === null);
?>
--EXPECT--
pending: bool(true)
completed: bool(true)
window: bool(true)
