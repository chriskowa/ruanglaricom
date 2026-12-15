---
name: ruanglari-design-system
description: Applies, audits, and extends the RuangLari 2027 visual identity, design tokens, typography, layout rhythm, responsive patterns, and interaction language. Use when styling any RuangLari page or when visual consistency needs to be restored.
---

# RuangLari Design System

Use this skill when creating or restyling any RuangLari page.

## Required context
1. Read the repository `AGENTS.md` and `DESIGN_SYSTEM.md`.
2. Inspect at least one existing page that is closest to the requested work.
3. Preserve the existing brand tokens unless a documented design decision requires a new token.

## Visual rules
- Keep the direction editorial running culture × performance technology.
- Use the established palette: ink `#101713`, forest `#294D3B`, paper `#F1F0E9`, lime `#D5FF58`, orange `#FF754E`.
- Use Space Grotesk for display, DM Sans for body, DM Mono for metadata.
- Build strong hierarchy and generous whitespace. Vary composition; do not repeat identical card grids.
- Use purposeful photography and asymmetric editorial layouts. Avoid generic SaaS gradients and decorative UI with no user value.
- Use lime as a deliberate action/highlight color, not as a full-page fill. Use orange sparingly.

## Implementation protocol
1. Reuse existing CSS variables and components where possible.
2. Add a new token only when it solves a real design need; document it in `DESIGN_SYSTEM.md`.
3. Keep motion restrained and honor `prefers-reduced-motion`.
4. Check contrast, visible focus, mobile reading order, and content density.
5. Keep all copy and sample data honest; never turn demo metrics into official claims.

## Finish criteria
The page must look like part of RuangLari without copying another page's layout mechanically. Update documentation if the shared design system changes.
