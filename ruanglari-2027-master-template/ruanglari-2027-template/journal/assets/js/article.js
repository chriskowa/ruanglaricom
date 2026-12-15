(() => {
  const articles = window.RL_ARTICLES || [];
  const params = new URLSearchParams(window.location.search);
  const slug = params.get('slug') || 'aerobic-base';
  const article = articles.find(item => item.slug === slug) || articles.find(item => item.slug === 'aerobic-base') || articles[0];
  if (!article) return;

  const setText = (id, value) => { const el = document.getElementById(id); if (el && value) el.textContent = value; };
  setText('crumbCategory', article.categoryLabel || article.category);
  setText('articleCategory', article.categoryLabel || article.category);
  setText('articleTitle', article.title);
  setText('articleDeck', article.excerpt);
  setText('articleAuthor', article.author || 'RuangLari Editorial');
  setText('articleDate', article.date);
  setText('articleReadTime', article.readTime);
  setText('authorCardName', article.author || 'RuangLari Editorial');
  document.title = `${article.title} — RuangLari Journal`;
  const description = document.querySelector('meta[name="description"]');
  if (description) description.content = article.excerpt;
  const cover = document.getElementById('articleCover');
  cover.src = article.image;
  cover.alt = article.imageAlt || article.title;

  const fallbackBody = `
    <p class="article-lead">${article.excerpt}</p>
    <div class="takeaways"><div class="takeaways-label">THE SHORT VERSION</div><h3>Mulai dari hal yang paling penting</h3><ul><li>Pahami tujuan yang ingin kamu capai sebelum memilih strategi.</li><li>Sesuaikan pilihan dengan pengalaman, kondisi, dan rutinitasmu.</li><li>Gunakan catatan latihan untuk mengevaluasi progres dari waktu ke waktu.</li></ul></div>
    <h2 id="the-context">Memahami konteksnya</h2><p>${article.excerpt} Dalam perjalanan lari, keputusan terbaik jarang datang dari satu angka atau satu rekomendasi. Pertimbangkan kebutuhan, pengalaman, dan situasi yang sedang kamu hadapi.</p>
    <h2 id="what-to-consider">Hal yang perlu dipertimbangkan</h2><p>Mulailah dari tujuan yang jelas, lalu perhatikan detail yang paling relevan. Buat perubahan secara bertahap dan catat bagaimana tubuh atau rutinitasmu merespons. Cara ini membantu kamu membedakan tren yang berguna dari perubahan sesaat.</p>
    <div class="article-note"><span class="note-mark">RL / FIELD NOTE</span><p><strong>Keep it personal.</strong> Pengalaman setiap pelari berbeda. Jadikan panduan sebagai titik awal, lalu sesuaikan dengan kebutuhan dan konteksmu.</p></div>
    <h2 id="put-it-into-practice">Menerapkannya dalam rutinitas</h2><p>Pilih satu hal yang bisa kamu lakukan minggu ini. Buat target yang realistis, jalankan secara konsisten, dan evaluasi setelah beberapa sesi. Tidak perlu mengubah semuanya sekaligus.</p>
    <h2 id="keep-learning">Terus belajar dari proses</h2><p>Catatan kecil dari latihan, race, dan pemulihan akan membantu membangun pemahaman yang lebih baik. Kembali ke dasar ketika dibutuhkan, dan beri ruang untuk berkembang sesuai ritmemu sendiri.</p>
    <div class="article-disclaimer">Artikel ini merupakan contoh konten untuk demonstrasi template RuangLari Journal. Naskah final perlu melalui proses editorial dan verifikasi sebelum dipublikasikan.</div>`;

  const body = document.getElementById('articleBody');
  body.innerHTML = article.body || fallbackBody;

  const toc = document.getElementById('tableOfContents');
  const headings = [...body.querySelectorAll('h2')];
  toc.innerHTML = headings.map(h => `<a href="#${h.id}">${h.textContent}</a>`).join('');
  const tocLinks = [...toc.querySelectorAll('a')];
  const headingObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        tocLinks.forEach(link => link.classList.toggle('active', link.getAttribute('href') === `#${entry.target.id}`));
      }
    });
  }, { rootMargin: '-18% 0px -70% 0px', threshold: 0 });
  headings.forEach(h => headingObserver.observe(h));

  const faqList = document.getElementById('faqList');
  const faqs = article.faqs || [
    { q: `Apa poin utama dari artikel “${article.title}”?`, a: article.excerpt },
    { q: 'Bagaimana cara mulai menerapkannya?', a: 'Mulailah dari satu langkah kecil yang realistis, lalu evaluasi setelah beberapa sesi. Sesuaikan dengan pengalaman dan kebutuhanmu.' }
  ];
  faqList.innerHTML = faqs.map(f => `<details class="faq-item"><summary>${f.q}</summary><p>${f.a}</p></details>`).join('');

  const relatedGrid = document.getElementById('relatedGrid');
  const related = articles.filter(a => a.slug !== article.slug).slice(0, 3);
  relatedGrid.innerHTML = related.map(a => `<a class="related-card" href="article.html?slug=${encodeURIComponent(a.slug)}"><img src="${a.image}" alt="${a.imageAlt || a.title}" loading="lazy"><div class="related-copy"><span class="category">${a.categoryLabel || a.category}</span><h3>${a.title}</h3><div class="row-meta">${a.date.toUpperCase()} <i></i> ${a.readTime.toUpperCase()}</div></div></a>`).join('');

  const copyButton = document.getElementById('copyLink');
  copyButton?.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(window.location.href);
      copyButton.textContent = 'Copied ✓';
      setTimeout(() => copyButton.textContent = 'Copy link', 1800);
    } catch {
      copyButton.textContent = 'Copy unavailable';
      setTimeout(() => copyButton.textContent = 'Copy link', 1800);
    }
  });
  const shareButton = document.getElementById('shareNative');
  shareButton?.addEventListener('click', async () => {
    if (navigator.share) {
      try { await navigator.share({ title: article.title, text: article.excerpt, url: window.location.href }); } catch { /* user dismissed */ }
    } else {
      copyButton?.click();
    }
  });
})();
