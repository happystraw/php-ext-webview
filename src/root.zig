const std = @import("std");
const builtin = @import("builtin");

const info = @import("extension_info");
const phpz = @import("phpz");
const Ctx = phpz.Ctx;
const Zval = phpz.Zval;
const zend = phpz.zend;
const exception = phpz.exception;
const bailout = zend.bailout;
const php_allocator = phpz.heap.php_allocator;
const Wv = @import("zig_webview").Webview;

comptime {
    phpz.module(.{
        .name = info.name,
        .version = info.version,
        .classes = &.{
            webview_exception.Class,
            enums.Hint,
            enums.BindMode,
            Webview.Class,
        },
        .module_startup_fn = if (info.shared and builtin.os.tag == .linux) keepExtensionLoaded else null,
        .info_fn = moduleInfo,
    });
}

const webview_exception = struct {
    fn register(register_fn: anytype) *zend.ClassEntry {
        return register_fn(.{zend.ClassEntry.internal("Exception")});
    }

    inline fn throw(err: Wv.Error) exception.Error {
        return throwFmt(err, null, .{});
    }

    fn throwFmt(err: Wv.Error, comptime fmt: ?[:0]const u8, args: anytype) exception.Error {
        if (exception.pending()) |pending| return pending;

        const details: struct { i64, [:0]const u8 } = switch (err) {
            error.MissingDependency => .{ -5, "A required webview dependency is missing" },
            error.Canceled => .{ -4, "The webview operation was canceled" },
            error.InvalidState => .{ -3, "The webview is in an invalid state for this operation" },
            error.InvalidArgument => .{ -2, "The webview received an invalid argument" },
            error.Unspecified => .{ -1, "The webview operation failed" },
            error.Duplicate => .{ 1, "The requested item already exists" },
            error.NotFound => .{ 2, "The requested item was not found" },
        };
        const code, const message = details;
        if (fmt) |format| return exception.throwExceptionEx(Class.entry, code, format, args);
        return exception.throwException(Class.entry, message, code);
    }

    const Class = phpz.ClassDecl("Webview\\WebviewException", .{ .register = webview_exception.register });
};

const enums = struct {
    const Hint = phpz.ClassDecl("Webview\\WebviewHint", .{});
    const BindMode = phpz.ClassDecl("Webview\\WebviewBindMode", .{});

    fn fromCase(T: type, case: *zend.Object) T {
        return @fromBackingInt(@intCast(Zval.raw.asUnchecked(case.enumCaseValue().?, .int)));
    }
};

fn keepExtensionLoaded() !void {
    // FIXME: https://codeberg.org/ziglang/zig/pulls/37196
    // WebKitGTK's process-wide worker threads outlive individual windows.
    // Prevent PHP's dlclose() from unmapping their code during module shutdown.
    // Zig's std.c exposes dladdr only for Darwin.
    var location: phpz.c.Dl_info = undefined;
    if (phpz.c.dladdr(@ptrCast(&keepExtensionLoaded), &location) == 0) return error.WebKitGtkRetentionFailed;
    const handle = std.c.dlopen(location.dli_fname, .{ .NOLOAD = true, .NOW = true, .NODELETE = true }) orelse
        return error.WebKitGtkRetentionFailed;
    _ = std.c.dlclose(handle);
}

fn moduleInfo(m: *phpz.ModuleEntry) void {
    phpz.info.table.start();
    phpz.info.table.header(.{ "Webview support", "enabled" });
    phpz.info.table.row(.{ "Webview version", m.version });
    if (info.webkitgtk) |api| {
        phpz.info.table.row(.{ "WebKitGTK version", api.ptr });
    }
    phpz.info.table.end();
    phpz.info.ini(m);
}

const Webview = struct {
    inner: *Wv,
    callbacks: std.DoublyLinkedList,
    pending_error: ?LoopExit,
    manual_call: ?*ManualCall = null,

    const ManualCall = struct {
        id: [:0]const u8,
        previous: ?*ManualCall,
        responded: bool = false,
    };

    const Class = phpz.Class("Webview\\Webview", Webview, .{
        .deinit = Webview.deinit,
        .gc = Webview.gc,
    });

    // Lifetime

    fn deinit(self: *Webview) void {
        var node = self.callbacks.first;
        while (node) |entry| : (node = entry.next) {
            const callback: *Callback = @fieldParentPtr("node", entry);
            callback.owner = null;
        }
        self.inner.destroy() catch {};
        while (self.callbacks.popFirst()) |entry| {
            const callback: *Callback = @fieldParentPtr("node", entry);
            callback.destroy();
        }
    }

    fn gc(self: *Webview, buffer: *phpz.GcBuffer) void {
        var node = self.callbacks.first;
        while (node) |entry| : (node = entry.next) {
            const callback: *Callback = @fieldParentPtr("node", entry);
            callback.callable.addToGc(buffer);
        }
    }

    // PHP Methods

    pub fn __construct(ctx: Ctx, debug: ?bool) !Webview {
        const intern = try Class.fromObject(ctx.call.this().?);
        if (intern.backing() != null) return webview_exception.throwFmt(error.InvalidState, "Webview is already initialized", .{});
        return .{
            .inner = Wv.create(debug orelse false, null) catch |err| return switch (err) {
                error.Unspecified => webview_exception.throwFmt(err, "Failed to create the webview window", .{}),
                else => webview_exception.throw(err),
            },
            .callbacks = .{},
            .pending_error = null,
        };
    }

    pub fn run(self: *Webview) !void {
        const result = self.inner.run();
        if (self.pending_error) |err| {
            self.pending_error = null;
            return err;
        }
        return result catch |err| webview_exception.throw(err);
    }

    pub fn setSize(self: *Webview, ctx: Ctx) !void {
        const width, const height, const hint = try ctx.call.expectArgs(&.{
            .{ .int = .{ .as = .i32 } },
            .{ .int = .{ .as = .i32 } },
            .{ .object = .{ .optional = true, .instanceof = true } },
        }, .{ {}, {}, .{
            .class = enums.Hint.entry,
        } });
        const wv_hint: Wv.Hint = if (hint) |value| enums.fromCase(Wv.Hint, value) else .none;
        return self.inner.setSize(width, height, wv_hint) catch |err| webview_exception.throw(err);
    }

    pub fn bind(self: *Webview, ctx: Ctx) !void {
        var callable: zend.Callable = .nil;
        const name, _, const mode = try ctx.call.expectArgs(&.{
            .{ .string = .{ .as = .cstr } },
            .{ .callable = .{ .resolve = true } },
            .{ .object = .{ .optional = true, .instanceof = true } },
        }, .{
            {},
            .{ .out = &callable },
            .{ .class = enums.BindMode.entry },
        });

        const callback = try Callback.create(self, &callable);
        errdefer callback.release();
        if (mode) |value| callback.mode = enums.fromCase(Callback.BindMode, value);
        self.inner.bind(Callback, name, Callback.onBinding, callback) catch |err| return switch (err) {
            error.Duplicate => webview_exception.throwFmt(err, "Binding '%s' already exists", .{name.ptr}),
            else => webview_exception.throw(err),
        };
    }

    pub fn unbind(self: *Webview, name: [:0]const u8) !void {
        self.inner.unbind(name) catch |err| return switch (err) {
            error.NotFound => webview_exception.throwFmt(err, "Binding '%s' was not found", .{name.ptr}),
            else => webview_exception.throw(err),
        };
    }

    pub fn respond(self: *Webview, id: [:0]const u8, status: i32, result: [:0]const u8) !void {
        self.inner.respond(id, @fromBackingInt(status), result) catch |err| return webview_exception.throw(err);
        var active = self.manual_call;
        while (active) |call| : (active = call.previous) {
            if (std.mem.eql(u8, call.id, id)) {
                call.responded = true;
                break;
            }
        }
    }

    pub fn dispatch(self: *Webview, callable: *zend.Callable) !void {
        const callback = try Callback.create(self, callable);
        errdefer callback.release();
        self.inner.dispatch(Callback, Callback.onDispatch, callback) catch |err| return webview_exception.throw(err);
    }

    pub fn version(ctx: Ctx) !void {
        try ctx.call.expectNoArgs();
        const wv_version = Wv.version();
        var buffer: [32]u8 = undefined;
        const version_string = try std.mem.print(&buffer, "{d}.{d}.{d}", .{ wv_version.major, wv_version.minor, wv_version.patch });

        var value = Zval.raw.undef;
        const lib = Zval.Array.init(&value, if (info.webkitgtk != null) 5 else 4);
        lib.set(.int, "major", wv_version.major);
        lib.set(.int, "minor", wv_version.minor);
        lib.set(.int, "patch", wv_version.patch);
        lib.set(.string, "version_number", version_string);
        if (info.webkitgtk) |api| lib.set(.string, "webkitgtk", api);

        const result = Zval.Array.init(ctx.retval.ptr(), 2);
        result.set(.string, "version", info.version);
        result.set(.mixed, "lib", lib.ptr());
    }

    pub const terminate = forward(Wv.terminate);
    pub const setTitle = forward(Wv.setTitle);
    pub const navigate = forward(Wv.navigate);
    pub const setHtml = forward(Wv.setHtml);
    pub const init = forward(Wv.addInitScript);
    pub const eval = forward(Wv.eval);
    pub const maximize = forward(Wv.maximize);
    pub const minimize = forward(Wv.minimize);
    pub const unmaximize = forward(Wv.unmaximize);
    pub const unminimize = forward(Wv.unminimize);
    pub const fullscreen = forward(Wv.fullscreen);
    pub const unfullscreen = forward(Wv.unfullscreen);
    pub const hide = forward(Wv.hide);
    pub const show = forward(Wv.show);
    pub const isFullscreen = forward(Wv.isFullscreen);
    pub const isMaximized = forward(Wv.isMaximized);
    pub const isMinimized = forward(Wv.isMinimized);
    pub const isVisible = forward(Wv.isVisible);

    fn ForwardFn(comptime Operation: type) type {
        const signature = @typeInfo(Operation).@"fn";
        const Result = exception.Error!@typeInfo(signature.return_type.?).error_union.payload;
        return switch (signature.param_types.len) {
            1 => fn (*Webview) Result,
            2 => fn (*Webview, signature.param_types[1].?) Result,
            else => @compileError("expected a Webview operation with zero or one argument"),
        };
    }

    fn forward(comptime operation: anytype) ForwardFn(@TypeOf(operation)) {
        const signature = @typeInfo(@TypeOf(operation)).@"fn";
        const Result = @typeInfo(ForwardFn(@TypeOf(operation))).@"fn".return_type.?;
        if (signature.param_types.len == 1) return struct {
            fn call(self: *Webview) Result {
                return operation(self.inner) catch |err| webview_exception.throw(err);
            }
        }.call;
        return struct {
            fn call(self: *Webview, value: signature.param_types[1].?) Result {
                return operation(self.inner, value) catch |err| webview_exception.throw(err);
            }
        }.call;
    }
};

const LoopExit = bailout.Error || error{UnwindExit};

const Callback = struct {
    owner: ?*Webview,
    callable: zend.Callable.Cache,
    mode: BindMode = .auto,
    node: std.DoublyLinkedList.Node = .{},

    const BindMode = enum(u1) { auto = 0, manual = 1 };

    fn create(owner: *Webview, callable: *zend.Callable) !*Callback {
        const callback = try php_allocator.create(Callback);
        errdefer php_allocator.destroy(callback);
        const cache = try callable.retainCache();
        callback.* = .{ .owner = owner, .callable = cache };
        owner.callbacks.append(&callback.node);
        return callback;
    }

    fn release(self: *Callback) void {
        self.owner.?.callbacks.remove(&self.node);
        self.destroy();
    }

    fn destroy(self: *Callback) void {
        var callable = self.callable;
        php_allocator.destroy(self);
        callable.deinit();
    }

    fn run(self: *Callback, comptime callback: anytype, args: std.meta.ArgsTuple(@TypeOf(callback))) void {
        const window = self.owner orelse return;
        if (window.pending_error != null) return;
        bailout.run(struct {
            fn run(params: @TypeOf(args)) error{UnwindExit}!void {
                const result: zend.Callable.CallError!void = @call(.auto, callback, params);
                result catch |err| switch (err) {
                    error.CallFailed => phpz.errors.warning("Dispatch callback function call failed", .{}),
                    error.PhpException => {},
                    error.UnwindExit => return error.UnwindExit,
                };
                const pending = exception.pending() orelse return;
                if (pending == error.UnwindExit) return error.UnwindExit;
                exception.report(.warning);
                // A warning handler or destructor may itself throw. Avoid reporting recursively.
                while (exception.pending()) |err| switch (err) {
                    error.UnwindExit => return error.UnwindExit,
                    error.PhpException => exception.clear(),
                };
            }
        }.run, .{args}) catch |err| {
            window.pending_error = err;
            window.inner.terminate() catch {};
        };
    }

    fn onBinding(callback: *Callback, binding_id: [:0]const u8, args_json: [:0]const u8) void {
        const window = callback.owner orelse return;
        var call: Webview.ManualCall = .{ .id = binding_id, .previous = window.manual_call };
        if (callback.mode == .manual) window.manual_call = &call;
        defer window.manual_call = call.previous;

        callback.run(struct {
            fn invoke(self: *Callback, id: [:0]const u8, request: []const u8) error{UnwindExit}!void {
                self.invokeBinding(id, request) catch |err| switch (err) {
                    error.CallFailed => self.respond(id, .err, "\"PHP function call failed\""),
                    error.PhpException => self.rejectWithException(id) catch |reason| switch (reason) {
                        error.UnwindExit => return error.UnwindExit,
                        error.PhpException => self.respond(id, .err, "\"Error occurred in PHP\""),
                    },
                    error.UnwindExit => return error.UnwindExit,
                };
            }
        }.invoke, .{ callback, binding_id, args_json });
    }

    fn invokeBinding(self: *Callback, id: [:0]const u8, request: []const u8) zend.Callable.CallError!void {
        var args = Zval.raw.undef;
        defer Zval.raw.release(&args);
        phpz.json.decode(.from(&args), request, .{ .flags = .{ .object_as_array = true } }) catch |err| switch (err) {
            error.PhpException => return error.PhpException,
            error.UnwindExit => return error.UnwindExit,
            else => {
                self.respond(id, .err, "\"PHP binding callback arguments are not a JSON array\"");
                return;
            },
        };
        if (!Zval.raw.is(&args, .array)) {
            self.respond(id, .err, "\"PHP binding callback arguments are not a JSON array\"");
            return;
        }

        var retval = Zval.raw.undef;
        defer Zval.raw.release(&retval);
        if (self.mode == .manual) {
            const call_id = zend.String.init(id, false);
            defer call_id.release();
            try self.callable.call(&retval, .{ Zval.raw.init(.str, call_id), args }, null);
        } else {
            try self.callable.call(&retval, .{args}, null);
            if (Zval.raw.is(&retval, .null) or Zval.raw.is(&retval, .undef)) {
                self.respond(id, .ok, "");
                return;
            }
            const json = phpz.json.encode(.from(&retval), .{}) catch |err| switch (err) {
                error.PhpException => return error.PhpException,
                error.UnwindExit => return error.UnwindExit,
                else => {
                    self.respond(id, .err, "\"PHP binding callback return value is not JSON encodable\"");
                    return;
                },
            };
            defer json.release();
            self.respond(id, .ok, json.slice());
        }
    }

    fn rejectWithException(self: *Callback, id: [:0]const u8) exception.Error!void {
        if (self.mode == .manual and self.owner.?.manual_call.?.responded) return;
        const throwable = exception.get() orelse return self.respond(id, .err, "\"Error occurred in PHP\"");
        if (exception.isUnwindExit(throwable)) return error.UnwindExit;
        throwable.addref();
        defer throwable.release();
        exception.report(.warning);
        try exception.check();
        var thrown = Zval.raw.init(.object, throwable);
        const text = try Zval.raw.cast(&thrown, .str);
        defer text.release();
        if (text.slice().len == 0) {
            self.respond(id, .err, "\"Error occurred in PHP\"");
            return;
        }
        var message = Zval.raw.init(.str, text);
        const json = phpz.json.encode(.from(&message), .{}) catch |err| switch (err) {
            error.PhpException => return error.PhpException,
            error.UnwindExit => return error.UnwindExit,
            else => {
                self.respond(id, .err, "\"Error occurred in PHP\"");
                return;
            },
        };
        defer json.release();
        self.respond(id, .err, json.slice());
    }

    fn respond(self: *Callback, id: [:0]const u8, status: Wv.Status, result: [:0]const u8) void {
        const window = self.owner.?;
        if (self.mode == .manual and window.manual_call.?.responded) return;
        window.inner.respond(id, status, result) catch |err| {
            phpz.errors.warning("Failed to return result to webview: %s", .{@errorName(err).ptr});
        };
    }

    fn onDispatch(self: *Callback, _: *Wv) void {
        self.run(struct {
            fn invoke(callback: *Callback) zend.Callable.CallError!void {
                callback.callable.call(null, .{}, null) catch |err| {
                    if (err != error.UnwindExit) callback.release();
                    return err;
                };
                callback.release();
            }
        }.invoke, .{self});
    }
};
