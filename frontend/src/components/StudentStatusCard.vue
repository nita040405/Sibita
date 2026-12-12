<script setup>
const props = defineProps({
  title: { type: String, required: true },
  message: { type: String, required: true },
  variant: { type: String, default: 'info' },
  actionLabel: { type: String, default: '' },
});
const emit = defineEmits(['action']);
</script>

<template>
  <article class="student-status-card" :class="`student-status-card--${props.variant}`" role="status">
    <span class="student-status-card__icon" aria-hidden="true">{{ props.variant === 'active' ? '✓' : props.variant === 'pending' ? '◷' : 'i' }}</span>
    <div class="student-status-card__copy">
      <strong>{{ props.title }}</strong>
      <p>{{ props.message }}</p>
    </div>
    <button v-if="actionLabel" class="student-status-card__action" type="button" @click="emit('action')">
      {{ props.actionLabel }} <span aria-hidden="true">→</span>
    </button>
  </article>
</template>

<style scoped>
.student-status-card {
  display: grid;
  width: min(100%, 52rem);
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.8rem;
  margin: 0 0 1rem;
  padding: 0.9rem 1rem;
  border: 1px solid rgb(255 255 255 / 22%);
  border-radius: 0.9rem;
  color: #fff;
  background: var(--sibita-gradient-banner);
  box-shadow: 0 0.55rem 1.3rem rgb(13 112 79 / 18%);
}

.student-status-card--active,
.student-status-card--pending,
.student-status-card--info { border-color: rgb(255 255 255 / 24%); }
.student-status-card__icon {
  display: grid;
  width: 2.1rem;
  aspect-ratio: 1;
  place-items: center;
  border: 1px solid rgb(255 255 255 / 40%);
  border-radius: 50%;
  color: var(--sibita-sage-200);
  background: rgb(255 255 255 / 13%);
  font-size: 0.88rem;
  font-weight: 800;
}
.student-status-card__copy { min-width: 0; }
.student-status-card__copy strong { display: block; color: #fff; font-size: 0.82rem; line-height: 1.4; }
.student-status-card__copy p { margin: 0.18rem 0 0; color: rgb(255 255 255 / 88%); font-size: 0.75rem; line-height: 1.5; }
.student-status-card__action {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.45rem 0.65rem;
  border: 1px solid rgb(255 255 255 / 28%);
  border-radius: 0.62rem;
  color: #fff;
  background: rgb(255 255 255 / 12%);
  cursor: pointer;
  font: inherit;
  font-size: 0.7rem;
  font-weight: 700;
  white-space: nowrap;
}
.student-status-card__action:hover { background: rgb(255 255 255 / 21%); }

@media (max-width: 620px) {
  .student-status-card { grid-template-columns: auto minmax(0, 1fr); gap: 0.65rem; padding: 0.8rem; }
  .student-status-card__action { grid-column: 2; justify-self: start; }
}
</style>
