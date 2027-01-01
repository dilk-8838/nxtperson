#!/usr/bin/env python3
"""
K38-B2 Independent Negative & Positive Controls.
Reproduces all 8 independently confirmed defects BEFORE editing runners:
- AUTH-REV-001: HTTP 500 on passed dashboard result
- AUTH-REV-002: Role metadata differs from planned role
- AUTH-REV-003: Width metadata changed to 1
- AUTH-REV-004: Locale metadata differs from planned locale
- AUTH-REV-005: Required axe.status="error" on PASS report
- RESP-REV-001: responsive-standard PASS with only 1 width
- RESP-REV-002: responsive-dynamic PASS with 37 asc widths but no desc sweep
- RESP-REV-003: responsive-exhaustive PASS with 4,001 widths for chromium only despite 3 engines requested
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


def _valid_auth_case(c: dict) -> dict:
    grp = c["group"]
    status = 403 if (grp == "auth_denied" and c["role"] != "suspended") else 200
    final_path = "/login" if grp == "auth_logout" else c["route"]
    axe = (
        {"status": "executed", "violations": [], "incomplete_count": 0, "passes_count": 10}
        if grp in ("auth_login", "auth_shared")
        else {"status": "not_applicable", "violations": []}
    )
    return {
        "id": c["id"],
        "group": grp,
        "engine": c["engine"],
        "role": c["role"],
        "locale": c["locale"],
        "width": c["width"],
        "outcome": "passed",
        "status": status,
        "final_origin": BASE_ORIGIN,
        "final_path": final_path,
        "html_lang": c["locale"],
        "horizontal_overflow": False if grp == "auth_login" else None,
        "console_errors": [],
        "page_errors": [],
        "blocked_external_requests": [],
        "failed_same_origin_requests": [],
        "axe": axe,
        "reason": None,
    }


class K38B2IndependentControls(unittest.TestCase):
    def setUp(self):
        td = tempfile.TemporaryDirectory()
        self.addCleanup(td.cleanup)
        self.td = Path(td.name)

    def _valid_auth_report(self, mode: str = "auth-smoke") -> dict:
        plan = auth_runner["build_auth_plan"](["chromium"], mode=mode)
        return {
            "schema_version": "k38-b2-auth-v1",
            "run_id": "b2-auth",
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
            "results": [_valid_auth_case(c) for c in plan],
        }

    def _validate_auth(self, rep: dict) -> tuple[bool, str]:
        p = self.td / "auth.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        return auth_runner["validate_auth_report"](p, "b2-auth")

    def _validate_resp(self, rep: dict) -> tuple[bool, str]:
        p = self.td / "resp.json"
        p.write_text(json.dumps(rep), encoding="utf-8")
        return resp_runner["validate_responsive_report"](p, "b2-resp")

    def test_positive_control_auth_report(self):
        ok, msg = self._validate_auth(self._valid_auth_report())
        self.assertTrue(ok, msg)

    def test_auth_rev_001_http_500_on_dashboard_rejected(self):
        rep = self._valid_auth_report()
        rep["results"][0]["status"] = 500
        ok, msg = self._validate_auth(rep)
        self.assertFalse(ok, f"Expected HTTP 500 dashboard rejection, got ok={ok} msg={msg}")

    def test_auth_rev_002_wrong_role_metadata_rejected(self):
        rep = self._valid_auth_report()
        rep["results"][0]["role"] = "admin"
        ok, msg = self._validate_auth(rep)
        self.assertFalse(ok, f"Expected role mismatch rejection, got ok={ok} msg={msg}")

    def test_auth_rev_003_width_changed_to_1_rejected(self):
        rep = self._valid_auth_report()
        rep["results"][0]["width"] = 1
        ok, msg = self._validate_auth(rep)
        self.assertFalse(ok, f"Expected width mismatch rejection, got ok={ok} msg={msg}")

    def test_auth_rev_004_wrong_locale_metadata_rejected(self):
        rep = self._valid_auth_report()
        rep["results"][0]["locale"] = "gu"
        ok, msg = self._validate_auth(rep)
        self.assertFalse(ok, f"Expected locale mismatch rejection, got ok={ok} msg={msg}")

    def test_auth_rev_005_axe_error_on_pass_rejected(self):
        rep = self._valid_auth_report()
        rep["results"][0]["axe"] = {"status": "error", "violations": [], "error": "axe crashed"}
        ok, msg = self._validate_auth(rep)
        self.assertFalse(ok, f"Expected axe error rejection, got ok={ok} msg={msg}")

    def test_resp_rev_001_standard_with_single_width_rejected(self):
        rep = {
            "schema_version": "k38-b2-resp-v1",
            "run_id": "b2-resp",
            "status": "PASS",
            "exit_code": 0,
            "mode": "responsive-standard",
            "is_exhaustive": False,
            "engines_requested": ["chromium"],
            "routes_requested": ["/"],
            "locales_requested": ["en"],
            "results": [{"engine": "chromium", "route": "/", "locale": "en", "width": 390, "direction": "asc", "outcome": "passed", "defects": []}],
        }
        ok, msg = self._validate_resp(rep)
        self.assertFalse(ok, f"Expected standard 1-width rejection, got ok={ok} msg={msg}")

    def test_resp_rev_002_dynamic_without_desc_sweep_rejected(self):
        std = resp_runner["build_responsive_widths"]("responsive-standard")
        rep = {
            "schema_version": "k38-b2-resp-v1",
            "run_id": "b2-resp",
            "status": "PASS",
            "exit_code": 0,
            "mode": "responsive-dynamic",
            "is_exhaustive": False,
            "engines_requested": ["chromium"],
            "routes_requested": ["/"],
            "locales_requested": ["en"],
            "results": [{"engine": "chromium", "route": "/", "locale": "en", "width": w, "direction": "asc", "outcome": "passed", "defects": []} for w in std],
        }
        ok, msg = self._validate_resp(rep)
        self.assertFalse(ok, f"Expected missing desc sweep rejection, got ok={ok} msg={msg}")

    def test_resp_rev_003_exhaustive_missing_engines_rejected(self):
        rep = {
            "schema_version": "k38-b2-resp-v1",
            "run_id": "b2-resp",
            "status": "PASS",
            "exit_code": 0,
            "mode": "responsive-exhaustive",
            "is_exhaustive": True,
            "engines_requested": ["chromium", "firefox", "webkit"],
            "routes_requested": ["/"],
            "locales_requested": ["en"],
            "results": [{"engine": "chromium", "route": "/", "locale": "en", "width": w, "direction": "asc", "outcome": "passed", "defects": []} for w in range(320, 4321)],
        }
        ok, msg = self._validate_resp(rep)
        self.assertFalse(ok, f"Expected missing engines rejection, got ok={ok} msg={msg}")

    def test_left_side_clipping_detected(self):
        defects = resp_runner["evaluate_layout_defects"]({
            "viewport_width": 390, "doc_scroll_width": 390, "doc_client_width": 390,
            "clipped_elements": [{"selector": "h2", "side": "left", "intentional_scroll_container": False}],
        })
        self.assertTrue(any("clipped_element_left" in d for d in defects))

    def test_jsonl_checkpoint_valid_resume_truncated_tail_and_stale_digest(self):
        cp = self.td / "cp.jsonl"
        digest = resp_runner["build_responsive_plan_digest"]("responsive-exhaustive", ["chromium"], ["/"], ["en"], BASE_ORIGIN)
        resp_runner["_init_jsonl_checkpoint"](cp, digest, "responsive-exhaustive", ["chromium"], ["/"], ["en"])
        row = {"engine": "chromium", "route": "/", "locale": "en", "width": 320, "direction": "asc", "outcome": "passed", "defects": []}
        resp_runner["_append_jsonl_checkpoint"](cp, row)
        resp_runner["_append_jsonl_checkpoint"](cp, row)  # duplicate row must be deduped
        with cp.open("a", encoding="utf-8") as fh:
            fh.write('{"type":"result","data":{"truncat')  # simulated crash tail
        loaded, seen = resp_runner["load_jsonl_checkpoint"](cp, digest)
        self.assertEqual(len(loaded), 1)
        self.assertEqual(len(seen), 1)

        with self.assertRaises(ValueError):
            resp_runner["load_jsonl_checkpoint"](cp, "wrong-digest")

        bad_cp = self.td / "bad.jsonl"
        bad_cp.write_text('{"type":"corrupt"}\n', encoding="utf-8")
        with self.assertRaises(ValueError):
            resp_runner["load_jsonl_checkpoint"](bad_cp, digest)

    def test_positive_control_dynamic_with_asc_and_desc(self):
        std = resp_runner["build_responsive_widths"]("responsive-standard")
        rows = []
        for d in ("asc", "desc"):
            for w in std:
                rows.append({"engine": "chromium", "route": "/", "locale": "en", "width": w, "direction": d, "outcome": "passed", "defects": []})
        rep = {
            "schema_version": "k38-b2-resp-v1",
            "run_id": "b2-resp",
            "status": "PASS",
            "exit_code": 0,
            "mode": "responsive-dynamic",
            "is_exhaustive": False,
            "engines_requested": ["chromium"],
            "routes_requested": ["/"],
            "locales_requested": ["en"],
            "results": rows,
        }
        ok, msg = self._validate_resp(rep)
        self.assertTrue(ok, msg)

    def test_cross_mode_resume_digest_matches_exhaustive(self):
        d_exh = resp_runner["build_responsive_plan_digest"]("responsive-exhaustive", ["chromium"], ["/"], ["en"], BASE_ORIGIN)
        d_res = resp_runner["build_responsive_plan_digest"]("responsive-resume", ["chromium"], ["/"], ["en"], BASE_ORIGIN)
        self.assertEqual(d_exh, d_res)


if __name__ == "__main__":
    unittest.main(verbosity=2)
