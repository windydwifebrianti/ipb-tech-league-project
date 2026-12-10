(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const params = new URLSearchParams(window.location.search);
  const pageName = document.body.dataset.page || '';
  const DOC_DEFAULT = 'book-python-2024';

  async function api(path) {
    const response = await fetch(path, { headers: { Accept: 'application/json' } });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Permintaan tidak dapat diproses.');
    return data;
  }

  function esc(value = '') {
    return String(value).replace(/[&<>"']/g, (char) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);
  }

  function queryUrl(query, extra = {}) {
    const url = new URLSearchParams();
    if (query) url.set('q', query);
    Object.entries(extra).forEach(([key, value]) => {
      if (Array.isArray(value)) {
        if (value.length) url.set(key, value.join(','));
      } else if (value !== undefined && value !== null && value !== '' && value !== 'all') {
        url.set(key, String(value));
      }
    });
    const useMobileRoute = pageName === 'home-mobile' || pageName === 'search-mobile' || window.matchMedia('(max-width: 767px)').matches;
    const route = useMobileRoute ? '/search/mobile' : '/search';
    return `${route}${url.toString() ? `?${url.toString()}` : ''}`;
  }

  function goSearch(query, extra = {}) {
    const cleaned = String(query || '').trim();
    window.location.href = queryUrl(cleaned, extra);
  }

  function defaultImage(type, mobile = false) {
    const label = type === 'Skripsi' ? 'SKRIPSI' : type === 'Jurnal' ? 'JURNAL' : type === 'Karya Ilmiah' ? 'KARYA ILMIAH' : 'BUKU';
    const icon = type === 'Skripsi' ? 'school' : type === 'Jurnal' ? 'article' : type === 'Karya Ilmiah' ? 'science' : 'menu_book';
    const size = mobile ? 'w-[72px] h-[100px]' : 'w-[96px] h-[132px]';
    const iconSize = mobile ? 'text-[28px]' : 'text-[34px]';
    return `<div class="${size} shrink-0 rounded-xs border border-hairline bg-canvas flex flex-col items-center justify-center gap-xs text-primary"><span class="material-symbols-outlined ${iconSize}">${icon}</span><span class="font-caption text-caption-md text-center px-xs">${label}</span></div>`;
  }

  function docCard(doc, mobile = false) {
    const cardClass = mobile
      ? 'bg-surface border border-hairline rounded-md p-md flex flex-col gap-sm shadow-sm'
      : 'bg-surface border border-hairline rounded-md p-lg flex flex-col sm:flex-row gap-md shadow-sm';
    const snippet = doc.abstract.length > 190 ? `${doc.abstract.slice(0, 187)}...` : doc.abstract;
    const readButton = doc.digitalFiles && doc.digitalFiles.length
      ? `<a href="/reader/${encodeURIComponent(doc.id)}" class="inline-flex items-center justify-center gap-xxs px-md py-xs bg-surface text-primary border border-hairline font-button text-button rounded-xs">Baca Dokumen</a>`
      : '';
    return `
      <article class="${cardClass}" data-doc-id="${esc(doc.id)}" data-year="${doc.year}">
        <div class="flex ${mobile ? 'gap-sm' : 'gap-md'}">
          ${defaultImage(doc.type, mobile)}
          <div class="flex-1 min-w-0 flex flex-col gap-xs">
            <div class="flex flex-wrap items-center gap-xs">
              <span class="px-xs py-xxs rounded-full bg-canvas text-ink border border-hairline font-caption text-caption-xl">${esc(doc.type)}</span>
              <span class="px-xs py-xxs rounded-full bg-success text-white font-caption text-caption-xl">${esc(doc.availability)}</span>
              <span class="font-caption text-caption-xl text-muted">${doc.year}</span>
            </div>
            <h2 class="font-heading text-heading-sm text-ink"><a href="/document/${encodeURIComponent(doc.id)}" class="hover:text-primary hover:underline">${esc(doc.title)}</a></h2>
            <p class="font-caption text-caption-xl text-muted">${esc(doc.author)} · ${esc(doc.faculty)}</p>
            <p class="font-body text-body-sm text-body">${esc(snippet)}</p>
          </div>
        </div>
        <footer class="flex flex-wrap items-center gap-sm pt-xs border-t border-hairline">
          <a href="/document/${encodeURIComponent(doc.id)}" class="inline-flex items-center gap-xxs px-md py-xs bg-primary text-on-primary font-button text-button rounded-xs">Lihat Detail</a>
          ${readButton}
        </footer>
      </article>`;
  }

  function chip(label, key, value) {
    return `<span class="inline-flex items-center gap-xs min-h-[32px] pl-md pr-xs py-xxs rounded-full bg-surface border border-hairline text-ink font-caption text-caption-xl" data-chip-key="${esc(key)}" data-chip-value="${esc(value)}"><span>${esc(label)}</span><button type="button" data-remove-chip="true" aria-label="Hapus ${esc(label)}" class="w-6 h-6 rounded-full hover:bg-canvas flex items-center justify-center"><span class="material-symbols-outlined text-[14px]">close</span></button></span>`;
  }

  function renderPagination(container, result, mobile = false) {
    if (!container) return;
    const totalPages = result.totalPages || 1;
    const current = result.page || 1;
    const cls = mobile ? 'px-sm py-xs rounded-xs border border-hairline text-primary font-caption text-caption-xl' : 'px-sm py-xs rounded-xs border border-hairline text-ink font-caption text-caption-xl hover:bg-canvas';
    const active = 'px-sm py-xs rounded-xs bg-primary text-on-primary font-caption text-caption-xl';
    let html = `<span class="font-caption text-caption-xl text-muted">Halaman ${current} dari ${totalPages}</span><div class="flex items-center gap-xs">`;
    html += `<button type="button" data-page="${Math.max(1, current - 1)}" ${current === 1 ? 'disabled' : ''} class="${current === 1 ? 'px-sm py-xs rounded-xs border border-hairline text-muted font-caption text-caption-xl cursor-not-allowed' : cls}">Sebelumnya</button>`;
    for (let p = 1; p <= totalPages; p++) {
      if (p <= 5 || p === current || p === totalPages) html += `<button type="button" data-page="${p}" class="${p === current ? active : cls}">${p}</button>`;
    }
    html += `<button type="button" data-page="${Math.min(totalPages, current + 1)}" ${current === totalPages ? 'disabled' : ''} class="${current === totalPages ? 'px-sm py-xs rounded-xs border border-hairline text-muted font-caption text-caption-xl cursor-not-allowed' : cls}">Berikutnya</button></div>`;
    container.innerHTML = html;
  }

  function getDesktopFilters() {
    const types = $$('input[name="types"]:checked').map((el) => el.value);
    const faculties = $$('input[name="faculties"]:checked').map((el) => el.value);
    const year = $('#filter-year')?.value || 'all';
    return { types, faculties, year };
  }

  function hydrateDesktopFilters() {
    const selectedTypes = (params.get('types') || '').split(',').filter(Boolean);
    const selectedFaculties = (params.get('faculties') || '').split(',').filter(Boolean);
    $$('input[name="types"]').forEach((el) => { el.checked = selectedTypes.includes(el.value); });
    $$('input[name="faculties"]').forEach((el) => { el.checked = selectedFaculties.includes(el.value); });
    const year = $('#filter-year');
    if (year) year.value = params.get('year') || 'all';
  }

  function renderActiveChips(result, target) {
    if (!target) return;
    const chips = [];
    (result.filters.types || []).forEach((type) => chips.push(chip(`Jenis: ${type}`, 'types', type)));
    (result.filters.faculties || []).forEach((faculty) => chips.push(chip(`Fakultas: ${faculty}`, 'faculties', faculty)));
    if (result.filters.year && result.filters.year !== 'all') chips.push(chip(`Tahun: ${result.filters.year}`, 'year', result.filters.year));
    target.innerHTML = chips.length ? `<span class="font-caption text-caption-xl text-ink mr-xxs">Filter Aktif:</span>${chips.join('')}` : '';
  }

  async function renderDesktopSearch() {
    const list = $('#results-list');
    if (!list) return;
    const query = params.get('q') || '';
    const sort = params.get('sort') || 'relevance';
    hydrateDesktopFilters();
    const sortSelect = $('#sort-select');
    if (sortSelect) sortSelect.value = sort;
    const input = $('#results-search-input');
    if (input) input.value = query;

    const f = getDesktopFilters();
    const queryParams = new URLSearchParams({ q: query, sort, page: params.get('page') || '1', limit: '8' });
    if (f.types.length) queryParams.set('types', f.types.join(','));
    if (f.faculties.length) queryParams.set('faculties', f.faculties.join(','));
    if (f.year !== 'all') queryParams.set('year', f.year);
    const result = await api(`/api/search?${queryParams.toString()}`);

    if (result.total === 0) {
      window.location.replace(`/not-found?q=${encodeURIComponent(query)}`);
      return;
    }

    const title = $('#results-title');
    if (title) title.textContent = query ? `Hasil Pencarian: "${query}"` : 'Katalog Koleksi Open Library';
    const count = $('#results-count');
    if (count) count.textContent = `Menampilkan ${result.data.length} dari ${result.total} dokumen (data simulasi)`;
    list.innerHTML = result.data.map((doc) => docCard(doc, false)).join('');
    renderActiveChips(result, $('#active-chips'));
    const pager = $('nav[aria-label="Halaman hasil pencarian"]');
    renderPagination(pager, result, false);
    if (result.corrected && result.didYouMean) showCorrectionNotice(query, result.didYouMean, title?.parentElement || list.parentElement);
  }

  async function renderMobileSearch() {
    const list = $('#mobile-results-list');
    if (!list) return;
    const query = params.get('q') || '';
    const sort = params.get('sort') || 'relevance';
    const sortSelect = $('#mobile-sort-select');
    if (sortSelect) sortSelect.value = sort;
    const input = $('#mobile-results-search-input');
    if (input) input.value = query;
    const types = $$('input[name="mobile-types"]:checked').map((el) => el.value);
    const year = $('#mobile-filter-year')?.value || params.get('year') || 'all';
    const faculty = $('#mobile-filter-faculty')?.value || 'all';
    // Restore query-string selections after page refresh.
    const selectedTypes = (params.get('types') || '').split(',').filter(Boolean);
    $$('input[name="mobile-types"]').forEach((el) => { el.checked = selectedTypes.includes(el.value); });
    if ($('#mobile-filter-year')) $('#mobile-filter-year').value = params.get('year') || 'all';
    if ($('#mobile-filter-faculty')) $('#mobile-filter-faculty').value = params.get('faculties') || 'all';
    const finalTypes = $$('input[name="mobile-types"]:checked').map((el) => el.value);
    const finalYear = $('#mobile-filter-year')?.value || year;
    const finalFaculty = $('#mobile-filter-faculty')?.value || faculty;
    const queryParams = new URLSearchParams({ q: query, sort, page: params.get('page') || '1', limit: '6' });
    if (finalTypes.length) queryParams.set('types', finalTypes.join(','));
    if (finalYear !== 'all') queryParams.set('year', finalYear);
    if (finalFaculty !== 'all') queryParams.set('faculties', finalFaculty);
    const result = await api(`/api/search?${queryParams.toString()}`);
    if (result.total === 0) {
      window.location.replace(`/not-found?q=${encodeURIComponent(query)}`);
      return;
    }
    const count = $('#mobile-results-count');
    if (count) count.textContent = `Menampilkan ${result.data.length} dari ${result.total} dokumen (data simulasi)`;
    list.innerHTML = result.data.map((doc) => docCard(doc, true)).join('');
    renderActiveChips(result, $('#mobile-active-chips'));
    if (result.corrected && result.didYouMean) showCorrectionNotice(query, result.didYouMean, $('#mobile-results-count')?.parentElement || list.parentElement);
    const pager = $('#mobile-pagination');
    renderPagination(pager, result, true);
    const filterBtn = $('#toggle-filter-btn');
    if (filterBtn) {
      const activeCount = finalTypes.length + (finalYear !== 'all' ? 1 : 0) + (finalFaculty !== 'all' ? 1 : 0);
      filterBtn.innerHTML = `<span class="material-symbols-outlined text-[18px]">tune</span><span>Filter${activeCount ? ` (${activeCount})` : ''}</span>`;
    }
  }

  function showCorrectionNotice(original, corrected, target) {
    if (!target || !corrected) return;
    if ($('#api-correction-notice')) return;
    const notice = document.createElement('div');
    notice.id = 'api-correction-notice';
    notice.className = 'mb-sm p-sm rounded-xs bg-canvas border border-hairline text-body-sm text-body';
    notice.innerHTML = `Menampilkan hasil untuk <strong>${esc(corrected)}</strong>. Cari juga <a class="text-primary underline" href="/search?q=${encodeURIComponent(original)}">${esc(original)}</a>?`;
    target.prepend(notice);
  }

  function bindSearchForms() {
    $$('form[data-search-form]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        const input = form.querySelector('input[type="search"]');
        goSearch(input?.value || '');
      });
    });
  }

  function suggestionMarkup(items, query, listMode = false) {
    if (!items.length) return listMode ? '<li class="px-md py-sm text-caption text-muted">Tidak ada saran untuk kata kunci ini.</li>' : '<div class="px-md py-sm text-caption text-muted">Tidak ada saran untuk kata kunci ini.</div>';
    return items.map((item) => {
      const button = `<button type="button" data-suggestion="${esc(item.text)}" class="w-full px-md py-sm text-left hover:bg-canvas flex items-center justify-between gap-sm"><span class="flex items-center gap-xs text-body-sm text-ink"><span class="material-symbols-outlined text-primary text-[18px]">${item.corrected ? 'spellcheck' : 'search'}</span>${esc(item.text)}</span><span class="font-caption text-caption-xl text-muted">${esc(item.kind)}</span></button>`;
      return listMode ? `<li class="border-b border-hairline last:border-b-0">${button}</li>` : button;
    }).join('');
  }

  function bindAutocomplete(input, container) {
    if (!input || !container) return;
    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) {
        container.classList.add('hidden');
        return;
      }
      timer = setTimeout(async () => {
        try {
          const data = await api(`/api/suggest?q=${encodeURIComponent(q)}`);
          container.innerHTML = suggestionMarkup(data.suggestions || [], q, container.tagName === 'UL');
          container.classList.remove('hidden');
        } catch (error) {
          container.innerHTML = `<div class="px-md py-sm text-caption text-error">${esc(error.message)}</div>`;
          container.classList.remove('hidden');
        }
      }, 180);
    });
    container.addEventListener('click', (event) => {
      const button = event.target.closest('[data-suggestion]');
      if (!button) return;
      const value = button.dataset.suggestion;
      input.value = value;
      container.classList.add('hidden');
      goSearch(value);
    });
    document.addEventListener('click', (event) => {
      if (!container.contains(event.target) && event.target !== input) container.classList.add('hidden');
    });
  }

  function bindHomeAutocomplete() {
    const desktopInput = $('#hero-search-input');
    const desktopDrop = $('#hero-autocomplete');
    if (desktopInput && desktopDrop) bindAutocomplete(desktopInput, desktopDrop);
    const mobileInput = $('#mobile-search-input');
    const mobileDrop = $('#mobile-search-suggestions');
    if (mobileInput && mobileDrop) bindAutocomplete(mobileInput, mobileDrop);
    const smartInput = $('#smart-search-input');
    const smartTypo = $('#smart-typo-box');
    if (pageName === 'search-input') {
      $$('a').forEach((a) => {
        const text = a.textContent.trim();
        if (['Data Analysis', 'Pengolahan Data', 'Data Analytics Akademik', 'Visualisasi Data Pandas', 'Python untuk Analisis Data', 'Penerapan Python dalam Pengolahan Data', 'Analisis Data Menggunakan Python'].includes(text)) {
          a.href = `/search?q=${encodeURIComponent(text)}`;
        }
      });
    }
    if (smartInput && $('#smart-search-suggestions')) {
      bindAutocomplete(smartInput, $('#smart-search-suggestions'));
      smartInput.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (smartInput && smartTypo) {
      let timer;
      smartInput.addEventListener('input', async () => {
        clearTimeout(timer);
        const val = smartInput.value.trim();
        if (!val) { smartTypo.classList.add('hidden'); return; }
        timer = setTimeout(async () => {
          try {
            const response = await api(`/api/suggest?q=${encodeURIComponent(val)}`);
            const correction = (response.suggestions || []).find((item) => item.corrected);
            if (correction) {
              smartTypo.classList.remove('hidden');
              smartTypo.innerHTML = `<span>Apakah maksud Anda <strong>${esc(correction.text)}</strong>?</span> <button type="button" data-use-correction="${esc(correction.text)}" class="text-primary underline">Gunakan saran</button>`;
            } else smartTypo.classList.add('hidden');
          } catch (_) { smartTypo.classList.add('hidden'); }
        }, 160);
      });
      smartTypo.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-use-correction]');
        if (!btn) return;
        smartInput.value = btn.dataset.useCorrection;
        goSearch(smartInput.value);
      });
    }
  }

  async function renderNotFound() {
    const q = params.get('q') || 'Kata kunci';
    const title = $('#not-found-title');
    const msg = $('#not-found-message');
    if (title) title.textContent = `Tidak Ditemukan Hasil untuk "${q}"`;
    if (msg) msg.textContent = 'Kami belum menemukan dokumen yang sesuai dengan kata kunci tersebut. Periksa ejaan atau coba saran pencarian alternatif berikut.';
    const data = await api(`/api/suggest?q=${encodeURIComponent(q)}`).catch(() => ({ suggestions: [] }));
    const correction = (data.suggestions || []).find((item) => item.corrected);
    const correctionButton = $$('a').find((a) => a.textContent.includes('Cari dengan'));
    if (correctionButton && correction) {
      correctionButton.textContent = `Cari dengan "${correction.text}"`;
      correctionButton.href = `/search?q=${encodeURIComponent(correction.text)}`;
      const strong = $('strong', correctionButton.parentElement);
      if (strong) strong.textContent = correction.text;
    }
    $$('[data-search-link]').forEach((a) => {
      const query = a.dataset.searchLink;
      a.href = `/search?q=${encodeURIComponent(query)}`;
    });
  }

  async function renderDocument() {
    const root = $('[data-document-detail]');
    if (!root) return;
    const match = window.location.pathname.match(/^\/document\/([a-z0-9-]+)/i);
    const id = match?.[1] || DOC_DEFAULT;
    let response;
    try { response = await api(`/api/documents/${encodeURIComponent(id)}`); }
    catch (error) {
      const h1 = $('#doc-title');
      if (h1) h1.textContent = 'Dokumen tidak ditemukan';
      return;
    }
    const doc = response.data;
    root.dataset.documentId = doc.id;
    const title = $('#doc-title');
    if (title) title.textContent = doc.title;
    const author = $('#doc-author');
    if (author) author.textContent = `Penulis: ${doc.author} • ${doc.faculty}, Telkom University`;
    const short = $('#abstract-short') || $('#m-abs-short');
    const full = $('#abstract-full') || $('#m-abs-full');
    if (short) short.textContent = doc.abstract.slice(0, 170) + (doc.abstract.length > 170 ? '...' : '');
    if (full) full.textContent = doc.abstract;
    const citation = $('#citation-text');
    if (citation) citation.textContent = doc.citation;
    const image = root.querySelector('img[alt]');
    if (image) image.alt = doc.title;
    const heading = title?.parentElement;
    if (heading) {
      const badges = heading.querySelectorAll('span');
      if (badges[0]) badges[0].textContent = doc.type;
      if (badges[1]) badges[1].textContent = doc.availability;
      if (badges[2]) badges[2].textContent = `Tahun Terbit: ${doc.year}`;
    }
    const readButton = $('#doc-read-btn');
    if (readButton) readButton.href = `/reader/${encodeURIComponent(doc.id)}`;
    const download = $('#doc-download-btn');
    if (download) download.addEventListener('click', () => { window.location.href = `/api/documents/${encodeURIComponent(doc.id)}/pdf`; });
    const copy = $('#copy-cite-btn');
    if (copy) {
      copy.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(doc.citation); copy.textContent = 'Sitasi Tersalin!'; }
        catch (_) { copy.textContent = 'Salin sitasi secara manual'; }
      });
    }
  }

  async function bindReader() {
    if (pageName !== 'pdf-reader-mobile') return;
    const match = window.location.pathname.match(/^\/reader\/([a-z0-9-]+)/i);
    const id = match?.[1] || DOC_DEFAULT;
    try {
      const response = await api(`/api/documents/${encodeURIComponent(id)}`);
      const title = $('#reader-title');
      if (title) title.textContent = response.data.title;
      const download = $('#reader-download-btn');
      if (download) download.addEventListener('click', () => { window.location.href = `/api/documents/${encodeURIComponent(id)}/pdf`; });
    } catch (_) { /* Keep sample reader visible if the sample id is unavailable. */ }
  }

  function bindPagination() {
    document.addEventListener('click', (event) => {
      const button = event.target.closest('[data-page]');
      if (!button || button.disabled) return;
      const url = new URL(window.location.href);
      url.searchParams.set('page', button.dataset.page);
      window.location.href = url.pathname + url.search;
    });
  }

  function bindDesktopFilters() {
    const apply = $('#apply-filters-btn');
    const reset = $('#reset-filters-btn') || $('#reset-filters-btn-2');
    const reset2 = $('#reset-filters-btn-2');
    const sort = $('#sort-select');
    const applyFilters = () => {
      const input = $('#results-search-input');
      const f = getDesktopFilters();
      const currentSort = sort?.value || 'relevance';
      goSearch(input?.value || params.get('q') || '', { ...f, sort: currentSort, page: 1 });
    };
    if (apply) apply.addEventListener('click', applyFilters);
    if (reset) reset.addEventListener('click', () => goSearch($('#results-search-input')?.value || params.get('q') || '', { sort: sort?.value || 'relevance' }));
    if (reset2 && reset2 !== reset) reset2.addEventListener('click', () => goSearch($('#results-search-input')?.value || params.get('q') || '', { sort: sort?.value || 'relevance' }));
    if (sort) sort.addEventListener('change', applyFilters);
    const chipContainers = [$('#active-chips'), $('#mobile-active-chips')].filter(Boolean);
    chipContainers.forEach((chips) => chips.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove-chip]');
      if (!remove) return;
      const chipEl = remove.closest('[data-chip-key]');
      if (!chipEl) return;
      const key = chipEl.dataset.chipKey;
      const value = chipEl.dataset.chipValue;
      const url = new URL(window.location.href);
      if (key === 'types' || key === 'faculties') {
        const remaining = (url.searchParams.get(key) || '').split(',').filter((v) => v && v !== value);
        if (remaining.length) url.searchParams.set(key, remaining.join(',')); else url.searchParams.delete(key);
      } else url.searchParams.delete(key);
      url.searchParams.delete('page');
      window.location.href = url.pathname + url.search;
    }));
  }

  function bindMobileFilters() {
    const apply = $('#mobile-apply-filters');
    const reset = $('#mobile-reset-filters');
    const sort = $('#mobile-sort-select');
    const run = () => {
      const types = $$('input[name="mobile-types"]:checked').map((el) => el.value);
      goSearch($('#mobile-results-search-input')?.value || params.get('q') || '', {
        types,
        year: $('#mobile-filter-year')?.value || 'all',
        faculties: $('#mobile-filter-faculty')?.value || 'all',
        sort: sort?.value || 'relevance',
        page: 1
      });
    };
    if (apply) apply.addEventListener('click', run);
    if (sort) sort.addEventListener('change', run);
    if (reset) reset.addEventListener('click', () => goSearch($('#mobile-results-search-input')?.value || params.get('q') || '', { sort: sort?.value || 'relevance' }));
  }

  function bindDemoPresetButtons() {
    const typo = $('#preset-typo');
    const synonym = $('#preset-synonym');
    const input = $('#smart-search-input');
    const typoBox = $('#smart-typo-box');
    if (typo && input) typo.addEventListener('click', () => { input.value = 'phyton untuk analisis data'; input.dispatchEvent(new Event('input', { bubbles: true })); });
    if (synonym && input) synonym.addEventListener('click', () => { input.value = 'Analisis Data'; input.dispatchEvent(new Event('input', { bubbles: true })); });
    if (typoBox) typoBox.addEventListener('click', (event) => {
      const anchor = event.target.closest('a');
      if (anchor && anchor.textContent.includes('Python')) { anchor.href = `/search?q=${encodeURIComponent('Python untuk Analisis Data')}`; }
    });
  }

  function bindMobileMenu() {
    const button = $('#mobile-menu-btn');
    const drawer = $('#mobile-nav-drawer');
    if (button && drawer) {
      button.addEventListener('click', () => {
        const willOpen = drawer.classList.contains('hidden');
        drawer.classList.toggle('hidden', !willOpen);
        button.setAttribute('aria-expanded', String(willOpen));
      });
    }
  }

  function routeSearchPage() {
    if (pageName === 'search-desktop') renderDesktopSearch().catch((err) => console.error(err));
    if (pageName === 'search-mobile') renderMobileSearch().catch((err) => console.error(err));
  }

  const isNarrowViewport = window.matchMedia('(max-width: 767px)').matches;
  if (isNarrowViewport && pageName === 'home-desktop') { window.location.replace('/mobile'); return; }
  if (isNarrowViewport && pageName === 'search-desktop') { window.location.replace(`/search/mobile${window.location.search}`); return; }
  if (isNarrowViewport && pageName === 'document-desktop') {
    const detailPath = window.location.pathname.replace(/\/$/, '');
    window.location.replace(`${detailPath}/mobile${window.location.search}`); return;
  }

  bindSearchForms();
  bindHomeAutocomplete();
  bindPagination();
  bindDesktopFilters();
  bindMobileFilters();
  bindDemoPresetButtons();
  routeSearchPage();
  if (pageName === 'not-found') renderNotFound().catch((err) => console.error(err));
  if (pageName === 'document-desktop' || pageName === 'document-mobile') renderDocument().catch((err) => console.error(err));
  if (pageName === 'pdf-reader-mobile') bindReader().catch((err) => console.error(err));
})();
