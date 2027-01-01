#!/usr/bin/env python3
"""
K38-V Offline Negative & Positive Controls for scripts/run-k37-browser-matrix.py.
Demonstrates strict report validation, diagnostic consistency, and loopback/redirect safety.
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
    if group == "locale_setup":
        return {
            "id": case["id"],
            "group": group,
            "engine": case["engine"],
            "outcome": "passed",
            "status": 200,
            "final_origin": base_origin,
            "final_path": "/about",
            "html_lang": case["locale"],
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
    return {
        "id": case["id"],
        "group": group,
        "engine": case["engine"],
        "outcome": "passed",
        "status": 200,
        "final_origin": base_origin,
        "final_path": case["route"].rstrip("/") or "/",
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


class K38VNegativeControlsTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.path = Path(tmp.name) / "k38v-report.json"
        self.plan = runner["build_plan"](ENGINES, mode="full")
        self.results = [make_valid_case_result(c) for c in self.plan]
        self.report, self.ec = runner["finalize_and_write_reports"](
            self.path, None, "k38v-run", "full", BASE_ORIGIN,
            ENGINES, self.plan, self.results, [], [], simulated=False,
        )

    def _validate(self, rep: dict) -> tuple[bool, str]:
        self.path.write_text(json.dumps(rep), encoding="utf-8")
        return runner["validate_written_report"](self.path, "k38v-run")

    def _first_idx(self, group: str) -> int:
        return next(i for i, r in enumerate(self.report["results"]) if r["group"] == group)

    def test_positive_control_complete_real_shaped_report_passes(self):
        self.assertEqual(self.ec, 0)
        ok, msg = self._validate(self.report)
        self.assertTrue(ok, msg)

    def test_nc01_wrong_final_path_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["results"][self._first_idx("public_matrix")]["final_path"] = "/login"
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc02_wrong_final_origin_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["results"][self._first_idx("public_matrix")]["final_origin"] = "https://evil.example"
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc03_wrong_rendered_lang_rejected(self):
        rep = copy.deepcopy(self.report)
        idx = next(i for i, r in enumerate(rep["results"]) if r["group"] == "public_matrix" and ":hi:" in r["id"])
        rep["results"][idx]["html_lang"] = "en"
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc04_missing_required_evidence_on_real_report_rejected(self):
        for field in ("status", "final_origin", "final_path", "html_lang", "horizontal_overflow", "console_errors", "page_errors", "blocked_external_requests", "failed_same_origin_requests", "font_evidence"):
            with self.subTest(missing_field=field):
                rep = copy.deepcopy(self.report)
                rep["results"][self._first_idx("public_matrix")].pop(field, None)
                ok, _ = self._validate(rep)
                self.assertFalse(ok, f"Expected rejection when {field} is missing")

    def test_nc05_invalid_http_status_rejected(self):
        for bad_status in (500, 404, 199, True, "200"):
            with self.subTest(status=bad_status):
                rep = copy.deepcopy(self.report)
                rep["results"][self._first_idx("public_matrix")]["status"] = bad_status
                ok, _ = self._validate(rep)
                self.assertFalse(ok)

    def test_nc06_nonempty_console_and_page_errors_rejected(self):
        rep1 = copy.deepcopy(self.report)
        rep1["results"][self._first_idx("public_matrix")]["console_errors"] = ["boom"]
        self.assertFalse(self._validate(rep1)[0])

        rep2 = copy.deepcopy(self.report)
        rep2["results"][self._first_idx("public_matrix")]["page_errors"] = ["ReferenceError"]
        self.assertFalse(self._validate(rep2)[0])

    def test_nc07_failed_same_origin_requests_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["results"][self._first_idx("public_matrix")]["failed_same_origin_requests"] = [
            {"url": f"{BASE_ORIGIN}/build/assets/app.css", "status": 404}
        ]
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc08_horizontal_overflow_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["results"][self._first_idx("public_matrix")]["horizontal_overflow"] = True
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc09_failed_or_missing_font_evidence_rejected(self):
        rep1 = copy.deepcopy(self.report)
        rep1["results"][self._first_idx("public_matrix")]["font_evidence"]["fonts_ready_awaited"] = False
        self.assertFalse(self._validate(rep1)[0])

        rep2 = copy.deepcopy(self.report)
        rep2["results"][self._first_idx("public_matrix")]["font_evidence"] = None
        self.assertFalse(self._validate(rep2)[0])

    def test_nc10_contradictory_reason_on_passed_case_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["results"][self._first_idx("public_matrix")]["reason"] = "HTTP status 500"
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc11_wrong_base_url_in_report_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["base_url"] = "https://example.com"
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc12_boolean_count_type_spoof_rejected(self):
        rep = copy.deepcopy(self.report)
        rep["failed"] = False
        ok, _ = self._validate(rep)
        self.assertFalse(ok)

    def test_nc13_locale_setup_font_evidence_not_hardcoded_false(self):
        fake_req = type("Req", (), {"get": lambda self, url, timeout=20000, max_redirects=0: type("R", (), {"status": 302, "url": f"{BASE_ORIGIN}/locale/hi"})()})()
        fake_page = type("P", (), {
            "url": f"{BASE_ORIGIN}/about",
            "on": lambda self, e, cb: None,
            "remove_listener": lambda self, e, cb: None,
            "goto": lambda self, url, wait_until="domcontentloaded", timeout=20000: type("R", (), {"status": 200})(),
            "evaluate": lambda self, s: "hi" if "documentElement.lang" in s else None,
            "close": lambda self: None,
        })()
        fake_ctx = type("C", (), {"request": fake_req, "route": lambda self, pat, h: None, "new_page": lambda self: fake_page, "close": lambda self: None})()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        case = {"id": "locale-setup:chromium:hi", "group": "locale_setup", "engine": "chromium", "width": 390, "locale": "hi", "route": "/locale/hi"}
        res = runner["_check_case_locale_setup"](fake_browser, BASE_ORIGIN, case, [], 5000)
        self.assertEqual(res["outcome"], "passed")
        self.assertIsNone(res["font_evidence"]["fonts_ready_awaited"])
        self.assertEqual(res["font_evidence"]["status"], "not_applicable")
        self.assertEqual(res["final_origin"], BASE_ORIGIN)

    def test_nc14_locale_setup_external_redirect_rejected(self):
        fake_req = type("Req", (), {"get": lambda self, url, timeout=20000, max_redirects=0: type("R", (), {"status": 302, "url": "https://evil.example/redirect"})()})()
        fake_ctx = type("C", (), {"request": fake_req, "route": lambda self, pat, h: None, "new_page": lambda self: None, "close": lambda self: None})()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        case = {"id": "locale-setup:chromium:hi", "group": "locale_setup", "engine": "chromium", "width": 390, "locale": "hi", "route": "/locale/hi"}
        res = runner["_check_case_locale_setup"](fake_browser, BASE_ORIGIN, case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertIn("origin", res["reason"].lower())

    def test_nc15_interaction_emits_consistent_diagnostics(self):
        fake_page = type("P", (), {
            "url": f"{BASE_ORIGIN}/",
            "on": lambda self, e, cb: None,
            "remove_listener": lambda self, e, cb: None,
            "goto": lambda self, url, wait_until="domcontentloaded", timeout=20000: type("R", (), {"status": 200})(),
            "evaluate": lambda self, s: True,
            "close": lambda self: None,
        })()
        fake_ctx = type("C", (), {"route": lambda self, pat, h: None, "new_page": lambda self: fake_page, "close": lambda self: None})()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        case = {"id": "interaction:chromium:reduced-motion-query", "group": "interaction", "engine": "chromium", "width": 390, "locale": "en", "route": "/", "interaction": "reduced-motion-query"}
        res = runner["_check_case_interaction"](fake_browser, BASE_ORIGIN, case, [], 5000)
        self.assertEqual(res["outcome"], "passed")
        for key in ("status", "final_origin", "final_path", "console_errors", "console_error_count", "page_errors", "page_error_count", "blocked_external_requests", "failed_same_origin_requests", "font_evidence"):
            self.assertIn(key, res, f"Missing interaction diagnostic key: {key}")
        self.assertEqual(res["font_evidence"]["status"], "not_applicable")
        self.assertIsNone(res["font_evidence"]["fonts_ready_awaited"])

    def test_nc16_qa_hardened_counts_status_and_extract_origin(self):
        # Missing console_error_count / page_error_count / font_evidence.status on real report
        for key in ("console_error_count", "page_error_count"):
            with self.subTest(missing=key):
                rep = copy.deepcopy(self.report)
                rep["results"][self._first_idx("public_matrix")].pop(key, None)
                ok, msg = self._validate(rep)
                self.assertFalse(ok)
                self.assertIn(key, msg)

        rep_fe = copy.deepcopy(self.report)
        rep_fe["results"][self._first_idx("public_matrix")]["font_evidence"].pop("status", None)
        ok, msg = self._validate(rep_fe)
        self.assertFalse(ok)
        self.assertIn("font_evidence.status", msg)

        # Integer 1 spoof on non-public fonts_ready_awaited must fail strict identity check
        rep_int = copy.deepcopy(self.report)
        rep_int["results"][self._first_idx("locale_setup")]["font_evidence"]["fonts_ready_awaited"] = 1
        ok, msg = self._validate(rep_int)
        self.assertFalse(ok)
        self.assertIn("fonts_ready_awaited", msg)

        # Malformed port in _extract_origin must return "" safely
        self.assertEqual(runner["_extract_origin"]("http://127.0.0.1:99999/foo"), "")
        self.assertIsNotNone(runner["_validate_locale_setup_origin"](type("R", (), {"status": 0, "url": BASE_ORIGIN})(), BASE_ORIGIN, "hi"))


if __name__ == "__main__":
    unittest.main(verbosity=2)
