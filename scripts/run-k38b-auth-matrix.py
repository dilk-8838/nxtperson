#!/usr/bin/env python3
"""
NxTPerson K38-B Authenticated Portal + Local axe-core Browser Matrix Runner.

Reuses tested helpers from scripts/run-k37-browser-matrix.py (no duplicated core).
- Reads temporary per-run credentials exclusively from --credentials-file (never printed,
  never placed in URLs/CLI args, never written into JSON/MD reports).
- Enforces strict loopback origin guard, max_redirects=0 locale switching, separate
  browser contexts per role/case, and zero external CDN injection for axe-core.
"""
from __future__ import annotations

import argparse
import importlib.util
import json
import os
import sys
import uuid
import time
from collections import deque
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Callable, Dict, List, Optional, Tuple
from urllib.parse import urlparse

_K37_PATH = Path(__file__).with_name("run-k37-browser-matrix.py")
_spec = importlib.util.spec_from_file_location("k37_shared", str(_K37_PATH))
assert _spec is not None and _spec.loader is not None
k37 = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(k37)

ACTIVE_ROLE_PORTALS: Dict[str, str] = {
    "farmer": "/farmer/dashboard",
    "distributor": "/distributor/dashboard",
    "supplier": "/supplier/dashboard",
    "fpo": "/fpo/dashboard",
    "buyer": "/buyer/dashboard",
    "admin": "/admin",
}

SHARED_ROUTES = ("/profile", "/notifications", "/enterprise", "/invoices")
DEFAULT_AXE_PATH = Path.home() / "AI-Tools" / "accessibility" / "axe-core" / "node_modules" / "axe-core" / "axe.min.js"


def build_auth_plan(engines: List[str], mode: str = "auth-full") -> List[Dict[str, Any]]:
    if mode not in ("auth-smoke", "auth-targeted", "auth-full"):
        raise ValueError(f"invalid auth mode {mode!r}")
    if not engines:
        raise ValueError("engines must not be empty")

    cases: List[Dict[str, Any]] = []
    for eng in engines:
        if mode == "auth-smoke":
            cases.extend([
                {"id": f"auth:{eng}:390:en:farmer:login_dashboard", "group": "auth_login", "engine": eng, "width": 390, "locale": "en", "role": "farmer", "route": "/farmer/dashboard"},
                {"id": f"auth:{eng}:1440:en:admin:login_dashboard", "group": "auth_login", "engine": eng, "width": 1440, "locale": "en", "role": "admin", "route": "/admin"},
                {"id": f"auth:{eng}:1440:en:farmer:shared_profile", "group": "auth_shared", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/profile"},
                {"id": f"auth:{eng}:1440:en:farmer:logout_terminates", "group": "auth_logout", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/farmer/dashboard"},
                {"id": f"auth:{eng}:1440:en:suspended:login_denied", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "suspended", "route": "/login"},
                {"id": f"auth:{eng}:1440:en:farmer:admin_forbidden", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/admin"},
            ])
        elif mode == "auth-targeted":
            for role, route in ACTIVE_ROLE_PORTALS.items():
                cases.append({"id": f"auth:{eng}:1440:en:{role}:login_dashboard", "group": "auth_login", "engine": eng, "width": 1440, "locale": "en", "role": role, "route": route})
            cases.append({"id": f"auth:{eng}:390:hi:farmer:login_dashboard", "group": "auth_login", "engine": eng, "width": 390, "locale": "hi", "role": "farmer", "route": "/farmer/dashboard"})
            cases.append({"id": f"auth:{eng}:390:gu:farmer:login_dashboard", "group": "auth_login", "engine": eng, "width": 390, "locale": "gu", "role": "farmer", "route": "/farmer/dashboard"})
            cases.append({"id": f"auth:{eng}:1440:en:suspended:login_denied", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "suspended", "route": "/login"})
            cases.append({"id": f"auth:{eng}:1440:en:farmer:admin_forbidden", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/admin"})
        else:
            for width in (390, 1440):
                for loc in ("en", "hi", "gu"):
                    for role, route in ACTIVE_ROLE_PORTALS.items():
                        cases.append({
                            "id": f"auth:{eng}:{width}:{loc}:{role}:login_dashboard",
                            "group": "auth_login",
                            "engine": eng,
                            "width": width,
                            "locale": loc,
                            "role": role,
                            "route": route,
                        })
            for route in SHARED_ROUTES:
                cases.append({"id": f"auth:{eng}:1440:en:farmer:shared:{route}", "group": "auth_shared", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": route})
            cases.append({"id": f"auth:{eng}:1440:en:farmer:logout_terminates", "group": "auth_logout", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/farmer/dashboard"})
            cases.append({"id": f"auth:{eng}:1440:en:suspended:login_denied", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "suspended", "route": "/login"})
            cases.append({"id": f"auth:{eng}:1440:en:farmer:admin_forbidden", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "farmer", "route": "/admin"})
            cases.append({"id": f"auth:{eng}:1440:en:buyer:admin_forbidden", "group": "auth_denied", "engine": eng, "width": 1440, "locale": "en", "role": "buyer", "route": "/admin"})

    ids = [c["id"] for c in cases]
    if len(ids) != len(set(ids)):
        raise RuntimeError("INTERNAL ERROR: duplicate auth case IDs")
    return cases


def load_credentials_safely(cred_path: Path) -> Dict[str, Dict[str, str]]:
    if not cred_path.is_file():
        raise ValueError("credentials file does not exist")
    raw = json.loads(cred_path.read_text(encoding="utf-8"))
    if not isinstance(raw, dict) or not raw:
        raise ValueError("credentials file must be a non-empty JSON object")
    for role_key, entry in raw.items():
        if not isinstance(entry, dict) or not entry.get("email") or not entry.get("password"):
            raise ValueError(f"invalid credential entry for role {role_key!r}")
    return raw


def redact_secrets(text: str, secret_values: List[str]) -> str:
    out = k37.redact_text(str(text))
    for s in secret_values:
        if s and len(s) >= 4:
            out = out.replace(s, "<REDACTED_CREDENTIAL>")
    return out


class _LoginThrottlePacer:
    """Respects POST /login throttle:10,1 without weakening production rate limiting."""

    def __init__(self, max_per_window: int = 9, window_seconds: float = 62.0) -> None:
        self._max = max_per_window
        self._window = window_seconds
        self._timestamps: deque[float] = deque()

    def wait_if_needed(self) -> float:
        now = time.monotonic()
        while self._timestamps and (now - self._timestamps[0]) >= self._window:
            self._timestamps.popleft()
        waited = 0.0
        if len(self._timestamps) >= self._max:
            sleep_for = self._window - (now - self._timestamps[0]) + 0.25
            if sleep_for > 0:
                sys.stderr.write(f"[auth-pacer] Waiting {sleep_for:.1f}s to respect POST /login throttle:10,1...\n")
                time.sleep(sleep_for)
                waited = sleep_for
            now = time.monotonic()
            while self._timestamps and (now - self._timestamps[0]) >= self._window:
                self._timestamps.popleft()
        self._timestamps.append(now)
        return waited


def compute_combined_verdict(
    functional_status: str,
    functional_exit: int,
    axe_cases: List[Dict[str, Any]],
) -> Dict[str, Any]:
    """Single shared verdict computation used by main(), Markdown summary, and validate_auth_report()."""
    if not axe_cases:
        a11y_exec = "INCOMPLETE"
    elif all(isinstance(r.get("axe"), dict) and r["axe"].get("status") == "executed" and isinstance(r["axe"].get("violations"), list) for r in axe_cases):
        a11y_exec = "PASS"
    else:
        a11y_exec = "INCOMPLETE"

    total_violations = sum(
        len(vlist)
        for r in axe_cases
        if isinstance(r.get("axe"), dict) and isinstance((vlist := r["axe"].get("violations")), list)
    )
    crit_or_serious = sum(
        1
        for r in axe_cases
        if isinstance(r.get("axe"), dict) and isinstance(r["axe"].get("violations"), list)
        for v in r["axe"]["violations"]
        if isinstance(v, dict) and str(v.get("impact", "")).lower() in ("critical", "serious")
    )
    incomplete_total = sum(int((r.get("axe") or {}).get("incomplete_count", 0) or 0) for r in axe_cases if isinstance(r.get("axe"), dict))

    if a11y_exec != "PASS":
        a11y_findings = "INCOMPLETE"
    elif crit_or_serious > 0:
        a11y_findings = "FAIL"
    elif total_violations > 0:
        a11y_findings = "FINDINGS"
    else:
        a11y_findings = "PASS"

    if functional_status == "BLOCKED":
        combined = "BLOCKED"
        exit_code = 2
    elif functional_status == "PASS" and a11y_exec == "PASS" and a11y_findings in ("PASS",):
        combined = "PASS"
        exit_code = 0
    elif functional_status == "PASS" and a11y_exec == "PASS" and a11y_findings == "FINDINGS":
        combined = "PASS_WITH_FINDINGS"
        exit_code = 0
    elif functional_status == "FAILED" or a11y_findings == "FAIL" or a11y_exec != "PASS":
        combined = "FAILED"
        exit_code = 1
    else:
        combined = functional_status
        exit_code = functional_exit

    return {
        "functional_status": functional_status,
        "accessibility_execution_status": a11y_exec,
        "accessibility_findings_status": a11y_findings,
        "accessibility_violations_total": total_violations,
        "accessibility_critical_or_serious": crit_or_serious,
        "accessibility_incomplete_total": incomplete_total,
        "combined_status": combined,
        "exit_code": exit_code,
    }


def validate_auth_report(
    path: Path,
    expected_run_id: str,
    forbidden_secrets: Optional[List[str]] = None,
) -> Tuple[bool, str]:
    if not path.is_file():
        return False, f"report missing: {path}"
    raw_text = path.read_text(encoding="utf-8")
    for secret in (forbidden_secrets or []):
        if secret and len(secret) >= 4 and secret in raw_text:
            return False, "credential secret leaked inside report"
    try:
        data = json.loads(raw_text)
    except Exception as exc:
        return False, f"invalid JSON: {exc}"
    if not isinstance(data, dict):
        return False, "report root must be an object"
    if data.get("run_id") != expected_run_id:
        return False, "run_id mismatch"
    if not isinstance(data.get("simulated"), bool):
        return False, "missing boolean simulated flag"
    mode = data.get("mode")
    engines_raw = data.get("engines_requested")
    if mode not in ("auth-smoke", "auth-targeted", "auth-full") or not isinstance(engines_raw, list) or not engines_raw or not all(isinstance(e, str) and e in k37.ALLOWED_ENGINES for e in engines_raw):
        return False, "invalid mode or engines_requested"
    try:
        expected_origin, _ = k37.validate_base_url(str(data.get("base_url") or ""))
        plan = build_auth_plan(engines_raw, mode=mode)
    except Exception as exc:
        return False, f"invalid base_url or plan: {exc}"

    results = data.get("results")
    if not isinstance(results, list) or not results:
        return False, "results must be a non-empty list"
    expected_ids = [c["id"] for c in plan]
    actual_ids = [r.get("id") for r in results if isinstance(r, dict)]
    if len(actual_ids) != len(results) or len(actual_ids) != len(set(actual_ids)) or set(actual_ids) != set(expected_ids):
        return False, "case ID mismatch or duplicate IDs"

    plan_by_id = {c["id"]: c for c in plan}
    blocked_engines = data.get("blocked_engines")
    if not isinstance(blocked_engines, list):
        return False, "invalid blocked_engines"
    if data.get("status") == "PASS" and len(blocked_engines) > 0:
        return False, "non-empty blocked_engines on PASS report"

    if not isinstance(data.get("blocked_external_requests", []), list) or (data.get("status") == "PASS" and len(data.get("blocked_external_requests", [])) > 0):
        return False, "invalid or non-empty blocked_external_requests on PASS report"
    if not isinstance(data.get("has_exec_error", False), bool):
        return False, "non-boolean has_exec_error flag"

    strict = data.get("simulated") is False
    for r in results:
        cid = r["id"]
        exp = plan_by_id[cid]
        if r.get("engine") != exp["engine"] or r.get("group") != exp["group"]:
            return False, f"engine/group mismatch on {cid}"
        outcome = r.get("outcome")
        if outcome not in ("passed", "failed", "blocked", "skipped"):
            return False, f"invalid outcome on {cid}"
        if outcome != "passed":
            continue
        if r.get("reason") is not None:
            return False, f"contradictory reason on passed case {cid}"
        if strict:
            if r.get("role") != exp["role"]:
                return False, f"role mismatch on {cid}: got {r.get('role')!r} expected {exp['role']!r}"
            if type(r.get("width")) is not int or r["width"] != exp["width"]:
                return False, f"width mismatch on {cid}: got {r.get('width')!r} expected {exp['width']!r}"
            if r.get("locale") != exp["locale"]:
                return False, f"locale mismatch on {cid}: got {r.get('locale')!r} expected {exp['locale']!r}"
            if type(r.get("final_origin")) is not str or r["final_origin"] != expected_origin:
                return False, f"final_origin mismatch on {cid}"
            if type(r.get("final_path")) is not str or not r["final_path"]:
                return False, f"missing final_path on {cid}"
            if exp["group"] == "auth_login":
                if type(r.get("status")) is not int or r["status"] != 200:
                    return False, f"expected HTTP 200 on dashboard landing {cid}, got {r.get('status')!r}"
                if r["final_path"] == "/login":
                    return False, f"login page masquerading as authenticated dashboard on {cid}"
                if r["final_path"] != exp["route"]:
                    return False, f"unexpected dashboard path on {cid}: {r['final_path']!r}"
                if r.get("horizontal_overflow") is not False:
                    return False, f"horizontal_overflow must be False on {cid}"
                if type(r.get("html_lang")) is not str or not k37._is_valid_locale_lang(r["html_lang"], exp["locale"]):
                    return False, f"html_lang mismatch on {cid}"
            if exp["group"] == "auth_shared" and (r["final_path"] == "/login" or r["final_path"] != exp["route"] or type(r.get("status")) is not int or r.get("status") != 200):
                return False, f"shared route invalid response on {cid}"
            if exp["group"] in ("auth_login", "auth_shared"):
                axe = r.get("axe")
                if not isinstance(axe, dict) or axe.get("status") != "executed" or not isinstance(axe.get("violations"), list):
                    return False, f"accessibility check not executed or errored on {cid}: {axe.get('status') if isinstance(axe, dict) else type(axe).__name__}"
            if exp["group"] == "auth_logout":
                if r["final_path"] != "/login":
                    return False, f"logout did not redirect protected route to /login on {cid}"
                if data.get("schema_version") == "k38-b4-auth-v1":
                    lo_st = r.get("logout_http_status")
                    rev_st = r.get("protected_revisit_http_status")
                    if type(lo_st) is not int or not (200 <= lo_st < 400):
                        return False, f"invalid logout_http_status on {cid}: {lo_st!r}"
                    if r.get("logout_final_path") == exp["route"] or not isinstance(r.get("logout_final_path"), str) or not r.get("logout_final_path"):
                        return False, f"invalid logout_final_path on {cid}: {r.get('logout_final_path')!r}"
                    if type(rev_st) is not int or rev_st != 200:
                        return False, f"invalid protected_revisit_http_status on {cid}: {rev_st!r}"
                    if r.get("protected_revisit_final_path") != "/login":
                        return False, f"invalid protected_revisit_final_path on {cid}: {r.get('protected_revisit_final_path')!r}"
                    if r.get("session_termination_verified") is not True:
                        return False, f"session_termination_verified must be True on {cid}"
            if exp["group"] == "auth_denied":
                if exp["role"] == "suspended" and (r["final_path"] != "/login" or type(r.get("status")) is not int or r.get("status") not in (200, 302, 403)):
                    return False, f"invalid suspended denial on {cid}"
                if exp["role"] != "suspended" and (type(r.get("status")) is not int or r.get("status") != 403):
                    return False, f"expected 403 on unauthorized role access {cid}, got {r.get('status')!r}"
            for lf in ("console_errors", "page_errors", "blocked_external_requests", "failed_same_origin_requests"):
                if not isinstance(r.get(lf), list) or len(r[lf]) > 0:
                    return False, f"invalid or non-empty {lf} on {cid}"

    planned = len(plan)
    passed = sum(1 for r in results if r["outcome"] == "passed")
    failed = sum(1 for r in results if r["outcome"] == "failed")
    blocked = sum(1 for r in results if r["outcome"] == "blocked")
    skipped = sum(1 for r in results if r["outcome"] == "skipped")
    for k, v in (("planned", planned), ("executed", passed + failed), ("passed", passed), ("failed", failed), ("blocked", blocked), ("skipped", skipped)):
        if type(data.get(k)) is not int or data[k] != v:
            return False, f"count mismatch for {k}"
    exp_status, exp_exit = k37.compute_verdict(planned, passed, failed, blocked, skipped, has_exec_error=data.get("has_exec_error", False))
    if strict:
        axe_cases = [r for r in results if r.get("group") in ("auth_login", "auth_shared")]
        cv = compute_combined_verdict(exp_status, exp_exit, axe_cases)
        if data.get("status") != exp_status:
            return False, "status mismatch"
        if data.get("schema_version") == "k38-b4-auth-v1":
            for req_key in ("combined_status", "accessibility_findings_status", "accessibility_execution_status"):
                if req_key not in data:
                    return False, f"missing required k38-b4 field {req_key}"
        if "combined_status" in data and data["combined_status"] != cv["combined_status"]:
            return False, f"combined_status mismatch: stored={data['combined_status']!r} expected={cv['combined_status']!r}"
        if "accessibility_findings_status" in data and data["accessibility_findings_status"] != cv["accessibility_findings_status"]:
            return False, f"accessibility_findings_status mismatch"
        if "accessibility_execution_status" in data and data["accessibility_execution_status"] != cv["accessibility_execution_status"]:
            return False, f"accessibility_execution_status mismatch"
        if type(data.get("exit_code")) is not int or data["exit_code"] != cv["exit_code"]:
            return False, f"exit_code mismatch: stored={data.get('exit_code')!r} expected={cv['exit_code']}"
    elif data.get("status") != exp_status or type(data.get("exit_code")) is not int or data["exit_code"] != exp_exit:
        return False, "status/exit_code mismatch"
    return True, "ok"


def _run_axe_if_available(page: Any, axe_source: Optional[str]) -> Dict[str, Any]:
    if not axe_source:
        return {"status": "not_available", "violations": [], "incomplete_count": 0, "passes_count": 0}
    try:
        page.add_script_tag(content=axe_source)
        res = page.evaluate("""async () => {
            if (!window.axe) return { status: 'missing_global', violations: [], incomplete_count: 0, passes_count: 0 };
            const r = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] } });
            return {
                status: 'executed',
                violations: r.violations.map(v => ({ id: v.id, impact: v.impact, nodes_count: v.nodes.length, targets: v.nodes.map(n => n.target.join(' ')) })),
                incomplete: r.incomplete.map(v => ({ id: v.id, impact: v.impact, nodes_count: v.nodes.length, targets: v.nodes.slice(0, 10).map(n => n.target.join(' ')) })),
                incomplete_count: r.incomplete.length,
                passes_count: r.passes.length,
                inapplicable_count: r.inapplicable.length,
            };
        }""")
        return res if isinstance(res, dict) else {"status": "invalid_result", "violations": []}
    except Exception as exc:
        return {"status": "error", "error": k37.redact_text(str(exc)), "violations": []}


def _login_and_execute_case(
    browser: Any,
    base_origin: str,
    case: Dict[str, Any],
    creds: Dict[str, Dict[str, str]],
    secret_values: List[str],
    blocked_external: List[str],
    axe_source: Optional[str],
    timeout_ms: int,
) -> Dict[str, Any]:
    ctx = None
    page = None
    console_errors: List[str] = []
    page_errors: List[str] = []
    case_blocked: List[Dict[str, str]] = []
    same_origin_failures: List[Dict[str, Any]] = []
    local_woff2_ok: List[str] = []
    on_console, on_pageerror, on_response = k37._make_case_observers(
        base_origin, console_errors, page_errors, same_origin_failures, local_woff2_ok
    )
    try:
        ctx = browser.new_context(viewport={"width": case["width"], "height": 900}, service_workers="block")
        k37._attach_origin_guard(ctx, base_origin, blocked_external, case_blocked=case_blocked, case_id=case["id"])
        if case["locale"] != "en":
            lresp = k37._request_locale(ctx, base_origin, case["locale"], timeout_ms)
            lerr = k37._validate_locale_setup_origin(lresp, base_origin, case["locale"])
            if lerr:
                return {"id": case["id"], "group": case["group"], "engine": case["engine"], "outcome": "failed", "reason": lerr}

        page = ctx.new_page()
        page.on("console", on_console)
        page.on("pageerror", on_pageerror)
        page.on("response", on_response)

        role_key = case["role"]
        cred = creds[role_key]
        page.goto(f"{base_origin}/login", wait_until="domcontentloaded", timeout=timeout_ms)
        page.fill("input[name='login']", cred["email"])
        page.fill("input[name='password']", cred["password"])
        with page.expect_navigation(wait_until="domcontentloaded", timeout=timeout_ms) as nav_info:
            page.locator("form[action*='login'] button[type='submit'], button[type='submit']").first.click()
        login_resp = nav_info.value

        final_url = page.url or ""
        final_origin = k37._extract_origin(final_url)
        final_path = urlparse(final_url).path.rstrip("/") or "/"
        html_lang = str(page.evaluate("document.documentElement.lang || ''") or "").lower()
        overflow = bool(page.evaluate("document.documentElement.scrollWidth > document.documentElement.clientWidth"))
        status = int(login_resp.status) if login_resp is not None else 0
        reasons: List[str] = []
        axe_result: Dict[str, Any] = {"status": "not_applicable", "violations": []}

        login_http_status = status
        logout_http_status: Optional[int] = None
        logout_final_path: Optional[str] = None
        protected_revisit_http_status: Optional[int] = None
        protected_revisit_final_path: Optional[str] = None
        session_termination_verified = False

        if case["group"] == "auth_denied" and role_key == "suspended":
            body_text = str(page.evaluate("document.body.innerText || ''") or "").lower()
            if final_path != "/login" or "suspended" not in body_text:
                reasons.append(f"suspended login was not rejected clearly (path={final_path!r})")
        elif case["group"] == "auth_denied":
            dresp = page.goto(f"{base_origin}{case['route']}", wait_until="domcontentloaded", timeout=timeout_ms)
            status = dresp.status if dresp else 0
            final_origin = k37._extract_origin(page.url or "")
            final_path = urlparse(page.url or "").path.rstrip("/") or "/"
            if status != 403:
                reasons.append(f"expected HTTP 403 on unauthorized route {case['route']}, got {status}")
        elif case["group"] == "auth_shared":
            sresp = page.goto(f"{base_origin}{case['route']}", wait_until="domcontentloaded", timeout=timeout_ms)
            status = sresp.status if sresp else 0
            final_origin = k37._extract_origin(page.url or "")
            final_path = urlparse(page.url or "").path.rstrip("/") or "/"
            if status != 200 or final_path == "/login":
                reasons.append(f"shared route {case['route']} failed (status={status}, path={final_path})")
            axe_result = _run_axe_if_available(page, axe_source)
            if axe_result.get("status") != "executed":
                reasons.append(f"accessibility check did not execute: {axe_result.get('status')}")
        elif case["group"] == "auth_logout":
            # AUTH-B3-001: Open the visible account dropdown (desktop) or mobile drawer (mobile), never click hidden button.
            if case["width"] >= 768:
                acct = page.locator("details#nav-account-dropdown").first
                if acct.count() == 0:
                    raise RuntimeError("desktop account dropdown details#nav-account-dropdown missing")
                acct.locator("summary").first.click()
                logout_btn = acct.locator("form[action*='logout'] button[type='submit']").first
            else:
                drawer_btn = page.locator("button[aria-controls='mobile-drawer']").first
                if drawer_btn.count() == 0:
                    raise RuntimeError("mobile drawer trigger missing")
                drawer_btn.click()
                logout_btn = page.locator("#mobile-drawer form[action*='logout'] button[type='submit']").first
            logout_btn.wait_for(state="visible", timeout=min(timeout_ms, 8000))
            with page.expect_navigation(wait_until="domcontentloaded", timeout=timeout_ms) as lo_info:
                logout_btn.click()
            lo_resp = lo_info.value
            logout_http_status = int(lo_resp.status) if lo_resp is not None else 0
            logout_final_path = urlparse(page.url or "").path.rstrip("/") or "/"
            if not (200 <= logout_http_status < 400):
                reasons.append(f"unexpected logout HTTP status {logout_http_status}")
            if logout_final_path == case["route"]:
                reasons.append(f"logout remained on protected route {logout_final_path!r}")
            # Wait for bounded font readiness on logout landing page to prevent Firefox NS_BINDING_ABORTED on immediate revisit
            page.evaluate("""async () => {
                if (document.fonts && document.fonts.ready) {
                    let t;
                    await Promise.race([
                        document.fonts.ready.finally(() => clearTimeout(t)),
                        new Promise(r => { t = setTimeout(r, 3000); })
                    ]);
                }
            }""")
            rev_resp = page.goto(f"{base_origin}{case['route']}", wait_until="domcontentloaded", timeout=timeout_ms)
            protected_revisit_http_status = int(rev_resp.status) if rev_resp is not None else 0
            final_origin = k37._extract_origin(page.url or "")
            final_path = urlparse(page.url or "").path.rstrip("/") or "/"
            protected_revisit_final_path = final_path
            status = protected_revisit_http_status
            session_termination_verified = (final_path == "/login")
            if not session_termination_verified:
                reasons.append(f"protected route accessible after logout (path={final_path!r})")
        else:
            if status != 200:
                reasons.append(f"expected HTTP 200 on dashboard landing, got {status}")
            if final_path == "/login" or final_path != case["route"]:
                reasons.append(f"login did not land on expected dashboard {case['route']} (got {final_path!r})")
            if not k37._is_valid_locale_lang(html_lang, case["locale"]):
                reasons.append(f"locale {case['locale']} did not persist after login (lang={html_lang!r})")
            if overflow:
                reasons.append("horizontal overflow detected")
            axe_result = _run_axe_if_available(page, axe_source)
            if axe_result.get("status") != "executed":
                reasons.append(f"accessibility check did not execute: {axe_result.get('status')}")

        expected_denials: List[str] = []
        filtered_console_errors: List[str] = []
        for ce in console_errors:
            if (
                case["group"] == "auth_denied"
                and role_key != "suspended"
                and status == 403
                and final_path == case["route"]
                and len(expected_denials) == 0
                and "403" in ce
                and "Failed to load resource" in ce
            ):
                expected_denials.append(redact_secrets(ce, secret_values))
            else:
                filtered_console_errors.append(ce)
        console_errors = filtered_console_errors

        if final_origin != base_origin:
            reasons.append(f"unexpected final origin {final_origin}")
        if case_blocked:
            reasons.append(f"blocked external requests ({len(case_blocked)})")
        if same_origin_failures:
            reasons.append(f"same-origin asset failures ({len(same_origin_failures)})")
        if console_errors or page_errors:
            reasons.append(f"console/page errors: {redact_secrets((console_errors + page_errors)[0], secret_values)[:120]}")

        return {
            "id": case["id"],
            "group": case["group"],
            "engine": case["engine"],
            "role": role_key,
            "locale": case["locale"],
            "width": case["width"],
            "outcome": "passed" if not reasons else "failed",
            "status": status,
            "login_http_status": login_http_status,
            "logout_http_status": logout_http_status,
            "logout_final_path": logout_final_path,
            "protected_revisit_http_status": protected_revisit_http_status,
            "protected_revisit_final_path": protected_revisit_final_path,
            "session_termination_verified": session_termination_verified if case["group"] == "auth_logout" else None,
            "final_origin": final_origin,
            "final_path": final_path,
            "html_lang": html_lang,
            "horizontal_overflow": overflow if case["group"] == "auth_login" else None,
            "console_errors": [redact_secrets(e, secret_values) for e in console_errors[:10]],
            "expected_denials": expected_denials[:5],
            "page_errors": [redact_secrets(e, secret_values) for e in page_errors[:10]],
            "blocked_external_requests": case_blocked,
            "failed_same_origin_requests": same_origin_failures,
            "axe": axe_result,
            "reason": "; ".join(reasons) if reasons else None,
        }
    except Exception as exc:
        return {"id": case["id"], "group": case["group"], "engine": case["engine"], "outcome": "failed", "reason": redact_secrets(str(exc), secret_values)}
    finally:
        if page is not None:
            try:
                page.remove_listener("console", on_console)
                page.remove_listener("pageerror", on_pageerror)
                page.remove_listener("response", on_response)
                page.close()
            except Exception:
                pass
        if ctx is not None:
            try:
                ctx.close()
            except Exception:
                pass


def main(argv: Optional[List[str]] = None) -> int:
    parser = argparse.ArgumentParser(description="NxTPerson K38-B Authenticated Browser Matrix Runner")
    parser.add_argument("--base-url", required=True)
    parser.add_argument("--credentials-file", required=True)
    parser.add_argument("--engines", default="chromium,firefox,webkit")
    parser.add_argument("--mode", default="auth-smoke", choices=("auth-smoke", "auth-targeted", "auth-full"))
    parser.add_argument("--axe-js", default=str(DEFAULT_AXE_PATH))
    parser.add_argument("--run-id", default=None)
    parser.add_argument("--out", default="k38b-auth-matrix.json")
    parser.add_argument("--md-out", default=None)
    parser.add_argument("--timeout-ms", type=int, default=20000)
    args = parser.parse_args(argv)

    run_id = (args.run_id or f"k38b-auth-{uuid.uuid4().hex[:10]}").strip()
    out_json = Path(args.out)
    out_md = Path(args.md_out) if args.md_out else out_json.with_suffix(".md")
    axe_path = Path(args.axe_js) if args.axe_js else None

    base_origin, _ = k37.validate_base_url(args.base_url)
    engines = k37.parse_engines(args.engines)
    plan = build_auth_plan(engines, mode=args.mode)
    creds = load_credentials_safely(Path(args.credentials_file))
    secret_values = [str(v["password"]) for v in creds.values()]

    try:
        from playwright.sync_api import sync_playwright
    except Exception as exc:
        report = {
            "schema_version": "k38-b4-auth-v1", "run_id": run_id, "status": "BLOCKED",
            "functional_status": "BLOCKED", "accessibility_execution_status": "INCOMPLETE",
            "accessibility_findings_status": "INCOMPLETE", "combined_status": "BLOCKED", "exit_code": 2,
            "mode": args.mode, "simulated": False, "base_url": base_origin, "engines_requested": engines,
            "planned": len(plan), "executed": 0, "passed": 0, "failed": 0, "blocked": len(plan), "skipped": 0,
            "blocked_engines": [{"engine": e, "reason": k37.redact_text(str(exc))} for e in engines],
            "blocked_external_requests": [], "has_exec_error": False,
            "results": [{"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "blocked", "reason": "Playwright unavailable"} for c in plan],
        }
        k37.atomic_write_text(out_json, json.dumps(report, indent=2))
        return 2

    blocked_external: List[str] = []
    axe_source = axe_path.read_text(encoding="utf-8") if (axe_path and axe_path.is_file()) else None
    pacer = _LoginThrottlePacer(max_per_window=9, window_seconds=62.0)

    def _paced_runner(b: Any, o: str, c: Dict[str, Any], be: List[str], t: int) -> Dict[str, Any]:
        pacer.wait_if_needed()
        return _login_and_execute_case(b, o, c, creds, secret_values, be, axe_source, t)

    results, blocked_engines, blocked_external, has_exec_error = k37.run_with_playwright(
        base_origin, engines, plan, sync_playwright, timeout_ms=args.timeout_ms,
        case_runner=_paced_runner,
    )
    by_id = {r["id"]: r for r in results}
    ordered = [by_id.get(c["id"], {"id": c["id"], "group": c["group"], "engine": c["engine"], "outcome": "blocked", "reason": "not executed"}) for c in plan]
    passed = sum(1 for r in ordered if r["outcome"] == "passed")
    failed = sum(1 for r in ordered if r["outcome"] == "failed")
    blocked = sum(1 for r in ordered if r["outcome"] == "blocked")
    skipped = sum(1 for r in ordered if r["outcome"] == "skipped")
    status, exit_code = k37.compute_verdict(len(plan), passed, failed, blocked, skipped, has_exec_error=has_exec_error)

    axe_cases = [r for r in ordered if r.get("group") in ("auth_login", "auth_shared")]
    cv = compute_combined_verdict(status, exit_code, axe_cases)
    exit_code = cv["exit_code"]

    report = {
        "schema_version": "k38-b4-auth-v1",
        "run_id": run_id,
        "status": status,
        "functional_status": cv["functional_status"],
        "accessibility_execution_status": cv["accessibility_execution_status"],
        "accessibility_findings_status": cv["accessibility_findings_status"],
        "accessibility_violations_total": cv["accessibility_violations_total"],
        "accessibility_critical_or_serious": cv["accessibility_critical_or_serious"],
        "accessibility_incomplete_total": cv["accessibility_incomplete_total"],
        "combined_status": cv["combined_status"],
        "exit_code": exit_code,
        "mode": args.mode,
        "simulated": False,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base_url": base_origin,
        "engines_requested": engines,
        "planned": len(plan),
        "executed": passed + failed,
        "passed": passed,
        "failed": failed,
        "blocked": blocked,
        "skipped": skipped,
        "blocked_engines": blocked_engines,
        "blocked_external_requests": sorted(set(blocked_external)),
        "has_exec_error": has_exec_error,
        "results": ordered,
    }
    k37.atomic_write_text(out_json, json.dumps(report, indent=2))
    k37.atomic_write_text(
        out_md,
        f"# K38-B4 Authenticated Matrix ({run_id})\n\n"
        f"- Combined status: `{cv['combined_status']}` (exit `{exit_code}`)\n"
        f"- Functional status: `{cv['functional_status']}` | Passed: `{passed}/{len(plan)}` | Failed: `{failed}` | Blocked: `{blocked}`\n"
        f"- Accessibility execution: `{cv['accessibility_execution_status']}` | Findings: `{cv['accessibility_findings_status']}` | Critical/Serious: `{cv['accessibility_critical_or_serious']}`\n",
    )
    ok, msg = validate_auth_report(out_json, run_id, forbidden_secrets=secret_values)
    if not ok:
        sys.stderr.write(f"AUTH REPORT VALIDATION FAILED: {msg}\n")
        return 1
    return exit_code


if __name__ == "__main__":
    sys.exit(main())
