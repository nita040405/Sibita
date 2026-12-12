import { reactive } from 'vue';
import { apiRequest } from './api.js';

const SESSION_KEY = 'thesis-guidance-session';

export const sessionState = reactive({
  token: '',
  user: null,
  ready: false,
});

function persistSession(token, user) {
  sessionState.token = token;
  sessionState.user = user;
  try {
    sessionStorage.setItem(SESSION_KEY, JSON.stringify({ token, user }));
  } catch {
    // The in-memory session remains usable when browser storage is disabled.
  }
}

function clearSession() {
  sessionState.token = '';
  sessionState.user = null;
  try {
    sessionStorage.removeItem(SESSION_KEY);
  } catch {
    // Nothing else is needed when storage is unavailable.
  }
}

export async function signUp(details) {
  const response = await apiRequest('register', {
    method: 'POST',
    body: details,
  });
  const { token, user } = response?.data || {};

  if (!token || !user || user.role !== 'mahasiswa') {
    throw new Error('Respons registrasi tidak lengkap.');
  }

  persistSession(token, user);
  return user;
}

export async function signIn(credentials) {
  const response = await apiRequest('login', {
    method: 'POST',
    body: credentials,
  });
  const { token, user } = response?.data || {};

  if (!token || !user || !['mahasiswa', 'kaprodi'].includes(user.role)) {
    throw new Error('Respons autentikasi tidak lengkap atau role tidak dikenal.');
  }

  persistSession(token, user);
  return user;
}

export async function restoreSession() {
  try {
    let saved = null;
    try {
      saved = JSON.parse(sessionStorage.getItem(SESSION_KEY) || 'null');
    } catch {
      saved = null;
    }

    if (saved?.token) {
      const response = await apiRequest('user', { token: saved.token });
      const user = response?.data;
      if (user && ['mahasiswa', 'kaprodi'].includes(user.role)) {
        persistSession(saved.token, user);
      } else {
        clearSession();
      }
    }
  } catch {
    clearSession();
  } finally {
    sessionState.ready = true;
  }
}

export async function signOut() {
  const token = sessionState.token;
  try {
    if (token) {
      await apiRequest('logout', { method: 'POST', token });
    }
  } finally {
    clearSession();
  }
}
