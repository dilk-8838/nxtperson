"""Offline K37 review tests. Place beside run-k37-browser-matrix.py and run with Python.
These are regression expectations, not evidence of browser or Windows execution.
"""
from pathlib import Path
import json
import runpy
import tempfile
import unittest

runner = runpy.run_path(str(Path(__file__).with_name("run-k37-browser-matrix.py")))

class ReviewTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.path = Path(tmp.name) / "result.json"
        self.engines = list(runner["ALLOWED_ENGINES"])
        self.plan = runner["build_plan"](self.engines, mode="full")
        results = [dict(id=c["id"], group=c["group"], engine=c["engine"], outcome="passed") for c in self.plan]
        self.report, _ = runner["finalize_and_write_reports"](
            self.path, None, "review", "full", "http://127.0.0.1:8012",
            self.engines, self.plan, results, [], [], simulated=True
        )

    def valid(self):
        self.path.write_text(json.dumps(self.report), encoding="utf-8")
        return runner["validate_written_report"](self.path, "review")[0]

    def test_control_complete_simulated_report(self):
        self.assertTrue(self.valid())

    def test_missing_results(self):
        self.report["results"] = []
        self.assertFalse(self.valid())

    def test_substituted_case(self):
        self.report["results"][0]["id"] = "unplanned-case"
        self.assertFalse(self.valid())

    def test_inconsistent_outcomes(self):
        self.report["results"][0]["outcome"] = "failed"
        self.assertFalse(self.valid())

    def test_inconsistent_executed(self):
        self.report["executed"] = 0
        self.assertFalse(self.valid())

    def test_inconsistent_exit(self):
        self.report["exit_code"] = 2
        self.assertFalse(self.valid())

    def test_empty_userinfo(self):
        with self.assertRaises(ValueError):
            runner["validate_base_url"]("http://@127.0.0.1:8012")

    def test_space_in_windows_profile(self):
        self.assertNotIn("Surname", runner["redact_text"](r"C:\Users\Example Surname\Desktop\sample.txt"))

if __name__ == "__main__":
    unittest.main(verbosity=2)
