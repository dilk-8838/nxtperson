#!/usr/bin/env python3
"""
K38-B Offline Negative & Positive Controls for:
- scripts/run-k38b-auth-matrix.py
- scripts/run-k38b-responsive-matrix.py
"""
from __future__ import annotations

import copy
import json
import runpy
import tempfile
import unittest
from pathlib import Path

BASE_ORIGIN = "http://127.0.0.1:8027"
auth_runner = runpy.run_path(str(Path(__file__).with_name("run-k38b-auth-matrix.py")))
resp_runner = runpy.run_path(str(Path(__file__).with_name("run-k38b-responsive-matrix.py")))


def _make_auth_case_result(c: dict) -> dict:
    group = c["group"]
    status = 403 if (group == "auth_denied" and c["role"] != "suspended") else 200
    final_path = "/login" if group == "auth_logout" else c["route"]
    return {
        "id": c["id"],
        "group": group,
        "engine": c["engine"],
        "role": c["role"],
        "locale": c["locale"],
        "width": c["width"],
        "outcome": "passed",
        "status": status,
        "final_origin": BASE_ORIGIN,
        "final_path": final_path,
        "html_lang": c["locale"],
        "horizontal_overflow": False if group == "auth_login" else None,
        "console_errors": [],
        "page_errors": [],
        "blocked_external_requests": [],
        "failed_same_origin_requests": [],
        "axe": (
            {"status": "executed", "violations": [], "incomplete_count": 0, "passes_count": 5}
            if group in ("auth_login", "auth_shared")
            else {"status": "not_applicable", "violations": []}
        ),
        "reason": None,
    }


class K38BAuthAndResponsiveTests(unittest.TestCase):
    def setUp(self):
        td = tempfile.TemporaryDirectory()
        self.addCleanup(td.cleanup)
        self.td = Path(td.name)

    def _build_valid_auth_report(self, mode: str = "auth-smoke") -> dict:
        plan = auth_runner["build_auth_plan"](["chromium"], mode=mode)
        results = [_make_auth_case_result(c) for c in plan]
        return {
            "schema_version": "k38-b-auth-v1",
            "run_id": "auth-test-run",
            "status": "PASS",
            "exit_code": 0,
            "mode": mode,
            "simulated": False,
            "base_url": BASE_ORIGIN,
            "engines_requested": ["chromium"],
            "planned": len(plan),
            "executed": len(plan),
            "passed": len(plan),
            "failed": 0,
            "blocked": 0,
            "skipped": 0,
            "blocked_engines": [],
            "blocked_external_requests": [],
            "has_exec_error": False,
            "results": results,
        }

    def test_auth_plan_modes_and_unique_ids(self):
        for mode in ("auth-smoke", "auth-targeted", "auth-full"):
            plan = auth_runner["build_auth_plan"](["chromium", "firefox", "webkit"], mode=mode)
            ids = [c["id"] for c in plan]
            self.assertGreater(len(ids), 0)
            self.assertEqual(len(ids), len(set(ids)))

    def test_auth_positive_control_and_secret_leak_rejection(self):
        rep = self._build_valid_auth_report("auth-smoke")
        p = self.td / "auth.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        ok, msg = auth_runner["validate_auth_report"](p, "auth-test-run", forbidden_secrets=["SuperSecret99!"])
        self.assertTrue(ok, msg)

        bad = copy.deepcopy(rep)
        bad["results"][0]["console_errors"] = ["leaked SuperSecret99!"]
        p.write_text(json.dumps(bad), encoding="utf-8")
        ok2, msg2 = auth_runner["validate_auth_report"](p, "auth-test-run", forbidden_secrets=["SuperSecret99!"])
        self.assertFalse(ok2)
        self.assertIn("secret", msg2.lower())

    def test_auth_rejects_login_page_masquerading_as_dashboard(self):
        rep = self._build_valid_auth_report("auth-smoke")
        rep["results"][0]["final_path"] = "/login"
        p = self.td / "auth_login_spoof.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        ok, msg = auth_runner["validate_auth_report"](p, "auth-test-run")
        self.assertFalse(ok)
        self.assertIn("login page", msg)

    def test_responsive_standard_has_37_widths_and_exhaustive_has_4001(self):
        std = resp_runner["build_responsive_widths"]("responsive-standard")
        exh = resp_runner["build_responsive_widths"]("responsive-exhaustive")
        bps = resp_runner["build_responsive_widths"]("responsive-breakpoints")
        self.assertEqual(len(std), 37)
        self.assertEqual(std[0], 320)
        self.assertEqual(std[-1], 4320)
        self.assertEqual(len(exh), 4001)
        for bp in (640, 768, 1024, 1280, 1536):
            for d in (-2, -1, 0, 1, 2):
                self.assertIn(bp + d, bps)

    def test_responsive_layout_defect_classifier_controls(self):
        eval_fn = resp_runner["evaluate_layout_defects"]
        # Clipped element despite zero document overflow
        d1 = eval_fn({"viewport_width": 390, "doc_scroll_width": 390, "doc_client_width": 390, "clipped_elements": [{"selector": "h1", "intentional_scroll_container": False}]})
        self.assertTrue(any("clipped_element" in d for d in d1))
        # Intentional horizontal scroll container must NOT be falsely flagged
        d2 = eval_fn({"viewport_width": 390, "doc_scroll_width": 390, "doc_client_width": 390, "clipped_elements": [{"selector": "a", "intentional_scroll_container": True}]})
        self.assertEqual(d2, [])
        # Modal extending outside viewport
        d3 = eval_fn({"viewport_width": 390, "doc_scroll_width": 390, "doc_client_width": 390, "modals": [{"selector": "modal", "left": 10, "right": 420}]})
        self.assertTrue(any("modal_out_of_viewport" in d for d in d3))
        # Desktop persistent mobile drawer & resize direction mismatch
        d4 = eval_fn({"viewport_width": 1280, "doc_scroll_width": 1280, "doc_client_width": 1280, "mobile_drawer_open": True, "direction_mismatch": True})
        self.assertTrue(any("persistent_mobile_drawer_on_desktop" in d for d in d4))
        self.assertTrue(any("resize_direction_state_mismatch" in d for d in d4))

    def test_responsive_collapse_failure_ranges_1px_below_breakpoint(self):
        self.assertEqual(resp_runner["collapse_failure_ranges"]([767, 768, 1023]), [[767, 768], [1023, 1023]])

    def test_responsive_rejects_missing_width_and_duplicate_and_false_exhaustive_pass(self):
        p = self.td / "resp.json"
        # Missing width on exhaustive PASS
        rep_miss = {
            "schema_version": "k38-b-resp-v1", "run_id": "r1", "status": "PASS", "exit_code": 0,
            "mode": "responsive-exhaustive", "is_exhaustive": True,
            "engines_requested": ["chromium"], "routes_requested": ["/"], "locales_requested": ["en"],
            "results": [{"engine": "chromium", "route": "/", "locale": "en", "width": w, "direction": "asc", "outcome": "passed", "defects": []} for w in range(320, 4320)],
        }
        p.write_text(json.dumps(rep_miss), encoding="utf-8")
        ok, msg = resp_runner["validate_responsive_report"](p, "r1")
        self.assertFalse(ok)
        self.assertIn("missing", msg)

        # Duplicate width result
        rep_dup = {
            "schema_version": "k38-b-resp-v1", "run_id": "r2", "status": "PASS", "exit_code": 0,
            "mode": "responsive-smoke", "is_exhaustive": False,
            "engines_requested": ["chromium"], "routes_requested": ["/"], "locales_requested": ["en"],
            "results": [
                {"engine": "chromium", "route": "/", "locale": "en", "width": 390, "direction": "asc", "outcome": "passed", "defects": []},
                {"engine": "chromium", "route": "/", "locale": "en", "width": 390, "direction": "asc", "outcome": "passed", "defects": []},
            ],
        }
        p.write_text(json.dumps(rep_dup), encoding="utf-8")
        ok2, msg2 = resp_runner["validate_responsive_report"](p, "r2")
        self.assertFalse(ok2)
        self.assertIn("duplicate", msg2)


if __name__ == "__main__":
    unittest.main(verbosity=2)
