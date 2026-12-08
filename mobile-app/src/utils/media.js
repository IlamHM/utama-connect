// Resolve URL media dari backend agar bisa dijangkau device.
// Backend membangun URL asset() dari APP_URL (mis. http://127.0.0.1:8000) yang tidak reachable dari device,
// jadi host dinormalisasi ke host yang sama dengan API.

import { API_BASE_URL } from './api';

const API_HOST = API_BASE_URL;

// Resolve media/avatar backend jadi absolute URL. Null jika tidak ada yang bisa ditampilkan.
export const resolveMediaUrl = (value) => {
  if (!value || typeof value !== 'string') {
    return null;
  }

  // Absolute URL (asset()) -> rewrite host ke host API
  const absoluteMatch = value.match(/^https?:\/\/[^/]+(\/.*)?$/i);
  if (absoluteMatch) {
    const path = absoluteMatch[1] || '';
    // Host tanpa path (mis. asset(null)) = tidak ada gambar
    if (path === '' || path === '/') {
      return null;
    }
    // Hanya rewrite host lokal; URL eksternal asli dibiarkan
    if (/^https?:\/\/(127\.0\.0\.1|localhost|10\.0\.2\.2)/i.test(value)) {
      return `${API_HOST}${path}`;
    }
    return value;
  }

  // Relative path dari backend
  const path = value.startsWith('/') ? value : `/${value}`;
  return `${API_HOST}${path}`;
};

// <Image> source untuk avatar, fallback ke avatar inisial jika tidak ada foto.
export const avatarSource = (value, name) => {
  const resolved = resolveMediaUrl(value);
  if (resolved) {
    return { uri: resolved };
  }

  const label = encodeURIComponent((name || 'User').trim() || 'User');
  return {
    uri: `https://ui-avatars.com/api/?name=${label}&background=random&size=128`,
  };
};

export default resolveMediaUrl;
