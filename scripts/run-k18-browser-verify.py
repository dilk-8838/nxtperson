"""
Reusable K18 Playwright browser verification harness (local isolated loopback only).
Run manually outside sandbox with:
  %USERPROFILE%\\AI-Tools\\runtimes\\python-skills\\Scripts\\python.exe scripts/run-k18-browser-verify.py --base-url http://127.0.0.1:8000
Never run against public tunnels or production URLs.
"""
import argparse
import json
from pathlib import Path
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright

VIEWPORTS = [360, 390, 768, 1024, 1440]
PUBLIC_ROUTES = [
    "/",
    "/about",
    "/services/it-technology",
    "/services/agriculture",
    "/services/food-packaging",
    "/products",
    "/partner-network",
    "/contact",
    "/login",
    "/organization-recovery",
    "/distributors",
]

def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base-url", default="http://127.0.0.1:8000")
    parser.add_argument("--out", default="storage/logs/k18-browser-report.json")
    args = parser.parse_args()

    parsed = urlparse(args.base_url)
    if parsed.scheme != "http" or parsed.username is not None or parsed.password is not None or parsed.hostname not in {"127.0.0.1", "localhost", "::1"}:
        raise SystemExit("Refusing to test non-loopback or userinfo URL.")

    results = []
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width in VIEWPORTS:
            ctx = browser.new_context(viewport={"width": width, "height": 900})
            page = ctx.new_page()
            for route in PUBLIC_ROUTES:
                url = args.base_url.rstrip("/") + route
                console_errors = []
                def on_console(m):
                    if m.type == "error":
                        console_errors.append(m.text)
                page.on("console", on_console)
                resp = page.goto(url, wait_until="networkidle", timeout=30000)
                page.remove_listener("console", on_console)
                overflow = page.evaluate("document.documentElement.scrollWidth > window.innerWidth + 1")
                broken_imgs = page.evaluate(
                    "Array.from(document.querySelectorAll('img')).filter(i => i.complete && i.naturalWidth === 0).map(i => i.src)"
                )
                results.append({
                    "viewport": width,
                    "route": route,
                    "status": resp.status if resp else 0,
                    "horizontal_overflow": overflow,
                    "broken_images": broken_imgs,
                    "console_errors": console_errors,
                })
            ctx.close()
        browser.close()

    out_path = Path(args.out)
    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text(json.dumps(results, indent=2), encoding="utf-8")
    failures = [r for r in results if r["status"] >= 400 or r["horizontal_overflow"] or r["broken_images"] or r["console_errors"]]
    print(f"Checked {len(results)} route/viewport combinations; failures={len(failures)}; report={out_path}")
    if failures:
        raise SystemExit(1)

if __name__ == "__main__":
    main()
