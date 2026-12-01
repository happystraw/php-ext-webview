--TEST--
AUTO passes decoded arguments and resolves values, including undefined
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

class Receiver {
    public function __call($name, $args) { return [$name, $args[0]]; }
}
$w->bind('reflectArgs', static fn ($args) => $args);
$w->bind('emptyResult', static fn () => null);
$w->bind('magic', [new Receiver(), 'invoke']);

$w->bind('done', function (array $args) use ($w) {
    echo json_encode($args, JSON_UNESCAPED_UNICODE), "\n";
    $w->terminate();
});
$w->setHtml(<<<'HTML'
<script>
(async () => {
    await done(await reflectArgs(1, {key: ["é", true]}), await emptyResult() === undefined,
               await magic(1), await magic(2));
})().catch(error => done('unexpected rejection', String(error)));
</script>
HTML);
$w->run();
?>
--EXPECT--
[[1,{"key":["é",true]}],true,["invoke",[1]],["invoke",[2]]]
