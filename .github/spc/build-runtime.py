"""Build selected SPC runtimes and package only the verified executables."""

import json
import os
import re
import shutil
import struct
import subprocess
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
SPC = ROOT / "spc"


def craft(version, extensions, mode, sapis, gui):
    options = {"disable-opcache-jit": True, "enable-zts": mode == "zts"}
    if gui:
        # SPC's Micro smoke test expects stdout. The GUI build uses a file probe below.
        options.update({"enable-micro-win32": True, "no-smoke-test": "micro"})
    config = {
        "php-version": version,
        "extensions": extensions,
        "sapi": sapis,
        "debug": True,
        "build-options": options,
    }
    if os.name == "nt":
        # The workflow runs doctor separately so its MSYS2 PATH changes stay in that process.
        config["craft-options"] = {"doctor": False}
    # Write YAML scalars and lists using JSON quoting, also supported by Symfony YAML.
    (SPC / "craft.yml").write_text(
        "".join(f"{key}: {json.dumps(value)}\n" for key, value in config.items()),
        encoding="utf-8",
    )
    env = os.environ.copy()
    if gui:
        # Keep console objects and installed-package state out of the GUI build.
        env.update(BUILD_ROOT_PATH=str(SPC / "buildroot-gui"), SOURCE_PATH=str(SPC / "source-gui"))
    subprocess.run(["php", "bin/spc", "craft", "craft.yml"], cwd=SPC, env=env, check=True)
    return Path(env.get("BUILD_ROOT_PATH", SPC / "buildroot")), Path(env.get("SOURCE_PATH", SPC / "source"))


def probe_micro(stub, windows, gui, scratch):
    if windows:
        with stub.open("rb") as binary:
            binary.seek(0x3C)
            header = int.from_bytes(binary.read(4), "little")
            binary.seek(header)
            if binary.read(4) != b"PE\0\0":
                raise ValueError(f"Invalid PE header in {stub}")
            binary.seek(header + 24 + 68)
            if struct.unpack("<H", binary.read(2))[0] != (2 if gui else 3):
                raise ValueError(f"Unexpected Windows subsystem in {stub}")

    exe = scratch / ("probe.exe" if windows else "probe")
    result = scratch / "probe.json"
    result.unlink(missing_ok=True)
    shutil.copyfile(stub, exe)
    with exe.open("ab") as file:
        file.write(b"<?php file_put_contents(getenv('SPC_PROBE'), json_encode([PHP_VERSION, PHP_ZTS, phpversion('webview')]));")
    exe.chmod(0o755)
    subprocess.run([str(exe)], env={**os.environ, "SPC_PROBE": str(result)}, check=True, timeout=60)
    return json.loads(result.read_text())


def main():
    version = os.environ["PHP_SERIES"]
    mode = os.environ["PHP_MODE"]
    platform = os.environ["PLATFORM"]
    windows = platform == "windows-x86_64"
    sapi = os.environ["SAPI"]
    if not re.fullmatch(r"8\.[2-6](?:\.(?:0|[1-9][0-9]*))?", version):
        raise ValueError("Expected PHP 8.2 through 8.6, optionally with a patch version")
    if sapi == "micro-gui" and not windows:
        raise ValueError("micro-gui requires the windows-x86_64 platform")
    extensions = [name.strip() for name in os.environ["EXTENSIONS"].split(",") if name.strip()]
    if any(not re.fullmatch(r"[a-zA-Z0-9_][a-zA-Z0-9_-]*", name) for name in extensions):
        raise ValueError("Expected comma-separated SPC extension names")
    extensions = list(dict.fromkeys(["webview", *extensions]))
    run_phpt = os.environ["CHECKS"] == "smoke-and-phpt"
    cli = sapi in ("all", "cli")
    console = sapi in ("all", "micro", "micro-console")
    gui = windows and sapi in ("all", "micro", "micro-gui")
    url = f"{os.environ['GITHUB_SERVER_URL']}/{os.environ['GITHUB_REPOSITORY']}/archive/{os.environ['GITHUB_SHA']}.tar.gz"
    template = (ROOT / ".github/spc/ext-webview.yml").read_text()
    (SPC / "config/pkg/ext/ext-webview.yml").write_text(template.replace("@ARCHIVE_URL@", url))

    with tempfile.TemporaryDirectory() as tmp:
        scratch = Path(tmp)
        package = scratch / "package"
        package.mkdir()
        actual = None
        variants = []
        if cli or console:
            variants.append("console")
        if gui:
            variants.append("gui")
        for variant in variants:
            gui_build = variant == "gui"
            build_cli = (cli or run_phpt) and actual is None
            sapis = []
            if build_cli:
                sapis.append("cli")
            if console or gui_build:
                sapis.append("micro")
            root, source = craft(actual or version, extensions, mode, sapis, gui_build)
            results = []
            if build_cli:
                exe = root / "bin" / ("php.exe" if windows else "php")
                code = "echo json_encode([PHP_VERSION, PHP_ZTS, phpversion('webview')]);"
                results.append(json.loads(subprocess.check_output([str(exe), "-n", "-r", code])))
                if run_phpt:
                    cmd = ["php", str(source / "php-src/run-tests.php"), "-p", str(exe), "-n",
                           "-q", "-j1", "--show-diff", "--set-timeout", "45", str(ROOT / "tests")]
                    if platform.startswith("linux-"):
                        cmd = ["xvfb-run", "-a", *cmd]
                    subprocess.run(cmd, check=True, env={**os.environ, "GDK_BACKEND": "x11"})
                if cli:
                    shutil.copy2(exe, package / exe.name)
            if "micro" in sapis:
                stub = root / "bin/micro.sfx"
                results.append(probe_micro(stub, windows, gui_build, scratch))
                name = ("micro-gui.sfx" if gui_build else "micro-console.sfx") if windows else "micro.sfx"
                shutil.copy2(stub, package / name)
            for patch, zts, webview in results:
                if not (patch == version or (version.count(".") == 1 and patch.startswith(version + "."))):
                    raise ValueError(f"Requested PHP {version}, built {patch}")
                if not webview or bool(zts) != (mode == "zts") or (actual and patch != actual):
                    raise ValueError(f"Unexpected runtime: PHP {patch}, PHP_ZTS={zts}, webview={webview}")
                actual = patch
            shutil.copytree(root / "license", package / "license", dirs_exist_ok=True)

        dist = ROOT / "dist"
        dist.mkdir(exist_ok=True)
        archive = shutil.make_archive(str(dist / f"php-{actual}-{platform}-{mode}"),
                                      "zip" if windows else "gztar", root_dir=package)
        print(f"Created {archive}", flush=True)


if __name__ == "__main__":
    main()
