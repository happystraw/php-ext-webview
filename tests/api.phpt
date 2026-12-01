--TEST--
Public signatures, enum values, alias metadata and serialization contract
--EXTENSIONS--
webview
--FILE--
<?php
use Webview\Webview;
use Webview\WebviewBindMode;
use Webview\WebviewException;
use Webview\WebviewHint;

$class = new ReflectionClass(Webview::class);
var_dump($class->isFinal(), $class->isCloneable(), count($class->getMethods()));
var_dump($class->hasMethod('__destruct'));
var_dump($class->getMethod('return')->isDeprecated(), $class->getMethod('respond')->isDeprecated());
var_dump(get_parent_class(WebviewException::class), (new ReflectionClass(WebviewException::class))->isFinal());
var_dump(array_column(WebviewHint::cases(), 'value'), array_column(WebviewBindMode::cases(), 'value'));
foreach (['__construct', 'setSize', 'bind', 'return', 'respond', 'fullscreen', 'unfullscreen', 'version'] as $name) {
    $method = $class->getMethod($name);
    $parameters = [];
    foreach ($method->getParameters() as $parameter) {
        $parameters[] = $parameter->getName() . ' ' . $parameter->getType()
            . ($parameter->isDefaultValueAvailable() ? '='
                . ($parameter->getDefaultValueConstantName() ?? json_encode($parameter->getDefaultValue())) : '');
    }
    echo $method->isStatic() ? 'static ' : '', $name, '(', implode(', ', $parameters), ')',
        $method->hasReturnType() ? ': ' . $method->getReturnType() : '', "\n";
}

try {
    unserialize('O:15:"Webview\Webview":0:{}');
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
bool(true)
bool(false)
int(27)
bool(false)
bool(true)
bool(false)
string(9) "Exception"
bool(true)
array(4) {
  [0]=>
  int(0)
  [1]=>
  int(1)
  [2]=>
  int(2)
  [3]=>
  int(3)
}
array(2) {
  [0]=>
  int(0)
  [1]=>
  int(1)
}
__construct(debug bool=false)
setSize(width int, height int, hint Webview\WebviewHint=Webview\WebviewHint::NONE): void
bind(name string, callback callable, mode Webview\WebviewBindMode=Webview\WebviewBindMode::AUTO): void
return(id string, status int, result string): void
respond(id string, status int, result string): void
fullscreen(): void
unfullscreen(): void
static version(): array
Unserialization of 'Webview\Webview' is not allowed
