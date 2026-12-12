<script setup>
import { onMounted } from 'vue';
import LoginView from './views/LoginView.vue';
import StudentDashboard from './views/StudentDashboard.vue';
import KaprodiDashboard from './views/KaprodiDashboard.vue';
import { sessionState, restoreSession } from './services/session.js';

onMounted(restoreSession);
</script>

<template>
  <div v-if="!sessionState.ready" class="session-loading" role="status">
    Memverifikasi sesi akun...
  </div>
  <LoginView v-else-if="!sessionState.user" />
  <StudentDashboard v-else-if="sessionState.user.role === 'mahasiswa'" />
  <KaprodiDashboard v-else-if="sessionState.user.role === 'kaprodi'" />
  <LoginView v-else />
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

