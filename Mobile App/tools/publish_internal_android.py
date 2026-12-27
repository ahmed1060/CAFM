#!/usr/bin/env python3
"""Publishes one Tameer Internal APK to the folder the phones read (Linux).

    python3 publish_internal_android.py <folder> <apk> <manifest.json>

Run by .github/workflows/mobile-android.yml on the development server itself. It keeps
the rules of Publish-InternalAndroid.ps1: the version code must be higher than
the published one, a published APK is never replaced, and latest.json switches
in one step, only after its APK is in place.
"""
import fcntl
import hashlib
import json
import os
import pathlib
import shutil
import sys
import uuid


def sha256(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def read_manifest(path):
    with path.open(encoding="utf-8-sig") as stream:
        manifest = json.load(stream)
    code = manifest.get("versionCode")
    if type(code) is not int or not 1 <= code <= 2147483647:
        raise ValueError(f"{path.name} has an invalid versionCode.")
    return manifest


def open_lock(path):
    """The same lock file as the Windows publisher. Whoever creates it lets the
    other account lock it too; a lock needs no write access to an existing file."""
    try:
        descriptor = os.open(path, os.O_RDONLY | os.O_CREAT | os.O_EXCL, 0o666)
        os.fchmod(descriptor, 0o666)
        return descriptor
    except FileExistsError:
        return os.open(path, os.O_RDONLY)


def stage(source, target):
    # Copied, not moved: a file created in the folder gets the folder's group
    # and SELinux label, which Nginx needs to read it.
    with source.open("rb") as reader, target.open("xb") as writer:
        shutil.copyfileobj(reader, writer)
        writer.flush()
        os.fchmod(writer.fileno(), 0o644)
        os.fsync(writer.fileno())


def publish(directory, apk, manifest_path):
    manifest = read_manifest(manifest_path)
    code = manifest["versionCode"]
    latest = directory / "latest.json"
    released = directory / f"tameer-internal-v{code}.apk"
    name = f".tameer-publish-{uuid.uuid4().hex}"
    staged_apk = directory / f"{name}.apk"
    staged_manifest = directory / f"{name}.json"

    lock = open_lock(directory / ".publish.lock")
    try:
        fcntl.flock(lock, fcntl.LOCK_EX)
        if latest.exists():
            current = read_manifest(latest)["versionCode"]
            if current >= code:
                raise ValueError(
                    f"Version {code} must be greater than the published version {current}."
                )
        stage(apk, staged_apk)
        stage(manifest_path, staged_manifest)
        if sha256(staged_apk) != manifest["sha256"]:
            raise ValueError("The APK failed its SHA-256 check.")

        folder = os.open(directory, os.O_RDONLY | os.O_DIRECTORY)
        try:
            try:
                os.link(staged_apk, released)
            except FileExistsError:
                if (
                    released.is_symlink()
                    or not released.is_file()
                    or sha256(released) != manifest["sha256"]
                ):
                    raise ValueError(
                        f"{released.name} already exists with different content."
                    ) from None
            os.fsync(folder)
            os.replace(staged_manifest, latest)
            os.fsync(folder)
        finally:
            os.close(folder)
    finally:
        for path in (staged_apk, staged_manifest):
            if path.exists():
                path.unlink()
        os.close(lock)
    return code


def main(arguments):
    if len(arguments) != 3:
        sys.exit("Usage: publish_internal_android.py <folder> <apk> <manifest.json>")
    directory, apk, manifest = map(pathlib.Path, arguments)
    if not os.access(directory, os.R_OK | os.W_OK | os.X_OK):
        sys.exit(
            f"Publish failed: this account can't write to {directory}. Do the one-time "
            'step "Let the workflow publish" in Mobile App/tools/README-internal-android-updates.md.'
        )
    try:
        print(f"Published Android version {publish(directory, apk, manifest)}.")
    except (OSError, ValueError, TypeError, KeyError, AttributeError) as error:
        sys.exit(f"Publish failed, the phones still see the previous version: {error}")


if __name__ == "__main__":
    main(sys.argv[1:])
