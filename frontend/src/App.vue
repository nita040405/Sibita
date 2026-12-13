<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import LandingView from './views/LandingView.vue';
import LoginView from './views/LoginView.vue';
import StudentDashboard from './views/StudentDashboard.vue';
import KaprodiDashboard from './views/KaprodiDashboard.vue';
import { sessionState, restoreSession } from './services/session.js';

function normalizePath(path) {
  const normalized = path.replace(/\/+$/, '');
  return normalized || '/';
}

const currentPath = ref(normalizePath(window.location.pathname));

function setPath(path, replace = false) {
  const nextPath = normalizePath(path);
  if (normalizePath(window.location.pathname) !== nextPath) {
    const method = replace ? 'replaceState' : 'pushState';
    window.history[method](window.history.state, '', nextPath);
  }
  currentPath.value = nextPath;
}

function navigate(path) {
  setPath(path);
  window.scrollTo(0, 0);
}

function syncRouteWithSession() {
  if (!sessionState.ready) return;

  if (sessionState.user) {
    const dashboardPath = sessionState.user.role === 'mahasiswa'
      ? '/dashboard/mahasiswa'
      : '/dashboard/kaprodi';
    if (currentPath.value !== dashboardPath) setPath(dashboardPath, true);
    return;
  }

  if (!['/', '/login'].includes(currentPath.value)) {
    setPath('/login', true);
  }
}

function handlePopState() {
  currentPath.value = normalizePath(window.location.pathname);
}

watch(
  () => [sessionState.ready, sessionState.user?.role, currentPath.value],
  syncRouteWithSession,
  { immediate: true },
);

watch(currentPath, (path) => {
  if (path === '/') document.title = 'SIBITA | Sistem Bimbingan Tugas Akhir';
  if (path === '/login') document.title = 'Masuk | SIBITA';
}, { immediate: true });

onMounted(() => {
  window.addEventListener('popstate', handlePopState);
  restoreSession();
});

onBeforeUnmount(() => window.removeEventListener('popstate', handlePopState));
</script>

<template>
  <div v-if="!sessionState.ready" class="session-loading" role="status">
    Memverifikasi sesi akun...
  </div>
  <LandingView v-else-if="!sessionState.user && currentPath === '/'" @navigate="navigate" />
  <LoginView v-else-if="!sessionState.user && currentPath === '/login'" />
  <StudentDashboard v-else-if="sessionState.user?.role === 'mahasiswa'" />
  <KaprodiDashboard v-else-if="sessionState.user?.role === 'kaprodi'" />
  <LandingView v-else @navigate="navigate" />
</template>

<style>
.session-loading {
  display: grid;
  min-height: 100svh;
  place-items: center;
  color: var(--sibita-green-700);
  background: var(--sibita-sage-50);
  font: 600 0.95rem/1.5 Inter, ui-sans-serif, system-ui, sans-serif;
}
</style>

