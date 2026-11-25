<div class="page-stack account-page">

<style>
.profile-settings-grid{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(275px,.9fr);gap:18px;align-items:start}
.profile-settings-main,.profile-settings-side{display:grid;gap:18px;min-width:0}
.profile-edit-card,.profile-portfolio-preview{padding:22px}
.profile-section-title{display:flex;align-items:center;gap:12px}
.profile-section-title h2{margin:0 0 4px;font-size:17px}
.profile-section-title p{margin:0;font-size:12px}
.profile-icon-box{width:38px;height:38px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;background:#102b45;color:#fff;font-size:20px;flex-shrink:0}
.profile-icon-teal{background:#d8fbf4;color:#007d71}
.profile-edit-form{margin-top:18px}
.profile-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 14px}
.profile-field{display:flex;flex-direction:column;gap:7px;font-size:12px;font-weight:650;color:#10253b;min-width:0}
.profile-field>span b{color:#d94848}
.profile-field input,.profile-field textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#152b43;padding:11px 12px;font:400 13px/1.45 inherit;outline:none;min-height:42px}
.profile-field textarea{resize:vertical;min-height:104px}
.profile-field input:focus,.profile-field textarea:focus{border-color:#0b897f;box-shadow:0 0 0 3px rgba(13,148,136,.10)}
.profile-field input[readonly]{background:#eef3ff;color:#516174;border-color:#e1e8f4}
.profile-field small{font-size:10px;color:#738195;font-weight:400}
.profile-field-full{grid-column:1/-1}
.profile-field .field-status{color:#087e75}
.profile-error{font-size:11px;color:#c62828;font-style:normal;font-weight:500}
.profile-form-actions{display:flex;justify-content:space-between;gap:14px;align-items:center;border-top:1px solid #e8edf5;margin-top:22px;padding-top:18px}
.portfolio-preview-placeholder{background:#f2f6ff;border-radius:12px;padding:18px;margin-top:14px}
.portfolio-preview-placeholder p{font-size:12px;max-width:640px}
.profile-settings-side .personal-card{padding:20px}
.profile-settings-side .profile-data{display:grid;gap:11px}
.profile-settings-side .profile-data>div{display:flex;justify-content:space-between;gap:12px}
.profile-settings-side .profile-data dt{font-size:11px;color:#64748b}
.profile-settings-side .profile-data dd{font-size:11px;font-weight:650;text-align:right;margin:0;color:#122a43;overflow-wrap:anywhere;max-width:62%}
@media(max-width:1100px){.profile-settings-grid{grid-template-columns:1fr}.profile-settings-side{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.profile-form-grid{grid-template-columns:1fr}.profile-field-full{grid-column:auto}.profile-form-actions{align-items:stretch;flex-direction:column}.profile-form-actions .button-group{display:flex;flex-wrap:wrap}.profile-settings-side{grid-template-columns:1fr}}

.account-feature-toolbar{display:flex;justify-content:space-between;gap:14px;align-items:center;margin-bottom:16px;flex-wrap:wrap}
.account-feature-stats{display:flex;gap:8px;flex-wrap:wrap}
.account-feature-stat{background:#eef3ff;border-radius:9px;padding:9px 12px;font-size:11px;color:#334155}
.account-feature-stat strong{display:block;font-size:17px;color:#102b45}
.feature-form-card{padding:22px;margin-bottom:18px}
.feature-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.feature-field{display:flex;flex-direction:column;gap:7px;font-size:12px;font-weight:650;color:#10253b;min-width:0}
.feature-field input,.feature-field select,.feature-field textarea{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#152b43;padding:11px 12px;font:inherit;font-weight:400;min-height:42px}
.feature-field textarea{min-height:110px;resize:vertical}
.feature-field small{font-size:10px;color:#738195;font-weight:400}
.feature-field-full{grid-column:1/-1}
.feature-field-error{color:#c62828;font-size:11px;font-style:normal;font-weight:500}
.feature-wizard-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:17px 0 20px}
.feature-wizard-step{background:#eef3ff;border-radius:8px;padding:10px;font-size:11px;color:#63738a;text-align:center}
.feature-wizard-step.active{background:#d8fbf4;color:#006e66;font-weight:750;box-shadow:inset 0 0 0 1px #0b897f}
.feature-upload-box{background:#f2f6ff;border:1px dashed #aabbd1;border-radius:12px;padding:18px;text-align:center}
.feature-upload-box input{max-width:100%;margin-top:8px}
.feature-card-list{display:grid;gap:13px}
.feature-record-card{padding:17px;border:1px solid #e5ebf4;border-radius:12px;background:#fff}
.feature-record-card h3{margin:7px 0 5px;font-size:15px;color:#10253b}
.feature-record-card p{font-size:12px;color:#64748b;margin:5px 0}
.feature-record-meta{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.feature-record-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.feature-info-box{background:#eef3ff;border-radius:10px;padding:13px;color:#334155;font-size:12px}
.feature-form-footer{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;border-top:1px solid #e8edf5;margin-top:18px;padding-top:16px}
.feature-empty-state{background:#f5f8ff;border-radius:12px;padding:28px;text-align:center;color:#64748b}
.feature-empty-state h3{color:#102b45;margin:0 0 7px}
.feature-ticket-code{font-weight:800;color:#102b45;letter-spacing:.3px}
.feature-status-open{background:#fff1d6;color:#985900}.feature-status-progress{background:#e1ebff;color:#2457a6}.feature-status-done{background:#d8fbf4;color:#007d71}
@media(max-width:760px){.feature-form-grid{grid-template-columns:1fr}.feature-field-full{grid-column:auto}.feature-wizard-steps{grid-template-columns:repeat(2,minmax(0,1fr))}.feature-form-footer{flex-direction:column}}

</style>

    <div class="account-heading-row"><div><span class="eyebrow">◈ Portal Mahasiswa Vokasi • <b>Menu &amp; Manajemen Akun</b></span><h1 class="page-title">Menu &amp; Akun Mahasiswa</h1><p class="muted">Kelola pesanan jasa freelance MBKM, informasi profil akademik SiAkad, m-banking pencairan escrow, portofolio, dan pelaporan kendala.</p></div><div class="escrow-summary"><span class="wallet-large"><x-polar-icon name="wallet"/></span><span><small>SALDO ESCROW AMAN</small><strong>Rp 3.100.000</strong><em>♙ Dilindungi Sistem Escrow BNI POLINELA</em></span></div></div>
    <nav class="account-tabs">
        <button class="{{ $activeTab === 'orders' ? 'active' : '' }}" wire:click="setTab('orders')">▣ Pesanan &amp; Transaksi <b class="tab-alert">1 Perlu Tindakan</b></button>
        <button class="{{ $activeTab === 'profile' ? 'active' : '' }}" wire:click="setTab('profile')">♙ Profil &amp; Pengaturan Akun</button>
        <button class="{{ $activeTab === 'portfolio' ? 'active' : '' }}" wire:click="setTab('portfolio')">♧ Portofolio Saya <b class="pill pill-teal">{{ $publishedPortfolioCount }} Terbit</b></button>
        <button class="{{ $activeTab === 'help' ? 'active' : '' }}" wire:click="setTab('help')">◉ Pusat Layanan</button>
    </nav>
    @if($notice)<div class="notice-banner">{{ $notice }} <button wire:click="$set('notice','')">×</button></div>@endif

    @if($activeTab === 'orders')
    <div class="account-columns">
        <div class="account-main-column">
            <section class="panel-card offer-panel"><div class="section-heading"><div><h2>▣ Daftar Penawaran Masuk (Tawaran Klien)</h2><p class="muted">Tinjau tawaran kontrak industri sebelum batas waktu kadaluarsa</p></div><span class="pill pill-teal">1 Tawaran Baru</span></div><article class="offer-card"><div class="between"><div><strong>PT Digital Agrotech</strong> <span class="dark-badge">◉ Mitra Terverifikasi</span><small>Pertanian Presisi &amp; Smart Farming Lampung</small></div><div class="offer-price"><small>Nilai Kontrak</small><strong>Rp 2.500.000</strong></div></div><h3>Pembuatan Dashboard IoT Monitoring Pupuk</h3><p>Integrasi telemetri sensor NPK tanah berbasis MQTT dengan visualisasi grafik responsif Vue.js.</p><div class="between muted small-text"><span>◷ Tenggat: 15 Nov 2024</span><span>♧ Potensi Konversi: 4 SKS Capstone TRPL</span></div><div class="offer-actions"><button class="button button-soft" wire:click="showNotice('Detail penawaran akan dihubungkan ke data tawaran klien.')">Detail Penawaran</button><button class="button button-danger" wire:click="showNotice('Penolakan penawaran akan diproses melalui backend.')">✕ Tolak</button><button class="button button-primary" wire:click="showNotice('Penerimaan penawaran akan membuat atau memperbarui pesanan sesuai SKPL.')">✓ Terima Tawaran</button></div></article></section>

            <section class="panel-card order-list-panel"><div class="section-heading"><div><h2>Pesanan Saya &amp; Status Proyek</h2><p class="muted">Lacak kemajuan pengerjaan, revisi klien, dan validasi dosen pembimbing</p></div><small class="muted">Total: 14 Proyek Aktif &amp; Riwayat</small></div><div class="order-status-chips"><span class="selected">Semua (4)</span><span>Proses Pengerjaan (1)</span><span>Perlu Revisi (1)</span><span>Perlu Pembayaran (1)</span><span>Selesai</span></div>
                <article class="order-row"><div class="between"><strong>◉ Redesain UI/UX Wisata Pahawang</strong><span class="pill pill-blue">● Proses Pengerjaan</span></div><p>Klien: Dinas Pariwisata &amp; Ekonomi Kreatif Pesawaran</p><div class="progress-box"><div class="between"><small>Tahap 2 dari 3 (Prototype Interaktif)</small><b>Rp 600.000 / Total Rp 1.500.000</b></div><div class="progress-track"><span style="width:67%"></span></div></div><div class="between small-text muted"><span>Dosen Pembimbing: Dr. Eng. Ir. Bambang S., M.T.</span><span>Deadline: 28 Nov 2024</span></div><div class="order-actions"><small>ID: PRJ-PHW-202410</small><button class="button button-soft button-small" wire:click="showNotice('Preview berkas proyek belum dihubungkan.')">Lihat Berkas Figma</button><button class="button button-primary button-small" wire:click="showNotice('Form pengiriman draft revisi akan dibuat pada tahap berikutnya.')">Kirim Draft Revisi</button></div></article>
                <article class="order-row order-row-revision"><div class="between"><strong>◈ Modul REST API Presensi Mahasiswa</strong><span class="pill pill-orange">Perlu Revisi</span></div><p>Klien: Biro IT Kemahasiswaan Polinela</p><div class="feedback-note">Catatan Peninjauan Tim Klien: “Waktu kedaluwarsa JWT Token presensi mohon disesuaikan menjadi 15 menit dengan mekanisme Refresh Token rotasi ganda.”</div><div class="between"><strong>Nilai: Rp 2.200.000</strong><div class="button-group"><button class="button button-soft button-small" wire:click="showNotice('Riwayat log error akan dihubungkan ke backend.')">Riwayat Log Error</button><button class="button button-primary button-small" wire:click="showNotice('Form perbaikan dan unggah ulang akan dibuat berikutnya.')">Perbaiki &amp; Unggah Ulang</button></div></div></article>
                <article class="order-row payment-row"><div class="between"><strong>▣ Pembelian Lisensi Plugin &amp; Biaya Escrow Verifikasi Kampus</strong><span class="pill pill-orange">Menunggu Pembayaran</span></div><p>Sertifikasi modul pengerjaan proyek TRPL untuk validasi konversi SKS resmi Polinela.</p><div class="between"><small>Didukung Midtrans Snap Gateway: GoPay, QRIS, BCA VA, BNI VA, Mandiri</small><strong>Rp 150.000</strong></div><button class="button button-primary button-small" wire:click="showNotice('Tombol pembayaran akan diintegrasikan dengan Midtrans setelah skema transaksi disepakati.')">Bayar via Midtrans</button></article>
            </section>

            <section class="panel-card transaction-panel"><div class="section-heading"><h2>Riwayat Transaksi Keuangan</h2><button class="button button-soft button-small" wire:click="showNotice('Ekspor PDF akan diaktifkan pada tahap laporan.')">⇩ Unduh Semua Rekap (PDF)</button></div><div class="table-scroll"><table class="transaction-table"><thead><tr><th>WAKTU</th><th>DETAIL TRANSAKSI</th><th>NOMINAL</th><th>STATUS</th><th>AKSI</th></tr></thead><tbody><tr><td>24 Okt 2024<br><small>14:32 WIB</small></td><td><strong>Pencairan Escrow Milestone Pahawang</strong><small>Bank BNI • Ref TRX-990142</small></td><td class="positive">+Rp 500.000</td><td><span class="pill pill-teal">✓ Sukses Transfer BNI</span></td><td>⇩</td></tr><tr><td>18 Okt 2024<br><small>09:15 WIB</small></td><td><strong>Biaya Verifikasi BAAK MBKM Polinela</strong><small>Midtrans QRIS • Ref TRX-884019</small></td><td class="negative">-Rp 25.000</td><td><span class="pill pill-blue">Sukses Midtrans QRIS</span></td><td>⇩</td></tr></tbody></table></div></section>
            <section class="panel-card support-panel">
                <div class="section-heading">
                    <div>
                        <h2>Pusat Laporan &amp; Bantuan Advokasi</h2>
                        <p class="muted">Eskalasi masalah pencairan escrow, koordinasi dosen, atau konversi SKS Kampus</p>
                    </div>
                    <button type="button" class="button button-primary button-small" wire:click="openIssueForm">
                        + Buat Laporan Kendala MBKM / Transaksi
                    </button>
                </div>
                @if(count($issueReports))
                    @php($latestIssueReport = $issueReports[0])
                    <div class="support-ticket">
                        <span class="ticket-icon">▣</span>
                        <span>
                            <strong>{{ $latestIssueReport['ticket_code'] }}
                                <em>{{ $latestIssueReport['status'] === 'RESOLVED' ? 'Selesai Ditangani' : ($latestIssueReport['status'] === 'IN_PROGRESS' ? 'Sedang Ditangani' : 'Menunggu Penanganan') }}</em>
                            </strong>
                            <b>{{ $latestIssueReport['subject'] }}</b>
                            <small>{{ $latestIssueReport['category'] }} · Dikirim {{ \Illuminate\Support\Carbon::parse($latestIssueReport['submitted_at'])->format('d M Y H:i') }}</small>
                        </span>
                        <button type="button" class="button button-soft button-small" wire:click="setTab('help')">Detail Laporan</button>
                    </div>
                @else
                    <div class="support-ticket">
                        <span class="ticket-icon">▣</span>
                        <span>
                            <strong>Belum ada laporan aktif</strong>
                            <b>Laporkan kendala proyek, transaksi, atau administrasi MBKM</b>
                            <small>Laporan yang kamu kirim akan muncul di sini beserta nomor tiket dan status penanganannya.</small>
                        </span>
                        <button type="button" class="button button-soft button-small" wire:click="setTab('help')">Lihat Pusat Layanan</button>
                    </div>
                @endif
            </section>
        </div>

        <aside class="account-side-column">
            <section class="panel-card personal-card"><div class="between"><h2>♙ Informasi Pribadi</h2><span class="pill pill-teal">SIAKAD Aktif</span></div><div class="personal-identity"><span class="initial-avatar">{{ collect(explode(' ', trim($fullName)))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</span><span><strong>{{ $fullName ?: 'Mahasiswa' }}</strong><small>NPM: {{ $studentNumber ?: 'Belum tersedia' }}</small><b>{{ $programStudy ?: 'Mahasiswa POLAR' }}</b></span></div><dl class="profile-data"><div><dt>Institusi</dt><dd>{{ $institution ?: 'Belum tersedia' }}</dd></div><div><dt>Status Akademik</dt><dd>{{ $academicStatus ?: 'Belum tersedia' }}</dd></div><div><dt>Semester</dt><dd>{{ $semesterLabel ?: 'Belum tersedia' }}</dd></div><div><dt>Email Kampus</dt><dd>{{ $campusEmail ?: 'Belum tersedia' }}</dd></div><div><dt>No. WhatsApp</dt><dd>{{ $whatsappNumber ?: 'Belum diisi' }}</dd></div></dl><button class="button button-soft button-small button-wide" wire:click="setTab('profile')">↻ Sinkronisasi Ulang SiAkad Polinela</button></section>
            <section class="panel-card wallet-panel"><div class="between"><h2>♧ M-Banking &amp; E-Wallet</h2><span class="pill pill-teal">Escrow Ready</span></div><div class="wallet-tabs"><span class="active">Daftar Rekening</span><span>+ Tambah</span><span>Status Verifikasi</span></div><article class="bank-item"><div class="between"><strong>BNI <small>Rekening Escrow Utama</small></strong><span class="pill pill-teal">Utama</span></div><strong>138-xxxx-492</strong><small>a.n {{ $fullName ?: 'Mahasiswa' }} • Bank BNI KC Tanjung Karang</small><div class="between"><span class="pill pill-teal">Terverifikasi</span><button class="button button-soft button-small" wire:click="showNotice('Detail rekening akan dikelola melalui pengaturan akun.')">Detail</button></div></article><article class="bank-item"><div class="between"><strong>MANDIRI <small>Rekening Cadangan</small></strong><span class="pill pill-blue">Cadangan</span></div><strong>114-xxxx-883</strong><small>a.n {{ $fullName ?: 'Mahasiswa' }}</small></article><div class="wallet-provider"><span>GoPay <b class="pill pill-teal">Terhubung</b></span><span>ShopeePay <b class="pill pill-teal">Terhubung</b></span><span>DANA <b class="pill">Belum terhubung</b></span></div><button class="button button-soft button-small button-wide" wire:click="showNotice('Form tambah rekening atau e-wallet akan dibuat pada tahap berikutnya.')">+ Tambah Rekening / E-Wallet Baru</button></section>
            <section class="panel-card portfolio-mini"><div class="between"><h2>▣ Portofolio Terbit</h2><span class="pill pill-teal">{{ $publishedPortfolioCount }} Proyek Terbit</span></div><div class="score-card"><small>Portofolio Menunggu Kurasi</small><strong>{{ $pendingPortfolioCount }}</strong><b>Menunggu verifikasi dosen pembimbing</b></div><button class="button button-primary button-small button-wide" wire:click="setTab('portfolio')">+ Tambah Portofolio Baru</button><div class="button-group"><button class="button button-soft button-small" wire:click="setTab('portfolio')">Lihat Portofolio</button><button class="button button-soft button-small" wire:click="setTab('portfolio')">Edit Karya</button></div></section>
        </aside>
    </div>
    @elseif($activeTab === 'profile')
        <div class="profile-settings-grid">
            <div class="profile-settings-main">
                <section class="panel-card profile-edit-card">
                    <div class="section-heading">
                        <div class="profile-section-title"><span class="profile-icon-box">▧</span><div><h2>Edit Informasi &amp; Identitas Mahasiswa</h2><p class="muted">Kelola data kontak aktif untuk komunikasi proyek industri &amp; verifikasi kampus BAAK</p></div></div>
                    </div>

                    @if(!$profileReady)
                        <div class="notice-banner">Data mahasiswa belum ditemukan untuk akun yang sedang digunakan.</div>
                    @else
                        <form wire:submit="saveProfile" class="profile-edit-form">
                            <div class="profile-form-grid">
                                <label class="profile-field"><span>Nama Lengkap Mahasiswa <b>*</b></span><input type="text" wire:model.blur="fullName" maxlength="120" autocomplete="name"><small>Nama yang akan ditampilkan di profil POLAR.</small>@error('fullName')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>NPM &amp; Program Studi</span><input type="text" value="{{ trim($studentNumber.' • '.$programStudy, ' •') ?: 'Belum tersedia pada data akademik' }}" readonly><small>Diambil dari data mahasiswa dan tidak diedit melalui formulir ini.</small></label>
                                <label class="profile-field"><span>No. Handphone / WhatsApp Aktif <b>*</b></span><input type="text" wire:model.blur="whatsappNumber" maxlength="25" placeholder="Contoh: 0812-3456-7890" autocomplete="tel"><small class="field-status">ⓘ Nomor tersimpan; verifikasi OTP belum diaktifkan.</small>@error('whatsappNumber')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>Email Resmi Kampus</span><input type="email" value="{{ $campusEmail }}" readonly><small>Email identitas kampus; perubahan mengikuti mekanisme SSO/SIAKAD.</small></label>
                                <label class="profile-field"><span>Email Kontak Industri / Klien</span><input type="email" wire:model.blur="industryEmail" maxlength="191" placeholder="nama@email.com" autocomplete="email"><small>Dipakai sebagai kontak tambahan untuk komunikasi proyek.</small>@error('industryEmail')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field"><span>Domisili / Lokasi Saat Ini <b>*</b></span><input type="text" wire:model.blur="domicile" maxlength="180" placeholder="Contoh: Bandar Lampung, Lampung" autocomplete="address-level2"><small>Lokasi domisili untuk kebutuhan komunikasi dan pencarian mitra.</small>@error('domicile')<em class="profile-error">{{ $message }}</em>@enderror</label>
                                <label class="profile-field profile-field-full"><span>Bio Singkat &amp; Minat Industri</span><textarea wire:model.blur="bio" rows="4" maxlength="600" placeholder="Ceritakan kemampuan, pengalaman, bidang minat, dan kesiapan magang atau proyek freelance."></textarea><small>Maksimal 600 karakter.</small>@error('bio')<em class="profile-error">{{ $message }}</em>@enderror</label>
                            </div>
                            <div class="profile-form-actions"><span class="muted small-text">Perubahan kontak akan tersimpan pada profil POLAR setelah divalidasi.</span><div class="button-group"><button type="button" class="button button-soft" wire:click="refreshAcademicData">↻ Muat Ulang Data Akademik</button><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="saveProfile"><span wire:loading.remove wire:target="saveProfile">▣ Simpan Perubahan Profil</span><span wire:loading wire:target="saveProfile">Menyimpan...</span></button></div></div>
                        </form>
                    @endif
                </section>

                <section class="panel-card profile-portfolio-preview">
                    <div class="section-heading"><div class="profile-section-title"><span class="profile-icon-box profile-icon-teal">▧</span><div><h2>Pengaturan &amp; Kelola Portofolio Pribadi</h2><p class="muted">Kurasi proyek terbaik untuk ditampilkan kepada calon mitra industri dan dosen penguji</p></div></div><button class="button button-primary button-small" wire:click="setTab('portfolio')">+ Kelola Portofolio</button></div>
                    <div class="portfolio-preview-placeholder"><strong>Kelola karya dan proyek profesional</strong><p class="muted">Pada tahap berikutnya, daftar portofolio, status kurasi dosen, tautan GitHub/Figma, dan publikasi akan dihubungkan ke tabel portofolio.</p><button class="button button-soft button-small" wire:click="setTab('portfolio')">Buka Portofolio</button></div>
                </section>
            </div>

            <aside class="profile-settings-side">
                <section class="panel-card personal-card">
                    <div class="between"><h2>▧ Informasi Pribadi</h2><span class="pill pill-teal">Data POLAR</span></div>
                    <div class="personal-identity"><span class="initial-avatar">{{ collect(explode(' ', trim($fullName)))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('') ?: 'M' }}</span><span><strong>{{ $fullName ?: 'Nama belum diatur' }}</strong><small>NPM: {{ $studentNumber ?: 'Belum tersedia' }}</small><b>{{ $programStudy ?: 'Program studi belum tersedia' }}</b></span></div>
                    <dl class="profile-data"><div><dt>Institusi</dt><dd>{{ $institution }}</dd></div><div><dt>Status Akademik</dt><dd>{{ $academicStatus }}</dd></div><div><dt>Semester</dt><dd>{{ $semesterLabel ?: 'Belum tersedia' }}</dd></div><div><dt>Email Kampus</dt><dd>{{ $campusEmail ?: 'Belum tersedia' }}</dd></div><div><dt>No. WhatsApp</dt><dd>{{ $whatsappNumber ?: 'Belum diisi' }}</dd></div><div><dt>Domisili</dt><dd>{{ $domicile ?: 'Belum diisi' }}</dd></div>@if($advisorName)<div><dt>Dosen PA</dt><dd>{{ $advisorName }}</dd></div>@endif</dl>
                    <button class="button button-soft button-small button-wide" wire:click="refreshAcademicData">↻ Muat Ulang Data Akademik</button>
                </section>
                <section class="panel-card portfolio-mini"><div class="between"><h2>▧ Portofolio Terbit</h2><span class="pill pill-blue">Data menyusul</span></div><p class="muted small-text">Jumlah karya terbit dan skor kurasi akan ditampilkan setelah modul portofolio tersambung ke database.</p><button class="button button-primary button-small button-wide" wire:click="setTab('portfolio')">Buka Pengelolaan Portofolio</button></section>
            </aside>
        </div>
    @elseif($activeTab === 'portfolio')
        <section class="panel-card" style="padding:22px">
            <div class="section-heading">
                <div><h2>Pengelolaan Portofolio Pribadi</h2><p class="muted">Kelola karya MBKM, proyek mandiri, dan hasil kolaborasi industri untuk kurasi kampus.</p></div>
                @unless($portfolioFormOpen)
                    <button type="button" class="button button-primary" wire:click="openPortfolioForm">+ Tambah Portofolio Baru</button>
                @endunless
            </div>
            <div class="account-feature-toolbar">
                <div class="account-feature-stats">
                    <div class="account-feature-stat"><strong>{{ count($portfolios) }}</strong>Total Karya</div>
                    <div class="account-feature-stat"><strong>{{ $publishedPortfolioCount }}</strong>Terbit Publik</div>
                    <div class="account-feature-stat"><strong>{{ $pendingPortfolioCount }}</strong>Menunggu Kurasi</div>
                </div>
                <span class="muted small-text">Portofolio yang dikirim akan diperiksa dosen sebelum dipublikasikan.</span>
            </div>

            @if($portfolioFormOpen)
                <section class="panel-card feature-form-card">
                    <div class="section-heading"><div><h2>Tambah Proyek Portofolio Baru</h2><p class="muted">Lengkapi empat langkah berikut. Kamu dapat menyimpan draft sebelum dikirim ke kurasi.</p></div><button type="button" class="button button-soft button-small" wire:click="closePortfolioForm">Tutup</button></div>
                    <div class="feature-wizard-steps">
                        <div class="feature-wizard-step {{ $portfolioStep === 1 ? 'active' : '' }}">1. Informasi Utama</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 2 ? 'active' : '' }}">2. Kontribusi Karya</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 3 ? 'active' : '' }}">3. Berkas & Tautan</div>
                        <div class="feature-wizard-step {{ $portfolioStep === 4 ? 'active' : '' }}">4. Pratinjau & Kirim</div>
                    </div>

                    @if($portfolioStep === 1)
                        <div class="feature-form-grid">
                            <label class="feature-field feature-field-full">Judul / Nama Proyek Portfolio *<input type="text" wire:model="portfolioTitle" maxlength="80" placeholder="Contoh: Sistem Monitoring Presensi Berbasis GPS & QR Code"><small>Maksimal 80 karakter.</small>@error('portfolioTitle')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Kategori / Bidang Keahlian *
                                <select wire:model="portfolioCategory"><option>UI/UX &amp; Riset Desain</option><option>IoT &amp; Embedded System</option><option>Web Frontend / Fullstack</option><option>Backend &amp; API Architecture</option><option>AI &amp; Data Science</option><option>Mobile Development</option><option>Cybersecurity</option><option>Lainnya</option></select>
                                @error('portfolioCategory')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </label>
                            <div class="feature-field feature-field-full">Jenis Pelaksanaan Proyek *
                                <div class="feature-form-grid">
                                    @foreach(['Proyek Magang Industri MBKM','Proyek Kuliah / Capstone TRPL','Proyek Klien / Freelance Mandiri','Lomba / Gemastik / Hackathon'] as $execution)
                                        <label class="feature-info-box" style="display:flex;gap:8px;align-items:flex-start"><input type="radio" value="{{ $execution }}" wire:model="portfolioExecutionType"> <span>{{ $execution }}</span></label>
                                    @endforeach
                                </div>
                                @error('portfolioExecutionType')<em class="feature-field-error">{{ $message }}</em>@enderror
                            </div>
                            <label class="feature-field">Klien / Mitra / Mata Kuliah Terkait<input type="text" wire:model="portfolioClient" maxlength="180" placeholder="Nama perusahaan, klien, atau mata kuliah"></label>
                            <label class="feature-field">Tahun &amp; Semester Pengerjaan<input type="text" wire:model="portfolioPeriod" maxlength="100" placeholder="Contoh: Semester Ganjil 2026/2027"></label>
                        </div>
                    @elseif($portfolioStep === 2)
                        <div class="feature-form-grid">
                            <label class="feature-field feature-field-full">Ringkasan Singkat Proyek *<textarea wire:model="portfolioSummary" rows="5" maxlength="3000" placeholder="Jelaskan latar belakang, solusi, proses, dan dampak proyek."></textarea><small>Minimal 40 karakter, maksimal 3.000 karakter.</small>@error('portfolioSummary')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Peran &amp; Tanggung Jawab Utama *<textarea wire:model="portfolioResponsibilities" rows="4" maxlength="1500" placeholder="Jelaskan kontribusi dan tanggung jawab pribadi kamu."></textarea>@error('portfolioResponsibilities')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            <label class="feature-field feature-field-full">Tech Stack &amp; Tools yang Digunakan *<textarea wire:model="portfolioTechStack" rows="3" maxlength="800" placeholder="Contoh: Laravel, Livewire, MariaDB, Figma, Tailwind CSS"></textarea><small>Pisahkan dengan koma.</small>@error('portfolioTechStack')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                        </div>
                    @elseif($portfolioStep === 3)
                        <div class="feature-form-grid">
                            <label class="feature-field">Tautan Prototipe Interaktif / Figma<input type="url" wire:model="portfolioFigmaUrl" maxlength="255" placeholder="https://figma.com/..."></label>
                            @error('portfolioFigmaUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <label class="feature-field">Tautan Repository Code / GitHub<input type="url" wire:model="portfolioGithubUrl" maxlength="255" placeholder="https://github.com/username/repository"></label>
                            @error('portfolioGithubUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <label class="feature-field feature-field-full">Demo Langsung / URL Web Live (opsional)<input type="url" wire:model="portfolioDemoUrl" maxlength="255" placeholder="https://contoh-project.web.app"></label>
                            @error('portfolioDemoUrl')<em class="feature-field-error">{{ $message }}</em>@enderror
                            <div class="feature-field feature-field-full"><span>Upload Thumbnail / Mockup Utama {{ $portfolioFormOpen ? '(wajib untuk pengajuan kurasi)' : '' }}</span><div class="feature-upload-box"><strong>Tarik &amp; lepas berkas visual atau pilih file</strong><br><small>PNG, JPG, JPEG, WebP maksimal 5 MB.</small><input type="file" wire:model="portfolioThumbnail" accept="image/png,image/jpeg,image/webp">@if($portfolioThumbnail)<p>{{ $portfolioThumbnail->getClientOriginalName() }}</p>@endif</div>@error('portfolioThumbnail')<em class="feature-field-error">{{ $message }}</em>@enderror</div>
                            <label class="feature-field feature-field-full">Dokumen Laporan / Uji Usabilitas (opsional)<input type="file" wire:model="portfolioReport" accept="application/pdf"><small>PDF maksimal 10 MB.</small>@if($portfolioReport)<small>{{ $portfolioReport->getClientOriginalName() }}</small>@endif</label>
                            @error('portfolioReport')<em class="feature-field-error">{{ $message }}</em>@enderror
                        </div>
                    @else
                        <div class="feature-info-box"><strong>Periksa kembali sebelum dikirim</strong><p><b>Judul:</b> {{ $portfolioTitle }}</p><p><b>Kategori:</b> {{ $portfolioCategory }}</p><p><b>Jenis:</b> {{ $portfolioExecutionType }}</p><p><b>Klien:</b> {{ $portfolioClient ?: '—' }}</p><p><b>Ringkasan:</b> {{ $portfolioSummary }}</p><p><b>Peran:</b> {{ $portfolioResponsibilities }}</p><p><b>Tools:</b> {{ $portfolioTechStack }}</p><p><b>GitHub:</b> {{ $portfolioGithubUrl ?: '—' }}</p><p><b>Figma:</b> {{ $portfolioFigmaUrl ?: '—' }}</p><p><b>Thumbnail:</b> {{ $portfolioThumbnail?->getClientOriginalName() ?: 'Belum dipilih' }}</p></div>
                        <p class="muted small-text" style="margin-top:12px">Saat dikirim, status menjadi Menunggu Kurasi. Karya tidak otomatis menjadi publik atau terverifikasi.</p>
                    @endif

                    <div class="feature-form-footer">
                        <div class="button-group">
                            <button type="button" class="button button-soft" wire:click="savePortfolioDraft" wire:loading.attr="disabled" wire:target="savePortfolioDraft">Simpan Draft</button>
                            @if($portfolioStep > 1)<button type="button" class="button button-soft" wire:click="previousPortfolioStep">← Kembali</button>@endif
                        </div>
                        <div class="button-group">
                            @if($portfolioStep < 4)
                                <button type="button" class="button button-primary" wire:click="nextPortfolioStep" wire:loading.attr="disabled" wire:target="nextPortfolioStep">Lanjut →</button>
                            @else
                                <button type="button" class="button button-primary" wire:click="submitPortfolio" wire:loading.attr="disabled" wire:target="submitPortfolio"><span wire:loading.remove wire:target="submitPortfolio">Kirim &amp; Publikasikan untuk Kurasi</span><span wire:loading wire:target="submitPortfolio">Mengirim...</span></button>
                            @endif
                        </div>
                    </div>
                </section>
            @else
                @if(count($portfolios) > 0)
                    <div class="feature-card-list">
                        @foreach($portfolios as $portfolio)
                            <article class="feature-record-card">
                                <div class="between"><div class="feature-record-meta"><span class="pill pill-blue">{{ $portfolio['category'] }}</span><span class="pill {{ $portfolio['publication_status'] === 'PUBLISHED' ? 'pill-teal' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'pill-orange' : 'pill-blue') }}">{{ $portfolio['publication_status'] === 'PUBLISHED' ? 'Publik (Terbit)' : ($portfolio['publication_status'] === 'PENDING_REVIEW' ? 'Menunggu Kurasi' : ($portfolio['publication_status'] === 'REVISION_REQUESTED' ? 'Perlu Revisi' : 'Draft')) }}</span></div><small class="muted">{{ \Illuminate\Support\Carbon::parse($portfolio['created_at'])->format('d M Y') }}</small></div>
                                <h3>{{ $portfolio['title'] }}</h3>
                                <p>{{ $portfolio['client_name'] ?: $portfolio['execution_type'] }} • {{ $portfolio['period_label'] ?: 'Periode tidak diisi' }}</p>
                                <p>{{ \Illuminate\Support\Str::limit($portfolio['summary'], 220) }}</p>
                                <div class="feature-record-meta"><small>GitHub: {{ $portfolio['github_url'] ? 'Tersedia' : 'Belum ada' }}</small><small>Figma: {{ $portfolio['figma_url'] ? 'Tersedia' : 'Belum ada' }}</small></div>
                                <div class="feature-record-actions">
                                    @if($portfolio['github_url'])<a class="button button-soft button-small" href="{{ $portfolio['github_url'] }}" target="_blank" rel="noopener">Repository ↗</a>@endif
                                    @if($portfolio['figma_url'])<a class="button button-soft button-small" href="{{ $portfolio['figma_url'] }}" target="_blank" rel="noopener">Figma ↗</a>@endif
                                    @if($portfolio['demo_url'])<a class="button button-soft button-small" href="{{ $portfolio['demo_url'] }}" target="_blank" rel="noopener">Demo ↗</a>@endif
                                    @if($portfolio['thumbnail_path'])<button type="button" class="button button-soft button-small" wire:click="downloadPortfolioAsset({{ $portfolio['id_portfolio'] }}, 'thumbnail')">Unduh Thumbnail</button>@endif
                                    @if($portfolio['report_path'])<button type="button" class="button button-soft button-small" wire:click="downloadPortfolioAsset({{ $portfolio['id_portfolio'] }}, 'report')">Unduh Laporan</button>@endif
                                    @if($portfolio['publication_status'] === 'DRAFT')
                                        <button type="button" class="button button-soft button-small" wire:click="editPortfolioDraft({{ $portfolio['id_portfolio'] }})">Lanjutkan Draft</button>
                                        <button type="button" class="button button-danger button-small" wire:click="deletePortfolioDraft({{ $portfolio['id_portfolio'] }})" wire:confirm="Hapus draft portofolio ini?">Hapus Draft</button>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="feature-empty-state"><h3>Belum ada portofolio</h3><p>Tambahkan karya terbaikmu agar dapat dikurasi dosen pembimbing dan ditampilkan kepada mitra industri.</p><button class="button button-primary" wire:click="openPortfolioForm">+ Tambah Portofolio Pertama</button></div>
                @endif
            @endif
        </section>
    @else
        <div class="account-columns">
            <div class="account-main-column">
                <section class="panel-card" style="padding:22px">
                    <div class="section-heading"><div><h2>Pusat Laporan &amp; Bantuan Advokasi</h2><p class="muted">Laporkan kendala pencairan escrow, koordinasi dosen, konversi SKS, atau penggunaan POLAR.</p></div><button type="button" class="button button-primary" wire:click="openIssueForm">+ Buat Laporan Kendala</button></div>
                    @if($issueFormOpen)
                        <form wire:submit="submitIssueReport" class="feature-form-card">
                            <h3>Buat Laporan Kendala Baru</h3>
                            <div class="feature-form-grid">
                                <label class="feature-field">Kategori Kendala *
                                    <select wire:model="issueCategory"><option>Escrow &amp; Honor BNI</option><option>Konversi SKS SIAKAD</option><option>Scope Creep Mitra</option><option>Teknis / Akun POLAR</option><option>Lainnya</option></select>
                                    @error('issueCategory')<em class="feature-field-error">{{ $message }}</em>@enderror
                                </label>
                                <label class="feature-field">Proyek / Pesanan Terkait (opsional)
                                    <select wire:model="issueOrderId"><option value="">Tidak terkait pesanan tertentu</option>@foreach($studentOrders as $order)<option value="{{ $order['id_order'] }}">#{{ $order['id_order'] }} — {{ $order['title'] }}</option>@endforeach</select>
                                    @error('issueOrderId')<em class="feature-field-error">{{ $message }}</em>@enderror
                                </label>
                                <label class="feature-field feature-field-full">Ringkasan Kendala / Subjek Tiket *<input type="text" wire:model="issueSubject" maxlength="180" placeholder="Contoh: Saldo escrow belum diperbarui setelah milestone disetujui">@error('issueSubject')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                                <label class="feature-field feature-field-full">Kronologi &amp; Rincian Masalah *<textarea wire:model="issueChronology" rows="6" maxlength="5000" placeholder="Tuliskan kronologi secara runtut: waktu kejadian, kendala yang dihadapi, langkah yang telah dilakukan, dan dampak terhadap penyelesaian MBKM."></textarea><small>Minimal 30 karakter, maksimal 5.000 karakter.</small>@error('issueChronology')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                                <label class="feature-field feature-field-full">Lampiran Dokumen / Bukti (opsional)<input type="file" wire:model="issueAttachment" accept="application/pdf,image/png,image/jpeg,.doc,.docx"><small>PDF, PNG, JPG, DOC, DOCX maksimal 10 MB.</small>@if($issueAttachment)<small>Dipilih: {{ $issueAttachment->getClientOriginalName() }}</small>@endif @error('issueAttachment')<em class="feature-field-error">{{ $message }}</em>@enderror</label>
                            </div>
                            <div class="feature-form-footer"><button type="button" class="button button-soft" wire:click="closeIssueForm">Batal</button><button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="submitIssueReport"><span wire:loading.remove wire:target="submitIssueReport">Kirim Laporan Advokasi</span><span wire:loading wire:target="submitIssueReport">Mengirim...</span></button></div>
                        </form>
                    @endif
                </section>
                <section class="panel-card" style="padding:22px">
                    <div class="section-heading"><div><h2>Riwayat Tiket Laporan</h2><p class="muted">Pantau status penanganan laporan yang kamu kirim.</p></div><span class="pill pill-blue">{{ count($issueReports) }} Tiket</span></div>
                    @if(count($issueReports))
                        <div class="feature-card-list">
                            @foreach($issueReports as $report)
                                <article class="feature-record-card">
                                    <div class="between"><span class="feature-ticket-code">{{ $report['ticket_code'] }}</span><span class="pill {{ $report['status'] === 'RESOLVED' ? 'pill-teal' : ($report['status'] === 'IN_PROGRESS' ? 'pill-blue' : 'pill-orange') }}">{{ $report['status'] === 'RESOLVED' ? 'Selesai Ditangani' : ($report['status'] === 'IN_PROGRESS' ? 'Dalam Proses' : 'Menunggu Penanganan') }}</span></div>
                                    <h3>{{ $report['subject'] }}</h3><p>{{ $report['category'] }} • {{ \Illuminate\Support\Carbon::parse($report['submitted_at'])->format('d M Y H:i') }}</p><p>{{ \Illuminate\Support\Str::limit($report['chronology'], 300) }}</p>
                                    @if($report['attachment_path'])<button type="button" class="button button-soft button-small" wire:click="downloadIssueAttachment({{ $report['id_report'] }})">Unduh Lampiran</button>@endif
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="feature-empty-state"><h3>Belum ada tiket laporan</h3><p>Jika ada kendala proyek, transaksi, atau administrasi MBKM, buat laporan melalui formulir di atas.</p></div>
                    @endif
                </section>
            </div>
            <aside class="account-side-column">
                <section class="panel-card" style="padding:20px"><h2>Jaminan Perlindungan Hak Mahasiswa</h2><p class="muted small-text">Setiap laporan akan tersimpan dengan nomor tiket agar dapat ditindaklanjuti oleh petugas yang berwenang.</p><ul class="small-text"><li>Catat kronologi dan waktu kejadian.</li><li>Lampirkan bukti yang relevan tanpa membagikan kata sandi atau OTP.</li><li>Gunakan laporan untuk sengketa kontrak, kendala transaksi, dan kendala administrasi.</li></ul><div class="feature-info-box">Laporan pada tahap ini tersimpan di POLAR. Integrasi eskalasi langsung ke BAAK atau Bank belum diaktifkan.</div></section>
            </aside>
        </div>
    @endif
    <p class="demo-note">Informasi rekening, saldo, nominal transaksi, dan penawaran pada tab Pesanan & Transaksi masih data contoh desain. Portofolio dan tiket kendala pada tab terkait disimpan ke tabel student_portfolios dan student_issue_reports.</p>
</div>
