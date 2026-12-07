<?php

/**
 * @generate-legacy-arginfo 80200
 * @generate-class-entries
 * @undocumentable
 */

namespace Webview;

/** Exception raised when a native Webview operation fails. */
final class WebviewException extends \Exception
{
}

enum WebviewHint: int
{
    case NONE = 0;
    case MIN = 1;
    case MAX = 2;
    case FIXED = 3;
}

/**
 * Binding callback return mode.
 */
enum WebviewBindMode: int
{
    /**
     * Automatically JSON-encode the callback return value and send it to JavaScript.
     */
    case AUTO = 0;

    /**
     * Disable automatic return handling. The callback must call respond() explicitly.
     */
    case MANUAL = 1;
}

/**
 * PHP Webview class - A tiny cross-platform webview library
 *
 * @package Webview
 */
final class Webview
{
    /**
     * Create a new webview instance
     *
     * @param bool $debug Enable developer tools if supported by the backend
     *
     * @throws WebviewException on native operation failure
     */
    public function __construct(bool $debug = false) {}

    /**
     * Run the main loop until it's terminated
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function run(): void {}

    /**
     * Stop the main loop
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function terminate(): void {}

    /**
     * Set the window title
     *
     * @param string $title The new window title
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function setTitle(string $title): void {}

    /**
     * Set the window size
     *
     * @param int         $width  Window width
     * @param int         $height Window height
     * @param WebviewHint $hint   Size hint
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function setSize(int $width, int $height, WebviewHint $hint = WebviewHint::NONE): void {}

    /**
     * Navigate to the given URL
     *
     * @param string $url URL to navigate to
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function navigate(string $url): void {}

    /**
     * Load HTML content into the webview
     *
     * @param string $html HTML content
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function setHtml(string $html): void {}

    /**
     * Inject JavaScript code to be executed immediately upon loading a page
     *
     * @param string $js JavaScript code
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function init(string $js): void {}

    /**
     * Evaluate arbitrary JavaScript code
     *
     * @param string $js JavaScript code
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function eval(string $js): void {}

    /**
     * Bind a PHP function to a JavaScript function
     *
     * In WebviewBindMode::AUTO, callbacks receive the following arguments:
     * callback(array $args): mixed
     *
     * The return value is JSON-encoded by the extension and returned to JavaScript.
     * null or no return value resolves to JavaScript undefined.
     * Do not call respond() manually in AUTO mode.
     *
     * In WebviewBindMode::MANUAL, callbacks receive the following arguments
     * and call respond() exactly once:
     * callback(string $id, array $args): void
     *
     * The callback return value is ignored in MANUAL mode.
     *
     * params:
     * - id:   a string identifier for the binding call, only passed in MANUAL mode.
     * - args: decoded JavaScript arguments. If no arguments are passed, args is [].
     *
     * This method is blocked until the binding is complete,
     * next lib webview version this maybe changed.
     *
     * @param string          $name     Name of the JavaScript function
     * @param callable        $callback PHP callback function
     * @param WebviewBindMode $mode     Binding callback return mode
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     *
     */
    public function bind(string $name, callable $callback, WebviewBindMode $mode = WebviewBindMode::AUTO): void {}

    /**
     * Remove a binding created with bind()
     *
     * @param string $name Name of the binding
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function unbind(string $name): void {}

    /**
     * @deprecated Use respond() instead.
     * @alias Webview\Webview::respond
     */
    public function return(string $id, int $status, string $result): void {}

    /**
     * Responds to a binding call from the JS side.
     *
     * @param string $id     The identifier of the binding call. Pass along the value received
     *                       in the binding handler (see bind()).
     * @param int    $status A status of zero tells the JS side that the binding call was
     *                       successful; any other value indicates an error.
     * @param string $result The result of the binding call to be returned to the JS side.
     *                       This must either be a valid JSON value or an empty string for
     *                       the primitive JS value undefined.
     *
     * @throws WebviewException on native operation failure
     */
    public function respond(string $id, int $status, string $result): void {}

    /**
     * Schedules a function to be invoked on the thread with the run/event loop.
     *
     * Pending callbacks run when the event loop is processed and are released
     * when the webview is destroyed.
     *
     * The callback must use the following signature:
     * callback(): void
     *
     * @param callable $callback The function to invoke
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function dispatch(callable $callback): void {}

    /**
     * Maximize the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function maximize(): void {}

    /**
     * Minimize the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function minimize(): void {}

    /**
     * Unmaximize the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function unmaximize(): void {}

    /**
     * Unminimize the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function unminimize(): void {}

    /**
     * Enter fullscreen mode
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function fullscreen(): void {}

    /**
     * Exit fullscreen mode
     *
     * @throws WebviewException on native operation failure
     */
    public function unfullscreen(): void {}

    /**
     * Hide the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function hide(): void {}

    /**
     * Show the webview window
     *
     * @return void
     *
     * @throws WebviewException on native operation failure
     */
    public function show(): void {}

    /**
     * Check if the webview window is in fullscreen mode
     *
     * @return bool Returns true if window is in fullscreen mode, false otherwise
     *
     * @throws WebviewException on native operation failure
     */
    public function isFullscreen(): bool {}

    /**
     * Check if the webview window is maximized
     *
     * @return bool Returns true if window is maximized, false otherwise
     *
     * @throws WebviewException on native operation failure
     */
    public function isMaximized(): bool {}

    /**
     * Check if the webview window is minimized
     *
     * @return bool Returns true if window is minimized, false otherwise
     *
     * @throws WebviewException on native operation failure
     */
    public function isMinimized(): bool {}

    /**
     * Check if the webview window is visible
     *
     * @return bool Returns true if window is visible, false otherwise
     *
     * @throws WebviewException on native operation failure
     */
    public function isVisible(): bool {}

    /**
     * Get the library version information
     *
     * @return array{
     *      version: string,
     *      lib: array{
     *          major: int,
     *          minor: int,
     *          patch: int,
     *          version_number: string,
     *          webkitgtk?: string,
     *      }
     * } Returns version information
     */
    public static function version(): array {}
}
