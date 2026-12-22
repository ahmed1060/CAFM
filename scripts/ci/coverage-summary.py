#!/usr/bin/env python3
"""Print a one-line line-coverage summary for the CI job summary (report only, P1-36).

Usage: coverage-summary.py <label> <clover.xml | lcov.info>

Reads a Clover XML report (PHPUnit) or an LCOV file (Vitest, Flutter) and prints
"| label | covered / total lines | percent |" so each job can add its row to
$GITHUB_STEP_SUMMARY. A missing or unreadable report prints "not produced" and
still exits 0, because coverage is reported, never enforced.
"""
import sys
import xml.etree.ElementTree as ET


def clover(path):
    root = ET.parse(path).getroot()
    metrics = root.find("./project/metrics")
    if metrics is None:
        raise ValueError("no project metrics")
    return int(metrics.get("coveredstatements", 0)), int(metrics.get("statements", 0))


def lcov(path):
    covered = total = 0
    with open(path, encoding="utf-8") as handle:
        for line in handle:
            if line.startswith("LH:"):
                covered += int(line[3:])
            elif line.startswith("LF:"):
                total += int(line[3:])
    return covered, total


def main(argv):
    if len(argv) != 3:
        print("Usage: coverage-summary.py <label> <clover.xml | lcov.info>", file=sys.stderr)
        return 1
    label, path = argv[1], argv[2]
    try:
        covered, total = clover(path) if path.endswith(".xml") else lcov(path)
    except (OSError, ValueError, ET.ParseError) as error:
        print(f"| {label} | not produced ({error.__class__.__name__}) | - |")
        return 0
    percent = f"{covered * 100 / total:.1f}%" if total else "-"
    print(f"| {label} | {covered:,} / {total:,} lines | {percent} |")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
