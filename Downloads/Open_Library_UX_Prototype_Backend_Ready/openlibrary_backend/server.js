'use strict';

const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const { URL } = require('node:url');

const ROOT = __dirname;
const PUBLIC_DIR = path.join(ROOT, 'public');
const DATA_FILE = path.join(ROOT, 'data', 'documents.json');
const PORT = Number(process.env.PORT || 3000);
const HOST = process.env.HOST || '0.0.0.0';
const documents = JSON.parse(fs.readFileSync(DATA_FILE, 'utf8'));

const pages = {
  '/': 'pages/home-desktop.html',
  '/mobile': 'pages/home-mobile.html',
  '/smart-search': 'pages/search-input.html',
  '/search': 'pages/search-desktop.html',
  '/search/mobile': 'pages/search-mobile.html',
  '/not-found': 'pages/not-found.html'
};

const mimeTypes = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.svg': 'image/svg+xml',
  '.pdf': 'application/pdf',
  '.ico': 'image/x-icon',
  '.webp': 'image/webp'
};

const synonymGroups = [
  ['analisis data', 'data analysis', 'data analytics', 'pengolahan data'],
  ['python'],
  ['machine learning', 'pembelajaran mesin'],
  ['skripsi', 'tugas akhir'],
  ['user experience', 'pengalaman pengguna', 'ux'],
  ['user interface', 'antarmuka pengguna', 'ui'],
  ['information retrieval', 'pencarian informasi', 'search relevance']
];

const typoMap = new Map([
  ['phyton', 'python'],
  ['pyton', 'python'],
  ['pyhton', 'python'],
  ['pithon', 'python'],
  ['analisa data', 'analisis data']
]);

const knownTerms = [...new Set([
  ...documents.flatMap((d) => [d.title, d.author, ...d.keywords, ...d.subjects]),
  ...synonymGroups.flat()
])];

function json(res, status, payload) {
  const body = JSON.stringify(payload);
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(body),
    'Cache-Control': 'no-store',
    'X-Content-Type-Options': 'nosniff'
  });
  res.end(body);
}

function normalize(value = '') {
  return String(value)
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9\s-]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function escapeRegExp(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function correctQuery(query) {
  let corrected = normalize(query);
  let changed = false;
  for (const [wrong, right] of typoMap.entries()) {
    const re = new RegExp(`\\b${escapeRegExp(wrong)}\\b`, 'gi');
    if (re.test(corrected)) {
      corrected = corrected.replace(re, right);
      changed = true;
    }
  }
  return { corrected, changed: changed && corrected !== normalize(query) };
}

function expandQuery(query) {
  const q = normalize(query);
  const expansions = new Set([q]);
  for (const group of synonymGroups) {
    if (group.some((term) => q.includes(normalize(term)))) {
      for (const term of group) expansions.add(normalize(term));
    }
  }
  return [...expansions].filter(Boolean);
}

function editDistance(a, b) {
  const row = Array.from({ length: b.length + 1 }, (_, i) => i);
  for (let i = 1; i <= a.length; i++) {
    let prev = row[0];
    row[0] = i;
    for (let j = 1; j <= b.length; j++) {
      const temp = row[j];
      row[j] = Math.min(row[j] + 1, row[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1));
      prev = temp;
    }
  }
  return row[b.length];
}

function suggestTerms(query) {
  const normalized = normalize(query);
  if (!normalized) return [];
  const corrected = correctQuery(normalized);
  const result = [];
  if (corrected.changed) {
    result.push({ text: corrected.corrected, kind: 'Koreksi ejaan', corrected: true });
  }

  const expanded = expandQuery(corrected.corrected);
  for (const term of expanded) {
    if (term !== corrected.corrected && !result.some((item) => item.text === term)) {
      result.push({ text: term, kind: 'Istilah terkait' });
    }
  }

  const candidates = new Map();
  for (const doc of documents) {
    for (const term of [doc.title, ...doc.keywords, ...doc.subjects]) {
      const normTerm = normalize(term);
      if (!normTerm || normTerm === normalized) continue;
      if (normTerm.includes(corrected.corrected) || corrected.corrected.includes(normTerm)) {
        candidates.set(term, { text: term, kind: 'Saran pencarian' });
      }
    }
  }
  for (const item of candidates.values()) {
    if (!result.some((existing) => normalize(existing.text) === normalize(item.text))) result.push(item);
  }

  return result.slice(0, 7);
}

function scoreDocument(doc, query) {
  const normalizedQuery = normalize(query);
  if (!normalizedQuery) return 1;
  const expanded = expandQuery(normalizedQuery);
  const title = normalize(doc.title);
  const author = normalize(doc.author);
  const keywords = normalize(doc.keywords.join(' '));
  const subjects = normalize(doc.subjects.join(' '));
  const abstract = normalize(doc.abstract);
  const all = `${title} ${author} ${keywords} ${subjects} ${abstract}`;
  let score = 0;

  for (const term of expanded) {
    if (!term) continue;
    if (title === term) score += 30;
    else if (title.includes(term)) score += 18;
    if (keywords.includes(term)) score += 12;
    if (subjects.includes(term)) score += 8;
    if (author.includes(term)) score += 5;
    if (abstract.includes(term)) score += 3;
  }

  const tokens = normalizedQuery.split(' ').filter((t) => t.length > 1);
  for (const token of tokens) {
    if (title.includes(token)) score += 7;
    else if (keywords.includes(token)) score += 5;
    else if (subjects.includes(token)) score += 3;
    else if (all.includes(token)) score += 1;
  }

  return score;
}

function matchesYear(doc, year) {
  if (!year || year === 'all') return true;
  const parsed = Number(year);
  if (!Number.isFinite(parsed)) return true;
  if (parsed <= 2022) return doc.year <= 2022;
  return doc.year === parsed;
}

function searchDocuments(params) {
  const query = params.get('q') || '';
  const sort = params.get('sort') || 'relevance';
  const selectedTypes = (params.get('types') || params.get('type') || '')
    .split(',').map((v) => v.trim().toLowerCase()).filter(Boolean);
  const selectedFaculties = (params.get('faculties') || params.get('faculty') || '')
    .split(',').map((v) => v.trim().toLowerCase()).filter(Boolean);
  const year = params.get('year') || 'all';
  const page = Math.max(1, Number(params.get('page') || 1));
  const pageSize = Math.min(30, Math.max(1, Number(params.get('limit') || 8)));

  const correction = correctQuery(query);
  const effectiveQuery = correction.changed ? correction.corrected : query;
  let ranked = documents
    .map((doc) => ({ ...doc, _score: scoreDocument(doc, effectiveQuery) }))
    .filter((doc) => !query || doc._score > 0);

  if (selectedTypes.length) ranked = ranked.filter((doc) => selectedTypes.includes(normalize(doc.type)));
  if (selectedFaculties.length) ranked = ranked.filter((doc) => selectedFaculties.some((f) => normalize(doc.faculty).includes(f)));
  ranked = ranked.filter((doc) => matchesYear(doc, year));

  if (sort === 'newest') ranked.sort((a, b) => b.year - a.year || b._score - a._score);
  else if (sort === 'oldest') ranked.sort((a, b) => a.year - b.year || b._score - a._score);
  else ranked.sort((a, b) => b._score - a._score || b.year - a.year);

  const total = ranked.length;
  const start = (page - 1) * pageSize;
  const data = ranked.slice(start, start + pageSize).map(({ _score, ...doc }) => ({ ...doc, score: _score }));
  return {
    success: true,
    query,
    effectiveQuery,
    corrected: correction.changed,
    didYouMean: correction.changed ? correction.corrected : null,
    total,
    page,
    pageSize,
    totalPages: Math.max(1, Math.ceil(total / pageSize)),
    sort,
    filters: { types: selectedTypes, faculties: selectedFaculties, year },
    data,
    note: 'Seluruh data katalog pada prototype ini adalah data simulasi, bukan data resmi Open Library Telkom University.'
  };
}

function safeFilePath(requestPath) {
  const decoded = decodeURIComponent(requestPath.split('?')[0]);
  const normalized = path.normalize(decoded).replace(/^([.][.][/\\])+/, '');
  const target = path.resolve(PUBLIC_DIR, `.${normalized.startsWith('/') ? normalized : `/${normalized}`}`);
  if (!target.startsWith(PUBLIC_DIR + path.sep) && target !== PUBLIC_DIR) return null;
  return target;
}

function sendFile(res, filePath, downloadName = null) {
  if (!fs.existsSync(filePath) || !fs.statSync(filePath).isFile()) return false;
  const ext = path.extname(filePath).toLowerCase();
  const headers = {
    'Content-Type': mimeTypes[ext] || 'application/octet-stream',
    'Cache-Control': ext === '.html' ? 'no-cache' : 'public, max-age=3600',
    'X-Content-Type-Options': 'nosniff'
  };
  if (downloadName) headers['Content-Disposition'] = `attachment; filename="${downloadName.replace(/"/g, '')}"`;
  res.writeHead(200, headers);
  fs.createReadStream(filePath).pipe(res);
  return true;
}

function sendPage(res, relativePath) {
  const filePath = path.join(PUBLIC_DIR, relativePath);
  if (!sendFile(res, filePath)) json(res, 404, { success: false, message: 'Halaman tidak ditemukan.' });
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    let body = '';
    req.on('data', (chunk) => {
      body += chunk;
      if (body.length > 1_000_000) {
        reject(new Error('Payload terlalu besar.'));
        req.destroy();
      }
    });
    req.on('end', () => resolve(body));
    req.on('error', reject);
  });
}

async function handleApi(req, res, url) {
  const pathname = url.pathname;

  if (req.method === 'GET' && pathname === '/api/health') {
    return json(res, 200, { success: true, service: 'Open Library UX Prototype API', status: 'ok', records: documents.length, mode: 'sample-data' });
  }

  if (req.method === 'GET' && pathname === '/api/search') {
    const result = searchDocuments(url.searchParams);
    return json(res, 200, result);
  }

  if (req.method === 'GET' && pathname === '/api/suggest') {
    const q = url.searchParams.get('q') || '';
    return json(res, 200, { success: true, query: q, suggestions: suggestTerms(q) });
  }

  if (req.method === 'GET' && pathname === '/api/latest') {
    const limit = Math.min(12, Math.max(1, Number(url.searchParams.get('limit') || 4)));
    const latest = [...documents].sort((a, b) => b.year - a.year).slice(0, limit);
    return json(res, 200, { success: true, data: latest });
  }

  if (req.method === 'GET' && pathname === '/api/facets') {
    return json(res, 200, {
      success: true,
      types: [...new Set(documents.map((d) => d.type))].sort(),
      years: [...new Set(documents.map((d) => d.year))].sort((a, b) => b - a),
      faculties: [...new Set(documents.map((d) => d.faculty))].sort()
    });
  }

  const docMatch = pathname.match(/^\/api\/documents\/([a-z0-9-]+)$/i);
  if (req.method === 'GET' && docMatch) {
    const doc = documents.find((item) => item.id === docMatch[1]);
    if (!doc) return json(res, 404, { success: false, message: 'Dokumen tidak ditemukan.' });
    return json(res, 200, { success: true, data: doc, note: 'Metadata ini merupakan data simulasi prototype.' });
  }

  const pdfMatch = pathname.match(/^\/api\/documents\/([a-z0-9-]+)\/pdf$/i);
  if (req.method === 'GET' && pdfMatch) {
    const doc = documents.find((item) => item.id === pdfMatch[1]);
    if (!doc) return json(res, 404, { success: false, message: 'Dokumen tidak ditemukan.' });
    const pdfPath = path.join(PUBLIC_DIR, 'files', 'contoh-dokumen-open-library.pdf');
    if (!sendFile(res, pdfPath, `contoh-${doc.id}.pdf`)) return json(res, 404, { success: false, message: 'File contoh belum tersedia.' });
    return;
  }

  if (req.method === 'POST' && pathname === '/api/feedback') {
    // This prototype intentionally does not persist personal data. Accept only lightweight test feedback.
    try {
      const raw = await readBody(req);
      const payload = raw ? JSON.parse(raw) : {};
      const rating = Number(payload.rating);
      if (!Number.isFinite(rating) || rating < 1 || rating > 5) {
        return json(res, 400, { success: false, message: 'Rating harus antara 1 sampai 5.' });
      }
      return json(res, 201, { success: true, message: 'Terima kasih. Feedback diterima untuk sesi prototype ini.', received: { rating } });
    } catch (error) {
      return json(res, 400, { success: false, message: error.message || 'Payload tidak valid.' });
    }
  }

  return json(res, 404, { success: false, message: 'Endpoint API tidak ditemukan.' });
}

const server = http.createServer(async (req, res) => {
  try {
    const url = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
    if (url.pathname.startsWith('/api/')) return await handleApi(req, res, url);

    if (req.method !== 'GET' && req.method !== 'HEAD') {
      return json(res, 405, { success: false, message: 'Method tidak didukung.' });
    }

    const docMobile = url.pathname.match(/^\/document\/([a-z0-9-]+)\/mobile$/i);
    if (docMobile) return sendPage(res, 'pages/document-mobile.html');
    const docMatch = url.pathname.match(/^\/document\/([a-z0-9-]+)$/i);
    if (docMatch) return sendPage(res, 'pages/document-desktop.html');
    const readerMatch = url.pathname.match(/^\/reader\/([a-z0-9-]+)$/i);
    if (readerMatch) return sendPage(res, 'pages/pdf-reader-mobile.html');

    if (pages[url.pathname]) return sendPage(res, pages[url.pathname]);

    if (url.pathname.startsWith('/js/') || url.pathname.startsWith('/css/') || url.pathname.startsWith('/assets/') || url.pathname.startsWith('/files/')) {
      const target = safeFilePath(url.pathname);
      if (!target || !sendFile(res, target)) return json(res, 404, { success: false, message: 'File tidak ditemukan.' });
      return;
    }

    return sendPage(res, 'pages/home-desktop.html');
  } catch (error) {
    console.error(error);
    if (!res.headersSent) json(res, 500, { success: false, message: 'Terjadi kesalahan pada server.' });
  }
});

server.listen(PORT, HOST, () => {
  console.log(`Open Library UX Prototype running at http://${HOST}:${PORT}`);
  console.log(`Loaded ${documents.length} sample documents.`);
});
