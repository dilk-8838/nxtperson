"""Permanent K38-A3 independent negative controls (no browser/network/DB required)."""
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


class _MainControlPage(fixtures["_FakePage"]):
    def __init__(self, main_text, locale="hi", body_text="होम उद्योग सेवाएं संपर्क करें English text "):
        super().__init__(BASE + "/", status=200, html_lang=locale)
        self._main_text = main_text
        self._body_text = body_text

    def evaluate(self, script):
        if "document.querySelector('main')" in script:
            return self._main_text
        if "document.body.innerText" in script:
            return self._body_text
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


class K38A3NegativeControls(unittest.TestCase):
    def test_missing_main_element_with_translated_nav_must_fail(self):
        res = _run_public(_MainControlPage(None, locale="hi"), "public:chromium:1440:hi:/")
        self.assertEqual(res["outcome"], "failed")

    def test_empty_main_element_with_translated_nav_must_fail(self):
        res = _run_public(_MainControlPage("   ", locale="hi"), "public:chromium:1440:hi:/")
        self.assertEqual(res["outcome"], "failed")

    def test_english_main_with_hindi_digits_only_must_fail(self):
        res = _run_public(_MainControlPage("English only content १२३ ४५६", locale="hi"), "public:chromium:1440:hi:/")
        self.assertEqual(res["outcome"], "failed")

    def test_english_main_with_gujarati_digits_only_must_fail(self):
        res = _run_public(
            _MainControlPage("English only content ૧૨૩ ૪૫૬", locale="gu", body_text="મુખ્ય પૃષ્ઠ English text "),
            "public:chromium:1440:gu:/",
        )
        self.assertEqual(res["outcome"], "failed")

    def test_case_level_blocked_external_with_empty_aggregate_must_fail(self):
        engines = list(runner["ALLOWED_ENGINES"])
        plan = runner["build_plan"](engines, mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        results[0]["blocked_external_requests"] = [{"origin": "https://fonts.googleapis.com", "path": "/css2", "resource_type": "stylesheet", "case_id": results[0]["id"]}]
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "mismatch.json"
            runner["finalize_and_write_reports"](out_j, None, "run-blk-mismatch", "full", BASE, engines, plan, results, [], [], simulated=False)
            ok, _msg = runner["validate_written_report"](out_j, "run-blk-mismatch")
            self.assertFalse(ok)


if __name__ == "__main__":
    unittest.main(verbosity=2)
