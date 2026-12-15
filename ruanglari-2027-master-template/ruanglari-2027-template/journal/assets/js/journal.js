(() => {
  const articles = window.RL_ARTICLES || [];
  const featured = articles.find(a => a.featured) || articles[0];
  const featuredPhoto = document.getElementById('featuredPhoto');
  const featuredTitle = document.getElementById('featuredTitle');
  const featuredExcerpt = document.getElementById('featuredExcerpt');
  const featuredMeta = document.getElementById('featuredMeta');
  const featuredStory = document.getElementById('featuredStory');

  if (featured) {
    featuredPhoto.style.backgroundImage = `url('${featured.image}')`;
    featuredTitle.textContent = featured.title;
    featuredExcerpt.textContent = featured.excerpt;
    featuredMeta.innerHTML = `<span>${featured.categoryLabel || featured.category}</span><span class="sep"></span><span>${featured.date}</span><span class="sep"></span><span>${featured.readTime}</span>`;
    featuredStory.href = `article.html?slug=${encodeURIComponent(featured.slug)}`;
  }

  const list = document.getElementById('articleList');
  const search = document.getElementById('articleSearch');
  const topicList = document.getElementById('topicList');
  const sortSelect = document.getElementById('sortSelect');
  const loadMore = document.getElementById('loadMore');
  const resultCount = document.getElementById('resultCount');
  const emptyState = document.getElementById('emptyState');
  const trending = document.getElementById('trendingList');
  let activeCategory = 'All';
  let visibleCount = 4;
  let filtered = articles.filter(a => a.slug !== featured.slug);

  const cardTemplate = article => `
    <a class="article-row" href="article.html?slug=${encodeURIComponent(article.slug)}">
      <div class="article-thumb"><img src="${article.image}" alt="${article.imageAlt || article.title}" loading="lazy"></div>
      <div class="article-row-copy">
        <span class="category">${article.categoryLabel || article.category}</span>
        <h3>${article.title}</h3>
        <p>${article.excerpt}</p>
        <div class="row-meta"><span>${article.date.toUpperCase()}</span><i></i><span>${article.readTime.toUpperCase()}</span><span class="row-arrow">↗</span></div>
      </div>
    </a>`;

  const render = () => {
    const query = (search?.value || '').trim().toLowerCase();
    let items = articles.filter(a => a.slug !== featured.slug);
    if (activeCategory !== 'All') items = items.filter(a => a.category === activeCategory);
    if (query) items = items.filter(a => `${a.title} ${a.excerpt} ${a.category} ${a.categoryLabel}`.toLowerCase().includes(query));
    if (sortSelect?.value === 'popular') items.sort((a, b) => parseFloat(b.views) - parseFloat(a.views));
    else items.sort((a, b) => b.dateISO.localeCompare(a.dateISO));
    filtered = items;
    const shown = items.slice(0, visibleCount);
    list.innerHTML = shown.map(cardTemplate).join('');
    resultCount.textContent = `Latest / ${items.length.toString().padStart(2, '0')} stories`;
    emptyState.classList.toggle('show', items.length === 0);
    loadMore.style.display = items.length > visibleCount ? 'inline-flex' : 'none';
  };

  topicList?.querySelectorAll('.topic-chip').forEach(button => {
    button.addEventListener('click', () => {
      topicList.querySelectorAll('.topic-chip').forEach(chip => {
        chip.classList.remove('active');
        chip.setAttribute('aria-pressed', 'false');
      });
      button.classList.add('active');
      button.setAttribute('aria-pressed', 'true');
      activeCategory = button.dataset.category;
      visibleCount = 4;
      render();
    });
  });
  search?.addEventListener('input', () => { visibleCount = 4; render(); });
  sortSelect?.addEventListener('change', render);
  loadMore?.addEventListener('click', () => { visibleCount += 3; render(); });

  if (trending) {
    const popular = [...articles].sort((a, b) => parseFloat(b.views) - parseFloat(a.views)).slice(0, 3);
    trending.innerHTML = popular.map(a => `<li><a href="article.html?slug=${encodeURIComponent(a.slug)}">${a.title}<small>${a.category} · ${a.views} reads</small></a></li>`).join('');
  }
  render();
})();
