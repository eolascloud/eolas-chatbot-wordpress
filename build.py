"""Builds "WordPress Chatbot.eworkflow" and the plugin zip "eolas-cloud-chatbot.zip" (python3 build.py).

The .eworkflow is a zip: workflow/ (workflow.json + one file per Code/Terminal node) and files/ (the
workspace: knowledge.md). Run artefacts, caches and node_modules are left
out. Inside the Eolas Cloud repository the result is also checked with the server's own reader, the same
code that runs on import; on its own, this folder only needs Python 3.
"""
import io
import sys
import zipfile
from pathlib import Path

HERE = Path(__file__).resolve().parent
OUT = HERE / "WordPress Chatbot.eworkflow"
STAMP = (2020, 1, 1, 0, 0, 0)  # fixed, so an unchanged app gives an identical file
SKIP_DIRS = {"node_modules", ".cache", "out", "work", ".git", "__pycache__", "chats", "speech"}
SKIP_FILES = {"package-lock.json", ".DS_Store", "run.json"}
SKIP_PREFIX = ("_",)  # scratch briefs/plans such as _allsets.json


def wanted(path: Path, root: Path) -> bool:
    parts = path.relative_to(root).parts
    return path.is_file() and not path.is_symlink() and not (set(parts) & SKIP_DIRS) \
        and path.name not in SKIP_FILES and not path.name.startswith(SKIP_PREFIX)


def add(zf, name, data):
    info = zipfile.ZipInfo(name, STAMP)
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o644 << 16
    zf.writestr(info, data)


def build() -> bytes:
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, "w", zipfile.ZIP_DEFLATED) as zf:
        for base in ("workflow", "files"):
            root = HERE / base
            for path in sorted(root.rglob("*")):
                if wanted(path, root):
                    add(zf, f"{base}/{path.relative_to(root).as_posix()}", path.read_bytes())
    return buf.getvalue()


SDKS = {  # both Eolas Cloud SDKs, copied into the plugin when their folders are next to this one
    "workflow-sdk/index.js": "assets/vendor/eolas-workflow-sdk.js",
    "workflow-sdk-php/LICENSE": "includes/vendor/eolas-workflow-sdk/LICENSE",
}


def copy_sdks() -> None:
    plugin = HERE / "plugin/eolas-cloud-chatbot"
    sources = [(HERE.parent / a, plugin / b) for a, b in SDKS.items()]
    sources += [(p, plugin / "includes/vendor/eolas-workflow-sdk" / p.name) for p in (HERE.parent / "workflow-sdk-php/src").glob("*.php")]
    for source, copy in sources:
        if source.is_file():
            data = source.read_text()
            if source.suffix == ".php":  # its own namespace: another plugin may bring another version
                data = data.replace("namespace Eolas\\Workflow;", "namespace EolasChatbot\\WorkflowSdk;\n\ndefined('ABSPATH') || exit;")
            copy.parent.mkdir(parents=True, exist_ok=True)
            copy.write_text(data)


PLUGIN_ZIP = HERE / "eolas-cloud-chatbot.zip"


def build_plugin() -> bytes:
    """The WordPress plugin as an uploadable zip (eolas-cloud-chatbot/...)."""
    root = HERE / "plugin"
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, "w", zipfile.ZIP_DEFLATED) as zf:
        for path in sorted((root / "eolas-cloud-chatbot").rglob("*")):
            if wanted(path, root):
                add(zf, path.relative_to(root).as_posix(), path.read_bytes())
    return buf.getvalue()


def check(data: bytes) -> None:
    server = HERE.parent / "server"
    if not (server / "workflow_package.py").is_file():
        print("Eolas Cloud server code not found next to this folder: skipped the import check")
        return
    sys.path.insert(0, str(server))
    import workflow_package  # the server's importer

    entry, files = workflow_package.read(data)
    keys = {n["node_key"] for n in entry["nodes"]}
    for e in entry.get("edges") or []:
        assert e["source_node_key"] in keys and e["target_node_key"] in keys, f"edge to unknown node: {e}"
    for n in entry["nodes"]:
        code = (n.get("config") or {}).get("code") or (n.get("config") or {}).get("command")
        assert not isinstance(code, dict), f"{n['node_key']}: {{$file}} was not resolved"
    print(f"OK: {entry['workflow']['title']}: {len(entry['nodes'])} nodes, {len(entry.get('edges') or [])} edges, {len(files)} files")


if __name__ == "__main__":
    copy_sdks()
    data = build()
    check(data)
    OUT.write_bytes(data)
    print(f"{OUT.name}: {len(data) / 1024:.0f} KB")
    plugin = build_plugin()
    PLUGIN_ZIP.write_bytes(plugin)
    print(f"{PLUGIN_ZIP.name}: {len(plugin) / 1024:.0f} KB")
