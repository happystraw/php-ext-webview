--TEST--
MANUAL settles each promise by ID and the return alias signals deprecation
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

$w->bind('manual', function (string $id, array $args) use ($w) {
    [$status, $value] = $args;
    if ($status === 0) {
        set_error_handler(static function () { echo "deprecated\n"; }, E_DEPRECATED);
        try { $w->return($id, 0, json_encode($value)); }
        finally { restore_error_handler(); }
    } else {
        $w->respond(id: $id, status: $status, result: json_encode($value));
    }
    return 'ignored';
}, Webview\WebviewBindMode::MANUAL);

// Reply to two outstanding calls in reverse order.
$pending = [];
$w->bind('deferred', function (string $id, array $args) use ($w, &$pending) {
    $pending[] = [$id, $args[0]];
    if (count($pending) === 2) {
        foreach (array_reverse($pending) as [$replyId, $value]) {
            $w->respond($replyId, 0, json_encode($value));
        }
    }
}, Webview\WebviewBindMode::MANUAL);

runBindingTest($w, <<<'JS'
return [await manual(0, {value: 42}), await manual(17, 'manual error').then(() => false, String),
        await Promise.all([deferred('first'), deferred('second')])];
JS);
?>
--EXPECT--
deprecated
[{"value":42},"manual error",["first","second"]]
