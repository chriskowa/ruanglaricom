# RuangLari 2027 — Design System Reference

> Archived from `ruanglari-2027-master-template/ruanglari-2027-template/DESIGN_SYSTEM.md` for permanent workspace reference.

## 1. Brand direction
**Editorial running culture x performance technology.** The interface should feel like a considered running publication and product ecosystem: confident, useful, tactile, and human. Prioritize strong photography, typography, purposeful data, and asymmetric composition over generic component grids.

## 2. Core design tokens

| Token | Value | Usage |
|---|---|---|
| Ink | `#101713` | Primary dark background / text |
| Ink 2 | `#18221C` | Raised dark surfaces |
| Ink 3 | `#202C24` / `#243128` | Secondary dark surfaces |
| Paper | `#F1F0E9` | Main light canvas |
| Paper 2 | `#E7E8DF` / `#E6E8DF` | Secondary light canvas |
| White | `#FBFCF7` | High-contrast text / cards |
| Muted | `#9BA79E` | Secondary text on dark |
| Muted dark | `#657168` / `#69756B` | Secondary text on light |
| Lime | `#D5FF58` | Primary accent / action / performance |
| Orange | `#FF754E` | Secondary accent / energy / highlights |
| Forest | `#294D3B` | Brand green / deep accent |

## 3. Typography
- Display: **Space Grotesk**, 400-700 (editorial-2027 preset) / **Inter Tight**, 600-800 (platform default).
- Body: **DM Sans**, 400-700 (editorial-2027 preset) / **Inter**, 400-700 (platform default).
- Utility: **DM Mono**, 400-500 (editorial-2027 preset) / **JetBrains Mono**, 500-700 (platform default).
- Use responsive `clamp()` sizing for major headings. Keep body line length comfortable, especially in article pages.

## 4. Layout and spacing
- Centered content container around `1240px-1320px`.
- Generous section spacing and clear transitions between light and dark surfaces.
- Prefer asymmetric editorial grids over repeated equal-card rows.
- Large image crops with consistent aspect ratios and purposeful focal points.
- Collapse complex grids on mobile into a deliberate vertical reading order.

## 5. Component language & motion
- Navigation: compact, sticky, high contrast, clear active/hover states, accessible mobile menu.
- Buttons: strong solid lime primary, restrained outline/quiet secondary; visible focus and pressed states.
- Metadata: uppercase or mono labels with clear hierarchy; never rely on color alone.
- Motion: subtle reveal, stagger, restrained hover lift; always honor `prefers-reduced-motion: reduce`.

## 6. Content voice & honesty
- Confident, active, inclusive, and practical.
- Blend concise English product labels with natural Indonesian explanatory copy where appropriate.
- Never invent official race dates, ticket prices, sponsor relationships, participant counts, or testimonials.
