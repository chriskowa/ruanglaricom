(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const escapeHTML = (value = '') => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

  const runnerData = {
    you: { name: 'Runner Baru', city: 'Your running space', level: 'New runner', goal: 'Find your rhythm', mileage: '0', pace: '—', gender: 'all', avatar: '', bio: 'Mulai dari satu langkah. Temukan ritme dan komunitas yang membuatmu terus bergerak.' },
    alya: { name: 'Alya Putri', city: 'Bandung, Jawa Barat', level: 'Beginner', goal: '10K', mileage: '24.8', pace: '6:18', gender: 'women', avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=140&h=140&fit=crop&crop=faces', bio: 'Building consistency one easy run at a time. Morning miles, coffee stops, and weekend long runs.' },
    raka: { name: 'Raka Mahendra', city: 'Jakarta Selatan', level: 'Intermediate', goal: 'Half Marathon', mileage: '42.5', pace: '5:32', gender: 'men', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=140&h=140&fit=crop&crop=faces', bio: 'Tempo sessions, city loops, and learning to run with purpose. Chasing a stronger half marathon.' },
    naya: { name: 'Naya Putri', city: 'Surabaya, Jawa Timur', level: 'Beginner', goal: '5K', mileage: '18.2', pace: '7:02', gender: 'women', avatar: 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=140&h=140&fit=crop&crop=faces', bio: 'Running feels better together. Looking for kind people and easy weekend miles around Surabaya.' },
    dimas: { name: 'Dimas Arya', city: 'Yogyakarta', level: 'Advanced', goal: 'Marathon', mileage: '58.0', pace: '5:48', gender: 'men', avatar: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=140&h=140&fit=crop&crop=faces', bio: 'Long-run enthusiast. Road, trail, and patient training blocks. Current focus: marathon endurance.' },
    salsa: { name: 'Salsa Amanda', city: 'Malang, Jawa Timur', level: 'Intermediate', goal: '10K', mileage: '31.4', pace: '6:02', gender: 'women', avatar: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=140&h=140&fit=crop&crop=faces', bio: 'Finding my pace through recovery runs, strength work, and supportive women-run communities.' },
    fajar: { name: 'Fajar Ramadhan', city: 'Jakarta Pusat', level: 'Intermediate', goal: 'Half Marathon', mileage: '36.6', pace: '5:46', gender: 'men', avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=140&h=140&fit=crop&crop=faces', bio: 'Track sessions, pace control, and steady progress. Always up for a structured workout.' },
    sunday: { name: 'Sunday Miles Club', city: 'Bandung', level: 'Community', goal: 'All distances', mileage: '—', pace: 'Easy', gender: 'all', avatar: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=140&h=140&fit=crop&crop=faces', bio: 'A welcoming community for easy miles, coffee stops, and making running friends.' }
  };

  const storyData = {
    you: { name: 'Your story', initials: 'RL', image: 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=900&q=85', caption: 'Every run begins somewhere. Share a moment from your next mile.' },
    alya: { name: 'Alya Putri', initials: 'AP', image: 'https://images.unsplash.com/photo-1476480862126-209bfaa8edc8?w=900&q=85', caption: 'A quiet morning, a clear mind, and six good kilometers.' },
    raka: { name: 'Raka Mahendra', initials: 'RM', image: 'https://images.unsplash.com/photo-1533561052604-c3beb6d55b8d?w=900&q=85', caption: 'Tempo day. Smooth, controlled, and done.' },
    naya: { name: 'Naya Putri', initials: 'NP', image: 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=900&q=85', caption: 'Good company makes the miles feel lighter.' },
    dimas: { name: 'Dimas Arya', initials: 'DA', image: 'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=900&q=85', caption: 'Long run done. Recovery starts now.' },
    sunday: { name: 'Sunday Miles Club', initials: 'SM', image: 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=900&q=85', caption: 'Weekend miles are better when shared.' }
  };

  const followed = new Set(['alya', 'raka']);
  let activeView = 'feed';
  let activeFeedFilter = 'for-you';
  let activePostType = 'all';
  let selectedRunner = 'you';
  let composerImageUrl = '';
  let toastTimer;

  const toast = (message) => {
    const node = $('#toast');
    if (!node) return;
    node.innerHTML = message;
    node.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { node.hidden = true; }, 2600);
  };

  const updateFollowUI = () => {
    $$('[data-follow]').forEach(button => {
      const id = button.dataset.follow;
      const isFollowing = followed.has(id);
      button.classList.toggle('is-following', isFollowing);
      button.classList.toggle('following', isFollowing);
      button.setAttribute('aria-pressed', String(isFollowing));
      if (button.classList.contains('mini-follow')) {
        button.textContent = isFollowing ? '✓' : '+';
        button.setAttribute('aria-label', `${isFollowing ? 'Unfollow' : 'Follow'} ${runnerData[id]?.name || 'runner'}`);
      } else {
        button.innerHTML = isFollowing ? 'Following <span>✓</span>' : 'Follow <span>+</span>';
      }
    });
    $('#followingCount').textContent = String(followed.size);
    $('#profileFollowingCount').textContent = String(followed.size);
  };

  const setView = (view) => {
    const validViews = ['feed', 'discover', 'leaderboard', 'groups', 'challenges'];
    if (!validViews.includes(view)) view = 'feed';
    activeView = view;
    const titles = {
      feed: ['The running feed', 'THE COMMUNITY SPACE'],
      discover: ['Find your running people', 'RUNNER DISCOVERY'],
      leaderboard: ['Community leaderboard', 'WEEKLY COMMUNITY PULSE'],
      groups: ['Find your crew', 'RUNNING GROUPS'],
      challenges: ['Shared challenges', 'COMMUNITY CHALLENGES']
    };
    $('#viewTitle').innerHTML = `${titles[view][0]}<span>.</span>`;
    $('.view-kicker').textContent = titles[view][1];
    $$('.view-panel').forEach(panel => {
      const active = panel.id === `${view}View`;
      panel.hidden = !active;
      panel.classList.toggle('active', active);
    });
    $$('[data-view-target]').forEach(link => {
      const active = link.dataset.viewTarget === view;
      link.classList.toggle('active', active);
      if (link.matches('.top-link')) {
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
      }
    });
    $('.top-nav').classList.remove('open');
    $('#mobileMenu').setAttribute('aria-expanded', 'false');
    $('#mobileMenu').setAttribute('aria-label', 'Buka navigasi');
    $('#mobileMenu').textContent = '☰';
    window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    if (view === 'leaderboard') renderLeaderboard('week');
  };

  const getFeedCards = () => $$('.post-card', $('#feedList'));
  const applyFeedFilters = () => {
    let visible = 0;
    getFeedCards().forEach(card => {
      const author = card.dataset.author;
      const typeMatch = activePostType === 'all' || card.dataset.postType === activePostType;
      const followMatch = activeFeedFilter !== 'following' || followed.has(author) || author === 'you';
      const show = typeMatch && followMatch;
      card.hidden = !show;
      if (show) visible += 1;
    });
    const loadMore = $('#loadMore');
    loadMore.textContent = visible ? 'You\'re all caught up —' : 'Belum ada aktivitas untuk filter ini.';
  };

  const updateFeedFilterUI = () => {
    $$('[data-feed-filter]').forEach(button => {
      const active = button.dataset.feedFilter === activeFeedFilter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    applyFeedFilters();
  };

  const openProfile = (id) => {
    const data = runnerData[id] || runnerData.you;
    selectedRunner = id;
    $('#profileDialogName').innerHTML = `${escapeHTML(data.name)}<span>.</span>`;
    $('#profileDialogCity').textContent = `${data.city} / ${data.level}`;
    $('#profileDialogBio').textContent = data.bio;
    $('#profileDialogMileage').textContent = data.mileage;
    $('#profileDialogPace').textContent = data.pace;
    $('#profileDialogGoal').textContent = data.goal;
    const avatar = $('#profileDialogAvatar');
    if (data.avatar) { avatar.src = data.avatar; avatar.alt = `Foto profil ${data.name}`; avatar.style.display = 'block'; }
    else { avatar.src = ''; avatar.alt = ''; avatar.style.display = 'none'; }
    const followButton = $('#profileDialogFollow');
    followButton.hidden = id === 'you' || id === 'sunday';
    followButton.innerHTML = followed.has(id) ? 'Following <span>✓</span>' : 'Follow <span>+</span>';
    followButton.classList.toggle('is-following', followed.has(id));
    if (typeof $('#profileDialog').showModal === 'function') $('#profileDialog').showModal();
    else toast('Profil contoh dibuka.');
  };

  const openStory = (id) => {
    const data = storyData[id] || storyData.alya;
    $('#storyName').textContent = data.name;
    $('#storyAvatar').textContent = data.initials;
    $('#storyDialogImage').src = data.image;
    $('#storyDialogImage').alt = `Community story dari ${data.name}`;
    $('#storyDialogCaption').textContent = data.caption;
    if (typeof $('#storyDialog').showModal === 'function') $('#storyDialog').showModal();
    else toast('Story preview dibuka.');
  };

  const renderLeaderboard = (period = 'week') => {
    const runners = [
      { id: 'dimas', km: period === 'week' ? '58.0' : '214.6' },
      { id: 'raka', km: period === 'week' ? '42.5' : '168.2' },
      { id: 'fajar', km: period === 'week' ? '36.6' : '142.8' },
      { id: 'salsa', km: period === 'week' ? '31.4' : '118.5' },
      { id: 'alya', km: period === 'week' ? '24.8' : '96.4' },
      { id: 'naya', km: period === 'week' ? '18.2' : '74.1' }
    ];
    $('#leaderboardList').innerHTML = runners.map((entry, index) => {
      const runner = runnerData[entry.id];
      return `<button class="leaderboard-row" type="button" data-profile="${entry.id}"><span class="leaderboard-rank ${index < 3 ? 'top-rank' : ''}">${String(index + 1).padStart(2, '0')}</span><img src="${runner.avatar}" alt=""><span class="leaderboard-runner"><b>${escapeHTML(runner.name)}</b><small>${escapeHTML(runner.city)} · ${escapeHTML(runner.goal)}</small></span><span class="leaderboard-mileage"><b>${entry.km}</b><small>KM / ${period === 'week' ? 'WEEK' : 'MONTH'}</small></span></button>`;
    }).join('');
    $$('[data-leader-period]').forEach(button => button.classList.toggle('active', button.dataset.leaderPeriod === period));
  };

  const filterRunners = () => {
    const query = ($('#runnerSearch').value || '').trim().toLowerCase();
    const city = $('#cityFilter').value;
    const goal = $('#goalFilter').value;
    const gender = $('#genderFilter').value;
    let count = 0;
    $$('.runner-card').forEach(card => {
      const data = runnerData[card.dataset.runner];
      const queryMatch = !query || `${data.name} ${data.city} ${data.goal}`.toLowerCase().includes(query);
      const cityMatch = city === 'all' || data.city.toLowerCase().includes(city.toLowerCase());
      const goalMatch = goal === 'all' || data.goal === goal;
      const genderMatch = gender === 'all' || data.gender === gender;
      const visible = queryMatch && cityMatch && goalMatch && genderMatch;
      card.hidden = !visible;
      if (visible) count += 1;
    });
    $('#runnerResultCount').textContent = String(count).padStart(2, '0');
    $('#runnerEmpty').hidden = count > 0;
    $('#runnerGrid').hidden = count === 0;
  };

  const resetRunnerFilters = () => {
    $('#runnerSearch').value = '';
    $('#cityFilter').value = 'all';
    $('#goalFilter').value = 'all';
    $('#genderFilter').value = 'all';
    filterRunners();
  };

  const makeComment = (name, text) => {
    const item = document.createElement('div');
    item.className = 'sample-comment';
    item.innerHTML = `<span class="comment-avatar">${escapeHTML(name.slice(0, 2).toUpperCase())}</span><p><b>${escapeHTML(name)}</b> ${escapeHTML(text)}</p>`;
    return item;
  };

  const postCardMarkup = ({ id, author, text, image, run }) => {
    const activity = run ? `<div class="activity-block activity-only"><div class="activity-title"><span><i class="activity-dot"></i> RUN ACTIVITY</span><span>JUST NOW <b>·</b> ${escapeHTML(run.location || 'YOUR CITY').toUpperCase()}</span></div><div class="activity-stats"><div><strong>${escapeHTML(run.distance)}<span>km</span></strong><small>DISTANCE</small></div><div><strong>${escapeHTML(run.pace)}<span>/km</span></strong><small>AVG PACE</small></div><div><strong>${escapeHTML(run.duration || '—')}</strong><small>DURATION</small></div><div><strong>—</strong><small>ELEVATION</small></div></div><div class="pace-bars" aria-label="Ilustrasi aktivitas baru"><span style="--h:45%"></span><span style="--h:62%"></span><span style="--h:56%"></span><span style="--h:77%"></span><span style="--h:69%"></span><span style="--h:85%"></span><span style="--h:74%"></span></div><div class="pace-labels"><span>START</span><span>RUN DATA</span><span>FINISH</span></div></div>` : '';
    const photo = image ? `<div class="post-media"><img src="${image}" alt="Foto yang dibagikan oleh ${escapeHTML(author)}"><span class="media-stamp">COMMUNITY MOMENT</span></div>` : '';
    return `<article class="post-card" data-post-id="${id}" data-post-type="${run ? 'run' : 'story'}" data-author="you" data-time="0"><div class="post-head"><button class="post-author" type="button" data-profile="you"><span class="avatar avatar-you">RL</span><span><strong>${escapeHTML(author)} <small class="runner-tag">RUNNER</small></strong><small>Community member <i>·</i> Baru saja</small></span></button><button class="more-button" type="button" aria-label="Opsi posting"><svg><use href="#i-more"/></svg></button></div><p class="post-caption">${escapeHTML(text)}</p>${photo}${activity}<div class="post-reactions"><span><b class="like-count">0</b> likes</span><span class="reaction-comments"><b class="comment-count">0</b> comments</span></div><div class="post-actions"><button class="post-action like-action" type="button" aria-pressed="false"><svg><use href="#i-heart"/></svg><span>Like</span></button><button class="post-action comment-action" type="button"><svg><use href="#i-message"/></svg><span>Comment</span></button><button class="post-action share-action" type="button"><svg><use href="#i-share"/></svg><span>Share</span></button><button class="post-action save-action" type="button" aria-pressed="false" aria-label="Simpan posting"><svg><use href="#i-bookmark"/></svg></button></div><div class="comment-area" hidden><form class="comment-form"><label class="sr-only">Tulis komentar</label><input type="text" maxlength="180" aria-label="Tulis komentar" placeholder="Tulis komentar..." required><button type="submit">Kirim</button></form></div></article>`;
  };

  const addPost = ({ text, image = '', run = null }) => {
    const id = `local-${Date.now()}`;
    const wrapper = document.createElement('div');
    wrapper.innerHTML = postCardMarkup({ id, author: 'Runner Baru', text, image, run });
    const card = wrapper.firstElementChild;
    $('#feedList').prepend(card);
    activeFeedFilter = 'for-you';
    activePostType = 'all';
    updateFeedFilterUI();
    $$('.filter-chip').forEach(button => button.classList.toggle('active', button.dataset.postType === 'all'));
    setView('feed');
    card.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
  };

  const openRunDialog = () => {
    if (typeof $('#runDialog').showModal === 'function') $('#runDialog').showModal();
    else toast('Form catat lari belum didukung browser ini.');
  };

  // Main navigation and views.
  document.addEventListener('click', event => {
    const viewTarget = event.target.closest('[data-view-target]');
    if (viewTarget) { event.preventDefault(); setView(viewTarget.dataset.viewTarget); return; }

    const profileTarget = event.target.closest('[data-profile]');
    if (profileTarget) { openProfile(profileTarget.dataset.profile); return; }

    const storyTarget = event.target.closest('[data-story]');
    if (storyTarget) { openStory(storyTarget.dataset.story); return; }

    const followTarget = event.target.closest('[data-follow]');
    if (followTarget) {
      const id = followTarget.dataset.follow;
      if (followed.has(id)) { followed.delete(id); toast(`Kamu berhenti mengikuti <strong>${escapeHTML(runnerData[id].name)}</strong>.`); }
      else { followed.add(id); toast(`Sekarang kamu mengikuti <strong>${escapeHTML(runnerData[id].name)}</strong>.`); }
      updateFollowUI();
      if (activeFeedFilter === 'following') applyFeedFilters();
      return;
    }

    const like = event.target.closest('.like-action');
    if (like) {
      const card = like.closest('.post-card');
      const count = $('.like-count', card);
      const isLiked = like.getAttribute('aria-pressed') === 'true';
      const next = Math.max(0, Number(count.textContent) + (isLiked ? -1 : 1));
      count.textContent = String(next);
      like.setAttribute('aria-pressed', String(!isLiked));
      like.classList.toggle('liked', !isLiked);
      $('.post-action span', like).textContent = isLiked ? 'Like' : 'Liked';
      return;
    }

    const comment = event.target.closest('.comment-action');
    if (comment) {
      const area = $('.comment-area', comment.closest('.post-card'));
      area.hidden = !area.hidden;
      if (!area.hidden) $('input', area)?.focus();
      return;
    }

    const save = event.target.closest('.save-action');
    if (save) {
      const isSaved = save.getAttribute('aria-pressed') === 'true';
      save.setAttribute('aria-pressed', String(!isSaved));
      save.classList.toggle('saved', !isSaved);
      toast(isSaved ? 'Posting dihapus dari saved.' : 'Posting disimpan di koleksi demo.');
      return;
    }

    const share = event.target.closest('.share-action');
    if (share) {
      const card = share.closest('.post-card');
      const url = `${location.href.split('#')[0]}#${card.dataset.postId}`;
      if (navigator.clipboard?.writeText) navigator.clipboard.writeText(url).then(() => toast('Link posting berhasil disalin.')).catch(() => toast('Link posting siap dibagikan.'));
      else toast('Link posting siap dibagikan.');
      return;
    }

    const more = event.target.closest('.more-button');
    if (more) { toast('Opsi posting tambahan akan tersedia setelah akun terhubung.'); return; }

    const filterChip = event.target.closest('.filter-chip');
    if (filterChip) {
      activePostType = filterChip.dataset.postType;
      $$('[data-post-type]').forEach(button => button.classList.toggle('active', button.dataset.postType === activePostType));
      applyFeedFilters();
      return;
    }

    const join = event.target.closest('.join-button, .challenge-join');
    if (join) {
      const joined = join.dataset.joined === 'true';
      join.dataset.joined = String(!joined);
      join.innerHTML = joined ? 'Join group <span>↗</span>' : 'Request sent <span>✓</span>';
      toast(joined ? 'Permintaan bergabung dibatalkan.' : 'Permintaan bergabung dicatat di preview.');
      return;
    }
  });

  $$('[data-feed-filter]').forEach(button => button.addEventListener('click', () => {
    activeFeedFilter = button.dataset.feedFilter;
    updateFeedFilterUI();
  }));

  $('#feedFilterButton').addEventListener('click', () => {
    const panel = $('#feedFilterPanel');
    panel.hidden = !panel.hidden;
  });

  $('#postText').addEventListener('input', () => {
    $('#publishPost').disabled = !$('#postText').value.trim() && !composerImageUrl;
  });

  $('#postImage').addEventListener('change', event => {
    const file = event.target.files?.[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) { toast('Pilih file gambar.'); return; }
    if (composerImageUrl) URL.revokeObjectURL(composerImageUrl);
    composerImageUrl = URL.createObjectURL(file);
    $('#composerImage').src = composerImageUrl;
    $('#composerPreview').hidden = false;
    $('#publishPost').disabled = false;
  });

  $('#removeComposerImage').addEventListener('click', () => {
    if (composerImageUrl) URL.revokeObjectURL(composerImageUrl);
    composerImageUrl = '';
    $('#postImage').value = '';
    $('#composerPreview').hidden = true;
    $('#publishPost').disabled = !$('#postText').value.trim();
  });

  $('#postForm').addEventListener('submit', event => {
    event.preventDefault();
    const text = $('#postText').value.trim();
    if (!text && !composerImageUrl) { toast('Tulis cerita atau tambahkan foto terlebih dahulu.'); return; }
    addPost({ text: text || 'Momen kecil dari perjalanan lariku hari ini.', image: composerImageUrl });
    $('#postText').value = '';
    $('#postImage').value = '';
    $('#composerPreview').hidden = true;
    composerImageUrl = '';
    $('#publishPost').disabled = true;
    toast('Post ditambahkan ke preview komunitas.');
  });

  $('#logRunButton').addEventListener('click', openRunDialog);
  $('#mobileLogRun').addEventListener('click', openRunDialog);
  $('#runForm').addEventListener('submit', event => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const distance = Number(form.get('distance'));
    const pace = String(form.get('pace') || '').trim();
    const duration = String(form.get('duration') || '').trim();
    const locationText = String(form.get('location') || '').trim();
    const note = String(form.get('note') || '').trim();
    if (!Number.isFinite(distance) || distance <= 0 || !pace) return;
    addPost({ text: note || `Sesi lari ${distance.toFixed(1)} km selesai. Satu langkah kecil untuk tetap konsisten.`, run: { distance: distance.toFixed(1), pace, duration: duration || '—', location: locationText || 'Your city' } });
    event.currentTarget.reset();
    $('#runDialog').close();
    toast('Aktivitas lari ditambahkan ke preview feed.');
  });

  $('#feedList').addEventListener('submit', event => {
    if (!event.target.matches('.comment-form')) return;
    event.preventDefault();
    const input = $('input', event.target);
    const value = input.value.trim();
    if (!value) return;
    const area = event.target.closest('.comment-area');
    area.insertBefore(makeComment('Runner Baru', value), event.target);
    const card = event.target.closest('.post-card');
    const count = $('.comment-count', card);
    count.textContent = String(Number(count.textContent) + 1);
    input.value = '';
    toast('Komentar ditambahkan ke preview.');
  });

  $('#runnerSearch').addEventListener('input', filterRunners);
  ['cityFilter', 'goalFilter', 'genderFilter'].forEach(id => $(`#${id}`).addEventListener('change', filterRunners));
  $('#resetRunnerFilters').addEventListener('click', resetRunnerFilters);
  $('#emptyReset').addEventListener('click', resetRunnerFilters);
  $('#globalSearch').addEventListener('keydown', event => {
    if (event.key === 'Enter') {
      setView('discover');
      $('#runnerSearch').value = event.currentTarget.value;
      filterRunners();
    }
  });
  document.addEventListener('keydown', event => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      $('#globalSearch').focus();
    }
    if (event.key === 'Escape') {
      $('.top-nav').classList.remove('open');
      $('#mobileMenu').setAttribute('aria-expanded', 'false');
      $('#mobileMenu').textContent = '☰';
    }
  });

  $('#leaderboardView').addEventListener('click', event => {
    const button = event.target.closest('[data-leader-period]');
    if (button) renderLeaderboard(button.dataset.leaderPeriod);
  });
  $('#meetupButton').addEventListener('click', event => {
    const button = event.currentTarget;
    const interested = button.dataset.interested === 'true';
    button.dataset.interested = String(!interested);
    button.innerHTML = interested ? 'I\'m interested <span>↗</span>' : 'You\'re on the list <span>✓</span>';
    toast(interested ? 'Status minat dibatalkan.' : 'Minat meetup dicatat di preview.');
  });
  $('#notificationButton').addEventListener('click', () => toast('Belum ada notifikasi baru di preview ini.'));
  $('#loadMore').addEventListener('click', () => toast('Itu semua post contoh yang tersedia saat ini.'));
  $('#mobileMenu').addEventListener('click', event => {
    const nav = $('.top-nav');
    const open = nav.classList.toggle('open');
    event.currentTarget.setAttribute('aria-expanded', String(open));
    event.currentTarget.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
    event.currentTarget.textContent = open ? '×' : '☰';
  });
  $('#profileDialogFollow').addEventListener('click', () => {
    if (selectedRunner === 'you' || selectedRunner === 'sunday') return;
    if (followed.has(selectedRunner)) followed.delete(selectedRunner); else followed.add(selectedRunner);
    updateFollowUI();
    $('#profileDialogFollow').innerHTML = followed.has(selectedRunner) ? 'Following <span>✓</span>' : 'Follow <span>+</span>';
    toast(followed.has(selectedRunner) ? `Mengikuti ${escapeHTML(runnerData[selectedRunner].name)}.` : `Berhenti mengikuti ${escapeHTML(runnerData[selectedRunner].name)}.`);
  });

  updateFollowUI();
  updateFeedFilterUI();
  renderLeaderboard('week');
  filterRunners();
})();
