<?php
require __DIR__ . '/config/app.php';

if (current_user()) {
    redirect_dashboard();
}

$pageTitle = 'Ruang Aman untuk Bercerita';
require __DIR__ . '/includes/header.php';
?>
<main class="landing">
    <section class="hero psychcare-hero puspaga-hero">
        <div class="hero-copy">
            <span class="eyebrow">PUSPAGA KOTA BEKASI · LAYANAN RESMI</span>
            <h1>Pusat Pembelajaran<br><em>Keluarga</em></h1>
            <p>Platform digital terpadu untuk skrining kondisi emosional, edukasi pengasuhan berbasis hak anak, dan ruang konsultasi privat bersama psikolog serta konselor PUSPAGA Kota Bekasi.</p>
            <div class="actions hero-actions">
                <a class="btn btn-hero-primary" href="<?=base_url(current_user()?'user/dashboard.php':'login.php')?>"><?= current_user() ? 'Buka Dashboard' : 'Mulai Konsultasi' ?> <span aria-hidden="true">→</span></a>
                <a class="btn btn-hero-glass" href="#instrumen">Kenali Instrumen</a>
                <a class="btn btn-hero-glass" href="/PUSPAGA/">Portal PUSPAGA ↗</a>
            </div>
            <div class="trust">
                <span class="trust-dot" aria-hidden="true"></span>
                Informasi privat · Pendampingan psikolog &amp; konselor berpengalaman
            </div>
        </div>
        <div class="hero-art">
            <div class="partner-card" data-tilt-card>
                <span class="partner-label">LAYANAN DIGITAL TERINTEGRASI</span>
                <img src="<?=base_url('assets/images/puspaga-kota-bekasi.jpeg')?>" alt="Logo PUSPAGA Kota Bekasi — Pusat Pembelajaran Keluarga">
                <p>Didukung oleh <strong>PUSPAGA Kota Bekasi</strong></p>
                <div class="partner-pills">
                    <span>DASS-21</span>
                    <span>SDQ</span>
                    <span>Privat</span>
                </div>
            </div>
        </div>
    </section>

    <section class="care-highlights" aria-label="Keunggulan layanan">
        <article>
            <span class="highlight-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            <div><strong>Layanan Profesional</strong><small>Didampingi tenaga psikolog dan konselor berpengalaman</small></div>
        </article>
        <article>
            <span class="highlight-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6v5.5c0 4.6 3.2 7.8 7.5 9.5 4.3-1.7 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg></span>
            <div><strong>Keluarga Berbasis Hak</strong><small>Berorientasi pada perlindungan dan kepentingan terbaik anak</small></div>
        </article>
        <article>
            <span class="highlight-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
            <div><strong>Privasi Dijaga</strong><small>Data skrining dan percakapan ditangani secara rahasia</small></div>
        </article>
    </section>

    <section class="metrics-strip" aria-label="Ringkasan kapabilitas layanan">
        <article class="metric-tile">
            <strong>2 Instrumen</strong>
            <span>DASS-21 &amp; SDQ terstandar sesuai kelompok usia</span>
        </article>
        <article class="metric-tile">
            <strong>100% Privat</strong>
            <span>Hasil skrining &amp; ruang curhat hanya diakses pihak berizin</span>
        </article>
        <article class="metric-tile">
            <strong>Terintegrasi</strong>
            <span>Terhubung dengan jadwal lanjutan &amp; Admin PUSPAGA</span>
        </article>
        <article class="metric-tile">
            <strong>Gratis</strong>
            <span>Layanan dukungan keluarga untuk masyarakat Kota Bekasi</span>
        </article>
    </section>

    <section id="layanan" class="feature-section">
        <div class="section-heading">
            <span class="eyebrow">LAYANAN TERPADU PUSPAGA</span>
            <h2>Didampingi untuk keluarga yang lebih sehat</h2>
            <p>Kenali kebutuhan, temukan informasi terpercaya, dan lanjutkan pendampingan dalam satu tempat.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card">
                <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div>
                <h3>Screening Psikologi</h3>
                <p>Refleksi awal kondisi emosional menggunakan instrumen terstandar untuk menentukan langkah berikutnya.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon lavender" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8Z"/></svg></div>
                <h3>Ruang Curhat</h3>
                <p>Ajukan sesi percakapan privat secara aman bersama psikolog atau konselor PUSPAGA.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon peach" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v14"/><path d="M3 18V5a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z"/></svg></div>
                <h3>Edukasi Mental</h3>
                <p>Baca artikel pengasuhan dan praktik sederhana untuk mendukung ketahanan keluarga.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon mint" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
                <h3>Riwayat &amp; Jadwal</h3>
                <p>Pantau hasil skrining dan jadwal konsultasi lanjutan dengan kontrol privasi yang jelas.</p>
            </article>
        </div>
    </section>

    <section id="instrumen" class="instrument-showcase">
        <div class="section-heading">
            <span class="eyebrow">INSTRUMEN TERSTANDAR</span>
            <h2>Skrining tepat sesuai rentang usia</h2>
            <p>Sistem secara otomatis menyesuaikan instrumen berdasarkan usia akun Anda untuk hasil refleksi yang relevan.</p>
        </div>
        <div class="instrument-tabs-wrap">
            <ul class="nav nav-pills instrument-nav" id="instrumentTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-dass21" data-bs-toggle="pill" data-bs-target="#pane-dass21" type="button" role="tab" aria-controls="pane-dass21" aria-selected="true">DASS-21 (Usia 18+ Tahun)</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-sdq" data-bs-toggle="pill" data-bs-target="#pane-sdq" type="button" role="tab" aria-controls="pane-sdq" aria-selected="false">SDQ (Usia 11–17 Tahun)</button>
                </li>
            </ul>
            <div class="tab-content instrument-tab-content" id="instrumentTabContent">
                <div class="tab-pane fade show active" id="pane-dass21" role="tabpanel" aria-labelledby="tab-dass21" tabindex="0">
                    <div class="instrument-detail-grid">
                        <div>
                            <span class="instrument-badge">Dewasa &amp; Dewasa Muda</span>
                            <h3>Depression, Anxiety and Stress Scales (DASS-21)</h3>
                            <p>Mengukur tingkat tekanan emosional dalam 7 hari terakhir pada tiga dimensi utama sehingga Anda dan konselor memiliki gambaran awal yang terstruktur.</p>
                            <div class="instrument-meta-row">
                                <span><strong>21</strong> Pertanyaan terstruktur</span>
                                <span><strong>± 3–5</strong> Menit pengisian</span>
                                <span><strong>3</strong> Dimensi evaluasi</span>
                            </div>
                        </div>
                        <div class="instrument-dimensions">
                            <div><strong>Depresi</strong><small>Suasana hati, motivasi, dan kepuasan hidup</small></div>
                            <div><strong>Kecemasan</strong><small>Ketegangan otonom, rasa khawatir, dan panik</small></div>
                            <div><strong>Stres</strong><small>Kesulitan rileks, mudah terpicu, dan kelelahan</small></div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pane-sdq" role="tabpanel" aria-labelledby="tab-sdq" tabindex="0">
                    <div class="instrument-detail-grid">
                        <div>
                            <span class="instrument-badge">Anak &amp; Remaja (11–17 Tahun)</span>
                            <h3>Strengths and Difficulties Questionnaire (SDQ)</h3>
                            <p>Instrumen skrining perilaku dan kekuatan sosial-emosional remaja. Untuk usia 11–12 tahun, pengisian didampingi orang tua atau wali.</p>
                            <div class="instrument-meta-row">
                                <span><strong>25</strong> Pernyataan ringkas</span>
                                <span><strong>± 4–6</strong> Menit pengisian</span>
                                <span><strong>5</strong> Aspek perkembangan</span>
                            </div>
                        </div>
                        <div class="instrument-dimensions">
                            <div><strong>Gejala Emosional &amp; Perilaku</strong><small>Pemetaan tantangan emosi dan pengendalian diri</small></div>
                            <div><strong>Hiperaktivitas &amp; Relasi Sebaya</strong><small>Fokus perhatian serta interaksi sosial di lingkungan</small></div>
                            <div><strong>Perilaku Prososial</strong><small>Mengukur empati, kepedulian, dan kekuatan positif</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="alur" class="care-journey">
        <div class="care-journey-copy">
            <span class="eyebrow">ALUR LAYANAN</span>
            <h2>Mulai dari mengenali diri</h2>
            <p>PsychCare membantumu memahami kondisi melalui skrining awal, lalu menyediakan jalur pendampingan yang sesuai kebutuhan keluarga.</p>
            <a class="btn" href="<?=base_url(current_user()?'user/dashboard.php':'register.php')?>"><?= current_user() ? 'Lanjut ke Dashboard' : 'Daftar Akun Sekarang' ?> <span aria-hidden="true">→</span></a>
        </div>
        <ol class="journey-list">
            <li><span>01</span><div><strong>Buat akun dengan aman</strong><small>Lengkapi data diri untuk akses layanan yang sesuai kelompok usia.</small></div></li>
            <li><span>02</span><div><strong>Ikuti screening awal</strong><small>Lihat ringkasan hasil sebagai bahan refleksi, bukan diagnosis medis.</small></div></li>
            <li><span>03</span><div><strong>Dapatkan pendampingan</strong><small>Akses materi edukasi atau ajukan sesi konsultasi dengan konselor.</small></div></li>
        </ol>
    </section>

    <section id="faq" class="landing-faq" aria-labelledby="landing-faq-title">
        <div class="section-heading">
            <span class="eyebrow">PERTANYAAN UMUM</span>
            <h2 id="landing-faq-title">Informasi sebelum memulai</h2>
            <p>Jawaban singkat seputar privasi, alur skrining, dan sesi pendampingan konselor.</p>
        </div>
        <div class="accordion landing-accordion" id="psychcareFaq">
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1" aria-expanded="true" aria-controls="faq1">
                        Apakah hasil skrining dan curhat saya dijaga kerahasiaannya?
                    </button>
                </h3>
                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#psychcareFaq">
                    <div class="accordion-body">Ya. Hasil skrining hanya dapat dilihat oleh Anda. Konselor hanya dapat melihat riwayat skrining apabila Anda secara sadar menyetujui izin privasi saat mengajukan sesi ruang curhat.</div>
                </div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2" aria-expanded="false" aria-controls="faq2">
                        Apakah hasil skrining merupakan diagnosis medis?
                    </button>
                </h3>
                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#psychcareFaq">
                    <div class="accordion-body">Bukan. Skrining DASS-21 dan SDQ berfungsi sebagai refleksi awal untuk memetakan kondisi emosional dan menentukan perlu tidaknya konsultasi lanjutan bersama psikolog/konselor.</div>
                </div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3" aria-expanded="false" aria-controls="faq3">
                        Bagaimana cara menjadwalkan konsultasi lanjutan?
                    </button>
                </h3>
                <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#psychcareFaq">
                    <div class="accordion-body">Setelah masuk ke dashboard, Anda dapat membuka menu Ruang Curhat untuk memilih konselor atau menghubungi Admin PUSPAGA via WhatsApp. Konselor dapat menetapkan jadwal sesi lanjutan (online maupun tatap muka) langsung di menu Jadwal Konsultasi Saya.</div>
                </div>
            </div>
        </div>
    </section>

    <p class="disclaimer">PsychCare menyediakan informasi edukasi dan skrining awal, bukan diagnosis medis atau layanan darurat. Jika berada dalam kondisi darurat, segera hubungi layanan darurat setempat.</p>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
