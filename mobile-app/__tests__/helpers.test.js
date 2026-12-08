/**
 * Unit test helper murni (tanpa React Native component) - dok 04 bagian D:
 *   - apiFetch  : header auth, parse JSON, body kosong tidak throw
 *   - buildQuery: gabungan filter search/tag/sentiment, nilai kosong dilewati
 *   - resolveMediaUrl / avatarSource: URL absolut, relatif, kosong
 */

jest.mock('react-native-config', () => ({}));

describe('buildQuery', () => {
  let buildQuery;

  beforeAll(() => {
    buildQuery = require('../src/utils/api').buildQuery;
  });

  test('menggabungkan parameter non-kosong', () => {
    expect(buildQuery({ page: 2, search: 'kampus', sentiment: 'negative' }))
      .toBe('?page=2&search=kampus&sentiment=negative');
  });

  test('melewatkan nilai kosong/null/undefined', () => {
    expect(buildQuery({ page: 1, search: '', tag: null, sentiment: undefined, x: '  ' }))
      .toBe('?page=1');
  });

  test('tanpa parameter -> string kosong (bukan "?")', () => {
    expect(buildQuery()).toBe('');
    expect(buildQuery({ search: '', tag: '' })).toBe('');
  });

  test('nilai di-trim dan di-encode', () => {
    expect(buildQuery({ search: '  tugas akhir  ' })).toBe('?search=tugas%20akhir');
    expect(buildQuery({ search: 'a&b=c' })).toBe('?search=a%26b%3Dc');
  });
});

describe('apiFetch', () => {
  let apiFetch;
  let API_BASE_URL;

  beforeAll(() => {
    const api = require('../src/utils/api');
    apiFetch = api.apiFetch;
    API_BASE_URL = api.API_BASE_URL;
  });

  beforeEach(() => {
    global.fetch = jest.fn();
  });

  afterEach(() => {
    jest.resetAllMocks();
  });

  test('mengirim header Authorization saat token ada', async () => {
    global.fetch.mockResolvedValueOnce(
      new Response(JSON.stringify({ ok: true }), { status: 200 }),
    );

    await apiFetch('/api/feeds', { token: 'abc123' });

    const [url, init] = global.fetch.mock.calls[0];
    expect(url).toBe(`${API_BASE_URL}/api/feeds`);
    expect(init.headers.Authorization).toBe('Bearer abc123');
    expect(init.headers.Accept).toBe('application/json');
    expect(init.method).toBe('GET');
  });

  test('tanpa token -> tidak ada header Authorization', async () => {
    global.fetch.mockResolvedValueOnce(
      new Response(JSON.stringify({}), { status: 200 }),
    );

    await apiFetch('/api/login', { method: 'POST', body: { login: 'x' } });

    const [, init] = global.fetch.mock.calls[0];
    expect(init.headers.Authorization).toBeUndefined();
    expect(init.body).toBe(JSON.stringify({ login: 'x' }));
  });

  test('body kosong (mis. endpoint vote) tidak throw dan data null', async () => {
    global.fetch.mockResolvedValueOnce(new Response('', { status: 200 }));

    const result = await apiFetch('/api/forum/1/vote', { token: 't', method: 'POST' });

    expect(result.ok).toBe(true);
    expect(result.status).toBe(200);
    expect(result.data).toBeNull();
  });

  test('body non-JSON (mis. HTML error page) tidak throw', async () => {
    global.fetch.mockResolvedValueOnce(
      new Response('<html>server error</html>', {
        status: 500,
        headers: { 'Content-Type': 'text/html' },
      }),
    );

    const result = await apiFetch('/api/user/profile', { token: 't' });

    expect(result.ok).toBe(false);
    expect(result.status).toBe(500);
    expect(result.data).toBeNull();
  });

  test('meneruskan status ok=false tanpa throw', async () => {
    global.fetch.mockResolvedValueOnce(
      new Response(JSON.stringify({ message: 'Unauthenticated.' }), { status: 401 }),
    );

    const result = await apiFetch('/api/feeds', { token: 'bad' });

    expect(result.ok).toBe(false);
    expect(result.status).toBe(401);
    expect(result.data.message).toBe('Unauthenticated.');
  });
});

describe('apiUpload', () => {
  let apiUpload;
  let API_BASE_URL;

  beforeAll(() => {
    const api = require('../src/utils/api');
    apiUpload = api.apiUpload;
    API_BASE_URL = api.API_BASE_URL;
  });

  beforeEach(() => {
    global.fetch = jest.fn();
  });

  afterEach(() => {
    jest.resetAllMocks();
  });

  test('multipart: tanpa Content-Type JSON, FormData diteruskan apa adanya', async () => {
    global.fetch.mockResolvedValueOnce(new Response(JSON.stringify({ success: true }), { status: 200 }));

    const formData = new FormData();
    formData.append('_method', 'PUT');
    formData.append('title', 'Judul baru');

    await apiUpload('/api/feeds/12', { token: 't', formData });

    const [url, init] = global.fetch.mock.calls[0];
    expect(url).toBe(`${API_BASE_URL}/api/feeds/12`);
    // Boundary multipart harus dibuat runtime - helper TIDAK boleh menyetel
    // Content-Type application/json (itu akan merusak parsing di server).
    expect(init.headers['Content-Type']).toBeUndefined();
    expect(init.headers.Accept).toBe('application/json');
    expect(init.headers.Authorization).toBe('Bearer t');
    expect(init.body).toBe(formData);
  });

  test('multipart: tanpa token -> tanpa header Authorization', async () => {
    global.fetch.mockResolvedValueOnce(new Response('', { status: 200 }));

    await apiUpload('/api/feeds/1', { formData: new FormData() });

    const [, init] = global.fetch.mock.calls[0];
    expect(init.headers.Authorization).toBeUndefined();
    expect(init.method).toBe('POST');
  });

  test('multipart: body non-JSON tidak throw, ok terpropagasi', async () => {
    global.fetch.mockResolvedValueOnce(
      new Response('<html>error</html>', { status: 422, headers: { 'Content-Type': 'text/html' } }),
    );

    const result = await apiUpload('/api/forum/3', { token: 't', formData: new FormData() });

    expect(result.ok).toBe(false);
    expect(result.status).toBe(422);
    expect(result.data).toBeNull();
  });
});

describe('resolveMediaUrl', () => {
  let resolveMediaUrl;
  let API_BASE_URL;

  beforeAll(() => {
    resolveMediaUrl = require('../src/utils/media').resolveMediaUrl;
    API_BASE_URL = require('../src/utils/api').API_BASE_URL;
  });

  test('null / undefined / string kosong -> null', () => {
    expect(resolveMediaUrl(null)).toBeNull();
    expect(resolveMediaUrl(undefined)).toBeNull();
    expect(resolveMediaUrl('')).toBeNull();
  });

  test('host lokal backend (127.0.0.1) ditulis ulang ke host API', () => {
    expect(resolveMediaUrl('http://127.0.0.1:8000/storage/posts/a.jpg'))
      .toBe(`${API_BASE_URL}/storage/posts/a.jpg`);
  });

  test('host eksternal (randomuser.me) dibiarkan utuh', () => {
    expect(resolveMediaUrl('https://randomuser.me/api/portraits/m/1.jpg'))
      .toBe('https://randomuser.me/api/portraits/m/1.jpg');
  });

  test('path relatif dijadikan absolut terhadap host API', () => {
    expect(resolveMediaUrl('storage/posts/a.jpg')).toBe(`${API_BASE_URL}/storage/posts/a.jpg`);
    expect(resolveMediaUrl('/storage/posts/a.jpg')).toBe(`${API_BASE_URL}/storage/posts/a.jpg`);
  });

  test('host tanpa path berarti tidak ada gambar -> null', () => {
    expect(resolveMediaUrl('http://127.0.0.1:8000')).toBeNull();
    expect(resolveMediaUrl('http://127.0.0.1:8000/')).toBeNull();
  });
});

describe('avatarSource', () => {
  let avatarSource;

  beforeAll(() => {
    avatarSource = require('../src/utils/media').avatarSource;
  });

  test('fallback ke avatar inisial saat kosong', () => {
    const source = avatarSource(null, 'Budi Santoso');
    expect(source.uri).toContain('https://ui-avatars.com/api/?name=Budi%20Santoso');
  });

  test('nama kosong -> label "User"', () => {
    const source = avatarSource('', '');
    expect(source.uri).toContain('name=User');
  });

  test('pakai avatar backend saat tersedia', () => {
    const source = avatarSource('http://127.0.0.1:8000/storage/avatar.jpg', 'Budi');
    expect(source.uri).toMatch(/storage\/avatar\.jpg$/);
  });
});
