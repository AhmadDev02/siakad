# Design Direction - SIAKAD

## Design Read
Reading this as: Kinetic academic portal and bureau administration workspace, in a modern sky-blue editorial style with dual Light and Dark modes, dial ENERGY 3 / RHYTHM 3 / MOTION 2.

## Purpose Decisions (R-31)
- **Color Palette (R-01, R-29, R-34)**:
  - Light Mode: Cool ice canvas `#F4F8FC`, crisp white surfaces `#FFFFFF`, sky-tinted alternate bands `#EAF2FB`, deep ink `#0F1E33` (15.70:1), muted slate `#465A73` (7.07:1).
  - Dark Mode: Deep midnight slate `#0B1320`, elevated cards `#111C2E` and `#16243A`, primary ink `#F1F6FC` (17.13:1), muted `#A6B8CE` (8.43:1).
  - Primary Accent (Biru Muda): `#38BDF8` paired with `#082038` ink on filled interactive controls (7.69:1), complemented by `#0369A1` in Light Mode (5.93:1 with white) and `#7DD3FC` links in Dark Mode (10.25:1).
- **Typography (R-06)**:
  - `Space Grotesk` for headings and display titles: geometric modernity inspired by kinetic editorial templates without oversized bloat.
  - `Plus Jakarta Sans` for body copy, forms, and dense tables at a balanced `14.5px` base and `14px` control text (`13px` labels) so inputs never feel oversized.
  - `IBM Plex Mono` exclusively for course codes, time ranges, and REST API endpoints.
- **Layout & Navigation (R-05, R-24)**:
  - Public navbar exposes only user-facing links plus Theme Toggle and a single right-aligned `Masuk` button; registration lives inside `/login`, and `/admin` is never advertised on public pages.
  - Public footer carries only brand copyright (`ahdev02`) and two real legal routes (`/kebijakan-umum`, `/ketentuan`), avoiding repeated navbar links.
  - Admin and User app shells pin the left sidebar (`position: sticky; top: 0; height: 100dvh`) on desktop so scrolling content never drags the sidebar down.
- **Motion (R-19, MOTION 2)**:
  - Staggered hero entrance, interactive showcase slide switcher, smooth hover elevation, and a pausable academic module ticker strip, all honoring `prefers-reduced-motion: reduce`.
