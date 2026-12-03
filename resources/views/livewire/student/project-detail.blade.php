<div class="polar-project-detail-page">
<style>.contact-profile-link{display:grid;place-items:center;overflow:hidden;color:inherit;text-decoration:none;cursor:pointer}.contact-profile-link img{width:100%;height:100%;object-fit:cover;display:block}.contact-profile-link [hidden]{display:none!important}</style>
    @once
        <link rel="stylesheet" href="{{ asset('css/polar-project-figma.css') }}">
        <link rel="stylesheet" href="{{ asset('css/polar-project-active.css') }}">
    @endonce

    <div class="project-backline">
        <a href="{{ route('student.projects') }}" wire:navigate>← Kembali ke Proyek Saya</a>
        <span class="project-breadcrumb-dot">•</span>
        @if ($order->status === 'COMPLETED')
            <span class="project-chip chip-success">● {{ $order->payment_status === 'PAID' ? 'Selesai &amp; Terbayar Penuh' : 'Proyek Selesai' }}</span>
            @if ($order->bap_number)<span class="project-chip">BAP: {{ $order->bap_number }}</span>@endif
            @if ($order->paid_at)<span class="project-chip">▣ {{ \Carbon\Carbon::parse($order->paid_at)->locale('id')->translatedFormat('d M Y') }}</span>@endif
        @else
            <span class="project-chip chip-teal">● {{ $order->status === 'REVISION' ? 'TAHAP REVIEW DELIVERABLE' : 'PROYEK BERJALAN' }}</span>
        @endif
    </div>

    <header class="project-detail-hero {{ $order->status === 'COMPLETED' ? 'completed-hero' : '' }}">
        <div class="project-hero-copy">
            <div class="project-hero-eyebrow">PROYEK MAHASISWA <span>•</span> <b>#{{ $projectCode }}</b> <span>•</span> <em>{{ $order->status === 'REVISION' ? 'TAHAP REVIEW DELIVERABLE' : ($order->status === 'COMPLETED' ? 'ARSIP PROYEK SELESAI' : 'PROYEK BERJALAN') }}</em></div>
            <h1>{{ $order->project_title }}</h1>
            <p class="project-hero-subtitle">
                @if ($order->status === 'COMPLETED')
                    {{ $order->client_organization ?: $order->client_name }}{{ $order->client_pic_name ? ' • '.$order->client_pic_name : '' }}
                @else
                    Klien: {{ $order->client_organization ?: $order->client_name }}
                    @if ($order->client_pic_name) <span>•</span> PIC: {{ $order->client_pic_name }}{{ $order->client_pic_position ? ' ('.$order->client_pic_position.')' : '' }} @endif
                @endif
            </p>
            @if ($order->conversion_course_code)
                <div class="project-academic-chip">✦ {{ $order->conversion_credits ?: '—' }} SKS Rekognisi Mata Kuliah {{ $order->conversion_course_title ?: $order->conversion_course_code }}</div>
            @endif
        </div>
        <div class="project-hero-amount">
            <small>{{ $order->status === 'COMPLETED' ? 'NILAI KONTRAK BERSIH' : ($order->escrow_status === 'LOCKED' ? 'NILAI ESCROW TERKUNCI' : 'NILAI KONTRAK') }}</small>
            <strong>{{ $order->net_amount !== null ? 'Rp '.number_format((float) $order->net_amount, 0, ',', '.') : $amount }}</strong>
            <span>{{ $order->escrow_status === 'DEMO_LOCKED' ? 'Data escrow simulasi' : (in_array($order->escrow_status, ['RELEASED','DEMO_RELEASED'], true) ? '● Dana dicairkan' : ($order->escrow_status === 'LOCKED' ? '● Dana tercatat terkunci' : ($order->payment_status === 'PAID' ? '● Pembayaran tercatat' : 'Status escrow belum tercatat'))) }}</span>
        </div>
        <div class="project-hero-meta">
            <span>▦ Klien: <b>{{ $order->client_organization ?: $order->client_name }}</b></span>
            @if ($order->client_pic_name)<span>♙ PIC: <b>{{ $order->client_pic_name }}</b></span>@endif
            <span>♙ Status: <b>{{ $escrowStatusLabel }}</b></span>
        </div>
    </header>

    @if ($successMessage)
        <div class="project-flash-success"><span>✓</span><div><strong>{{ $successMessage }}</strong><small>Pembaruan telah dicatat di POLAR.</small></div></div>
    @endif

    @if ($order->status === 'REVISION')
        <div class="project-detail-layout revision-layout">
            <main class="project-detail-main">
                @if ($activeTab !== 'tracking')
                    <nav class="project-detail-tabs">
                        <button type="button" wire:click="setTab('summary')" class="{{ $activeTab === 'summary' ? 'active' : '' }}">☷ Ringkasan Revisi <b>{{ $revisionItems->where('status', 'OPEN')->count() }} Aktif</b></button>
                        <button type="button" wire:click="setTab('previous')" class="{{ $activeTab === 'previous' ? 'active' : '' }}">▱ Berkas Pengajuan Sebelumnya <b>{{ $previousFiles->count() }} Berkas</b></button>
                    </nav>
                @endif

                @if ($activeTab === 'summary')
                    <section class="project-panel revision-request-panel">
                        <div class="revision-request-title">
                            <span class="project-alert-icon">▣</span>
                            <div><h2>Catatan Resmi Permintaan Revisi</h2><span class="project-red-tag">{{ $revision?->review_phase ?: 'TAHAP REVIEW TEKNIS' }}</span></div>
                        </div>
                        <div class="revision-time">◷ Diterima: {{ $revision?->requested_at ? \Carbon\Carbon::parse($revision->requested_at)->locale('id')->translatedFormat('D, d M Y, H:i') : 'Waktu belum dicatat' }} WIB</div>
                        <div class="revision-message-box">
                            <small>▢ Pesan Pengulas • {{ $revision?->requested_by_name ?: ($order->client_pic_name ?: $order->client_name) }}{{ $revision?->requested_by_role ? ' ('.$revision->requested_by_role.')' : '' }}</small>
                            <p>{{ $revision?->feedback_text ?: 'Belum ada catatan revisi dari klien.' }}</p>
                        </div>
                        <div class="revision-request-footer"><span>⚖ {{ $revision?->compliance_label ?: 'Ketentuan dan standar deliverable POLAR' }}</span><i>•</i><small>Revisi ke: {{ $revision?->revision_number ?: 1 }} dari kuota maks {{ $revision?->revision_limit ?: 3 }} kali</small></div>
                    </section>

                    <section class="project-panel revision-checklist-panel">
                        <div class="project-section-heading"><h2>☷ Checklist Poin-Poin Revisi Teknis</h2><span class="project-red-tag">{{ $revisionItems->where('status', 'OPEN')->count() }} Aktif</span></div>
                        <div class="project-checklist-summary"><div><strong>{{ $revisionPercent }}%</strong><small>{{ $revisionDone }} dari {{ $revisionItems->count() }} Selesai</small></div><div class="project-progress-track"><span style="width: {{ $revisionPercent }}%"></span></div></div>
                        <p class="project-helper">Centang item yang telah Anda perbaiki sebelum mengirim ulang berkas.</p>
                        @forelse ($revisionItems as $item)
                            <article class="revision-check-item {{ in_array($item->status, ['FIXED','DONE'], true) ? 'is-done' : '' }}">
                                <button type="button" class="revision-checkbox {{ in_array($item->status, ['FIXED','DONE'], true) ? 'checked' : '' }}" wire:click="toggleChecklistItem({{ $item->id_revision_item }})" aria-label="Tandai checklist" {{ $item->status === 'DONE' ? 'disabled' : '' }}>{{ in_array($item->status, ['FIXED','DONE'], true) ? '✓' : '' }}</button>
                                <div class="revision-check-copy"><div class="between"><strong>{{ $item->item_title }}</strong><span class="project-red-tag">{{ $item->priority ?: 'Prioritas' }}</span></div><p>{{ $item->description }}</p>
                                    @if ($item->endpoint_label || $item->module_label)<small>⌁ {{ $item->endpoint_label ?: '' }} <i>•</i> Modul: {{ $item->module_label ?: '—' }}</small>@endif
                                    @if ($item->status === 'DONE')<small class="project-verified-line">✓ Diverifikasi {{ $item->verified_by ? 'oleh '.$item->verified_by : 'oleh pihak peninjau' }}{{ $item->resolved_note ? ' • '.$item->resolved_note : '' }}</small>@elseif ($item->status === 'FIXED')<small class="project-ready-line">✓ Ditandai selesai oleh mahasiswa — menunggu verifikasi</small>@endif
                                </div>
                                @if ($item->status === 'DONE')<span class="project-done-tag">✓ Telah Diselesaikan</span>@endif
                            </article>
                        @empty
                            <div class="project-empty-inline">Belum ada checklist revisi yang dicatat untuk proyek ini.</div>
                        @endforelse
                    </section>

                    <section class="project-panel revision-submit-panel">
                        <div class="project-form-heading"><span class="project-upload-icon">⇧</span><div><h2>Formulir Pengajuan Ulang Revisi</h2><p>Lengkapi tautan repositori terbaru dan berkas pengujian sebelum submit kembali ke klien.</p></div><span class="project-version-tag">Versi Baru: v{{ ($latestSubmission->version_number ?? 1) + 1 }}</span></div>
                        <form wire:submit.prevent="submitRevision" class="revision-upload-form">
                            <label for="repositoryUrl">Link Repository GitHub &amp; Branch Perbaikan <em>*</em><small>Pastikan status repository Private/Organisasi POLAR</small></label>
                            <input id="repositoryUrl" type="url" wire:model="repositoryUrl" placeholder="https://github.com/organisasi/repository/tree/branch">
                            @error('repositoryUrl')<small class="project-field-error">{{ $message }}</small>@enderror
                            <label for="repositoryBranch">Nama Branch Perbaikan <em>*</em></label>
                            <input id="repositoryBranch" type="text" wire:model="repositoryBranch" placeholder="fix/jwt-auth-qrcode">
                            @error('repositoryBranch')<small class="project-field-error">{{ $message }}</small>@enderror
                            <label for="postmanUrl">Link Dokumentasi API / Postman Workspace Publik <em>*</em><small>Swagger UI / Postman Published Link</small></label>
                            <input id="postmanUrl" type="url" wire:model="postmanUrl" placeholder="https://documenter.getpostman.com/...">
                            @error('postmanUrl')<small class="project-field-error">{{ $message }}</small>@enderror
                            <label for="studentNote">Catatan Penjelasan Perbaikan Mahasiswa <em>*</em></label>
                            <textarea id="studentNote" rows="5" wire:model="studentNote" placeholder="Jelaskan perbaikan yang sudah dilakukan berdasarkan setiap catatan klien..."></textarea>
                            @error('studentNote')<small class="project-field-error">{{ $message }}</small>@enderror
                            @error('revision')<small class="project-field-error">{{ $message }}</small>@enderror
                            <label>Upload Berkas Pendukung (Laporan Unit Test / Postman Run Summary)</label>
                            <label class="project-dropzone"><span class="project-cloud-icon">☁</span><strong>Tarik &amp; Lepaskan berkas PDF atau Hasil Test Log</strong><small>Mendukung format PDF, ZIP, atau JSON log (Maksimal 15 MB)</small><span class="project-file-picker">♧ Pilih Berkas dari Komputer</span><input type="file" wire:model="supportingFile" accept=".pdf,.zip,.json,.log,.txt" hidden></label>
                            @error('supportingFile')<small class="project-field-error">{{ $message }}</small>@enderror
                            @if ($supportingFile)<div class="project-selected-file">▤ {{ $supportingFile->getClientOriginalName() }} <button type="button" wire:click="$set('supportingFile', null)">×</button></div>@endif
                            <div wire:loading wire:target="supportingFile" class="project-upload-progress">Mengunggah berkas...</div>
                            <div class="project-submit-footer"><span>◉ Dosen pembimbing akan menerima tembusan pengajuan ini</span><button class="project-primary-button" type="submit" wire:loading.attr="disabled" wire:target="submitRevision">➤ <span wire:loading.remove wire:target="submitRevision">Kirim Perbaikan &amp;<br> Ajukan Ulang</span><span wire:loading wire:target="submitRevision">Mengirim...</span></button></div>
                        </form>
                    </section>
                @elseif ($activeTab === 'previous')
                    <section class="project-panel previous-submission-hero">
                        <div class="previous-deliverable-icon">▣</div><div><h2>Deliverable Tahap 2:<br>Pengajuan Awal v1.0 &amp; Log Pengujian</h2><span class="project-status-pill status-review-request">DITINJAU &amp; DIMINTA REVISI TEKNIS</span><p>Arsip snapshot kode sumber, hasil otomasi pengujian API, dan artefak yang dikirimkan pada siklus submission pertama sebelum catatan revisi.</p></div>
                        <div class="previous-submission-date"><small>Waktu Pengiriman Submission</small><strong>{{ $previousSubmissions->last()?->submitted_at ? \Carbon\Carbon::parse($previousSubmissions->last()->submitted_at)->locale('id')->translatedFormat('d F Y, H:i') : 'Waktu belum dicatat' }} WIB</strong></div>
                    </section>
                    <section class="project-panel archived-files-panel">
                        <div class="project-section-heading"><h2>▣ Daftar Berkas &amp; Artefak Tersimpan (v1.0)</h2><small>Total {{ $previousFiles->count() }} Artefak Submission</small></div>
                        @forelse ($previousFiles as $file)
                            <article class="archived-file-card"><span class="archive-file-icon">{{ str_contains(strtolower($file->mime_type ?? ''), 'pdf') ? '▤' : (str_contains(strtolower($file->file_name), '.mp4') ? '▷' : '⌘') }}</span><div><strong>{{ $file->file_label ?: $file->file_name }}</strong><div class="archive-file-tags"><span>{{ $file->mime_type ?: 'File' }}</span>@if ($file->verification_status)<b>{{ $file->verification_status }}</b>@endif</div><small>{{ $file->file_name }}</small>@if ($file->uploaded_at)<small>Diunggah: {{ \Carbon\Carbon::parse($file->uploaded_at)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</small>@endif</div>@if ($file->file_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($file->file_path) }}" target="_blank" rel="noopener">Lihat Berkas ↗</a>@else<span class="project-demo-file-tag">Metadata arsip</span>@endif</article>
                        @empty
                            <div class="project-empty-inline">Belum ada arsip berkas submission pada database.</div>
                        @endforelse
                    </section>
                    @foreach ($previousSubmissions as $submission)
                        <section class="project-panel student-note-panel"><div class="project-section-heading"><h2>▧ Catatan Mahasiswa Saat Pengajuan Sebelumnya (v{{ $submission->version_number }})</h2><small>Disertakan saat submit v{{ $submission->version_number }}</small></div><blockquote>{{ $submission->student_note ?: 'Tidak ada catatan yang disimpan.' }}</blockquote></section>
                    @endforeach
                    <section class="project-panel audit-panel"><div class="project-section-heading"><h2>⌁ Audit Trail &amp; Kronologi Status Pengajuan</h2><span class="project-version-tag">Siklus Deliverable {{ $revision?->revision_number ?: 1 }}</span></div>@forelse ($history as $index => $entry)<div class="project-audit-row"><span class="audit-node {{ str_contains($entry->status, 'REVISION') ? 'audit-warning' : '' }}">{{ str_contains($entry->status, 'REVISION') ? '!' : '✓' }}</span><div><div class="between"><strong>Langkah {{ $index + 1 }}: {{ str($entry->status)->replace('_', ' ')->title() }}</strong><span>{{ \Carbon\Carbon::parse($entry->changed_at)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span></div><p>{{ $entry->notes ?: 'Status pengajuan diperbarui.' }}</p></div></div>@empty<p class="project-muted">Belum ada audit trail.</p>@endforelse</section>
                    <div class="project-bottom-actions"><span>◉ Seluruh riwayat berkas tercatat permanen di ledger audit POLAR Polinela</span><button type="button" wire:click="setTab('summary')" class="project-primary-button">← Beralih ke Form Revisi</button></div>
                @else
                    <section class="project-panel revision-success-panel"><span class="revision-success-icon">✓</span><div><h2>Perbaikan Berhasil Dikirim &amp; Sedang Ditinjau Klien</h2><span class="project-status-pill status-in-review">● Status: Menunggu Peninjauan Klien (In Review)</span><p>Berkas revisi versi {{ $latestSubmission->version_number ?? 'baru' }} (Branch <b>{{ $latestSubmission->repository_branch ?? '—' }}</b>) telah berhasil diteruskan ke {{ $order->client_pic_name ?: $order->client_name }} dan ditembuskan kepada dosen pembimbing. Klien memiliki SLA peninjauan maksimal 3×24 jam untuk meninjau deliverable.</p><small>◷ Waktu Pengiriman: {{ $latestSubmission?->submitted_at ? \Carbon\Carbon::parse($latestSubmission->submitted_at)->locale('id')->translatedFormat('d M Y, H:i') : '—' }} WIB <i>•</i> Revisi Kuota: {{ $revision?->revision_number ?: 1 }} dari {{ $revision?->revision_limit ?: 3 }} Digunakan</small></div></section>
                    <section class="project-panel tracking-panel"><div class="project-section-heading"><h2>⌕ Status Pengajuan &amp; Tracking Revisi</h2><span class="project-success-tag">{{ $revisionDone }}/{{ $revisionItems->count() }} Checklist</span></div><div class="tracking-progress-title"><strong>Ringkasan Revisi Selesai</strong><b>{{ $revisionPercent }}%</b></div><div class="project-progress-track"><span style="width:{{ $revisionPercent }}%"></span></div><div class="project-section-heading"><h2>⌁ Timeline &amp; SLA Peninjauan Klien (Tracking Progress)</h2><small>SLA Berlaku: 72 Jam</small></div><div class="tracking-timeline">@foreach ($submissionTimeline as $step)<article class="tracking-step {{ $step->done ? 'step-done' : '' }}"><span>{{ $step->done ? '✓' : '◷' }}</span><div><strong>{{ $step->title }}</strong><p>{{ $step->description }}</p><small>{{ $step->time ? \Carbon\Carbon::parse($step->time)->locale('id')->translatedFormat('d M Y, H:i') : 'Menunggu pembaruan' }}</small></div></article>@endforeach</div></section>
                    <section class="project-panel archived-files-panel"><div class="project-section-heading"><h2>▤ Ringkasan Berkas Revisi yang Dikirim (v{{ $latestSubmission->version_number ?? '—' }})</h2><span class="project-success-tag">Submission Berhasil</span></div><div class="revision-link-grid"><article><strong>⌘ Repository GitHub</strong><small>{{ $latestSubmission->repository_branch ?? 'Branch' }}</small><a href="{{ $latestSubmission->repository_url ?? '#' }}" target="_blank" rel="noopener">Lihat Repository ↗</a></article><article><strong>▧ Dokumentasi API / Postman</strong><small>Dokumentasi deliverable revisi</small><a href="{{ $latestSubmission->postman_url ?? '#' }}" target="_blank" rel="noopener">Buka Workspace ↗</a></article></div><div class="revision-student-note"><strong>▤ Catatan Mahasiswa yang Dikirim:</strong><p>{{ $latestSubmission->student_note ?? '—' }}</p></div>@foreach ($submissionFiles as $file)<div class="project-selected-file">▤ {{ $file->file_name }} @if ($file->file_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($file->file_path) }}" target="_blank">Lihat</a>@endif</div>@endforeach</section>
                    <div class="project-bottom-actions"><a href="{{ route('student.projects') }}" wire:navigate>← Kembali ke Proyek Saya</a><a href="{{ route('student.messages') }}" wire:navigate class="project-button-teal">▣ Hubungi PIC Klien via Chat</a></div>
                @endif
            </main>

            <aside class="project-detail-aside">
                <section class="project-side-card escrow-side-card"><div class="project-side-title"><span>●</span><h2>Escrow<br>Guarantee POLAR</h2><b>{{ $order->escrow_bank_name ?: ($order->escrow_provider ?: 'Escrow POLAR') }}</b></div><div class="escrow-amount-box"><small>Nilai Termin {{ $order->status === 'REVISION' ? 'Tertahan' : 'Kontrak' }}</small><strong>{{ $order->escrow_amount !== null ? 'Rp '.number_format((float) $order->escrow_amount, 0, ',', '.') : 'Belum dicatat' }}</strong><small>{{ $order->escrow_percent !== null ? number_format((float) $order->escrow_percent, 0).'% Terjamin' : $escrowStatusLabel }}</small><p>Dana dan status transaksi ditampilkan berdasarkan catatan pembayaran/escrow yang tersedia pada sistem POLAR.</p></div>@if (in_array($order->escrow_status, ['DEMO_LOCKED','DEMO_RELEASED'], true))<small class="project-demo-warning">Data simulasi lokal — bukan transaksi bank atau Midtrans.</small>@endif<p class="escrow-risk-note">◈ Bebas risiko pemotongan sepihak oleh klien sesuai ketentuan dan proses verifikasi POLAR.</p></section>

                @if ($order->status === 'REVISION')
                    <section class="project-side-card contact-side-card"><h2>Kontak &amp; Ruang Diskusi</h2><article class="project-contact-person">@if(!empty($clientProfileUrl))<a class="contact-avatar contact-profile-link" href="{{ $clientProfileUrl }}" aria-label="Lihat profil {{ $order->client_pic_name ?: $order->client_name }}">@if($clientPhotoUrl)<img src="{{ $clientPhotoUrl }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ collect(preg_split('/\s+/', trim($order->client_pic_name ?: $order->client_name)))->filter()->take(2)->map(fn($x)=>mb_strtoupper(mb_substr($x,0,1)))->implode('') }}</span>@else{{ collect(preg_split('/\s+/', trim($order->client_pic_name ?: $order->client_name)))->filter()->take(2)->map(fn($x)=>mb_strtoupper(mb_substr($x,0,1)))->implode('') }}@endif</a>@else<span class="contact-avatar">{{ collect(preg_split('/\s+/', trim($order->client_pic_name ?: $order->client_name)))->filter()->take(2)->map(fn($x)=>mb_strtoupper(mb_substr($x,0,1)))->implode('') }}</span>@endif<div><strong>@if(!empty($clientProfileUrl))<a href="{{ $clientProfileUrl }}" style="color:inherit;text-decoration:none">{{ $order->client_pic_name ?: $order->client_name }}</a>@else{{ $order->client_pic_name ?: $order->client_name }}@endif</strong><small>{{ $order->client_pic_position ?: 'PIC Klien' }} • {{ $order->client_organization ?: $order->client_name }}</small><em>● Kontak proyek</em></div><a href="{{ route('student.messages') }}" wire:navigate class="project-contact-button">▣ Buka Ruang Diskusi / Chat Klien</a></article>@if ($order->supervisor_name)<article class="project-contact-person lecturer-person"><span class="contact-avatar">♙</span><div><strong>{{ $order->supervisor_name }}</strong><small>Dosen Pembimbing</small><em>Narahubung akademik</em></div><a href="{{ route('student.messages') }}" wire:navigate class="project-contact-button secondary">Konsultasi Revisi ke Dosen</a></article>@endif</section>
                    <section class="project-side-card student-rights-card"><h2>♧ Perlindungan Hak Mahasiswa</h2><p>Sesuai Peraturan Rektor Polinela &amp; Standar SPK Mitra Industri:</p><ul><li><b>Scope-Creep Guard:</b> Permintaan di luar SPK awal berhak ditolak atau dikonversi menjadi kontrak addendum berbayar.</li><li><b>Batas Review Klien:</b> Klien memiliki waktu maks 3×24 jam untuk memverifikasi ulang setelah revisi Anda.</li><li><b>Bantuan Advokasi Kampus:</b> Tim BAAK &amp; Jurusan siap mendampingi mediasi apabila terdapat sengketa kriteria deliverable.</li></ul><a href="#project-policy">♧ Pelajari SOP Sengketa Proyek Vokasi</a></section>
                @else
                    <section class="project-side-card payout-side-card"><h2>▣ Status Escrow BNI <span>{{ $escrowStatusLabel }}</span></h2><div class="payout-summary"><small>Nominal Kontrak</small><strong>{{ $amount }}</strong><small>Biaya Platform POLAR</small><b>{{ $order->platform_fee_amount !== null ? 'Rp '.number_format((float) $order->platform_fee_amount,0,',','.') : 'Belum dicatat' }}</b><small>Total Dana Diterima</small><strong>{{ $order->net_amount !== null ? 'Rp '.number_format((float) $order->net_amount,0,',','.') : 'Belum dicatat' }}</strong></div><div class="bank-account-card"><b>▣ {{ $order->payout_bank_name ?: 'Rekening Mahasiswa' }}</b><p>No. Rek: {{ $order->payout_account_masked ?: 'Belum terdaftar' }}<br>a.n. {{ $order->payout_account_name ?: 'Belum dicatat' }}</p>@if ($order->paid_at)<small>Dicairkan / dibayar: {{ \Carbon\Carbon::parse($order->paid_at)->locale('id')->translatedFormat('d M Y, H:i') }}</small>@endif</div><a class="project-side-download" href="{{ route('student.project-detail', ['order' => $order->id_order]) }}?tab=payment" wire:navigate>▣ Lihat Bukti Pembayaran &amp; BAP</a></section>
                    @if ($reviews)
                        <section class="project-side-card client-review-side"><h2>Ulasan Mitra/Klien <span>★ {{ number_format((float) $reviews->rating,1) }}</span></h2><blockquote>“{{ $reviews->review }}”</blockquote><strong>{{ $reviews->reviewer_name }}</strong><small>Pemberi kerja / Klien</small></section>
                    @endif
                    <section class="project-side-card academic-side-card"><h2>♧ Rekognisi SIAKAD</h2><span>{{ $order->academic_status ?: 'Status rekognisi belum dicatat' }}</span><strong>{{ $order->conversion_course_code ?: 'Mata kuliah belum ditentukan' }} — {{ $order->conversion_course_title ?: '—' }}</strong><small>Bobot: {{ $order->conversion_credits ?: '—' }} SKS · {{ $order->conversion_semester ?: 'Semester belum dicatat' }}</small>@if ($order->supervisor_name)<p>Dosen Pembimbing: <b>{{ $order->supervisor_name }}</b></p>@endif</section>
                @endif
            </aside>
        </div>
    @elseif ($order->status === 'COMPLETED')
        <div class="completed-project-layout">
            <div class="completed-main-column">
                <nav class="project-detail-tabs completed-tabs"><button type="button" wire:click="setTab('summary')" class="{{ $activeTab === 'summary' ? 'active' : '' }}">▧ Ringkasan &amp; Feedback Klien</button><button type="button" wire:click="setTab('payment')" class="{{ $activeTab === 'payment' ? 'active' : '' }}">▣ Bukti Pembayaran &amp; BAP</button></nav>
                @if ($activeTab === 'summary')
                    <h2 class="completed-section-title">▣ Ringkasan Hasil &amp; Feedback Klien <span class="project-success-tag">Proyek Selesai &amp; Lulus Verifikasi</span></h2>
                    <section class="project-panel result-summary-panel"><h3>▤ Ringkasan Hasil Pengerjaan Proyek</h3><p>{{ $order->project_summary ?: 'Ringkasan hasil proyek belum diisi.' }}</p><small>♧ Arsip proyek resmi dan berkas tersimpan sesuai catatan yang tersedia di POLAR.</small><div class="project-result-features"><article><b>Integrasi / Teknologi</b><strong>{{ $order->project_channel ?: 'Informasi proyek' }}</strong><small>Deliverable proyek</small></article><article><b>Hasil Pengerjaan</b><strong>{{ $order->project_title }}</strong><small>Dokumentasi dan hasil kerja</small></article><article><b>Nilai Kontrak</b><strong>{{ $amount }}</strong><small>Nilai pesanan</small></article></div></section>
                    <section class="project-panel review-panel"><div class="project-section-heading"><h3>✧ Ulasan Resmi Mitra &amp; Penilaian Rubrik</h3><span class="project-rating">{{ $reviews ? str_repeat('★', (int) $reviews->rating) : 'Belum ada rating' }} @if ($reviews) {{ number_format((float) $reviews->rating,1) }}/5.0 @endif</span></div>@if ($reviews)<blockquote>“{{ $reviews->review ?: 'Tidak ada komentar tambahan.' }}”</blockquote><div class="reviewer-line"><span>{{ collect(preg_split('/\s+/', trim($reviews->reviewer_name)))->filter()->take(2)->map(fn($x)=>mb_strtoupper(mb_substr($x,0,1)))->implode('') }}</span><div><b>{{ $reviews->reviewer_name }}</b><small>Klien / Pemberi Kerja</small></div></div>@else<p class="project-muted">Ulasan klien belum tersedia.</p>@endif
                        @if ($rubrics->count())<h4>Penilaian Rubrik Kinerja Mahasiswa</h4><div class="review-rubric-grid">@foreach ($rubrics as $rubric)<article><div><span>{{ $rubric->criterion_name }}</span><b>{{ number_format((float) $rubric->score_percent,0) }}% {{ $rubric->grade_label ? '('.$rubric->grade_label.')' : '' }}</b></div><div class="rubric-track"><span style="width:{{ max(0,min(100,(float)$rubric->score_percent)) }}%"></span></div></article>@endforeach</div>@else<p class="project-muted">Rubrik penilaian belum dicatat.</p>@endif
                    </section>
                    <section class="project-panel academic-recognition-panel"><div class="project-section-heading"><h3>♧ Rekognisi Akademik &amp; Capaian Pembelajaran</h3><span class="project-success-tag">{{ $order->academic_status ?: 'Status belum dicatat' }}</span></div><div class="recognition-course-box"><span>{{ $order->conversion_course_code ?: 'MATA KULIAH' }}</span><b>{{ $order->conversion_grade ?: 'Nilai belum dicatat' }}</b><strong>{{ $order->conversion_course_title ?: 'Mata kuliah konversi belum dicatat' }}</strong><small>Bobot {{ $order->conversion_credits ?: '—' }} SKS • {{ $order->conversion_semester ?: 'Semester belum dicatat' }}</small></div><p><b>Catatan Dosen Pembimbing ({{ $order->supervisor_name ?: 'Belum ditentukan' }}):</b> {{ $order->supervisor_note ?: 'Catatan dosen pembimbing belum tersedia.' }}</p></section>
                    <div class="project-detail-bottom"><a href="{{ route('student.messages') }}" wire:navigate class="project-button-soft">▣ Hubungi Klien / Diskusi Lanjutan</a><button type="button" onclick="window.print()" class="project-primary-button">▤ Ekspor Ringkasan &amp; Ulasan (.PDF)</button></div>
                @else
                    <h2 class="completed-section-title">▣ Bukti Pembayaran &amp; Berita Acara Pemeriksaan (BAP) <span class="project-success-tag">{{ $order->bap_status ?: 'Dokumen belum dicatat' }}</span></h2>
                    <section class="project-panel escrow-paid-panel"><div><span class="escrow-paid-icon">✓</span><div><h3>Pencairan Escrow / Pembayaran Proyek</h3><small>Ref Transaksi: {{ $paymentRows->last()->gateway_transaction_id ?? 'Belum tersedia' }}</small></div></div><div><small>Nominal Diterima Mahasiswa</small><strong>{{ $order->net_amount !== null ? 'Rp '.number_format((float) $order->net_amount,0,',','.') : $amount }}</strong></div></section>
                    <section class="project-panel bap-doc-panel"><div class="project-section-heading"><h3>▤ Lembar Berita Acara Pemeriksaan (BAP) Resmi &amp; Pengesahan</h3><span class="project-success-tag">{{ $order->bap_status ?: 'Belum diverifikasi' }}</span></div>@forelse ($completionDocs->where('document_type', 'BAP') as $doc)<h4>{{ $doc->document_name }}</h4><div class="bap-document-meta"><span>{{ $doc->document_number ?: $order->bap_number ?: 'Nomor dokumen belum dicatat' }}</span><span>{{ $doc->verification_status ?: 'Status belum dicatat' }}</span></div><div class="bap-signers"><span>♙ {{ $doc->signed_by_one ?: 'Penandatangan 1 belum dicatat' }}</span><span>♙ {{ $doc->signed_by_two ?: 'Penandatangan 2 belum dicatat' }}</span></div>@if ($doc->file_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($doc->file_path) }}" target="_blank" class="project-button-soft">Pratinjau / Unduh BAP</a>@endif@empty<p class="project-muted">Dokumen BAP resmi belum diunggah.</p>@endforelse</section>
                    <section class="project-panel invoice-panel"><h3>▤ Rincian Tagihan &amp; Pembebasan Pajak</h3><div><span>Honorarium Pengembangan Proyek</span><b>{{ $amount }}</b></div><div><span>{{ $order->platform_fee_label ?: 'Biaya Platform Layanan POLAR' }}</span><b>{{ $order->platform_fee_amount !== null ? 'Rp '.number_format((float)$order->platform_fee_amount,0,',','.') : 'Belum dicatat' }}</b></div><div><span>{{ $order->tax_label ?: 'Pajak Penghasilan' }}</span><b>{{ $order->tax_amount !== null ? 'Rp '.number_format((float)$order->tax_amount,0,',','.') : 'Belum dicatat' }}</b></div><div class="invoice-total"><strong>Total Diterima Mahasiswa (Nett)</strong><b>{{ $order->net_amount !== null ? 'Rp '.number_format((float)$order->net_amount,0,',','.') : 'Belum dicatat' }}</b></div></section>
                    <section class="project-panel ledger-panel"><h3>⌘ Audit Trail Ledger / Pembayaran POLAR</h3>@forelse ($walletTransactions as $transaction)<article><span>●</span><div><div class="between"><b>{{ str($transaction->type)->replace('_',' ')->title() }}</b><small>{{ \Carbon\Carbon::parse($transaction->created_at)->locale('id')->translatedFormat('d M Y, H:i') }} WIB</small></div><p>{{ $transaction->description ?: 'Mutasi saldo tercatat.' }}</p><strong>{{ 'Rp '.number_format((float)$transaction->amount,0,',','.') }}</strong></div></article>@empty<p class="project-muted">Belum ada mutasi wallet yang tercatat untuk pesanan ini. Riwayat pembayaran gateway:</p>@foreach ($paymentRows as $payment)<article><span>●</span><div><div class="between"><b>{{ $payment->payment_method ?: 'Metode pembayaran' }} — {{ $payment->status }}</b><small>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->locale('id')->translatedFormat('d M Y, H:i') : 'Tanggal belum dicatat' }}</small></div><p>Ref: {{ $payment->gateway_transaction_id ?: 'Belum tersedia' }}</p><strong>Rp {{ number_format((float)$payment->amount,0,',','.') }}</strong></div></article>@endforeach @endforelse</section>
                    <div class="project-detail-bottom"><a href="{{ route('student.projects') }}" wire:navigate class="project-button-soft">← Kembali ke Proyek Saya</a><button type="button" onclick="window.print()" class="project-primary-button">▤ Cetak / Simpan Bukti (.PDF)</button></div>
                @endif
            </div>
            <aside class="project-detail-aside completed-aside">
                <section class="project-side-card escrow-side-card"><div class="project-side-title"><span>●</span><h2>Status<br>Escrow POLAR</h2><b>{{ $escrowStatusLabel }}</b></div><div class="payout-summary"><small>Nominal Kontrak</small><strong>{{ $amount }}</strong><small>Biaya Platform POLAR</small><b>{{ $order->platform_fee_amount !== null ? 'Rp '.number_format((float)$order->platform_fee_amount,0,',','.') : 'Belum dicatat' }}</b><small>Total Dana Diterima</small><strong>{{ $order->net_amount !== null ? 'Rp '.number_format((float)$order->net_amount,0,',','.') : 'Belum dicatat' }}</strong></div><a class="project-side-download" wire:click="setTab('payment')" href="#payment" onclick="return false">← Lihat Bukti Pembayaran &amp; BAP</a></section>
                @if ($reviews)<section class="project-side-card client-review-side"><h2>Ulasan Mitra/Klien <span>★ {{ number_format((float) $reviews->rating,1) }}</span></h2><blockquote>“{{ $reviews->review }}”</blockquote><strong>{{ $reviews->reviewer_name }}</strong></section>@endif
                <section class="project-side-card academic-side-card"><h2>♧ Rekognisi SIAKAD</h2><span>{{ $order->academic_status ?: 'Belum tersinkronisasi' }}</span><strong>{{ $order->conversion_course_code ?: 'Mata kuliah belum dicatat' }} — {{ $order->conversion_course_title ?: '' }}</strong><small>Bobot: {{ $order->conversion_credits ?: '—' }} SKS · {{ $order->conversion_semester ?: 'Semester belum dicatat' }}</small><p>Dosen Pembimbing: <b>{{ $order->supervisor_name ?: 'Belum ditentukan' }}</b></p></section>
            </aside>
        </div>
    @elseif (in_array(strtoupper((string) $order->status), ['IN_PROGRESS', 'ACTIVE', 'PROCESSING', 'WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'], true))
        @include('livewire.student.project-in-progress')
    @else
        <section class="project-panel unsupported-project-state"><h2>Detail proyek</h2><p>Status pesanan saat ini: {{ str($order->status)->replace('_',' ')->title() }}. Informasi dasar pesanan tetap tersedia. Silakan kembali ke daftar proyek untuk memantau pembaruan berikutnya.</p><a href="{{ route('student.projects') }}" wire:navigate>Kembali ke Proyek Saya</a></section>
    @endif
</div>
