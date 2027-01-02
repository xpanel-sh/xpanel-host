#!/usr/bin/env python3
"""Integration checks for the deployment manifest and selection guard."""

import hashlib
import json
import pathlib
import subprocess
import sys
import tempfile
import unittest


SCRIPT = pathlib.Path(__file__).resolve().parents[1] / 'scripts' / 'git-deploy-review.py'


class GitDeploymentReviewTest(unittest.TestCase):
    def test_manifest_ignores_server_only_files_and_protected_paths(self):
        with tempfile.TemporaryDirectory() as directory:
            root = pathlib.Path(directory)
            staging, target = root / 'staging', root / 'target'
            staging.mkdir()
            target.mkdir()
            (staging / 'index.php').write_text('from git')
            (target / 'index.php').write_text('local edit')
            (staging / 'new.txt').write_text('new')
            (target / 'server-only.txt').write_text('keep')
            (staging / '.env').write_text('secret')
            result = self.run_review('manifest', staging, target)
            self.assertEqual(result.returncode, 0, result.stderr)
            files = {item['path']: item for item in json.loads(result.stdout)}
            self.assertEqual(set(files), {'index.php', 'new.txt'})
            self.assertEqual(files['index.php']['local_hash'], hashlib.sha256(b'local edit').hexdigest())
            self.assertIsNone(files['new.txt']['local_hash'])
            self.assertEqual((target / 'server-only.txt').read_text(), 'keep')

            selection = [{'path': 'index.php', 'local_hash': files['index.php']['local_hash']}]
            approved = self.run_review('selected', staging, target, input=json.dumps(selection))
            self.assertEqual(approved.returncode, 0, approved.stderr)
            self.assertEqual(approved.stdout, 'index.php\0')
            (target / 'index.php').write_text('edited after review')
            stale = self.run_review('selected', staging, target, input=json.dumps(selection))
            self.assertNotEqual(stale.returncode, 0)

    def run_review(self, mode, staging, target, input=None):
        return subprocess.run([sys.executable, str(SCRIPT), mode, str(staging), str(target)],
                              input=input, text=True, capture_output=True, check=False)


if __name__ == '__main__':
    unittest.main()
