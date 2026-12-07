--TEST--
Encoding failures and thrown PHP exceptions reject promises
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

$w->bind('badJson', static fn () => INF);
$w->bind('throws', static fn () => throw new RuntimeException('binding failed'));

$w->bind('throwsDuringEncode', static fn () => new class implements JsonSerializable {
    public function jsonSerialize(): mixed { throw new RuntimeException('encoding failed'); }
});

runBindingTest($w, <<<'JS'
return [
    await badJson().then(() => false, String),
    await throws().then(() => false, error => String(error).includes('RuntimeException: binding failed')),
    await throwsDuringEncode().then(() => false, error => String(error).includes('RuntimeException: encoding failed')),
];
JS);
?>
--EXPECT--
["PHP binding callback return value is not JSON encodable",true,true]
