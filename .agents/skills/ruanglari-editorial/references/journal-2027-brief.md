# Reference Brief — RuangLari Journal 2027

> Archived verbatim from user specification (`ANTIGRAVITY_PROMPT.md`) as the long-term visual & architectural source of truth for RuangLari's editorial surfaces.

## Product goal

Create the Journal area for RuangLari: an Indonesian running ecosystem. The blog should feel like a premium running publication, not a generic SaaS blog or a repeated Bootstrap card grid. It should help runners discover useful stories, browse by topic, and read long-form articles comfortably.

## Required routes

1. `/journal` — Journal landing page.
2. `/journal/:slug` — Reusable article detail page.

Keep both pages under one shared design system and shared site navigation/footer.

## Information architecture

### Journal landing

- Small utility strip identifying RuangLari Journal.
- Shared RuangLari navigation with links to Race Calendar, Training Lab, Run Connect, and Journal.
- Editorial masthead: “Stories for every stride.” with a short introduction and working article search.
- One cinematic featured story with large image, category, date, reading time, headline, excerpt, and CTA.
- Horizontally scrollable topic filters: All stories, Training, Nutrition, Gear & Review, Race & Event, Recovery, Running Culture.
- Editor's picks in an asymmetric layout: one large feature plus two smaller stories.
- Latest stories in a readable list layout with image, category, title, excerpt, date, and reading time.
- Sidebar with most-read articles and a Training Lab cross-promotion.
- Newsletter signup, complete footer, scroll progress, and back-to-top control.

### Article detail

- Breadcrumbs: Home / Journal / Category.
- Category, title, deck, author, date, reading time.
- Large editorial cover image.
- Reading layout with sticky table of contents on desktop and a compact TOC on mobile.
- Article body supports lead paragraph, key-takeaway panel, H2/H3 sections, images with captions, data tables, callouts, quotes, lists, and disclaimer/source notes.
- Active TOC state based on scroll position.
- Share/copy-link controls.
- FAQ accordion.
- Author profile card.
- Related stories, newsletter, and footer.

## Visual direction

- Editorial running culture meets performance technology.
- Warm off-white paper canvas, deep forest/ink surfaces, restrained lime accents, occasional orange detail.
- Typography: Space Grotesk for display, DM Sans for body, DM Mono for metadata.
- Oversized but controlled headlines, generous whitespace, fine divider lines, compact uppercase metadata, photographic storytelling.
- Use asymmetry and varied content composition. Do not turn every section into identical rounded cards.
- Use photography that feels like real running culture: training, road races, shoes, recovery, and community. Prefer high-quality, licensed assets served responsively.

## Design tokens

```css
--ink: #101713;
--ink-2: #18221c;
--paper: #f1f0e9;
--paper-2: #e7e8df;
--white: #fbfcf7;
--muted: #9ba79e;
--lime: #d5ff58;
--orange: #ff754e;
--forest: #294d3b;
--display: 'Space Grotesk', sans-serif;
--body: 'DM Sans', sans-serif;
--mono: 'DM Mono', monospace;
```

## Component architecture suggestion

- `SiteHeader`
- `JournalMasthead`
- `ArticleSearch`
- `FeaturedStory`
- `TopicFilter`
- `EditorsPicks`
- `ArticleList`
- `ArticleRow`
- `MostReadSidebar`
- `TrainingLabPromo`
- `NewsletterForm`
- `SiteFooter`
- `Breadcrumbs`
- `ArticleHeader`
- `ArticleCover`
- `ReadingProgress`
- `TableOfContents`
- `ArticleBody`
- `ArticleFAQ`
- `ShareControls`
- `AuthorCard`
- `RelatedArticles`
- `BackToTop`

Keep article data separate from presentation. Content model fields: `slug`, `category`, `title`, `excerpt`, `date`, `readTime`, `author`, `image`, `body`, and `faqs`.

## Functional requirements

- Search filters article title, excerpt, and category.
- Topic chips filter by category and expose selected state accessibly.
- Sort supports newest and most-read.
- Load more or pagination works without a full page refresh.
- Article detail is driven by the slug route and CMS data.
- TOC links scroll to headings and highlight the active section.
- Newsletter form validates email and submits to a real endpoint in production.
- Share uses Web Share API where available and copy-link as fallback.
- Navigation works on mobile and desktop.
- Images are lazy-loaded below the fold and use responsive `srcset`/modern formats in production.

## Accessibility and performance

- Semantic landmarks and heading order.
- Keyboard-visible focus states.
- Proper labels for search, newsletter, and navigation controls.
- Useful image alt text.
- Respect `prefers-reduced-motion`.
- Avoid layout shift by setting image aspect ratios/dimensions.
- Minimize JavaScript and avoid heavy animation dependencies unless needed.
- Optimize LCP image and defer non-critical assets.

## SEO and CMS requirements

- Server-render article title, description, canonical URL, and social metadata.
- Add `Article`, `BreadcrumbList`, and `Organization` structured data.
- Add sitemap and RSS feed.
- Support category landing pages and related content based on tags/category.
- Keep slugs stable and handle 404/redirect behavior.
- Add editorial fields for author, reviewer, publish/update dates, source references, and featured image credits.

## Acceptance criteria

- Landing and article detail feel like one coherent publication.
- No generic stock-template repetition.
- All key controls work on desktop and mobile.
- Article content remains comfortable to read on narrow screens.
- No broken internal routes or missing image fallbacks.
- Sample data is clearly replaceable by CMS content.
- Build is deployable and passes accessibility, responsive, and performance checks.
