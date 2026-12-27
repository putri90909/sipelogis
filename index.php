<?php $pageTitle='Ruang Aman untuk Bercerita'; require __DIR__.'/includes/header.php'; ?>
<main class="landing">
    <section class="hero psychcare-hero puspaga-hero">
        <div class="hero-copy">
            <span class="eyebrow">PUSPAGA KOTA BEKASI</span>
            <h1>Pusat Pembelajaran<br><em>Keluarga</em></h1>
            <p>Hadir membantu pemerintah memberdayakan keluarga, mengasuh, dan melindungi anak melalui layanan yang profesional dan berpusat pada kebutuhan keluarga.</p>
            <div class="trust"><span aria-hidden="true">♡</span> Informasi privat · Pendampingan profesional</div>
        </div>
        <div class="hero-art">
            <div class="partner-card">
                <span class="partner-label">LAYANAN DIGITAL TERINTEGRASI</span>
                <img src="<?=base_url('assets/images/puspaga-kota-bekasi.jpeg')?>" alt="Logo PUSPAGA Kota Bekasi — Pusat Pembelajaran Keluarga">
                <p>Didukung oleh <strong>PUSPAGA Kota Bekasi</strong></p>
            </div>
        </div>
    </section>
    <section class="care-highlights" aria-label="Keunggulan layanan">
        <article>
            <span class="highlight-icon">⌁</span>
            <div><strong>Layanan Profesional</strong><small>Didampingi tenaga konselor berpengalaman</small></div>
        </article>
        <article>
            <span class="highlight-icon">◇</span>
            <div><strong>Keluarga Berbasis Hak</strong><small>Perlindungan dan kepentingan terbaik anak</small></div>
        </article>
        <article>
            <span class="highlight-icon">✓</span>
            <div><strong>Privasi Dijaga</strong><small>Data dan percakapan ditangani secara aman</small></div>
        </article>
    </section>
    <section id="layanan" class="feature-section">
        <div class="section-heading">
            <span class="eyebrow">LAYANAN TERPADU PUSPAGA</span>
            <h2>Didampingi untuk keluarga yang lebih sehat</h2>
            <p>Kenali kebutuhan, temukan informasi, dan lanjutkan dukungan dalam satu tempat.</p>
        </div>
        <div class="feature-grid">
            <article class="feature-card">
                <div class="feature-icon">♡</div>
                <h3>Screening Psikologi</h3>
                <p>Refleksi awal kondisi emosional untuk membantu menentukan langkah berikutnya.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon lavender">☏</div>
                <h3>Ruang Curhat</h3>
                <p>Ajukan percakapan privat dengan psikolog atau konselor PUSPAGA.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon peach">✧</div>
                <h3>Edukasi Mental</h3>
                <p>Baca artikel dan praktik sederhana untuk mendukung kesehatan keluarga.</p>
            </article>
            <article class="feature-card">
                <div class="feature-icon mint">♧</div>
                <h3>Riwayat Pribadi</h3>
                <p>Akses hasil dan jadwal konsultasi dengan kontrol privasi yang jelas.</p>
            </article>
        </div>
    </section>
    <section class="care-journey">
        <div class="care-journey-copy">
            <span class="eyebrow">SATU LANGKAH TERLEBIH DAHULU</span>
            <h2>Mulai dari mengenali diri</h2>
            <p>PsychCare membantumu memahami kondisi dengan screening awal, lalu menyediakan jalur dukungan yang sesuai kebutuhanmu.</p>
            <a class="btn" href="<?=base_url(current_user()?'user/dashboard.php':'register.php')?>">Lanjut ke akun <span>→</span></a>
        </div>
        <ol class="journey-list">
            <li><span>01</span><div><strong>Buat akun dengan aman</strong><small>Gunakan data yang benar untuk layanan yang sesuai usia.</small></div></li>
            <li><span>02</span><div><strong>Ikuti screening awal</strong><small>Lihat hasil ringkas sebagai bahan refleksi, bukan diagnosis.</small></div></li>
            <li><span>03</span><div><strong>Temukan dukungan</strong><small>Gunakan edukasi atau ajukan sesi dengan konselor.</small></div></li>
        </ol>
    </section>
    <p class="disclaimer">PsychCare menyediakan informasi dan screening awal, bukan diagnosis atau layanan darurat. Jika berada dalam bahaya, segera hubungi layanan darurat setempat.</p>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
