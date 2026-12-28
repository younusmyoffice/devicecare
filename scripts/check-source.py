"""Check a git archive without extracting files or printing file contents."""
import json
from pathlib import PurePosixPath
import re
import sys
import tarfile


def check(stream):
    required = {"LICENSE", "THIRD_PARTY_NOTICES.md", "README.md", ".env.example",
                "composer.lock", "package-lock.json", "artisan",
                "docs/business-content/reference-products.json"}
    names = set()
    for item in stream:
        name = item.name
        parts = PurePosixPath(name).parts
        if not parts or name.startswith("/") or ".." in parts:
            raise ValueError("unsafe archive path")
        if item.isdir():
            continue
        if not item.isfile() or name in names:
            raise ValueError("unexpected link or duplicate file")
        names.add(name)
        if (set(parts) & {".git", ".codex", "node_modules", "project-ai-kit", "auth.json"}
                or name.startswith(("vendor/", "public/build/", "public/storage/", "docs/agent-prompts/"))
                or (parts[0] == "storage" and parts[-1] != ".gitignore")
                or (parts[-1].startswith(".env") and not name.endswith(".example"))
                or name.lower().endswith((".sql", ".sqlite", ".log", ".pem", ".key", ".zip", ".gz", ".xlsx"))):
            raise ValueError("unexpected distribution file " + name)
        data = stream.extractfile(item).read()
        if re.search(rb"-----BEGIN [A-Z ]*PRIVATE KEY-----|APP_KEY=base64:[A-Za-z0-9+/]{40}|github_pat_[A-Za-z0-9_]{30,}|sk_live_[A-Za-z0-9]{16}", data):
            raise ValueError("review potential credential in " + name)
        if name == "docs/business-content/reference-products.json":
            if len(json.loads(data)["products"]) != 6:
                raise ValueError("review changes to synthetic catalog")
    if required - names:
        raise ValueError("missing " + ", ".join(sorted(required - names)))
    print(f"Checked {len(names)} source files. Review rights and content separately.")


if __name__ == "__main__":
    with tarfile.open(fileobj=sys.stdin.buffer, mode="r|*") as archive:
        check(archive)
