#!/usr/bin/env python3
"""
NxTPerson K37 Multi-Engine Loopback Browser Verification Runner (Repaired).

Key guarantees:
- Strict CLI validation (only chromium, firefox, webkit; no duplicates/unknowns/empty).
- Strict loopback origin validation: exact http://127.0.0.1:<port>, no userinfo/path/query/fragment.
- Stable deduplicated case plan built BEFORE importing Playwright.
- Exits 0 ONLY when nonempty plan is 100% executed and passed with 0 blocked/skipped/failed.
- Exits 1 on invalid CLI input, failed assertions, or runtime execution errors.
- Exits 2 on blocked or incomplete coverage without failures (missing Playwright, missing engine(s)).
- Atomic JSON & Markdown report writes on every exit path (never reports empty plan as PASS).
- Fresh page per case with single console/pageerror listener attachment and redaction.
- Origin-locked route interception: aborts & inventories external requests separately; blocks service workers.
- Verifies final origin, path, <html lang>, locale marker, same-origin built CSS/JS load, and horizontal overflow.
"""
from __future__ import annotations

import argparse
import json
import os
import re
import sys
import tempfile
import uuid
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Callable, Dict, List, Optional, Tuple
from urllib.parse import urljoin, urlparse

ALLOWED_ENGINES = ("chromium", "firefox", "webkit")
VIEWPORTS_FULL = (360, 390, 768, 1024, 1440)
VIEWPORTS_SMOKE = (390, 1440)
LOCALES_FULL = ("en", "hi", "gu")
PUBLIC_ROUTES_FULL = (
    "/",
    "/about",
    "/services/it-technology",
    "/services/agriculture",
    "/services/food-packaging",
    "/products",
    "/partner-network",
    "/contact",
    "/careers",
    "/distributors",
    "/login",
)
PUBLIC_ROUTES_SMOKE = ("/", "/about", "/distributors")

# Expected <html lang> prefix and real translated navbar marker (verified from lang/{loc}/messages.php)
LOCALE_MARKERS: Dict[str, Tuple[str, str]] = {
    "en": ("en", "NxTPerson"),
    "hi": ("hi", "होम"),
    "gu": ("gu", "મુખ્ય પૃષ્ઠ"),
}


def _is_valid_locale_lang(lang_value: str, expected_locale: str) -> bool:
    """Require exact locale code or valid BCP-47 region subtag (rejects 'englishwrong', 'hindiwrong', etc.)."""
    if not isinstance(lang_value, str):
        return False
    val = lang_value.strip().lower()
    expected = expected_locale.strip().lower()
    return bool(re.fullmatch(rf"{re.escape(expected)}(-[a-z]{{2,8}})*", val))

REDACT_PATTERNS = [
    (re.compile(r"[A-Za-z]:[\\/]Users[\\/][^\\/\r\n\"'<>|:*?]+"), "<USER_PATH>"),
    (re.compile(r"(https?://)[^/@\s]+@"), r"\1<REDACTED>@"),
    (re.compile(r"(?i)(APP_KEY|PREVIEW_ADMIN_KEY|API_KEY|AWS_ACCESS_KEY_ID|PASSWORD|SECRET|TOKEN|COOKIE|laravel_session)=([^\s&;]+)"), r"\1=<REDACTED>"),
    (re.compile(r"base64:[A-Za-z0-9+/=]{16,}"), "base64:<REDACTED>"),
]


def redact_text(value: str) -> str:
    out = str(value)
    for pat, repl in REDACT_PATTERNS:
        out = pat.sub(repl, out)
    return out


def _extract_origin(url: str) -> str:
    """Return normalized scheme://host[:port] or empty string for invalid/userinfo URLs."""
    if not isinstance(url, str) or not url.strip():
        return ""
    parsed = urlparse(url.strip())
    if parsed.scheme not in ("http", "https") or not parsed.hostname:
        return ""
    if parsed.username is not None or parsed.password is not None:
        return ""
    try:
        port = parsed.port
    except ValueError:
        return ""
    host = f"[{parsed.hostname}]" if ":" in parsed.hostname else parsed.hostname
    return f"{parsed.scheme}://{host}:{port}" if port else f"{parsed.scheme}://{host}"


def _not_applicable_font_evidence(local_woff2_ok: Optional[List[str]] = None) -> Dict[str, Any]:
    return {
        "status": "not_applicable",
        "loaded_families": [],
        "computed_body_font": "",
        "local_woff2_served": list(local_woff2_ok or []),
        "fonts_ready_awaited": None,
    }


def _make_case_observers(
    base_origin: str,
    console_errors: List[str],
    page_errors: List[str],
    same_origin_failures: List[Dict[str, Any]],
    local_woff2_ok: List[str],
) -> Tuple[Callable[[Any], None], Callable[[Any], None], Callable[[Any], None]]:
    def on_console(msg: Any) -> None:
        if getattr(msg, "type", None) == "error":
            console_errors.append(redact_text(msg.text))

    def on_pageerror(err: Any) -> None:
        page_errors.append(redact_text(str(err)))

    def on_response(resp: Any) -> None:
        if _extract_origin(resp.url) != base_origin:
            return
        rtype = "other"
        try:
            rtype = str(resp.request.resource_type or "other")
        except Exception:
            pass
        rpath = urlparse(resp.url).path
        if resp.status >= 400:
            if any(ext in resp.url for ext in (".css", ".js", ".woff2", ".png", ".webp", ".svg")) or rtype in ("stylesheet", "script", "font", "image"):
                same_origin_failures.append({
                    "url": redact_text(f"{base_origin}{rpath}"),
                    "path": rpath,
                    "resource_type": rtype,
                    "status": int(resp.status),
                })
        elif rpath.endswith(".woff2") and 200 <= resp.status < 300 and rpath not in local_woff2_ok:
            local_woff2_ok.append(rpath)

    return on_console, on_pageerror, on_response


def _validate_locale_setup_origin(lresp: Any, base_origin: str, locale: str) -> Optional[str]:
    if lresp is None or lresp.status < 200 or lresp.status >= 400:
        return f"locale setup /locale/{locale} returned {lresp.status if lresp else 'None'}"
    resp_url = getattr(lresp, "url", None)
    if isinstance(resp_url, str) and resp_url.strip():
        resp_origin = _extract_origin(resp_url)
        if resp_origin != base_origin:
            return f"locale setup /locale/{locale} redirected to unexpected origin {resp_origin!r}"
    if 300 <= lresp.status < 400:
        headers = getattr(lresp, "headers", None)
        if isinstance(headers, dict):
            loc_hdr = next((v for k, v in headers.items() if str(k).lower() == "location"), None)
            if isinstance(loc_hdr, str) and loc_hdr.strip():
                target_origin = _extract_origin(urljoin(base_origin + "/", loc_hdr.strip()))
                if target_origin != base_origin:
                    return f"locale setup /locale/{locale} Location header targets unexpected origin {target_origin!r}"
    return None


def _request_locale(ctx: Any, base_origin: str, locale: str, timeout_ms: int) -> Any:
    """Fetch /locale/{locale} with redirects disabled (max_redirects=0) — no silent fallback."""
    return ctx.request.get(f"{base_origin}/locale/{locale}", timeout=timeout_ms, max_redirects=0)


def validate_base_url(url: str) -> Tuple[str, int]:
    """Require exact http://127.0.0.1:<port> with no userinfo, path, query, or fragment."""
    if not url or not isinstance(url, str):
        raise ValueError("base-url must be a non-empty string")
    parsed = urlparse(url.strip())
    if parsed.scheme != "http":
        raise ValueError(f"base-url must use http:// scheme, got: {parsed.scheme!r}")
    if parsed.username is not None or parsed.password is not None:
        raise ValueError("base-url must not contain userinfo (username/password)")
    if parsed.hostname != "127.0.0.1":
        raise ValueError(f"base-url host must be exact 127.0.0.1, got: {parsed.hostname!r}")
    if parsed.port is None or not (1024 <= parsed.port <= 65535):
        raise ValueError(f"base-url must include an explicit unprivileged port (1024-65535), got: {parsed.port!r}")
    if parsed.path not in ("", "/"):
        raise ValueError(f"base-url must not contain a path, got: {parsed.path!r}")
    if parsed.params or parsed.query or parsed.fragment:
        raise ValueError("base-url must not contain params, query, or fragment components")
    return f"http://127.0.0.1:{parsed.port}", parsed.port


def parse_engines(raw: str) -> List[str]:
    """Allow only chromium, firefox, webkit. Reject empty, malformed, duplicate, or unknown."""
    if raw is None or not str(raw).strip():
        raise ValueError("engines selection must not be empty")
    parts = [p.strip().lower() for p in str(raw).split(",")]
    if any(p == "" for p in parts):
        raise ValueError(f"malformed engines list (empty item): {raw!r}")
    seen = set()
    engines: List[str] = []
    for eng in parts:
        if eng not in ALLOWED_ENGINES:
            raise ValueError(f"unknown engine {eng!r}; allowed: {', '.join(ALLOWED_ENGINES)}")
        if eng in seen:
            raise ValueError(f"duplicate engine selection: {eng!r}")
        seen.add(eng)
        engines.append(eng)
    return engines


def build_plan(
    engines: List[str],
    mode: str = "full",
    include_interactions: bool = True,
) -> List[Dict[str, Any]]:
    """Build a stable, deduplicated list of unique test cases before importing Playwright."""
    if mode not in ("full", "smoke", "targeted", "interactions"):
        raise ValueError(f"invalid mode {mode!r}; allowed: full, smoke, targeted, interactions")
    if not engines:
        raise ValueError("cannot build plan with zero engines")

    cases: List[Dict[str, Any]] = []
    if mode == "full":
        viewports = VIEWPORTS_FULL
        locales = LOCALES_FULL
        routes = PUBLIC_ROUTES_FULL
    elif mode == "targeted":
        # Representative cross-engine subset for reproducing K37-FINAL-C locale & Firefox font cases
        viewports = (390, 1440)
        locales = LOCALES_FULL
        routes = ("/", "/about")
    elif mode == "interactions":
        viewports = ()
        locales = ()
        routes = ()
    else:
        viewports = VIEWPORTS_SMOKE
        locales = ("en",)
        routes = PUBLIC_ROUTES_SMOKE

    for eng in engines:
        # Group 1: Public page matrix (full = 3 * 5 * 3 * 11 = 495 cases)
        for width in viewports:
            for loc in locales:
                for route in routes:
                    cases.append({
                        "id": f"public:{eng}:{width}:{loc}:{route}",
                        "group": "public_matrix",
                        "engine": eng,
                        "width": width,
                        "locale": loc,
                        "route": route,
                    })
        # Group 2: Locale setup persistence checks (separate from page visits)
        locale_list = LOCALES_FULL if mode in ("full", "targeted") else (() if mode == "interactions" else ("en",))
        for loc in locale_list:
            cases.append({
                "id": f"locale-setup:{eng}:{loc}",
                "group": "locale_setup",
                "engine": eng,
                "width": 390,
                "locale": loc,
                "route": f"/locale/{loc}",
            })
        # Group 3: Interactive & motion checks
        if include_interactions:
            for name in (
                "mobile-menu-escape-focus",
                "about-rail-tap-vs-drag",
                "reduced-motion-query",
                "contact-form-invalid-submit",
            ):
                cases.append({
                    "id": f"interaction:{eng}:{name}",
                    "group": "interaction",
                    "engine": eng,
                    "width": 390,
                    "locale": "en",
                    "route": "/about" if "about" in name else ("/contact" if "contact" in name else "/"),
                    "interaction": name,
                })

    ids = [c["id"] for c in cases]
    if len(ids) != len(set(ids)):
        raise RuntimeError("INTERNAL ERROR: duplicate case IDs in generated plan")
    return cases


def compute_verdict(
    planned: int,
    passed: int,
    failed: int,
    blocked: int,
    skipped: int,
    has_exec_error: bool = False,
) -> Tuple[str, int]:
    """
    Exact exit code policy:
      0 -> PASS only when planned > 0, passed == planned, failed == 0, blocked == 0, skipped == 0.
      1 -> FAIL when any assertion failed or runtime execution error occurred or count mismatch.
      2 -> BLOCKED when no failures occurred, planned > 0, and blocked/incomplete > 0.
    """
    if planned <= 0:
        return "FAILED", 1
    if passed + failed + blocked + skipped != planned:
        return "FAILED", 1
    if failed > 0 or has_exec_error:
        return "FAILED", 1
    if blocked > 0 or skipped > 0:
        return "BLOCKED", 2
    if passed == planned:
        return "PASS", 0
    return "BLOCKED", 2


def atomic_write_text(path: Path, content: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    fd, tmp_name = tempfile.mkstemp(dir=str(path.parent), prefix=".tmp_", suffix=path.suffix)
    try:
        with os.fdopen(fd, "w", encoding="utf-8", newline="\n") as fh:
            fh.write(content)
            fh.flush()
            os.fsync(fh.fileno())
        os.replace(tmp_name, str(path))
    except Exception:
        if os.path.exists(tmp_name):
            try:
                os.unlink(tmp_name)
            except OSError:
                pass
        raise


def render_markdown_summary(report: Dict[str, Any]) -> str:
    lines = [
        f"# NxTPerson K37 Browser Matrix Report (`{report['run_id']}`)",
        "",
        f"- **Status:** `{report['status']}`",
        f"- **Exit Code:** `{report['exit_code']}`",
        f"- **Mode:** `{report['mode']}` (full coverage: `{report['is_full_coverage']}`)",
        f"- **Simulated:** `{report.get('simulated', False)}`",
        f"- **Generated At:** `{report['generated_at']}`",
        f"- **Engines Requested:** `{', '.join(report['engines_requested'])}`",
        f"- **Base URL:** `{report['base_url']}`",
        "",
        "## Totals",
        "",
        f"| Metric | Count |",
        f"| :--- | ---: |",
        f"| Planned | {report['planned']} |",
        f"| Executed | {report['executed']} |",
        f"| Passed | {report['passed']} |",
        f"| Failed | {report['failed']} |",
        f"| Blocked | {report['blocked']} |",
        f"| Skipped | {report['skipped']} |",
        f"| Blocked External Requests | {len(report.get('blocked_external_requests', []))} |",
        "",
    ]
    if report.get("reason"):
        lines.extend(["## Reason / Blocker", "", redact_text(report["reason"]), ""])
    if report.get("blocked_engines"):
        lines.extend(["## Blocked Engines", ""])
        for be in report["blocked_engines"]:
            lines.append(f"- `{be['engine']}`: {redact_text(be['reason'])}")
        lines.append("")
    failed_cases = [r for r in report.get("results", []) if r.get("outcome") == "failed"]
    if failed_cases:
        lines.extend(["## Failed Cases (First 30)", ""])
        for r in failed_cases[:30]:
            lines.append(f"- `{r['id']}` — {redact_text(r.get('reason', 'assertion failed'))}")
        lines.append("")
    lines.extend([
        "## Limits",
        "",
        "- Emulated viewports are not physical-device or screen-reader proof.",
        "- Third-party external assets aborted by the loopback guard are inventoried separately and NOT treated as verified.",
        "",
    ])
    return "\n".join(lines)


def finalize_and_write_reports(
    out_json: Path,
    out_md: Optional[Path],
    run_id: str,
    mode: str,
    base_url: str,
    engines: List[str],
    plan: List[Dict[str, Any]],
    results: List[Dict[str, Any]],
    blocked_engines: List[Dict[str, str]],
    blocked_external: List[str],
    reason: Optional[str] = None,
    has_exec_error: bool = False,
    simulated: bool = False,
) -> Tuple[Dict[str, Any], int]:
    # Deduplicate by case id defensively without double counting
    by_id: Dict[str, Dict[str, Any]] = {}
    for r in results:
        if r["id"] not in by_id:
            by_id[r["id"]] = r

    # Fill any unexecuted plan cases as blocked (or skipped if aborted after failure)
    for c in plan:
        if c["id"] not in by_id:
            by_id[c["id"]] = {
                "id": c["id"],
                "group": c["group"],
                "engine": c["engine"],
                "outcome": "blocked",
                "reason": reason or "Not executed",
            }

    ordered = [by_id[c["id"]] for c in plan]
    planned = len(plan)
    passed = sum(1 for r in ordered if r["outcome"] == "passed")
    failed = sum(1 for r in ordered if r["outcome"] == "failed")
    blocked = sum(1 for r in ordered if r["outcome"] == "blocked")
    skipped = sum(1 for r in ordered if r["outcome"] == "skipped")
    executed = passed + failed

    status, exit_code = compute_verdict(planned, passed, failed, blocked, skipped, has_exec_error=has_exec_error)
    is_full = (
        status == "PASS"
        and (not simulated)
        and mode == "full"
        and set(engines) == set(ALLOWED_ENGINES)
        and planned >= len(ALLOWED_ENGINES) * len(VIEWPORTS_FULL) * len(LOCALES_FULL) * len(PUBLIC_ROUTES_FULL)
    )

    report: Dict[str, Any] = {
        "schema_version": "k37-repair-v1",
        "run_id": run_id,
        "status": status,
        "exit_code": exit_code,
        "mode": mode,
        "is_full_coverage": is_full,
        "simulated": simulated,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base_url": base_url,
        "engines_requested": engines,
        "planned": planned,
        "executed": executed,
        "passed": passed,
        "failed": failed,
        "blocked": blocked,
        "skipped": skipped,
        "blocked_engines": blocked_engines,
        "blocked_external_requests": sorted(set(blocked_external)),
        "has_exec_error": bool(has_exec_error),
        "reason": redact_text(reason) if reason else None,
        "results": ordered,
    }

    atomic_write_text(out_json, json.dumps(report, indent=2))
    if out_md is not None:
        atomic_write_text(out_md, render_markdown_summary(report))
    return report, exit_code


def validate_written_report(path: Path, expected_run_id: str) -> Tuple[bool, str]:
    if not path.is_file():
        return False, f"report missing: {path}"
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except Exception as exc:
        return False, f"invalid JSON: {exc}"
    if not isinstance(data, dict):
        return False, "report root must be a JSON object"
    if data.get("run_id") != expected_run_id:
        return False, f"run_id mismatch: expected {expected_run_id!r}, got {data.get('run_id')!r}"
    if not isinstance(data.get("simulated"), bool):
        return False, "missing or non-boolean simulated flag"
    if not isinstance(data.get("is_full_coverage"), bool):
        return False, "missing or non-boolean is_full_coverage flag"

    mode = data.get("mode")
    engines_raw = data.get("engines_requested")
    if mode not in ("full", "smoke", "targeted", "interactions") or not isinstance(engines_raw, list) or not engines_raw or not all(isinstance(e, str) and e in ALLOWED_ENGINES for e in engines_raw):
        return False, "invalid mode or engines_requested"
    try:
        engines = parse_engines(",".join(str(e) for e in engines_raw))
        expected_plan = build_plan(engines, mode=mode, include_interactions=True)
    except Exception as exc:
        return False, f"cannot reconstruct expected plan: {exc}"

    results = data.get("results")
    if not isinstance(results, list) or len(results) == 0:
        return False, "results must be a non-empty list"

    expected_ids = [c["id"] for c in expected_plan]
    actual_ids = [r.get("id") for r in results if isinstance(r, dict)]
    if len(actual_ids) != len(results):
        return False, "non-object entry in results"
    if len(actual_ids) != len(set(actual_ids)):
        return False, "duplicate case IDs in report"
    if set(actual_ids) != set(expected_ids):
        missing = sorted(set(expected_ids) - set(actual_ids))
        extra = sorted(set(actual_ids) - set(expected_ids))
        return False, f"case ID set mismatch (missing={len(missing)}, extra={len(extra)})"

    allowed_outcomes = {"passed", "failed", "blocked", "skipped"}
    plan_by_id = {c["id"]: c for c in expected_plan}
    for r in results:
        if r.get("outcome") not in allowed_outcomes:
            return False, f"invalid outcome {r.get('outcome')!r} for case {r.get('id')!r}"
        expected_case = plan_by_id[r["id"]]
        if r.get("engine") != expected_case["engine"]:
            return False, f"engine mismatch for {r['id']}: stored={r.get('engine')!r} expected={expected_case['engine']!r}"
        if r.get("group") != expected_case["group"]:
            return False, f"group mismatch for {r['id']}: stored={r.get('group')!r} expected={expected_case['group']!r}"

    recalc_planned = len(expected_ids)
    recalc_passed = sum(1 for r in results if r["outcome"] == "passed")
    recalc_failed = sum(1 for r in results if r["outcome"] == "failed")
    recalc_blocked = sum(1 for r in results if r["outcome"] == "blocked")
    recalc_skipped = sum(1 for r in results if r["outcome"] == "skipped")
    recalc_executed = recalc_passed + recalc_failed

    for key, expected_val in (
        ("planned", recalc_planned),
        ("executed", recalc_executed),
        ("passed", recalc_passed),
        ("failed", recalc_failed),
        ("blocked", recalc_blocked),
        ("skipped", recalc_skipped),
    ):
        stored = data.get(key)
        if type(stored) is not int or stored != expected_val:
            return False, f"count mismatch for {key}: stored={stored!r} expected={expected_val}"

    has_exec_err = data.get("has_exec_error", False)
    if not isinstance(has_exec_err, bool):
        return False, "non-boolean has_exec_error flag"
    expected_status, expected_exit = compute_verdict(
        recalc_planned, recalc_passed, recalc_failed, recalc_blocked, recalc_skipped, has_exec_error=has_exec_err
    )
    expected_is_full = (
        expected_status == "PASS"
        and data.get("simulated") is False
        and mode == "full"
        and set(engines) == set(ALLOWED_ENGINES)
        and recalc_planned >= len(ALLOWED_ENGINES) * len(VIEWPORTS_FULL) * len(LOCALES_FULL) * len(PUBLIC_ROUTES_FULL)
    )
    if data.get("is_full_coverage") is not expected_is_full:
        return False, f"is_full_coverage mismatch: stored={data.get('is_full_coverage')!r} expected={expected_is_full!r}"
    if data.get("status") != expected_status:
        return False, f"status mismatch: stored={data.get('status')!r} expected={expected_status!r}"
    if type(data.get("exit_code")) is not int or data.get("exit_code") != expected_exit:
        return False, f"exit_code mismatch: stored={data.get('exit_code')!r} expected={expected_exit}"
    if data.get("status") == "PASS" and (recalc_planned <= 0 or recalc_passed != recalc_planned):
        return False, "invalid PASS status on incomplete/empty plan"
    try:
        expected_base_origin, _port = validate_base_url(str(data.get("base_url") or ""))
    except Exception as exc:
        return False, f"invalid base_url in report: {exc}"
    blocked_engines = data.get("blocked_engines")
    if not isinstance(blocked_engines, list):
        return False, "invalid blocked_engines type"
    if data.get("status") == "PASS" and len(blocked_engines) > 0:
        return False, "contradictory non-empty blocked_engines on PASS report"

    blocked_ext = data.get("blocked_external_requests")
    if not isinstance(blocked_ext, list) or not all(isinstance(x, str) for x in blocked_ext):
        return False, "missing or non-list blocked_external_requests"
    strict_required = data.get("simulated") is False
    any_case_blocked = False
    for r in results:
        cid = r["id"]
        if "blocked_external_requests" in r:
            if not isinstance(r["blocked_external_requests"], list):
                return False, f"invalid blocked_external_requests type on {cid}: {type(r['blocked_external_requests']).__name__}"
            if len(r["blocked_external_requests"]) > 0:
                any_case_blocked = True
        elif strict_required and r["outcome"] == "passed":
            return False, f"missing blocked_external_requests on passed case {cid}"

        if r["outcome"] != "passed":
            continue

        expected_case = plan_by_id[cid]
        group = expected_case["group"]
        if strict_required and r.get("reason") is not None:
            return False, f"contradictory non-null reason on passed case {cid}: {r.get('reason')!r}"
        if "reason" in r and r["reason"] is not None:
            return False, f"contradictory non-null reason on passed case {cid}: {r.get('reason')!r}"

        for list_field in ("console_errors", "page_errors", "failed_same_origin_requests"):
            if list_field in r:
                if not isinstance(r[list_field], list) or len(r[list_field]) > 0:
                    return False, f"non-empty or invalid {list_field} on passed case {cid}"
            elif strict_required:
                return False, f"missing {list_field} on passed case {cid}"

        for count_field in ("console_error_count", "page_error_count"):
            if count_field in r:
                if type(r[count_field]) is not int or r[count_field] != 0:
                    return False, f"invalid {count_field}={r[count_field]!r} on passed case {cid}"
            elif strict_required:
                return False, f"missing {count_field} on passed case {cid}"

        if "status" in r:
            if type(r["status"]) is not int or not (200 <= r["status"] < 400):
                return False, f"invalid HTTP status {r['status']!r} on passed case {cid}"
        elif strict_required:
            return False, f"missing status on passed case {cid}"

        if "final_origin" in r:
            if type(r["final_origin"]) is not str or r["final_origin"] != expected_base_origin:
                return False, f"final_origin mismatch on passed case {cid}: got {r['final_origin']!r} expected {expected_base_origin!r}"
        elif strict_required:
            return False, f"missing final_origin on passed case {cid}"

        expected_final_path = "/about" if group == "locale_setup" else (expected_case["route"].rstrip("/") or "/")
        if "final_path" in r:
            if type(r["final_path"]) is not str or r["final_path"] != expected_final_path:
                return False, f"final_path mismatch on passed case {cid}: got {r['final_path']!r} expected {expected_final_path!r}"
        elif strict_required:
            return False, f"missing final_path on passed case {cid}"

        if group in ("public_matrix", "locale_setup"):
            expected_lang_prefix = LOCALE_MARKERS[expected_case["locale"]][0]
            if "html_lang" in r:
                if type(r["html_lang"]) is not str or not _is_valid_locale_lang(r["html_lang"], expected_lang_prefix):
                    return False, f"html_lang mismatch on passed case {cid}: got {r['html_lang']!r} expected BCP-47 {expected_lang_prefix!r}"
            elif strict_required:
                return False, f"missing html_lang on passed case {cid}"

        if group == "public_matrix":
            if "horizontal_overflow" in r:
                if r["horizontal_overflow"] is not False:
                    return False, f"horizontal_overflow not False on passed case {cid}"
            elif strict_required:
                return False, f"missing horizontal_overflow on passed case {cid}"
        elif "horizontal_overflow" in r and r["horizontal_overflow"] is not None:
            return False, f"unexpected horizontal_overflow={r['horizontal_overflow']!r} on non-public case {cid}"

        if "font_evidence" in r:
            fe = r["font_evidence"]
            if not isinstance(fe, dict):
                return False, f"invalid font_evidence type on passed case {cid}"
            if not isinstance(fe.get("loaded_families"), list) or not isinstance(fe.get("local_woff2_served"), list) or not isinstance(fe.get("computed_body_font"), str):
                return False, f"incomplete font_evidence structure on passed case {cid}"
            if group == "public_matrix":
                if fe.get("fonts_ready_awaited") is not True:
                    return False, f"fonts_ready_awaited must be True on passed public case {cid}"
                if "status" in fe:
                    if fe["status"] != "verified":
                        return False, f"font_evidence.status must be 'verified' on passed public case {cid}"
                elif strict_required:
                    return False, f"missing font_evidence.status on passed public case {cid}"
                if strict_required:
                    if len(fe["loaded_families"]) == 0:
                        return False, f"empty loaded_families on passed public case {cid}"
                    if not fe["computed_body_font"].strip():
                        return False, f"empty computed_body_font on passed public case {cid}"
            else:
                if "status" in fe:
                    if fe["status"] != "not_applicable":
                        return False, f"font_evidence.status must be 'not_applicable' on non-public case {cid} (got {fe['status']!r})"
                elif strict_required:
                    return False, f"missing font_evidence.status on non-public case {cid}"
                if fe.get("fonts_ready_awaited") is not None:
                    return False, f"invalid fonts_ready_awaited={fe.get('fonts_ready_awaited')!r} on non-public case {cid} (expected None)"
        elif strict_required:
            return False, f"missing font_evidence on passed case {cid}"
    if data.get("status") == "PASS" and (len(blocked_ext) > 0 or any_case_blocked):
        return False, "unexpected blocked_external_requests (aggregate or per-case) on PASS report"
    if any_case_blocked and len(blocked_ext) == 0:
        return False, "inconsistent blocked_external_requests: per-case non-empty while aggregate is empty"
    return True, "ok"


def _attach_origin_guard(
    context: Any,
    base_origin: str,
    blocked_external: List[str],
    case_blocked: Optional[List[Dict[str, str]]] = None,
    case_id: str = "",
) -> None:
    def _handle(route: Any) -> None:
        req_url = route.request.url
        req_type = str(getattr(route.request, "resource_type", "other") or "other")
        if req_url.startswith("data:") or req_url.startswith("blob:") or req_url.startswith("about:"):
            route.continue_()
            return
        parsed = urlparse(req_url)
        req_origin = _extract_origin(req_url)
        if req_origin == base_origin and req_origin != "":
            route.continue_()
        else:
            safe_origin = req_origin or (f"{parsed.scheme}://invalid" if parsed.scheme else "invalid")
            safe_path = redact_text(parsed.path or "/")[:80]
            summary = f"{safe_origin}{safe_path}"
            blocked_external.append(summary)
            if case_blocked is not None:
                entry = {
                    "origin": safe_origin,
                    "path": safe_path,
                    "resource_type": req_type,
                    "case_id": case_id,
                }
                if entry not in case_blocked:
                    case_blocked.append(entry)
            route.abort("blockedbyclient")

    context.route("**/*", _handle)


def _check_case_public(
    browser: Any,
    base_origin: str,
    case: Dict[str, Any],
    blocked_external: List[str],
    timeout_ms: int,
) -> Dict[str, Any]:
    width = case["width"]
    locale = case["locale"]
    route = case["route"]
    ctx = None
    page = None
    console_errors: List[str] = []
    page_errors: List[str] = []
    same_origin_asset_failures: List[Dict[str, Any]] = []
    case_blocked_external: List[Dict[str, str]] = []
    local_woff2_ok: List[str] = []

    on_console, on_pageerror, on_response = _make_case_observers(
        base_origin, console_errors, page_errors, same_origin_asset_failures, local_woff2_ok
    )

    try:
        ctx = browser.new_context(
            viewport={"width": width, "height": 900},
            reduced_motion="reduce",
            service_workers="block",
        )
        _attach_origin_guard(ctx, base_origin, blocked_external, case_blocked=case_blocked_external, case_id=case["id"])

        # Set locale via session HTTP request (avoids throwaway HTML+WOFF2 redirect render that causes Firefox NS_BINDING_ABORTED)
        if locale != "en":
            if hasattr(ctx, "request") and hasattr(ctx.request, "get"):
                lresp = _request_locale(ctx, base_origin, locale, timeout_ms)
                lerr = _validate_locale_setup_origin(lresp, base_origin, locale)
                if lerr is not None:
                    return {
                        "id": case["id"],
                        "group": case["group"],
                        "engine": case["engine"],
                        "outcome": "failed",
                        "reason": lerr,
                    }
            else:
                # Fallback for minimal fake contexts in offline unit tests
                tmp_page = ctx.new_page()
                try:
                    lresp = tmp_page.goto(f"{base_origin}/locale/{locale}", wait_until="domcontentloaded", timeout=timeout_ms)
                    lerr = _validate_locale_setup_origin(lresp, base_origin, locale)
                    if lerr is not None:
                        return {
                            "id": case["id"],
                            "group": case["group"],
                            "engine": case["engine"],
                            "outcome": "failed",
                            "reason": lerr,
                        }
                finally:
                    tmp_page.close()

        page = ctx.new_page()
        page.on("console", on_console)
        page.on("pageerror", on_pageerror)
        page.on("response", on_response)

        resp = page.goto(f"{base_origin}{route}", wait_until="domcontentloaded", timeout=timeout_ms)
        status = resp.status if resp else 0
        final_url = page.url or ""
        fp = urlparse(final_url)
        final_origin = _extract_origin(final_url)

        reasons: List[str] = []
        if status < 200 or status >= 400:
            reasons.append(f"HTTP status {status}")
        if final_origin != base_origin:
            reasons.append(f"unexpected final origin {final_origin}")
        expected_path = route.rstrip("/") or "/"
        actual_path = (fp.path.rstrip("/") or "/")
        if actual_path != expected_path:
            reasons.append(f"unexpected redirect {actual_path} (expected {expected_path})")

        try:
            page.locator("main, h1, body").first.wait_for(state="visible", timeout=min(timeout_ms, 8000))
        except Exception:
            reasons.append("visible main/h1 content timeout")

        html_lang = (page.evaluate("document.documentElement.lang || ''") or "").lower()
        body_text = str(page.evaluate("document.body.innerText || ''") or "")
        body_len = len(body_text.strip())
        has_css = bool(page.evaluate("document.styleSheets && document.styleSheets.length > 0"))
        has_vite_assets = bool(page.evaluate(
            "document.querySelectorAll('link[href*=\"/build/assets/\"], script[src*=\"/build/assets/\"]').length > 0"
        ))
        font_evidence: Dict[str, Any] = {
            "status": "not_measured",
            "loaded_families": [],
            "computed_body_font": "",
            "local_woff2_served": local_woff2_ok,
            "fonts_ready_awaited": False,
        }
        try:
            fe = page.evaluate("""async () => {
                let awaited = false;
                if (document.fonts && document.fonts.ready) {
                    const timeout = new Promise(resolve => setTimeout(() => resolve('timeout'), 3000));
                    const res = await Promise.race([document.fonts.ready.then(() => 'ready'), timeout]);
                    awaited = (res === 'ready');
                }
                const loaded = [];
                if (document.fonts) {
                    for (const f of document.fonts) {
                        if (f.status === 'loaded') loaded.push(f.family + ':' + f.weight);
                    }
                }
                return {
                    loaded_families: Array.from(new Set(loaded)),
                    computed_body_font: getComputedStyle(document.body).fontFamily || '',
                    fonts_ready_awaited: awaited
                };
            }""")
            if not isinstance(fe, dict):
                font_evidence["status"] = "failed"
                reasons.append("font evidence missing or invalid type")
            else:
                font_evidence["loaded_families"] = fe.get("loaded_families", [])
                font_evidence["computed_body_font"] = fe.get("computed_body_font", "")
                font_evidence["fonts_ready_awaited"] = bool(fe.get("fonts_ready_awaited", False))
                font_ok = (
                    font_evidence["fonts_ready_awaited"]
                    and isinstance(font_evidence["loaded_families"], list)
                    and len(font_evidence["loaded_families"]) > 0
                    and isinstance(font_evidence["computed_body_font"], str)
                    and font_evidence["computed_body_font"].strip() != ""
                )
                font_evidence["status"] = "verified" if font_ok else "failed"
                if not font_evidence["fonts_ready_awaited"]:
                    reasons.append("document.fonts.ready did not complete within bounded timeout")
                elif not font_ok:
                    reasons.append("font evidence incomplete (empty loaded_families or computed_body_font)")
        except Exception as exc:
            font_evidence["status"] = "failed"
            reasons.append(f"font evidence evaluation failed: {redact_text(str(exc))}")
        # Measure horizontal overflow AFTER font readiness settlement
        overflow = bool(page.evaluate("document.documentElement.scrollWidth > document.documentElement.clientWidth"))

        expected_lang_prefix, expected_marker = LOCALE_MARKERS[locale]
        if not _is_valid_locale_lang(html_lang, expected_lang_prefix):
            reasons.append(f"wrong rendered lang={html_lang!r} expected BCP-47 {expected_lang_prefix!r}")
        # Strict <main>-only localized content check (NO body_text fallback when <main> is absent/empty; letters only, excludes digits/currency/switcher)
        main_raw = page.evaluate("(document.querySelector('main') ? document.querySelector('main').innerText : null)")
        if not isinstance(main_raw, str) or not main_raw.strip():
            reasons.append("missing or empty <main> content container")
        else:
            cleaned_main = main_raw.replace("हिंदी", "").replace("ગુજરાતી", "")
            if locale == "hi":
                if len(re.findall(r"[\u0904-\u0939\u093D\u0958-\u0961]", cleaned_main)) < 10:
                    reasons.append("missing visible localized Devanagari letters in <main>")
            elif locale == "gu":
                if len(re.findall(r"[\u0A85-\u0AB9\u0ABD\u0AE0-\u0AE1]", cleaned_main)) < 10:
                    reasons.append("missing visible localized Gujarati letters in <main>")
        marker_found = (not expected_marker) or (expected_marker in body_text)
        # On < xl (1280px) viewports, desktop nav (hidden xl:flex) is collapsed inside #mobile-drawer.
        # Verify the menu trigger opens cleanly, the real localized nav marker is visible, and Escape restores state & focus.
        # REV-003/REV-004: Do NOT swallow Escape exceptions; require exact aria-expanded="true" then "false" (never None).
        if not marker_found and width < 1280 and hasattr(page, "keyboard"):
            try:
                menu_btn = page.locator("button[aria-controls='mobile-drawer']").first
                if menu_btn.count() == 0:
                    reasons.append("mobile menu trigger missing on <1280px viewport")
                else:
                    menu_btn.click()
                    page.wait_for_timeout(150)
                    expanded_open = menu_btn.get_attribute("aria-expanded") if hasattr(menu_btn, "get_attribute") else "true"
                    if expanded_open != "true":
                        reasons.append(f"mobile drawer did not report aria-expanded='true' after click (got {expanded_open!r})")
                    drawer_text = str(page.evaluate("(document.getElementById('mobile-drawer') ? document.getElementById('mobile-drawer').innerText : '')") or "")
                    marker_found = (expanded_open == "true") and (expected_marker in drawer_text)
                    page.keyboard.press("Escape")
                    page.wait_for_timeout(100)
                    if hasattr(menu_btn, "get_attribute"):
                        expanded_closed = menu_btn.get_attribute("aria-expanded")
                        if expanded_closed != "false":
                            reasons.append(f"mobile drawer must report aria-expanded='false' after Escape (got {expanded_closed!r})")
            except Exception as exc:
                reasons.append(f"mobile drawer/Escape check failed: {redact_text(str(exc))}")
        if not marker_found:
            reasons.append(f"missing translated marker {expected_marker!r} for locale {locale}")
        if body_len < 20:
            reasons.append(f"insufficient visible text (len={body_len})")
        if not has_css:
            reasons.append("no loaded stylesheets")
        if not has_vite_assets:
            reasons.append("no loaded Vite /build/assets/ tags")
        if overflow:
            reasons.append("horizontal overflow detected")
        if same_origin_asset_failures:
            first = same_origin_asset_failures[0]
            reasons.append(f"asset failures ({len(same_origin_asset_failures)}): {first['status']} {first['path']}")
        if case_blocked_external:
            first_ext = case_blocked_external[0]
            reasons.append(f"blocked external requests ({len(case_blocked_external)}): {first_ext['origin']}{first_ext['path']}")
        if console_errors:
            reasons.append(f"console errors ({len(console_errors)}): {console_errors[0][:120]}")
        if page_errors:
            reasons.append(f"page errors ({len(page_errors)}): {page_errors[0][:120]}")

        return {
            "id": case["id"],
            "group": case["group"],
            "engine": case["engine"],
            "outcome": "passed" if not reasons else "failed",
            "status": status,
            "final_origin": final_origin,
            "final_path": actual_path,
            "html_lang": html_lang,
            "horizontal_overflow": overflow,
            "console_error_count": len(console_errors),
            "console_errors": console_errors[:10],
            "page_error_count": len(page_errors),
            "page_errors": page_errors[:10],
            "blocked_external_requests": case_blocked_external,
            "failed_same_origin_requests": same_origin_asset_failures,
            "font_evidence": font_evidence,
            "reason": "; ".join(reasons) if reasons else None,
        }
    except Exception as exc:
        return {
            "id": case["id"],
            "group": case["group"],
            "engine": case["engine"],
            "outcome": "failed",
            "reason": redact_text(str(exc)),
        }
    finally:
        if page is not None:
            try:
                page.remove_listener("console", on_console)
                page.remove_listener("pageerror", on_pageerror)
                page.remove_listener("response", on_response)
            except Exception:
                pass
            try:
                page.close()
            except Exception:
                pass
        if ctx is not None:
            try:
                ctx.close()
            except Exception:
                pass


def _check_case_locale_setup(
    browser: Any,
    base_origin: str,
    case: Dict[str, Any],
    blocked_external: List[str],
    timeout_ms: int,
) -> Dict[str, Any]:
    loc = case["locale"]
    ctx = None
    page = None
    console_errors: List[str] = []
    page_errors: List[str] = []
    case_blocked_external: List[Dict[str, str]] = []
    same_origin_failures: List[Dict[str, Any]] = []
    local_woff2_ok: List[str] = []

    on_console, on_pageerror, on_response = _make_case_observers(
        base_origin, console_errors, page_errors, same_origin_failures, local_woff2_ok
    )

    try:
        ctx = browser.new_context(viewport={"width": 390, "height": 900}, service_workers="block")
        _attach_origin_guard(ctx, base_origin, blocked_external, case_blocked=case_blocked_external, case_id=case["id"])
        # Set locale via session HTTP request (avoids throwaway HTML+WOFF2 redirect render that causes Firefox NS_BINDING_ABORTED)
        if hasattr(ctx, "request") and hasattr(ctx.request, "get"):
            lresp = _request_locale(ctx, base_origin, loc, timeout_ms)
            lerr = _validate_locale_setup_origin(lresp, base_origin, loc)
            if lerr is not None:
                return {
                    "id": case["id"], "group": case["group"], "engine": case["engine"], "outcome": "failed",
                    "reason": lerr,
                    "console_error_count": len(console_errors), "console_errors": console_errors[:10],
                    "page_error_count": len(page_errors), "page_errors": page_errors[:10],
                    "blocked_external_requests": case_blocked_external, "failed_same_origin_requests": same_origin_failures,
                    "font_evidence": _not_applicable_font_evidence(local_woff2_ok),
                }
        page = ctx.new_page()
        page.on("console", on_console)
        page.on("pageerror", on_pageerror)
        page.on("response", on_response)
        if not (hasattr(ctx, "request") and hasattr(ctx.request, "get")):
            lresp = page.goto(f"{base_origin}/locale/{loc}", wait_until="domcontentloaded", timeout=timeout_ms)
            lerr = _validate_locale_setup_origin(lresp, base_origin, loc)
            if lerr is not None:
                return {
                    "id": case["id"], "group": case["group"], "engine": case["engine"], "outcome": "failed",
                    "reason": lerr,
                    "console_error_count": len(console_errors), "console_errors": console_errors[:10],
                    "page_error_count": len(page_errors), "page_errors": page_errors[:10],
                    "blocked_external_requests": case_blocked_external, "failed_same_origin_requests": same_origin_failures,
                    "font_evidence": _not_applicable_font_evidence(local_woff2_ok),
                }
        nav_resp = page.goto(f"{base_origin}/about", wait_until="domcontentloaded", timeout=timeout_ms)
        nav_status = nav_resp.status if nav_resp else 0
        final_fp = urlparse(page.url or "")
        final_origin = _extract_origin(page.url or "")
        final_path = final_fp.path.rstrip("/") or "/"
        lang_after = (page.evaluate("document.documentElement.lang || ''") or "").lower()
        loc_reasons: List[str] = []
        if nav_status < 200 or nav_status >= 400:
            loc_reasons.append(f"HTTP status {nav_status} on /about")
        if final_origin != base_origin:
            loc_reasons.append(f"unexpected final origin {final_origin}")
        if final_path != "/about":
            loc_reasons.append(f"unexpected redirect to {final_path} (expected /about)")
        if not _is_valid_locale_lang(lang_after, loc):
            loc_reasons.append(f"locale did not persist after navigation (lang={lang_after!r})")
        if same_origin_failures:
            loc_reasons.append(f"same-origin asset failures ({len(same_origin_failures)})")
        if case_blocked_external:
            loc_reasons.append(f"blocked external requests ({len(case_blocked_external)})")
        if console_errors or page_errors:
            loc_reasons.append(f"console/page errors: {(console_errors + page_errors)[0][:120]}")
        ok = len(loc_reasons) == 0
        return {
            "id": case["id"],
            "group": case["group"],
            "engine": case["engine"],
            "outcome": "passed" if ok else "failed",
            "status": nav_status,
            "final_origin": final_origin,
            "final_path": final_path,
            "html_lang": lang_after,
            "console_error_count": len(console_errors),
            "console_errors": console_errors[:10],
            "page_error_count": len(page_errors),
            "page_errors": page_errors[:10],
            "blocked_external_requests": case_blocked_external,
            "failed_same_origin_requests": same_origin_failures,
            "font_evidence": _not_applicable_font_evidence(local_woff2_ok),
            "reason": None if ok else "; ".join(loc_reasons),
        }
    except Exception as exc:
        return {
            "id": case["id"], "group": case["group"], "engine": case["engine"], "outcome": "failed",
            "reason": redact_text(str(exc)),
            "console_error_count": len(console_errors), "console_errors": console_errors[:10],
            "page_error_count": len(page_errors), "page_errors": page_errors[:10],
            "blocked_external_requests": case_blocked_external, "failed_same_origin_requests": same_origin_failures,
            "font_evidence": _not_applicable_font_evidence(local_woff2_ok),
        }
    finally:
        if page is not None:
            try:
                page.remove_listener("console", on_console)
                page.remove_listener("pageerror", on_pageerror)
                page.remove_listener("response", on_response)
            except Exception:
                pass
            try:
                page.close()
            except Exception:
                pass
        if ctx is not None:
            try:
                ctx.close()
            except Exception:
                pass


def _check_case_interaction(
    browser: Any,
    base_origin: str,
    case: Dict[str, Any],
    blocked_external: List[str],
    timeout_ms: int,
) -> Dict[str, Any]:
    name = case["interaction"]
    ctx = None
    page = None
    console_errors: List[str] = []
    page_errors: List[str] = []
    case_blocked_external: List[Dict[str, str]] = []
    same_origin_failures: List[Dict[str, Any]] = []
    local_woff2_ok: List[str] = []
    nav_status = 0
    final_origin = ""
    final_path = ""
    on_console, on_pageerror, on_response = _make_case_observers(
        base_origin, console_errors, page_errors, same_origin_failures, local_woff2_ok
    )

    def _result(outcome: str, reason: Optional[str]) -> Dict[str, Any]:
        extra_reasons: List[str] = []
        if outcome == "passed":
            expected_path = case["route"].rstrip("/") or "/"
            if nav_status < 200 or nav_status >= 400:
                extra_reasons.append(f"HTTP status {nav_status}")
            if final_origin != base_origin:
                extra_reasons.append(f"unexpected final origin {final_origin}")
            if final_path != expected_path:
                extra_reasons.append(f"unexpected path {final_path} (expected {expected_path})")
            if same_origin_failures:
                extra_reasons.append(f"same-origin asset failures ({len(same_origin_failures)})")
            if case_blocked_external:
                extra_reasons.append(f"blocked external requests ({len(case_blocked_external)})")
            if console_errors or page_errors:
                extra_reasons.append(f"console/page errors: {(console_errors + page_errors)[0][:120]}")
            if extra_reasons:
                outcome = "failed"
                reason = "; ".join(extra_reasons)
        return {
            "id": case["id"],
            "group": case["group"],
            "engine": case["engine"],
            "outcome": outcome,
            "status": nav_status,
            "final_origin": final_origin,
            "final_path": final_path,
            "console_error_count": len(console_errors),
            "console_errors": console_errors[:10],
            "page_error_count": len(page_errors),
            "page_errors": page_errors[:10],
            "blocked_external_requests": case_blocked_external,
            "failed_same_origin_requests": same_origin_failures,
            "font_evidence": _not_applicable_font_evidence(local_woff2_ok),
            "reason": reason,
        }

    try:
        motion = "reduce" if name == "reduced-motion-query" else "no-preference"
        ctx = browser.new_context(viewport={"width": 390, "height": 900}, reduced_motion=motion, service_workers="block")
        _attach_origin_guard(ctx, base_origin, blocked_external, case_blocked=case_blocked_external, case_id=case["id"])
        page = ctx.new_page()
        page.on("console", on_console)
        page.on("pageerror", on_pageerror)
        page.on("response", on_response)
        nav_resp = page.goto(f"{base_origin}{case['route']}", wait_until="domcontentloaded", timeout=timeout_ms)
        nav_status = nav_resp.status if nav_resp else 0
        final_origin = _extract_origin(page.url or "")
        final_path = (urlparse(page.url or "").path.rstrip("/") or "/")

        if name == "mobile-menu-escape-focus":
            btn = page.locator("button[aria-controls='mobile-drawer'], [data-nxt-menu-trigger]").first
            if btn.count() == 0:
                return _result("failed", "mobile menu trigger not found")
            btn.click()
            opened = btn.get_attribute("aria-expanded")
            if opened != "true":
                return _result("failed", f"menu did not open (aria-expanded={opened!r})")
            page.keyboard.press("Escape")
            expanded = btn.get_attribute("aria-expanded")
            focused_back = bool(btn.evaluate("el => document.activeElement === el"))
            ok = (expanded == "false") and focused_back
            return _result("passed" if ok else "failed", None if ok else f"after Escape aria-expanded={expanded!r} focused_back={focused_back}")

        if name == "about-rail-tap-vs-drag":
            rail = page.locator("[data-nxt-elastic-x]").first
            link = page.locator("[data-nxt-elastic-x] a[href='#vision']").first
            if rail.count() == 0 or link.count() == 0:
                return _result("failed", "about elastic rail or #vision link not found")
            if hasattr(rail, "scroll_into_view_if_needed"):
                rail.scroll_into_view_if_needed()
            box = rail.bounding_box()
            if not box or box.get("width", 0) <= 0 or box.get("height", 0) <= 0:
                return _result("failed", "about elastic rail bounding box missing or empty")
            transform_before = str(rail.evaluate("el => getComputedStyle(el).transform || 'none'") or "none")
            scroll_before = float(rail.evaluate("el => el.scrollLeft || 0"))
            hash_before = page.evaluate("window.location.hash")
            y = box["y"] + box["height"] / 2.0
            sx = box["x"] + box["width"] * 0.25
            ex = box["x"] + box["width"] * 0.75
            page.mouse.move(sx, y)
            page.mouse.down()
            page.mouse.move(ex, y, steps=8)
            page.wait_for_timeout(80)
            mid_transform = str(rail.evaluate("el => getComputedStyle(el).transform || 'none'") or "none")
            mid_inline_transform = str(rail.evaluate("el => el.style.transform || ''") or "")
            mid_scroll = float(rail.evaluate("el => el.scrollLeft || 0"))
            page.mouse.up()
            try:
                page.wait_for_function(
                    "() => { const el = document.querySelector('[data-nxt-elastic-x]'); return el && (el.style.transform === '' && getComputedStyle(el).transform === 'none'); }",
                    timeout=1200,
                )
            except Exception:
                pass
            hash_after_drag = page.evaluate("window.location.hash")
            after_inline_transform = str(rail.evaluate("el => el.style.transform || ''") or "")
            after_computed_transform = str(rail.evaluate("el => getComputedStyle(el).transform || 'none'") or "none")
            drag_moved = (mid_transform != transform_before) or (mid_inline_transform != "") or (mid_scroll != scroll_before)
            drag_no_accidental_nav = (hash_after_drag == hash_before)
            spring_back_ok = (after_inline_transform == "" and after_computed_transform == "none")
            top_before = float(page.evaluate("document.querySelector('#vision') ? document.querySelector('#vision').getBoundingClientRect().top : 99999"))
            link.click()
            page.wait_for_timeout(450)
            top_after = float(page.evaluate("document.querySelector('#vision') ? document.querySelector('#vision').getBoundingClientRect().top : 99999"))
            tap_ok = (abs(top_after) < abs(top_before)) or (page.evaluate("window.location.hash") == "#vision")
            ok = drag_moved and drag_no_accidental_nav and spring_back_ok and tap_ok
            return _result(
                "passed" if ok else "failed",
                None if ok else f"drag_moved={drag_moved}, mid_transform={mid_inline_transform or mid_transform}, spring_back_ok={spring_back_ok}, drag_no_nav={drag_no_accidental_nav}, tap_ok={tap_ok} (#vision top {top_before:.0f} -> {top_after:.0f})",
            )

        if name == "reduced-motion-query":
            rm = bool(page.evaluate("window.matchMedia('(prefers-reduced-motion: reduce)').matches"))
            durations_ok = bool(page.evaluate("""() => {
                const toSec = (s) => {
                    s = (s || '0s').trim().split(',')[0].trim();
                    const v = parseFloat(s) || 0;
                    return s.endsWith('ms') ? v / 1000 : v;
                };
                const el = document.querySelector('.nxt-elastic-x, [data-nxt-elastic-x], .nxt-skeleton, button, a');
                if (!el) return false;
                const cs = getComputedStyle(el);
                return toSec(cs.transitionDuration) <= 0.05 && toSec(cs.animationDuration) <= 0.05;
            }"""))
            ok = rm and durations_ok
            return _result("passed" if ok else "failed", None if ok else f"reduced_motion={rm}, durations_ok={durations_ok}")

        if name == "contact-form-invalid-submit":
            form = page.locator("form[action*='contact']").first
            if form.count() == 0:
                return _result("failed", "contact form (form[action*='contact']) not found")
            submit_btn = form.locator("button[type='submit'], input[type='submit']").first
            if submit_btn.count() == 0:
                return _result("failed", "contact form submit button missing")
            before_path = urlparse(page.url).path
            invalid = not bool(form.evaluate("el => el.checkValidity()"))
            submit_btn.click()
            page.wait_for_timeout(150)
            after_path = urlparse(page.url).path
            prevented = (before_path == after_path)
            ok = invalid and prevented
            return _result("passed" if ok else "failed", None if ok else f"invalid={invalid}, submission_prevented={prevented}")

        return _result("blocked", f"unknown interaction {name}")
    except Exception as exc:
        return _result("failed", redact_text(str(exc)))
    finally:
        if page is not None:
            try:
                page.remove_listener("console", on_console)
                page.remove_listener("pageerror", on_pageerror)
                page.remove_listener("response", on_response)
            except Exception:
                pass
            try:
                page.close()
            except Exception:
                pass
        if ctx is not None:
            try:
                ctx.close()
            except Exception:
                pass


def run_with_playwright(
    base_origin: str,
    engines: List[str],
    plan: List[Dict[str, Any]],
    playwright_factory: Callable[[], Any],
    timeout_ms: int = 20000,
    case_runner: Optional[Callable[..., Dict[str, Any]]] = None,
) -> Tuple[List[Dict[str, Any]], List[Dict[str, str]], List[str], bool]:
    results: List[Dict[str, Any]] = []
    blocked_engines: List[Dict[str, str]] = []
    blocked_external: List[str] = []
    has_exec_error = False

    with playwright_factory() as p:
        for eng in engines:
            eng_cases = [c for c in plan if c["engine"] == eng]
            launcher = getattr(p, eng, None)
            if launcher is None:
                msg = f"Unknown/missing Playwright engine: {eng}"
                blocked_engines.append({"engine": eng, "reason": msg})
                for c in eng_cases:
                    results.append({"id": c["id"], "group": c["group"], "engine": eng, "outcome": "blocked", "reason": msg})
                continue
            try:
                browser = launcher.launch(headless=True)
            except Exception as exc:
                msg = redact_text(str(exc))
                blocked_engines.append({"engine": eng, "reason": msg})
                for c in eng_cases:
                    results.append({"id": c["id"], "group": c["group"], "engine": eng, "outcome": "blocked", "reason": msg})
                continue

            try:
                for c in eng_cases:
                    if case_runner is not None:
                        res = case_runner(browser, base_origin, c, blocked_external, timeout_ms)
                    elif c["group"] == "public_matrix":
                        res = _check_case_public(browser, base_origin, c, blocked_external, timeout_ms)
                    elif c["group"] == "locale_setup":
                        res = _check_case_locale_setup(browser, base_origin, c, blocked_external, timeout_ms)
                    else:
                        res = _check_case_interaction(browser, base_origin, c, blocked_external, timeout_ms)
                    results.append(res)
            except KeyboardInterrupt:
                has_exec_error = True
                break
            finally:
                try:
                    browser.close()
                except Exception:
                    pass

    return results, blocked_engines, blocked_external, has_exec_error


def main(argv: Optional[List[str]] = None) -> int:
    parser = argparse.ArgumentParser(description="NxTPerson K37 Multi-Engine Loopback Browser Verification Runner")
    parser.add_argument("--base-url", required=True)
    parser.add_argument("--engines", default="chromium,firefox,webkit")
    parser.add_argument("--mode", default="full", choices=("full", "smoke", "targeted", "interactions"))
    parser.add_argument("--run-id", default=None)
    parser.add_argument("--out", default="storage/logs/k37-browser-matrix.json")
    parser.add_argument("--md-out", default=None)
    parser.add_argument("--timeout-ms", type=int, default=20000)
    args = parser.parse_args(argv)

    run_id = (args.run_id or f"k37-{uuid.uuid4().hex[:10]}").strip()
    out_json = Path(args.out)
    out_md = Path(args.md_out) if args.md_out else out_json.with_suffix(".md")

    try:
        base_origin, _port = validate_base_url(args.base_url)
        engines = parse_engines(args.engines)
        plan = build_plan(engines, mode=args.mode, include_interactions=True)
    except Exception as exc:
        err = redact_text(str(exc))
        # Write a fresh atomic failure report even on invalid CLI inputs
        try:
            atomic_write_text(
                out_json,
                json.dumps({
                    "schema_version": "k37-repair-v1",
                    "run_id": run_id,
                    "status": "FAILED",
                    "exit_code": 1,
                    "mode": args.mode,
                    "is_full_coverage": False,
                    "simulated": False,
                    "generated_at": datetime.now(timezone.utc).isoformat(),
                    "base_url": redact_text(args.base_url),
                    "engines_requested": [],
                    "planned": 0,
                    "executed": 0,
                    "passed": 0,
                    "failed": 0,
                    "blocked": 0,
                    "skipped": 0,
                    "reason": err,
                    "results": [],
                }, indent=2),
            )
        except Exception:
            pass
        sys.stderr.write(f"INVALID INPUT: {err}\n")
        return 1

    # Import Playwright strictly AFTER building the stable plan
    try:
        from playwright.sync_api import sync_playwright
    except Exception as exc:
        _report, ec = finalize_and_write_reports(
            out_json, out_md, run_id, args.mode, base_origin, engines, plan,
            results=[],
            blocked_engines=[{"engine": e, "reason": f"Playwright unavailable: {redact_text(str(exc))}"} for e in engines],
            blocked_external=[],
            reason=f"Playwright unavailable: {redact_text(str(exc))}",
        )
        return ec

    try:
        results, blocked_engines, blocked_external, has_exec_error = run_with_playwright(
            base_origin, engines, plan, sync_playwright, timeout_ms=args.timeout_ms
        )
        report, ec = finalize_and_write_reports(
            out_json, out_md, run_id, args.mode, base_origin, engines, plan,
            results=results,
            blocked_engines=blocked_engines,
            blocked_external=blocked_external,
            has_exec_error=has_exec_error,
        )
    except Exception as exc:
        _report, ec = finalize_and_write_reports(
            out_json, out_md, run_id, args.mode, base_origin, engines, plan,
            results=[],
            blocked_engines=[],
            blocked_external=[],
            reason=f"Unhandled execution error: {redact_text(str(exc))}",
            has_exec_error=True,
        )
        return ec

    ok, msg = validate_written_report(out_json, run_id)
    if not ok:
        sys.stderr.write(f"REPORT VALIDATION FAILED: {msg}\n")
        return 1
    return ec


if __name__ == "__main__":
    sys.exit(main())
