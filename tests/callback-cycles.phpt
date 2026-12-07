--TEST--
GC traverses active, unbound, dispatched, method and property cycles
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
gc_enable();
foreach (['bind', 'unbind', 'dispatch'] as $kind) {
    $w = testWindow();
    $callback = static function () use ($w) { echo "unexpected callback\n"; };
    $weak = WeakReference::create($w);
    $callbackWeak = WeakReference::create($callback);
    if ($kind === 'dispatch') {
        $w->dispatch($callback);
    } else {
        $w->bind('cycle', $callback);
        if ($kind === 'unbind') $w->unbind('cycle');
    }
    unset($callback, $w);
    gc_collect_cycles();
    echo $kind, ': ';
    var_dump($weak->get() === null && $callbackWeak->get() === null);
}

// fcc.object is retained in addition to the callable's function_name zval.
class Receiver {
    public function __construct(public Webview\Webview $window) {}
    public function callback(array $args): void {}
}
$w = testWindow();
$receiver = new Receiver($w);
$w->bind('method', [$receiver, 'callback']);
$weak = WeakReference::create($w);
$receiverWeak = WeakReference::create($receiver);
unset($receiver, $w);
gc_collect_cycles();
echo 'method: ';
var_dump($weak->get() === null && $receiverWeak->get() === null);

// Preserve standard object-property GC.
$w = testWindow();
@$w->cycle = $w;
$weak = WeakReference::create($w);
unset($w);
gc_collect_cycles();
echo 'property: ';
var_dump($weak->get() === null);
?>
--EXPECT--
bind: bool(true)
unbind: bool(true)
dispatch: bool(true)
method: bool(true)
property: bool(true)
