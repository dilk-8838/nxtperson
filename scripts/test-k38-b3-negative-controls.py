#!/usr/bin/env python3
"""
K38-B3 Independent Negative & Positive Controls.
Reproduces BEFORE fixing:
- RESP-B3-001: One-width responsive-standard PASS accepted when locales_requested omitted
- RESP-B3-002: Complete set + unexpected extra route accepted
- RESP-B3-003: Passed result containing defects=['document_overflow'] accepted
- RESP-B3-004: PASS report with total_checks=0 and failed_checks=12 accepted
- CP-B3-001: Truncated trailing JSONL record causes subsequently appended rows to be unreadable on resume
- CP-B3-002: Corrupt middle JSONL record must raise ValueError
"""
from __future__ import annotations

import json
import runpy
import tempfile
import unittest
from pathlib import Path

BASE_ORIGIN = "http://127.0.0.1:8027"
auth_runner = runpy.run_path(str(Path(__file__).with_name("run-k38b-auth-matrix.py")))
resp_runner = runpy.run_path(str(Path(__file__).with_name("run-k38b-responsive-matrix.py")))


def _valid_std_report(run_id: str = "b3-resp") -> dict:
    std = resp_runner["build_responsive_widths"]("responsive-standard")
    rows = [
        {"engine": "chromium", "route": "/", "locale": "en", "width": w, "direction": "asc", "outcome": "passed", "defects": []}
        for w in std
    ]
    return {
        "schema_version": resp_runner["RUNNER_VERSION"],
        "run_id": run_id,
        "status": "PASS",
        "exit_code": 0,
        "mode": "responsive-standard",
        "is_exhaustive": False,
        "engines_requested": ["chromium"],
        "routes_requested": ["/"],
        "locales_requested": ["en"],
        "planned_widths_per_page": len(std),
        "total_checks": len(rows),
        "failed_checks": 0,
        "blocked_external_requests": [],
        "results": rows,
    }


class K38B3NegativeControls(unittest.TestCase):
    def setUp(self):
        td = tempfile.TemporaryDirectory()
        self.addCleanup(td.cleanup)
        self.td = Path(td.name)

    def _val_resp(self, rep: dict) -> tuple[bool, str]:
        p = self.td / "resp.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        return resp_runner["validate_responsive_report"](p, "b3-resp")

    def test_positive_control_valid_standard_report(self):
        ok, msg = self._val_resp(_valid_std_report())
        self.assertTrue(ok, msg)

    def test_resp_b3_001_missing_locales_requested_rejected(self):
        rep = _valid_std_report()
        rep.pop("locales_requested", None)
        rep["results"] = rep["results"][:1]
        rep["total_checks"] = 1
        ok, msg = self._val_resp(rep)
        self.assertFalse(ok, f"RESP-B3-001 expected rejection, got ok={ok} msg={msg}")

    def test_resp_b3_002_unexpected_extra_route_rejected(self):
        rep = _valid_std_report()
        rep["results"].append({"engine": "chromium", "route": "/unexpected", "locale": "en", "width": 390, "direction": "asc", "outcome": "passed", "defects": []})
        rep["total_checks"] = len(rep["results"])
        ok, msg = self._val_resp(rep)
        self.assertFalse(ok, f"RESP-B3-002 expected rejection, got ok={ok} msg={msg}")

    def test_resp_b3_003_passed_row_with_defects_rejected(self):
        rep = _valid_std_report()
        rep["results"][0]["defects"] = ["document_overflow"]
        ok, msg = self._val_resp(rep)
        self.assertFalse(ok, f"RESP-B3-003 expected rejection, got ok={ok} msg={msg}")

    def test_resp_b3_004_mismatched_aggregate_counts_rejected(self):
        rep = _valid_std_report()
        rep["total_checks"] = 0
        rep["failed_checks"] = 12
        ok, msg = self._val_resp(rep)
        self.assertFalse(ok, f"RESP-B3-004 expected rejection, got ok={ok} msg={msg}")

    def test_cp_b3_001_repair_truncated_tail_before_append(self):
        cp = self.td / "cp.jsonl"
        digest = resp_runner["build_responsive_plan_digest"]("responsive-exhaustive", ["chromium"], ["/"], ["en"], BASE_ORIGIN)
        resp_runner["_init_jsonl_checkpoint"](cp, digest, "responsive-exhaustive", ["chromium"], ["/"], ["en"])
        # Write a truncated tail simulating crash mid-write
        with cp.open("a", encoding="utf-8") as fh:
            fh.write('{"type":"result","data":{"trunc')
        # Recover & repair before appending new results
        loaded1, _ = resp_runner["load_jsonl_checkpoint"](cp, digest)
        self.assertEqual(len(loaded1), 0)
        row1 = {"engine": "chromium", "route": "/", "locale": "en", "width": 320, "direction": "asc", "outcome": "passed", "defects": []}
        row2 = {"engine": "chromium", "route": "/", "locale": "en", "width": 321, "direction": "asc", "outcome": "passed", "defects": []}
        resp_runner["_append_jsonl_checkpoint"](cp, row1)
        loaded2, _ = resp_runner["load_jsonl_checkpoint"](cp, digest)
        self.assertEqual(len(loaded2), 1)
        resp_runner["_append_jsonl_checkpoint"](cp, row2)
        loaded3, _ = resp_runner["load_jsonl_checkpoint"](cp, digest)
        self.assertEqual(len(loaded3), 2)

    def test_cp_b3_002_corrupt_middle_record_rejected(self):
        cp = self.td / "mid.jsonl"
        digest = resp_runner["build_responsive_plan_digest"]("responsive-exhaustive", ["chromium"], ["/"], ["en"], BASE_ORIGIN)
        resp_runner["_init_jsonl_checkpoint"](cp, digest, "responsive-exhaustive", ["chromium"], ["/"], ["en"])
        with cp.open("a", encoding="utf-8") as fh:
            fh.write('{"type":"result","data":{"corrupt\n')
            fh.write(json.dumps({"type": "result", "data": {"engine": "chromium", "route": "/", "locale": "en", "width": 320, "direction": "asc", "outcome": "passed", "defects": []}}) + "\n")
        with self.assertRaises(ValueError):
            resp_runner["load_jsonl_checkpoint"](cp, digest)


if __name__ == "__main__":
    unittest.main(verbosity=2)
