#!/usr/bin/env python3
"""Says whether the development server runs a branch (standard library only).

    python3 live_branch.py <branch> [<server root>]

Run on the server by mobile-android.yml before it publishes. The live release is
the folder that <server root>/current points to, so a rollback counts. Its name
holds the time and commit of its deploy, and GitHub's record of that deploy holds
the branch. The commit alone isn't enough: after a merge it's in both branches.

Prints nothing when the branch is live, and otherwise the reason not to publish.
Needs GH_TOKEN (deployments: read) and GITHUB_REPOSITORY.
"""
import datetime
import json
import os
import re
import sys
import urllib.request

# The record is made just before the release gets its name; the two clocks can differ a little.
CLOCK_DIFFERENCE = datetime.timedelta(minutes=2)


def branch_of(release, deployments):
    """The branch a release was deployed from, or None when there is no record of it."""
    name = re.fullmatch(r"(\d{14})-([0-9a-f]{12})", release)
    if not name:
        return None
    limit = datetime.datetime.strptime(name[1], "%Y%m%d%H%M%S") + CLOCK_DIFFERENCE
    records = []
    for record in deployments:
        created = datetime.datetime.strptime(record["created_at"], "%Y-%m-%dT%H:%M:%SZ")
        if record["sha"].startswith(name[2]) and created <= limit:
            records.append((created, record["ref"]))
    return max(records)[1] if records else None


def reason_not_to_publish(branch, release, deployments):
    live = branch_of(release, deployments)
    if live is None:
        return f"GitHub has no record of the branch that release {release} on the server came from"
    if live != branch:
        return f"the development server runs {live}, not {branch}"
    return ""


def read_deployments():
    api = os.environ.get("GITHUB_API_URL", "https://api.github.com")
    request = urllib.request.Request(
        f"{api}/repos/{os.environ['GITHUB_REPOSITORY']}/deployments"
        "?environment=development&per_page=100",
        headers={
            "Accept": "application/vnd.github+json",
            "Authorization": f"Bearer {os.environ['GH_TOKEN']}",
        },
    )
    with urllib.request.urlopen(request, timeout=30) as response:
        return json.load(response)


def main(branch, root="/var/www/cafm"):
    try:
        release = os.path.basename(os.readlink(os.path.join(root, "current")))
        print(reason_not_to_publish(branch, release, read_deployments()), end="")
    except (OSError, ValueError, KeyError, TypeError) as error:
        print(f"the live branch couldn't be read ({type(error).__name__})", end="")


if __name__ == "__main__":
    main(*sys.argv[1:])
