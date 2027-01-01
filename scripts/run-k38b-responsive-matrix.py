#!/usr/bin/env python3
"""
NxTPerson K38-B2 Dynamic Responsiveness Verification Runner (320px to 4320px).

Supports modes:
- responsive-smoke       (8 representative widths)
- responsive-standard    (all 37 required CSS viewport widths: 320..4320)
- responsive-breakpoints (-2, -1, 0, +1, +2 px around Tailwind/CSS breakpoints)
- responsive-dynamic     (continuous ascending + descending sweep without reload + direction comparison)
- responsive-exhaustive  (all 4,001 integer widths 320..4320 per engine/route/locale with JSONL checkpoint)
- responsive-resume      (resume from verified append-only JSONL checkpoint bound to plan digest)

Defaults to ALL 11 public routes and ALL 3 locales.
Reconstructs the exact expected plan on validation and rejects missing engines, routes,
locales, widths, or directions.
"""
from __future__ import annotations

import argparse
import hashlib
import importlib.util
import json
import sys
import uuid
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Dict, List, Optional, Tuple

_K37_PATH = Path(__file__).with_name("run-k37-browser-matrix.py")
_spec = importlib.util.spec_from_file_location("k37_shared_resp", str(_K37_PATH))
assert _spec is not None and _spec.loader is not None
k37 = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(k37)

RUNNER_VERSION = "k38-b2-resp-v2"
MIN_WIDTH = 320
MAX_WIDTH = 4320
ALL_EXHAUSTIVE_WIDTHS = tuple(range(MIN_WIDTH, MAX_WIDTH + 1))  # 4,001 unique CSS widths
PUBLIC_ROUTES_11 = tuple(k37.PUBLIC_ROUTES_FULL)
DEFAULT_LOCALES = ("en", "hi", "gu")

WIDTHS_STANDARD_37 = (
    320, 344, 360, 375, 390, 393, 412, 414, 430,
    480, 540, 600, 640, 720, 768, 800, 820, 912,
    960, 1024, 1080, 1180, 1280, 1366, 1440,
    1536, 1600, 1680, 1920, 2048, 2560, 2880,
    3200, 3440, 3840, 4096, 4320,
)
WIDTHS_SMOKE = (320, 390, 768, 1024, 1280, 1440, 1920, 4320)
TAILWIND_BREAKPOINTS = (640, 768, 1024, 1280, 1536)
VALID_MODES = (
    "responsive-smoke",
    "responsive-standard",
    "responsive-breakpoints",
    "responsive-dynamic",
    "responsive-exhaustive",
    "responsive-resume",
)


def realistic_height_for_width(width: int) -> int:
    if width <= 480:
        return 844
    if width <= 1024:
        return 1024
    if width <= 1440:
        return 900
    if width <= 2048:
        return 1080
    if width <= 3440:
        return 1440
    return 2160


def build_responsive_widths(mode: str, css_path: Optional[Path] = None) -> List[int]:
    if mode == "responsive-smoke":
        return list(WIDTHS_SMOKE)
    if mode in ("responsive-standard", "responsive-dynamic"):
        return list(WIDTHS_STANDARD_37)
    if mode == "responsive-breakpoints":
        bps = set(TAILWIND_BREAKPOINTS)
        target_css = css_path if css_path is not None else Path(__file__).resolve().parent.parent / "resources" / "css" / "app.css"
        if target_css.is_file():
            bps.update(discover_breakpoints_from_css(target_css.read_text(encoding="utf-8", errors="ignore")))
        out = set()
        for bp in bps:
            for d in (-2, -1, 0, 1, 2):
                w = bp + d
                if MIN_WIDTH <= w <= MAX_WIDTH:
                    out.add(w)
        return sorted(out)
    if mode in ("responsive-exhaustive", "responsive-resume"):
        return list(ALL_EXHAUSTIVE_WIDTHS)
    raise ValueError(f"invalid responsive mode {mode!r}")


def discover_breakpoints_from_css(css_text: str) -> List[int]:
    """Extract actual min-width / max-width px media queries (including compound queries) combined with Tailwind v4 breakpoints."""
    import re
    bps = set(TAILWIND_BREAKPOINTS)
    for block in re.finditer(r"@media([^{]+)\{", css_text or "", flags=re.IGNORECASE):
        header = block.group(1)
        for m in re.finditer(r"(?:min|max)-width\s*:\s*(\d+)px", header, flags=re.IGNORECASE):
            val = int(m.group(1))
            if MIN_WIDTH <= val <= MAX_WIDTH:
                bps.add(val)
    return sorted(bps)


def adaptive_refine_widths(
    initial_widths: List[int],
    probe_signature_fn: Any,
    max_refinements: int = 40,
) -> List[int]:
    """
    Binary-refine adjacent width intervals where measured layout signatures differ.
    Returns sorted unique sampled widths without claiming exhaustive coverage.
    """
    ws = sorted(set(initial_widths))
    if len(ws) < 2:
        return ws
    from collections import deque
    sigs = {w: probe_signature_fn(w) for w in ws}
    queue = deque((ws[i], ws[i + 1]) for i in range(len(ws) - 1) if sigs[ws[i]] != sigs[ws[i + 1]])
    refinements = 0
    while queue and refinements < max_refinements:
        lo, hi = queue.popleft()
        if hi - lo <= 1:
            continue
        mid = (lo + hi) // 2
        if mid in sigs:
            continue
        sigs[mid] = probe_signature_fn(mid)
        refinements += 1
        if sigs[lo] != sigs[mid]:
            queue.append((lo, mid))
        if sigs[mid] != sigs[hi]:
            queue.append((mid, hi))
    return sorted(sigs.keys())


def compute_source_digest(paths: List[Path], root: Optional[Path] = None) -> str:
    """Deterministic SHA-256 digest over relevant source files using normalized paths and delimiters (never includes secrets)."""
    h = hashlib.sha256()
    norm_items = []
    for p in paths:
        if root is not None:
            try:
                rel = p.resolve().relative_to(root.resolve()).as_posix()
            except ValueError:
                rel = p.as_posix()
        else:
            rel = p.as_posix()
        norm_items.append((rel, p))
    for rel, p in sorted(norm_items, key=lambda x: x[0]):
        h.update(rel.encode("utf-8"))
        h.update(b"\x00")
        if p.is_file():
            data = p.read_bytes()
            h.update(str(len(data)).encode("ascii"))
            h.update(b"\x00")
            h.update(data)
        else:
            h.update(b"<MISSING>")
        h.update(b"\x01")
    return h.hexdigest()


def build_responsive_plan_digest(
    mode: str,
    engines: List[str],
    routes: List[str],
    locales: List[str],
    base_url: str = "",
    source_digest: Optional[str] = None,
) -> str:
    canonical_mode = "responsive-exhaustive" if mode == "responsive-resume" else mode
    if source_digest is None:
        repo_root = Path(__file__).resolve().parent.parent
        source_digest = compute_source_digest([repo_root / "resources" / "css" / "app.css", Path(__file__).resolve()], root=repo_root)
    payload = json.dumps(
        {
            "runner_version": RUNNER_VERSION,
            "mode": canonical_mode,
            "engines": sorted(engines),
            "routes": list(routes),
            "locales": list(locales),
            "base_url": base_url,
            "min_width": MIN_WIDTH,
            "max_width": MAX_WIDTH,
            "source_digest": source_digest,
        },
        sort_keys=True,
    )
    return hashlib.sha256(payload.encode("utf-8")).hexdigest()


def evaluate_layout_defects(snapshot: Dict[str, Any]) -> List[str]:
    defects: List[str] = []
    vw = int(snapshot.get("viewport_width", 0))
    if snapshot.get("doc_scroll_width", 0) > snapshot.get("doc_client_width", 0):
        defects.append(f"document_overflow({snapshot['doc_scroll_width']}>{snapshot['doc_client_width']})")
    if "inner_width" in snapshot and int(snapshot["inner_width"]) != vw:
        defects.append(f"viewport_width_mismatch(inner={snapshot['inner_width']},requested={vw})")
    if "body_scroll_width" in snapshot and "body_client_width" in snapshot:
        if int(snapshot["body_scroll_width"]) > int(snapshot["body_client_width"]):
            defects.append(f"body_overflow({snapshot['body_scroll_width']}>{snapshot['body_client_width']})")
    for el in snapshot.get("clipped_elements", []):
        if not el.get("intentional_scroll_container", False):
            side = el.get("side", "right")
            defects.append(f"clipped_element_{side}:{el.get('selector', 'unknown')}")
    for modal in snapshot.get("modals", []):
        if modal.get("right", 0) > vw or modal.get("left", 0) < 0:
            defects.append(f"modal_out_of_viewport:{modal.get('selector', 'modal')}")
    if snapshot.get("mobile_drawer_open") and vw >= 1280:
        defects.append("persistent_mobile_drawer_on_desktop")
    if snapshot.get("desktop_nav_visible") and snapshot.get("mobile_nav_visible"):
        defects.append("duplicate_desktop_and_mobile_nav")
    if snapshot.get("direction_mismatch"):
        defects.append("resize_direction_state_mismatch")
    return defects


def collapse_failure_ranges(failed_widths: List[int]) -> List[List[int]]:
    if not failed_widths:
        return []
    ws = sorted(set(failed_widths))
    ranges: List[List[int]] = []
    start = prev = ws[0]
    for w in ws[1:]:
        if w == prev + 1:
            prev = w
        else:
            ranges.append([start, prev])
            start = prev = w
    ranges.append([start, prev])
    return ranges


def group_failure_ranges(results: List[Dict[str, Any]]) -> Dict[str, List[List[int]]]:
    buckets: Dict[str, List[int]] = {}
    for r in results:
        if r.get("outcome") == "failed":
            key = f"{r.get('engine')}|{r.get('route')}|{r.get('locale')}|{r.get('direction', 'asc')}"
            buckets.setdefault(key, []).append(int(r["width"]))
    return {k: collapse_failure_ranges(vs) for k, vs in sorted(buckets.items())}


def validate_responsive_report(path: Path, expected_run_id: str) -> Tuple[bool, str]:
    if not path.is_file():
        return False, f"report missing: {path}"
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except Exception as exc:
        return False, f"invalid JSON: {exc}"
    if not isinstance(data, dict) or data.get("run_id") != expected_run_id:
        return False, "run_id mismatch or invalid root"
    mode = data.get("mode")
    if mode not in VALID_MODES:
        return False, f"invalid mode {mode!r}"
    is_exhaustive = data.get("is_exhaustive")
    if not isinstance(is_exhaustive, bool):
        return False, "missing boolean is_exhaustive flag"
    results = data.get("results")
    if not isinstance(results, list) or not results:
        return False, "results must be a non-empty list"

    seen_keys = set()
    actual_by_key: Dict[Tuple[Any, Any, Any, Any], set] = {}
    for r in results:
        if not isinstance(r, dict):
            return False, "non-object entry in results"
        w = r.get("width")
        if type(w) is not int or not (MIN_WIDTH <= w <= MAX_WIDTH):
            return False, f"invalid width {w!r}"
        direction = r.get("direction", "asc")
        if direction not in ("asc", "desc"):
            return False, f"invalid direction {direction!r}"
        key = (r.get("engine"), r.get("route"), r.get("locale"), w, direction)
        if key in seen_keys:
            return False, f"duplicate width result detected: {key}"
        seen_keys.add(key)
        actual_by_key.setdefault((r.get("engine"), r.get("route"), r.get("locale"), direction), set()).add(w)
        if r.get("outcome") not in ("passed", "failed", "blocked"):
            return False, f"invalid outcome on width {w}"
        defects = r.get("defects", [])
        if not isinstance(defects, list):
            return False, f"invalid defects type on width {w}"
        if r.get("outcome") == "passed" and len(defects) > 0:
            return False, f"RESP-B3-003: passed result on width {w} contains defects: {defects!r}"

    expected_widths = set(build_responsive_widths(mode))
    expected_dirs = ("asc", "desc") if mode == "responsive-dynamic" else ("asc",)
    req_engines = data.get("engines_requested")
    req_routes = data.get("routes_requested")
    req_locales = data.get("locales_requested")

    if not isinstance(req_engines, list) or not isinstance(req_routes, list) or not isinstance(req_locales, list):
        return False, "RESP-B3-001: engines_requested, routes_requested, and locales_requested are all required"
    if not req_engines or not req_routes or not req_locales:
        return False, "requested engines/routes/locales must not be empty"

    expected_group_keys = {
        (eng, route, loc, d)
        for eng in req_engines
        for route in req_routes
        for loc in req_locales
        for d in expected_dirs
    }
    extra_groups = set(actual_by_key.keys()) - expected_group_keys
    if extra_groups:
        return False, f"RESP-B3-002: unexpected extra result groups: {sorted(extra_groups)[:3]}"

    for gkey in expected_group_keys:
        got_ws = actual_by_key.get(gkey, set())
        missing = expected_widths - got_ws
        if missing and (data.get("status") == "PASS" or is_exhaustive):
            return False, f"incomplete coverage for {gkey}: missing {len(missing)} widths"
        extra = got_ws - expected_widths
        if extra and mode not in ("responsive-dynamic",):
            return False, f"unexpected widths for {gkey}: {len(extra)}"
    if data.get("status") == "PASS" and data.get("blocked_external_requests"):
        return False, "non-empty blocked_external_requests on PASS report"

    if mode not in ("responsive-exhaustive", "responsive-resume") and is_exhaustive:
        return False, f"mode {mode} cannot claim is_exhaustive=True"

    failed_count = sum(1 for r in results if r["outcome"] == "failed")
    blocked_count = sum(1 for r in results if r["outcome"] == "blocked")
    if "total_checks" in data and (type(data["total_checks"]) is not int or data["total_checks"] != len(results)):
        return False, f"RESP-B3-004: total_checks mismatch (stored={data['total_checks']!r}, actual={len(results)})"
    if "failed_checks" in data and (type(data["failed_checks"]) is not int or data["failed_checks"] != failed_count):
        return False, f"RESP-B3-004: failed_checks mismatch (stored={data['failed_checks']!r}, actual={failed_count})"
    exp_status = "FAILED" if failed_count > 0 else ("BLOCKED" if blocked_count > 0 else "PASS")
    exp_exit = 1 if failed_count > 0 else (2 if blocked_count > 0 else 0)
    if data.get("status") != exp_status or type(data.get("exit_code")) is not int or data["exit_code"] != exp_exit:
        return False, "status/exit_code mismatch"
    return True, "ok"


def load_jsonl_checkpoint(cp_path: Path, expected_digest: str) -> Tuple[List[Dict[str, Any]], set]:
    if not cp_path.is_file():
        raise ValueError(f"checkpoint file not found: {cp_path}")
    lines = [ln.strip() for ln in cp_path.read_text(encoding="utf-8").splitlines() if ln.strip()]
    if not lines:
        raise ValueError("checkpoint file is empty")
    meta = json.loads(lines[0])
    if not isinstance(meta, dict) or meta.get("type") != "meta":
        raise ValueError("corrupt checkpoint metadata header")
    if meta.get("plan_digest") != expected_digest:
        raise ValueError("stale or incompatible checkpoint plan_digest")
    out: List[Dict[str, Any]] = []
    seen = set()
    valid_lines: List[str] = [lines[0]]
    repaired_tail = False
    for idx, raw in enumerate(lines[1:], start=1):
        is_last = idx == len(lines) - 1
        try:
            row = json.loads(raw)
        except json.JSONDecodeError as exc:
            if is_last:
                # Repair ONLY the incomplete trailing crash line in-place so future appends stay readable
                repaired_tail = True
                break
            raise ValueError(f"corrupt middle checkpoint record at line {idx + 1}: {exc}") from exc
        if not isinstance(row, dict) or row.get("type") != "result" or not isinstance(row.get("data"), dict):
            if is_last:
                repaired_tail = True
                break
            raise ValueError(f"corrupt middle checkpoint schema at line {idx + 1}")
        r = row["data"]
        valid_lines.append(raw)
        key = (r.get("engine"), r.get("route"), r.get("locale"), r.get("width"), r.get("direction", "asc"))
        if key not in seen:
            seen.add(key)
            out.append(r)
    if repaired_tail:
        k37.atomic_write_text(cp_path, "\n".join(valid_lines) + "\n")
    return out, seen


def _init_jsonl_checkpoint(cp_path: Path, digest: str, mode: str, engines: List[str], routes: List[str], locales: List[str]) -> None:
    cp_path.parent.mkdir(parents=True, exist_ok=True)
    header = {
        "type": "meta",
        "runner_version": RUNNER_VERSION,
        "plan_digest": digest,
        "mode": mode,
        "engines": engines,
        "routes": routes,
        "locales": locales,
        "created_at": datetime.now(timezone.utc).isoformat(),
    }
    with cp_path.open("w", encoding="utf-8", newline="\n") as fh:
        fh.write(json.dumps(header) + "\n")
        fh.flush()


def _append_jsonl_checkpoint(cp_path: Path, row: Dict[str, Any]) -> None:
    with cp_path.open("a", encoding="utf-8", newline="\n") as fh:
        fh.write(json.dumps({"type": "result", "data": row}) + "\n")
        fh.flush()


def _probe_page_snapshot(page: Any, width: int) -> Dict[str, Any]:
    """Genuine live DOM measurements for desktop/mobile nav, left+right clipping, modals, and truncation."""
    return page.evaluate(r"""(vw) => {
        const doc = document.documentElement;
        const isVis = (el) => {
            if (!el) return false;
            const cs = getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity || '1') === 0) return false;
            const r = el.getBoundingClientRect();
            return r.width > 0 && r.height > 0;
        };
        const clipped = [];
        const nodes = document.querySelectorAll('h1, h2, h3, p, button, a, table, [data-testid]');
        const scanLimit = 2000;
        const scanned = Math.min(nodes.length, scanLimit);
        for (let i = 0; i < scanned; i++) {
            const el = nodes[i];
            if (el.getClientRects().length === 0) continue;
            const cs = getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden') continue;
            const rect = el.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) continue;
            if (rect.right > vw + 1 || rect.left < -1) {
                const intentional = Boolean(el.closest('[data-nxt-elastic-x], .overflow-x-auto'));
                const side = rect.left < -1 ? 'left' : 'right';
                const sel = el.id ? `${el.tagName.toLowerCase()}#${el.id}` : el.tagName.toLowerCase();
                clipped.push({
                    selector: sel,
                    side,
                    left: Math.round(rect.left),
                    right: Math.round(rect.right),
                    intentional_scroll_container: intentional
                });
            }
        }
        const modals = [];
        document.querySelectorAll('[role="dialog"]').forEach(m => {
            if (!isVis(m)) return;
            const r = m.getBoundingClientRect();
            modals.push({ selector: m.id || 'dialog', left: r.left, right: r.right });
        });
        const drawer = document.getElementById('mobile-drawer');
        const drawerOpen = Boolean(drawer && !drawer.classList.contains('hidden') && drawer.getAttribute('aria-hidden') !== 'true' && isVis(drawer));
        const desktopNav = document.querySelector('header nav.hidden.xl\\:flex, header [data-nxt-desktop-nav]');
        const mobileTrigger = document.querySelector('button[aria-controls="mobile-drawer"], [data-nxt-menu-trigger]');
        const desktopNavVisible = isVis(desktopNav);
        const mobileNavVisible = isVis(mobileTrigger);
        return {
            viewport_width: vw,
            inner_width: window.innerWidth,
            scrollbar_width: window.innerWidth - doc.clientWidth,
            match_min_1280: window.matchMedia ? window.matchMedia('(min-width: 1280px)').matches : null,
            doc_scroll_width: doc.scrollWidth,
            doc_client_width: doc.clientWidth,
            body_scroll_width: document.body ? document.body.scrollWidth : 0,
            body_client_width: document.body ? document.body.clientWidth : 0,
            clipped_elements: clipped,
            nodes_scanned: scanned,
            scan_truncated: nodes.length > scanLimit,
            modals,
            mobile_drawer_open: drawerOpen,
            desktop_nav_visible: desktopNavVisible,
            mobile_nav_visible: mobileNavVisible,
            direction_mismatch: false,
        };
    }""", width)


def main(argv: Optional[List[str]] = None) -> int:
    parser = argparse.ArgumentParser(description="NxTPerson K38-B2 Dynamic Responsive Runner (320px-4320px)")
    parser.add_argument("--base-url", required=True)
    parser.add_argument("--engines", default="chromium,firefox,webkit")
    parser.add_argument("--mode", default="responsive-standard", choices=VALID_MODES)
    parser.add_argument("--routes", default=",".join(PUBLIC_ROUTES_11))
    parser.add_argument("--locales", default=",".join(DEFAULT_LOCALES))
    parser.add_argument("--checkpoint", default=None)
    parser.add_argument("--run-id", default=None)
    parser.add_argument("--out", default="k38b-responsive-matrix.json")
    parser.add_argument("--timeout-ms", type=int, default=20000)
    args = parser.parse_args(argv)

    run_id = (args.run_id or f"k38b2-resp-{uuid.uuid4().hex[:10]}").strip()
    out_json = Path(args.out)
    base_origin, _ = k37.validate_base_url(args.base_url)
    engines = k37.parse_engines(args.engines)
    routes = [r.strip() for r in args.routes.split(",") if r.strip()]
    raw_locales = [l.strip() for l in args.locales.split(",") if l.strip()]
    if not routes or not raw_locales or any(l not in DEFAULT_LOCALES for l in raw_locales):
        raise ValueError("invalid --routes or --locales (allowed locales: en, hi, gu)")
    locales = raw_locales
    widths = build_responsive_widths(args.mode)
    digest = build_responsive_plan_digest(args.mode, engines, routes, locales, base_origin)

    completed_results: List[Dict[str, Any]] = []
    done_keys = set()
    cp_path = Path(args.checkpoint) if args.checkpoint else None
    if args.mode == "responsive-resume":
        if cp_path is None or not cp_path.is_file():
            raise ValueError("responsive-resume requires an existing --checkpoint JSONL file")
        completed_results, done_keys = load_jsonl_checkpoint(cp_path, digest)
    elif cp_path is not None:
        _init_jsonl_checkpoint(cp_path, digest, args.mode, engines, routes, locales)

    try:
        from playwright.sync_api import sync_playwright
    except Exception as exc:
        report = {
            "schema_version": RUNNER_VERSION, "run_id": run_id, "status": "BLOCKED", "exit_code": 2,
            "mode": args.mode, "is_exhaustive": False, "base_url": base_origin,
            "engines_requested": engines, "routes_requested": routes, "locales_requested": locales,
            "plan_digest": digest, "reason": k37.redact_text(str(exc)),
            "results": [{"engine": engines[0], "route": routes[0], "locale": locales[0], "width": widths[0], "direction": "asc", "outcome": "blocked", "defects": []}],
            "failure_ranges": [], "failure_ranges_by_group": {},
        }
        k37.atomic_write_text(out_json, json.dumps(report, indent=2))
        return 2

    blocked_external: List[str] = []
    with sync_playwright() as p:
        for eng in engines:
            browser = getattr(p, eng).launch(headless=True)
            try:
                for loc in locales:
                    for route in routes:
                        ctx = browser.new_context(viewport={"width": widths[0], "height": realistic_height_for_width(widths[0])}, service_workers="block")
                        k37._attach_origin_guard(ctx, base_origin, blocked_external)
                        try:
                            if loc != "en":
                                lresp = k37._request_locale(ctx, base_origin, loc, args.timeout_ms)
                                lerr = k37._validate_locale_setup_origin(lresp, base_origin, loc)
                                if lerr:
                                    row = {"engine": eng, "route": route, "locale": loc, "width": widths[0], "direction": "asc", "outcome": "failed", "defects": [lerr]}
                                    completed_results.append(row)
                                    if cp_path:
                                        _append_jsonl_checkpoint(cp_path, row)
                                    continue
                            page = ctx.new_page()
                            nav_resp = page.goto(f"{base_origin}{route}", wait_until="domcontentloaded", timeout=args.timeout_ms)
                            nav_status = int(nav_resp.status) if nav_resp else 0
                            page.evaluate("""async () => {
                                if (document.fonts && document.fonts.ready) {
                                    let t;
                                    await Promise.race([
                                        document.fonts.ready.finally(() => clearTimeout(t)),
                                        new Promise(r => { t = setTimeout(r, 3000); })
                                    ]);
                                }
                            }""")
                            html_lang = str(page.evaluate("document.documentElement.lang || ''") or "").lower()
                            sweep_dirs = [("asc", widths), ("desc", list(reversed(widths)))] if args.mode == "responsive-dynamic" else [("asc", widths)]
                            asc_signatures: Dict[int, Tuple[bool, bool, bool]] = {}
                            for direction, wlist in sweep_dirs:
                                for w in wlist:
                                    key = (eng, route, loc, w, direction)
                                    if key in done_keys:
                                        continue
                                    page.set_viewport_size({"width": w, "height": realistic_height_for_width(w)})
                                    page.evaluate("() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))")
                                    snap = _probe_page_snapshot(page, w)
                                    sig = (bool(snap["desktop_nav_visible"]), bool(snap["mobile_nav_visible"]), snap["doc_scroll_width"] > snap["doc_client_width"])
                                    if direction == "asc":
                                        asc_signatures[w] = sig
                                    elif w in asc_signatures and asc_signatures[w] != sig:
                                        snap["direction_mismatch"] = True
                                    defects = evaluate_layout_defects(snap)
                                    if nav_status < 200 or nav_status >= 400:
                                        defects.append(f"http_status:{nav_status}")
                                    if not k37._is_valid_locale_lang(html_lang, loc):
                                        defects.append(f"html_lang_mismatch:{html_lang}")
                                    row = {
                                        "engine": eng, "route": route, "locale": loc, "width": w, "direction": direction,
                                        "outcome": "passed" if not defects else "failed", "defects": defects,
                                        "inner_width": snap.get("inner_width"),
                                        "scrollbar_width": snap.get("scrollbar_width"),
                                        "match_min_1280": snap.get("match_min_1280"),
                                        "body_scroll_width": snap.get("body_scroll_width"),
                                        "body_client_width": snap.get("body_client_width"),
                                        "desktop_nav_visible": snap["desktop_nav_visible"],
                                        "mobile_nav_visible": snap["mobile_nav_visible"],
                                        "scan_truncated": snap["scan_truncated"],
                                    }
                                    completed_results.append(row)
                                    done_keys.add(key)
                                    if cp_path:
                                        _append_jsonl_checkpoint(cp_path, row)
                        finally:
                            ctx.close()
            finally:
                browser.close()

    failed_ws = [r["width"] for r in completed_results if r["outcome"] == "failed"]
    is_exhaustive = args.mode in ("responsive-exhaustive", "responsive-resume")
    if is_exhaustive:
        for eng in engines:
            for route in routes:
                for loc in locales:
                    ws = {r["width"] for r in completed_results if r["engine"] == eng and r["route"] == route and r["locale"] == loc}
                    if ws != set(ALL_EXHAUSTIVE_WIDTHS):
                        is_exhaustive = False
                        break
    failed = len(failed_ws)
    blocked = sum(1 for r in completed_results if r["outcome"] == "blocked")
    status = "FAILED" if failed > 0 else ("BLOCKED" if blocked > 0 else "PASS")
    exit_code = 1 if failed > 0 else (2 if blocked > 0 else 0)
    report = {
        "schema_version": RUNNER_VERSION,
        "run_id": run_id,
        "status": status,
        "exit_code": exit_code,
        "mode": args.mode,
        "is_exhaustive": is_exhaustive,
        "plan_digest": digest,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base_url": base_origin,
        "engines_requested": engines,
        "routes_requested": routes,
        "locales_requested": locales,
        "planned_widths_per_page": len(widths),
        "total_checks": len(completed_results),
        "failed_checks": failed,
        "scan_truncated_count": sum(1 for r in completed_results if r.get("scan_truncated")),
        "failure_ranges": collapse_failure_ranges(failed_ws),
        "failure_ranges_by_group": group_failure_ranges(completed_results),
        "blocked_external_requests": sorted(set(blocked_external)),
        "results": completed_results,
    }
    k37.atomic_write_text(out_json, json.dumps(report, indent=2))
    ok, msg = validate_responsive_report(out_json, run_id)
    if not ok:
        sys.stderr.write(f"RESPONSIVE REPORT VALIDATION FAILED: {msg}\n")
        return 1
    return exit_code


if __name__ == "__main__":
    sys.exit(main())
