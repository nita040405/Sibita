<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { createNoticeTimer, noticeDuration } from '../services/noticeTimer.js';

const props = defineProps({
  message: { type: String, default: '' },
  type: { type: String, default: 'info' },
  persistent: { type: Boolean, default: false },
  duration: { type: Number, default: 0 },
  revision: { type: Number, default: 0 },
  compact: { type: Boolean, default: false },
});
const emit = defineEmits(['dismiss']);

const visible = ref(false);
const timer = createNoticeTimer(dismiss);

watch(
  () => [props.message, props.type, props.persistent, props.duration, props.revision],
  () => {
    timer.clear();
    if (!props.message) {
      visible.value = false;
      return;
    }

    visible.value = true;
    if (!props.persistent) {
      timer.start(props.duration || noticeDuration(props.type));
    }
  },
  { immediate: true, flush: 'sync' },
);

function dismiss() {
  timer.clear();
  if (!visible.value) return;
  visible.value = false;
  emit('dismiss');
}

onBeforeUnmount(timer.dispose);
</script>

<template>
  <Transition name="notice-fade">
    <div
      v-if="visible && message"
      class="notice"
      :class="[`notice--${type}`, { 'notice--compact': compact }]"
      :role="type === 'error' ? 'alert' : 'status'"
      aria-live="polite"
    >
      <span class="notice__icon" aria-hidden="true">{{ type === 'error' ? '!' : type === 'success' ? '✓' : 'i' }}</span>
      <span class="notice__copy">{{ message }}</span>
      <button type="button" aria-label="Tutup notifikasi" @click="dismiss">×</button>
    </div>
  </Transition>
</template>

<style scoped>
.notice {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-bottom: 1rem;
  padding: 0.85rem 1rem;
  border: 1px solid transparent;
  border-radius: 0.9rem;
  color: var(--sibita-green-900);
  background: #fff;
  box-shadow: 0 0.4rem 1rem rgb(11 48 36 / 5%);
  font-size: 0.83rem;
  line-height: 1.55;
}

.notice__icon {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  flex: 0 0 1.65rem;
  place-items: center;
  border: 1px solid var(--sibita-line);
  border-radius: 50%;
  color: var(--sibita-green-700);
  background: var(--sibita-sage-100);
  font-size: 0.78rem;
  font-weight: 800;
}
.notice__copy { min-width: 0; flex: 1; }
.notice button {
  flex: 0 0 auto;
  padding: 0;
  border: 0;
  color: inherit;
  background: transparent;
  cursor: pointer;
  font: inherit;
  font-size: 1.1rem;
  line-height: 1;
}
.notice button:hover { color: var(--sibita-green-700); }
.notice--error { border-color: #f0c9c4; color: #9a3c34; background: #fff5f3; }
.notice--success { border-color: var(--sibita-sage-300); color: var(--sibita-green-800); background: var(--sibita-sage-50); }
.notice--info { border-color: #eedfb7; color: #795e20; background: #fffaf0; }
.notice--error .notice__icon { border-color: #f0c9c4; color: #9a3c34; background: #ffebe7; }
.notice--success .notice__icon { border-color: var(--sibita-sage-300); color: var(--sibita-green-800); background: var(--sibita-sage-200); }
.notice--info .notice__icon { border-color: #eedfb7; color: #795e20; background: #fff3d9; }
.notice--compact { margin: 0.5rem 0 0.8rem; padding: 0.65rem 0.75rem; font-size: 0.76rem; text-align: left; }
.notice-fade-enter-active,
.notice-fade-leave-active { transition: opacity 260ms ease, transform 260ms ease; }
.notice-fade-enter-from,
.notice-fade-leave-to { opacity: 0; transform: translateY(-0.3rem); }

@media (prefers-reduced-motion: reduce) {
  .notice-fade-enter-active,
  .notice-fade-leave-active { transition-duration: 1ms; }
}
</style>
