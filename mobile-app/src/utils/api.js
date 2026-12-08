// Single source of truth untuk request ke Laravel backend.
// Base URL dari react-native-config (.env). Default: http://10.0.2.2:8000 (emulator -> host loopback).
// Fallback hard-coded supaya app tetap jalan jika native config belum ter-link (rebuild/Jest).

import Config from 'react-native-config';

export const API_BASE_URL = Config?.API_BASE_URL || 'http://10.0.2.2:8000';

let onUnauthorized = null;

export const setUnauthorizedHandler = (handler) => {
  onUnauthorized = handler;
};

const handleUnauthorized = (response, token) => {
  if (response.status === 401 && token) {
    onUnauthorized?.();
  }
};

// Build query string dari object, skip nilai kosong.
export const buildQuery = (params = {}) => {
  const entries = Object.entries(params || {}).filter(
    ([, value]) => value !== undefined && value !== null && String(value).trim() !== '',
  );
  if (entries.length === 0) {
    return '';
  }
  return `?${entries.map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value).trim())}`).join('&')}`;
};

// Authenticated JSON request. body: plain object -> JSON. Returns { ok, status, data }.
export const apiFetch = async (path, { token, method = 'GET', body } = {}) => {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });

  // Beberapa endpoint (mis. vote) bisa balikin body kosong/non-JSON
  const text = await response.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = null;
    }
  }

  handleUnauthorized(response, token);
  return { ok: response.ok, status: response.status, data };
};

// Authenticated multipart (FormData) request untuk create/edit konten ber-gambar.
// Content-Type sengaja tidak diisi agar runtime menambah boundary otomatis (axios 1.x di RN gagal di sini).
// Untuk PUT/PATCH, pakai method spoofing: formData.append('_method', 'PUT') lalu kirim POST.
export const apiUpload = async (path, { token, formData, method = 'POST' } = {}) => {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: formData,
  });

  const text = await response.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = null;
    }
  }

  handleUnauthorized(response, token);
  return { ok: response.ok, status: response.status, data };
};

export default apiFetch;
