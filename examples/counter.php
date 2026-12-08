<?php

declare(strict_types=1);

use Webview\Webview;
use Webview\WebviewHint;

$window = new Webview();
$window->setTitle('Counter');
$window->setSize(500, 480, WebviewHint::FIXED);

$count = 0;
$window->bind('count', static function (array $args) use (&$count): int {
    return $count += $args[0];
});

$window->bind('reset', static function () use (&$count): int {
    $count = 0;
    return $count;
});

$window->setHtml(<<<'HTML'
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Counter</title>
    <style>
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  background: #1a1a2e;
  font-family: system-ui, sans-serif;
  color: #eee;
}

.card {
  background: #16213e;
  border: 1px solid #0f3460;
  border-radius: 16px;
  padding: 48px 64px;
  text-align: center;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
}

h1 {
  font-size: 1.1rem;
  font-weight: 500;
  letter-spacing: 0.15em;
  text-transform: uppercase;
  color: #a0aec0;
  margin-bottom: 32px;
}

#count {
  font-size: 6rem;
  font-weight: 700;
  line-height: 1;
  margin-bottom: 40px;
  min-width: 3ch;
  display: inline-block;
  transition: color 0.2s;
}

#count.positive { color: #68d391; }
#count.negative { color: #fc8181; }
#count.zero     { color: #eee; }

.buttons {
  display: flex;
  gap: 12px;
  justify-content: center;
}

button {
  padding: 12px 24px;
  border: none;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.15s, transform 0.1s;
}

button:active { transform: scale(0.95); }
button:hover  { opacity: 0.85; }

#btn-dec   { background: #e53e3e; color: #fff; font-size: 1.4rem; padding: 12px 20px; }
#btn-inc   { background: #38a169; color: #fff; font-size: 1.4rem; padding: 12px 20px; }
#btn-reset { background: #2d3748; color: #a0aec0; font-size: 0.85rem; }
    </style>
  </head>
  <body>
    <div class="card">
      <h1>Counter</h1>
      <div id="count" class="zero">0</div>
      <div class="buttons">
        <button id="btn-dec">−</button>
        <button id="btn-reset">Reset</button>
        <button id="btn-inc">+</button>
      </div>
    </div>
    <script>
      const value = document.getElementById('count');
      function render(count) {
        value.textContent = String(count);
        value.className = count > 0 ? 'positive' : count < 0 ? 'negative' : 'zero';
      }

      document.getElementById('btn-dec').onclick = async () => render(await window.count(-1));
      document.getElementById('btn-reset').onclick = async () => render(await window.reset());
      document.getElementById('btn-inc').onclick = async () => render(await window.count(1));
    </script>
  </body>
</html>
HTML);
$window->run();
