<div class="client-page-stack">
    <div class="client-support-hero">
        <span class="client-support-eyebrow">LAYANAN BANTUAN RESMI POLAR • PORTAL KLIEN</span>
        <h1>Pusat Bantuan &amp; Laporan Klien</h1>
        <p>Sampaikan kendala pesanan freelance, pembayaran escrow, komunikasi, atau administrasi kemitraan. Setiap laporan mendapatkan nomor tiket untuk pemantauan.</p>
    </div>

    @if($activeTab === 'success')
        <section class="client-support-success">
            <div class="client-support-success-icon">✓</div>
            <span class="client-support-eyebrow">LAPORAN BERHASIL DIKIRIM</span>
            <h2>Laporan Anda sudah tersimpan di POLAR</h2>
            <p>Tim bantuan dapat meninjau laporan berdasarkan nomor tiket berikut. Simpan nomor ini untuk memantau perkembangannya.</p>
            <div class="client-support-ticket-code">{{ $createdTicketCode }}</div>
            <div class="client-support-success-meta"><span>Status awal<strong>Menunggu ditinjau</strong></span><span>SLA respons<strong>Maksimal 24 jam kerja</strong></span><span>Waktu kirim<strong>{{ now()->format('d M Y, H:i') }} WIB</strong></span></div>
            <button type="button" class="client-btn client-btn-dark" wire:click="backAfterSuccess">Kembali ke Riwayat Laporan</button>
        </section>
    @else
        <div class="client-support-toolbar">
            <div class="client-support-tabs">
                <button type="button" class="{{ $activeTab === 'history' ? 'selected' : '' }}" wire:click="openHistory">Riwayat Laporan <b>{{ $stats['all'] }}</b></button>
                <button type="button" class="{{ $activeTab === 'create' ? 'selected' : '' }}" wire:click="openForm">＋ Tambah Laporan Baru</button>
            </div>
            <span class="client-support-sla">SLA respons awal ≤ 24 jam kerja</span>
        </div>

        @if($activeTab === 'create')
            <section class="client-panel client-support-form-panel">
                <div class="client-section-heading"><div><h2>Formulir Pengajuan Laporan &amp; Bantuan</h2><p>Jelaskan kendala yang Anda alami. Informasi ini akan diteruskan ke tim bantuan POLAR.</p></div></div>
                <div class="client-support-protection"><strong>Perlindungan &amp; Kerahasiaan Laporan</strong><p>Laporan hanya dapat diakses oleh pihak yang berwenang menangani dukungan dan administrasi POLAR.</p></div>
                @error('submit')<div class="client-alert client-support-error">{{ $message }}</div>@enderror
                <form wire:submit="submitReport" class="client-support-form">
                    <h3>1. Pilih Kategori Kendala <em>*</em></h3>
                    <div class="client-support-category-grid">
                        @foreach(['Pesanan & Jasa Freelance'=>'Pesanan, deliverables, atau revisi pekerjaan','Pembayaran & Escrow'=>'Pembayaran, tagihan, atau status dana escrow','Komunikasi & Akun'=>'Pesan, akses akun, dan keamanan','Administrasi & Kemitraan'=>'Dokumen, kerja sama, atau administrasi','Lainnya'=>'Kendala lain yang belum tercakup'] as $value => $description)
                            <label class="client-support-category"><input type="radio" wire:model="category" value="{{ $value }}"><span><strong>{{ $value }}</strong><small>{{ $description }}</small></span></label>
                        @endforeach
                    </div>
                    @error('category')<small class="client-error">{{ $message }}</small>@enderror

                    <h3>2. Pesanan Terkait <small>(opsional)</small></h3>
                    <select wire:model="orderId"><option value="">Tidak terkait pesanan tertentu</option>@foreach($orders as $order)<option value="{{ $order->id_order }}">Pesanan #{{ $order->id_order }} — {{ $order->status }}</option>@endforeach</select>
                    @error('orderId')<small class="client-error">{{ $message }}</small>@enderror

                    <h3>3. Judul &amp; Kronologi Kendala <em>*</em></h3>
                    <label>Judul Singkat Kendala<input type="text" wire:model="subject" maxlength="180" placeholder="Contoh: Konfirmasi pembayaran escrow belum diperbarui"></label>
                    @error('subject')<small class="client-error">{{ $message }}</small>@enderror
                    <label>Deskripsi Masalah &amp; Kronologi<textarea wire:model="chronology" rows="6" placeholder="Jelaskan apa yang terjadi, kapan terjadi, dan langkah yang sudah dilakukan..."></textarea></label>
                    @error('chronology')<small class="client-error">{{ $message }}</small>@enderror
                    <label>Dampak terhadap Pesanan (opsional)<textarea wire:model="impact" rows="3" placeholder="Jelaskan dampak kendala terhadap pekerjaan atau transaksi"></textarea></label>
                    @error('impact')<small class="client-error">{{ $message }}</small>@enderror
                    <h3>4. Unggah Bukti Pendukung <small>(opsional, maks. 10 MB)</small></h3>
                    <label class="client-support-upload">
                        <svg class="client-support-upload-icon" viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4 4 0 0 1-.4-8A5.5 5.5 0 0 1 17 8.5 4.5 4.5 0 0 1 17 18h-2"/><path d="M12 21V11m-4 4 4-4 4 4"/></svg>
                        <strong>Pilih dokumen bukti</strong>
                        <small>PDF, PNG, JPG, DOC, atau DOCX · Maks. 10 MB</small>
                        <input type="file" wire:model="attachment" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx">
                    </label>
                    @if($attachment)<div class="client-support-file">{{ $attachment->getClientOriginalName() }} <span>{{ number_format($attachment->getSize()/1048576, 2) }} MB</span></div>@endif
                    @error('attachment')<small class="client-error">{{ $message }}</small>@enderror

                    <div class="client-support-form-actions"><button type="button" class="client-btn client-btn-soft" wire:click="openHistory">Batal / Kembali</button><button type="submit" class="client-btn client-btn-dark" wire:loading.attr="disabled"> <span wire:loading.remove>Kirim Laporan</span><span wire:loading>Mengirim...</span></button></div>
                </form>
            </section>
        @else
            <section class="client-support-summary-grid"><article><small>Total Laporan</small><strong>{{ $stats['all'] }}</strong></article><article><small>Sedang Diproses</small><strong>{{ $stats['processing'] }}</strong></article><article><small>Selesai Ditangani</small><strong>{{ $stats['resolved'] }}</strong></article></section>
            <div class="client-support-filter"><div><button class="{{ $filter === 'all' ? 'selected' : '' }}" wire:click="setFilter('all')">Semua ({{ $stats['all'] }})</button><button class="{{ $filter === 'processing' ? 'selected' : '' }}" wire:click="setFilter('processing')">Sedang Diproses ({{ $stats['processing'] }})</button><button class="{{ $filter === 'resolved' ? 'selected' : '' }}" wire:click="setFilter('resolved')">Selesai ({{ $stats['resolved'] }})</button></div><button type="button" class="client-btn client-btn-dark" wire:click="openForm">＋ Buat Laporan Baru</button></div>
            @if(!$tableReady)
                <div class="client-empty"><strong>Tabel laporan belum tersedia</strong><span>Jalankan php artisan migrate untuk mengaktifkan penyimpanan tiket klien.</span></div>
            @elseif($reports->isEmpty())
                <div class="client-empty"><x-polar-icon name="file-text" size="2xl"/><strong>Belum ada laporan</strong><span>Laporan bantuan yang Anda kirim akan muncul di halaman ini.</span><button type="button" class="client-btn client-btn-dark" wire:click="openForm">Tambah Laporan Baru</button></div>
            @else
                <div class="client-support-report-list">
                    @foreach($reports as $report)
                        @php($status = strtoupper((string)$report->status))
                        <article class="client-support-report-card">
                            <div class="client-support-report-meta"><strong>#{{ $report->ticket_code }}</strong><span class="client-support-status {{ in_array($status,['RESOLVED','CLOSED'])?'done':(in_array($status,['IN_PROGRESS','PROCESSING','UNDER_REVIEW'])?'progress':'open') }}">{{ in_array($status,['RESOLVED','CLOSED'])?'Selesai':(in_array($status,['IN_PROGRESS','PROCESSING','UNDER_REVIEW'])?'Sedang Diproses':'Menunggu Ditinjau') }}</span><time>{{ \Carbon\Carbon::parse($report->created_at)->format('d M Y, H:i') }} WIB</time></div>
                            <h3>{{ $report->subject }}</h3><p>{{ \Illuminate\Support\Str::limit($report->chronology, 230) }}</p>
                            <div class="client-support-report-footer"><span>{{ $report->category }}</span><button type="button" wire:click="toggleDetails({{ $report->id_client_ticket }})">{{ $expandedTicketId === $report->id_client_ticket ? 'Tutup Detail' : 'Lihat Kronologi & Status' }} →</button></div>
                            @if($expandedTicketId === $report->id_client_ticket)<div class="client-support-report-detail"><strong>Kronologi lengkap</strong><p>{{ $report->chronology }}</p>@if($report->impact)<strong>Dampak</strong><p>{{ $report->impact }}</p>@endif@if($report->admin_response)<strong>Tanggapan tim bantuan</strong><p>{{ $report->admin_response }}</p>@endif@if($report->attachment_name)<span>Lampiran: {{ $report->attachment_name }}</span>@endif</div>@endif
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    @endif
</div>

<style>
.client-support-hero{background:linear-gradient(115deg,#08233d,#173e58);color:#fff;border-radius:13px;padding:24px 28px}.client-support-eyebrow{font-size:9px;letter-spacing:.09em;font-weight:900;color:#72e5d6}.client-support-hero h1{font-size:23px;margin:9px 0 5px}.client-support-hero p{max-width:850px;color:#d0dced;font-size:11px;line-height:1.6;margin:0}.client-support-toolbar,.client-support-filter{display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff;border:1px solid var(--cl-line);border-radius:11px;padding:9px;margin-top:12px}.client-support-tabs,.client-support-filter>div{display:flex;gap:6px;flex-wrap:wrap}.client-support-tabs button,.client-support-filter>div button{border:0;border-radius:8px;padding:10px 13px;background:#eff3fc;color:#536176;font-size:10px;font-weight:800;cursor:pointer}.client-support-tabs button.selected,.client-support-filter>div button.selected{background:var(--cl-navy);color:#fff}.client-support-tabs b{margin-left:5px}.client-support-sla{background:#dffaf4;color:#007e73;border-radius:16px;padding:8px 11px;font-size:9px;font-weight:800}.client-support-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:12px}.client-support-summary-grid article{background:#fff;border:1px solid var(--cl-line);border-radius:10px;padding:13px;display:grid;gap:6px}.client-support-summary-grid small{font-size:9px;color:var(--cl-muted)}.client-support-summary-grid strong{font-size:21px;color:var(--cl-navy)}.client-support-report-list{display:grid;gap:10px;margin-top:12px}.client-support-report-card,.client-support-form-panel{background:#fff;border:1px solid var(--cl-line);border-radius:12px;padding:17px}.client-support-report-meta{display:flex;align-items:center;gap:9px;flex-wrap:wrap;font-size:9px}.client-support-report-meta>strong{color:#27405b}.client-support-report-meta time{margin-left:auto;color:var(--cl-muted)}.client-support-status{padding:5px 9px;border-radius:20px;font-weight:800}.client-support-status.open{background:#fff1df;color:#9a5a00}.client-support-status.progress{background:#e4edff;color:#315f9d}.client-support-status.done{background:#d9f8ed;color:#007c67}.client-support-report-card h3{font-size:13px;margin:11px 0 5px;color:var(--cl-navy)}.client-support-report-card>p,.client-support-report-detail p{font-size:10px;line-height:1.6;color:#58677c;margin:0}.client-support-report-footer{display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid var(--cl-line);margin-top:12px;padding-top:10px;font-size:9px;color:var(--cl-muted)}.client-support-report-footer button{border:0;background:#eaf1ff;border-radius:7px;padding:7px 10px;color:var(--cl-navy);font-size:9px;font-weight:800;cursor:pointer}.client-support-report-detail{margin-top:12px;background:#f3f6ff;padding:12px;border-radius:8px;display:grid;gap:6px}.client-support-form{display:grid;gap:10px;margin-top:14px}.client-support-form h3{font-size:12px;margin:10px 0 0;color:var(--cl-navy)}.client-support-form h3 em{color:#d44;font-style:normal}.client-support-form h3 small{font-weight:500;color:var(--cl-muted)}.client-support-protection{margin-top:13px;background:#edf3ff;border-radius:9px;padding:12px}.client-support-protection strong{font-size:10px;color:var(--cl-navy)}.client-support-protection p{font-size:9px;color:#64748b;margin:4px 0 0}.client-support-category-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.client-support-category{display:flex;gap:9px;align-items:flex-start;padding:12px;background:#f1f5ff;border-radius:9px;border:1px solid transparent;cursor:pointer}.client-support-category:has(input:checked){border-color:#009b8d;background:#e8fbf7}.client-support-category input{margin-top:2px;accent-color:#007e73}.client-support-category span{display:grid;gap:4px}.client-support-category strong{font-size:10px}.client-support-category small{font-size:9px;line-height:1.4;color:var(--cl-muted)}.client-support-form>label{display:grid;gap:6px;font-size:10px;font-weight:800;color:#536176}.client-support-form input[type=text],.client-support-form textarea,.client-support-form select{width:100%;border:1px solid var(--cl-line);border-radius:8px;background:#f8faff;padding:10px;font:inherit;font-size:10px;color:var(--cl-navy)}.client-support-form select{max-width:100%}.client-support-upload{box-sizing:border-box;width:100%;min-height:148px;height:148px;max-height:148px;border:1px dashed #aabbd5;border-radius:10px;padding:14px 16px;background:#f3f6ff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;cursor:pointer;color:var(--cl-teal);overflow:hidden}.client-support-upload-icon{display:block;flex:0 0 34px;width:34px!important;height:34px!important;max-width:34px!important;max-height:34px!important}.client-support-upload strong{font-size:10px;line-height:1.25;color:var(--cl-navy)}.client-support-upload small{font-size:9px;line-height:1.3;color:var(--cl-muted);text-align:center}.client-support-upload input{box-sizing:border-box;display:block;width:min(100%,280px);max-width:280px;height:25px;margin-top:2px;font-size:9px}.client-support-file{background:#e8f0ff;padding:9px;border-radius:7px;font-size:9px}.client-support-file span{color:var(--cl-muted);margin-left:8px}.client-support-form-actions{display:flex;justify-content:flex-end;gap:8px;border-top:1px solid var(--cl-line);padding-top:13px;margin-top:8px}.client-support-success{background:linear-gradient(110deg,#e4fbf8,#f8fffe);border:1px solid #b8eee6;border-radius:14px;padding:26px;display:grid;justify-items:start;gap:10px}.client-support-success-icon{width:48px;height:48px;border-radius:14px;background:#007f73;color:white;display:grid;place-items:center;font-size:28px}.client-support-success h2{font-size:20px;margin:0;color:var(--cl-navy)}.client-support-success p{font-size:11px;color:#57677a;margin:0;line-height:1.5}.client-support-ticket-code{font-size:18px;font-weight:900;letter-spacing:.05em;color:#007b70;background:#fff;border-radius:9px;padding:13px 17px}.client-support-success-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;width:100%;margin:8px 0}.client-support-success-meta span{background:#fff;border-radius:8px;padding:11px;display:grid;gap:5px;font-size:9px;color:var(--cl-muted)}.client-support-success-meta strong{font-size:10px;color:var(--cl-navy)}.client-support-error{color:#a22}@media(max-width:700px){.client-support-toolbar,.client-support-filter{align-items:stretch;flex-direction:column}.client-support-category-grid,.client-support-summary-grid,.client-support-success-meta{grid-template-columns:1fr}.client-support-report-meta time{margin-left:0}}
</style>
