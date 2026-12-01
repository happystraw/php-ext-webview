<?php

function testWindow(): Webview\Webview
{
    $window = new Webview\Webview();
    $window->setSize(320, 240);
    return $window;
}
