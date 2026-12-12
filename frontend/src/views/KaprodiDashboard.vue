<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import DashboardLayout from '../components/DashboardLayout.vue';
import AutoDismissNotice from '../components/AutoDismissNotice.vue';
import NotificationBell from '../components/NotificationBell.vue';
import { apiRequest } from '../services/api.js';
import { sessionState, signOut } from '../services/session.js';

const activeView = ref('beranda');
const loading = ref(true);
const saving = ref(false);
const loggingOut = ref(false);
const errorMessage = ref('');
const errorPersistent = ref(false);
const errorNoticeRevision = ref(0);
const successMessage = ref('');
const successNoticeRevision = ref(0);
const dashboard = ref({});
const students = ref([]);
const lecturers = ref([]);
const applications = ref([]);
const selectedSubmission = ref(null);
const finalLecturerId = ref('');
const rejectionReason = ref('');
const decisionNote = ref('');
const lecturerFormOpen = ref(false);
const editingLecturerId = ref(null);
const lecturerForm = reactive({ nidn: '', nama: '', email: '', bidang_keahlian: '', status: 'aktif' });
const historyFilter = ref('semua');

const pendingApplications = computed(() => applications.value.filter((item) => item.status === 'menunggu'));
const notificationReadStorageKey = computed(() => `sibita-notifications-read:kaprodi:${sessionState.user?.id || sessionState.user?.identifier || 'kaprodi'}`);
const notifications = computed(() => pendingApplications.value.map((item) => {
  const studentName = item.mahasiswa?.nama || item.mahasiswa?.user?.name || 'Mahasiswa';
  const nim = item.mahasiswa?.nim;
  const id = `pengajuan-${item.id}-${item.created_at}`;
  return {
    id,
    title: 'Pengajuan baru menunggu pemeriksaan',
    message: `${studentName}${nim ? ` (${nim})` : ''} mengajukan “${item.judul}” dan membutuhkan keputusan Kaprodi.`,
    timestamp: item.created_at,
    dateLabel: formatDate(item.created_at),
    action: { view: 'pengajuan', applicationId: item.id },
  };
}));
const historyApplications = computed(() => applications.value.filter((item) => item.status !== 'menunggu'));
const filteredHistory = computed(() => historyFilter.value === 'semua'
  ? historyApplications.value
  : historyApplications.value.filter((item) => item.status === historyFilter.value));
const availableLecturers = computed(() => lecturers.value.filter((item) => canAssignLecturer(item)));
const selectedFinalLecturer = computed(() => lecturers.value.find((item) => String(item.id) === String(finalLecturerId.value)) || null);

function canAssignLecturer(lecturer) {
  return lecturer.can_be_selected;
}
const navItems = computed(() => [
  { id: 'beranda', label: 'Dashboard', icon: '⌂' },
  { id: 'mahasiswa', label: 'Pengelolaan Data Mahasiswa', icon: '♙' },
  { id: 'dosen', label: 'Pengelolaan Data Dosen', icon: '♧' },
  { id: 'pengajuan', label: 'Pengajuan Bimbingan', icon: '▤', count: pendingApplications.value.length },
  { id: 'riwayat', label: 'Riwayat Keputusan', icon: '◷' },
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
    const [dashboardResponse, studentsResponse, lecturersResponse, applicationsResponse] = await Promise.all([
      apiRequest('kaprodi/dashboard', { token: sessionState.token }),
      apiRequest('kaprodi/mahasiswa', { token: sessionState.token }),
      apiRequest('dosen', { token: sessionState.token }),
      apiRequest('kaprodi/pengajuan', { token: sessionState.token }),
    ]);
    dashboard.value = dashboardResponse.data || {};
    students.value = Array.isArray(studentsResponse.data) ? studentsResponse.data : [];
    lecturers.value = Array.isArray(lecturersResponse.data) ? lecturersResponse.data : [];
    applications.value = Array.isArray(applicationsResponse.data) ? applicationsResponse.data : [];
  } catch (error) {
    showError(error);
  } finally {
    loading.value = false;
  }
}

function resetLecturerForm() {
  lecturerForm.nidn = '';
  lecturerForm.nama = '';
  lecturerForm.email = '';
  lecturerForm.bidang_keahlian = '';
  lecturerForm.status = 'aktif';
  editingLecturerId.value = null;
  lecturerFormOpen.value = false;
}

function editLecturer(lecturer) {
  Object.assign(lecturerForm, {
    nidn: lecturer.nidn,
    nama: lecturer.nama,
    email: lecturer.email || '',
    bidang_keahlian: lecturer.bidang_keahlian,
    status: lecturer.status,
  });
  editingLecturerId.value = lecturer.id;
  lecturerFormOpen.value = true;
  errorMessage.value = '';
  successMessage.value = '';
}

async function saveLecturer() {
  saving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const payload = {
      nidn: lecturerForm.nidn.trim(),
      nama: lecturerForm.nama.trim(),
      email: lecturerForm.email.trim() || null,
      bidang_keahlian: lecturerForm.bidang_keahlian.trim(),
      status: lecturerForm.status,
    };
    const response = await apiRequest(editingLecturerId.value ? `dosen/${editingLecturerId.value}` : 'dosen', {
      method: editingLecturerId.value ? 'PUT' : 'POST',
      token: sessionState.token,
      body: payload,
    });
    showSuccess(response.message || 'Informasi dosen berhasil disimpan.');
    resetLecturerForm();
    await loadData();
  } catch (error) {
    showError(error);
  } finally {
    saving.value = false;
  }
}

async function deactivateLecturer(lecturer) {
  if (!window.confirm(`Nonaktifkan data dosen ${lecturer.nama}? Riwayat penugasan tetap tersimpan.`)) return;
  saving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const response = await apiRequest(`dosen/${lecturer.id}`, { method: 'DELETE', token: sessionState.token });
    showSuccess(response.message || 'Data dosen berhasil dinonaktifkan.');
    await loadData();
  } catch (error) {
    showError(error);
  } finally {
    saving.value = false;
  }
}

async function openSubmission(submission) {
  selectedSubmission.value = submission;
  finalLecturerId.value = '';
  rejectionReason.value = '';
  decisionNote.value = submission.catatan_kaprodi || '';
  errorMessage.value = '';
  try {
    const response = await apiRequest(`kaprodi/pengajuan/${submission.id}`, { token: sessionState.token });
    selectedSubmission.value = response.data || submission;
  } catch (error) {
    showError(error);
  }
  const preferredId = selectedSubmission.value?.dosen_pilihan_id;
  const preferred = lecturers.value.find((item) => String(item.id) === String(preferredId) && canAssignLecturer(item));
  finalLecturerId.value = preferred?.id || availableLecturers.value[0]?.id || '';
}

async function openPendingNotification(notification) {
  activeView.value = 'pengajuan';
  const submission = pendingApplications.value.find((item) => String(item.id) === String(notification.action?.applicationId));
  if (submission) {
    await openSubmission(submission);
  } else {
    await loadData();
  }
}

function closeSubmission() {
  selectedSubmission.value = null;
  finalLecturerId.value = '';
  rejectionReason.value = '';
  decisionNote.value = '';
}

async function approveSubmission() {
  if (!selectedSubmission.value || !finalLecturerId.value) return;
  saving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const response = await apiRequest(`kaprodi/pengajuan/${selectedSubmission.value.id}/approve`, {
      method: 'POST',
      token: sessionState.token,
      body: { dosen_id: Number(finalLecturerId.value), catatan: decisionNote.value.trim() || null },
    });
    showSuccess(response.message || 'Persetujuan pengajuan berhasil dicatat.');
    closeSubmission();
    await loadData();
  } catch (error) {
    showError(error);
  } finally {
    saving.value = false;
  }
}

async function rejectSubmission() {
  if (!selectedSubmission.value || !rejectionReason.value.trim()) return;
  saving.value = true;
  errorMessage.value = '';
  successMessage.value = '';
  try {
    const response = await apiRequest(`kaprodi/pengajuan/${selectedSubmission.value.id}/reject`, {
      method: 'POST',
      token: sessionState.token,
      body: { alasan_penolakan: rejectionReason.value.trim() },
    });
    showSuccess(response.message || 'Keputusan penolakan berhasil dicatat.');
    closeSubmission();
    await loadData();
  } catch (error) {
    showError(error);
  } finally {
    saving.value = false;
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
  return ({ menunggu: 'Menunggu keputusan', disetujui: 'Disetujui', ditolak: 'Ditolak', dibatalkan: 'Dibatalkan' })[status] || status || '—';
}

onMounted(loadData);
</script>

<template>
  <DashboardLayout
    :title="pageTitle"
    role-label="Ketua Program Studi"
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
        @select="openPendingNotification"
      />
    </template>
    <AutoDismissNotice :message="errorMessage" type="error" :persistent="errorPersistent" :revision="errorNoticeRevision" @dismiss="clearError" />
    <AutoDismissNotice :message="successMessage" type="success" :revision="successNoticeRevision" @dismiss="clearSuccess" />
    <div v-if="loading" class="loading-card" role="status">Memuat ringkasan Ketua Program Studi...</div>

    <template v-else-if="activeView === 'beranda'">
      <section class="welcome-banner">
        <div><p class="eyebrow">Ringkasan program studi</p><h2>Selamat datang, {{ sessionState.user?.name || 'Ketua Program Studi' }}</h2><p>Kelola informasi mahasiswa, data dosen, serta proses bimbingan secara terpusat.</p></div>
        <button class="button button--light" type="button" @click="activeView = 'pengajuan'">Tinjau pengajuan <span aria-hidden="true">→</span></button>
      </section>
      <section class="summary-grid" aria-label="Ringkasan sistem">
        <article class="summary-card"><span class="summary-icon summary-icon--green">♙</span><div><p>Mahasiswa</p><strong>{{ dashboard.jumlah_mahasiswa ?? 0 }}</strong><small>Terdaftar dalam sistem</small></div></article>
        <article class="summary-card"><span class="summary-icon summary-icon--mint">♧</span><div><p>Dosen</p><strong>{{ dashboard.jumlah_dosen ?? 0 }}</strong><small>{{ lecturers.filter((item) => item.status === 'aktif').length }} dosen aktif</small></div></article>
        <article class="summary-card summary-card--alert"><span class="summary-icon summary-icon--sand">▤</span><div><p>Pengajuan Bimbingan</p><strong>{{ dashboard.pengajuan_masuk ?? 0 }}</strong><small>Menunggu keputusan akademik</small></div></article>
        <article class="summary-card"><span class="summary-icon summary-icon--blue">✓</span><div><p>Pengajuan yang diproses</p><strong>{{ dashboard.pengajuan_diproses ?? 0 }}</strong><small>{{ dashboard.pengajuan_disetujui ?? 0 }} disetujui · {{ dashboard.pengajuan_ditolak ?? 0 }} ditolak</small></div></article>
      </section>

      <section class="dashboard-columns">
        <article class="panel-card">
          <div class="panel-heading"><div><p class="eyebrow">Perlu tindak lanjut</p><h3>Pengajuan bimbingan terbaru</h3></div><button class="text-button" type="button" @click="activeView = 'pengajuan'">Lihat seluruh pengajuan →</button></div>
          <div v-if="pendingApplications.length" class="table-scroll"><table class="data-table"><thead><tr><th>Mahasiswa</th><th>Topik tugas akhir</th><th>Tanggal pengajuan</th><th>Aksi</th></tr></thead><tbody><tr v-for="item in pendingApplications.slice(0, 5)" :key="item.id"><td class="table-title">{{ item.mahasiswa?.nama || item.mahasiswa?.user?.name }}<small>{{ item.mahasiswa?.nim }}</small></td><td class="table-title">{{ item.judul }}</td><td>{{ formatDate(item.created_at) }}</td><td><button class="small-button" type="button" @click="openSubmission(item)">Tinjau</button></td></tr></tbody></table></div>
          <div v-else class="empty-state"><strong>Tidak ada pengajuan yang menunggu keputusan</strong><p>Pengajuan bimbingan baru akan ditampilkan di sini setelah dikirim mahasiswa.</p></div>
        </article>
        <article class="panel-card quota-panel">
          <div class="panel-heading"><div><p class="eyebrow">Kapasitas bimbingan</p><h3>Kapasitas bimbingan dosen</h3></div><button class="text-button" type="button" @click="activeView = 'dosen'">Kelola data dosen →</button></div>
          <div v-if="lecturers.length" class="quota-list"><div v-for="lecturer in lecturers.slice(0, 5)" :key="lecturer.id" class="quota-row"><div class="quota-row__identity"><span class="quota-avatar">{{ lecturer.nama.slice(0, 1) }}</span><span class="quota-row__content"><strong>{{ lecturer.nama }}</strong><span class="quota-row__usage"><small class="quota-row__usage-label">Kuota Terpakai</small><span class="quota-row__usage-line"><strong class="quota-row__usage-count">{{ lecturer.jumlah_terpakai }}/{{ lecturer.kuota_maksimal }}</strong><small class="quota-row__usage-summary">{{ lecturer.jumlah_aktif }} aktif · {{ lecturer.jumlah_menunggu }} menunggu</small></span></span></span></div><span class="quota-pill" :class="lecturer.sisa_kuota === 0 ? 'quota-pill--full' : ''">{{ lecturer.sisa_kuota }} slot</span></div></div>
          <div v-else class="empty-state"><strong>Belum ada data dosen</strong><p>Tambahkan data dosen untuk mulai mengelola kapasitas bimbingan.</p></div>
        </article>
      </section>
    </template>

    <template v-else-if="activeView === 'mahasiswa'">
      <div class="page-intro"><p class="eyebrow">Informasi akademik</p><h2>Pengelolaan Data Mahasiswa</h2><p>Daftar mahasiswa beserta ringkasan aktivitas tugas akhir.</p></div>
      <section class="panel-card"><div class="table-toolbar"><strong>{{ students.length }} mahasiswa terdaftar</strong></div><div v-if="students.length" class="table-scroll"><table class="data-table"><thead><tr><th>Mahasiswa</th><th>Program studi</th><th>Angkatan</th><th>Pengajuan</th><th>Pembimbing aktif</th><th>Email institusi</th></tr></thead><tbody><tr v-for="student in students" :key="student.id"><td class="table-title">{{ student.nama }}<small>{{ student.nim }}</small></td><td>{{ student.program_studi }}</td><td>{{ student.angkatan }}</td><td>{{ student.jumlah_pengajuan }}</td><td><span class="status-badge" :class="student.memiliki_pembimbing_aktif ? 'status-badge--disetujui' : 'status-badge--netral'">{{ student.memiliki_pembimbing_aktif ? 'Aktif' : 'Belum ada' }}</span></td><td>{{ student.email || '—' }}</td></tr></tbody></table></div><div v-else class="empty-state"><strong>Belum ada data mahasiswa</strong></div></section>
    </template>

    <template v-else-if="activeView === 'dosen'">
      <div class="page-intro page-intro--actions"><div><p class="eyebrow">Pengelolaan data akademik</p><h2>Pengelolaan Data Dosen</h2><p>Setiap dosen dapat membimbing paling banyak lima mahasiswa secara aktif.</p></div><button class="button button--primary" type="button" @click="resetLecturerForm(); lecturerFormOpen = true">＋ Tambah Data Dosen</button></div>
      <form v-if="lecturerFormOpen" class="panel-card lecturer-form" @submit.prevent="saveLecturer">
        <div class="panel-heading"><div><p class="eyebrow">{{ editingLecturerId ? 'Perbarui data dosen' : 'Data dosen baru' }}</p><h3>{{ editingLecturerId ? 'Ubah Data Dosen' : 'Tambah Data Dosen' }}</h3></div><button class="icon-button" type="button" aria-label="Tutup formulir" @click="resetLecturerForm">×</button></div>
        <div class="form-grid"><label class="form-field">NIDN<input v-model.trim="lecturerForm.nidn" type="text" required maxlength="255" /></label><label class="form-field">Nama dosen<input v-model.trim="lecturerForm.nama" type="text" required maxlength="255" /></label><label class="form-field">Email institusi<input v-model.trim="lecturerForm.email" type="email" maxlength="255" /></label><label class="form-field">Bidang keahlian<input v-model.trim="lecturerForm.bidang_keahlian" type="text" required maxlength="255" /></label><label class="form-field">Status<select v-model="lecturerForm.status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></label></div>
        <div class="form-actions"><button class="button button--outline" type="button" @click="resetLecturerForm">Batal</button><button class="button button--primary" type="submit" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan Data Dosen' }}</button></div>
      </form>
      <section class="panel-card"><div class="table-toolbar"><strong>{{ lecturers.length }} data dosen</strong><span>Data dosen yang memiliki riwayat penugasan tidak dihapus secara permanen.</span></div><div v-if="lecturers.length" class="table-scroll"><table class="data-table"><thead><tr><th>Dosen</th><th>Bidang keahlian</th><th>Status</th><th>Kuota Terpakai</th><th>Sisa kuota</th><th>Aksi</th></tr></thead><tbody><tr v-for="lecturer in lecturers" :key="lecturer.id"><td class="table-title">{{ lecturer.nama }}<small>NIDN {{ lecturer.nidn }}</small></td><td>{{ lecturer.bidang_keahlian }}</td><td><span class="status-badge" :class="lecturer.status === 'aktif' ? 'status-badge--disetujui' : 'status-badge--ditolak'">{{ lecturer.status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="quota-table-usage"><strong>{{ lecturer.jumlah_terpakai }}/{{ lecturer.kuota_maksimal }}</strong><small>{{ lecturer.jumlah_aktif }} aktif · {{ lecturer.jumlah_menunggu }} menunggu</small></div></td><td><span class="quota-pill" :class="lecturer.sisa_kuota === 0 ? 'quota-pill--full' : ''">{{ lecturer.sisa_kuota }}</span></td><td><div class="table-actions"><button class="small-button small-button--quiet" type="button" @click="editLecturer(lecturer)">Ubah</button><button v-if="lecturer.status === 'aktif'" class="small-button small-button--danger" type="button" :disabled="saving" @click="deactivateLecturer(lecturer)">Nonaktifkan</button></div></td></tr></tbody></table></div><div v-else class="empty-state"><strong>Belum ada dosen</strong><p>Tambahkan dosen untuk mengelola kapasitas bimbingan.</p></div></section>
    </template>

    <template v-else-if="activeView === 'pengajuan' || activeView === 'riwayat'">
      <div class="page-intro page-intro--actions"><div><p class="eyebrow">Pengelolaan pengajuan bimbingan</p><h2>{{ activeView === 'pengajuan' ? 'Pengajuan Bimbingan' : 'Riwayat Keputusan Akademik' }}</h2><p>{{ activeView === 'pengajuan' ? 'Tinjau topik dan dosen yang diusulkan, kemudian tetapkan pembimbing.' : 'Catatan keputusan akademik atas pengajuan yang telah diproses.' }}</p></div><span class="count-chip">{{ activeView === 'pengajuan' ? pendingApplications.length : filteredHistory.length }} pengajuan</span></div>
      <section v-if="activeView === 'riwayat'" class="filter-row" aria-label="Filter status riwayat"><button v-for="filter in [{ id: 'semua', label: 'Semua' }, { id: 'disetujui', label: 'Disetujui' }, { id: 'ditolak', label: 'Ditolak' }]" :key="filter.id" class="filter-chip" :class="{ 'filter-chip--active': historyFilter === filter.id }" type="button" @click="historyFilter = filter.id">{{ filter.label }}</button></section>
      <section class="panel-card"><div v-if="(activeView === 'pengajuan' ? pendingApplications : filteredHistory).length" class="table-scroll"><table class="data-table"><thead><tr><th>Mahasiswa</th><th>Topik tugas akhir</th><th>Dosen usulan</th><th>Tanggal pengajuan</th><th>Status</th><th>Aksi</th></tr></thead><tbody><tr v-for="item in (activeView === 'pengajuan' ? pendingApplications : filteredHistory)" :key="item.id"><td class="table-title">{{ item.mahasiswa?.nama || item.mahasiswa?.user?.name }}<small>{{ item.mahasiswa?.nim }} · {{ item.mahasiswa?.program_studi }}</small></td><td class="table-title">{{ item.judul }}<small>{{ item.deskripsi }}</small></td><td>{{ item.dosen_pilihan?.nama || '—' }}</td><td>{{ formatDate(item.created_at) }}</td><td><span class="status-badge" :class="`status-badge--${item.status}`">{{ statusLabel(item.status) }}</span></td><td><button class="small-button" type="button" @click="openSubmission(item)">{{ item.status === 'menunggu' ? 'Tinjau' : 'Lihat rincian' }}</button></td></tr></tbody></table></div><div v-else class="empty-state"><strong>{{ activeView === 'pengajuan' ? 'Belum ada pengajuan bimbingan' : 'Tidak ada riwayat pada filter ini' }}</strong><p>{{ activeView === 'pengajuan' ? 'Pengajuan bimbingan baru akan ditampilkan di sini.' : 'Keputusan akademik yang telah diproses akan tersimpan pada halaman ini.' }}</p></div></section>
    </template>

    <div v-if="selectedSubmission" class="modal-backdrop" @click.self="closeSubmission">
      <section class="submission-modal" role="dialog" aria-modal="true" aria-labelledby="submission-detail-title">
        <header class="modal-heading"><div><p class="eyebrow">Rincian pengajuan #{{ selectedSubmission.id }}</p><h2 id="submission-detail-title">{{ selectedSubmission.judul }}</h2></div><button class="icon-button" type="button" aria-label="Tutup rincian" @click="closeSubmission">×</button></header>
        <div class="modal-scroll">
          <div class="student-summary"><span class="student-summary__avatar">{{ selectedSubmission.mahasiswa?.nama?.slice(0, 1) || 'M' }}</span><div><strong>{{ selectedSubmission.mahasiswa?.nama || selectedSubmission.mahasiswa?.user?.name }}</strong><small>{{ selectedSubmission.mahasiswa?.nim }} · {{ selectedSubmission.mahasiswa?.program_studi }} · Angkatan {{ selectedSubmission.mahasiswa?.angkatan }}</small></div><span class="status-badge" :class="`status-badge--${selectedSubmission.status}`">{{ statusLabel(selectedSubmission.status) }}</span></div>
          <div class="detail-block"><span>Deskripsi topik</span><p>{{ selectedSubmission.deskripsi }}</p></div>
          <div class="detail-pair"><div><span>Dosen yang diusulkan mahasiswa</span><strong>{{ selectedSubmission.dosen_pilihan?.nama || '—' }}</strong></div><div><span>Tanggal pengajuan</span><strong>{{ formatDate(selectedSubmission.created_at) }}</strong></div></div>
          <div v-if="selectedSubmission.alasan_penolakan" class="rejection-note"><strong>Alasan penolakan</strong><p>{{ selectedSubmission.alasan_penolakan }}</p></div>
          <template v-if="selectedSubmission.status === 'menunggu'">
            <div class="decision-box"><p class="eyebrow">Penetapan pembimbing</p><label class="form-field">Dosen pembimbing akhir<select v-model="finalLecturerId" required><option value="" disabled>Pilih dosen pembimbing yang tersedia</option><option v-for="lecturer in lecturers" :key="lecturer.id" :value="lecturer.id" :disabled="!canAssignLecturer(lecturer)">{{ lecturer.nama }} · {{ lecturer.jumlah_terpakai }}/{{ lecturer.kuota_maksimal }} terpakai · {{ lecturer.sisa_kuota }} slot tersisa · {{ lecturer.jumlah_menunggu }} menunggu{{ lecturer.id === selectedSubmission.dosen_pilihan_id ? ' · pilihan mahasiswa' : '' }}</option></select></label><p v-if="!availableLecturers.length" class="field-warning">Tidak terdapat dosen aktif dengan kuota tersedia. Persetujuan belum dapat diberikan.</p><label class="form-field">Catatan keputusan (opsional)<textarea v-model.trim="decisionNote" rows="2" maxlength="2000" placeholder="Catatan keputusan untuk mahasiswa" /></label><button class="button button--primary button--wide" type="button" :disabled="saving || !finalLecturerId" @click="approveSubmission">{{ saving ? 'Memproses...' : 'Berikan persetujuan dan tetapkan pembimbing' }}</button></div>
            <div class="reject-box"><label class="form-field">Alasan penolakan<textarea v-model.trim="rejectionReason" rows="2" minlength="5" maxlength="2000" placeholder="Jelaskan alasan keputusan penolakan untuk mahasiswa" /></label><button class="button button--danger button--wide" type="button" :disabled="saving || rejectionReason.trim().length < 5" @click="rejectSubmission">Tolak pengajuan</button></div>
          </template>
          <div v-else class="decision-result"><strong>Keputusan: {{ statusLabel(selectedSubmission.status) }}</strong><span v-if="selectedSubmission.pembimbing?.dosen">Pembimbing akhir: {{ selectedSubmission.pembimbing.dosen.nama }}</span><span v-if="selectedSubmission.catatan_kaprodi">Catatan: {{ selectedSubmission.catatan_kaprodi }}</span><span v-if="selectedSubmission.pemutus?.name">Diproses oleh {{ selectedSubmission.pemutus.name }} · {{ formatDate(selectedSubmission.diputuskan_pada) }}</span></div>
        </div>
        <footer class="modal-footer"><button class="button button--outline" type="button" @click="closeSubmission">Tutup</button></footer>
      </section>
    </div>
  </DashboardLayout>
</template>

<style scoped>
.loading-card { padding: 2rem; border: 1px solid var(--sibita-line); border-radius: 1rem; color: var(--sibita-muted); background: #fff; text-align: center; }
.welcome-banner { display: flex; align-items: center; justify-content: space-between; gap: 1.4rem; padding: clamp(1.3rem, 3vw, 2rem); border-radius: 1.2rem; color: #fff; background: var(--sibita-gradient-banner); box-shadow: 0 1rem 2rem rgb(13 112 79 / 14%); }
.welcome-banner h2 { margin: 0.25rem 0 0.45rem; font-size: clamp(1.35rem, 3vw, 1.9rem); letter-spacing: -0.05em; }
.welcome-banner p:last-child { margin: 0; color: rgb(255 255 255 / 80%); font-size: 0.86rem; }
.eyebrow { margin: 0 0 0.45rem; color: var(--sibita-green-700); font-size: 0.66rem; font-weight: 800; letter-spacing: 0.12em; text-transform: uppercase; }
.welcome-banner .eyebrow { color: var(--sibita-sage-200); }
.button { display: inline-flex; min-height: 2.7rem; align-items: center; justify-content: center; gap: 0.55rem; padding: 0.63rem 1rem; border: 1px solid transparent; border-radius: 0.72rem; cursor: pointer; font: inherit; font-size: 0.79rem; font-weight: 750; transition: filter 150ms ease, transform 150ms ease; }
.button:hover:not(:disabled) { filter: brightness(1.04); transform: translateY(-1px); }
.button:disabled { cursor: not-allowed; opacity: 0.55; }
.button--light { flex: 0 0 auto; color: var(--sibita-green-800); background: #fff; box-shadow: 0 0.4rem 1rem rgb(13 112 79 / 12%); }
.button--primary { color: #fff; background: var(--sibita-gradient-action); box-shadow: 0 0.45rem 1rem rgb(13 112 79 / 16%); }
.button--outline { border-color: var(--sibita-line); color: var(--sibita-green-700); background: #fff; }
.button--danger { color: #fff; background: #ae5148; }
.button--wide { width: 100%; margin-top: 0.8rem; }
.summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.9rem; margin-top: 1.15rem; }
.summary-card { display: flex; min-width: 0; align-items: flex-start; gap: 0.75rem; padding: 1rem; border: 1px solid var(--sibita-line); border-radius: 0.95rem; background: #fff; box-shadow: 0 0.3rem 1rem rgb(11 48 36 / 4%); }
.summary-icon { display: grid; width: 2.45rem; flex: 0 0 2.45rem; aspect-ratio: 1; place-items: center; border-radius: 0.75rem; font-size: 0.98rem; font-weight: 800; }
.summary-icon--green { color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.summary-icon--mint { color: var(--sibita-green-600); background: var(--sibita-sage-100); }
.summary-icon--sand { color: #997135; background: #faf2e4; }
.summary-icon--blue { color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.summary-card p { margin: 0; color: var(--sibita-muted); font-size: 0.7rem; font-weight: 650; }
.summary-card strong { display: block; margin: 0.17rem 0; color: var(--sibita-green-900); font-size: 1.5rem; letter-spacing: -0.05em; }
.summary-card small { color: var(--sibita-muted); font-size: 0.65rem; line-height: 1.4; }
.dashboard-columns { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(17rem, 0.8fr); gap: 1rem; margin-top: 1rem; }
.panel-card { min-width: 0; padding: clamp(1rem, 2vw, 1.3rem); border: 1px solid var(--sibita-line); border-radius: 1rem; background: #fff; box-shadow: 0 0.3rem 1rem rgb(11 48 36 / 4%); }
.panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 0.9rem; }
.panel-heading h3 { margin: 0; color: var(--sibita-green-900); font-size: 1rem; letter-spacing: -0.03em; }
.panel-heading .eyebrow { margin-bottom: 0.24rem; }
.text-button { padding: 0; border: 0; color: var(--sibita-green-700); background: transparent; cursor: pointer; font: inherit; font-size: 0.72rem; font-weight: 750; white-space: nowrap; }
.table-scroll { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.72rem; text-align: left; }
.data-table th { padding: 0.68rem 0.6rem; color: var(--sibita-muted); background: var(--sibita-sage-50); font-size: 0.64rem; font-weight: 750; white-space: nowrap; }
.data-table td { padding: 0.72rem 0.6rem; border-bottom: 1px solid var(--sibita-line); color: var(--sibita-muted); vertical-align: top; }
.data-table tr:last-child td { border-bottom: 0; }
.data-table .table-title { max-width: 17rem; color: var(--sibita-green-900); font-weight: 700; }
.table-title small { display: block; max-width: 18rem; overflow: hidden; margin-top: 0.25rem; color: var(--sibita-muted); font-size: 0.66rem; font-weight: 450; line-height: 1.45; text-overflow: ellipsis; white-space: nowrap; }
.small-button { padding: 0.43rem 0.62rem; border: 1px solid var(--sibita-sage-200); border-radius: 0.55rem; color: var(--sibita-green-700); background: var(--sibita-sage-50); cursor: pointer; font: inherit; font-size: 0.67rem; font-weight: 750; white-space: nowrap; }
.small-button:hover { background: var(--sibita-sage-100); }
.small-button--quiet { color: var(--sibita-green-700); background: #fff; }
.small-button--danger { border-color: #f0d1cc; color: #a4483e; background: #fff8f6; }
.small-button:disabled { cursor: wait; opacity: 0.6; }
.empty-state { display: grid; min-height: 10rem; align-content: center; justify-items: center; padding: 1rem; color: var(--sibita-muted); text-align: center; }
.empty-state strong { color: var(--sibita-green-900); font-size: 0.84rem; }
.empty-state p { max-width: 24rem; margin: 0.45rem 0 0; font-size: 0.76rem; line-height: 1.55; }
.quota-list { display: grid; gap: 0.15rem; }
.quota-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.6rem; padding: 0.65rem 0; border-bottom: 1px solid var(--sibita-line); }
.quota-row:last-child { border-bottom: 0; }
.quota-row__identity { display: flex; min-width: 0; align-items: flex-start; gap: 0.6rem; }
.quota-avatar { display: grid; width: 2.1rem; flex: 0 0 2.1rem; aspect-ratio: 1; place-items: center; border-radius: 50%; color: var(--sibita-green-700); background: var(--sibita-sage-100); font-size: 0.72rem; font-weight: 800; }
.quota-row__identity > span:last-child { display: grid; min-width: 0; gap: 0.22rem; }
.quota-row__identity strong { overflow: hidden; color: var(--sibita-green-900); font-size: 0.73rem; text-overflow: ellipsis; white-space: nowrap; }
.quota-row__identity small { color: var(--sibita-muted); font-size: 0.64rem; }
.quota-row__usage { display: grid; justify-items: start; gap: 0.08rem; margin-top: 0.12rem; }
.quota-row__usage-label { color: var(--sibita-muted) !important; font-size: 0.61rem !important; font-weight: 650; }
.quota-row__usage-line { display: flex; min-width: 0; align-items: baseline; gap: 0.65rem; white-space: nowrap; }
.quota-row__identity .quota-row__usage-count { color: var(--sibita-green-900); font-size: 0.95rem; line-height: 1.2; letter-spacing: -0.025em; }
.quota-row__usage-summary { color: var(--sibita-muted) !important; font-size: 0.62rem !important; line-height: 1.25; }
.quota-pill { display: inline-grid; min-width: 3rem; align-self: center; padding: 0.3rem 0.43rem; place-items: center; border-radius: 99px; color: var(--sibita-green-700); background: var(--sibita-sage-100); font-size: 0.64rem; font-weight: 800; white-space: nowrap; }
.quota-table-usage { display: flex; align-items: baseline; gap: 0.65rem; min-width: max-content; white-space: nowrap; }
.quota-table-usage strong { color: var(--sibita-green-900); font-size: 0.8rem; line-height: 1.2; }
.quota-table-usage small { color: var(--sibita-muted); font-size: 0.64rem; line-height: 1.25; }
.quota-pill--full { color: #a54c42; background: #fff0ed; }
.page-intro { margin: 0.1rem 0 1.25rem; }
.page-intro h2 { margin: 0.1rem 0 0.4rem; color: var(--sibita-green-900); font-size: clamp(1.45rem, 3vw, 1.9rem); letter-spacing: -0.05em; }
.page-intro > p,.page-intro div > p:last-child { max-width: 43rem; margin: 0; color: var(--sibita-muted); font-size: 0.83rem; line-height: 1.6; }
.page-intro--actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.count-chip { padding: 0.5rem 0.72rem; border-radius: 99px; color: var(--sibita-green-700); background: var(--sibita-sage-100); font-size: 0.72rem; font-weight: 750; white-space: nowrap; }
.status-badge { display: inline-flex; align-items: center; padding: 0.32rem 0.55rem; border-radius: 99px; font-size: 0.64rem; font-weight: 750; white-space: nowrap; }
.status-badge--menunggu { color: #916315; background: #fff3d9; }
.status-badge--disetujui { color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.status-badge--ditolak { color: #a1423c; background: #fff0ed; }
.status-badge--dibatalkan { color: #64736a; background: #f0f3f0; }
.status-badge--netral { color: #64736a; background: #f0f3f0; }
.table-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 0.75rem; color: var(--sibita-green-900); font-size: 0.76rem; }
.table-toolbar span { color: var(--sibita-muted); font-size: 0.68rem; }
.table-actions { display: flex; flex-wrap: wrap; gap: 0.35rem; }
.lecturer-form { margin-bottom: 1rem; }
.icon-button { display: grid; width: 2rem; aspect-ratio: 1; place-items: center; border: 1px solid var(--sibita-line); border-radius: 0.6rem; color: var(--sibita-muted); background: #fff; cursor: pointer; font-size: 1.25rem; }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.9rem; }
.form-field { display: grid; align-content: start; gap: 0.42rem; color: var(--sibita-green-900); font-size: 0.73rem; font-weight: 700; }
.form-field input,.form-field textarea,.form-field select { width: 100%; min-height: 2.7rem; padding: 0.68rem 0.75rem; border: 1px solid var(--sibita-line); border-radius: 0.68rem; outline: none; color: var(--sibita-green-900); background: #fff; font: inherit; font-size: 0.8rem; font-weight: 450; }
.form-field textarea { min-height: 5rem; resize: vertical; }
.form-field input:focus,.form-field textarea:focus,.form-field select:focus { border-color: var(--sibita-green-600); box-shadow: 0 0 0 3px rgb(20 126 88 / 14%); }
.form-actions { display: flex; justify-content: flex-end; gap: 0.6rem; margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid var(--sibita-line); }
.filter-row { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: -0.3rem 0 0.9rem; }
.filter-chip { padding: 0.48rem 0.76rem; border: 1px solid var(--sibita-line); border-radius: 99px; color: var(--sibita-muted); background: #fff; cursor: pointer; font: inherit; font-size: 0.72rem; font-weight: 650; }
.filter-chip--active { border-color: var(--sibita-green-600); color: var(--sibita-green-700); background: var(--sibita-sage-100); }
.modal-backdrop { position: fixed; z-index: 60; inset: 0; display: grid; overflow-y: auto; padding: 1rem; place-items: center; background: rgb(11 48 36 / 52%); }
.submission-modal { display: flex; width: min(100%, 45rem); max-height: min(92svh, 55rem); flex-direction: column; overflow: hidden; border: 1px solid var(--sibita-line); border-radius: 1.1rem; background: #fff; box-shadow: 0 2rem 5rem rgb(11 48 36 / 25%); }
.modal-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.2rem 1.3rem; border-bottom: 1px solid var(--sibita-line); }
.modal-heading h2 { max-width: 35rem; margin: 0; color: var(--sibita-green-900); font-size: 1.1rem; line-height: 1.4; }
.modal-scroll { overflow-y: auto; padding: 1.1rem 1.3rem; }
.student-summary { display: flex; align-items: center; gap: 0.7rem; padding: 0.8rem; border-radius: 0.78rem; background: var(--sibita-sage-50); }
.student-summary__avatar { display: grid; width: 2.5rem; flex: 0 0 2.5rem; aspect-ratio: 1; place-items: center; border-radius: 50%; color: #fff; background: var(--sibita-green-700); font-weight: 800; }
.student-summary > div { display: grid; min-width: 0; flex: 1; gap: 0.2rem; }
.student-summary strong { color: var(--sibita-green-900); font-size: 0.78rem; }
.student-summary small { overflow: hidden; color: var(--sibita-muted); font-size: 0.65rem; text-overflow: ellipsis; white-space: nowrap; }
.detail-block { padding: 1rem 0 0.75rem; }
.detail-block > span,.detail-pair span { color: var(--sibita-muted); font-size: 0.66rem; font-weight: 700; }
.detail-block p { margin: 0.35rem 0 0; color: var(--sibita-green-900); font-size: 0.8rem; line-height: 1.65; white-space: pre-line; }
.detail-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.8rem; padding: 0.8rem 0; border-top: 1px solid var(--sibita-line); }
.detail-pair div { display: grid; gap: 0.25rem; }
.detail-pair strong { color: var(--sibita-green-900); font-size: 0.76rem; }
.decision-box,.reject-box { margin-top: 0.8rem; padding: 1rem; border: 1px solid var(--sibita-line); border-radius: 0.8rem; background: var(--sibita-sage-50); }
.decision-box > .eyebrow { margin-bottom: 0.65rem; }
.decision-box .form-field + .form-field { margin-top: 0.8rem; }
.field-warning { margin: 0.5rem 0; color: #9b6330; font-size: 0.72rem; line-height: 1.5; }
.reject-box { border-color: #f0e0dc; background: #fff9f7; }
.reject-box .form-field { color: #824d46; }
.rejection-note { margin: 0.4rem 0; padding: 0.7rem; border-left: 3px solid #ce6b5d; color: #95483f; background: #fff5f2; font-size: 0.75rem; }
.rejection-note p { margin: 0.3rem 0 0; line-height: 1.5; }
.decision-result { display: grid; gap: 0.45rem; margin-top: 1rem; padding: 0.9rem; border-radius: 0.75rem; color: var(--sibita-muted); background: var(--sibita-sage-50); font-size: 0.75rem; }
.decision-result strong { color: var(--sibita-green-800); }
.modal-footer { display: flex; justify-content: flex-end; padding: 0.8rem 1.3rem; border-top: 1px solid var(--sibita-line); }
@media (max-width: 980px) { .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .dashboard-columns { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 600px) { .welcome-banner,.page-intro--actions { align-items: flex-start; flex-direction: column; } .summary-grid { grid-template-columns: minmax(0, 1fr); } .form-grid { grid-template-columns: minmax(0, 1fr); } .student-summary { align-items: flex-start; flex-wrap: wrap; } .student-summary > .status-badge { margin-left: 3.2rem; } .detail-pair { grid-template-columns: minmax(0, 1fr); } .modal-backdrop { padding: 0.45rem; } .submission-modal { max-height: 96svh; border-radius: 0.9rem; } .modal-heading,.modal-scroll { padding-inline: 0.9rem; } .modal-footer { padding-inline: 0.9rem; } .table-toolbar { align-items: flex-start; flex-direction: column; } }
</style>
