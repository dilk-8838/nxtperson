#!/usr/bin/env python3
"""
K38-B Independent Negative & Positive Controls for scripts/run-k37-browser-matrix.py.
Reproduces and verifies fixes for REV-B-001, REV-B-002, REV-B-003, REV-B-004,
plus unconditional max_redirects=0 in _request_locale.
"""
from __future__ import annotations

import copy
import json
import runpy
import tempfile
import unittest
from pathlib import Path

RUNNER_PATH = Path(__file__).with_name("run-k37-browser-matrix.py")
runner = runpy.run_path(str(RUNNER_PATH))

BASE_ORIGIN = "http://127.0.0.1:8027"
ENGINES = list(runner["ALLOWED_ENGINES"])
LOCALE_MARKERS = runner["LOCALE_MARKERS"]


def make_valid_case_result(case: dict, base_origin: str = BASE_ORIGIN) -> dict:
    group = case["group"]
    if group == "public_matrix":
        loc = case["locale"]
        return {
            "id": case["id"],
            "group": group,
            "engine": case["engine"],
            "outcome": "passed",
            "status": 200,
            "final_origin": base_origin,
            "final_path": case["route"].rstrip("/") or "/",
            "html_lang": LOCALE_MARKERS[loc][0],
            "horizontal_overflow": False,
            "console_error_count": 0,
            "console_errors": [],
            "page_error_count": 0,
            "page_errors": [],
            "blocked_external_requests": [],
            "failed_same_origin_requests": [],
            "font_evidence": {
                "status": "verified",
                "loaded_families": ["Plus Jakarta Sans:200 800"],
                "computed_body_font": "Plus Jakarta Sans",
                "local_woff2_served": ["/fonts/plus-jakarta-sans-latin-wght-normal.woff2"],
                "fonts_ready_awaited": True,
            },
            "reason": None,
        }
    return {
        "id": case["id"],
        "group": group,
        "engine": case["engine"],
        "outcome": "passed",
        "status": 200,
        "final_origin": base_origin,
        "final_path": "/about" if group == "locale_setup" else (case["route"].rstrip("/") or "/"),
        **({"html_lang": case["locale"]} if group == "locale_setup" else {}),
        "console_error_count": 0,
        "console_errors": [],
        "page_error_count": 0,
        "page_errors": [],
        "blocked_external_requests": [],
        "failed_same_origin_requests": [],
        "font_evidence": {
            "status": "not_applicable",
            "loaded_families": [],
            "computed_body_font": "",
            "local_woff2_served": [],
            "fonts_ready_awaited": None,
        },
        "reason": None,
    }


class K38BNegativeControlsTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.path = Path(tmp.name) / "k38b-report.json"
        self.plan = runner["build_plan"](ENGINES, mode="full")
        self.results = [make_valid_case_result(c) for c in self.plan]
        self.report, self.ec = runner["finalize_and_write_reports"](
            self.path, None, "k38b-run", "full", BASE_ORIGIN,
            ENGINES, self.plan, self.results, [], [], simulated=False,
        )

    def _validate(self, rep: dict) -> tuple[bool, str]:
        self.path.write_text(json.dumps(rep), encoding="utf-8")
        return runner["validate_written_report"](self.path, "k38b-run")

    def _first_idx(self, group: str) -> int:
        return next(i for i, r in enumerate(self.report["results"]) if r["group"] == group)

    def test_positive_control_valid_real_report_passes(self):
        self.assertEqual(self.ec, 0)
        ok, msg = self._validate(self.report)
        self.assertTrue(ok, msg)

    def test_rev_b_001_nonempty_blocked_engines_on_pass_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["blocked_engines"] = [{"engine": "webkit", "reason": "missing binary"}]
        ok, msg = self._validate(rep)
        self.assertFalse(ok, "Expected rejection when blocked_engines is non-empty on PASS report")
        self.assertIn("blocked_engines", msg)

    def test_rev_b_002_bogus_lang_prefix_rejected(self):
        for loc, bad in (("en", "englishwrong"), ("hi", "hindiwrong"), ("gu", "gujaratiwrong")):
            with self.subTest(locale=loc, bad_lang=bad):
                rep = copy.deepcopy(self.report)
                idx = next(i for i, r in enumerate(rep["results"]) if r["group"] == "public_matrix" and f":{loc}:" in r["id"])
                rep["results"][idx]["html_lang"] = bad
                ok, msg = self._validate(rep)
                self.assertFalse(ok, f"Expected rejection for html_lang={bad!r}")
                self.assertIn("html_lang", msg)

    def test_rev_b_002_valid_bcp47_region_tag_accepted(self):
        rep = copy.deepcopy(self.report)
        idx = next(i for i, r in enumerate(rep["results"]) if r["group"] == "public_matrix" and ":en:" in r["id"])
        rep["results"][idx]["html_lang"] = "en-IN"
        ok, msg = self._validate(rep)
        self.assertTrue(ok, msg)

    def test_rev_b_003_empty_public_font_evidence_rejected(self):
        rep1 = copy.deepcopy(self.report)
        rep1["results"][self._first_idx("public_matrix")]["font_evidence"]["loaded_families"] = []
        ok1, msg1 = self._validate(rep1)
        self.assertFalse(ok1, "Expected rejection when loaded_families is empty on public PASS")
        self.assertIn("loaded_families", msg1)

        rep2 = copy.deepcopy(self.report)
        rep2["results"][self._first_idx("public_matrix")]["font_evidence"]["computed_body_font"] = "   "
        ok2, msg2 = self._validate(rep2)
        self.assertFalse(ok2, "Expected rejection when computed_body_font is blank on public PASS")
        self.assertIn("computed_body_font", msg2)

    def test_rev_b_004_invalid_non_public_font_status_rejected(self):
        for group in ("locale_setup", "interaction"):
            with self.subTest(group=group):
                rep = copy.deepcopy(self.report)
                rep["results"][self._first_idx(group)]["font_evidence"]["status"] = "failed"
                ok, msg = self._validate(rep)
                self.assertFalse(ok, f"Expected rejection when {group} font_evidence.status is 'failed'")
                self.assertIn("font_evidence.status", msg)

    def test_request_locale_does_not_drop_max_redirects(self):
        seen_kwargs = {}
        def fake_get(url, timeout=20000, max_redirects=0):
            seen_kwargs["max_redirects"] = max_redirects
            return type("R", (), {"status": 302, "url": url, "headers": {"location": f"{BASE_ORIGIN}/about"}})()
        fake_ctx = type("C", (), {"request": type("Req", (), {"get": staticmethod(fake_get)})()})()
        runner["_request_locale"](fake_ctx, BASE_ORIGIN, "hi", 5000)
        self.assertEqual(seen_kwargs.get("max_redirects"), 0)


if __name__ == "__main__":
    unittest.main(verbosity=2)
