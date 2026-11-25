<div class="admin-page admin-student-directory">
    <div class="admin-breadcrumb"><span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14"/><span>Manajemen Pengguna</span><x-polar-icon name="chevron-right" size="14"/><strong>Mahasiswa</strong></div>

    <section class="admin-page-heading student-heading">
        <div>
            <h1>Direktori &amp; Manajemen Mahasiswa Vokasi</h1>
            <p>Sinkronisasi data mahasiswa POLAR, pemantauan penugasan MBKM dan freelance, verifikasi dokumen akademik, serta rekam jejak portofolio.</p>
        </div>
    </section>

    <section class="student-stat-grid">
        <article class="student-stat-card">
            <div class="student-stat-head"><span>TOTAL MAHASISWA<br>TERDAFTAR</span><i class="student-stat-icon navy"><x-polar-icon name="id-card" size="21"/></i></div>
            <div class="student-stat-number">{{ number_format($totalStudents, 0, ',', '.') }} <small>Mhs</small></div>
            <div class="student-stat-rule"></div>
            <div class="student-stat-foot">
                <span><b>{{ $verificationPercent !== null ? number_format($verificationPercent, 1, ',', '.').'%' : '—' }}</b><br>Dokumen terverifikasi</span>
                <span class="student-stat-secondary">{{ number_format($verifiedDocuments, 0, ',', '.') }} dari {{ number_format($totalDocuments, 0, ',', '.') }} dokumen</span>
            </div>
        </article>
        <article class="student-stat-card">
            <div class="student-stat-head"><span>AKTIF MBKM &amp;<br>FREELANCE</span><i class="student-stat-icon mint"><x-polar-icon name="briefcase-business" size="21"/></i></div>
            <div class="student-stat-number">{{ number_format($activeStudents, 0, ',', '.') }} <small>Aktivitas</small></div>
            <div class="student-stat-rule"></div>
            <div class="student-stat-foot"><span>{{ number_format($mbkmStudents, 0, ',', '.') }} Magang / MBKM</span><span class="student-stat-teal">{{ number_format($freelanceStudents, 0, ',', '.') }} Freelance</span></div>
        </article>
    </section>

    @if(session()->has('admin-module-notice'))<div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17"/> {{ session('admin-module-notice') }}</div>@endif

    <section class="student-directory-card">
        <div class="student-filterbar">
            <label class="student-search"><x-polar-icon name="search" size="17"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari nama mahasiswa atau NIM..."></label>
            <select wire:model.live="studentProgramFilter" aria-label="Filter program studi"><option value="ALL">Semua Prodi</option>@foreach($programOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>
            <select wire:model.live="studentSemesterFilter" aria-label="Filter semester"><option value="ALL">Semua Semester</option>@foreach($semesterOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>
            <select wire:model.live="studentStatusFilter" aria-label="Filter status"><option value="ALL">Semua Status</option>@foreach($statusOptions as $option)<option value="{{ $option }}">{{ str_replace('_', ' ', $option) }}</option>@endforeach</select>
            <select wire:model.live="studentSort" aria-label="Urutkan mahasiswa"><option value="newest">Urutkan: Terbaru</option><option value="oldest">Terlama</option><option value="name">Nama A–Z</option></select>
        </div>

        <div class="student-table-wrap">
            <table class="student-directory-table">
                <thead><tr>
                    <th>MAHASISWA &amp; IDENTITAS</th>
                    <th>PROGRAM STUDI</th>
                    <th>AKTIVITAS MBKM / LULUSAN</th>
                    <th>AKADEMIK &amp; SKS</th>
                    <th>PORTOFOLIO &amp; DPL</th>
                    <th>STATUS SISTEM</th>
                    <th>BERKAS</th>
                </tr></thead>
                <tbody>
                @forelse($students as $student)
                    @php
                        $name = $student->display_name;
                        $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
                        $statusUpper = strtoupper((string) $student->system_status);
                        $statusClass = str_contains($statusUpper, 'ACTIVE') || str_contains($statusUpper, 'AKTIF') || str_contains($statusUpper, 'VERIFIED') || str_contains($statusUpper, 'TERVERIFIKASI') ? 'good' : (str_contains($statusUpper, 'PENDING') || str_contains($statusUpper, 'MENUNGGU') ? 'pending' : 'neutral');
                    @endphp
                    <tr>
                        <td><div class="student-identity"><span class="student-avatar">{{ $initials ?: 'M' }}</span><div class="student-identity-copy"><strong>{{ $name }} @if($student->is_alumni)<em>ALUMNI</em>@endif</strong><small>NPM: {{ $student->student_number ?: 'Belum tersedia' }}</small><small>{{ $student->email }}</small></div></div></td>
                        <td><strong class="student-program">{{ $student->program_label ?: 'Program studi belum diisi' }}</strong><small>{{ $student->cohort_label ? 'Angkatan '.$student->cohort_label : 'Angkatan belum tercatat' }}</small></td>
                        <td><div class="student-activity-tags">@if($student->active_mbkm)<span class="student-tag dark">MBKM Aktif</span>@elseif($student->application_count > 0)<span class="student-tag blue">{{ $student->application_count }} Lamaran</span>@else<span class="student-empty-text">Belum ada penugasan MBKM</span>@endif @if($student->active_freelance)<span class="student-tag mint">Freelance Aktif</span>@elseif($student->freelance_service_count > 0)<span class="student-tag blue">{{ $student->freelance_service_count }} Jasa</span>@endif</div></td>
                        <td><div class="student-academic"><strong>{{ $student->gpa_value !== null && $student->gpa_value !== '' ? number_format((float)$student->gpa_value, 2, ',', '.') : '—' }} <small>IPK</small></strong><span>{{ $student->sks_value !== null && $student->sks_value !== '' ? $student->sks_value.' SKS tercatat' : 'SKS belum tersedia' }}</span></div><small>{{ $student->semester_label ? 'Semester '.$student->semester_label : 'Semester —' }}</small></td>
                        <td><div class="student-portfolio-cell"><strong>{{ number_format($student->portfolio_count, 0, ',', '.') }} Portofolio</strong><small>{{ $student->portfolio_score !== null ? 'Rata-rata skor '.number_format($student->portfolio_score, 1, ',', '.') : 'Belum ada skor evaluasi' }}</small><small>{{ $student->advisor_label ? 'DPL: '.$student->advisor_label : 'DPL belum tercatat' }}</small></div></td>
                        <td><span class="student-system-status {{ $statusClass }}"><i></i>{{ str_replace('_', ' ', $student->system_status) }}</span><small class="student-doc-note">{{ $student->verified_document_count }} / {{ $student->document_count }} dokumen valid</small></td>
                        <td><a class="student-doc-button" href="{{ route('admin.students.show', ['studentId' => $student->id_student]) }}" wire:navigate>Lihat Berkas <x-polar-icon name="arrow" size="14"/></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="admin-empty-state"><span class="admin-empty-icon"><x-polar-icon name="graduation" size="25"/></span><strong>Belum ada mahasiswa yang cocok</strong><p>Periksa kata kunci pencarian atau filter yang dipilih. Data ditampilkan dari tabel students dan users.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="student-table-footer"><span>Menampilkan <strong>{{ $students->firstItem() ?? 0 }}–{{ $students->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($students->total(), 0, ',', '.') }}</strong> Mahasiswa</span><div class="admin-pagination">{{ $students->links() }}</div></div>
    </section>
    <p class="student-data-note">{{ $note }}</p>
</div>
