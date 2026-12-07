<?php

function testWindow(): Webview\Webview
{
    $window = new Webview\Webview();
    $window->setSize(320, 240);
    return $window;
}

function runBindingTest(Webview\Webview $window, string $script): void
{
    $window->bind('done', static function (array $args) use ($window) {
        echo json_encode($args, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";
        $window->terminate();
    });
    $window->setHtml("<script>(async () => {\n" . $script . "\n})()"
        . ".then(values => done(...values))"
        . ".catch(error => done('unexpected rejection', String(error)));</script>");
    $window->run();
}
