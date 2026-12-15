---
name: ruanglari-journal-builder
description: Creates and extends RuangLari Journal experiences including editorial landing pages, category listings, author pages, search, and long-form article detail pages with SEO-aware content structure.
---

# RuangLari Journal Builder

Use for Journal landing, category, search, author, article detail, and editorial components.

## Read first
- `AGENTS.md`
- `DESIGN_SYSTEM.md`
- `docs/CONTENT_MODELS.md`
- Existing `journal/index.html`, `journal/article.html`, `journal/assets/css/journal.css`, and relevant JS modules.

## Editorial landing requirements
- Feature one lead story with a strong editorial hierarchy.
- Include search and category filters with clear empty states.
- Vary article composition: lead story, editor picks, latest stories, popular reads, and contextual modules.
- Avoid a repeated grid of identical cards.

## Article detail requirements
- Include title, dek, category, author, published date, reading time, and cover image.
- Use a readable article measure and clear H2/H3 hierarchy.
- Provide a table of contents for long articles, reading progress, share actions, and related stories where useful.
- Use semantic figures/captions, blockquotes, lists, and data tables when they improve comprehension.
- Keep claims evidence-based. Do not invent citations, medical claims, training prescriptions, or author credentials.

## Content and SEO
- Use one clear H1, meaningful page title, meta description, canonical strategy, descriptive slug, and Open Graph image metadata.
- Keep article content in a structured content model where possible; do not hardwire repeated article data into layout markup.
- Preserve internal links between Journal, Race Calendar, and homepage.
- Label demo articles and placeholder authors where content is illustrative.

## Finish criteria
Test article slug loading, TOC anchors, search/filter behavior, mobile reading width, keyboard access, and related-story links. Update the content model documentation when fields change.
