--TEST--
Exceptions during dispatch cleanup and binding error reporting leave the event loop running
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
set_error_handler(static function () {
    echo "warning handler\n";
    throw new RuntimeException('warning handler failed');
}, E_USER_WARNING);
$w->dispatch(new class {
    public function __invoke(): void { echo "dispatched\n"; }
    public function __destruct() { throw new RuntimeException('cleanup failed'); }
});
$w->bind('fail', static fn () => trigger_error('binding warning', E_USER_WARNING));
$w->bind('done', function (array $args) use ($w) {
    echo $args[0], "\n";
    $w->terminate();
});
$w->dispatch(static function () use ($w) {
    $w->setHtml('<script>fail().then(() => done("unexpected success"), () => done("rejected"))</script>');
});
$w->run();
restore_error_handler();
echo "returned\n";
?>
--EXPECT--
dispatched
warning handler
rejected
returned
