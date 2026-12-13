<script setup>
import { ref, useSlots, watchEffect } from 'vue';

const props = defineProps({
  title: { type: String, required: true },
  roleLabel: { type: String, required: true },
  sidebarRoleLabel: { type: String, default: '' },
  user: { type: Object, required: true },
  avatarUrl: { type: String, default: '' },
  activeView: { type: String, required: true },
  navItems: { type: Array, required: true },
  busy: { type: Boolean, default: false },
});
const emit = defineEmits(['navigate', 'logout']);
const slots = useSlots();
const hasTopbarActions = Boolean(slots['topbar-actions']);
const mobileMenuOpen = ref(false);
const avatarImageFailed = ref(false);
const dateReference = new Date();
const dashboardDate = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
  timeZone: 'Asia/Makassar',
}).format(dateReference);
const dashboardDateParts = new Intl.DateTimeFormat('en-CA', {
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  timeZone: 'Asia/Makassar',
}).formatToParts(dateReference);
const dashboardDateIso = Object.fromEntries(dashboardDateParts.map(({ type, value }) => [type, value]));
const dashboardDateTime = `${dashboardDateIso.year}-${dashboardDateIso.month}-${dashboardDateIso.day}`;

watchEffect(() => {
  document.title = props.title ? `${props.title} | SIBITA` : 'SIBITA | Sistem Bimbingan Tugas Akhir';
});

function navigate(view) {
  emit('navigate', view);
  mobileMenuOpen.value = false;
}
</script>

<template>
  <div class="dashboard-frame">
    <button
      class="sidebar-scrim"
      :class="{ 'sidebar-scrim--visible': mobileMenuOpen }"
      type="button"
      aria-label="Tutup menu navigasi"
      @click="mobileMenuOpen = false"
    ></button>
    <aside class="dashboard-sidebar" :class="{ 'dashboard-sidebar--open': mobileMenuOpen }">
      <a class="sidebar-brand" href="#beranda" @click.prevent="navigate('beranda')">
        <span class="sidebar-brand__logo-tile">
          <img class="sidebar-brand__logo" src="/images/logo-uinsi.webp" alt="Logo lengkap UINSI Samarinda" width="60" height="60" />
        </span>
        <span class="sidebar-brand__copy">
          <strong>SIBITA</strong>
          <small>Sistem Bimbingan Tugas Akhir</small>
        </span>
      </a>

      <div class="sidebar-section-label">MENU UTAMA</div>
      <nav class="sidebar-nav" :aria-label="`Navigasi ${roleLabel}`">
        <button
          v-for="item in navItems"
          :key="item.id"
          class="sidebar-nav__item"
          :class="{ 'sidebar-nav__item--active': activeView === item.id }"
          type="button"
          :aria-current="activeView === item.id ? 'page' : undefined"
          @click="navigate(item.id)"
        >
          <span class="sidebar-nav__icon" aria-hidden="true">{{ item.icon }}</span>
          <span>{{ item.label }}</span>
          <span v-if="item.count > 0" class="sidebar-nav__count">{{ item.count }}</span>
        </button>
      </nav>

      <div class="sidebar-bottom">
        <div class="sidebar-account">
          <img
            v-if="avatarUrl && !avatarImageFailed"
            class="sidebar-avatar-image"
            :class="{ 'sidebar-avatar-image--kaprodi': roleLabel === 'Ketua Program Studi' }"
            :src="avatarUrl"
            :alt="`Foto profil ${user.name || roleLabel}`"
            @error="avatarImageFailed = true"
          />
          <span v-else class="sidebar-avatar" :class="{ 'sidebar-avatar--kaprodi': roleLabel === 'Ketua Program Studi' }" aria-hidden="true">{{ (user.name || roleLabel).slice(0, 1).toUpperCase() }}</span>
          <span class="sidebar-account__copy">
            <strong>{{ user.name || roleLabel }}</strong>
            <small>{{ sidebarRoleLabel || roleLabel }} · {{ user.identifier || 'Sesi aktif' }}</small>
          </span>
        </div>
        <button class="sidebar-logout" type="button" :disabled="busy" @click="emit('logout')">
          <span aria-hidden="true">↪</span>
          <span>{{ busy ? 'Keluar...' : 'Keluar' }}</span>
        </button>
      </div>
    </aside>

    <div class="dashboard-main">
      <header class="dashboard-topbar">
        <button
          class="mobile-menu-button"
          type="button"
          aria-label="Buka menu navigasi"
          :aria-expanded="mobileMenuOpen"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <span></span><span></span><span></span>
        </button>
        <div class="dashboard-topbar__title">
          <span class="dashboard-topbar__eyebrow">{{ roleLabel }}</span>
          <h1>{{ title }}</h1>
        </div>
        <div class="dashboard-topbar__right">
          <div class="dashboard-date" aria-label="Tanggal saat ini, zona waktu WITA">
            <svg class="dashboard-date__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <rect x="3.5" y="5" width="17" height="16" rx="2.5" />
              <path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M7.5 13h.01M12 13h.01M16.5 13h.01M7.5 17h.01M12 17h.01" />
            </svg>
            <time :datetime="dashboardDateTime">{{ dashboardDate }}</time>
          </div>
          <div class="topbar-user" :class="{ 'topbar-user--with-actions': hasTopbarActions }">
            <slot name="topbar-actions"></slot>
            <span class="topbar-user__dot"></span>
            <span class="topbar-user__name">{{ user.name || roleLabel }}</span>
          </div>
        </div>
      </header>
      <main class="dashboard-content">
        <slot></slot>
      </main>
      <footer class="dashboard-footer">
        <strong>SIBITA</strong><span>Sistem Bimbingan Tugas Akhir</span>
        <small>Integrasi Layanan Akademik dalam Pengelolaan Bimbingan Tugas Akhir.</small>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.dashboard-frame {
  --green-900: var(--sibita-green-900);
  --green-800: var(--sibita-green-800);
  --green-700: var(--sibita-green-700);
  --green-600: var(--sibita-green-600);
  --green-100: var(--sibita-sage-100);
  --green-50: var(--sibita-sage-50);
  --ink: var(--sibita-ink);
  --muted: var(--sibita-muted);
  --line: var(--sibita-line);
  min-height: 100svh;
  color: var(--ink);
  background-color: var(--sibita-sage-50);
  background-image:
    linear-gradient(132deg, rgb(226 239 227 / 76%) 0%, rgb(245 249 245 / 82%) 100%),
    url('/images/kampus-dashboard.webp');
  background-position: center, center 45%;
  background-size: cover, cover;
  background-repeat: no-repeat, no-repeat;
  background-attachment: fixed, fixed;
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.dashboard-sidebar {
  position: fixed;
  z-index: 30;
  inset: 0 auto 0 0;
  display: flex;
  width: 16.5rem;
  flex-direction: column;
  padding: 1.45rem 1rem 1rem;
  color: #fff;
  background: var(--sibita-gradient-sidebar);
  box-shadow: 0.5rem 0 1.8rem rgb(11 48 36 / 13%);
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.25rem 0.5rem 0.95rem;
  margin-bottom: 0.55rem;
  border-bottom: 1px solid rgb(255 255 255 / 22%);
  color: inherit;
  text-decoration: none;
}

.sidebar-brand__logo-tile {
  display: block;
  width: 3.75rem;
  height: 3.75rem;
  flex: 0 0 3.75rem;
  overflow: hidden;
  border: 1px solid rgb(16 67 47 / 10%);
  border-radius: 0.82rem;
  background: #fff;
  box-shadow: 0 0.3rem 0.75rem rgb(0 0 0 / 12%);
}

.sidebar-brand__logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}

.sidebar-brand__copy,
.sidebar-account__copy {
  display: grid;
  min-width: 0;
  gap: 0.18rem;
}

.sidebar-brand__copy strong {
  font-size: 0.88rem;
  letter-spacing: -0.025em;
}

.sidebar-brand__copy small,
.sidebar-account__copy small {
  color: rgb(255 255 255 / 67%);
  font-size: 0.68rem;
  line-height: 1.35;
}

.sidebar-account__copy small {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dashboard-footer {
  display: grid;
  gap: 0.2rem;
  margin: 0 clamp(1.2rem, 4vw, 3rem);
  padding: 1rem 0 1.35rem;
  border-top: 1px solid var(--line);
  color: var(--sibita-muted);
  font-size: 0.72rem;
}

.dashboard-footer strong { color: var(--sibita-green-700); font-size: 0.78rem; letter-spacing: 0.06em; }
.dashboard-footer small { font-size: 0.68rem; line-height: 1.5; }

.sidebar-section-label {
  padding: 0.55rem 0.7rem;
  color: rgb(255 255 255 / 53%);
  font-size: 0.64rem;
  font-weight: 800;
  letter-spacing: 0.12em;
}

.sidebar-nav {
  display: grid;
  gap: 0.32rem;
}

.sidebar-nav__item {
  display: flex;
  min-height: 2.85rem;
  align-items: center;
  gap: 0.72rem;
  padding: 0.65rem 0.75rem;
  border: 1px solid transparent;
  border-radius: 0.72rem;
  color: rgb(255 255 255 / 78%);
  background: transparent;
  cursor: pointer;
  font: inherit;
  font-size: 0.82rem;
  font-weight: 620;
  text-align: left;
  transition: background-color 150ms ease, color 150ms ease;
}

.sidebar-nav__item:hover,
.sidebar-nav__item--active {
  color: #fff;
  background: rgb(255 255 255 / 13%);
}

.sidebar-nav__item--active {
  border-color: rgb(255 255 255 / 12%);
  box-shadow: inset 3px 0 var(--sibita-sage-300);
}

.sidebar-nav__icon {
  display: grid;
  width: 1.35rem;
  flex: 0 0 1.35rem;
  place-items: center;
  color: var(--sibita-sage-200);
  font-size: 1rem;
}

.sidebar-nav__count {
  display: grid;
  min-width: 1.35rem;
  height: 1.35rem;
  margin-left: auto;
  padding-inline: 0.32rem;
  place-items: center;
  border-radius: 999px;
  color: var(--sibita-green-800);
  background: var(--sibita-sage-200);
  font-size: 0.68rem;
  font-weight: 800;
}

.sidebar-bottom {
  display: grid;
  gap: 0.9rem;
  margin-top: auto;
  padding-top: 1rem;
  border-top: 1px solid rgb(255 255 255 / 13%);
}

.sidebar-account {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
  padding: 0.3rem;
}

.sidebar-avatar-image {
  display: block;
  width: 2.35rem;
  height: 2.35rem;
  flex: 0 0 2.35rem;
  border: 1px solid rgb(255 255 255 / 20%);
  border-radius: 50%;
  object-fit: cover;
  object-position: center 38%;
}

.sidebar-avatar-image--kaprodi {
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
}

.sidebar-avatar {
  display: grid;
  width: 2.35rem;
  flex: 0 0 2.35rem;
  aspect-ratio: 1;
  place-items: center;
  border-radius: 50%;
  color: var(--sibita-green-800);
  background: var(--sibita-sage-200);
  font-size: 0.86rem;
  font-weight: 800;
}

.sidebar-avatar--kaprodi {
  width: 44px;
  flex: 0 0 44px;
}

.sidebar-account__copy strong {
  overflow: hidden;
  font-size: 0.77rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sidebar-logout {
  display: flex;
  min-height: 2.65rem;
  align-items: center;
  gap: 0.7rem;
  padding: 0.6rem 0.75rem;
  border: 1px solid rgb(255 255 255 / 14%);
  border-radius: 0.68rem;
  color: rgb(255 255 255 / 86%);
  background: rgb(255 255 255 / 6%);
  cursor: pointer;
  font: inherit;
  font-size: 0.8rem;
  text-align: left;
}

.sidebar-logout:hover:not(:disabled) {
  background: rgb(255 255 255 / 13%);
}

.sidebar-logout:disabled {
  cursor: wait;
  opacity: 0.7;
}

.dashboard-main {
  min-height: 100svh;
  margin-left: 16.5rem;
}

.dashboard-topbar {
  position: sticky;
  z-index: 10;
  top: 0;
  display: flex;
  min-height: 5.25rem;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem clamp(1.2rem, 4vw, 3rem);
  border-bottom: 1px solid var(--line);
  background: rgb(255 255 255 / 94%);
  backdrop-filter: blur(14px);
}

.dashboard-topbar__eyebrow {
  color: var(--green-700);
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.11em;
  text-transform: uppercase;
}

.dashboard-topbar__title h1 {
  margin: 0.13rem 0 0;
  color: var(--green-900);
  font-size: 1.13rem;
  font-weight: 770;
  letter-spacing: -0.04em;
}

.dashboard-topbar__right {
  display: flex;
  min-width: 0;
  flex: 0 0 auto;
  align-items: center;
  gap: 0.75rem;
}

.dashboard-date {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
  padding: 0.45rem 0.65rem;
  border: 1px solid var(--line);
  border-radius: 0.65rem;
  color: var(--muted);
  background: var(--green-50);
  font-size: 0.69rem;
  font-weight: 650;
  white-space: nowrap;
}

.dashboard-date__icon {
  width: 1rem;
  height: 1rem;
  flex: 0 0 1rem;
  color: var(--green-700);
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.7;
}

.topbar-user {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  color: var(--sibita-muted);
  font-size: 0.78rem;
  font-weight: 650;
}

.topbar-user__name { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.topbar-user__dot {
  width: 0.52rem;
  aspect-ratio: 1;
  border-radius: 50%;
  background: var(--sibita-green-600);
  box-shadow: 0 0 0 0.2rem var(--sibita-sage-100);
}

.dashboard-content {
  width: min(100%, 92rem);
  margin: 0 auto;
  padding: clamp(1.2rem, 4vw, 2.5rem);
}

.mobile-menu-button,
.sidebar-scrim {
  display: none;
}

@media (max-width: 980px) {
  .dashboard-topbar { flex-wrap: wrap; }
  .dashboard-topbar__right { flex: 1 0 100%; justify-content: flex-end; }
}

@media (max-width: 760px) {
  .dashboard-sidebar {
    width: min(17rem, 84vw);
    transform: translateX(-105%);
    transition: transform 180ms ease;
  }

  .dashboard-sidebar--open {
    transform: translateX(0);
  }

  .sidebar-scrim--visible {
    position: fixed;
    z-index: 20;
    inset: 0;
    display: block;
    border: 0;
    background: rgb(11 48 36 / 42%);
  }

  .dashboard-main {
    margin-left: 0;
  }

  .dashboard-topbar {
    justify-content: flex-start;
    padding-inline: 1rem;
  }

  .mobile-menu-button {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    flex: 0 0 2.5rem;
    align-content: center;
    justify-items: center;
    gap: 0.25rem;
    border: 1px solid var(--line);
    border-radius: 0.65rem;
    background: #fff;
    cursor: pointer;
  }

  .mobile-menu-button span {
    width: 1rem;
    height: 2px;
    border-radius: 2px;
    background: var(--green-800);
  }

  .topbar-user {
    margin-left: auto;
  }
}

@media (max-width: 480px) {
  .dashboard-topbar__right {
    display: grid;
    width: 100%;
    justify-items: end;
    gap: 0.4rem;
  }

  .dashboard-date { max-width: 100%; padding: 0.4rem 0.5rem; font-size: 0.62rem; }

  .topbar-user {
    max-width: 100%;
    margin-left: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .topbar-user--with-actions {
    max-width: 100%;
    overflow: visible;
    white-space: normal;
  }

  .dashboard-content {
    padding: 1rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    transition-duration: 0.01ms !important;
  }
}
</style>
