# Design Direction - SIAKAD

## Design Read
Reading this as: Academic portal and multi-role administration system for general learners and university/institution bureau admins, in a soft modern editorial-academic style, dial ENERGY 2 / RHYTHM 2 / MOTION 2.

## Purpose Decisions (R-31)
- **Color Palette (R-01, R-29)**:
  - Canvas `#F7F8FA` and Surface `#FFFFFF`: soft cool-alabaster ground keeps long schedule tables and reading modules comfortable on the eyes without sterile pure-white glare.
  - Primary Core `#263B59` (Deep Slate-Navy): conveys academic authority and trust while pairing at 11.34:1 contrast with white text.
  - Secondary Soft Tint `#EDF2F7` / `#F4F1EA` (Warm Paper Tint): separates alternating landing sections and summary strips without heavy borders.
  - Deliberate Accent `#2B7A78` (Soft Sage-Teal, active tint `#E6F4F3` with `#164E4D` text): highlights the primary focal action (join Zoom class, active sidebar destination, primary CTA) at > 5:1 WCAG AA contrast.
- **Typography (R-06)**:
  - `Plus Jakarta Sans` (with `system-ui, -apple-system, sans-serif` fallback): clean geometric-humanist sans-serif designed for Indonesian and multi-script legibility across headings, forms, and dense schedule tables.
  - `IBM Plex Mono` (with `ui-monospace, monospace` fallback): restricted strictly to course codes (`IF-301`), timestamps, and JSON API/log snippets with `tabular-nums` alignment.
- **Layout & Rhythm (R-05, R-14)**:
  - Welcome page alternates an asymmetric split hero (editorial intro + live academic module schedule preview from database) with a two-column role workflow breakdown (User Portal vs `/admin` Bureau Control) and a practical Zoom + Flutter API readiness strip.
  - Dashboard and `/admin` views prioritize the user's primary task on each screen (active schedule + Zoom join on User Dashboard; scoped table + quick-add drawer/modal on Admin screens) rather than repeating identical 4-card stat rows everywhere.
- **Motion (R-19, MOTION 2)**:
  - Purposeful, soft transitions: 420ms `cubic-bezier(0.22, 1, 0.36, 1)` scroll-reveal entrance on landing sections, smooth focus/hover lift (2px), and gentle drawer/modal transitions.
  - Zero infinite pulse/bounce loops; all motion disables cleanly under `@media (prefers-reduced-motion: reduce)`.
- **Honest Assets (R-23, R-38)**:
  - Institution name and tagline are configurable via `APP_INSTITUTION` / Super Admin Settings so the system fits any campus or training institution once finalized.
  - Brand mark uses a clean geometric typographic monogram (`SK`) and user avatars use initials rather than invented photos or stock illustrations.
  - Zero fabricated counts, percentages, or testimonials; all dashboard figures reflect real database rows.
