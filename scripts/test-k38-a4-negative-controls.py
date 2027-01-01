"""Permanent K38-A4 independent negative controls (no browser/network/DB required)."""
from __future__ import annotations

import json
import runpy
import tempfile
import unittest
from pathlib import Path

HERE = Path(__file__).resolve().parent
runner = runpy.run_path(str(HERE / "run-k37-browser-matrix.py"))
fixtures = runpy.run_path(str(HERE / "test-k37-browser-runner.py"))
BASE = "http://127.0.0.1:8027"
PLAN = {c["id"]: c for c in runner["build_plan"](["chromium"], mode="full")}


class _Page(fixtures["_FakePage"]):
    def __init__(self, main_text, locale="hi"):
        super().__init__(BASE + "/", status=200, html_lang=locale)
        self._main_text = main_text

    def evaluate(self, script):
        if "document.querySelector('main')" in script:
            return self._main_text
        if "document.body.innerText" in script:
            return self._main_text
        if "fonts.ready" in script:
            return {"loaded_families": ["Plus Jakarta Sans:200 800"], "computed_body_font": "Plus Jakarta Sans", "fonts_ready_awaited": True}
        if "build/assets/" in script:
            return True
        if "styleSheets" in script:
            return True
        if "scrollWidth" in script:
            return False
        if "documentElement.lang" in script:
            return self._html_lang
        return super().evaluate(script)


def _run_public(page, key):
    ctx = fixtures["_FakeContext"](page)
    ctx.request = type("Req", (), {"get": lambda self, url, **kw: type("R", (), {"status": 200, "headers": {}})()})()
    browser = type("B", (), {"new_context": lambda self, **kw: ctx})()
    return runner["_check_case_public"](browser, BASE, PLAN[key], [], 5000)


def _base_report(td):
    engines = list(runner["ALLOWED_ENGINES"])
    plan = runner["build_plan"](engines, mode="full")
    results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed", "blocked_external_requests": []} for c in plan]
    out_j = Path(td) / "r.json"
    rep, _ = runner["finalize_and_write_reports"](out_j, None, "run-a4", "full", BASE, engines, plan, results, [], [], simulated=False)
    return out_j, rep


class K38A4NegativeControls(unittest.TestCase):
    def test_english_main_with_namak_only_must_fail(self):
        res = _run_public(_Page("English only corporate text नमक", locale="hi"), "public:chromium:1440:hi:/")
        self.assertEqual(res["outcome"], "failed")

    def test_english_main_with_om_symbols_only_must_fail(self):
        res = _run_public(_Page("English only corporate text ॐॐॐ", locale="hi"), "public:chromium:1440:hi:/")
        self.assertEqual(res["outcome"], "failed")

    def test_per_case_blocked_external_null_rejected(self):
        with tempfile.TemporaryDirectory() as td:
            out_j, rep = _base_report(td)
            rep["results"][0]["blocked_external_requests"] = None
            out_j.write_text(json.dumps(rep), encoding="utf-8")
            self.assertFalse(runner["validate_written_report"](out_j, "run-a4")[0])

    def test_per_case_blocked_external_object_rejected(self):
        with tempfile.TemporaryDirectory() as td:
            out_j, rep = _base_report(td)
            rep["results"][0]["blocked_external_requests"] = {}
            out_j.write_text(json.dumps(rep), encoding="utf-8")
            self.assertFalse(runner["validate_written_report"](out_j, "run-a4")[0])

    def test_passed_public_case_with_http_500_rejected(self):
        with tempfile.TemporaryDirectory() as td:
            out_j, rep = _base_report(td)
            rep["results"][0]["status"] = 500
            out_j.write_text(json.dumps(rep), encoding="utf-8")
            self.assertFalse(runner["validate_written_report"](out_j, "run-a4")[0])

    def test_passed_public_case_with_nonempty_console_errors_rejected(self):
        with tempfile.TemporaryDirectory() as td:
            out_j, rep = _base_report(td)
            rep["results"][0]["console_errors"] = ["Uncaught TypeError"]
            out_j.write_text(json.dumps(rep), encoding="utf-8")
            self.assertFalse(runner["validate_written_report"](out_j, "run-a4")[0])


if __name__ == "__main__":
    unittest.main(verbosity=2)
