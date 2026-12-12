<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import DashboardLayout from '../components/DashboardLayout.vue';
import AutoDismissNotice from '../components/AutoDismissNotice.vue';
import NotificationBell from '../components/NotificationBell.vue';
import StudentStatusCard from '../components/StudentStatusCard.vue';
import { apiRequest } from '../services/api.js';
import { sessionState, signOut } from '../services/session.js';

const activeView = ref('beranda');
const loading = ref(true);
const saving = ref(false);
const loggingOut = ref(false);
const profileSaving = ref(false);
const profileAvatarFailed = ref(false);
const errorMessage = ref('');
const errorPersistent = ref(false);
const errorNoticeRevision = ref(0);
const successMessage = ref('');
const successNoticeRevision = ref(0);
const profile = reactive({ nim: '', nama: '', program_studi: '', angkatan: '', email: '' });
const applications = ref([]);
const lecturers = ref([]);
const submission = reactive({ judul: '', deskripsi: '', dosen_pilihan_id: '' });
const notificationReadStorageKey = computed(() => `sibita-notifications-read:mahasiswa:${sessionState.user?.id || sessionState.user?.identifier || profile.nim || 'student'}`);

const pendingCount = computed(() => applications.value.filter((item) => item.status === 'menunggu').length);
const latestApplication = computed(() => applications.value[0] || null);
const activeAdvisor = computed(() => {
  const assigned = applications.value.find((item) => item.pembimbing?.status === 'aktif');
  return assigned?.pembimbing?.dosen || null;
});
const notifications = computed(() => applications.value
  .filter((item) => ['disetujui', 'ditolak'].includes(item.status) && item.diputuskan_pada)
  .map((item) => {
    const id = `pengajuan-${item.id}-${item.status}-${item.diputuskan_pada}`;
    return {
      id,
      title: item.status === 'disetujui' ? 'Pengajuan disetujui' : 'Pengajuan ditolak',
      message: item.status === 'disetujui'
        ? `Pengajuan “${item.judul}” disetujui oleh Kaprodi.`
        : `Pengajuan “${item.judul}” ditolak. Lihat alasan pada riwayat pengajuan.`,
      timestamp: item.diputuskan_pada,
      dateLabel: formatDate(item.diputuskan_pada),
    };
  })
  .sort((left, right) => new Date(right.timestamp) - new Date(left.timestamp)));

const selectedLecturer = computed(() => lecturers.value.find((item) => String(item.id) === String(submission.dosen_pilihan_id)) || null);
const navItems = computed(() => [
  { id: 'beranda', label: 'Dashboard', icon: '⌂' },
  { id: 'ajukan', label: 'Pengajuan Bimbingan', icon: '＋' },
  { id: 'dosen', label: 'Informasi Dosen', icon: '♧' },
  { id: 'riwayat', label: 'Riwayat Pengajuan Bimbingan', icon: '◷' },
  { id: 'profil', label: 'Profil Mahasiswa', icon: '○' },
]);
const pageTitle = computed(() => navItems.value.find((item) => item.id === activeView.value)?.label || 'Beranda');

function showError(error) {
  errorMessage.value = error?.message || 'Layanan tidak dapat dihubungi saat ini. Silakan coba kembali.';
  errorPersistent.value = error?.status === 422 || Object.keys(error?.data?.errors || {}).length > 0;
  errorNoticeRevision.value += 1;
  successMessage.value = '';
}

function showSuccess(message) {
  errorMessage.value = '';
  errorPersistent.value = false;
  successMessage.value = message;
  successNoticeRevision.value += 1;
}

function clearError() {
  errorMessage.value = '';
  errorPersistent.value = false;
}

function clearSuccess() {
  successMessage.value = '';
}

async function loadData() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const [profileResponse, applicationsResponse, lecturerResponse] = await Promise.all([
      apiRequest('mahasiswa/profile', { token: sessionState.token }),
      apiRequest('mahasiswa/pengajuan', { token: sessionState.token }),
      apiRequest('mahasiswa/dosen', { token: sessionState.token }),
    ]);
    Object.assign(profile, profileResponse.data || {});
    applications.value = Array.isArray(applicationsResponse.data) ? applicationsResponse.data : [];
    lecturers.value = Array.isArray(lecturerResponse.data) ? lecturerResponse.data : [];
  } catch (error) {
    showError(error);
  } finally {
    loading.value = false;
  }
}

async function submitApplication() {
  saving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const response = await apiRequest('mahasiswa/pengajuan', {
      method: 'POST',
      token: sessionState.token,
      body: {
        judul: submission.judul.trim(),
        deskripsi: submission.deskripsi.trim(),
        dosen_pilihan_id: Number(submission.dosen_pilihan_id),
      },
    });
    showSuccess(response.message || 'Pengajuan bimbingan berhasil dikirim.');
    submission.judul = '';
    submission.deskripsi = '';
    submission.dosen_pilihan_id = '';
    await loadData();
    activeView.value = 'beranda';
  } catch (error) {
    showError(error);
  } finally {
    saving.value = false;
  }
}

function canSelectLecturer(lecturer) {
  return lecturer.can_be_selected;
}

async function saveProfile() {
  profileSaving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const response = await apiRequest('mahasiswa/profile', {
      method: 'PUT',
      token: sessionState.token,
      body: {
        nama: profile.nama.trim(),
        program_studi: profile.program_studi.trim(),
        angkatan: Number(profile.angkatan),
        email: profile.email.trim(),
      },
    });
    Object.assign(profile, response.data || {});
    sessionState.user = { ...sessionState.user, name: profile.nama };
    showSuccess(response.message || 'Informasi profil berhasil diperbarui.');
  } catch (error) {
    showError(error);
  } finally {
    profileSaving.value = false;
  }
}

async function logout() {
  loggingOut.value = true;
  try {
    await signOut();
  } catch {
    // The local session is cleared even when the API is temporarily unreachable.
  } finally {
    loggingOut.value = false;
  }
}

function formatDate(value) {
  if (!value) return '—';
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value));
}

function statusLabel(status) {
  return ({ menunggu: 'Menunggu keputusan', disetujui: 'Disetujui', ditolak: 'Ditolak', dibatalkan: 'Dibatalkan' })[status] || status || 'Belum ada';
}

onMounted(loadData);
</script>

<template>
  <DashboardLayout
    :title="pageTitle"
    role-label="Mahasiswa Sistem Informasi"
    sidebar-role-label="Mahasiswa"
    :user="sessionState.user"
    avatar-url="/images/foto.webp"
    :active-view="activeView"
    :nav-items="navItems"
    :busy="loggingOut"
    @navigate="activeView = $event"
    @logout="logout"
  >
    <template #topbar-actions>
      <NotificationBell
        :notifications="notifications"
        :read-storage-key="notificationReadStorageKey"
      />
    </template>
    <AutoDismissNotice :message="errorMessage" type="error" :persistent="errorPersistent" :revision="errorNoticeRevision" @dismiss="clearError" />
    <AutoDismissNotice :message="successMessage" type="success" :revision="successNoticeRevision" @dismiss="clearSuccess" />

    <div v-if="loading" class="loading-card" role="status">Memuat informasi akademik mahasiswa...</div>

    <template v-else-if="activeView === 'beranda'">
      <section class="welcome-banner">
        <div>
          <p class="eyebrow">Informasi akademik</p>
          <h2>Selamat datang, {{ profile.nama || sessionState.user?.name }}</h2>
          <p>Pantau pengajuan bimbingan dan perkembangan tugas akhir Anda.</p>
        </div>
        <button class="button button--light" type="button" :disabled="pendingCount > 0 || Boolean(activeAdvisor)" @click="activeView = 'ajukan'">
          {{ activeAdvisor ? 'Bimbingan aktif' : pendingCount ? 'Pengajuan diproses' : 'Sampaikan pengajuan bimbingan' }}
          <span aria-hidden="true">→</span>
        </button>
      </section>

      <section class="summary-grid" aria-label="Ringkasan mahasiswa">
        <article class="summary-card">
          <span class="summary-card__icon summary-card__icon--leaf">◷</span>
          <div><p>Pengajuan dalam proses</p><strong>{{ pendingCount }}</strong><small>Menunggu keputusan Ketua Program Studi</small></div>
        </article>
        <article class="summary-card">
          <span class="summary-card__icon summary-card__icon--mint">✓</span>
          <div><p>Total pengajuan</p><strong>{{ applications.length }}</strong><small>Termasuk seluruh riwayat</small></div>
        </article>
        <article class="summary-card">
          <span class="summary-card__icon summary-card__icon--sand">◎</span>
          <div><p>Status bimbingan</p><strong class="summary-card__word">{{ activeAdvisor ? 'Aktif' : 'Belum aktif' }}</strong><small>{{ activeAdvisor ? 'Dosen pembimbing telah ditetapkan' : 'Belum ada pembimbing aktif' }}</small></div>
        </article>
      </section>

      <section class="student-columns">
        <article class="panel-card status-panel">
          <div class="panel-heading">
            <div><p class="eyebrow">Status terbaru</p><h3>Status pengajuan bimbingan</h3></div>
            <span v-if="latestApplication" class="status-badge" :class="`status-badge--${latestApplication.status}`">{{ statusLabel(latestApplication.status) }}</span>
          </div>
          <template v-if="latestApplication">
            <h4 class="submission-title">{{ latestApplication.judul }}</h4>
            <p class="submission-description">{{ latestApplication.deskripsi }}</p>
            <div class="detail-line"><span>Dosen yang diusulkan</span><strong>{{ latestApplication.dosen_pilihan?.nama || '—' }}</strong></div>
            <div class="detail-line"><span>Diajukan pada</span><strong>{{ formatDate(latestApplication.created_at) }}</strong></div>
            <div v-if="latestApplication.alasan_penolakan" class="rejection-note">
              <strong>Alasan penolakan</strong><p>{{ latestApplication.alasan_penolakan }}</p>
            </div>
            <p v-if="latestApplication.status === 'menunggu'" class="pending-instruction">Pengajuan menunggu keputusan Kaprodi. Anda dapat melihat detail dan statusnya di sini atau pada riwayat.</p>
          </template>
          <div v-else class="empty-state">
            <span class="empty-state__icon">✦</span>
            <strong>Belum ada riwayat pengajuan</strong>
            <p>Ajukan topik tugas akhir untuk memulai proses bimbingan akademik.</p>
            <button class="button button--primary" type="button" @click="activeView = 'ajukan'">Ajukan bimbingan</button>
          </div>
        </article>

        <article class="panel-card advisor-panel">
          <div class="panel-heading"><div><p class="eyebrow">Informasi pembimbing akademik</p><h3>Dosen pembimbing</h3></div><span class="panel-heading__icon">♧</span></div>
          <template v-if="activeAdvisor">
            <div class="advisor-profile">
              <span class="advisor-avatar">{{ activeAdvisor.nama?.slice(0, 1) || 'D' }}</span>
              <div><strong>{{ activeAdvisor.nama }}</strong><small>{{ activeAdvisor.bidang_keahlian || 'Dosen pembimbing' }}</small></div>
            </div>
            <div class="detail-line"><span>NIDN</span><strong>{{ activeAdvisor.nidn || '—' }}</strong></div>
            <div class="detail-line"><span>Email</span><strong>{{ activeAdvisor.email || '—' }}</strong></div>
            <div class="advisor-active-note"><span></span>Penugasan bimbingan aktif</div>
          </template>
          <div v-else class="empty-state empty-state--compact">
            <strong>Pembimbing belum ditetapkan</strong>
            <p>Ketua Program Studi menetapkan pembimbing setelah pengajuan disetujui.</p>
          </div>
        </article>
      </section>

      <section class="panel-card process-card">
        <div class="panel-heading"><div><p class="eyebrow">Tahapan tugas akhir</p><h3>Status proses bimbingan</h3></div></div>
        <div class="process-track">
          <div class="process-step" :class="{ 'process-step--done': applications.length > 0 }">
            <span class="process-step__marker">{{ applications.length ? '✓' : '1' }}</span>
            <div><strong>Pengajuan dikirim</strong><small>{{ latestApplication ? formatDate(latestApplication.created_at) : 'Belum dimulai' }}</small></div>
          </div>
          <span class="process-connector" :class="{ 'process-connector--done': latestApplication && latestApplication.status !== 'menunggu' }"></span>
          <div class="process-step" :class="{ 'process-step--done': latestApplication && latestApplication.status !== 'menunggu' }">
            <span class="process-step__marker">{{ latestApplication && latestApplication.status !== 'menunggu' ? '✓' : '2' }}</span>
            <div><strong>Keputusan Ketua Program Studi</strong><small>{{ latestApplication ? statusLabel(latestApplication.status) : 'Menunggu pengajuan' }}</small></div>
          </div>
          <span class="process-connector" :class="{ 'process-connector--done': Boolean(activeAdvisor) }"></span>
          <div class="process-step" :class="{ 'process-step--done': Boolean(activeAdvisor) }">
            <span class="process-step__marker">{{ activeAdvisor ? '✓' : '3' }}</span>
            <div><strong>Bimbingan dimulai</strong><small>{{ activeAdvisor ? activeAdvisor.nama : 'Menunggu penetapan' }}</small></div>
          </div>
        </div>
      </section>

      <section class="panel-card recent-card">
        <div class="panel-heading">
          <div><p class="eyebrow">Aktivitas</p><h3>Riwayat Pengajuan Bimbingan</h3></div>
          <button class="text-button" type="button" @click="activeView = 'riwayat'">Lihat seluruh riwayat →</button>
        </div>
        <div v-if="applications.length" class="table-scroll">
          <table class="data-table">
            <thead><tr><th>Judul</th><th>Dosen yang diusulkan</th><th>Tanggal</th><th>Status</th></tr></thead>
            <tbody>
              <tr v-for="item in applications.slice(0, 3)" :key="item.id">
                <td class="table-title">{{ item.judul }}</td><td>{{ item.dosen_pilihan?.nama || '—' }}</td><td>{{ formatDate(item.created_at) }}</td>
                <td><span class="status-badge" :class="`status-badge--${item.status}`">{{ statusLabel(item.status) }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="muted-copy">Riwayat pengajuan akan ditampilkan di sini setelah pengajuan disampaikan.</p>
      </section>
    </template>

    <template v-else-if="activeView === 'ajukan'">
      <div class="page-intro"><p class="eyebrow">Pengajuan Bimbingan Tugas Akhir</p><h2>Pengajuan Bimbingan Tugas Akhir</h2><p>Lengkapi topik dan pilih dosen yang diusulkan. Penetapan pembimbing dilakukan oleh Ketua Program Studi.</p></div>
      <StudentStatusCard
        v-if="pendingCount"
        title="Pengajuan sedang diproses"
        message="Pengajuan Anda masih menunggu keputusan Kaprodi. Selama proses ini berlangsung, detail dan status dapat dilihat di Dashboard atau Riwayat Pengajuan."
        variant="pending"
      />
      <StudentStatusCard
        v-else-if="activeAdvisor"
        title="Pembimbing aktif telah ditetapkan"
        :message="`Pengajuan baru tidak tersedia karena Anda sudah memiliki pembimbing aktif, ${activeAdvisor.nama}. Lanjutkan bimbingan bersama dosen pembimbing Anda.`"
        variant="active"
        action-label="Lihat informasi bimbingan"
        @action="activeView = 'beranda'"
      />
      <form v-if="!pendingCount && !activeAdvisor" class="form-card" @submit.prevent="submitApplication">
        <div class="form-grid">
          <label class="form-field form-field--full">Topik tugas akhir<input v-model.trim="submission.judul" type="text" required minlength="5" maxlength="255" placeholder="Contoh: Sistem Informasi Monitoring..." /></label>
          <label class="form-field form-field--full">Deskripsi singkat<textarea v-model.trim="submission.deskripsi" required minlength="10" maxlength="10000" rows="5" placeholder="Jelaskan latar belakang dan ruang lingkup topik..." /></label>
          <label class="form-field form-field--full">Dosen pembimbing yang diusulkan
            <select v-model="submission.dosen_pilihan_id" required>
              <option value="" disabled>Pilih dosen pembimbing</option>
              <option v-for="lecturer in lecturers" :key="lecturer.id" :value="lecturer.id" :disabled="!canSelectLecturer(lecturer)">
                {{ lecturer.nama }} · {{ lecturer.bidang_keahlian }} — {{ canSelectLecturer(lecturer) ? `${lecturer.jumlah_terpakai}/${lecturer.kuota_maksimal} terpakai, sisa ${lecturer.sisa_kuota}` : 'Kuota Penuh' }}
              </option>
            </select>
          </label>
        </div>
        <div v-if="selectedLecturer" class="selected-lecturer"><span>Kuota terpakai · sisa kuota</span><strong>{{ selectedLecturer.jumlah_terpakai }} / {{ selectedLecturer.kuota_maksimal }} · tersisa {{ selectedLecturer.sisa_kuota }}</strong></div>
        <StudentStatusCard
          v-if="!lecturers.length"
          title="Belum ada dosen aktif yang dapat dipilih"
          message="Silakan hubungi Ketua Program Studi untuk mendapatkan informasi lebih lanjut."
          variant="info"
        />
        <div class="form-actions"><button class="button button--outline" type="button" @click="activeView = 'beranda'">Kembali</button><button class="button button--primary" type="submit" :disabled="saving || !lecturers.some((item) => canSelectLecturer(item))">{{ saving ? 'Menyimpan...' : 'Kirim Pengajuan Bimbingan' }}</button></div>
      </form>
    </template>

    <template v-else-if="activeView === 'dosen'">
      <div class="page-intro">
        <p class="eyebrow">Dosen pembimbing</p>
        <h2>Informasi dosen pembimbing</h2>
        <p>Tinjau bidang keahlian dan kapasitas dosen. Dosen dengan kuota penuh tetap ditampilkan, tetapi tidak dapat dipilih.</p>
      </div>
      <StudentStatusCard
        v-if="pendingCount"
        title="Pengajuan sedang diproses"
        message="Pengajuan Anda masih menunggu keputusan Ketua Program Studi. Pengajuan baru dapat disampaikan setelah keputusan diterbitkan."
        variant="pending"
      />
      <StudentStatusCard
        v-else-if="activeAdvisor"
        title="Bimbingan aktif"
        :message="`Pembimbing Anda adalah ${activeAdvisor.nama}. Pengajuan baru tidak tersedia; lanjutkan proses bimbingan bersama dosen pembimbing Anda.`"
        variant="active"
        action-label="Lihat informasi bimbingan"
        @action="activeView = 'beranda'"
      />
      <section class="panel-card">
        <div v-if="lecturers.length" class="table-scroll">
          <table class="data-table">
            <thead><tr><th>Dosen</th><th>Bidang keahlian</th><th>Status</th><th>Kuota terpakai</th><th>Sisa kuota</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-for="lecturer in lecturers" :key="lecturer.id">
                <td class="table-title">{{ lecturer.nama }}<small>NIDN {{ lecturer.nidn }}<span v-if="lecturer.email"> · {{ lecturer.email }}</span></small></td>
                <td>{{ lecturer.bidang_keahlian }}</td>
                <td><span class="status-badge status-badge--disetujui">Aktif</span></td>
                <td>
                  <div class="quota-used">
                    <strong class="quota-used__count">{{ lecturer.jumlah_terpakai }} / {{ lecturer.kuota_maksimal }}</strong>
                  </div>
                </td>
                <td><span class="status-badge" :class="lecturer.sisa_kuota === 0 ? 'status-badge--ditolak' : 'status-badge--disetujui'">{{ lecturer.sisa_kuota }} slot</span></td>
                <td><button class="button button--primary" type="button" :disabled="!lecturer.can_be_selected || pendingCount > 0 || Boolean(activeAdvisor)" @click="submission.dosen_pilihan_id = lecturer.id; activeView = 'ajukan'">{{ lecturer.can_be_selected ? 'Pilih dosen ini' : 'Kuota Penuh' }}</button></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="empty-state"><strong>Belum ada dosen aktif</strong><p>Silakan hubungi Ketua Program Studi untuk informasi dosen pembimbing.</p></div>
      </section>
    </template>

    <template v-else-if="activeView === 'riwayat'">
      <div class="page-intro"><p class="eyebrow">Semua pengajuan Anda</p><h2>Riwayat Pengajuan Bimbingan</h2><p>Pengajuan yang ditolak tetap tersimpan dalam riwayat. Anda dapat menyampaikan pengajuan baru.</p></div>
      <section class="panel-card">
        <div v-if="applications.length" class="table-scroll">
          <table class="data-table">
            <thead><tr><th>Judul dan deskripsi</th><th>Dosen yang diusulkan</th><th>Pembimbing akhir</th><th>Tanggal</th><th>Status dan catatan</th></tr></thead>
            <tbody>
              <tr v-for="item in applications" :key="item.id">
                <td class="table-title">{{ item.judul }}<small>{{ item.deskripsi }}</small></td><td>{{ item.dosen_pilihan?.nama || '—' }}</td><td>{{ item.pembimbing?.dosen?.nama || 'Belum ditetapkan' }}</td><td>{{ formatDate(item.created_at) }}</td>
                <td><span class="status-badge" :class="`status-badge--${item.status}`">{{ statusLabel(item.status) }}</span><small v-if="item.alasan_penolakan" class="table-note">{{ item.alasan_penolakan }}</small></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="empty-state"><strong>Belum ada riwayat</strong><p>Pengajuan Anda akan tersimpan pada halaman ini.</p><button class="button button--primary" type="button" @click="activeView = 'ajukan'">Sampaikan pengajuan bimbingan</button></div>
      </section>
    </template>

    <template v-else-if="activeView === 'profil'">
      <div class="page-intro"><p class="eyebrow">Informasi akademik</p><h2>Informasi Profil Mahasiswa</h2><p>Perbarui informasi kontak, program studi, dan angkatan Anda.</p></div>
      <form class="form-card profile-card" @submit.prevent="saveProfile">
        <div class="profile-banner">
          <img
            v-if="!profileAvatarFailed"
            class="profile-banner__avatar-image"
            src="/images/foto.webp"
            :alt="`Foto profil ${profile.nama || 'Mahasiswa'}`"
            @error="profileAvatarFailed = true"
          />
          <span v-else class="profile-banner__avatar">{{ (profile.nama || 'M').slice(0, 1).toUpperCase() }}</span>
          <div><strong>{{ profile.nama || 'Mahasiswa' }}</strong><small>{{ profile.nim }} · Angkatan {{ profile.angkatan || 'Belum diisi' }}</small></div>
        </div>
        <div class="form-grid">
          <label class="form-field">NIM<input :value="profile.nim" type="text" disabled /></label>
          <label class="form-field">Angkatan<input v-model.number="profile.angkatan" type="number" min="1901" max="2155" step="1" required /></label>
          <label class="form-field">Nama lengkap<input v-model.trim="profile.nama" type="text" required maxlength="255" /></label>
          <label class="form-field">Program studi<input v-model.trim="profile.program_studi" type="text" required maxlength="255" /></label>
          <label class="form-field form-field--full">Email kontak<input v-model.trim="profile.email" type="email" required maxlength="255" /></label>
        </div>
        <div class="form-actions"><button class="button button--primary" type="submit" :disabled="profileSaving">{{ profileSaving ? 'Menyimpan...' : 'Simpan informasi profil' }}</button></div>
      </form>
    </template>

  </DashboardLayout>
</template>

<style scoped>
.student-dashboard {
  color: var(--sibita-ink);
}
.loading-card { padding: 2rem; border: 1px solid var(--sibita-line); border-radius: 1rem; color: var(--sibita-muted); background: #fff; text-align: center; }
.welcome-banner { display: flex; align-items: center; justify-content: space-between; gap: 1.4rem; padding: clamp(1.3rem, 3vw, 2rem); border-radius: 1.2rem; color: #fff; background: var(--sibita-gradient-banner); box-shadow: 0 1rem 2rem rgb(13 112 79 / 14%); }
.welcome-banner h2 { margin: 0.25rem 0 0.45rem; font-size: clamp(1.4rem, 3vw, 2rem); letter-spacing: -0.05em; }
.welcome-banner p:last-child { margin: 0; color: rgb(255 255 255 / 80%); font-size: 0.9rem; }
.eyebrow { margin: 0 0 0.45rem; color: var(--sibita-green-700); font-size: 0.66rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; }
.welcome-banner .eyebrow { color: var(--sibita-sage-200); }
.button { display: inline-flex; min-height: 2.75rem; align-items: center; justify-content: center; gap: 0.55rem; padding: 0.65rem 1rem; border: 1px solid transparent; border-radius: 0.72rem; cursor: pointer; font: inherit; font-size: 0.81rem; font-weight: 750; transition: filter 150ms ease, transform 150ms ease; }
.button:hover:not(:disabled) { filter: brightness(1.04); transform: translateY(-1px); }
.button:disabled { cursor: not-allowed; opacity: 0.55; }
.button--light { flex: 0 0 auto; color: var(--sibita-green-800); background: #fff; box-shadow: 0 0.4rem 1rem rgb(13 112 79 / 12%); }
.button--primary { color: #fff; background: var(--sibita-gradient-action); box-shadow: 0 0.45rem 1rem rgb(13 112 79 / 16%); }
.button--outline { border-color: var(--sibita-line); color: var(--sibita-green-700); background: #fff; }
.pending-instruction { margin: 0.85rem 0 0; padding: 0.75rem; border-left: 3px solid #c89a43; border-radius: 0 0.6rem 0.6rem 0; color: #715820; background: #fff8e9; font-size: 0.76rem; line-height: 1.5; }
.status-badge--dibatalkan { color: #64736a; background: #f0f3f0; }
.summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; margin-top: 1.2rem; }
.summary-card { display: flex; min-width: 0; align-items: flex-start; gap: 0.9rem; padding: 1.1rem; border: 1px solid var(--sibita-line); border-radius: 1rem; background: #fff; box-shadow: 0 0.3rem 1rem rgb(11 48 36 / 4%); }
.summary-card__icon { display: grid; width: 2.65rem; flex: 0 0 2.65rem; aspect-ratio: 1; place-items: center; border-radius: 0.85rem; font-size: 1.05rem; font-weight: 800; }
.summary-card__icon--leaf { color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.summary-card__icon--mint { color: var(--sibita-green-600); background: var(--sibita-sage-100); }
.summary-card__icon--sand { color: #997135; background: #faf2e4; }
.summary-card p { margin: 0; color: var(--sibita-muted); font-size: 0.74rem; font-weight: 650; }
.summary-card strong { display: block; margin: 0.18rem 0; color: var(--sibita-green-900); font-size: 1.55rem; letter-spacing: -0.05em; }
.summary-card small { color: var(--sibita-muted); font-size: 0.69rem; line-height: 1.45; }
.summary-card .summary-card__word { font-size: 1.05rem; letter-spacing: -0.02em; }
.student-columns { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(16rem, 0.9fr); gap: 1rem; margin-top: 1rem; }
.panel-card { min-width: 0; padding: clamp(1rem, 2vw, 1.35rem); border: 1px solid var(--sibita-line); border-radius: 1rem; background: #fff; box-shadow: 0 0.3rem 1rem rgb(11 48 36 / 4%); }
.panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
.panel-heading h3 { margin: 0; color: var(--sibita-green-900); font-size: 1rem; letter-spacing: -0.03em; }
.panel-heading .eyebrow { margin-bottom: 0.24rem; }
.panel-heading__icon { display: grid; width: 2.4rem; aspect-ratio: 1; place-items: center; border-radius: 0.75rem; color: var(--sibita-green-700); background: var(--sibita-sage-100); font-size: 1.1rem; }
.status-badge { display: inline-flex; align-items: center; padding: 0.34rem 0.58rem; border-radius: 99px; font-size: 0.67rem; font-weight: 750; white-space: nowrap; }
.status-badge--menunggu { color: #916315; background: #fff3d9; }
.status-badge--disetujui { color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.status-badge--ditolak { color: #a1423c; background: #fff0ed; }
.submission-title { margin: 0 0 0.45rem; color: var(--sibita-green-900); font-size: 1.02rem; line-height: 1.45; }
.submission-description { display: -webkit-box; overflow: hidden; margin: 0 0 1rem; color: var(--sibita-muted); font-size: 0.8rem; line-height: 1.6; -webkit-box-orient: vertical; -webkit-line-clamp: 3; }
.detail-line { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 0.65rem 0; border-top: 1px solid var(--sibita-line); color: var(--sibita-muted); font-size: 0.76rem; }
.detail-line strong { color: var(--sibita-green-900); font-weight: 700; text-align: right; }
.rejection-note { margin-top: 0.8rem; padding: 0.75rem; border-left: 3px solid #ce6b5d; border-radius: 0 0.6rem 0.6rem 0; color: #95483f; background: #fff5f2; font-size: 0.76rem; }
.rejection-note p { margin: 0.28rem 0 0; line-height: 1.55; }
.advisor-profile { display: flex; align-items: center; gap: 0.8rem; margin: 0.2rem 0 1rem; }
.advisor-avatar { display: grid; width: 3.1rem; flex: 0 0 3.1rem; aspect-ratio: 1; place-items: center; border: 2px solid var(--sibita-sage-200); border-radius: 50%; color: var(--sibita-green-800); background: var(--sibita-sage-100); font-size: 1.05rem; font-weight: 800; }
.advisor-profile div { display: grid; gap: 0.2rem; }
.advisor-profile strong { color: var(--sibita-green-900); font-size: 0.88rem; }
.advisor-profile small { color: var(--sibita-muted); font-size: 0.73rem; }
.advisor-active-note { display: flex; align-items: center; gap: 0.45rem; margin-top: 0.8rem; color: var(--sibita-green-700); font-size: 0.72rem; font-weight: 700; }
.advisor-active-note span { width: 0.45rem; aspect-ratio: 1; border-radius: 50%; background: var(--sibita-green-600); }
.empty-state { display: grid; min-height: 12rem; align-content: center; justify-items: center; padding: 1rem; color: var(--sibita-muted); text-align: center; }
.empty-state__icon { display: grid; width: 2.5rem; aspect-ratio: 1; margin-bottom: 0.65rem; place-items: center; border-radius: 50%; color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.empty-state strong { color: var(--sibita-green-900); font-size: 0.84rem; }
.empty-state p { max-width: 24rem; margin: 0.45rem 0 0.85rem; font-size: 0.76rem; line-height: 1.55; }
.empty-state--compact { min-height: 10rem; }
.process-card,.recent-card { margin-top: 1rem; }
.process-track { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.55rem 0.25rem 0.2rem; }
.process-step { display: flex; min-width: 0; align-items: center; gap: 0.65rem; color: var(--sibita-muted); }
.process-step__marker { display: grid; width: 2.05rem; flex: 0 0 2.05rem; aspect-ratio: 1; place-items: center; border: 1px solid var(--sibita-line); border-radius: 50%; color: var(--sibita-muted); background: #fff; font-size: 0.76rem; font-weight: 800; }
.process-step > div { display: grid; min-width: 0; gap: 0.2rem; }
.process-step strong { color: var(--sibita-muted); font-size: 0.72rem; }
.process-step small { overflow: hidden; color: var(--sibita-muted); font-size: 0.67rem; text-overflow: ellipsis; white-space: nowrap; }
.process-step--done .process-step__marker { border-color: var(--sibita-green-600); color: #fff; background: var(--sibita-green-600); }
.process-step--done strong { color: var(--sibita-green-900); }
.process-step--done small { color: var(--sibita-muted); }
.process-connector { height: 1px; min-width: 1rem; flex: 1; background: var(--sibita-line); }
.process-connector--done { background: var(--sibita-sage-300); }
.text-button { padding: 0; border: 0; color: var(--sibita-green-700); background: transparent; cursor: pointer; font: inherit; font-size: 0.74rem; font-weight: 750; }
.table-scroll { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.74rem; text-align: left; }
.data-table th { padding: 0.7rem 0.65rem; color: var(--sibita-muted); background: var(--sibita-sage-50); font-size: 0.65rem; font-weight: 750; white-space: nowrap; }
.data-table td { padding: 0.75rem 0.65rem; border-bottom: 1px solid var(--sibita-line); color: var(--sibita-muted); vertical-align: top; }
.quota-used { display: grid; justify-items: start; }
.quota-used__count { color: var(--sibita-green-900); font-size: 0.76rem; font-weight: 750; line-height: 1.25; white-space: nowrap; }
.data-table tr:last-child td { border-bottom: 0; }
.data-table .table-title { max-width: 18rem; color: var(--sibita-green-900); font-weight: 700; }
.table-title small,.table-note { display: block; margin-top: 0.3rem; color: var(--sibita-muted); font-size: 0.68rem; font-weight: 450; line-height: 1.45; }
.muted-copy { margin: 0; color: var(--sibita-muted); font-size: 0.78rem; }
.page-intro { margin: 0.1rem 0 1.3rem; }
.page-intro h2 { margin: 0.1rem 0 0.4rem; color: var(--sibita-green-900); font-size: clamp(1.45rem, 3vw, 1.9rem); letter-spacing: -0.05em; }
.page-intro > p:last-child { max-width: 43rem; margin: 0; color: var(--sibita-muted); font-size: 0.84rem; line-height: 1.6; }
.form-card { padding: clamp(1.1rem, 3vw, 1.7rem); border: 1px solid var(--sibita-line); border-radius: 1rem; background: #fff; box-shadow: 0 0.4rem 1.2rem rgb(11 48 36 / 4%); }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.form-field { display: grid; align-content: start; gap: 0.45rem; color: var(--sibita-green-900); font-size: 0.76rem; font-weight: 700; }
.form-field--full { grid-column: 1 / -1; }
.form-field input,.form-field textarea,.form-field select { width: 100%; min-height: 2.8rem; padding: 0.7rem 0.8rem; border: 1px solid var(--sibita-line); border-radius: 0.7rem; outline: none; color: var(--sibita-green-900); background: #fff; font: inherit; font-size: 0.82rem; font-weight: 450; }
.form-field textarea { min-height: 8rem; resize: vertical; }
.form-field input:focus,.form-field textarea:focus,.form-field select:focus { border-color: var(--sibita-green-600); box-shadow: 0 0 0 3px rgb(20 126 88 / 14%); }
.form-field input:disabled { color: var(--sibita-muted); background: var(--sibita-sage-50); }
.loading-card { padding: 1.5rem 2rem; }
.selected-lecturer { display: flex; justify-content: space-between; margin-top: 1rem; padding: 0.8rem; border-radius: 0.7rem; color: var(--sibita-green-700); background: var(--sibita-sage-50); box-shadow: 0 0.35rem 0.9rem rgb(13 112 79 / 8%); font-size: 0.77rem; }
.selected-lecturer strong { color: var(--sibita-green-700); }
.form-actions { display: flex; justify-content: flex-end; gap: 0.7rem; margin-top: 1.35rem; padding-top: 1.05rem; border-top: 1px solid var(--sibita-line); }
.profile-card { max-width: 54rem; }
.profile-banner { display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1.3rem; padding: 1rem; border-radius: 0.85rem; background: var(--sibita-sage-50); }
.profile-banner__avatar-image { display: block; width: 44px; height: 44px; flex: 0 0 44px; border-radius: 50%; object-fit: cover; object-position: center 38%; }
.profile-banner__avatar { display: grid; width: 44px; height: 44px; flex: 0 0 44px; aspect-ratio: 1; place-items: center; border-radius: 50%; color: #fff; background: var(--sibita-green-700); font-size: 1rem; font-weight: 800; }
.profile-banner div { display: grid; gap: 0.25rem; }
.profile-banner strong { color: var(--sibita-green-900); font-size: 0.86rem; }
.profile-banner small { color: var(--sibita-muted); font-size: 0.72rem; }

@media (max-width: 850px) { .student-columns { grid-template-columns: minmax(0, 1fr); } .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 620px) { .welcome-banner { align-items: flex-start; flex-direction: column; } .summary-grid { grid-template-columns: minmax(0, 1fr); } .process-track { align-items: flex-start; flex-direction: column; gap: 0.35rem; } .process-connector { width: 1px; height: 0.75rem; min-width: 1px; margin-left: 1rem; flex: 0 0 0.75rem; } .process-step { width: 100%; } .form-grid { grid-template-columns: minmax(0, 1fr); } .form-field--full { grid-column: auto; } }

</style>
