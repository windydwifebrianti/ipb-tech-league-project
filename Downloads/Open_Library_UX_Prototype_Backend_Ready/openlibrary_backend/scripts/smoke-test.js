'use strict';
const base = process.env.BASE_URL || 'http://127.0.0.1:3000';
const checks = [];
async function check(name, path, verify) {
  const response = await fetch(`${base}${path}`);
  const contentType = response.headers.get('content-type') || '';
  let payload = null;
  if (contentType.includes('application/json')) payload = await response.json();
  const ok = response.ok && verify(response, payload, contentType);
  checks.push({ name, ok, status: response.status });
  if (!ok) throw new Error(`Gagal: ${name} (HTTP ${response.status})`);
}
(async () => {
  await check('Health API', '/api/health', (_, data) => data.success && data.status === 'ok');
  await check('Search Python', '/api/search?q=python', (_, data) => data.success && data.total > 0);
  await check('Typo correction', '/api/search?q=phyton', (_, data) => data.corrected && data.didYouMean.includes('python') && data.total > 0);
  await check('Autocomplete suggestion', '/api/suggest?q=phyton', (_, data) => data.suggestions.some((x) => x.corrected && x.text === 'python'));
  await check('Synonym search', '/api/search?q=data%20analysis', (_, data) => data.total > 0);
  await check('Year and type filters', '/api/search?q=python&types=Buku&year=2024', (_, data) => data.data.every((d) => d.type === 'Buku' && d.year === 2024));
  await check('Document detail', '/api/documents/book-python-2024', (_, data) => data.success && data.data.id === 'book-python-2024');
  await check('Homepage route', '/', (_, __, type) => type.includes('text/html'));
  await check('Search results route', '/search?q=python', (_, __, type) => type.includes('text/html'));
  await check('PDF download route', '/api/documents/book-python-2024/pdf', (_, __, type) => type.includes('application/pdf'));
  console.log(`\n${checks.length} smoke tests passed.`);
  for (const item of checks) console.log(`✓ ${item.name} (${item.status})`);
})().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
