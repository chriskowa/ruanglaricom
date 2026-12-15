# RuangLari 2027 — Design System

## 1. Brand direction
**Editorial running culture × performance technology.** The interface should feel like a considered running publication and product ecosystem: confident, useful, tactile, and human. Prioritize strong photography, typography, purposeful data, and asymmetric composition over generic component grids.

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
| Blue | `#A7C7E7` | Supporting accent for community profile cards and discovery surfaces |

Use the page-level CSS variables already present in the homepage, Journal, and Race Calendar. Normalize naming only when touching a file; do not break existing styles.

## 3. Typography
- Display: **Space Grotesk**, 400–700. Use for headlines, large numbers, section titles, and prominent navigation.
- Body: **DM Sans**, 400–700. Use for paragraphs, controls, and supporting copy.
- Utility: **DM Mono**, 400–500. Use for labels, dates, race metadata, indices, and technical details.
- Use responsive `clamp()` sizing for major headings. Keep body line length comfortable, especially in article pages.

## 4. Layout and spacing
- Use a centered content container with a practical maximum width around 1240–1320px, consistent with the existing page.
- Build generous section spacing and clear transitions between light and dark surfaces.
- Prefer asymmetric editorial grids over repeated equal-card rows.
- Use large image crops with consistent aspect ratios and purposeful focal points.
- On mobile, collapse complex grids into a deliberate vertical reading order; avoid simply shrinking desktop layouts.

## 5. Component language
- Navigation: compact, sticky where appropriate, high contrast, clear active/hover states, accessible mobile menu.
- Buttons: strong solid lime primary, restrained outline/quiet secondary; visible focus and pressed states.
- Cards: use only when grouping meaningful content. Vary composition and scale; avoid repetitive generic card stacks.
- Metadata: uppercase or mono labels with clear hierarchy; never rely on color alone.
- Data visualization: keep labels and units explicit; do not invent real-world data.
- Photography: documentary/editorial running imagery, natural light, authentic movement, diverse runners, and relevant local context where available.

## 6. Motion
- Use subtle reveal, fade/translate, stagger, hover lift, and restrained parallax only when they reinforce hierarchy.
- Keep transitions short and purposeful; avoid constant motion and excessive scroll hijacking.
- Respect `prefers-reduced-motion: reduce` and provide a static equivalent.

## 7. Content voice
- Confident, active, inclusive, and practical.
- Blend concise English product labels with natural Indonesian explanatory copy where appropriate.
- Avoid exaggerated claims such as guaranteed performance improvements.
- Distinguish demo data from verified event information.

## 8. Image and asset rules
- Existing prototypes use Unsplash CDN images and Google Fonts. Internet access is required for those assets.
- Use `loading="lazy"` for below-the-fold images and explicit dimensions/aspect ratios to reduce layout shift.
- Add useful alt text for meaningful imagery; use empty alt text for purely decorative images.
- Before production launch, verify image licenses and replace demo imagery with approved brand assets.
