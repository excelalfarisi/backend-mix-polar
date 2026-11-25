<div class="page-stack account-page job-offers-page">
    <style>
        .job-offers-page{gap:16px}
        .job-offers-intro{max-width:760px}
        .job-offers-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
        .job-offers-stat{background:#f2f6ff;border:1px solid #e8effc;border-radius:10px;padding:11px 13px;min-width:0}
        .job-offers-stat small{display:block;font-size:9px;color:#748094}
        .job-offers-stat strong{display:block;margin-top:3px;font-size:19px;color:#102b45}
        .job-offers-filter-row{display:flex;gap:7px;align-items:center;flex-wrap:wrap}
        .job-offers-search{width:min(100%,340px);height:38px;padding:0 11px;border:1px solid #e1e8f3;border-radius:8px;background:#f7f9fd;color:#102b45;font-size:11px;box-sizing:border-box}
        .marketplace-offer-card{display:grid;gap:10px}
        .marketplace-offer-card .between{align-items:flex-start}
        .marketplace-offer-card h3{font-size:14px;margin:5px 0 3px;color:#102b45;overflow-wrap:anywhere}
        .marketplace-offer-card p{font-size:11px;line-height:1.55;color:#637084;margin:0;white-space:pre-line;overflow-wrap:anywhere}
        .marketplace-offer-meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;padding:10px;background:#fff;border:1px solid #e6ecf5;border-radius:9px}
        .marketplace-offer-meta small{display:block;font-size:9px;color:#748094}
        .marketplace-offer-meta strong{display:block;margin-top:3px;font-size:11px;color:#102b45;overflow-wrap:anywhere}
        .marketplace-offer-brief{padding:11px 12px;background:#f7f9fd;border:1px solid #e8edf4;border-radius:9px}
        .marketplace-offer-brief strong{display:block;font-size:10px;color:#102b45;margin-bottom:5px}
        .marketplace-offer-brief p{font-size:11px;margin:0;white-space:pre-line}
        .marketplace-offer-footer{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;border-top:1px solid #e8edf4;padding-top:10px}
        .marketplace-offer-footer small{font-size:9px;color:#748094}
        .job-offers-filter-count{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 4px;border-radius:99px;background:rgba(255,255,255,.18);font-size:9px;margin-left:4px}
        .job-offers-section{display:grid;gap:4px}
        .job-offers-section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:4px 1px 7px}
        .job-offers-section-heading h2{font-size:14px;margin:0;color:#102b45}
        .job-offers-section-heading span{font-size:9px;color:#748094}
        .job-offers-empty{padding:22px;border:1px dashed #d5dfeb;border-radius:10px;text-align:center;color:#748094;font-size:11px;background:#f9fbfe}
        .job-offers-status-note{padding:10px 12px;border-radius:9px;background:#e5f8f2;border:1px solid #ccefe3;color:#08776b;font-size:10px;line-height:1.5}
        .job-offers-status-note.warning{background:#fff6e8;border-color:#f5e2bf;color:#8c5a16}
        @media(max-width:800px){.job-offers-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:600px){.job-offers-intro{align-items:flex-start;flex-direction:column}.marketplace-offer-meta{grid-template-columns:1fr 1fr}.marketplace-offer-footer{align-items:stretch;flex-direction:column}.marketplace-offer-footer .offer-actions{justify-content:stretch}.marketplace-offer-footer .offer-actions>*{flex:1}}
    </style>

    <div class="account-heading-row job-offers-intro">
        <div>
            <span class="eyebrow">◈ PORTAL MAHASISWA VOKASI • <b>INBOX PENAWARAN</b></span>
            <h1 class="page-title">Penawaran Kerja &amp; Proyek</h1>
            <p class="muted">Satu tempat untuk meninjau tawaran kerja, kontrak proyek perusahaan, dan permintaan jasa marketplace dari Klien, Perusahaan, maupun Mahasiswa. Status dan nominal mengikuti data pesanan POLAR.</p>
        </div>
        <a href="{{ route('student.account') }}" wire:navigate class="button button-soft">Buka Pesanan &amp; Transaksi</a>
    </div>

    @if($notice)<div class="notice-banner" role="status">{{ $notice }}</div>@endif

    <section class="panel-card">
        <div class="section-heading">
            <div><h2>Ringkasan Penawaran Masuk</h2><p class="muted">Jumlah dihitung dari penawaran perusahaan dan pesanan marketplace yang terhubung dengan NPM akun ini.</p></div>
        </div>
        <div class="job-offers-stats" style="margin-top:12px">
            <article class="job-offers-stat"><small>Total Penawaran</small><strong>{{ $counts['ALL'] }}</strong></article>
            <article class="job-offers-stat"><small>Menunggu Jawaban</small><strong>{{ $counts['PENDING'] }}</strong></article>
            <article class="job-offers-stat"><small>Disetujui / Berjalan</small><strong>{{ $counts['ACCEPTED'] }}</strong></article>
            <article class="job-offers-stat"><small>Ditolak</small><strong>{{ $counts['REJECTED'] }}</strong></article>
        </div>
        <div class="job-offers-filter-row" style="margin-top:14px">
            @foreach(['PENDING'=>'Menunggu Jawaban','ALL'=>'Semua','ACCEPTED'=>'Disetujui','REJECTED'=>'Ditolak'] as $key=>$label)
                <button type="button" class="order-filter-button {{ $filter===$key?'active':'' }}" wire:click="setFilter('{{ $key }}')">{{ $label }} <span class="job-offers-filter-count">{{ $counts[$key] }}</span></button>
            @endforeach
            <input class="job-offers-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari perusahaan, pemesan, proyek, atau kode..." aria-label="Cari penawaran">
        </div>
    </section>


    @if($offers->isNotEmpty())
        <section class="panel-card job-offers-section"><div class="job-offers-section-heading"><h2>Penawaran Kerja / Karyawan</h2><span>{{ $offers->count() }} penawaran</span></div>
            @foreach($offers as $offer)
                <article class="offer-card marketplace-offer-card" wire:key="job-offer-{{ $offer->id_company_job_offer }}">
                    <span class="dark-badge">PENAWARAN KERJA</span>
                    <div class="between"><div><h3>{{ $offer->position_title }}</h3><small>{{ $offer->company_name }} · {{ $offer->division_name ?: 'Divisi belum dicantumkan' }} · {{ $offer->offer_code }}</small></div><span class="pill {{ $offer->status === 'ACCEPTED' ? 'pill-teal' : ($offer->status === 'REJECTED' ? 'pill-blue' : 'pill-orange') }}">{{ ['SENT'=>'Menunggu Jawaban','ACCEPTED'=>'Disetujui','REJECTED'=>'Ditolak'][$offer->status] ?? $offer->status }}</span></div>
                    <div class="marketplace-offer-meta"><div class="jo-detail"><small>Jenis Hubungan Kerja</small><strong>{{ $offer->employment_type==='CONTRACT'?'Karyawan Kontrak':'Karyawan Tetap' }}@if($offer->employment_type==='CONTRACT' && $offer->contract_duration)<br>{{ $offer->contract_duration }}@endif</strong></div><div class="jo-detail"><small>Gaji Bulanan</small><strong>Rp {{ number_format((float)$offer->salary_amount,0,',','.') }}</strong></div><div class="jo-detail"><small>Model Kerja</small><strong>{{ ['ONSITE'=>'On-site / WFO','HYBRID'=>'Hybrid','REMOTE'=>'Remote / WFH'][$offer->work_mode] ?? $offer->work_mode }}</strong></div><div class="jo-detail"><small>Mulai Kerja</small><strong>{{ $offer->start_date ? \Carbon\Carbon::parse($offer->start_date)->translatedFormat('d M Y') : 'Belum ditentukan' }}</strong></div><div class="jo-detail"><small>Akhir Kontrak</small><strong>{{ $offer->end_date ? \Carbon\Carbon::parse($offer->end_date)->translatedFormat('d M Y') : 'Tidak dibatasi' }}</strong></div><div class="jo-detail"><small>Lokasi</small><strong>{{ $offer->work_location ?: 'Belum ditentukan' }}</strong></div></div>
                    <p class="small-text muted"><strong>Jadwal:</strong> {{ $offer->work_schedule ?: 'Belum dicantumkan' }}<br><strong>Tunjangan:</strong> {{ $offer->benefits ?: 'Tidak dicantumkan' }}<br><strong>Tanggung Jawab:</strong> {{ \Illuminate\Support\Str::limit($offer->responsibilities,210) }}</p>
                    <p class="small-text muted"><strong>Ketentuan:</strong> {{ \Illuminate\Support\Str::limit($offer->terms,220) }}<br><strong>Dikirim:</strong> {{ $offer->sent_at ? \Carbon\Carbon::parse($offer->sent_at)->translatedFormat('d M Y, H:i') : '—' }}</p>
                    @if($offer->status==='SENT')<div class="offer-actions"><button type="button" class="button button-primary" wire:click="accept({{ $offer->id_company_job_offer }})" wire:confirm="Setujui penawaran kerja ini? Persetujuan akan tercatat sebagai lamaran diterima untuk posisi tersebut.">Terima Penawaran</button><button type="button" class="button button-danger" wire:click="reject({{ $offer->id_company_job_offer }})" wire:confirm="Tolak penawaran kerja ini? Perusahaan akan mendapat notifikasi.">Tolak Penawaran</button></div>@else<p class="small-text muted"><strong>Dijawab:</strong> {{ $offer->responded_at ? \Carbon\Carbon::parse($offer->responded_at)->translatedFormat('d M Y, H:i') : '—' }}</p>@endif
                </article>
            @endforeach
        </section>
    @endif

    @if($freelanceOffers->isNotEmpty())
        <section class="panel-card job-offers-section"><div class="job-offers-section-heading"><h2>Penawaran Proyek Freelance Perusahaan</h2><span>{{ $freelanceOffers->count() }} proyek</span></div>
            @foreach($freelanceOffers as $offer)
                <article class="offer-card marketplace-offer-card" wire:key="freelance-offer-{{ $offer->id_freelance_offer }}">
                    <span class="teal-badge">KONTRAK PROYEK FREELANCE</span>
                    <div class="between"><div><h3>{{ $offer->project_title }}</h3><small>{{ $offer->company_name }} · {{ $offer->client_reference ?: 'Klien POLAR' }} · {{ $offer->offer_code }}</small></div><span class="pill {{ $offer->status === 'ACCEPTED' ? 'pill-teal' : ($offer->status === 'REJECTED' ? 'pill-blue' : 'pill-orange') }}">{{ ['SENT'=>'Menunggu Persetujuan','ACCEPTED'=>'Disetujui','REJECTED'=>'Ditolak'][$offer->status] ?? $offer->status }}</span></div>
                    <div class="marketplace-offer-meta">
                        <div class="jo-detail"><small>Nilai Proyek</small><strong>Rp {{ number_format((float)$offer->budget_amount,0,',','.') }}</strong></div>
                        <div class="jo-detail"><small>Jenis Proyek</small><strong>{{ ['WEBSITE'=>'Website','WEB_APP'=>'Web Application','MOBILE_APP'=>'Aplikasi Mobile','UI_UX'=>'UI/UX Design','API'=>'API / Backend','INTEGRATION'=>'Integrasi Sistem','OTHER'=>'Lainnya'][$offer->project_type] ?? $offer->project_type }}</strong></div>
                        <div class="jo-detail"><small>Durasi</small><strong>{{ $offer->estimated_duration }}</strong></div>
                        <div class="jo-detail"><small>Mulai</small><strong>{{ \Carbon\Carbon::parse($offer->start_date)->translatedFormat('d M Y') }}</strong></div>
                        <div class="jo-detail"><small>Target Selesai</small><strong>{{ \Carbon\Carbon::parse($offer->target_end_date)->translatedFormat('d M Y') }}</strong></div>
                        <div class="jo-detail"><small>Model Kerja</small><strong>{{ ['REMOTE'=>'Full Remote','HYBRID'=>'Hybrid','ONSITE'=>'On-site'][$offer->work_model] ?? $offer->work_model }} · {{ $offer->work_location ?: 'Lokasi fleksibel' }}</strong></div>
                    </div>
                    <div class="payment-row"><h3>Ringkasan Kebutuhan Klien</h3><p>{{ $offer->project_summary }}</p></div>
                    <div class="payment-row"><h3>Ruang Lingkup Pekerjaan</h3><p>{{ $offer->scope_of_work }}</p><p style="margin-top:7px"><strong>Di luar scope:</strong> {{ $offer->scope_exclusions }}</p></div>
                    <div class="payment-row"><h3>Deliverables yang Wajib Diserahkan</h3><div class="jo-pill-list">@foreach($offer->deliverables_list as $item)<span class="jo-pill">✓ {{ $item }}</span>@endforeach</div>@if(count($offer->technology_stack_list))<p style="margin-top:7px"><strong>Tech stack:</strong> {{ implode(', ', $offer->technology_stack_list) }}</p>@endif</div>
                    <div class="payment-row"><h3>Milestone &amp; Termin Pembayaran</h3><p>Invoice dibayar maksimal {{ $offer->payment_due_days }} hari sesuai termin yang disepakati.</p><div class="jo-milestones">@foreach($offer->milestones as $milestone)<div class="jo-milestone"><div><strong>{{ $milestone->milestone_order }}. {{ $milestone->milestone_title }}</strong><p>{{ $milestone->description }}@if($milestone->due_date)<br>Target: {{ \Carbon\Carbon::parse($milestone->due_date)->translatedFormat('d M Y') }}@endif</p></div><span>{{ number_format((float)$milestone->payment_percent,2,',','.') }}%<br>Rp {{ number_format((float)$offer->budget_amount*(float)$milestone->payment_percent/100,0,',','.') }}</span></div>@endforeach</div></div>
                    <div class="marketplace-offer-meta">
                        <div class="jo-detail"><small>Putaran Revisi</small><strong>{{ $offer->revision_rounds }} kali</strong></div>
                        <div class="jo-detail"><small>Masa Pemeriksaan</small><strong>{{ $offer->acceptance_period_days }} hari</strong></div>
                        <div class="jo-detail"><small>Garansi Bug</small><strong>{{ $offer->bugfix_warranty_days }} hari</strong></div>
                        <div class="jo-detail"><small>Dukungan</small><strong>{{ $offer->support_period_days }} hari</strong></div>
                        <div class="jo-detail"><small>Penawaran Dikirim</small><strong>{{ $offer->sent_at ? \Carbon\Carbon::parse($offer->sent_at)->translatedFormat('d M Y, H:i') : '—' }}</strong></div>
                        <div class="jo-detail"><small>Izin Portofolio</small><strong>{{ $offer->portfolio_permission ? 'Diizinkan setelah proyek dipublikasikan' : 'Perlu izin tertulis terpisah' }}</strong></div>
                    </div>
                    <div class="payment-row"><h3>Kewajiban Klien &amp; Kriteria Penerimaan</h3><p><strong>Materi/akses dari klien:</strong> {{ $offer->client_inputs }}</p><p style="margin-top:7px"><strong>Acceptance criteria:</strong> {{ $offer->acceptance_criteria }}</p></div>
                    <div class="payment-row"><h3>Ketentuan Komersial &amp; Legal</h3><p><strong>Perubahan scope:</strong> {{ $offer->change_request_terms }}</p><p style="margin-top:7px"><strong>Hak cipta/source code:</strong> {{ $offer->intellectual_property_terms }}</p><p style="margin-top:7px"><strong>Kerahasiaan:</strong> {{ $offer->confidentiality_terms }}</p><p style="margin-top:7px"><strong>Keamanan data:</strong> {{ $offer->security_terms }}</p><p style="margin-top:7px"><strong>Pengakhiran:</strong> {{ $offer->termination_terms }}</p><p style="margin-top:7px"><strong>Pajak/biaya:</strong> {{ $offer->tax_terms }}</p><p style="margin-top:7px"><strong>Komunikasi:</strong> {{ $offer->communication_terms }}</p><p style="margin-top:7px"><strong>Perselisihan:</strong> {{ $offer->dispute_terms }}</p></div>
                    <div class="feature-info-box">Persetujuan di POLAR mencatat penerimaan penawaran dan versi ketentuan proyek yang ditinjau. POLAR tidak menahan dana atau bertindak sebagai escrow. Untuk proyek besar/berisiko, mintalah kontrak jasa tertulis yang ditinjau kedua pihak sebelum pekerjaan dimulai.</div>
                    @if($offer->status==='SENT')
                        <div class="offer-actions"><button type="button" class="button button-primary" wire:click="acceptFreelance({{ $offer->id_freelance_offer }})" wire:confirm="Saya sudah membaca ruang lingkup, milestone, termin pembayaran, hak cipta, dan seluruh ketentuan. Setujui penawaran proyek freelance ini?">Setujui Kontrak Proyek</button><button type="button" class="button button-danger" wire:click="rejectFreelance({{ $offer->id_freelance_offer }})" wire:confirm="Tolak penawaran proyek freelance ini? Perusahaan akan mendapat notifikasi.">Tolak Penawaran</button></div>
                    @else
                        <p class="small-text muted"><strong>Jawaban:</strong> {{ $offer->responded_at ? \Carbon\Carbon::parse($offer->responded_at)->translatedFormat('d M Y, H:i') : '—' }} · <strong>Kode:</strong> {{ $offer->offer_code }}</p>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if($marketplaceRequests->isNotEmpty())
        <section class="panel-card job-offers-section" wire:poll.20s><div class="job-offers-section-heading"><h2>Permintaan Jasa Marketplace</h2><span>{{ $marketplaceRequests->count() }} permintaan</span></div>
            @foreach($marketplaceRequests as $request)
                @php
                    $requestStatus = strtoupper((string) $request->status);
                    $requestStatusLabel = match ($requestStatus) {
                        'REQUESTED' => 'Menunggu Respons Mahasiswa',
                        'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Diterima · Menunggu Pembayaran',
                        'IN_PROGRESS' => 'Sedang Dikerjakan',
                        'SUBMITTED_FOR_REVIEW' => 'Menunggu Pemeriksaan Pemesan',
                        'REVISION_REQUESTED' => 'Menunggu Revisi',
                        'COMPLETED' => 'Selesai',
                        'DECLINED', 'REJECTED' => 'Ditolak',
                        default => str_replace('_', ' ', $requestStatus),
                    };
                    $requestStatusClass = in_array($requestStatus, ['WAITING_PAYMENT', 'PENDING_PAYMENT', 'IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'COMPLETED'], true)
                        ? 'accepted'
                        : (in_array($requestStatus, ['DECLINED', 'REJECTED'], true) ? 'rejected' : '');
                @endphp
                <article class="offer-card marketplace-offer-card" wire:key="marketplace-request-{{ $request->id_marketplace_order }}">
                    <span class="teal-badge">PERMINTAAN JASA MARKETPLACE</span>
                    <div class="between">
                        <div><h3>{{ $request->service_title }}</h3><small>{{ $request->requester_name }} · {{ $request->order_code }}</small></div>
                        <span class="pill {{ $requestStatus === 'COMPLETED' ? 'pill-teal' : (in_array($requestStatus, ['DECLINED','REJECTED'], true) ? 'pill-blue' : 'pill-orange') }}">{{ $requestStatusLabel }}</span>
                    </div>
                    <div class="marketplace-offer-meta">
                        <div class="jo-detail"><small>Nilai Pesanan</small><strong>Rp {{ number_format((float) $request->amount, 0, ',', '.') }}</strong></div>
                        <div class="jo-detail"><small>Batas Pengerjaan</small><strong>{{ $request->deadline ? \Carbon\Carbon::parse($request->deadline)->translatedFormat('d M Y') : 'Belum ditentukan' }}</strong></div>
                        <div class="jo-detail"><small>Asal Pemesan</small><strong>{{ $request->buyer_type === 'COMPANY' ? 'Perusahaan' : ($request->buyer_type === 'CLIENT' ? 'Klien' : 'Mahasiswa') }}</strong></div>
                    </div>
                    <div class="payment-row">
                        <h3>Brief / Kebutuhan Pemesan</h3>
                        <p>{{ $request->brief }}</p>
                    </div>
                    @if(!empty($request->payment_status))
                        <div class="feature-info-box">
                            <strong>Status pembayaran:</strong>
                            @if(in_array(strtoupper((string) $request->payment_status), ['PAID','SUCCESS','SETTLEMENT'], true))
                                <span class="positive">Pembayaran berhasil diverifikasi Midtrans.</span>
                            @else
                                {{ strtoupper((string) $request->payment_status) }}
                            @endif
                            @if(!empty($request->payment_paid_at)) · Dibayar {{ \Carbon\Carbon::parse($request->payment_paid_at)->translatedFormat('d M Y H:i') }}@endif
                            @if(($request->payout_status ?? null) === 'PAID')
                                <br><strong class="positive">Pencairan berhasil.</strong> Referensi transfer: {{ $request->payout_reference ?: 'Belum dicatat' }}
                            @elseif(!empty($request->payout_status))
                                <br>Status pencairan: {{ str_replace('_',' ', $request->payout_status) }}
                            @endif
                        </div>
                    @endif
                    <p class="small-text muted"><strong>Diajukan:</strong> {{ $request->created_at ? \Carbon\Carbon::parse($request->created_at)->translatedFormat('d M Y, H:i') : '—' }}</p>

                    @if($requestStatus === 'REQUESTED')
                        <div class="offer-actions">
                            <button type="button" class="button button-primary" wire:click="acceptMarketplaceRequest({{ $request->id_marketplace_order }})" wire:loading.attr="disabled" wire:target="acceptMarketplaceRequest({{ $request->id_marketplace_order }})" wire:confirm="Terima permintaan jasa ini? Tagihan Midtrans akan dibuat dan dikirim kepada pemesan setelah kamu menerima.">Terima Permintaan</button>
                            <button type="button" class="button button-danger" wire:click="rejectMarketplaceRequest({{ $request->id_marketplace_order }})" wire:loading.attr="disabled" wire:target="rejectMarketplaceRequest({{ $request->id_marketplace_order }})" wire:confirm="Tolak permintaan jasa ini? Pemesan akan menerima pemberitahuan dan tidak dibuatkan tagihan.">Tolak Permintaan</button>
                        </div>
                    @elseif(in_array($requestStatus, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true))
                        <div class="feature-info-box">Kamu sudah menerima permintaan ini. Pemesan sekarang dapat menyelesaikan pembayaran melalui Midtrans. Proyek akan masuk tahap pengerjaan setelah pembayaran terverifikasi.</div>
                    @elseif(in_array($requestStatus, ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true))
                        <div class="offer-actions">
                            <a class="button button-soft button-small" href="{{ route('student.freelance', ['tab' => 'orders']) }}" wire:navigate>Buka Pesanan Marketplace</a>
                            <a class="button button-soft button-small" href="{{ route('student.projects') }}" wire:navigate>Buka Proyek Saya</a>
                        </div>
                    @elseif($requestStatus === 'COMPLETED')
                        <div class="job-offers-status-note">Pekerjaan telah disetujui pemesan. Status pembayaran Midtrans tetap tercatat di Pesanan &amp; Transaksi; proses pencairan mengikuti verifikasi rekening dan konfirmasi transfer admin.</div>
                    @elseif(in_array($requestStatus, ['DECLINED', 'REJECTED'], true))
                        <p class="small-text muted">Permintaan ini telah ditolak. Tidak ada tagihan pembayaran yang dibuat.</p>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if($offers->isEmpty() && $freelanceOffers->isEmpty() && $marketplaceRequests->isEmpty())
        <div class="job-offers-empty"><strong>Belum ada penawaran pada filter ini.</strong><br>Penawaran kerja dari perusahaan dan permintaan jasa dari Klien, Perusahaan, maupun Mahasiswa akan muncul di halaman ini.</div>
    @endif
</div>
