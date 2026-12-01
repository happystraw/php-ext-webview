--TEST--
A dispatch callable destructor cannot replace exit while unwinding run()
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
$shutdown = false;
register_shutdown_function(static function () use (&$shutdown) {
    $shutdown = true;
    echo "shutdown\n";
});
$w->dispatch(new class {
    public function __invoke(): void { exit("exiting\n"); }
    public function __destruct() {
        echo "cleanup\n";
        if (!$GLOBALS['shutdown']) throw new RuntimeException('cleanup during exit');
    }
});
try { $w->run(); } catch (Throwable $e) { echo "caught during run\n"; }
echo "unexpected continuation\n";
?>
--EXPECT--
exiting
shutdown
cleanup
