--TEST--
Encoding failures and thrown PHP exceptions reject promises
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

ini_set('display_errors', '0');
ini_set('log_errors', '0');
$w->bind('badJson', static fn () => INF);
$w->bind('throws', static fn () => throw new RuntimeException('binding failed'));

$w->bind('done', function (array $args) use ($w) {
    echo json_encode($args, JSON_UNESCAPED_UNICODE), "\n";
    $w->terminate();
});
$w->setHtml(<<<'HTML'
<script>
(async () => {
    const badJsonReason = await badJson().catch(String);
    const thrownReason = await throws().catch(String);
    await done(badJsonReason, thrownReason.includes('RuntimeException: binding failed'));
})().catch(error => done('unexpected rejection', String(error)));
</script>
HTML);
$w->run();
?>
--EXPECT--
["PHP binding callback return value is not JSON encodable",true]
