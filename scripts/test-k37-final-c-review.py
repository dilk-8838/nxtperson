"""
Independent regression tests for K37-FINAL-D covering REV-001 through REV-006.
(Created from prompt specification because %USERPROFILE%\\Downloads is sandbox-denied.)
"""
from __future__ import annotations

import json
import runpy
import tempfile
import unittest
from pathlib import Path

runner = runpy.run_path(str(Path(__file__).with_name("run-k37-browser-matrix.py")))


class _FakePage:
    def __init__(self, url="http://127.0.0.1:8012/", status=200, html_lang="en", body_text="NxTPerson Home " * 5, drawer_text="", aria_states=None, fonts_ready=True, loaded_families=None, escape_exc=None):
        self.url = url
        self._status = status
        self._html_lang = html_lang
        self._body_text = body_text
        self._drawer_text = drawer_text
        self._aria_states = aria_states if aria_states is not None else ["false", "true", "false"]
        self._aria_idx = 0
        self._fonts_ready = fonts_ready
        self._loaded_families = loaded_families if loaded_families is not None else ["Plus Jakarta Sans:200 800"]
        self._escape_exc = escape_exc
        self._listeners = {}
        self.keyboard = type("Kb", (), {"press": self._press})()

    def _press(self, key):
        if key == "Escape" and self._escape_exc is not None:
            raise self._escape_exc

    def on(self, event, cb):
        self._listeners.setdefault(event, []).append(cb)

    def remove_listener(self, event, cb):
        if event in self._listeners and cb in self._listeners[event]:
            self._listeners[event].remove(cb)

    def goto(self, target_url, wait_until="domcontentloaded", timeout=20000):
        return type("Resp", (), {"status": self._status, "url": self.url})()

    def wait_for_timeout(self, ms):
        pass

    def locator(self, sel):
        page = self
        class _First:
            def wait_for(self, state, timeout):
                pass
            def count(self):
                return 1
            def click(self):
                pass
            def get_attribute(self, name):
                if name == "aria-expanded":
                    if page._aria_idx < len(page._aria_states):
                        val = page._aria_states[page._aria_idx]
                        page._aria_idx += 1
                        return val
                    return page._aria_states[-1] if page._aria_states else None
                return None
        return type("Loc", (), {"first": _First()})()

    def evaluate(self, script):
        if "document.getElementById('mobile-drawer')" in script:
            return self._drawer_text
        if "documentElement.lang" in script:
            return self._html_lang
        if "scrollWidth" in script:
            return False
        if "fonts.ready" in script:
            return {
                "loaded_families": self._loaded_families,
                "computed_body_font": '"Plus Jakarta Sans", sans-serif',
                "fonts_ready_awaited": self._fonts_ready,
            }
        if "build/assets/" in script:
            return True
        if "styleSheets" in script:
            return True
        if "body.innerText" in script:
            return self._body_text
        return None

    def close(self):
        pass


def _make_browser(page, req_status=302, req_location=None):
    def _get(self, url, **kw):
        headers = {"location": req_location} if req_location else {}
        return type("ReqResp", (), {"status": req_status, "headers": headers})()
    fake_req = type("Req", (), {"get": _get})()
    fake_ctx = type("Ctx", (), {
        "request": fake_req,
        "route": lambda self, pat, h: None,
        "new_page": lambda self: page,
        "close": lambda self: None,
    })()
    return type("Browser", (), {"new_context": lambda self, **kw: fake_ctx})()


class FinalCReviewRegressionTests(unittest.TestCase):
    def test_positive_control_valid_report_and_locale(self):
        case = {"id": "locale-setup:chromium:hi", "group": "locale_setup", "engine": "chromium", "width": 390, "locale": "hi", "route": "/locale/hi"}
        p = _FakePage(url="http://127.0.0.1:8012/about", status=200, html_lang="hi")
        res = runner["_check_case_locale_setup"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "passed")

    def test_rev001_locale_setup_http_500_must_fail(self):
        case = {"id": "locale-setup:chromium:hi", "group": "locale_setup", "engine": "chromium", "width": 390, "locale": "hi", "route": "/locale/hi"}
        p = _FakePage(url="http://127.0.0.1:8012/about", status=500, html_lang="hi")
        res = runner["_check_case_locale_setup"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")

    def test_rev002_english_body_with_hi_drawer_only_must_fail(self):
        case = {"id": "public:chromium:390:hi:/", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "hi", "route": "/"}
        p = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="hi", body_text="NxTPerson English Only Content " * 5, drawer_text="होम संपर्क करें")
        res = runner["_check_case_public"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")

    def test_rev003_escape_exception_must_fail(self):
        case = {"id": "public:chromium:390:hi:/", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "hi", "route": "/"}
        p = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="hi", body_text="नेक्स्टपर्सन प्राइवेट लिमिटेड " * 5, drawer_text="होम", escape_exc=RuntimeError("escape broke"))
        res = runner["_check_case_public"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")

    def test_rev004_missing_aria_expanded_after_escape_must_fail(self):
        case = {"id": "public:chromium:390:hi:/", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "hi", "route": "/"}
        p = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="hi", body_text="नेक्स्टपर्सन प्राइवेट लिमिटेड " * 5, drawer_text="होम", aria_states=["true", None])
        res = runner["_check_case_public"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")

    def test_rev005_fonts_ready_false_must_fail(self):
        case = {"id": "public:chromium:1440:en:/", "group": "public_matrix", "engine": "chromium", "width": 1440, "locale": "en", "route": "/"}
        p = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="en", fonts_ready=False)
        res = runner["_check_case_public"](_make_browser(p), "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")

    def test_rev006_malformed_is_full_coverage_rejected(self):
        engines = list(runner["ALLOWED_ENGINES"])
        plan = runner["build_plan"](engines, mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        with tempfile.TemporaryDirectory() as td:
            p = Path(td) / "bad.json"
            rep, _ = runner["finalize_and_write_reports"](p, None, "rev006", "full", "http://127.0.0.1:8012", engines, plan, results, [], [], simulated=False)
            rep["is_full_coverage"] = "yes"
            p.write_text(json.dumps(rep), encoding="utf-8")
            ok, _msg = runner["validate_written_report"](p, "rev006")
            self.assertFalse(ok)


if __name__ == "__main__":
    unittest.main(verbosity=2)
