<div class="cp-page cbx-support-page">
    <style>
        .cbx-support-page{--cbx-navy:#102d47;--cbx-teal:#007d73;--cbx-bg:#eef3ff;gap:14px}
        .cbx-hero{padding:20px 22px;border-radius:14px;background:linear-gradient(105deg,#0e2c46,#173f58);color:#fff;box-shadow:0 3px 7px #0d29421a}
        .cbx-hero-kicker{display:flex;align-items:center;gap:10px;flex-wrap:wrap;color:#88eee0;font-size:9px;font-weight:900;letter-spacing:.6px}
        .cbx-hero-kicker span{color:#a9bed0}.cbx-hero h1{margin:9px 0 4px;color:#fff;font-size:22px;letter-spacing:-.45px}.cbx-hero p{margin:0;max-width:1000px;color:#c7d5e2;font-size:11px;line-height:1.65}
        .cbx-connection-row{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:0 2px}
        .cbx-connected{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:99px;background:#d9faf4;color:#087c72;font-size:9px;font-weight:850}
        .cbx-priority{padding:8px 12px;border-radius:99px;background:#d9faf4;color:#087c72;font-size:9px;font-weight:800}
        .cbx-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .cbx-toolbar-left,.cbx-toolbar-right,.cbx-filter-tabs{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
        .cbx-tab{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:9px;padding:11px 14px;background:#eaf0ff;color:#50637b;font-size:10px;font-weight:800;cursor:pointer}
        .cbx-tab.active{background:var(--cbx-navy);color:white}.cbx-tab b{padding:3px 6px;border-radius:99px;background:#7cebdc;color:#006b65;font-size:9px}
        .cbx-filter-tabs{padding:4px;border-radius:9px;background:#edf2ff}.cbx-filter-tabs button{border:0;background:transparent;border-radius:7px;padding:8px 11px;color:#68758a;font-size:9px;font-weight:800;cursor:pointer}.cbx-filter-tabs button.active{background:#fff;color:#102d47;box-shadow:0 1px 4px #102d4712}
        .cbx-primary{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;padding:11px 15px;background:#007d73;color:white;font-size:10px;font-weight:850;cursor:pointer;text-decoration:none}
        .cbx-primary.dark{background:#102d47}.cbx-secondary{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:0;border-radius:8px;padding:10px 13px;background:#e7efff;color:#183752;font-size:10px;font-weight:800;text-decoration:none;cursor:pointer}
        .cbx-card{padding:17px 19px;border:1px solid #e6edf7;border-radius:13px;background:#fff;box-shadow:0 2px 6px #112d4c08}
        .cbx-report-card{display:grid;gap:11px}.cbx-report-top{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
        .cbx-tags{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.cbx-tag{padding:5px 8px;border-radius:6px;background:#eaf0ff;color:#263f5a;font-size:9px;font-weight:850}.cbx-status{padding:5px 9px;border-radius:99px;background:#ffe6d1;color:#975219;font-size:9px;font-weight:850}.cbx-status.open{background:#ffe4d0;color:#985019}.cbx-status.resolved{background:#d8faf3;color:#007b71}.cbx-status.cancelled{background:#edf0f5;color:#657184}
        .cbx-date{color:#758398;font-size:9px}.cbx-report-card h2{margin:0;color:#132d47;font-size:15px;line-height:1.4}.cbx-description{margin:0;padding:12px 13px;border-radius:9px;background:#eff4ff;color:#344a63;font-size:11px;line-height:1.75;white-space:pre-line}
        .cbx-related{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.cbx-related>div{display:grid;gap:4px;padding:11px;border-radius:9px;background:#f5f7fc}.cbx-related small{color:#778499;font-size:9px}.cbx-related strong{color:#203c58;font-size:10px}
        .cbx-sla{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:8px;background:#eaf2ff;color:#405b74;font-size:9px;font-weight:750}.cbx-sla strong{color:#007a70}.cbx-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.cbx-danger{border:0;background:transparent;color:#cf3039;font-size:10px;font-weight:850;cursor:pointer}
        .cbx-form-card{padding:21px;border:1px solid #e7edf6;border-radius:14px;background:#fff}.cbx-form-head{margin-bottom:14px}.cbx-form-head h2{margin:0 0 4px;font-size:18px;color:#102d47}.cbx-form-head p{margin:0;color:#718096;font-size:10px;line-height:1.6}.cbx-sla-chip{display:inline-flex;margin-top:10px;padding:7px 10px;border-radius:99px;background:#91f0e2;color:#00766d;font-size:9px;font-weight:850}
        .cbx-privacy{display:flex;gap:10px;padding:13px;border-radius:9px;background:#eef3ff;color:#344d68;font-size:10px;line-height:1.6}.cbx-privacy strong{display:block;color:#163653;margin-bottom:3px}.cbx-form-section{display:grid;gap:9px;margin-top:18px}.cbx-section-title{display:flex;align-items:center;gap:9px;margin:0;color:#17324c;font-size:13px;font-weight:850}.cbx-step{width:22px;height:22px;display:inline-grid;place-items:center;border-radius:50%;background:#102d47;color:#fff;font-size:10px;flex:none}
        .cbx-category-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.cbx-category{display:flex;align-items:flex-start;gap:9px;padding:12px;border-radius:9px;background:#eef3ff;border:1px solid transparent;cursor:pointer}.cbx-category:has(input:checked){border-color:#72dccc;background:#e5faf6}.cbx-category input{margin-top:2px;accent-color:#007d73}.cbx-category strong{display:block;color:#203950;font-size:10px}.cbx-category small{display:block;margin-top:4px;color:#718096;font-size:9px;line-height:1.5}
        .cbx-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.cbx-field{display:grid;gap:6px;min-width:0}.cbx-field.full{grid-column:1/-1}.cbx-field label{color:#42566d;font-size:10px;font-weight:800}.cbx-field input,.cbx-field select,.cbx-field textarea{width:100%;min-width:0;padding:11px 12px;border:1px solid transparent;border-radius:8px;background:#eef3ff;color:#18334e;font:inherit;font-size:10px;outline:0}.cbx-field textarea{resize:vertical;min-height:100px;line-height:1.6}.cbx-field input:focus,.cbx-field select:focus,.cbx-field textarea:focus{border-color:#74daca;background:#fff}.cbx-hint{color:#8290a1;font-size:9px}.cbx-error{color:#c9343f;font-size:9px}.cbx-upload{display:grid;place-items:center;gap:7px;min-height:128px;padding:17px;border:1px dashed #bdcce1;border-radius:10px;background:#eef3ff;text-align:center;color:#38536d}.cbx-upload input{max-width:100%;font-size:9px}.cbx-upload strong{font-size:10px}.cbx-upload small{font-size:9px;color:#758397}.cbx-check{display:flex;align-items:flex-start;gap:9px;padding:12px 0;border-top:1px solid #edf0f5;color:#526277;font-size:10px;line-height:1.6}.cbx-check input{margin-top:2px;accent-color:#007d73}.cbx-form-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;padding-top:13px;border-top:1px solid #edf0f5}
        .cbx-success-hero{padding:24px;border-radius:15px;background:linear-gradient(110deg,#e0faf7,#cbf5ee);border:1px solid #c9eee8}.cbx-success-top{display:flex;gap:15px;align-items:flex-start}.cbx-success-icon{width:54px;height:54px;display:grid;place-items:center;flex:none;border-radius:15px;background:#007d73;color:#fff;font-size:29px}.cbx-success-hero h1{margin:2px 0 7px;color:#102d47;font-size:23px}.cbx-success-hero p{margin:0;color:#465c70;font-size:11px;line-height:1.7}.cbx-success-pill{display:inline-flex;margin-bottom:8px;padding:6px 9px;border-radius:99px;background:#8cebdd;color:#006f67;font-size:9px;font-weight:900}.cbx-success-meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin-top:20px;padding-top:16px;border-top:1px solid #a8e4db}.cbx-success-meta>div{padding:11px;border-radius:9px;background:#ffffffc9}.cbx-success-meta small{display:block;color:#65788a;font-size:8px;font-weight:850;text-transform:uppercase}.cbx-success-meta strong{display:block;margin-top:6px;color:#183650;font-size:10px;line-height:1.5;overflow-wrap:anywhere}.cbx-success-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.cbx-success-info{padding:17px;border-radius:12px;background:#fff;border:1px solid #e7edf6}.cbx-success-info h2{margin:0 0 12px;color:#16334e;font-size:13px}.cbx-success-info p{color:#4e6075;font-size:10px;line-height:1.7;white-space:pre-line}.cbx-success-info .cbx-description{margin-top:8px}.cbx-empty{display:grid;place-items:center;gap:7px;min-height:180px;padding:25px;border:1px dashed #cfdaeb;border-radius:12px;background:#fff;text-align:center}.cbx-empty strong{color:#183650;font-size:13px}.cbx-empty span{max-width:430px;color:#748397;font-size:10px;line-height:1.6}
        @media(max-width:850px){.cbx-toolbar{align-items:flex-start;flex-direction:column}.cbx-toolbar-right{width:100%;justify-content:space-between}.cbx-success-meta{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:620px){.cbx-hero{padding:16px}.cbx-hero h1{font-size:18px}.cbx-form-grid,.cbx-category-grid,.cbx-related,.cbx-success-grid{grid-template-columns:1fr}.cbx-field.full{grid-column:auto}.cbx-success-top{flex-direction:column}.cbx-success-hero h1{font-size:19px}.cbx-form-card{padding:14px}.cbx-report-card{padding:14px}}
    </style>

    @include('livewire.company.partials.notice')

    <section class="cbx-hero">
        <div class="cbx-hero-kicker"><span>◉ LAYANAN RESMI BAAK POLINELA</span><span>UNIT KEMITRAAN VOKASI &amp; DUDI</span></div>
        <h1>Pusat Laporan &amp; Advokasi Kemitraan Industri</h1>
        <p>Saluran mediasi resmi bagi perusahaan mitra untuk melaporkan kendala mahasiswa magang MBKM, administrasi SiAKAD, pencairan honorarium, hingga permohonan addendum kontrak SPK terpadu.</p>
    </section>

    @if($reportSubmitted)
        <div class="cbx-connection-row"><span class="cbx-connected">● Layanan Advokasi Kampus Terhubung</span><span class="cbx-priority">● Tersimpan di POLAR · Menunggu tindak lanjut</span></div>
        <section class="cbx-success-hero">
            <div class="cbx-success-top">
                <div class="cbx-success-icon">✓</div>
                <div>
                    <span class="cbx-success-pill">✓ BERHASIL DIKIRIM KE PUSAT ADVOKASI</span>
                    <h1>Laporan &amp; Permohonan Advokasi Berhasil Diajukan!</h1>
                    <p>
                        @if(!empty($submittedReport['shared_synced']))
                            Laporan kemitraan {{ $companyData['name'] ?? 'perusahaan Anda' }} sudah tersimpan di POLAR dan tersinkron ke antrean laporan Admin / Unit Kemitraan Vokasi &amp; DUDI. Status tiket dapat dipantau melalui riwayat laporan.
                        @else
                            Laporan kemitraan {{ $companyData['name'] ?? 'perusahaan Anda' }} berhasil tersimpan di riwayat perusahaan POLAR. Sinkronisasi ke antrean Admin akan dilakukan setelah koneksi tabel laporan bersama tersedia.
                        @endif
                    </p>
                </div>
            </div>
            <div class="cbx-success-meta">
                <div><small>Nomor Tiket</small><strong>#{{ $submittedReport['code'] }}</strong></div>
                <div><small>Waktu Pengiriman</small><strong>{{ $submittedReport['created'] }} WIB</strong></div>
                <div><small>Tingkat Urgensi</small><strong>Sedang · SLA respons 24 jam kerja</strong></div>
                <div><small>Kategori Kendala</small><strong>{{ $submittedReport['category'] }}</strong></div>
            </div>
        </section>
        <section class="cbx-success-grid">
            <article class="cbx-success-info">
                <h2>▣ Entitas Terlapor &amp; Akademik</h2>
                <div class="cbx-related">
                    <div><small>PERUSAHAAN PELAPOR</small><strong>{{ $companyData['name'] ?? 'Mitra POLAR' }}</strong><small>{{ $companyData['pic_name'] ?? 'PIC Perusahaan' }}</small></div>
                    <div><small>MAHASISWA TERKAIT</small><strong>{{ $submittedReport['student_name'] }}</strong><small>NPM: {{ $submittedReport['student_number'] }}</small></div>
                </div>
                <div class="cbx-sla" style="margin-top:10px"><span>Posisi magang terkait</span><strong>{{ $submittedReport['job_title'] }}</strong></div>
            </article>
            <article class="cbx-success-info">
                <h2>◈ Detail Kendala &amp; Dampak Kemitraan</h2>
                <small class="cbx-date">JUDUL LAPORAN</small><strong style="display:block;margin-top:5px;color:#17324c;font-size:11px">{{ $submittedReport['subject'] }}</strong>
                <p class="cbx-description">{{ $submittedReport['chronology'] }}</p>
                @if($submittedReport['impact'])<p><strong>Dampak operasional:</strong> {{ $submittedReport['impact'] }}</p>@endif
                @if($submittedReport['attachment_name'])<div class="cbx-sla"><span>▣ {{ $submittedReport['attachment_name'] }}</span><button type="button" class="cbx-secondary" wire:click="downloadReportAttachment({{ $submittedReport['id'] }})">Unduh bukti</button></div>@endif
            </article>
        </section>
        <section class="cbx-card" style="display:flex;gap:9px;flex-wrap:wrap">
            <button type="button" class="cbx-secondary" wire:click="backToReportHistory">← Kembali ke Riwayat</button>
            <button type="button" class="cbx-primary dark" wire:click="viewSubmittedReport">Lihat Tiket</button>
            <button type="button" class="cbx-primary" wire:click="toggleReportForm">＋ Buat Laporan Lain</button>
        </section>
    @else
        <div class="cbx-connection-row"><span class="cbx-connected">● Koneksi BAAK &amp; SiAKAD · {{ !empty($companyData['verified']) ? 'Mitra Terverifikasi' : 'Data Perusahaan Terhubung' }}</span><span class="cbx-priority">Jalur prioritas MBKM · SLA respons 24 jam kerja</span></div>
        <div class="cbx-toolbar">
            <div class="cbx-toolbar-left">
                <button type="button" class="cbx-tab {{ !$showReportForm ? 'active' : '' }}" wire:click="backToReportHistory">◴ Riwayat Laporan <b>{{ $stats['all'] }}</b></button>
                <button type="button" class="cbx-tab {{ $showReportForm ? 'active' : '' }}" wire:click="toggleReportForm">⊕ Tambah Laporan Baru</button>
            </div>
            @if(!$showReportForm)
                <div class="cbx-toolbar-right">
                    <div class="cbx-filter-tabs">
                        <button type="button" class="{{ $reportFilter === 'all' ? 'active' : '' }}" wire:click="$set('reportFilter','all')">Semua ({{ $stats['all'] }})</button>
                        <button type="button" class="{{ $reportFilter === 'processing' ? 'active' : '' }}" wire:click="$set('reportFilter','processing')">Sedang Diproses ({{ $stats['processing'] }})</button>
                        <button type="button" class="{{ $reportFilter === 'resolved' ? 'active' : '' }}" wire:click="$set('reportFilter','resolved')">Selesai Ditangani ({{ $stats['resolved'] }})</button>
                    </div>
                    <button type="button" class="cbx-primary" wire:click="toggleReportForm">＋ Buat Tiket Kendala Baru</button>
                </div>
            @endif
        </div>

        @if($showReportForm)
            <section class="cbx-form-card">
                <div class="cbx-form-head">
                    <h2>Formulir Pengajuan Laporan &amp; Advokasi Kemitraan Baru</h2>
                    <p>Sampaikan kendala mahasiswa magang atau sinkronisasi administrasi untuk dimediasikan oleh BAAK POLINELA.</p>
                    <span class="cbx-sla-chip">ϟ SLA Respons &lt; 24 Jam BAAK</span>
                </div>
                <div class="cbx-privacy"><span style="font-size:18px;color:#007c73">♧</span><div><strong>Perlindungan &amp; Regulasi Mediasi Kemitraan</strong>Setiap laporan kendala mitra industri diproses secara objektif oleh Unit Kemitraan Vokasi &amp; DUDI BAAK POLINELA sesuai tata tertib kemitraan. Pelaporan tidak otomatis membatalkan status keikutsertaan magang yang sah.</div></div>
                @if(!$tableReady)
                    <p class="cbx-error">Struktur database laporan belum lengkap. Jalankan php artisan migrate lalu muat ulang halaman.</p>
                @else
                    <form wire:submit="submitReport" class="cbx-report-form" style="display:grid;gap:15px;margin-top:16px">
                        @if($errors->any())
                            <div class="cbx-privacy" role="alert" style="background:#fff0ef;border:1px solid #ffd5d1;color:#922f2b">
                                <span style="font-size:18px">!</span>
                                <div><strong style="color:#922f2b">Laporan belum dapat dikirim.</strong>
                                    <ul style="margin:5px 0 0;padding-left:18px">
                                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif
                        <section class="cbx-form-section" style="margin-top:0">
                            <h3 class="cbx-section-title"><span class="cbx-step">1</span> Pilih Kategori &amp; Jenis Kendala <span style="color:#d22">*</span></h3>
                            <div class="cbx-category-grid">
                                <label class="cbx-category"><input type="radio" value="Kendala Akademik & SiAKAD" wire:model="reportCategory"><span><strong>Kendala Akademik &amp; SiAKAD</strong><small>Sinkronisasi nilai KHS, presensi, logbook magang terhadap sistem akademik.</small></span></label>
                                <label class="cbx-category"><input type="radio" value="Kehadiran & Disiplin Mahasiswa" wire:model="reportCategory"><span><strong>Kehadiran &amp; Disiplin Mahasiswa</strong><small>Ketidakhadiran tanpa izin atau pelanggaran etika kerja mitra.</small></span></label>
                                <label class="cbx-category"><input type="radio" value="Scope Creep & Kesesuaian CPL 20 SKS" wire:model="reportCategory"><span><strong>Scope Creep &amp; Kesesuaian CPL 20 SKS</strong><small>Perubahan ruang lingkup penugasan di luar silabus/RPS.</small></span></label>
                                <label class="cbx-category"><input type="radio" value="Escrow, Honorarium & Termin BNI" wire:model="reportCategory"><span><strong>Escrow, Honorarium &amp; Termin BNI</strong><small>Keterlambatan pencairan dana atau verifikasi rekening penampungan.</small></span></label>
                                <label class="cbx-category" style="grid-column:1/-1"><input type="radio" value="Lainnya / Permohonan Addendum SPK" wire:model="reportCategory"><span><strong>Lainnya / Permohonan Addendum SPK</strong><small>Perpanjangan kontrak, penggantian posisi, atau pengunduran diri.</small></span></label>
                            </div>
                            @error('reportCategory')<span class="cbx-error">{{ $message }}</span>@enderror
                        </section>

                        <section class="cbx-form-section">
                            <h3 class="cbx-section-title"><span class="cbx-step">2</span> Informasi Mahasiswa &amp; Posisi Terkait</h3>
                            <div class="cbx-form-grid">
                                <div class="cbx-field"><label>Mahasiswa Terkait @if(count($students))<span style="color:#d22">*</span>@endif</label><select wire:model.live="reportStudentId"><option value="">{{ count($students) ? 'Pilih mahasiswa pelamar' : 'Tidak dikaitkan ke mahasiswa tertentu' }}</option>@foreach($students as $student)<option value="{{ $student['id'] }}">{{ $student['name'] }} (NPM: {{ $student['number'] }})</option>@endforeach</select>@error('reportStudentId')<span class="cbx-error">{{ $message }}</span>@enderror</div>
                                <div class="cbx-field"><label>Posisi Magang Terkait</label><select wire:model="reportJobId"><option value="">Tidak terkait posisi tertentu</option>@foreach($jobs as $job)<option value="{{ $job->id_job }}">{{ $job->title }}</option>@endforeach</select>@error('reportJobId')<span class="cbx-error">{{ $message }}</span>@enderror</div>
                            </div>
                        </section>

                        <section class="cbx-form-section">
                            <h3 class="cbx-section-title"><span class="cbx-step">3</span> Judul Laporan &amp; Kronologi Lengkap</h3>
                            <div class="cbx-form-grid">
                                <div class="cbx-field full"><label>Judul Singkat Kendala <span style="color:#d22">*</span></label><input type="text" wire:model="reportSubject" maxlength="180" placeholder="Contoh: Keterlambatan sinkronisasi nilai KHS mahasiswa"></div>
                                @error('reportSubject')<span class="cbx-error">{{ $message }}</span>@enderror
                                <div class="cbx-field full"><label>Deskripsi Masalah &amp; Kronologi Penugasan <span style="color:#d22">*</span></label><textarea wire:model="reportChronology" rows="5" placeholder="Jelaskan kronologi, tanggal kejadian, pihak yang terlibat, dan upaya penyelesaian yang sudah dilakukan..."></textarea><span class="cbx-hint">Minimal 20 karakter. Jelaskan informasi faktual agar tim advokasi dapat menindaklanjuti.</span>@error('reportChronology')<span class="cbx-error">{{ $message }}</span>@enderror</div>
                                <div class="cbx-field full"><label>Dampak terhadap Operasional Mitra Industri (Opsional)</label><textarea wire:model="reportImpact" rows="2" placeholder="Contoh: Penundaan approval sprint review dan evaluasi mentor lapangan..."></textarea>@error('reportImpact')<span class="cbx-error">{{ $message }}</span>@enderror</div>
                            </div>
                        </section>

                        <section class="cbx-form-section">
                            <h3 class="cbx-section-title"><span class="cbx-step">4</span> Unggah Berkas &amp; Bukti Pendukung</h3>
                            <label class="cbx-upload"><span style="font-size:24px;color:#007d73">⇧</span><strong>Tarik &amp; Lepaskan Dokumen Bukti di Sini</strong><small>Screenshot error SiAKAD, rekaman kehadiran, atau korespondensi chat. PDF, PNG, JPG · Maksimal 10 MB.</small><input type="file" wire:model="reportAttachment" accept=".pdf,.png,.jpg,.jpeg"><span wire:loading wire:target="reportAttachment" class="cbx-hint">Mengunggah berkas...</span></label>
                            @error('reportAttachment')<span class="cbx-error">{{ $message }}</span>@enderror
                            @if($reportAttachment)<div class="cbx-sla"><span>▣ {{ $reportAttachment->getClientOriginalName() }}</span><button type="button" class="cbx-danger" wire:click="$set('reportAttachment', null)">Hapus berkas</button></div>@endif
                        </section>

                        <label class="cbx-check"><input type="checkbox" wire:model="reportAcknowledged"><span>Saya menyatakan bahwa data dan kronologi kendala kemitraan ini diisi dengan benar dan siap dimediasikan oleh tim BAAK POLINELA sesuai tata tertib kemitraan industri MBKM.</span></label>
                        @error('reportAcknowledged')<span class="cbx-error">{{ $message }}</span>@enderror
                        <div class="cbx-form-actions"><button type="submit" class="cbx-primary dark" wire:loading.attr="disabled" wire:target="submitReport,reportAttachment"><span wire:loading.remove wire:target="submitReport">➤ Kirim Laporan</span><span wire:loading wire:target="submitReport">Mengirim laporan...</span></button><button type="button" class="cbx-secondary" wire:click="backToReportHistory">← Batal / Kembali ke Riwayat</button></div>
                    </form>
                @endif
            </section>
        @else
            @forelse($reports as $report)
                <article class="cbx-card cbx-report-card" wire:key="company-report-{{ $report['id'] }}">
                    <div class="cbx-report-top">
                        <div class="cbx-tags"><span class="cbx-tag">#{{ $report['code'] }}</span><span class="cbx-tag">{{ $report['category'] }}</span><span class="cbx-status {{ in_array($report['status'], ['RESOLVED','CLOSED'], true) ? 'resolved' : ($report['status'] === 'CANCELLED' ? 'cancelled' : 'open') }}">● {{ $report['status_label'] }}</span></div>
                        <span class="cbx-date">◷ {{ $report['created'] }}</span>
                    </div>
                    <h2>{{ $report['subject'] }}</h2>
                    <p class="cbx-description">{{ $report['chronology'] }}</p>
                    <div class="cbx-related">
                        <div><small>▣ Posisi Terkait</small><strong>{{ $report['job_title'] ?: 'Tidak terkait lowongan tertentu' }}</strong></div>
                        <div><small>♙ Mahasiswa Terkait</small><strong>{{ $report['student_name'] ? $report['student_name'].' · '.$report['student_number'] : 'Tidak terkait mahasiswa tertentu' }}</strong></div>
                    </div>
                    @if($report['impact'])<div class="cbx-description"><strong>Dampak terhadap operasional:</strong> {{ $report['impact'] }}</div>@endif
                    <div class="cbx-sla"><span>⌛ Target respons advokasi BAAK POLINELA</span><strong>{{ $report['due_at'] ? 'Batas respons '.\Carbon\Carbon::parse($report['due_at'])->translatedFormat('d M Y, H:i') : 'Menunggu penetapan target respons' }}</strong></div>
                    @if($expandedReportId === $report['id'])
                        <div class="cbx-related"><div><small>Riwayat tindak lanjut Admin</small><strong>{{ $report['admin_response'] ?: 'Belum ada tanggapan dari Admin / Unit Kemitraan.' }}</strong></div><div><small>Dokumen pendukung</small><strong>{{ $report['attachment_path'] ? 'Berkas bukti tersedia' : ($report['document'] ? 'Dokumen penyelesaian tersedia' : 'Tidak ada lampiran') }}</strong>@if($report['attachment_path'])<button type="button" class="cbx-secondary" wire:click="downloadReportAttachment({{ $report['id'] }})">Unduh bukti</button>@elseif($report['document'])<a class="cbx-secondary" href="{{ asset('storage/'.$report['document']) }}" target="_blank" rel="noopener">Lihat dokumen penyelesaian</a>@endif</div></div>
                    @endif
                    <div class="cbx-actions"><button type="button" class="cbx-primary dark" wire:click="toggleReportDetails({{ $report['id'] }})">▣ {{ $expandedReportId === $report['id'] ? 'Tutup Detail Laporan' : 'Lihat Kronologi & Tindak Lanjut' }}</button>@if($report['status'] === 'OPEN')<button type="button" class="cbx-danger" wire:click="cancelReport({{ $report['id'] }})" wire:confirm="Batalkan tiket laporan ini?">♜ Batalkan Tiket</button>@endif</div>
                </article>
            @empty
                <div class="cbx-empty"><strong>Belum ada riwayat laporan</strong><span>Laporan kendala perusahaan yang diajukan ke Unit Kemitraan Vokasi &amp; DUDI BAAK POLINELA akan tercatat di halaman ini.</span><button type="button" class="cbx-primary" wire:click="toggleReportForm">＋ Buat Tiket Kendala Baru</button></div>
            @endforelse
        @endif
    @endif
</div>
