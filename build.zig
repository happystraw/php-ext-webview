const std = @import("std");

const Phpz = @import("phpz").Phpz;
const upstream = @import("upstream");

const package = @import("build.zig.zon");
const extension_name = @tagName(package.name);
const extension_version = package.version;

pub fn build(b: *std.Build) void {
    const target = b.standardTargetOptions(.{});
    const optimize = b.standardOptimizeOption(.{});

    // PHP build options.
    const shared = b.option(bool, "shared", "Build a shared PHP extension instead of a built-in extension") orelse true;
    const lto = b.option(bool, "lto", "Enable link time optimization for the extension");
    const php_include_dir = b.option([]const u8, "php-include-dir", "PHP include directory (main/, Zend/, TSRM/, ext/)") orelse "/usr/include/php";
    const php_lib_dir = b.option([]const u8, "php-lib-dir", "Windows only: required PHP SDK library directory containing php8*.lib");
    const windows_zts = b.option(bool, "windows-zts", "Windows only: link against the thread-safe PHP library") orelse false;
    const windows_debug = b.option(bool, "windows-debug", "Windows only: build against a debug PHP SDK") orelse false;
    const libc_file = if (b.option([]const u8, "libc-file", "Libc paths file for cross-compilation")) |file|
        std.Build.LazyPath{ .cwd_relative = file }
    else
        null;
    const macos_sdk = b.option([]const u8, "macos-sdk", "Path to a macOS SDK");
    const webkit = b.option(upstream.WebkitGtkVersion, "webkitgtk", "Linux WebKitGTK API (default: 6.0)") orelse upstream.WebkitGtkVersion.@"6.0";

    // Initialize phpz and translate PHP headers.
    const phpz_dep = b.dependency("phpz", .{});
    const phpz = Phpz.init(phpz_dep, .{
        .translator = .{
            .c_source_file = b.path("webview.h"),
            .target = target,
            .optimize = optimize,
        },
        .libc_file = libc_file,
        .php_include_dir = .{ .cwd_relative = php_include_dir },
        .php_lib_dir = if (php_lib_dir) |lib_dir| .{ .cwd_relative = lib_dir } else null,
        .windows_zts = windows_zts,
        .windows_debug = windows_debug,
        .shared = shared,
        .lto = lto,
    });

    const webview_dep = b.dependency("upstream", .{
        .target = target,
        .optimize = optimize,
        .@"macos-sdk" = macos_sdk,
        .webkitgtk = webkit,
    });
    if (libc_file) |file| webview_dep.artifact("webview").setLibCFile(file);

    // Build the PHP extension library.
    const extension = phpz.addExtension(b, .{
        .name = extension_name,
        .root_module = b.createModule(.{
            .root_source_file = b.path("src/root.zig"),
            .target = target,
            .optimize = optimize,
        }),
    });
    // if (shared and target.result.os.tag == .linux) {
    //     extension.root_module.linkSystemLibrary("dl", .{ .use_pkg_config = .no });
    // }
    extension.root_module.addImport("zig_webview", webview_dep.module("webview"));
    upstream.tryApplyMacOsSdk(b, extension.root_module, .{
        .target = target,
        .optimize = optimize,
        .macos_sdk = macos_sdk,
    });

    // Pass extension metadata to Zig source.
    const extension_info = b.addOptions();
    extension_info.addOption([:0]const u8, "name", extension_name);
    extension_info.addOption([:0]const u8, "version", extension_version);
    extension_info.addOption(bool, "shared", shared);
    extension_info.addOption(?[:0]const u8, "webkitgtk", if (target.result.os.tag == .linux) @tagName(webkit) else null);
    extension.root_module.addOptions("extension_info", extension_info);

    if (shared) {
        // Copy the extension to modules/.
        const extension_file = std.Build.Step.UpdateSourceFiles.create(b);
        var extension_filename: []const u8 = extension_name ++ ".so";
        if (target.result.os.tag == .windows) {
            extension_filename = "php_" ++ extension_name ++ ".dll";
            extension_file.addCopyFileToSource(extension.getEmittedImplib(), "modules/php_" ++ extension_name ++ ".lib");
        }
        extension_file.addCopyFileToSource(extension.getEmittedBin(), b.fmt("modules/{s}", .{extension_filename}));
        b.getInstallStep().dependOn(&extension_file.step);

        const load_extension = b.fmt("extension=modules/{s}", .{extension_filename});

        // Add PHPT test step.
        const run_tests_step = b.step("run-tests", "Run PHPT tests");
        const test_phpt_cmd = addRunPhpTool(b, phpz_dep.path("tools/php/run-tests.php"), "run-tests.php");
        test_phpt_cmd.addArgs(&.{
            "-q",
            "--show-diff",
            "-d",
            load_extension,
        });
        test_phpt_cmd.addPassthruArgs();
        test_phpt_cmd.step.dependOn(b.getInstallStep());
        run_tests_step.dependOn(&test_phpt_cmd.step);

        // Add examples
        for ([_][]const u8{ "basic", "bind", "counter", "http_server", "window" }) |example| {
            const step_name = b.fmt("run-example-{s}", .{example});
            std.mem.replaceScalar(u8, step_name, '_', '-');
            const script = b.fmt("examples/{s}.php", .{example});
            const run = b.addSystemCommand(&.{ "php", "-d", load_extension, script });
            run.setCwd(b.path("."));
            run.addPassthruArgs();
            run.step.dependOn(&extension_file.step);
            b.step(step_name, b.fmt("Run {s}", .{script})).dependOn(&run.step);
        }
    } else {
        // PHP links the installed archive outside the Zig build graph.
        extension.bundle_ubsan_rt = optimize.runtimeSafety();
        const format = switch (target.result.os.tag) {
            .windows => "--format=coff",
            .macos => "--format=darwin",
            else => "--format=gnu",
        };
        const merge = b.addSystemCommand(&.{ b.graph.zig_exe, "ar", format, "qcLs" });
        const archive = merge.addOutputFileArg(extension.out_filename);
        merge.addFileArg(extension.getEmittedBin());
        merge.addFileArg(webview_dep.artifact("webview").getEmittedBin());
        b.getInstallStep().dependOn(&b.addInstallLibFile(archive, extension.out_filename).step);
    }

    // Regenerate arginfo only when explicitly requested.
    const gen_stub_step = b.step("gen-stub", "Regenerate arginfo from the PHP stub");
    const gen_stub_cmd = addRunPhpTool(b, phpz_dep.path("tools/php/gen_stub.php"), "build/gen_stub.php");
    gen_stub_cmd.addArg(extension_name ++ ".stub.php");
    gen_stub_step.dependOn(&gen_stub_cmd.step);
}

// Update the project-local tool from the bundle before running it.
fn addRunPhpTool(b: *std.Build, source: std.Build.LazyPath, destination: []const u8) *std.Build.Step.Run {
    const copy = std.Build.Step.UpdateSourceFiles.create(b);
    copy.addCopyFileToSource(source, destination);

    const run = b.addSystemCommand(&.{ "php", destination });
    run.setCwd(b.path("."));
    run.has_side_effects = true;
    run.step.dependOn(&copy.step);
    return run;
}
