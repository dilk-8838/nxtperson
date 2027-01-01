#!/usr/bin/env python3
"""
Offline unit & harness tests for scripts/run-k37-browser-matrix.py.
Requires NO Playwright installation and NO network/server access.
All simulated browser results are explicitly labeled simulated=True.
"""
from __future__ import annotations

import importlib.util
import json
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

RUNNER_PATH = Path(__file__).resolve().parent / "run-k37-browser-matrix.py"
spec = importlib.util.spec_from_file_location("k37_runner", str(RUNNER_PATH))
runner = importlib.util.module_from_spec(spec)
assert spec.loader is not None
spec.loader.exec_module(runner)


class _FakeLauncher:
    def __init__(self, fail_msg=None):
        self._fail_msg = fail_msg

    def launch(self, headless=True):
        if self._fail_msg is not None:
            raise RuntimeError(self._fail_msg)
        return _FakeBrowser()


class _FakeBrowser:
    def __init__(self):
        self.closed = False

    def close(self):
        self.closed = True


class _FakePlaywrightCtx:
    def __init__(self, engines_map):
        self._engines_map = engines_map

    def __enter__(self):
        return self

    def __exit__(self, exc_type, exc, tb):
        return False

    def __getattr__(self, name):
        return self._engines_map.get(name, None)


class _FakePage:
    def __init__(self, url, status=200, html_lang="en", console_msgs=None, body_len=200, overflow=False, has_css=True):
        self.url = url
        self._status = status
        self._html_lang = html_lang
        self._console_msgs = console_msgs or []
        self._body_len = body_len
        self._overflow = overflow
        self._has_css = has_css
        self._listeners = {}
        self.closed = False

    def on(self, event, cb):
        self._listeners.setdefault(event, []).append(cb)

    def remove_listener(self, event, cb):
        if event in self._listeners and cb in self._listeners[event]:
            self._listeners[event].remove(cb)

    def goto(self, target_url, wait_until="domcontentloaded", timeout=20000):
        for cb in list(self._listeners.get("console", [])):
            for m in self._console_msgs:
                cb(m)
        return type("Resp", (), {"status": self._status, "url": self.url})()

    def locator(self, sel):
        return type("Loc", (), {"first": type("First", (), {"wait_for": lambda self, state, timeout: None})()})()

    def evaluate(self, script):
        if "documentElement.lang" in script:
            return self._html_lang
        if "scrollWidth" in script:
            return self._overflow
        if "innerText" in script:
            return self._body_len
        if "styleSheets" in script:
            return self._has_css
        return None

    def close(self):
        self.closed = True


class _FakeContext:
    def __init__(self, page):
        self._page = page
        self.closed = False

    def route(self, pattern, handler):
        pass

    def new_page(self):
        return self._page

    def close(self):
        self.closed = True


class K37BrowserRunnerOfflineTests(unittest.TestCase):
    def test_validate_base_url_accepts_exact_loopback(self):
        origin, port = runner.validate_base_url("http://127.0.0.1:8012")
        self.assertEqual(origin, "http://127.0.0.1:8012")
        self.assertEqual(port, 8012)

    def test_validate_base_url_rejects_bad_inputs(self):
        bad = [
            "",
            "https://127.0.0.1:8012",
            "http://localhost:8012",
            "http://user:pass@127.0.0.1:8012",
            "http://127.0.0.1:8012/admin",
            "http://127.0.0.1:8012?x=1",
            "http://127.0.0.1:8012#frag",
            "http://127.0.0.1",
            "http://127.0.0.1:80",
            "http://example.com:8012",
        ]
        for url in bad:
            with self.subTest(url=url):
                with self.assertRaises(ValueError):
                    runner.validate_base_url(url)

    def test_parse_engines_strict(self):
        self.assertEqual(runner.parse_engines("chromium,firefox,webkit"), ["chromium", "firefox", "webkit"])
        for bad in ["", " ", "chromium,,firefox", "chromium,chromium", "edge", "chromium,safari"]:
            with self.subTest(raw=bad):
                with self.assertRaises(ValueError):
                    runner.parse_engines(bad)

    def test_full_plan_counts_and_uniqueness(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        pub = [c for c in plan if c["group"] == "public_matrix"]
        loc = [c for c in plan if c["group"] == "locale_setup"]
        inter = [c for c in plan if c["group"] == "interaction"]
        self.assertEqual(len(pub), 495)
        self.assertEqual(len(loc), 9)
        self.assertEqual(len(inter), 12)
        ids = [c["id"] for c in plan]
        self.assertEqual(len(ids), len(set(ids)))

    def test_smoke_plan_not_full_coverage(self):
        plan = runner.build_plan(["chromium"], mode="smoke")
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "r.json"
            out_m = Path(td) / "r.md"
            results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
            rep, ec = runner.finalize_and_write_reports(
                out_j, out_m, "run-smoke", "smoke", "http://127.0.0.1:8012", ["chromium"], plan, results, [], [], simulated=True
            )
            self.assertEqual(ec, 0)
            self.assertFalse(rep["is_full_coverage"])
            self.assertTrue(rep["simulated"])

    def test_empty_plan_never_pass(self):
        status, ec = runner.compute_verdict(0, 0, 0, 0, 0)
        self.assertEqual(status, "FAILED")
        self.assertEqual(ec, 1)

    def test_all_engines_blocked_returns_exit_2(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        factory = lambda: _FakePlaywrightCtx({
            "chromium": _FakeLauncher("missing chromium"),
            "firefox": _FakeLauncher("missing firefox"),
            "webkit": _FakeLauncher("missing webkit"),
        })
        results, blocked_eng, _, err = runner.run_with_playwright("http://127.0.0.1:8012", ["chromium", "firefox", "webkit"], plan, factory)
        with tempfile.TemporaryDirectory() as td:
            rep, ec = runner.finalize_and_write_reports(
                Path(td) / "r.json", Path(td) / "r.md", "run-all-blocked", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, blocked_eng, [], has_exec_error=err, simulated=True
            )
            self.assertEqual(ec, 2)
            self.assertEqual(rep["status"], "BLOCKED")
            self.assertEqual(rep["blocked"], len(plan))
            self.assertEqual(rep["passed"], 0)

    def test_one_engine_blocked_returns_exit_2(self):
        plan = runner.build_plan(["chromium", "webkit"], mode="smoke")
        factory = lambda: _FakePlaywrightCtx({
            "chromium": _FakeLauncher(),
            "webkit": _FakeLauncher("webkit missing"),
        })
        ok_runner = lambda b, o, c, be, t: {"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"}
        results, blocked_eng, _, err = runner.run_with_playwright(
            "http://127.0.0.1:8012", ["chromium", "webkit"], plan, factory, case_runner=ok_runner
        )
        with tempfile.TemporaryDirectory() as td:
            rep, ec = runner.finalize_and_write_reports(
                Path(td) / "r.json", Path(td) / "r.md", "run-one-blocked", "smoke", "http://127.0.0.1:8012",
                ["chromium", "webkit"], plan, results, blocked_eng, [], has_exec_error=err, simulated=True
            )
            self.assertEqual(ec, 2)
            self.assertEqual(rep["status"], "BLOCKED")
            self.assertGreater(rep["passed"], 0)
            self.assertGreater(rep["blocked"], 0)

    def test_missing_playwright_import_returns_exit_2(self):
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "missing.json"
            with mock.patch.dict(sys.modules, {"playwright.sync_api": None}):
                ec = runner.main(["--base-url", "http://127.0.0.1:8012", "--engines", "chromium", "--mode", "smoke", "--run-id", "run-no-pw", "--out", str(out_j)])
            self.assertEqual(ec, 2)
            data = json.loads(out_j.read_text(encoding="utf-8"))
            self.assertEqual(data["status"], "BLOCKED")
            self.assertEqual(data["run_id"], "run-no-pw")
            self.assertEqual(data["executed"], 0)

    def test_mid_run_timeout_failure_returns_exit_1(self):
        plan = runner.build_plan(["chromium"], mode="smoke")
        factory = lambda: _FakePlaywrightCtx({"chromium": _FakeLauncher()})
        def flaky(b, o, c, be, t):
            if c["route"] == "/about":
                return {"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "failed", "reason": "timeout"}
            return {"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"}
        results, blocked_eng, _, err = runner.run_with_playwright("http://127.0.0.1:8012", ["chromium"], plan, factory, case_runner=flaky)
        with tempfile.TemporaryDirectory() as td:
            rep, ec = runner.finalize_and_write_reports(
                Path(td) / "r.json", Path(td) / "r.md", "run-timeout", "smoke", "http://127.0.0.1:8012",
                ["chromium"], plan, results, blocked_eng, [], has_exec_error=err, simulated=True
            )
            self.assertEqual(ec, 1)
            self.assertEqual(rep["status"], "FAILED")
            self.assertGreater(rep["failed"], 0)

    def test_wrong_final_url_and_wrong_lang_detected(self):
        case = {"id": "public:chromium:390:hi:/about", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "hi", "route": "/about"}
        fake_page = _FakePage(url="http://127.0.0.1:8012/login", status=200, html_lang="en")
        fake_browser = type("B", (), {"new_context": lambda self, **kw: _FakeContext(fake_page)})()
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertIn("unexpected redirect", res["reason"])
        self.assertIn("wrong rendered lang", res["reason"])

    def test_single_console_error_counted_once(self):
        msg = type("Msg", (), {"type": "error", "text": "boom"})()
        case = {"id": "public:chromium:390:en:/", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "en", "route": "/"}
        fake_page = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="en", console_msgs=[msg])
        fake_browser = type("B", (), {"new_context": lambda self, **kw: _FakeContext(fake_page)})()
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertEqual(res["console_error_count"], 1)
        self.assertIn("blocked_external_requests", res)
        self.assertIn("failed_same_origin_requests", res)
        self.assertIn("font_evidence", res)
        self.assertTrue(fake_page.closed)

    def test_origin_guard_records_per_case_external_diagnostics(self):
        handlers = []
        fake_ctx = type("C", (), {"route": lambda self, pat, h: handlers.append(h)})()
        global_blocked = []
        case_blocked = []
        runner._attach_origin_guard(fake_ctx, "http://127.0.0.1:8012", global_blocked, case_blocked=case_blocked, case_id="public:chromium:390:en:/")
        aborted = []
        req = type("R", (), {"url": "https://fonts.googleapis.com/css2?family=Caveat", "resource_type": "stylesheet"})()
        route = type("Rt", (), {"request": req, "continue_": lambda self: None, "abort": lambda self, code: aborted.append(code)})()
        handlers[0](route)
        self.assertEqual(aborted, ["blockedbyclient"])
        self.assertEqual(len(case_blocked), 1)
        self.assertEqual(case_blocked[0]["origin"], "https://fonts.googleapis.com")
        self.assertEqual(case_blocked[0]["resource_type"], "stylesheet")
        self.assertEqual(case_blocked[0]["case_id"], "public:chromium:390:en:/")

    def test_targeted_plan_not_full_coverage(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="targeted")
        pub = [c for c in plan if c["group"] == "public_matrix"]
        loc = [c for c in plan if c["group"] == "locale_setup"]
        inter = [c for c in plan if c["group"] == "interaction"]
        self.assertEqual(len(pub), 36)
        self.assertEqual(len(loc), 9)
        self.assertEqual(len(inter), 12)
        with tempfile.TemporaryDirectory() as td:
            results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
            rep, ec = runner.finalize_and_write_reports(
                Path(td) / "t.json", Path(td) / "t.md", "run-targeted", "targeted", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], [], simulated=True
            )
            self.assertEqual(ec, 0)
            self.assertFalse(rep["is_full_coverage"])
            ok, msg = runner.validate_written_report(Path(td) / "t.json", "run-targeted")
            self.assertTrue(ok, msg)

    def test_locale_setup_uses_context_request_without_throwaway_page(self):
        calls = []
        fake_req = type("Req", (), {"get": lambda self, url, timeout=20000, max_redirects=0: (calls.append(url) or type("R", (), {"status": 302})())})()
        fake_page = _FakePage(url="http://127.0.0.1:8012/about", status=200, html_lang="hi")
        fake_ctx = type("Ctx", (), {
            "request": fake_req,
            "route": lambda self, pat, h: None,
            "new_page": lambda self: fake_page,
            "close": lambda self: None,
        })()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        case = {"id": "locale-setup:firefox:hi", "group": "locale_setup", "engine": "firefox", "width": 390, "locale": "hi", "route": "/locale/hi"}
        res = runner._check_case_locale_setup(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "passed")
        self.assertEqual(calls, ["http://127.0.0.1:8012/locale/hi"])

    def test_public_locale_check_opens_mobile_drawer_below_1280px(self):
        events = []
        class _DrawerPage(_FakePage):
            def __init__(self):
                super().__init__(url="http://127.0.0.1:8012/", status=200, html_lang="hi", body_len=200)
                self.keyboard = type("Kb", (), {"press": lambda self, k: events.append(f"key:{k}")})()
            def locator(self, sel):
                return type("Loc", (), {"first": type("Btn", (), {
                    "wait_for": lambda self, state, timeout: None,
                    "count": lambda self: 1,
                    "click": lambda self: events.append("open_drawer"),
                })()})()
            def wait_for_timeout(self, ms):
                pass
            def evaluate(self, script):
                if "document.getElementById('mobile-drawer')" in script:
                    return "होम संपर्क करें"
                if "document.querySelector('main')" in script:
                    return "हमारी सेवाएँ और उत्पाद देखें। " * 3
                if "document.body.innerText" in script:
                    return "हमारी सेवाएँ और उत्पाद देखें। " * 3  # real Hindi body, marker 'होम' intentionally absent from collapsed body
                if "fonts.ready" in script:
                    return {"loaded_families": ["Plus Jakarta Sans:200 800"], "computed_body_font": "Plus Jakarta Sans", "fonts_ready_awaited": True}
                if "build/assets/" in script:
                    return True
                return super().evaluate(script)
        fake_req = type("Req", (), {"get": lambda self, url, timeout=20000, max_redirects=0: type("R", (), {"status": 302})()})()
        fake_page = _DrawerPage()
        fake_ctx = type("Ctx", (), {
            "request": fake_req,
            "route": lambda self, pat, h: None,
            "new_page": lambda self: fake_page,
            "close": lambda self: None,
        })()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        case = {"id": "public:chromium:390:hi:/", "group": "public_matrix", "engine": "chromium", "width": 390, "locale": "hi", "route": "/"}
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "passed")
        self.assertIn("open_drawer", events)
        self.assertIn("key:Escape", events)

    def test_genuine_firefox_font_error_on_target_page_still_fails(self):
        msg = type("Msg", (), {
            "type": "error",
            "text": '[JavaScript Error: "downloadable font: rejected by sanitizer (font-family: \\"Plus Jakarta Sans\\") status=2152398850"]',
        })()
        case = {"id": "public:firefox:1440:en:/", "group": "public_matrix", "engine": "firefox", "width": 1440, "locale": "en", "route": "/"}
        fake_page = _FakePage(url="http://127.0.0.1:8012/", status=200, html_lang="en", console_msgs=[msg])
        fake_browser = type("B", (), {"new_context": lambda self, **kw: _FakeContext(fake_page)})()
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertEqual(res["console_error_count"], 1)
        self.assertIn("downloadable font", res["console_errors"][0])

    def test_validate_written_report_rejects_wrong_run_id_and_stale(self):
        with tempfile.TemporaryDirectory() as td:
            p = Path(td) / "stale.json"
            p.write_text(json.dumps({"run_id": "old-run", "status": "PASS", "planned": 1, "passed": 1, "failed": 0, "blocked": 0, "skipped": 0, "results": [{"id": "a"}]}), encoding="utf-8")
            ok, msg = runner.validate_written_report(p, "new-run")
            self.assertFalse(ok)
            self.assertIn("run_id mismatch", msg)

    def test_full_successful_simulated_plan_returns_exit_0(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "pass.json"
            out_m = Path(td) / "pass.md"
            rep, ec = runner.finalize_and_write_reports(
                out_j, out_m, "run-full-pass", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], [], simulated=True
            )
            self.assertEqual(ec, 0)
            self.assertEqual(rep["status"], "PASS")
            self.assertFalse(rep["is_full_coverage"])
            ok, msg = runner.validate_written_report(out_j, "run-full-pass")
            self.assertTrue(ok, msg)

    def test_simulated_cannot_claim_full_coverage(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "sim.json"
            rep, _ = runner.finalize_and_write_reports(
                out_j, None, "run-sim-bad", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], [], simulated=True
            )
            rep["is_full_coverage"] = True
            out_j.write_text(json.dumps(rep), encoding="utf-8")
            ok, _msg = runner.validate_written_report(out_j, "run-sim-bad")
            self.assertFalse(ok)

    def test_wrong_engine_in_report_rejected(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        results[0]["engine"] = "webkit"
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "eng.json"
            runner.finalize_and_write_reports(
                out_j, None, "run-eng-bad", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], [], simulated=False
            )
            ok, msg = runner.validate_written_report(out_j, "run-eng-bad")
            self.assertFalse(ok)
            self.assertIn("engine mismatch", msg)

    def test_wrong_group_in_report_rejected(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        results[0]["group"] = "interaction"
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "grp.json"
            runner.finalize_and_write_reports(
                out_j, None, "run-grp-bad", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], [], simulated=False
            )
            ok, msg = runner.validate_written_report(out_j, "run-grp-bad")
            self.assertFalse(ok)
            self.assertIn("group mismatch", msg)

    def test_font_eval_exception_fails(self):
        class _BoomFontPage(_FakePage):
            def evaluate(self, script):
                if "fonts.ready" in script:
                    raise RuntimeError("fonts crashed")
                return super().evaluate(script)
        case = {"id": "public:chromium:1440:en:/", "group": "public_matrix", "engine": "chromium", "width": 1440, "locale": "en", "route": "/"}
        fake_browser = type("B", (), {"new_context": lambda self, **kw: _FakeContext(_BoomFontPage("http://127.0.0.1:8012/", 200, "en"))})()
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertIn("font evidence evaluation failed", res["reason"])

    def test_blocked_external_requests_rejected_on_pass_report(self):
        plan = runner.build_plan(["chromium", "firefox", "webkit"], mode="full")
        results = [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "passed"} for c in plan]
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "ext.json"
            runner.finalize_and_write_reports(
                out_j, None, "run-ext-bad", "full", "http://127.0.0.1:8012",
                ["chromium", "firefox", "webkit"], plan, results, [], ["https://fonts.googleapis.com/css2"], simulated=False
            )
            ok, msg = runner.validate_written_report(out_j, "run-ext-bad")
            self.assertFalse(ok)
            self.assertIn("blocked_external_requests", msg)

    def test_desktop_nav_only_hi_with_english_main_fails(self):
        class _EnglishMainPage(_FakePage):
            def evaluate(self, script):
                if "document.querySelector('main')" in script:
                    return "Three Distinct Industry Solutions. English Only Main Content."
                if "document.body.innerText" in script:
                    return "होम उद्योग सेवाएं संपर्क करें Three Distinct Industry Solutions. English Only Main Content."
                if "fonts.ready" in script:
                    return {"loaded_families": ["Plus Jakarta Sans:200 800"], "computed_body_font": "Plus Jakarta Sans", "fonts_ready_awaited": True}
                if "build/assets/" in script:
                    return True
                return super().evaluate(script)
        case = {"id": "public:chromium:1440:hi:/", "group": "public_matrix", "engine": "chromium", "width": 1440, "locale": "hi", "route": "/"}
        fake_req = type("Req", (), {"get": lambda self, url, timeout=20000, max_redirects=0: type("R", (), {"status": 302})()})()
        fake_ctx = type("Ctx", (), {"request": fake_req, "route": lambda self, pat, h: None, "new_page": lambda self: _EnglishMainPage("http://127.0.0.1:8012/", 200, "hi"), "close": lambda self: None})()
        fake_browser = type("B", (), {"new_context": lambda self, **kw: fake_ctx})()
        res = runner._check_case_public(fake_browser, "http://127.0.0.1:8012", case, [], 5000)
        self.assertEqual(res["outcome"], "failed")
        self.assertIn("missing visible localized Devanagari letters in <main>", res["reason"])

    def test_invalid_cli_returns_exit_1_and_writes_report(self):
        with tempfile.TemporaryDirectory() as td:
            out_j = Path(td) / "bad.json"
            ec = runner.main(["--base-url", "https://example.com", "--engines", "chromium", "--run-id", "run-bad", "--out", str(out_j)])
            self.assertEqual(ec, 1)
            data = json.loads(out_j.read_text(encoding="utf-8"))
            self.assertEqual(data["status"], "FAILED")
            self.assertEqual(data["run_id"], "run-bad")


if __name__ == "__main__":
    unittest.main(verbosity=2)
