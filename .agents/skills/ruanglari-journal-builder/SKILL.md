---
name: ruanglari-journal-builder
description: Creates and extends RuangLari Journal/Blog experiences (/blog, /blog/{slug}, category archives) including editorial landing pages, AJAX search/filters, asymmetric editor's picks, and long-form article detail pages with sticky TOC, FAQ, and SEO structured data.
---

# RuangLari Journal Builder

Use for RuangLari Blog/Journal landing (`/blog`), category archives (`/blog/category/{slug}`), search, and long-form article details (`/blog/{slug}`).

## Read First
- `.agents/AGENTS.md`
- `.agents/skills/ruanglari-design-system/SKILL.md`
- `.agents/skills/ruanglari-editorial/SKILL.md`
- `app/Http/Controllers/BlogController.php`, `resources/views/blog/index.blade.php`, `resources/views/blog/partials/results.blade.php`, and `resources/views/blog/show.blade.php`.

## Editorial Landing Requirements (`/blog`)
- Editorial masthead with concise introduction and live AJAX search (filters title, excerpt, category without full reload).
- One cinematic Featured Story with large cover image, category, date, reading time, headline, excerpt, and direct CTA.
- Horizontally scrollable topic/category filters exposing accessible active state + sort control (`latest`, `popular`).
- Asymmetric Editor's Picks (1 large feature + 2 compact stories) when browsing page 1 without active search.
- Readable horizontal list layout (`Latest Stories`) paired with Sidebar (`Most-Read` numbered list + contextual Training Lab / Challenge promo).
- Clear empty state with filter reset, AJAX pagination, and zero repeated generic card grids.

## Article Detail Requirements (`/blog/{slug}`)
- Breadcrumbs (`Beranda / Blog / Kategori`), category label, display H1, deck/excerpt, author byline, publish/update date, reading time, and full-width editorial cover image (`fetchpriority="high"`).
- 3-column desktop reading layout: Sticky Table of Contents (auto-generated from H2/H3 with IntersectionObserver scroll-spy) + comfortable readable body measure + contextual sidebar rail (collapsible TOC on mobile).
- Reading progress bar, Share/Copy-Link controls (Web Share API + clipboard fallback), Author card, Related Stories, and contextual upcoming races/tools promo.
- Preserve existing bilingual support (`localized_title`, `localized_content`), SEO meta tags, canonical URL, and JSON-LD (`CollectionPage`, `Article`, `BreadcrumbList`).

## Finish Criteria
Verify AJAX search/category/sort/pagination, article slug rendering, TOC anchor scrolling, mobile reading width, Dark & Editorial 2027 contrast, and zero broken routes or image fallbacks.
