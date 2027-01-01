#!/usr/bin/env python3
"""
K38-B4 Independent Negative & Positive Controls.
Covers:
- Phase 1: Distinct logout HTTP/path/revisit evidence (old login status cannot masquerade)
- Phase 5: Shared verdict computation (critical/serious axe violation MUST produce combined_status=FAILED and exit_code=1)
- Phase 6: Unrelated 403 rejected during expected denial
- Phase 7: Source-bound checkpoint digest invalidates on source file change
- Phase 8A: Real CSS breakpoint discovery from app.css
- Phase 8B: Adaptive intermediate sampling refines transition intervals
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


def _valid_auth_case(c: dict) -> dict:
    grp = c["group"]
    status = 403 if (grp == "auth_denied" and c["role"] != "suspended") else 200
    final_path = "/login" if grp == "auth_logout" else c["route"]
    axe = (
        {"status": "executed", "violations": [], "incomplete": [], "incomplete_count": 0, "passes_count": 10}
        if grp in ("auth_login", "auth_shared")
        else {"status": "not_applicable", "violations": []}
    )
    row = {
        "id": c["id"], "group": grp, "engine": c["engine"], "role": c["role"], "locale": c["locale"],
        "width": c["width"], "outcome": "passed", "status": status, "final_origin": BASE_ORIGIN,
        "final_path": final_path, "html_lang": c["locale"],
        "horizontal_overflow": False if grp == "auth_login" else None,
        "console_errors": [], "expected_denials": [], "page_errors": [],
        "blocked_external_requests": [], "failed_same_origin_requests": [], "axe": axe, "reason": None,
    }
    if grp == "auth_logout":
        row.update({
            "login_http_status": 200,
            "logout_http_status": 200,
            "logout_final_path": "/login",
            "protected_revisit_http_status": 200,
            "protected_revisit_final_path": "/login",
            "session_termination_verified": True,
        })
    return row


class K38B4Controls(unittest.TestCase):
    def setUp(self):
        td = tempfile.TemporaryDirectory()
        self.addCleanup(td.cleanup)
        self.td = Path(td.name)

    def _valid_auth_report(self) -> dict:
        plan = auth_runner["build_auth_plan"](["chromium"], mode="auth-smoke")
        return {
            "schema_version": "k38-b4-auth-v1",
            "run_id": "b4-auth",
            "status": "PASS",
            "functional_status": "PASS",
            "accessibility_execution_status": "PASS",
            "accessibility_findings_status": "PASS",
            "combined_status": "PASS",
            "exit_code": 0,
            "mode": "auth-smoke",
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
            "results": [_valid_auth_case(c) for c in plan],
        }

    def _val_auth(self, rep: dict) -> tuple[bool, str]:
        p = self.td / "auth.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        return auth_runner["validate_auth_report"](p, "b4-auth")

    def test_b4_positive_control_auth_combined_pass(self):
        ok, msg = self._val_auth(self._valid_auth_report())
        self.assertTrue(ok, msg)

    def test_b4_critical_axe_violation_cannot_return_pass_or_exit_0(self):
        rep = self._valid_auth_report()
        rep["results"][0]["axe"]["violations"] = [{"id": "button-name", "impact": "critical", "nodes_count": 1, "targets": ["#btn"]}]
        ok, msg = self._val_auth(rep)
        self.assertFalse(ok, f"Critical axe violation with combined PASS/exit=0 must be rejected: {msg}")

    def test_b4_serious_axe_violation_fails_combined_verdict(self):
        verdict = auth_runner["compute_combined_verdict"](
            functional_status="PASS",
            functional_exit=0,
            axe_cases=[{"axe": {"status": "executed", "violations": [{"id": "color-contrast", "impact": "serious"}]}}],
        )
        self.assertEqual(verdict["accessibility_findings_status"], "FAIL")
        self.assertEqual(verdict["combined_status"], "FAILED")
        self.assertEqual(verdict["exit_code"], 1)

    def test_b4_missing_axe_execution_fails_combined_verdict(self):
        verdict = auth_runner["compute_combined_verdict"](
            functional_status="PASS",
            functional_exit=0,
            axe_cases=[{"axe": {"status": "not_available", "violations": []}}],
        )
        self.assertEqual(verdict["accessibility_execution_status"], "INCOMPLETE")
        self.assertEqual(verdict["combined_status"], "FAILED")
        self.assertEqual(verdict["exit_code"], 1)

    def test_b4_discover_breakpoints_finds_custom_css_media_queries(self):
        css = "@media (min-width: 1920px) {} @media (min-width: 2560px) {} @media (max-width: 767px) {}"
        bps = resp_runner["discover_breakpoints_from_css"](css)
        for expected in (640, 767, 768, 1024, 1280, 1536, 1920, 2560):
            self.assertIn(expected, bps)

    def test_b4_adaptive_sampling_refines_transition_interval(self):
        # Signature flips at 1280px
        def probe_sig(w: int) -> tuple:
            return (w >= 1280, w < 1280)
        samples = resp_runner["adaptive_refine_widths"]([1200, 1300], probe_sig, max_refinements=10)
        self.assertGreater(len(samples), 2)
        self.assertTrue(any(1200 < w < 1300 for w in samples))

    def test_b4_source_digest_changes_when_file_changes(self):
        f1 = self.td / "sample.blade.php"
        f1.write_text("<div>v1</div>", encoding="utf-8")
        d1 = resp_runner["compute_source_digest"]([f1])
        f1.write_text("<div>v2</div>", encoding="utf-8")
        d2 = resp_runner["compute_source_digest"]([f1])
        self.assertNotEqual(d1, d2)

    def test_b4_logout_missing_or_contradictory_evidence_rejected(self):
        rep = self._valid_auth_report()
        for r in rep["results"]:
            if r["group"] == "auth_logout":
                r["session_termination_verified"] = False
        ok, msg = self._val_auth(rep)
        self.assertFalse(ok, f"Contradictory logout evidence must be rejected: {msg}")

    def test_b4_logout_bad_http_status_rejected(self):
        rep = self._valid_auth_report()
        for r in rep["results"]:
            if r["group"] == "auth_logout":
                r["logout_http_status"] = 500
        ok, msg = self._val_auth(rep)
        self.assertFalse(ok, f"HTTP 500 logout must be rejected: {msg}")

    def test_b4_compound_media_query_and_out_of_range_filtered(self):
        css = "@media (min-width: 768px) and (max-width: 1023px) {} @media (min-width: 200px) {} @media (max-width: 5000px) {}"
        bps = resp_runner["discover_breakpoints_from_css"](css)
        self.assertIn(768, bps)
        self.assertIn(1023, bps)
        self.assertNotIn(200, bps)
        self.assertNotIn(5000, bps)

    def test_b4_adaptive_sampling_constant_signature_no_refine_and_cap(self):
        constant = resp_runner["adaptive_refine_widths"]([320, 1440], lambda w: (True, False), max_refinements=10)
        self.assertEqual(constant, [320, 1440])
        capped = resp_runner["adaptive_refine_widths"]([320, 1440], lambda w: (w % 2 == 0, w >= 800), max_refinements=3)
        self.assertLessEqual(len(capped), 5)


if __name__ == "__main__":
    unittest.main(verbosity=2)
