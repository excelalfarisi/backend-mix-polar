@php
    $statusKey = strtoupper((string) $order->status);
    $statusLabel = match ($statusKey) {
        'WAITING_CONFIRMATION' => 'Menunggu Konfirmasi Klien',
        'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Menunggu Pembayaran',
        default => 'Proses Pengerjaan',
    };
    $deadlineLabel = $order->deadline
        ? \Illuminate\Support\Carbon::parse($order->deadline)->locale('id')->translatedFormat('d M Y')
        : 'Belum ditentukan';
    $currentStage = $progress->current_stage ?? null;
    $totalStages = (int) ($progress->total_stages ?? 0);
    $hasProgress = $progress !== null;
@endphp

<div class="project-active-page">
    <style>.project-active-client-profile-link{display:grid;place-items:center;color:inherit;text-decoration:none}.project-active-client-avatar img{width:100%;height:100%;display:block;object-fit:cover;border-radius:50%}.project-active-client-avatar{overflow:hidden}.project-active-client-name-link{color:inherit;text-decoration:none}.project-active-client-name-link:hover{text-decoration:underline}</style>
    <div class="project-active-statusbar">
        <div>
            <span class="project-active-eyebrow">PORTAL MAHASISWA VOKASI <i>•</i> PROYEK SAYA</span>
            <h2>Detail &amp; Pemantauan Proyek</h2>
            <p>Pantau ruang lingkup pekerjaan, progres, tenggat, dan komunikasi bersama mitra industri.</p>
        </div>
        <span class="project-active-status-pill {{ $statusKey === 'IN_PROGRESS' ? 'is-running' : 'is-waiting' }}"><i></i>{{ $statusLabel }}</span>
    </div>

    <section class="project-active-hero">
        <div class="project-active-hero-main">
            <div class="project-active-code-row">
                <span class="project-active-code">#{{ $projectCode }}</span>
                <span class="project-active-dot">•</span>
                <span>{{ $order->project_channel ?: 'Proyek freelance / MBKM' }}</span>
            </div>
            <h1>{{ $order->project_title }}</h1>
            <p class="project-active-client">Mitra / Klien: <strong>{{ $order->client_organization ?: $order->client_name }}</strong></p>
            @if ($order->client_pic_name)
                <p class="project-active-pic">PIC proyek: {{ $order->client_pic_name }}{{ $order->client_pic_position ? ' · '.$order->client_pic_position : '' }}</p>
            @endif
        </div>
        <div class="project-active-contract">
            <small>NILAI KONTRAK</small>
            <strong>{{ $amount }}</strong>
            <span>{{ $order->escrow_status ? $escrowStatusLabel : 'Status escrow belum tercatat' }}</span>
        </div>
        <div class="project-active-hero-foot">
            <span>▦ ID Proyek <b>{{ $projectCode }}</b></span>
            <span>◷ Tenggat <b>{{ $deadlineLabel }}</b></span>
            <span>♧ Mitra <b>{{ $order->client_organization ?: $order->client_name }}</b></span>
        </div>
    </section>

    <section class="project-active-cover-card">
        <div class="project-active-cover-visual">
            @if ($projectCoverImage)
                <img src="{{ $projectCoverImage->temporaryUrl() }}" alt="Pratinjau gambar proyek">
            @elseif ($projectCoverAvailable)
                <img src="{{ route('student.project-cover', ['order' => $order->id_order]) }}" alt="{{ $projectCoverCaption ?: $order->project_title }}">
            @else
                <div class="project-active-cover-placeholder">
                    <span class="project-cover-orbit project-cover-orbit-one"></span>
                    <span class="project-cover-orbit project-cover-orbit-two"></span>
                    <div class="project-cover-placeholder-content"><span class="project-cover-icon">✦</span><small>DOKUMENTASI PROYEK</small><strong>{{ $order->project_title }}</strong><em>Tambahkan foto hasil pekerjaan untuk memperkaya detail proyek</em></div>
                </div>
            @endif
            @if ($savedProjectCoverCaption && ! $projectCoverImage)
                <div class="project-active-cover-caption">{{ $savedProjectCoverCaption }}</div>
            @endif
        </div>
        <div class="project-active-cover-tools">
            <div><strong>Visual &amp; Dokumentasi Proyek</strong><small>Unggah foto lokasi, desain, tampilan aplikasi, atau hasil pekerjaan yang relevan. JPG, PNG, WebP · maksimal 5 MB.</small></div>
            <div class="project-active-cover-upload">
                <label class="project-cover-file-picker">▧ Pilih Gambar<input type="file" wire:model="projectCoverImage" accept="image/jpeg,image/png,image/webp"></label>
                <button type="button" wire:click="saveProjectCover" wire:loading.attr="disabled" wire:target="saveProjectCover,projectCoverImage" class="project-cover-save">Simpan Gambar</button>
                @if ($projectCoverAvailable)<button type="button" wire:click="removeProjectCover" wire:confirm="Hapus gambar cover proyek ini?" class="project-cover-remove">Hapus</button>@endif
            </div>
            <input class="project-cover-caption-input" type="text" wire:model="projectCoverCaption" maxlength="180" placeholder="Keterangan gambar (opsional)">
            @error('projectCoverImage')<small class="project-cover-error">{{ $message }}</small>@enderror
            @error('projectCoverCaption')<small class="project-cover-error">{{ $message }}</small>@enderror
            <div wire:loading wire:target="projectCoverImage" class="project-cover-uploading">Mengunggah gambar...</div>
        </div>
    </section>

    <div class="project-active-grid">
        <main class="project-active-main">
            <section class="project-active-card project-active-progress-card">
                <div class="project-active-card-heading">
                    <div><span class="project-active-section-icon">◷</span><div><h3>Progres Pengerjaan</h3><p>Pembaruan progres berdasarkan catatan proyek.</p></div></div>
                    @if ($hasProgress)
                        <strong class="project-active-percent">{{ $progressPercent }}%</strong>
                    @else
                        <span class="project-active-unrecorded">Belum diperbarui</span>
                    @endif
                </div>
                <div class="project-active-progress-track"><span style="width: {{ $hasProgress ? $progressPercent : 0 }}%"></span></div>
                <div class="project-active-progress-meta">
                    <span>{{ $currentStage ?: 'Tahap pengerjaan belum dicatat' }}</span>
                    <span>{{ $totalStages > 0 ? 'Total '.$totalStages.' tahap' : 'Tahapan belum ditentukan' }}</span>
                </div>
                @if ($progress?->progress_note)
                    <div class="project-active-progress-note"><b>Catatan progres:</b> {{ $progress->progress_note }}</div>
                @elseif (! $hasProgress)
                    <div class="project-active-info-note">Belum ada pembaruan progres dari PIC proyek. Informasi akan tampil di sini setelah progres dicatat.</div>
                @endif
            </section>

            <section class="project-active-card">
                <div class="project-active-card-heading">
                    <div><span class="project-active-section-icon">▤</span><div><h3>Ringkasan &amp; Ruang Lingkup Proyek</h3><p>Informasi pekerjaan sesuai data pesanan dan metadata proyek.</p></div></div>
                </div>
                <p class="project-active-summary">{{ $order->project_summary ?: 'Ringkasan pekerjaan belum dicatat oleh mitra. Silakan gunakan ruang diskusi untuk mengonfirmasi detail ruang lingkup dan target deliverable.' }}</p>
                <div class="project-active-facts">
                    <article><small>MITRA / KLIEN</small><strong>{{ $order->client_organization ?: $order->client_name }}</strong></article>
                    <article><small>KANAL / BIDANG</small><strong>{{ $order->project_channel ?: 'Belum dicatat' }}</strong></article>
                    <article><small>BATAS PENGERJAAN</small><strong>{{ $deadlineLabel }}</strong></article>
                    <article><small>NILAI PESANAN</small><strong>{{ $amount }}</strong></article>
                </div>
            </section>

            <section class="project-active-card">
                <div class="project-active-card-heading">
                    <div><span class="project-active-section-icon">⌁</span><div><h3>Aktivitas &amp; Riwayat Status</h3><p>Jejak perubahan status proyek yang tercatat di POLAR.</p></div></div>
                </div>
                <div class="project-active-timeline">
                    @forelse ($history as $event)
                        <article class="project-active-timeline-item">
                            <span class="project-active-timeline-dot"></span>
                            <div>
                                <div class="project-active-timeline-title">
                                    <strong>{{ str($event->status)->replace('_', ' ')->title() }}</strong>
                                    <small>{{ $event->changed_at ? \Illuminate\Support\Carbon::parse($event->changed_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : 'Waktu belum dicatat' }}</small>
                                </div>
                                <p>{{ $event->notes ?: 'Perubahan status proyek tercatat.' }}</p>
                            </div>
                        </article>
                    @empty
                        <article class="project-active-timeline-item">
                            <span class="project-active-timeline-dot"></span>
                            <div><div class="project-active-timeline-title"><strong>Pesanan tercatat</strong><small>{{ $order->created_at ? \Illuminate\Support\Carbon::parse($order->created_at)->locale('id')->translatedFormat('d M Y, H:i').' WIB' : 'Waktu belum dicatat' }}</small></div><p>Pesanan telah tercatat pada sistem POLAR. Riwayat berikutnya akan tampil setelah ada pembaruan status.</p></div>
                        </article>
                    @endforelse
                </div>
            </section>

            <section class="project-active-card">
                <div class="project-active-card-heading">
                    <div><span class="project-active-section-icon">▧</span><div><h3>Deliverable &amp; Tautan Pengerjaan</h3><p>Tautan dan berkas yang sudah disimpan pada pengajuan proyek.</p></div></div>
                </div>
                @if ($latestSubmission)
                    <div class="project-active-submission-head"><strong>Pengajuan terakhir · v{{ $latestSubmission->version_number }}</strong><span>{{ str($latestSubmission->submission_status)->replace('_', ' ')->title() }}</span></div>
                    <div class="project-active-link-grid">
                        @if ($latestSubmission->repository_url)<a href="{{ $latestSubmission->repository_url }}" target="_blank" rel="noopener"><b>⌘ Repository GitHub</b><small>{{ $latestSubmission->repository_branch ?: 'Buka repository' }}</small><span>Buka tautan ↗</span></a>@endif
                        @if ($latestSubmission->postman_url)<a href="{{ $latestSubmission->postman_url }}" target="_blank" rel="noopener"><b>▧ Dokumentasi API / Postman</b><small>Dokumentasi deliverable</small><span>Buka workspace ↗</span></a>@endif
                        @if ($latestSubmission->student_note)<div class="project-active-student-note"><b>Catatan mahasiswa</b><p>{{ $latestSubmission->student_note }}</p></div>@endif
                    </div>
                    @forelse ($submissionFiles as $file)
                        <div class="project-active-file-row"><span>▤ {{ $file->file_name }}</span>@if ($file->file_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($file->file_path) }}" target="_blank" rel="noopener">Lihat / Unduh ↗</a>@endif</div>
                    @empty
                        <p class="project-active-empty-note">Belum ada berkas unggahan pada pengajuan terakhir.</p>
                    @endforelse
                @else
                    <div class="project-active-info-note">Belum ada deliverable yang dikirim melalui POLAR. Ketika tautan atau berkas pertama disimpan, informasi tersebut akan ditampilkan di sini.</div>
                @endif
            </section>
        </main>

        <aside class="project-active-aside">
            <section class="project-active-side-card">
                <h3>Kontak Mitra / PIC</h3>
                @if(!empty($clientProfileUrl))<a class="project-active-client-profile-link" href="{{ $clientProfileUrl }}" aria-label="Lihat profil {{ $order->client_pic_name ?: $order->client_name }}">@endif
                <div class="project-active-client-avatar">@if(!empty($clientPhotoUrl))<img src="{{ $clientPhotoUrl }}" alt="" loading="lazy" onerror="this.remove();this.parentElement.textContent='{{ collect(preg_split('/\s+/', trim((string) ($order->client_pic_name ?: $order->client_name))))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}'">@else{{ collect(preg_split('/\s+/', trim((string) ($order->client_pic_name ?: $order->client_name))))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}@endif</div>
                @if(!empty($clientProfileUrl))</a>@endif
                <strong>@if(!empty($clientProfileUrl))<a class="project-active-client-name-link" href="{{ $clientProfileUrl }}">{{ $order->client_pic_name ?: $order->client_name }}</a>@else{{ $order->client_pic_name ?: $order->client_name }}@endif</strong>
                <small>{{ $order->client_pic_position ?: 'Perwakilan mitra / klien' }}</small>
                <p>{{ $order->client_organization ?: $order->client_name }}</p>
                <a class="project-active-chat-button" href="{{ \Illuminate\Support\Facades\Route::has('student.messages') ? route('student.messages') : '#' }}" @if(\Illuminate\Support\Facades\Route::has('student.messages')) wire:navigate @endif>▣ Buka Ruang Diskusi</a>
            </section>

            <section class="project-active-side-card">
                <h3>Rincian Kontrak</h3>
                <div class="project-active-side-row"><span>Nilai pesanan</span><b>{{ $amount }}</b></div>
                <div class="project-active-side-row"><span>Tenggat</span><b>{{ $deadlineLabel }}</b></div>
                <div class="project-active-side-row"><span>Status pesanan</span><b>{{ $statusLabel }}</b></div>
                <div class="project-active-side-row"><span>Escrow</span><b>{{ $escrowStatusLabel }}</b></div>
                <div class="project-active-escrow-note">Nominal dan status escrow hanya ditampilkan dari catatan pembayaran yang tersedia. Tidak ada pencairan otomatis dari halaman ini.</div>
            </section>

            <section class="project-active-side-card project-active-protection">
                <h3>Perlindungan Mahasiswa</h3>
                <ul>
                    <li>Simpan seluruh komunikasi dan revisi pekerjaan melalui kanal POLAR.</li>
                    <li>Perubahan ruang lingkup sebaiknya disepakati bersama dan dicatat.</li>
                    <li>Hubungi Pusat Layanan apabila terdapat kendala pengerjaan atau pembayaran.</li>
                </ul>
                <a href="{{ route('student.account') }}" wire:navigate>◉ Buka Pusat Layanan</a>
            </section>
        </aside>
    </div>

    <div class="project-active-bottom"><a href="{{ route('student.projects') }}" wire:navigate>← Kembali ke Proyek Saya</a><a href="{{ \Illuminate\Support\Facades\Route::has('student.messages') ? route('student.messages') : route('student.projects') }}" wire:navigate class="project-active-bottom-primary">Hubungi Klien / Diskusi Lanjutan</a></div>
</div>
