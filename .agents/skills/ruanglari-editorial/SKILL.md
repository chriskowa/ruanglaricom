---
name: ruanglari-editorial
description: >-
  Official RuangLari editorial, publication, and content-driven UI/UX architecture guide
  (derived from RuangLari Journal 2027 brief). Use whenever building, redesigning, or auditing
  RuangLari Journal/Blog pages (/journal, /blog), Challenge or Event editorial landings,
  long-form article details, editorial component libraries, SEO structured data, or
  publication-grade reading experiences.
---

# RuangLari Editorial & Publication Guide

> *"Editorial running culture meets performance technology — a real running publication, never a generic SaaS blog or repeated card grid."*

This skill establishes the long-term art direction, information architecture, component modularity, SEO, accessibility, and performance standards for RuangLari's public editorial and content-driven surfaces (Journal/Blog, Challenge landings, Race guides, and future publication hubs).

For the complete verbatim source specification, CSS token table, and 23-component blueprint, read [references/journal-2027-brief.md](./references/journal-2027-brief.md).

---

## 1. Visual Direction & Theme System Alignment

### Editorial Art Direction
- **Tone**: Indonesian running culture paired with crisp athletic performance technology (training, road races, gear reviews, recovery, community stories).
- **Composition**: Use asymmetry and varied visual rhythm — **never** repeat identical rounded 3-column card grids across every section.
- **Visual Craft**: Oversized yet controlled display headlines, generous whitespace, fine hairline dividers, compact uppercase metadata (`tabular-nums`), and authentic running photography served responsively.

### Bridging Journal 2027 Tokens with RuangLari Core Standards (`AGENTS.md`)
All RuangLari pages MUST stay aligned with the Centralized Theme System (`resources/css/ruanglari-theme.css`) and `AGENTS.md` guardrails:
1. **Use Centralized Theme Tokens (`--rl-*`)**: Bind layout surfaces, borders, text, and accents to `AppSettings::resolvePageTheme(...)` (`data-rl-theme`, `data-rl-mode`) so Dark and Light presets stay consistent from `/admin/theme-settings`.
2. **Editorial Paper & Ink Reference Palette**: When building an editorial skin or light-paper theme preset, define official CSS variables in `resources/css/` (never arbitrary Tailwind `bg-[#...]` classes):
   - Ink surfaces: `#101713` (`--ink`), `#18221c` (`--ink-2`), `#294d3b` (`--forest`)
   - Paper canvases: `#f1f0e9` (`--paper`), `#e7e8df` (`--paper-2`), `#fbfcf7` (`--white`), `#9ba79e` (`--muted`)
   - Restrained accents: Lime (`#d5ff58` / `--rl-accent`) and selective athletic Orange (`#ff754e` / `#FF6B35`)
3. **Typography Alignment**:
   - **Platform Default (`AGENTS.md` Rule 10)**: Display/Headings `'Inter Tight', 'Sora', sans-serif`, Body `'Inter', 'Plus Jakarta Sans', sans-serif`, Metadata/Telemetry `'JetBrains Mono', monospace` (`font-variant-numeric: tabular-nums`).
   - **Standalone Journal 2027 Preset (opt-in via theme variables)**: `'Space Grotesk'` display, `'DM Sans'` body, `'DM Mono'` metadata — always controlled via CSS custom properties (`--rl-font-heading`, `--rl-font-body`, `--rl-mono`), never duplicate Google Fonts imports scattered in partials.
4. **Hard Anti-AI Rules**: Zero emojis, zero `emerald-*` classes/hexes, zero translucent `backdrop-blur` glassmorphism cards, `pt-0` page top padding, no floating pills above H1, and strict border-radius scale (`rounded-md`, `rounded-lg`, `rounded`; `rounded-full` for avatars only).

---

## 2. Information Architecture Blueprint

Keep landing and detail views under one shared editorial design system, navigation, and footer linking RuangLari's core ecosystem (**Race Calendar**, **Training Lab**, **Run Connect**, **Challenge**, and **Journal**).

### A. Editorial Landing Page (e.g. `/journal`, `/blog`, `/challenges`)
1. **Utility Strip & Shared Navigation**: Subtle brand publication strip + responsive desktop/mobile nav with active route state.
2. **Editorial Masthead**: Concise editorial headline (e.g. *"Stories for every stride."*) with short standfirst and working live search (filters title, excerpt, category).
3. **Cinematic Featured Story (Single Hero)**: Large high-contrast cover image (`fetchpriority="high"`), category, date, reading time, headline, excerpt, and direct CTA.
4. **Topic Filter Bar**: Horizontally scrollable category chips (`All stories`, `Training`, `Nutrition`, `Gear & Review`, `Race & Event`, `Recovery`, `Running Culture`) exposing accessible selected state (`aria-pressed` / `aria-current`) + Sort (`newest`, `most-read`).
5. **Asymmetric Editor's Picks**: 1 prominent large feature paired with 2 compact secondary stories (breaks uniform card repetition).
6. **Latest Stories List + Utility Sidebar**:
   - Main column: Readable horizontal editorial list rows (thumbnail, category, title, excerpt, date, reading time) with AJAX pagination or load-more (no full page reload).
   - Sidebar: Ranked Most-Read articles + contextual RuangLari cross-promotion (e.g. Training Lab or active Challenge).
7. **Newsletter, Complete Footer, Scroll Progress & Back-to-Top**: Validated newsletter endpoint, structured footer links, top scroll progress indicator, and smooth back-to-top button.

### B. Long-Form Detail Page (e.g. `/journal/{slug}`, `/blog/{slug}`)
1. **Breadcrumbs**: `Home / Journal / Category` (matching `BreadcrumbList` JSON-LD).
2. **Article Header**: Category label, display H1 title, standfirst/deck, author/reviewer attribution, publish & updated dates, reading time.
3. **Large Editorial Cover Image**: Explicit aspect ratio/dimensions (zero CLS), descriptive `alt`, optional photographer/source credit.
4. **Adaptive Reading Layout**:
   - **Desktop**: Sticky Table of Contents (`TableOfContents`) with scroll-spy active heading state.
   - **Mobile**: Compact collapsible TOC above the body so narrow screens remain comfortable to read.
5. **Rich Article Body Blocks**: Support lead paragraph, key-takeaway summary panel, clear H2/H3 hierarchy, images with captions, responsive data tables, callout boxes, blockquotes, natural lists, and source/disclaimer notes.
6. **Post-Article Experience**:
   - Reading Progress bar (`ReadingProgress`)
   - Share Controls (native Web Share API with copy-link clipboard fallback)
   - Accessible FAQ Accordion (`ArticleFAQ`)
   - Author & Reviewer Profile Card (`AuthorCard`)
   - Related Stories driven by category/tags (`RelatedArticles`)
   - Newsletter & Shared Site Footer

---

## 3. Component Modularity & Data Separation (Laravel Architecture)

Always keep content/data separate from presentation so views remain CMS-driven, testable, and reusable:

- **Shared Shell & Partials**: Organize Blade views into a clean layout shell + focused partials (`resources/views/<module>/sections/` or `partials/`) mapped to the component list in [references/journal-2027-brief.md](./references/journal-2027-brief.md) (`SiteHeader`, `Masthead`, `ArticleSearch`, `FeaturedStory`, `TopicFilter`, `EditorsPicks`, `ArticleList`/`ArticleRow`, `MostReadSidebar`, `TrainingLabPromo`, `NewsletterForm`, `Breadcrumbs`, `ArticleHeader`, `ArticleCover`, `ReadingProgress`, `TableOfContents`, `ArticleBody`, `ArticleFAQ`, `ShareControls`, `AuthorCard`, `RelatedArticles`, `BackToTop`, `SiteFooter`).
- **Editorial Content Schema / CMS Fields**:
  - Core: `slug` (stable; handle 404 & slug redirects gracefully), `category`, `title`, `deck`/`excerpt`, `body` (rich HTML/blocks), `image` + `image_credit`, `read_time`, `faqs` (JSON).
  - Authority & E-E-A-T: `author_id`/profile, `reviewer_name`/`role`, `published_at`, `updated_at`, `source_references`.
- **Interactive Controls (AJAX-First, Minimal JS)**:
  - Search, topic chips, sort, and pagination/load-more should fetch partial HTML/JSON without full page refresh, update browser URL (`history.replaceState`), and show a matched skeleton state.
  - Prefer lightweight vanilla JS + `IntersectionObserver` (avoid heavy animation libraries).

---

## 4. SEO, Performance & Accessibility Standards

### SEO & Discoverability
- Server-render `<title>`, `<meta name="description">`, `<link rel="canonical">`, Open Graph, and Twitter Card metadata per route.
- Output valid JSON-LD structured data: `Article` (on detail), `BreadcrumbList`, and `Organization`.
- Maintain XML sitemap, RSS feed, category landing pages, and tag/category-based related content.

### Performance
- Optimize LCP hero/cover image (`fetchpriority="high"`, explicit `width`/`height` or `aspect-*` to eliminate CLS).
- Lazy-load below-the-fold images (`loading="lazy"`) and serve responsive `srcset` / modern formats (WebP/AVIF) where available.
- Defer non-critical scripts and cache expensive listing/sidebar aggregates (invalidate on publish/update).

### Accessibility
- Semantic HTML landmarks (`<header>`, `<nav>`, `<main>`, `<article>`, `<aside>`, `<footer>`) and strict sequential heading levels (`h1` -> `h2` -> `h3`).
- Visible keyboard focus styles (`:focus-visible`) on all links, chips, inputs, accordions, and buttons.
- Accessible labels (`<label>`, `aria-label`, `aria-expanded`, `aria-live="polite"`) for search, topic filters, newsletter, TOC, and modals.
- Respect `@media (prefers-reduced-motion: reduce)` across all scroll/reveal/parallax effects.

---

## 5. Acceptance & Verification Checklist

Before completing any RuangLari editorial or publication task, verify:
1. Landing and detail pages feel like one cohesive publication sharing navigation, footer, and theme tokens.
2. Zero repetitive stock-template grids, zero emojis, zero `emerald-*`, and zero broken internal routes or missing image fallbacks.
3. All interactive controls (search, topic filter, sort, AJAX pagination, TOC scroll-spy, FAQ accordion, share/copy-link, newsletter) work cleanly on both desktop and narrow mobile screens.
4. Both Dark and Light theme presets render with ≥ 4.5:1 text contrast and clean surface separation.
5. Blade compilation, PHP syntax lint, and Vite production build (`npm run build`) succeed with zero errors.
