<script setup>
import { ref } from 'vue';

const emit = defineEmits(['navigate']);
const menuOpen = ref(false);

function goToSection(id) {
  menuOpen.value = false;
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function openLogin() {
  menuOpen.value = false;
  emit('navigate', '/login');
}
</script>

<template>
  <div class="landing-page">
    <header class="site-header">
      <div class="site-header__inner">
        <a class="brand" href="/" aria-label="SIBITA, beranda" @click.prevent="emit('navigate', '/')">
          <span class="brand__logo-tile"><img class="brand__logo" src="/images/logo-uinsi.webp" alt="Logo lengkap UINSI Samarinda" width="64" height="64" /></span>
          <span class="brand__copy">
            <strong>SIBITA</strong>
            <small class="brand__application">Sistem Bimbingan Tugas Akhir</small>
          </span>
        </a>

        <button
          class="menu-toggle"
          type="button"
          :aria-expanded="menuOpen"
          aria-controls="site-navigation"
          :aria-label="menuOpen ? 'Tutup navigasi' : 'Buka navigasi'"
          @click="menuOpen = !menuOpen"
        >
          <span></span><span></span><span></span>
        </button>

        <nav id="site-navigation" class="site-nav" :class="{ 'site-nav--open': menuOpen }" aria-label="Navigasi utama">
          <a href="#beranda" @click.prevent="goToSection('beranda')">Beranda</a>
          <a href="#tentang" @click.prevent="goToSection('tentang')">Tentang SIBITA</a>
          <a href="#fitur" @click.prevent="goToSection('fitur')">Fitur</a>
          <a href="#alur" @click.prevent="goToSection('alur')">Alur Penggunaan</a>
          <a class="nav-login" href="/login" @click.prevent="openLogin">Masuk</a>
        </nav>
      </div>
    </header>

    <main>
      <section id="beranda" class="hero-section">
        <div class="hero container">
          <div class="hero-copy">
            <p class="eyebrow"><span></span> Layanan akademik berbasis web</p>
            <h1>Sistem Bimbingan <span>Tugas Akhir</span></h1>
            <p class="hero-description">
              SIBITA merupakan platform layanan akademik berbasis web yang membantu mahasiswa dalam mengajukan judul tugas akhir serta memudahkan Ketua Program Studi dalam mengelola proses pengajuan dan penentuan dosen pembimbing.
            </p>
            <div class="hero-actions">
              <a class="button button--primary" href="#tentang" @click.prevent="goToSection('tentang')">
                Kenali SIBITA
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4.5 10h11m-4.5-4.5L15.5 10 11 14.5" /></svg>
              </a>
              <a class="button button--secondary" href="/login" @click.prevent="openLogin">Masuk</a>
            </div>
            <div class="hero-meta" aria-label="Pengguna SIBITA">
              <span class="hero-meta__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.7a3.3 3.3 0 0 0-3.3-3.3H6.3A3.3 3.3 0 0 0 3 18.3V20m16 0v-1.7a3.3 3.3 0 0 0-2.5-3.2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm9-4a4 4 0 0 1-3 3.9" /></svg>
              </span>
              <span><strong>Terhubung dalam satu alur</strong><small>Untuk Mahasiswa dan Kaprodi</small></span>
            </div>
          </div>

          <div class="hero-visual">
            <div class="hero-visual__halo" aria-hidden="true"></div>
            <figure class="campus-card">
              <img src="/images/kampus.webp" alt="Gedung kampus" />
              <figcaption>
                <span class="campus-card__mark" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none"><path d="M3 10.5 12 5l9 5.5M5.5 10v8.5h13V10M9 18.5v-5h6v5M3.5 20h17" /></svg>
                </span>
                <span><strong>Layanan akademik terpadu</strong><small>Informasi dan proses bimbingan dalam satu platform</small></span>
              </figcaption>
            </figure>
            <div class="hero-float-card">
              <span class="hero-float-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M7 4.5h10A2.5 2.5 0 0 1 19.5 7v13H4.5V7A2.5 2.5 0 0 1 7 4.5Zm1 4h8m-8 4h8m-8 4h4M8 2.5v4m8-4v4" /></svg>
              </span>
              <span><strong>Proses lebih terarah</strong><small>Pengajuan · Keputusan · Penugasan</small></span>
            </div>
            <span class="hero-decoration hero-decoration--one" aria-hidden="true"></span>
            <span class="hero-decoration hero-decoration--two" aria-hidden="true"></span>
          </div>
        </div>
        <div class="hero-bottom container" aria-hidden="true">
          <span>LAYANAN BIMBINGAN TUGAS AKHIR</span><i></i><span>AKSES AKADEMIK DIGITAL</span>
        </div>
      </section>

      <section id="tentang" class="about-section section-anchor">
        <div class="container about-grid">
          <div class="about-art" aria-hidden="true">
            <div class="about-art__card">
              <div class="about-art__top"><span></span><span></span><span></span></div>
              <div class="about-art__heading"><span class="about-art__icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Zm0 13A2.5 2.5 0 0 1 6.5 16H20M8 7h8m-8 4h6" /></svg></span><span><b>Ruang bimbingan</b><small>Informasi tersusun rapi</small></span></div>
              <div class="about-art__line about-art__line--wide"></div>
              <div class="about-art__line"></div>
              <div class="about-art__status"><span>01</span><i></i><span>Pengajuan diproses</span><b>Terpantau</b></div>
              <div class="about-art__status"><span>02</span><i></i><span>Keputusan tercatat</span><b>Terarah</b></div>
            </div>
            <span class="about-art__orb about-art__orb--large"></span>
            <span class="about-art__orb about-art__orb--small"></span>
          </div>
          <div class="about-copy">
            <p class="section-kicker">Tentang SIBITA</p>
            <h2>Mendampingi perjalanan tugas akhir dengan alur yang lebih jelas.</h2>
            <p>SIBITA dirancang sebagai ruang layanan akademik untuk menghubungkan proses pengajuan judul, peninjauan oleh Ketua Program Studi, hingga penentuan dosen pembimbing.</p>
            <p>Melalui satu platform, mahasiswa dapat mengikuti perkembangan pengajuan, sementara Kaprodi mengelola keputusan dan penugasan secara terstruktur.</p>
            <a class="text-link" href="#fitur" @click.prevent="goToSection('fitur')">Jelajahi fitur SIBITA <span aria-hidden="true">→</span></a>
          </div>
        </div>
      </section>

      <section id="fitur" class="features-section section-anchor">
        <div class="container">
          <div class="section-heading">
            <p class="section-kicker">Fitur SIBITA</p>
            <h2>Dirancang untuk mendukung setiap peran.</h2>
            <p>Fitur yang membantu proses bimbingan berjalan lebih mudah dipahami oleh mahasiswa dan pengelola akademik.</p>
          </div>
          <div class="feature-grid">
            <article class="feature-card feature-card--student">
              <div class="feature-card__head">
                <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 2.8 8 12 13l9.2-5L12 3Zm-6 8.2V16l6 3.2 6-3.2v-4.8M21.2 8v6" /></svg></span>
                <span class="feature-card__tag">Untuk Mahasiswa</span>
              </div>
              <h3>Kelola perjalanan pengajuan Anda.</h3>
              <p>Mulai dari pendaftaran akun hingga memantau keputusan, informasi tersedia dalam alur yang mudah diikuti.</p>
              <ul>
                <li><span>01</span> Registrasi akun mahasiswa</li>
                <li><span>02</span> Pengajuan judul tugas akhir</li>
                <li><span>03</span> Pemilihan dosen usulan</li>
                <li><span>04</span> Pemantauan status pengajuan</li>
                <li><span>05</span> Riwayat keputusan</li>
              </ul>
            </article>
            <article class="feature-card feature-card--manager">
              <div class="feature-card__head">
                <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.6a3.4 3.4 0 0 0-3.4-3.4H6.4A3.4 3.4 0 0 0 3 18.4V20m5-8a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm11 8v-1.6a3.4 3.4 0 0 0-2.6-3.3M15.5 4.2a4 4 0 0 1 0 7.6M17 4h4m-2-2v4" /></svg></span>
                <span class="feature-card__tag">Untuk Kaprodi</span>
              </div>
              <h3>Kelola keputusan akademik dengan terstruktur.</h3>
              <p>Perangkat pengelolaan untuk meninjau pengajuan, menetapkan keputusan, dan mengatur penugasan pembimbing.</p>
              <ul>
                <li><span>01</span> Pengelolaan data mahasiswa</li>
                <li><span>02</span> Pengelolaan data dosen</li>
                <li><span>03</span> Pemeriksaan pengajuan</li>
                <li><span>04</span> Persetujuan atau penolakan</li>
                <li><span>05</span> Penugasan dan kuota dosen</li>
              </ul>
            </article>
          </div>
        </div>
      </section>

      <section id="alur" class="flow-section section-anchor">
        <div class="container">
          <div class="section-heading section-heading--center">
            <p class="section-kicker">Alur penggunaan</p>
            <h2>Dari pengajuan hingga keputusan.</h2>
            <p>Setiap peran memiliki langkah yang saling terhubung dalam proses bimbingan tugas akhir.</p>
          </div>
          <div class="flow-grid">
            <article class="flow-card">
              <div class="flow-card__title"><span class="flow-role-icon" aria-hidden="true">M</span><div><small>ALUR PENGGUNA</small><h3>Mahasiswa</h3></div></div>
              <ol>
                <li><span>1</span><div><strong>Buat akun atau masuk</strong><small>Gunakan akun mahasiswa yang terdaftar.</small></div></li>
                <li><span>2</span><div><strong>Ajukan judul tugas akhir</strong><small>Lengkapi informasi dan pilih dosen usulan.</small></div></li>
                <li><span>3</span><div><strong>Pantau proses pengajuan</strong><small>Lihat status dan riwayat keputusan di SIBITA.</small></div></li>
              </ol>
            </article>
            <article class="flow-card flow-card--kaprodi">
              <div class="flow-card__title"><span class="flow-role-icon" aria-hidden="true">K</span><div><small>ALUR PENGELOLA</small><h3>Kaprodi</h3></div></div>
              <ol>
                <li><span>1</span><div><strong>Tinjau pengajuan masuk</strong><small>Periksa informasi judul dan dosen yang diusulkan.</small></div></li>
                <li><span>2</span><div><strong>Tetapkan keputusan</strong><small>Setujui atau tolak pengajuan sesuai hasil pemeriksaan.</small></div></li>
                <li><span>3</span><div><strong>Kelola dosen pembimbing</strong><small>Atur penugasan dengan memperhatikan kuota dosen.</small></div></li>
              </ol>
            </article>
          </div>
        </div>
      </section>

      <section class="closing-section">
        <div class="container closing-card">
          <div><p class="section-kicker">Mulai di SIBITA</p><h2>Kenali alur bimbingan tugas akhir Anda.</h2></div>
          <a class="button button--light" href="/login" @click.prevent="openLogin">Masuk ke SIBITA <span aria-hidden="true">→</span></a>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="container site-footer__inner">
        <a class="brand brand--footer" href="/" aria-label="SIBITA, kembali ke beranda" @click.prevent="emit('navigate', '/')">
          <span class="brand__logo-tile"><img class="brand__logo" src="/images/logo-uinsi.webp" alt="Logo lengkap UINSI Samarinda" width="64" height="64" /></span>
          <span class="brand__copy"><strong>SIBITA</strong><small class="brand__application">Sistem Bimbingan Tugas Akhir</small></span>
        </a>
        <p>Platform layanan akademik untuk proses bimbingan tugas akhir.</p>
        <span class="site-footer__copyright">© SIBITA · Layanan Akademik</span>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.landing-page {
  --landing-green: #176e4e;
  --landing-dark: #10432f;
  --landing-ink: #183629;
  --landing-muted: #64776a;
  --landing-line: #dce8de;
  --landing-sage: #f2f7f2;
  position: relative;
  isolation: isolate;
  overflow: hidden;
  color: var(--landing-ink);
  background: transparent;
}

.landing-page::before {
  position: fixed;
  z-index: -1;
  inset: 0;
  background-image: linear-gradient(rgb(238 246 239 / 70%), rgb(238 246 239 / 70%)), url('/images/kampusbg.webp');
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  content: '';
  pointer-events: none;
}

.container {
  width: min(100% - 3rem, 72rem);
  margin-inline: auto;
}

.section-anchor { scroll-margin-top: 6.5rem; }

.site-header {
  position: sticky;
  z-index: 50;
  top: 0;
  border-bottom: 1px solid rgb(220 232 222 / 78%);
  background: rgb(255 255 255 / 88%);
  backdrop-filter: blur(16px);
}

.site-header__inner {
  display: flex;
  width: min(100% - 3rem, 78rem);
  min-height: 5.1rem;
  align-items: center;
  justify-content: space-between;
  gap: 2rem;
  margin-inline: auto;
}

.brand {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.7rem;
  color: inherit;
  text-decoration: none;
}

.brand__logo-tile { display: block; width: 4rem; height: 4rem; flex: 0 0 4rem; overflow: hidden; border: 1px solid rgb(16 67 47 / 10%); border-radius: 0.85rem; background: #fff; box-shadow: 0 0.35rem 1rem rgb(11 48 36 / 12%); }
.brand__logo { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center; }
.brand__copy { display: grid; gap: 0.12rem; }
.brand__copy strong { color: var(--landing-dark); font-size: 0.97rem; font-weight: 820; letter-spacing: 0.035em; }
.brand__copy small { color: var(--landing-muted); font-size: 0.68rem; line-height: 1.35; }

.site-nav {
  display: flex;
  align-items: center;
  gap: clamp(1rem, 2.4vw, 2rem);
}

.site-nav > a:not(.nav-login) {
  color: #52675a;
  font-size: 0.78rem;
  font-weight: 640;
  text-decoration: none;
  transition: color 150ms ease;
}

.site-nav > a:not(.nav-login):hover { color: var(--landing-green); }

.nav-login {
  display: inline-flex;
  min-height: 2.55rem;
  align-items: center;
  justify-content: center;
  padding: 0.55rem 1.15rem;
  border: 1px solid var(--landing-green);
  border-radius: 0.7rem;
  color: #fff;
  background: var(--landing-green);
  box-shadow: 0 0.35rem 0.85rem rgb(23 110 78 / 14%);
  font-size: 0.78rem;
  font-weight: 750;
  text-decoration: none;
  transition: background 150ms ease, transform 150ms ease;
}

.nav-login:hover { background: var(--landing-dark); transform: translateY(-1px); }
.menu-toggle { display: none; }

.hero-section {
  position: relative;
  min-height: 38rem;
  padding: clamp(4.2rem, 8vw, 7rem) 0 1.4rem;
  background: transparent;
}

.hero {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1.02fr) minmax(22rem, 0.98fr);
  align-items: center;
  gap: clamp(2.5rem, 6vw, 5rem);
}

.hero-copy { position: relative; z-index: 2; max-width: 49rem; padding-block: 1.2rem; }

.eyebrow,
.section-kicker {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin: 0;
  color: var(--landing-green);
  font-size: 0.69rem;
  font-weight: 820;
  letter-spacing: 0.13em;
  text-transform: uppercase;
}

.eyebrow { width: fit-content; padding: 0.55rem 0.75rem; border: 1px solid #d7e8d9; border-radius: 999px; background: rgb(255 255 255 / 73%); letter-spacing: 0.08em; }
.eyebrow span { width: 0.45rem; aspect-ratio: 1; border-radius: 50%; background: #4d9b6d; box-shadow: 0 0 0 0.22rem rgb(77 155 109 / 13%); }

.hero h1 {
  max-width: 39rem;
  margin: 1.4rem 0 0;
  color: #123c2b;
  font-size: clamp(2.75rem, 5.2vw, 4.45rem);
  font-weight: 790;
  letter-spacing: -0.065em;
  line-height: 1.05;
}

.hero h1 span { display: block; color: #39815a; }
.hero-description { max-width: 38rem; margin: 1.35rem 0 0; color: #5d7164; font-size: 0.98rem; line-height: 1.85; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.7rem; }

.button {
  display: inline-flex;
  min-height: 3rem;
  align-items: center;
  justify-content: center;
  gap: 0.7rem;
  padding: 0.72rem 1.15rem;
  border: 1px solid transparent;
  border-radius: 0.75rem;
  font-size: 0.82rem;
  font-weight: 750;
  text-decoration: none;
  transition: transform 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
}

.button:hover { transform: translateY(-2px); }
.button svg { width: 1.05rem; height: 1.05rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.button--primary { color: #fff; background: #176e4e; box-shadow: 0 0.65rem 1.4rem rgb(23 110 78 / 19%); }
.button--primary:hover { background: #10432f; box-shadow: 0 0.85rem 1.6rem rgb(23 110 78 / 23%); }
.button--secondary { border-color: #b9cfbd; color: #1b6948; background: rgb(255 255 255 / 72%); }
.button--secondary:hover { background: #fff; }

.hero-meta { display: flex; align-items: center; gap: 0.75rem; margin-top: 2rem; }
.hero-meta__icon { display: grid; width: 2.35rem; aspect-ratio: 1; flex: 0 0 auto; place-items: center; border: 1px solid #d7e8da; border-radius: 0.75rem; color: #28764e; background: #fff; }
.hero-meta__icon svg { width: 1.25rem; height: 1.25rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.55; }
.hero-meta > span:last-child { display: grid; gap: 0.15rem; }
.hero-meta strong { color: #315742; font-size: 0.76rem; }
.hero-meta small { color: #758779; font-size: 0.69rem; }

.hero-visual { position: relative; min-width: 0; padding: 1rem 0.35rem 2.15rem 1.1rem; }
.hero-visual__halo { position: absolute; inset: 1rem 0 2.2rem 1.2rem; border-radius: 2rem; background: #dbeade; transform: rotate(3deg); }
.campus-card { position: relative; z-index: 1; overflow: hidden; margin: 0; border: 0.5rem solid rgb(255 255 255 / 88%); border-radius: 1.65rem; background: #fff; box-shadow: 0 1.5rem 3.5rem rgb(25 70 43 / 16%); }
.campus-card > img { display: block; width: 100%; aspect-ratio: 1.28; object-fit: cover; object-position: center 52%; }
.campus-card figcaption { display: flex; align-items: center; gap: 0.75rem; padding: 0.85rem 1rem 0.95rem; background: #fff; }
.campus-card__mark { display: grid; width: 2.45rem; aspect-ratio: 1; flex: 0 0 auto; place-items: center; border-radius: 0.75rem; color: #176e4e; background: #eff6ef; }
.campus-card__mark svg { width: 1.25rem; height: 1.25rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.5; }
.campus-card figcaption > span:last-child { display: grid; gap: 0.18rem; }
.campus-card figcaption strong { color: #214b35; font-size: 0.78rem; }
.campus-card figcaption small { color: #748479; font-size: 0.66rem; }
.hero-float-card { position: absolute; z-index: 2; right: -1.3rem; bottom: 0.45rem; display: flex; align-items: center; gap: 0.7rem; padding: 0.85rem 1rem; border: 1px solid rgb(220 232 222 / 80%); border-radius: 0.9rem; background: #fff; box-shadow: 0 0.8rem 2rem rgb(24 54 41 / 12%); }
.hero-float-card__icon { display: grid; width: 2.35rem; aspect-ratio: 1; flex: 0 0 auto; place-items: center; border-radius: 0.7rem; color: #176e4e; background: #eaf3eb; }
.hero-float-card__icon svg { width: 1.2rem; height: 1.2rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.5; }
.hero-float-card > span:last-child { display: grid; gap: 0.2rem; }
.hero-float-card strong { color: #214b35; font-size: 0.72rem; }
.hero-float-card small { color: #77877c; font-size: 0.6rem; }
.hero-decoration { position: absolute; z-index: 0; border: 1px solid rgb(23 110 78 / 18%); border-radius: 50%; }
.hero-decoration--one { top: -0.3rem; right: -1rem; width: 2.4rem; aspect-ratio: 1; }
.hero-decoration--two { right: 0.7rem; bottom: 2rem; width: 0.55rem; aspect-ratio: 1; border: 0; background: #78a984; }

.hero-bottom { display: flex; align-items: center; gap: 0.7rem; margin-top: 2.6rem; color: #799081; font-size: 0.58rem; font-weight: 760; letter-spacing: 0.16em; }
.hero-bottom i { width: 1.8rem; height: 1px; background: #b9cdbd; }

.about-section { padding: clamp(4.2rem, 8vw, 7rem) 0; background: rgb(255 255 255 / 58%); }
.about-grid { display: grid; grid-template-columns: minmax(0, 0.88fr) minmax(0, 1.12fr); align-items: center; gap: clamp(3rem, 8vw, 7rem); }
.about-art { position: relative; display: grid; min-height: 21rem; place-items: center; }
.about-art__card { position: relative; z-index: 1; width: min(100%, 25rem); padding: 1.25rem; border: 1px solid #e0ebe2; border-radius: 1.1rem; background: #fff; box-shadow: 0 1.25rem 3rem rgb(21 67 42 / 9%); transform: rotate(-2deg); }
.about-art__top { display: flex; gap: 0.28rem; padding-bottom: 1rem; border-bottom: 1px solid #edf2ed; }
.about-art__top span { width: 0.38rem; aspect-ratio: 1; border-radius: 50%; background: #c5d9c8; }
.about-art__top span:first-child { background: #4e9161; }
.about-art__heading { display: flex; align-items: center; gap: 0.7rem; margin-top: 1.15rem; }
.about-art__icon { display: grid; width: 2.4rem; aspect-ratio: 1; place-items: center; border-radius: 0.7rem; color: #176e4e; background: #eaf3eb; }
.about-art__icon svg { width: 1.25rem; height: 1.25rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.5; }
.about-art__heading > span:last-child { display: grid; gap: 0.2rem; }
.about-art__heading b { color: #214b35; font-size: 0.78rem; }
.about-art__heading small { color: #849187; font-size: 0.65rem; }
.about-art__line { width: 66%; height: 0.4rem; margin-top: 0.8rem; border-radius: 99px; background: #edf3ee; }
.about-art__line--wide { width: 92%; margin-top: 1.15rem; }
.about-art__status { display: flex; align-items: center; gap: 0.55rem; margin-top: 0.85rem; padding: 0.65rem 0.7rem; border: 1px solid #edf2ed; border-radius: 0.65rem; }
.about-art__status > span:first-child { color: #89a38e; font-size: 0.6rem; font-weight: 800; }
.about-art__status i { width: 0.4rem; aspect-ratio: 1; border-radius: 50%; background: #65a277; }
.about-art__status > span:nth-of-type(2) { color: #496454; font-size: 0.65rem; }
.about-art__status b { margin-left: auto; color: #39815a; font-size: 0.58rem; font-weight: 720; }
.about-art__orb { position: absolute; border-radius: 50%; background: #eff6ef; }
.about-art__orb--large { inset: 1.2rem 1.2rem auto auto; width: 8.5rem; aspect-ratio: 1; }
.about-art__orb--small { bottom: 1rem; left: 0; width: 2rem; aspect-ratio: 1; background: #dcebdd; }
.about-copy h2,
.section-heading h2,
.closing-card h2 { margin: 0.85rem 0 0; color: #173e2c; font-size: clamp(1.9rem, 3.2vw, 2.65rem); font-weight: 770; letter-spacing: -0.055em; line-height: 1.17; }
.about-copy > p:not(.section-kicker) { max-width: 39rem; margin: 1.1rem 0 0; color: #68796d; font-size: 0.9rem; line-height: 1.8; }
.text-link { display: inline-flex; align-items: center; gap: 0.55rem; margin-top: 1.35rem; color: #176e4e; font-size: 0.8rem; font-weight: 760; text-decoration: none; }
.text-link span { font-size: 1.05rem; transition: transform 150ms ease; }
.text-link:hover span { transform: translateX(0.2rem); }

.features-section { padding: clamp(4.2rem, 8vw, 6.5rem) 0; background: rgb(244 248 244 / 62%); }
.section-heading { max-width: 42rem; margin-bottom: 2rem; }
.section-heading h2 { margin-top: 0.75rem; }
.section-heading > p:last-child { margin: 0.75rem 0 0; color: #718075; font-size: 0.88rem; line-height: 1.7; }
.feature-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.15rem; }
.feature-card { padding: clamp(1.25rem, 3vw, 2rem); border: 1px solid #e1ebe2; border-radius: 1.1rem; background: #fff; box-shadow: 0 0.7rem 1.8rem rgb(21 67 42 / 4%); }
.feature-card__head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.feature-icon { display: grid; width: 2.8rem; aspect-ratio: 1; place-items: center; border-radius: 0.85rem; color: #176e4e; background: #eaf3eb; }
.feature-card--manager .feature-icon { color: #315f43; background: #eef4e9; }
.feature-icon svg { width: 1.45rem; height: 1.45rem; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.55; }
.feature-card__tag { padding: 0.45rem 0.65rem; border: 1px solid #dce9de; border-radius: 999px; color: #42704f; background: #f5f9f5; font-size: 0.62rem; font-weight: 760; }
.feature-card h3 { margin: 1.15rem 0 0; color: #1d4933; font-size: 1.2rem; font-weight: 740; letter-spacing: -0.035em; }
.feature-card > p { min-height: 3.1rem; margin: 0.55rem 0 1.1rem; color: #718075; font-size: 0.79rem; line-height: 1.65; }
.feature-card ul { display: grid; gap: 0.1rem; margin: 0; padding: 0; list-style: none; }
.feature-card li { display: flex; align-items: center; gap: 0.75rem; padding: 0.68rem 0; border-top: 1px solid #eff3ef; color: #455f4d; font-size: 0.75rem; font-weight: 610; }
.feature-card li span { color: #84a08a; font-size: 0.62rem; font-weight: 800; letter-spacing: 0.05em; }

.flow-section { padding: clamp(4.2rem, 8vw, 6.8rem) 0; background: rgb(255 255 255 / 58%); }
.section-heading--center { margin-inline: auto; text-align: center; }
.section-heading--center .section-kicker { justify-content: center; }
.flow-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem; }
.flow-card { padding: clamp(1.2rem, 2.8vw, 1.8rem); border: 1px solid #e1ebe2; border-radius: 1rem; background: #fff; }
.flow-card--kaprodi { background: linear-gradient(145deg, #fff 0%, #f8faf6 100%); }
.flow-card__title { display: flex; align-items: center; gap: 0.75rem; padding-bottom: 1.1rem; border-bottom: 1px solid #eaf0eb; }
.flow-role-icon { display: grid; width: 2.55rem; aspect-ratio: 1; place-items: center; border-radius: 0.8rem; color: #fff; background: #176e4e; font-size: 0.86rem; font-weight: 800; }
.flow-card--kaprodi .flow-role-icon { color: #24523a; background: #e4efe4; }
.flow-card__title div { display: grid; gap: 0.18rem; }
.flow-card__title small { color: #819184; font-size: 0.57rem; font-weight: 800; letter-spacing: 0.12em; }
.flow-card__title h3 { margin: 0; color: #214b35; font-size: 1rem; }
.flow-card ol { display: grid; gap: 0.25rem; margin: 1rem 0 0; padding: 0; list-style: none; }
.flow-card li { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.6rem 0; }
.flow-card li > span { display: grid; width: 1.45rem; aspect-ratio: 1; flex: 0 0 auto; place-items: center; border: 1px solid #d9e8dc; border-radius: 50%; color: #39815a; font-size: 0.62rem; font-weight: 800; }
.flow-card li div { display: grid; gap: 0.18rem; }
.flow-card li strong { color: #315742; font-size: 0.75rem; }
.flow-card li small { color: #7b897e; font-size: 0.67rem; line-height: 1.5; }

.closing-section { padding: 0 0 clamp(3rem, 6vw, 5rem); background: transparent; }
.closing-card { display: flex; align-items: center; justify-content: space-between; gap: 2rem; padding: clamp(1.6rem, 4vw, 2.7rem); border-radius: 1.15rem; background: linear-gradient(115deg, rgb(234 243 235 / 82%) 0%, rgb(244 248 242 / 82%) 100%); }
.closing-card h2 { max-width: 35rem; margin-top: 0.55rem; font-size: clamp(1.45rem, 2.8vw, 2rem); }
.button--light { flex: 0 0 auto; color: #fff; background: #176e4e; }
.button--light:hover { background: #10432f; }

.site-footer { color: rgb(255 255 255 / 74%); background: rgb(16 59 43 / 88%); }
.site-footer__inner { display: flex; min-height: 6.5rem; align-items: center; justify-content: space-between; gap: 1.5rem; padding-block: 1.1rem; }
.brand--footer { color: #fff; }
.brand--footer .brand__copy strong { color: #fff; }
.brand--footer .brand__copy small { color: rgb(255 255 255 / 66%); }
.site-footer__inner > p { margin: 0; font-size: 0.69rem; }
.site-footer__copyright { color: rgb(255 255 255 / 55%); font-size: 0.63rem; white-space: nowrap; }

@media (max-width: 980px) {
  .hero { grid-template-columns: minmax(0, 1fr) minmax(19rem, 0.9fr); gap: 2rem; }
  .hero h1 { font-size: clamp(2.6rem, 5vw, 3.8rem); }
  .hero-float-card { right: -0.5rem; }
  .site-nav { gap: 1rem; }
  .site-nav > a:not(.nav-login) { font-size: 0.72rem; }
}

@media (max-width: 760px) {
  .container { width: min(100% - 2.25rem, 40rem); }
  .site-header__inner { width: min(100% - 2.25rem, 40rem); min-height: 4.55rem; }
  .menu-toggle { display: grid; width: 2.55rem; height: 2.55rem; align-content: center; justify-items: center; gap: 0.28rem; border: 1px solid #dce8de; border-radius: 0.7rem; background: #fff; cursor: pointer; }
  .menu-toggle span { width: 1rem; height: 2px; border-radius: 2px; background: #176e4e; }
  .site-nav { position: absolute; top: calc(100% + 0.35rem); right: 1rem; left: 1rem; display: none; align-items: stretch; gap: 0; padding: 0.55rem; border: 1px solid #e1ebe2; border-radius: 0.9rem; background: #fff; box-shadow: 0 1rem 2rem rgb(21 67 42 / 12%); }
  .site-nav--open { display: grid; }
  .site-nav > a:not(.nav-login) { padding: 0.78rem 0.72rem; border-radius: 0.55rem; font-size: 0.82rem; }
  .site-nav > a:not(.nav-login):hover { background: #f3f8f3; }
  .nav-login { margin-top: 0.35rem; }
  .hero-section { min-height: 0; padding-top: 3.5rem; }
  .hero { grid-template-columns: minmax(0, 1fr); gap: 1rem; }
  .hero-copy { padding: 0; }
  .hero h1 { max-width: 38rem; margin-top: 1.1rem; font-size: clamp(2.75rem, 8vw, 3.7rem); }
  .hero-description { max-width: 42rem; font-size: 0.91rem; }
  .hero-visual { width: min(100%, 35rem); justify-self: center; margin-top: 0.7rem; padding-left: 0.55rem; }
  .hero-float-card { right: -0.2rem; }
  .hero-bottom { margin-top: 2rem; }
  .about-grid { grid-template-columns: minmax(0, 1fr); gap: 1.8rem; }
  .about-art { order: 2; min-height: 18rem; }
  .about-copy { order: 1; }
  .feature-grid, .flow-grid { grid-template-columns: minmax(0, 1fr); }
  .feature-card > p { min-height: 0; }
  .site-footer__inner { flex-wrap: wrap; }
  .site-footer__inner > p { order: 3; flex-basis: 100%; }
}

@media (max-width: 480px) {
  .container { width: min(100% - 1.5rem, 30rem); }
  .site-header__inner { width: min(100% - 1.5rem, 30rem); }
  .brand__logo-tile { width: 3.65rem; height: 3.65rem; flex-basis: 3.65rem; }
  .brand__copy strong { font-size: 0.86rem; }
  .brand__copy small { max-width: 12rem; font-size: 0.59rem; }
  .hero-section { padding-top: 2.8rem; }
  .hero h1 { font-size: clamp(2.45rem, 11vw, 3.15rem); }
  .hero-description { margin-top: 1rem; font-size: 0.86rem; line-height: 1.75; }
  .hero-actions { gap: 0.55rem; margin-top: 1.25rem; }
  .button { min-height: 2.8rem; padding-inline: 0.85rem; font-size: 0.75rem; }
  .hero-meta { margin-top: 1.35rem; }
  .hero-visual { margin-top: 0.5rem; padding-right: 0.2rem; padding-bottom: 2.5rem; }
  .campus-card { border-width: 0.35rem; border-radius: 1.15rem; }
  .campus-card > img { aspect-ratio: 1.08; }
  .campus-card figcaption { padding: 0.7rem; }
  .campus-card figcaption strong { font-size: 0.68rem; }
  .campus-card figcaption small { font-size: 0.56rem; }
  .hero-float-card { right: 0; bottom: 0.2rem; padding: 0.65rem 0.75rem; }
  .hero-bottom { gap: 0.45rem; font-size: 0.48rem; letter-spacing: 0.1em; }
  .hero-bottom i { width: 1rem; }
  .about-copy h2, .section-heading h2 { font-size: 1.8rem; }
  .feature-card { padding: 1.1rem; }
  .closing-card { align-items: flex-start; flex-direction: column; gap: 1.2rem; }
  .site-footer__inner { gap: 0.9rem; }
  .site-footer__copyright { white-space: normal; }
}

@media (prefers-reduced-motion: reduce) {
  .landing-page *, .landing-page *::before, .landing-page *::after { scroll-behavior: auto !important; transition-duration: 0.01ms !important; }
}
</style>
