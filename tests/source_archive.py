"""Negative and positive tests for the community archive gate."""
from io import BytesIO
from pathlib import Path
import subprocess
import sys
import tarfile
import unittest

ROOT = Path(__file__).resolve().parents[1]


class ArchiveTest(unittest.TestCase):
    def check_source(self, data):
        return subprocess.run([sys.executable, ROOT / "scripts/check-source.py"],
                              input=data, capture_output=True)

    def test_head(self):
        result = self.check_source(subprocess.check_output(["git", "archive", "HEAD"], cwd=ROOT))
        self.assertEqual(result.returncode, 0, result.stderr)

    def test_rejects_unexpected_inputs(self):
        for name, content, error in [
            ("../escape", b"", "unsafe archive path"),
            (".env", b"", "unexpected distribution file"),
            ("storage/app/private/document.pdf", b"", "unexpected distribution file"),
            ("public/storage/photo.jpg", b"", "unexpected distribution file"),
            ("notes.txt", b"APP_KEY=" + b"base64:" + b"A" * 44, "potential credential"),
            ("docs/business-content/reference-products.json", b'{"products":[]}', "synthetic catalog"),
            ("README.md", b"", "missing"),
        ]:
            with self.subTest(name=name):
                buffer = BytesIO()
                with tarfile.open(fileobj=buffer, mode="w") as archive:
                    info = tarfile.TarInfo(name)
                    info.size = len(content)
                    archive.addfile(info, BytesIO(content))
                result = self.check_source(buffer.getvalue())
                self.assertNotEqual(result.returncode, 0)
                self.assertIn(error, result.stderr.decode())
                self.assertNotIn(b"A" * 44, result.stderr)


if __name__ == "__main__":
    unittest.main()
