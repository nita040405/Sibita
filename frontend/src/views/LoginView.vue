<script setup>
import { reactive, ref } from 'vue';
import AutoDismissNotice from '../components/AutoDismissNotice.vue';
import { signIn, signUp } from '../services/session.js';

const mode = ref('login');
const registration = reactive({
  name: '',
  email: '',
  nim: '',
  program_studi: '',
  angkatan: '',
  password: '',
});
const credentials = ref({
  role: 'mahasiswa',
  identifier: '',
  password: '',
});
const errors = ref({});
const statusMessage = ref('');
const statusMessageRevision = ref(0);
const isSubmitting = ref(false);

function showStatusMessage(message) {
  statusMessage.value = message;
  if (message) statusMessageRevision.value += 1;
}

function clearError(field) {
  if (errors.value[field]) {
    errors.value = { ...errors.value, [field]: '' };
  }
  statusMessage.value = '';
}

function switchMode(nextMode) {
  mode.value = nextMode;
  errors.value = {};
  statusMessage.value = '';
}

async function submitRegistrationForm() {
  const nextErrors = {};
  if (!registration.name.trim()) nextErrors.name = 'Nama lengkap wajib diisi.';
  if (!registration.email.trim()) nextErrors.email = 'Email wajib diisi.';
  if (!registration.nim.trim()) nextErrors.nim = 'NIM wajib diisi.';
  if (!registration.program_studi.trim()) nextErrors.program_studi = 'Program Studi wajib diisi.';
  if (!registration.angkatan) nextErrors.angkatan = 'Angkatan wajib diisi.';
  if (registration.password.length < 8) nextErrors.password = 'Kata sandi harus terdiri atas sekurang-kurangnya 8 karakter.';
  errors.value = nextErrors;
  statusMessage.value = '';
  if (Object.keys(nextErrors).length) return;

  isSubmitting.value = true;
  try {
    await signUp({
      name: registration.name.trim(),
      email: registration.email.trim(),
      password: registration.password,
      nim: registration.nim.trim(),
      program_studi: registration.program_studi.trim(),
      angkatan: registration.angkatan,
    });
  } catch (error) {
    const validationErrors = error?.data?.errors || {};
    for (const field of ['name', 'email', 'nim', 'program_studi', 'angkatan', 'password']) {
      if (validationErrors[field]?.length) nextErrors[field] = validationErrors[field][0];
    }
    errors.value = nextErrors;
    showStatusMessage(Object.keys(nextErrors).length
      ? ''
      : error?.message || 'Registrasi tidak berhasil. Periksa kembali data yang Anda masukkan.');
  } finally {
    isSubmitting.value = false;
  }
}

async function submitLoginForm() {
  const nextErrors = {};
  const identifier = credentials.value.identifier.trim();

  if (!identifier) {
    nextErrors.identifier = credentials.value.role === 'mahasiswa'
      ? 'Masukkan NIM Anda.'
      : 'Masukkan NIP Anda.';
  } else if (credentials.value.role === 'kaprodi' && !/^\d{10}$/.test(identifier)) {
    nextErrors.identifier = 'NIP harus terdiri atas tepat 10 digit.';
  }

  if (!credentials.value.password) {
    nextErrors.password = 'Masukkan kata sandi.';
  }

  errors.value = nextErrors;
  statusMessage.value = '';
  if (Object.keys(nextErrors).length) return;

  isSubmitting.value = true;
  try {
    await signIn({
      role: credentials.value.role,
      identifier,
      password: credentials.value.password,
    });
  } catch (error) {
    const validationErrors = error?.data?.errors || {};
    for (const field of ['role', 'identifier', 'password']) {
      if (validationErrors[field]?.length) nextErrors[field] = validationErrors[field][0];
    }
    errors.value = nextErrors;
    showStatusMessage(Object.keys(nextErrors).length
      ? ''
      : error?.message || 'Autentikasi tidak berhasil. Periksa kembali NIM/NIP dan kata sandi Anda.');
  } finally {
    isSubmitting.value = false;
  }
}
</script>

<template>
  <main class="login-page">
    <section class="brand-panel" aria-labelledby="brand-title">
      <div class="brand-lockup">
        <span class="brand-logo-tile">
          <img class="brand-logo" src="/images/logo-uinsi.webp" alt="Logo lengkap UINSI Samarinda" width="82" height="82" />
        </span>
        <span class="brand-lockup__copy">
          <span class="brand-name">SIBITA</span>
          <span class="brand-app-name">Sistem Bimbingan Tugas Akhir</span>
        </span>
      </div>

      <p class="brand-eyebrow">Layanan Akademik</p>
      <h1 id="brand-title" class="brand-title">
        Sistem Bimbingan Tugas Akhir
      </h1>
      <p class="brand-description">
        Integrasi Layanan Akademik dalam Pengelolaan Bimbingan Tugas Akhir.
      </p>

      <div class="brand-note">
        <span class="brand-note-icon" aria-hidden="true">✓</span>
        <span>Akses tersedia bagi Mahasiswa dan Kaprodi.</span>
      </div>
    </section>

    <section class="login-card" :class="{ 'login-card--register': mode === 'register' }" aria-labelledby="login-title">
      <header class="login-header">
        <p class="card-eyebrow">Akses SIBITA</p>
        <h2 id="login-title">{{ mode === 'login' ? 'Masuk ke akun SIBITA' : 'Registrasi Mahasiswa' }}</h2>
        <p>{{ mode === 'login' ? 'Silakan masuk untuk melanjutkan.' : 'Lengkapi formulir untuk mendaftarkan akun mahasiswa.' }}</p>
      </header>

      <form class="login-form" novalidate @submit.prevent="mode === 'login' ? submitLoginForm() : submitRegistrationForm()">
        <fieldset v-if="mode === 'login'" class="role-fieldset">
          <legend>Jenis akun</legend>
          <div class="role-options">
            <label
              class="role-option"
              :class="{
                'role-option--selected': credentials.role === 'mahasiswa',
              }"
            >
              <input
                v-model="credentials.role"
                type="radio"
                name="role"
                value="mahasiswa"
                aria-label="Jenis akun Mahasiswa"
                @change="
                  errors = {};
                  statusMessage = '';
                "
              />
              <span class="role-symbol" aria-hidden="true">M</span>
              <span class="role-copy">
                <strong>Mahasiswa</strong>
                <small>Akses Mahasiswa</small>
              </span>
            </label>

            <label
              class="role-option"
              :class="{
                'role-option--selected': credentials.role === 'kaprodi',
              }"
            >
              <input
                v-model="credentials.role"
                type="radio"
                name="role"
                value="kaprodi"
                aria-label="Jenis akun Kaprodi"
                @change="statusMessage = ''"
              />
              <span class="role-symbol" aria-hidden="true">K</span>
              <span class="role-copy">
                <strong>Kaprodi</strong>
                <small>Akun pengelola akademik</small>
              </span>
            </label>
          </div>
        </fieldset>

        <div v-if="mode === 'login'" class="form-field">
          <label for="account-identifier">
            {{ credentials.role === "mahasiswa" ? "NIM" : "NIP" }}
          </label>
          <input
            id="account-identifier"
            v-model.trim="credentials.identifier"
            type="text"
            name="identifier"
            autocomplete="username"
            :placeholder="
              credentials.role === 'mahasiswa'
                ? 'Masukkan NIM Anda'
                : 'Masukkan NIP Anda'
            "
            :aria-invalid="Boolean(errors.identifier)"
            :aria-describedby="
              errors.identifier ? 'identifier-error' : undefined
            "
            @input="clearError('identifier')"
          />
          <p
            v-if="errors.identifier"
            id="identifier-error"
            class="field-error"
            role="alert"
          >
            {{ errors.identifier }}
          </p>
        </div>

        <div v-if="mode === 'login'" class="form-field">
          <label for="account-password">Kata sandi</label>
          <input
            id="account-password"
            v-model="credentials.password"
            type="password"
            name="password"
            autocomplete="current-password"
            placeholder="Masukkan kata sandi"
            :aria-invalid="Boolean(errors.password)"
            :aria-describedby="errors.password ? 'password-error' : undefined"
            @input="clearError('password')"
          />
          <p
            v-if="errors.password"
            id="password-error"
            class="field-error"
            role="alert"
          >
            {{ errors.password }}
          </p>
        </div>

        <template v-else>
          <div class="form-field">
            <label for="register-name">Nama lengkap</label>
            <input id="register-name" v-model.trim="registration.name" type="text" autocomplete="name" maxlength="255" required :aria-invalid="Boolean(errors.name)" aria-describedby="register-name-error" />
            <p v-if="errors.name" id="register-name-error" class="field-error" role="alert">{{ errors.name }}</p>
          </div>
          <div class="form-field">
            <label for="register-email">Email</label>
            <input id="register-email" v-model.trim="registration.email" type="email" autocomplete="email" maxlength="255" required :aria-invalid="Boolean(errors.email)" aria-describedby="register-email-error" />
            <p v-if="errors.email" id="register-email-error" class="field-error" role="alert">{{ errors.email }}</p>
          </div>
          <div class="form-field">
            <label for="register-nim">NIM</label>
            <input id="register-nim" v-model.trim="registration.nim" type="text" autocomplete="username" maxlength="255" required :aria-invalid="Boolean(errors.nim)" aria-describedby="register-nim-error" />
            <p v-if="errors.nim" id="register-nim-error" class="field-error" role="alert">{{ errors.nim }}</p>
          </div>
          <div class="form-field">
            <label for="register-program-studi">Program Studi</label>
            <input id="register-program-studi" v-model.trim="registration.program_studi" type="text" autocomplete="organization" maxlength="255" required :aria-invalid="Boolean(errors.program_studi)" aria-describedby="register-program-studi-error" @input="clearError('program_studi')" />
            <p v-if="errors.program_studi" id="register-program-studi-error" class="field-error" role="alert">{{ errors.program_studi }}</p>
          </div>
          <div class="form-field">
            <label for="register-angkatan">Angkatan</label>
            <input id="register-angkatan" v-model.number="registration.angkatan" type="number" min="1901" max="2155" step="1" inputmode="numeric" required :aria-invalid="Boolean(errors.angkatan)" aria-describedby="register-angkatan-error" @input="clearError('angkatan')" />
            <p v-if="errors.angkatan" id="register-angkatan-error" class="field-error" role="alert">{{ errors.angkatan }}</p>
          </div>
          <div class="form-field">
            <label for="register-password">Kata sandi</label>
            <input id="register-password" v-model="registration.password" type="password" autocomplete="new-password" minlength="8" required :aria-invalid="Boolean(errors.password)" aria-describedby="register-password-error" />
            <p v-if="errors.password" id="register-password-error" class="field-error" role="alert">{{ errors.password }}</p>
          </div>
        </template>

        <button class="submit-button" type="submit" :disabled="isSubmitting">
          {{ isSubmitting ? 'Memproses...' : mode === 'login' ? 'Masuk' : 'Daftar' }}
        </button>

        <AutoDismissNotice :message="statusMessage" type="error" :revision="statusMessageRevision" @dismiss="statusMessage = ''" />
        <p v-if="!statusMessage" class="form-footnote">
          {{ mode === 'login' ? 'Masuk menggunakan NIM atau NIP yang terdaftar.' : 'Pendaftaran hanya untuk mahasiswa.' }}
        </p>
        <button class="form-link" type="button" @click="switchMode(mode === 'login' ? 'register' : 'login')">
          {{ mode === 'login' ? 'Belum memiliki akun mahasiswa? Daftar di sini' : 'Sudah memiliki akun? Kembali ke halaman masuk' }}
        </button>
      </form>

      <footer class="login-footer">
        SIBITA · Sistem Bimbingan Tugas Akhir
      </footer>
    </section>
  </main>
</template>

<style scoped>
.login-page {
  --login-green: var(--sibita-green-600);
  --login-ink: var(--sibita-ink);
  --login-muted: var(--sibita-muted);
  --login-line: var(--sibita-line);
  --login-focus: var(--sibita-focus);

  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(21rem, 24.5rem);
  align-items: center;
  gap: clamp(2rem, 4vw, 3.5rem);
  min-height: 100svh;
  padding: clamp(1.25rem, 3vh, 1.75rem) clamp(1.5rem, 3.5vw, 3.25rem);
  color: var(--login-ink);
  background:
    linear-gradient(105deg, rgb(11 48 36 / 76%) 0%, rgb(16 75 54 / 68%) 46%, rgb(11 48 36 / 60%) 100%),
    url('/images/kampus.webp') center 58% / cover no-repeat;
}

.brand-panel {
  width: min(100%, 46rem);
  justify-self: center;
}

.brand-lockup {
  display: flex;
  width: fit-content;
  align-items: center;
  gap: 1rem;
  margin-bottom: clamp(1.5rem, 4vh, 2.5rem);
  text-align: left;
}

.brand-lockup__copy {
  display: grid;
  min-width: 0;
  gap: 0.2rem;
  text-align: left;
}

.brand-logo-tile {
  display: block;
  width: 5.15rem;
  height: 5.15rem;
  flex: 0 0 5.15rem;
  overflow: hidden;
  border: 1px solid rgb(255 255 255 / 82%);
  border-radius: 0.95rem;
  background: #fff;
  box-shadow: 0 0.35rem 0.7rem rgb(6 33 18 / 18%);
}

.brand-logo {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}

.brand-name {
  color: #fff;
  font-size: 1.25rem;
  font-weight: 780;
  letter-spacing: 0.015em;
}

.brand-app-name {
  max-width: 28rem;
  color: rgb(255 255 255 / 92%);
  font-size: 0.84rem;
  font-weight: 650;
  line-height: 1.35;
}

.brand-eyebrow,
.card-eyebrow {
  margin: 0 0 0.8rem;
  color: var(--login-green);
  font-size: 0.83rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.brand-eyebrow { color: var(--sibita-sage-200); }

 .brand-title {
  max-width: 100%;
  margin: 0;
  color: #fff;
  text-shadow: 0 2px 18px rgb(5 35 18 / 30%);
  font-size: clamp(56px, 4.7vw, 64px);
  font-weight: 800;
  letter-spacing: -0.065em;
  line-height: 1.12;
}

.brand-eyebrow { color: var(--sibita-sage-200); font-size: 0.88rem; }

.brand-description {
  max-width: 40rem;
  margin: 0.9rem 0 0;
  color: rgb(255 255 255 / 91%);
  text-shadow: 0 1px 12px rgb(5 35 18 / 25%);
  font-size: clamp(18px, 1.4vw, 20px);
  line-height: 1.55;
}

.brand-note {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 1.25rem;
  color: rgb(255 255 255 / 93%);
  font-size: 1rem;
  font-weight: 650;
}

.brand-note-icon {
  display: grid;
  width: 1.6rem;
  aspect-ratio: 1;
  place-items: center;
  border-radius: 50%;
  color: var(--sibita-green-800);
  background: var(--sibita-sage-100);
  font-size: 0.8rem;
  font-weight: 800;
}

.login-card {
  width: min(100%, 24.5rem);
  justify-self: center;
  padding: 1.35rem;
  border: 1px solid rgb(220 232 222 / 92%);
  border-radius: 1.05rem;
  background: rgb(245 249 245 / 97%);
  box-shadow: 0 1rem 2.5rem rgb(11 48 36 / 10%);
  transform: translateX(-6rem);
}

.login-card--register .login-header h2 {
  font-size: clamp(1.2rem, 1.55vw, 1.42rem);
}

.login-card--register .login-header > p:last-child {
  margin-top: 0.35rem;
  font-size: 0.78rem;
  line-height: 1.4;
}

.login-card--register .login-form {
  gap: 0.68rem;
  margin-top: 0.78rem;
}

.login-card--register .form-field > label {
  margin-bottom: 0.3rem;
  font-size: 0.78rem;
}

.login-card--register .form-field input {
  min-height: 2.4rem;
  padding: 0.48rem 0.7rem;
  font-size: 0.86rem;
}

.login-card--register .submit-button {
  min-height: 2.45rem;
  margin-top: 0;
  font-size: 0.86rem;
}

.login-card--register .login-footer {
  margin-top: 0.55rem;
  padding-top: 0.45rem;
  font-size: 0.68rem;
}

.login-header h2 {
  margin: 0;
  color: var(--sibita-green-900);
  font-size: clamp(1.35rem, 1.8vw, 1.6rem);
  font-weight: 750;
  letter-spacing: -0.045em;
  line-height: 1.2;
}

.login-header > p:last-child {
  margin: 0.5rem 0 0;
  color: var(--login-muted);
  font-size: 0.82rem;
  line-height: 1.5;
}

.login-form {
  display: grid;
  gap: 0.95rem;
  margin-top: 1.05rem;
}

.role-fieldset {
  min-width: 0;
  margin: 0;
  padding: 0;
  border: 0;
}

.role-fieldset legend,
.form-field > label {
  display: block;
  margin-bottom: 0.5rem;
  color: var(--sibita-green-900);
  font-size: 0.82rem;
  font-weight: 700;
}

.role-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.55rem;
}

.role-option {
  position: relative;
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.55rem;
  padding: 0.62rem 0.62rem;
  border: 1px solid var(--login-line);
  border-radius: 0.85rem;
  background: #fff;
  cursor: pointer;
  transition:
    border-color 160ms ease,
    background-color 160ms ease,
    box-shadow 160ms ease;
}

.role-option:hover {
  border-color: var(--sibita-sage-300);
}

.role-option--selected {
  border-color: var(--sibita-green-600);
  background: var(--sibita-sage-100);
  box-shadow: inset 0 0 0 1px var(--sibita-green-600);
}

.role-option:focus-within {
  outline: 3px solid rgb(20 126 88 / 32%);
  outline-offset: 2px;
}

.role-option input {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  clip-path: inset(50%);
}

.role-symbol {
  display: grid;
  width: 2.05rem;
  flex: 0 0 2.05rem;
  aspect-ratio: 1;
  place-items: center;
  border-radius: 0.7rem;
  color: var(--sibita-green-700);
  background: var(--sibita-sage-100);
  font-size: 0.85rem;
  font-weight: 800;
}

.role-copy {
  display: grid;
  gap: 0.15rem;
  min-width: 0;
}

.role-copy strong {
  color: var(--sibita-green-900);
  font-size: 0.8rem;
}

.role-copy small {
  color: var(--sibita-muted);
  font-size: 0.66rem;
}

.form-field input {
  display: block;
  width: 100%;
  min-height: 2.7rem;
  padding: 0.62rem 0.75rem;
  border: 1px solid var(--sibita-line);
  border-radius: 0.72rem;
  outline: none;
  color: var(--sibita-green-900);
  background: #fff;
  font: inherit;
  font-size: 0.9rem;
  transition:
    border-color 160ms ease,
    box-shadow 160ms ease;
}

.form-field input::placeholder {
  color: var(--sibita-muted);
}

.form-field input:focus {
  border-color: var(--sibita-green-600);
  box-shadow: 0 0 0 3px rgb(20 126 88 / 18%);
}

.form-field input[aria-invalid="true"] {
  border-color: #c64747;
}

.form-field input[aria-invalid="true"]:focus {
  box-shadow: 0 0 0 3px rgb(198 71 71 / 14%);
}

.field-error {
  margin: 0.45rem 0 0;
  color: #b4232b;
  font-size: 0.78rem;
  line-height: 1.45;
}

.submit-button {
  width: 100%;
  min-height: 2.75rem;
  margin-top: 0.05rem;
  border: 0;
  border-radius: 0.78rem;
  color: #fff;
  background: var(--sibita-gradient-action);
  box-shadow: 0 0.65rem 1.3rem rgb(13 112 79 / 20%);
  cursor: pointer;
  font: inherit;
  font-size: 0.9rem;
  font-weight: 750;
  transition:
    transform 160ms ease,
    box-shadow 160ms ease,
    filter 160ms ease;
}

.submit-button:hover {
  filter: brightness(1.07);
  box-shadow: 0 0.8rem 1.5rem rgb(13 112 79 / 27%);
  transform: translateY(-1px);
}

.submit-button:disabled {
  cursor: wait;
  opacity: 0.7;
}

.submit-button:focus-visible {
  outline: 3px solid var(--login-focus);
  outline-offset: 3px;
}

.form-footnote {
  margin: 0;
  color: var(--sibita-muted);
  font-size: 0.74rem;
  line-height: 1.55;
  text-align: center;
}

.form-link {
  padding: 0;
  border: 0;
  color: var(--sibita-green-700);
  background: transparent;
  cursor: pointer;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 700;
  text-align: center;
}

.form-link:hover {
  color: var(--sibita-green-900);
  text-decoration: underline;
}

.login-footer {
  margin-top: 0.8rem;
  padding-top: 0.65rem;
  border-top: 1px solid var(--sibita-sage-100);
  color: var(--sibita-muted);
  font-size: 0.72rem;
  text-align: center;
}

@media (max-width: 1200px) {
  .login-page {
    grid-template-columns: minmax(0, 1fr);
    justify-items: center;
    gap: 1.25rem;
    padding-block: 1.25rem;
    background:
      linear-gradient(180deg, rgb(11 48 36 / 68%) 0%, rgb(11 48 36 / 78%) 100%),
      url('/images/kampus.webp') center 56% / cover no-repeat;
  }

  .brand-panel {
    order: 2;
    width: min(100%, 42rem);
  }

  .brand-lockup {
    margin-bottom: 1rem;
  }

  .brand-title {
    max-width: 100%;
    font-size: clamp(42px, 4.4vw, 48px);
    line-height: 1.15;
  }

  .brand-description {
    margin-top: 0.7rem;
  }

  .brand-note {
    margin-top: 0.9rem;
  }

  .login-card {
    order: 1;
    width: min(100%, 24.5rem);
    transform: none;
  }
}

@media (max-width: 520px) {
  .login-page {
    gap: 1rem;
    padding: 1rem;
  }

  .brand-lockup {
    margin-bottom: 0.85rem;
  }

  .brand-mark {
    width: 2.8rem;
    border-radius: 0.85rem;
  }

  .brand-title {
    font-size: clamp(32px, 9vw, 38px);
    line-height: 1.15;
  }

  .brand-description {
    font-size: clamp(18px, 4.8vw, 20px);
  }

  .login-card {
    padding: 1.05rem;
    border-radius: 0.95rem;
  }

  .role-options {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    scroll-behavior: auto !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
