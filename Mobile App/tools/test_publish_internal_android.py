"""python3 -m unittest discover -s "Mobile App/tools" (mobile-android.yml runs it before every build)."""
import hashlib
import json
import os
import pathlib
import tempfile
import unittest

import publish_internal_android as publisher


class PublishTest(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory()
        self.addCleanup(temporary.cleanup)
        root = pathlib.Path(temporary.name)
        self.source = root / "source"
        self.folder = root / "folder"
        self.source.mkdir()
        self.folder.mkdir()

    def release(self, code, content=b"apk", digest=None):
        apk = self.source / f"{code}.apk"
        apk.write_bytes(content)
        manifest = self.source / f"{code}.json"
        manifest.write_text(
            json.dumps(
                {
                    "versionCode": code,
                    "versionName": f"1.2.{code}",
                    "sha256": digest or hashlib.sha256(content).hexdigest(),
                }
            )
        )
        return publisher.publish(self.folder, apk, manifest)

    def published(self):
        return json.loads((self.folder / "latest.json").read_text())["versionCode"]

    def files(self):
        return sorted(path.name for path in self.folder.iterdir())

    def test_first_release_then_an_update(self):
        self.release(101)
        self.release(102, b"newer")
        self.assertEqual(self.published(), 102)
        self.assertEqual(
            self.files(),
            [".publish.lock", "latest.json", "tameer-internal-v101.apk", "tameer-internal-v102.apk"],
        )
        apk = self.folder / "tameer-internal-v102.apk"
        self.assertEqual(apk.read_bytes(), b"newer")
        self.assertEqual(apk.stat().st_mode & 0o777, 0o644)
        self.assertEqual((self.folder / "latest.json").stat().st_mode & 0o777, 0o644)

    def test_the_same_or_an_older_version_is_refused(self):
        self.release(102)
        for code in (102, 101):
            with self.assertRaisesRegex(ValueError, "must be greater"):
                self.release(code)
        self.assertEqual(self.published(), 102)
        self.assertNotIn("tameer-internal-v101.apk", self.files())

    def test_a_damaged_apk_changes_nothing(self):
        self.release(101)
        with self.assertRaisesRegex(ValueError, "SHA-256"):
            self.release(102, digest="0" * 64)
        self.assertEqual(self.published(), 101)
        self.assertEqual(self.files(), [".publish.lock", "latest.json", "tameer-internal-v101.apk"])

    def test_a_released_apk_is_never_replaced(self):
        (self.folder / "tameer-internal-v101.apk").write_bytes(b"other")
        with self.assertRaisesRegex(ValueError, "different content"):
            self.release(101)
        self.assertFalse((self.folder / "latest.json").exists())
        self.assertEqual((self.folder / "tameer-internal-v101.apk").read_bytes(), b"other")

    def test_a_retry_finishes_a_release_that_stopped_before_the_switch(self):
        (self.folder / "tameer-internal-v101.apk").write_bytes(b"apk")
        self.release(101)
        self.assertEqual(self.published(), 101)

    def test_a_manifest_and_lock_written_by_the_windows_publisher(self):
        (self.folder / "latest.json").write_text('\ufeff{"versionCode": 17}', encoding="utf-8")
        (self.folder / ".publish.lock").touch()
        os.chmod(self.folder / ".publish.lock", 0o444)
        self.release(101)
        self.assertEqual(self.published(), 101)


if __name__ == "__main__":
    unittest.main()
