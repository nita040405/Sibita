<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  notifications: { type: Array, default: () => [] },
  readStorageKey: { type: String, required: true },
});
const emit = defineEmits(['opened', 'select']);

const root = ref(null);
const isOpen = ref(false);
const readIds = ref([]);

watch(() => props.readStorageKey, (key) => {
  try {
    const stored = JSON.parse(localStorage.getItem(key) || '[]');
    readIds.value = Array.isArray(stored) ? stored : [];
  } catch {
    readIds.value = [];
  }
}, { immediate: true });

const displayNotifications = computed(() => props.notifications.map((notification) => ({
  ...notification,
  unread: !readIds.value.includes(notification.id),
})));
const unreadCount = computed(() => displayNotifications.value.filter((notification) => notification.unread).length);

function markNotificationsRead() {
  const known = new Set(readIds.value);
  props.notifications.forEach((notification) => known.add(notification.id));
  readIds.value = [...known].slice(-250);
  try {
    localStorage.setItem(props.readStorageKey, JSON.stringify(readIds.value));
  } catch {
    // The current dropdown remains usable when local storage is unavailable.
  }
  emit('opened');
}

function toggleDropdown() {
  isOpen.value = !isOpen.value;
  if (isOpen.value) markNotificationsRead();
}

function selectNotification(notification) {
  if (!notification.action) return;
  isOpen.value = false;
  emit('select', notification);
}

function closeOnOutsidePointer(event) {
  if (root.value && !root.value.contains(event.target)) {
    isOpen.value = false;
  }
}

function closeOnEscape(event) {
  if (event.key === 'Escape') isOpen.value = false;
}

onMounted(() => {
  document.addEventListener('pointerdown', closeOnOutsidePointer);
  document.addEventListener('keydown', closeOnEscape);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', closeOnOutsidePointer);
  document.removeEventListener('keydown', closeOnEscape);
});
</script>

<template>
  <div ref="root" class="notification-menu">
    <button
      class="notification-menu__trigger"
      type="button"
      :aria-label="unreadCount ? `Notifikasi, ${unreadCount} belum dibaca` : 'Notifikasi'"
      :aria-expanded="isOpen"
      aria-haspopup="true"
      @click.stop="toggleDropdown"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
        <path d="M10 21h4" />
      </svg>
      <span v-if="unreadCount" class="notification-menu__badge" aria-hidden="true">
        {{ unreadCount > 9 ? '9+' : unreadCount }}
      </span>
    </button>

    <Transition name="notification-menu-fade">
      <section
        v-if="isOpen"
        class="notification-menu__dropdown"
        role="region"
        aria-label="Daftar notifikasi"
        aria-live="polite"
      >
        <header class="notification-menu__heading">
          <h2>Notifikasi</h2>
          <span v-if="unreadCount">{{ unreadCount }} belum dibaca</span>
        </header>

        <div v-if="displayNotifications.length" class="notification-menu__list">
          <article
            v-for="notification in displayNotifications"
            :key="notification.id"
            class="notification-item"
            :class="{
              'notification-item--unread': notification.unread,
              'notification-item--actionable': Boolean(notification.action),
            }"
            :role="notification.action ? 'button' : undefined"
            :tabindex="notification.action ? 0 : undefined"
            @click="selectNotification(notification)"
            @keydown.enter.prevent="selectNotification(notification)"
            @keydown.space.prevent="selectNotification(notification)"
          >
            <span class="notification-item__marker" aria-hidden="true"></span>
            <div class="notification-item__content">
              <div class="notification-item__title-row">
                <strong>{{ notification.title }}</strong>
                <time :datetime="notification.timestamp">{{ notification.dateLabel }}</time>
              </div>
              <p>{{ notification.message }}</p>
            </div>
          </article>
        </div>
        <p v-else class="notification-menu__empty">Belum ada notifikasi.</p>
      </section>
    </Transition>
  </div>
</template>

<style scoped>
.notification-menu { position: relative; display: inline-flex; flex: 0 0 auto; }
.notification-menu__trigger {
  position: relative;
  display: grid;
  width: 2.25rem;
  height: 2.25rem;
  place-items: center;
  border: 1px solid transparent;
  border-radius: 0.68rem;
  color: var(--sibita-green-700);
  background: transparent;
  cursor: pointer;
  transition: background-color 150ms ease, border-color 150ms ease;
}
.notification-menu__trigger:hover,
.notification-menu__trigger[aria-expanded="true"] { border-color: var(--sibita-line); background: var(--sibita-sage-100); }
.notification-menu__trigger svg { width: 1.2rem; height: 1.2rem; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.notification-menu__badge {
  position: absolute;
  top: 0.05rem;
  right: 0.02rem;
  display: grid;
  min-width: 1rem;
  height: 1rem;
  place-items: center;
  padding-inline: 0.2rem;
  border: 2px solid #fff;
  border-radius: 999px;
  color: #fff;
  background: var(--sibita-green-600);
  font-size: 0.55rem;
  font-weight: 800;
  line-height: 1;
}
.notification-menu__dropdown {
  position: absolute;
  z-index: 60;
  top: calc(100% + 0.65rem);
  right: 0;
  width: min(22rem, calc(100vw - 2rem));
  overflow: hidden;
  border: 1px solid var(--sibita-line);
  border-radius: 0.9rem;
  color: var(--sibita-green-900);
  background: #fff;
  box-shadow: 0 0.8rem 2.2rem rgb(11 48 36 / 16%);
}
.notification-menu__heading { display: flex; align-items: center; justify-content: space-between; gap: 0.8rem; padding: 0.9rem 1rem; border-bottom: 1px solid var(--sibita-line); }
.notification-menu__heading h2 { margin: 0; color: var(--sibita-green-900); font-size: 0.88rem; letter-spacing: -0.02em; }
.notification-menu__heading > span { color: var(--sibita-green-700); font-size: 0.66rem; font-weight: 700; }
.notification-menu__list { max-height: min(22rem, 60vh); overflow-y: auto; }
.notification-item { display: flex; gap: 0.65rem; padding: 0.85rem 1rem; border-bottom: 1px solid var(--sibita-line); }
.notification-item:last-child { border-bottom: 0; }
.notification-item--actionable { width: 100%; border-inline: 0; color: inherit; background: transparent; cursor: pointer; font: inherit; text-align: left; }
.notification-item--actionable:hover { background: var(--sibita-sage-50); }
.notification-item--actionable:focus-visible { outline: 2px solid var(--sibita-green-700); outline-offset: -2px; }
.notification-item--unread { background: var(--sibita-sage-100); }
.notification-item__marker { width: 0.45rem; height: 0.45rem; flex: 0 0 0.45rem; margin-top: 0.34rem; border-radius: 50%; background: transparent; }
.notification-item--unread .notification-item__marker { background: var(--sibita-green-600); box-shadow: 0 0 0 0.18rem var(--sibita-sage-200); }
.notification-item__content { min-width: 0; flex: 1; }
.notification-item__title-row { display: flex; align-items: baseline; justify-content: space-between; gap: 0.6rem; }
.notification-item__title-row strong { color: var(--sibita-green-900); font-size: 0.73rem; }
.notification-item__title-row time { flex: 0 0 auto; color: var(--sibita-muted); font-size: 0.62rem; }
.notification-item__content p { margin: 0.25rem 0 0; color: var(--sibita-muted); font-size: 0.7rem; line-height: 1.45; overflow-wrap: anywhere; }
.notification-menu__empty { margin: 0; padding: 1.25rem 1rem; color: var(--sibita-muted); font-size: 0.74rem; text-align: center; }
.notification-menu-fade-enter-active,
.notification-menu-fade-leave-active { transition: opacity 140ms ease, transform 140ms ease; }
.notification-menu-fade-enter-from,
.notification-menu-fade-leave-to { opacity: 0; transform: translateY(-0.25rem); }

@media (max-width: 480px) {
  .notification-menu__dropdown {
    position: fixed;
    top: calc(5.25rem + 0.45rem);
    right: 1rem;
    left: 1rem;
    width: auto;
    max-height: calc(100vh - 6.5rem);
  }
  .notification-menu__list { max-height: calc(100vh - 10rem); }
}

@media (prefers-reduced-motion: reduce) {
  .notification-menu-fade-enter-active,
  .notification-menu-fade-leave-active { transition-duration: 1ms; }
}
</style>
