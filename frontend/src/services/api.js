const API_BASE_URL = (import.meta.env?.VITE_API_BASE_URL || '/api').replace(/\/+$/, '');

export class ApiError extends Error {
  constructor(message, { status = null, data = null, cause = undefined } = {}) {
    super(message, cause === undefined ? undefined : { cause });
    this.name = 'ApiError';
    this.status = status;
    this.data = data;
  }
}

function isFormData(value) {
  return typeof FormData !== 'undefined' && value instanceof FormData;
}

function isBlob(value) {
  return typeof Blob !== 'undefined' && value instanceof Blob;
}

export async function apiRequest(path, options = {}) {
  const {
    token,
    headers: suppliedHeaders,
    body: suppliedBody,
    ...fetchOptions
  } = options;
  const headers = new Headers(suppliedHeaders);
  const endpoint = `${API_BASE_URL}/${String(path).replace(/^\/+/, '')}`;
  let body = suppliedBody;

  if (!headers.has('Accept')) {
    headers.set('Accept', 'application/json');
  }

  if (token) {
    headers.set('Authorization', `Bearer ${token}`);
  }

  if (body !== null && typeof body === 'object' && !isFormData(body) && !isBlob(body)) {
    if (!headers.has('Content-Type')) {
      headers.set('Content-Type', 'application/json');
    }
    body = JSON.stringify(body);
  }

  let response;

  try {
    response = await fetch(endpoint, { ...fetchOptions, headers, body });
  } catch (cause) {
    throw new ApiError('Tidak dapat terhubung ke backend API.', { cause });
  }

  let data = null;
  const contentType = response.headers.get('content-type') || '';

  if (response.status !== 204) {
    data = contentType.includes('application/json')
      ? await response.json()
      : await response.text();
  }

  if (!response.ok) {
    const message = data && typeof data === 'object' && typeof data.message === 'string'
      ? data.message
      : `Permintaan API gagal (${response.status}).`;

    throw new ApiError(message, { status: response.status, data });
  }

  return data;
}
