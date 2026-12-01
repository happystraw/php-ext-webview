--TEST--
Webview can navigate, evaluate JavaScript and update window visibility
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
var_dump($w->isVisible());
$w->show();
var_dump($w->isVisible());
$w->hide();
$w->init('window.fromInit = 20;');
$w->bind('ready', function () use ($w) {
    $w->eval('finish(window.fromInit + window.fromPage);');
});
$w->bind('finish', function (array $args) use ($w) {
    var_dump($args[0]);
    $w->terminate();
});
$html = '<script>window.fromPage = 22; ready();</script>';
$w->navigate('data:text/html;charset=utf-8,' . rawurlencode($html));
$w->run();
?>
--EXPECT--
bool(false)
bool(true)
int(42)
