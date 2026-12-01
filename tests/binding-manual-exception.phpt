--TEST--
A MANUAL callback throwing before or after respond sends one native reply per call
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
$w->bind('manual', function ($id, $args) use ($w) {
    if ($args[0]) $w->respond($id, 0, '"ok"');
    throw new RuntimeException('failed');
}, Webview\WebviewBindMode::MANUAL);
$w->bind('done', function ($args) use ($w) {
    echo json_encode($args), "\n";
    $w->terminate();
});
$w->setHtml(<<<'HTML'
<script>
(async () => {
    const statuses = [];
    const bridge = window.__webview__;
    const reply = bridge.onReply;
    bridge.onReply = function (id, status, result) {
        statuses.push(status);
        return reply.call(this, id, status, result);
    };
    const value = await manual(true);
    const rejected = await manual(false).then(() => false, () => true);
    await done(value, rejected, statuses);
})();
</script>
HTML);
$w->run();
?>
--EXPECT--
["ok",true,[0,1]]
