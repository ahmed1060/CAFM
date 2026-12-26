#!/usr/bin/env python3
"""The table "In numbers" of docs/CHANGES-SINCE-HANDOVER.md, measured from git.

    python scripts/changes-since-handover.py            delivered code against HEAD
    python scripts/changes-since-handover.py <commit>   delivered code against that commit
"""
import re
import subprocess
import sys

DELIVERED = '6e435059a446658414fa8844ad38845654b24604'
NOW = sys.argv[1] if len(sys.argv) > 1 else 'HEAD'
BACKEND, WEB = 'Website/Backend', 'Website/Frontend'
APP = {DELIVERED: 'Mobile App/tameer_client-v2'}


def git(*args):
    return subprocess.run(['git', *args], capture_output=True, check=False).stdout.decode('utf-8', 'replace')


def found(ref, pattern, path):
    """Every match of the pattern in the files of that path."""
    return [m for m in git('grep', '-hoE', pattern, ref, '--', path).splitlines() if m]


def measure(ref):
    app = APP.get(ref, 'Mobile App')
    files = git('-c', 'core.quotepath=off', 'ls-tree', '-r', '--name-only', ref).splitlines()
    return {
        'Backend tests': len(found(ref, r'function test_\w+', f'{BACKEND}/tests')),
        'Web tests': len(found(ref, r'^\s*(it|test)(\.each)?\(', f'{WEB}/src')),
        'Mobile tests': len(found(ref, r'^\s*(test|testWidgets)\(', f'{app}/test')),
        'Database migrations': sum(f.startswith(f'{BACKEND}/database/migrations/') for f in files),
        'Tables the migrations create': len(set(found(ref, r"Schema::create\('\w+'", f'{BACKEND}/database/migrations'))),
        'Permissions': len(set(found(ref, r"= '[a-z_]+\.[a-z_.]+'", f'{BACKEND}/app/Enums/PermissionEnum.php'))),
        'Workflows on GitHub (checks, deploy)': sum(f.startswith('.github/workflows/') for f in files),
    }


def changed(before, after):
    text = git('diff', '--shortstat', before, after)
    return ' '.join(re.findall(r'\d+ files? changed', text)) or '0 files changed'


then, now = measure(DELIVERED), measure(NOW)
print(f'Delivered {DELIVERED[:7]} against {git("log", "-1", "--format=%h of %ad", "--date=short", NOW).strip()}\n')
print('| What | Received | Now |\n|---|---:|---:|')
for name in then:
    print(f'| {name} | {then[name]} | {now[name]} |')
days = set(git('log', '--format=%ad', '--date=short', f'{DELIVERED}..{NOW}').split())
print(f'\nCommits since: {git("rev-list", "--count", "--no-merges", f"{DELIVERED}..{NOW}").strip()} (merges not counted), on {len(days)} different days')
print('Backend:', changed(f'{DELIVERED}:{BACKEND}', f'{NOW}:{BACKEND}'))
print('Web:    ', changed(f'{DELIVERED}:{WEB}', f'{NOW}:{WEB}'))
print('Mobile: ', changed(f'{DELIVERED}:{APP[DELIVERED]}', f'{NOW}:Mobile App'))
