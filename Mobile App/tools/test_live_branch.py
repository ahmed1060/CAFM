import unittest

from live_branch import branch_of, reason_not_to_publish

A = "a" * 40
B = "b" * 40


def record(ref, sha, created_at):
    return {"ref": ref, "sha": sha, "created_at": created_at}


class LiveBranchTest(unittest.TestCase):
    def test_the_branch_of_the_live_release(self):
        deployments = [record("v2", A, "2026-12-27T08:20:14Z")]
        release = "20261227082038-" + A[:12]
        self.assertEqual(reason_not_to_publish("v2", release, deployments), "")
        self.assertIn("runs v2, not main", reason_not_to_publish("main", release, deployments))

    def test_after_a_rollback_the_older_release_counts_not_the_newest_record(self):
        deployments = [
            record("main", B, "2026-12-28T10:00:00Z"),  # the rollback's own record
            record("main", B, "2026-12-28T09:00:00Z"),
            record("v2", A, "2026-12-27T08:20:14Z"),
        ]
        self.assertEqual(branch_of("20261227082038-" + A[:12], deployments), "v2")

    def test_one_commit_deployed_from_two_branches(self):
        deployments = [
            record("main", A, "2026-12-28T09:00:00Z"),
            record("v2", A, "2026-12-27T08:20:14Z"),
        ]
        self.assertEqual(branch_of("20261227082038-" + A[:12], deployments), "v2")
        self.assertEqual(branch_of("20261228090020-" + A[:12], deployments), "main")

    def test_a_release_with_no_record_is_not_published_to(self):
        deployments = [record("v2", A, "2026-12-27T08:20:14Z")]
        for release in ("20261227082038-" + B[:12], "by-hand", ""):
            self.assertIn("no record", reason_not_to_publish("v2", release, deployments))


if __name__ == "__main__":
    unittest.main()
