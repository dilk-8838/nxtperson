# NxtPerson Image Generation Manifest (`CR-014` — `FRONTEND-BATCH-E`)

Updated: 23 December 2026 (`FRONTEND-BATCH-E`).
**Status: 12 / 12 primary commercial photorealistic assets generated and converted to optimized WebP (`quality=84`).**
None are presented as actual NxtPerson employees, facilities, or completed projects.

## Completed Assets (`public/images/generated/`)

| Asset ID | Filename | Native Size | Aspect | Original | WebP | Savings | Used On |
|---|---|---:|---:|---:|---:|---:|---|
| `HERO-01` | `hero-agriculture.webp` | 1344×756 | 16:9 | 1,018,829 B | 259,928 B | 74.5% | Homepage Carousel Slide 1 |
| `HERO-02` | `hero-technology.webp` | 1344×756 | 16:9 | 534,142 B | 51,640 B | 90.3% | Carousel Slide 2, Vertical 02 Card, IT Overview & Products Heroes |
| `HERO-03` | `hero-packaging.webp` | 1344×756 | 16:9 | 511,532 B | 47,380 B | 90.7% | Carousel Slide 3, Vertical 03 Card, Packaging Overview & Products Heroes |
| `HERO-04` | `hero-collaboration.webp` | 1344×756 | 16:9 | 536,666 B | 59,136 B | 89.0% | Carousel Slide 4, Contact, Careers, Partner Network, Login Split Panel |
| `TECH-02` | `tech-cctv.webp` | 1152×864 | 4:3 | 547,923 B | 60,006 B | 89.0% | `/products/it#cctv` |
| `TECH-03` | `tech-pos.webp` | 1152×864 | 4:3 | 502,334 B | 45,588 B | 90.9% | `/products/it#pos` |
| `TECH-04` | `tech-firewall.webp` | 1152×864 | 4:3 | 569,933 B | 72,902 B | 87.2% | `/products/it#firewall` |
| `TECH-05` | `tech-led.webp` | 1152×864 | 4:3 | 609,504 B | 85,560 B | 86.0% | `/products/it#led` |
| `PACK-02` | `pack-bagasse.webp` | 1152×864 | 4:3 | 527,146 B | 50,150 B | 90.5% | `/products/food-packaging#bagasse` |
| `PACK-03` | `pack-paper.webp` | 1152×864 | 4:3 | 552,981 B | 64,250 B | 88.4% | `/products/food-packaging#paper` |
| `PACK-04` | `pack-aluminium.webp` | 1152×864 | 4:3 | 540,465 B | 65,336 B | 87.9% | `/products/food-packaging#aluminium` |
| `PACK-05` | `pack-disposables.webp` | 1152×864 | 4:3 | 519,649 B | 52,646 B | 89.9% | `/products/food-packaging#plastic` |
| `CORP-CAREERS` | `corp-careers.webp` | 1344×756 | 16:9 | 626,621 B | 87,064 B | 86.1% | `/careers` editorial hero |

**Totals (13 assets):** `7,597,725 B` (**7.25 MB**) → **`1,001,586 B` (978.1 KB)** — **`86.8%` total size reduction**.

## Pending Optional Asset (Model Quota HTTP 429 during Batch G)

- **`CORP-MEDIA` (`public/images/generated/corp-media.webp`)** — `/media` editorial hero (`1344×756` or `1920×1080`, `16:9`). Currently uses `hero-collaboration.webp` cleanly as fallback.
  - **Prompt:** `Photorealistic 16:9 widescreen editorial corporate photograph suitable for a company Media & Press Room header. Refined minimalist architectural corporate atrium and meeting gallery in deep midnight navy and warm daylight, subtle natural wood and glass reflections conveying credibility and transparency. Left 45% calm darker shadow for white headline overlay.`
  - **Negative:** `text, letters, logos, numbers, watermarks, cartoon.`

> Optional future upgrade: Replace hero `.webp` files in place with 1920×1080 or 2560×1440 masters if higher native resolution is desired for 4K displays.
