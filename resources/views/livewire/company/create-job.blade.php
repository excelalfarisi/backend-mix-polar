<div class="company-create-job">
    <style>
        .cj-wrap{display:grid;gap:14px;color:#102b45}.cj-hero{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:18px 20px;background:linear-gradient(110deg,#102b45,#0e5365);border-radius:0 0 13px 13px;color:#fff;margin:-2px -2px 0}.cj-hero-copy{max-width:670px}.cj-kicker{display:inline-flex;align-items:center;background:#00796f;color:#fff;padding:5px 9px;border-radius:4px;font-size:10px;font-weight:850;letter-spacing:.35px;text-transform:uppercase;margin-bottom:7px}.cj-hero h1{font-size:21px;line-height:1.25;margin:0 0 5px;color:#fff}.cj-hero p{font-size:11px;line-height:1.55;color:#c2d1e1;margin:0;max-width:620px}.cj-company-chip{display:flex;align-items:center;gap:11px;min-width:220px;padding:12px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.13);border-radius:10px}.cj-company-chip small{display:block;font-size:9px;color:#a8c1d4;text-transform:uppercase;font-weight:800;margin-bottom:3px}.cj-company-chip strong{display:block;font-size:11px;color:#fff}.cj-company-chip span{display:block;font-size:10px;color:#a9eee5;margin-top:3px}.cj-company-mark{width:38px;height:38px;display:grid;place-items:center;background:#fff;color:#102b45;font-weight:900;font-size:18px;border-radius:9px;flex:none}.cj-section{background:#fff;border:1px solid #e7edf5;border-radius:12px;padding:17px 18px;display:grid;gap:14px;box-shadow:0 2px 7px rgba(13,42,68,.025)}.cj-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:10px;border-bottom:1px solid #dbe8f6}.cj-heading{display:flex;gap:9px;align-items:flex-start}.cj-number{width:25px;height:25px;display:grid;place-items:center;background:#102b45;border-radius:7px;color:#fff;font-size:11px;font-weight:900;flex:none}.cj-section h2{font-size:13px;line-height:1.35;margin:0 0 3px;color:#102b45}.cj-section-head p{font-size:10px;color:#667387;margin:0;line-height:1.45}.cj-step{background:#bff6ee;color:#006f69;border-radius:4px;padding:6px 8px;font-size:10px;font-weight:800;min-width:55px;text-align:left}.cj-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.cj-field{display:grid;gap:5px;min-width:0}.cj-field.full{grid-column:1/-1}.cj-label{display:flex;align-items:center;justify-content:space-between;gap:8px;color:#102b45;font-size:10px;font-weight:800}.cj-label em{color:#e24a4a;font-style:normal}.cj-label small{font-size:9px;color:#7b8798;font-weight:500}.cj-input,.cj-select,.cj-textarea{width:100%;border:1px solid transparent;background:#eff4ff;color:#142b45;border-radius:8px;padding:10px 11px;font-size:11px;outline:none;min-width:0}.cj-input:focus,.cj-select:focus,.cj-textarea:focus{border-color:#80dace;box-shadow:0 0 0 3px rgba(0,153,139,.08)}.cj-textarea{min-height:112px;resize:vertical;line-height:1.6}.cj-error{font-size:10px;color:#c24141}.cj-hint{font-size:9px;color:#7a8798;line-height:1.5}.cj-scheme-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.cj-choice{display:flex;align-items:flex-start;gap:8px;padding:10px 11px;background:#eff4ff;border:1px solid transparent;border-radius:9px;cursor:pointer;min-height:62px}.cj-choice.selected{border-color:#70d9cd;background:#e8fbf8}.cj-choice input{margin:2px 0 0;accent-color:#008578}.cj-choice strong{display:block;font-size:10px;color:#102b45;margin-bottom:3px}.cj-choice small{display:block;color:#677589;font-size:9px;line-height:1.45}.cj-pill-grid{display:flex;flex-wrap:wrap;gap:7px}.cj-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 10px;background:#eff4ff;color:#415269;border:1px solid transparent;border-radius:99px;font-size:10px;cursor:pointer}.cj-pill.selected{background:#102b45;color:#fff}.cj-pill input{accent-color:#00a193}.cj-benefit-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.cj-benefit{display:flex;align-items:center;gap:8px;padding:10px;background:#eff4ff;border-radius:8px;color:#394d63;font-size:10px;line-height:1.4}.cj-benefit input{accent-color:#008578}.cj-callout{display:flex;gap:10px;background:linear-gradient(110deg,#c9faf3,#e3f3ff);border-radius:9px;padding:12px;color:#315a63;font-size:10px;line-height:1.55}.cj-callout strong{display:block;color:#006e68;margin-bottom:3px}.cj-responsibility-list{display:grid;gap:7px}.cj-responsibility{display:flex;align-items:center;gap:8px}.cj-responsibility .cj-input{flex:1}.cj-remove{border:0;background:transparent;color:#788598;padding:6px;cursor:pointer}.cj-add{justify-self:start;border:0;background:#eaf3ff;color:#007d75;border-radius:7px;padding:8px 10px;font-size:10px;font-weight:800;cursor:pointer}.cj-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:7px}.cj-tag{display:inline-flex;align-items:center;gap:6px;background:#102b45;color:#fff;border-radius:6px;padding:6px 8px;font-size:10px}.cj-tag button{border:0;background:transparent;color:#c5d7e7;font-size:13px;cursor:pointer;padding:0}.cj-skill-add{display:flex;gap:6px}.cj-skill-add .cj-input{flex:1}.cj-skill-add button{border:0;border-radius:8px;background:#d8f8f2;color:#006d65;font-weight:800;padding:0 12px;font-size:10px}.cj-major-grid{display:flex;flex-wrap:wrap;gap:7px}.cj-major{padding:7px 10px;border:1px solid transparent;background:#eff4ff;border-radius:99px;font-size:10px;color:#47566b;display:flex;align-items:center;gap:6px}.cj-major.selected{background:#bff6ee;color:#006b64}.cj-major input{accent-color:#008578}.cj-footer{position:sticky;bottom:8px;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:16px;background:#fff;padding:13px 16px;border:1px solid #e6edf5;border-radius:11px;box-shadow:0 6px 22px rgba(15,42,66,.13)}.cj-footer-note{display:flex;align-items:center;gap:9px;color:#536378;font-size:10px;line-height:1.45}.cj-footer-note svg{color:#008b7e;flex:none}.cj-publish{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#082139;color:#fff;border:0;border-radius:9px;padding:12px 17px;font-weight:850;font-size:11px;cursor:pointer;white-space:nowrap}.cj-publish:disabled{opacity:.65;cursor:wait}.cj-alert{background:#fff4e9;border:1px solid #f4d6b7;color:#8b541d;border-radius:9px;padding:11px 13px;font-size:10px;line-height:1.5}.cj-alert.error{background:#fff0f0;border-color:#f2caca;color:#a22}.cj-money-prefix{position:relative}.cj-money-prefix b{position:absolute;top:50%;left:11px;transform:translateY(-50%);font-size:10px;color:#68778c}.cj-money-prefix input{padding-left:36px}
        @media(max-width:850px){.cj-hero{align-items:flex-start;flex-direction:column}.cj-company-chip{min-width:0;width:100%}.cj-section{padding:14px}}
        @media(max-width:600px){.cj-grid,.cj-scheme-grid,.cj-benefit-grid{grid-template-columns:1fr}.cj-section-head{align-items:flex-start}.cj-footer{align-items:stretch;flex-direction:column}.cj-publish{width:100%}.cj-company-chip{max-width:none}.cj-hero h1{font-size:18px}}
    </style>

    <div class="cj-wrap">
        <section class="cj-hero">
            <div class="cj-hero-copy">
                <div class="cj-kicker">Formulir Rekrutmen Karyawan</div>
                <div class="cj-hint" style="color:#9ab7cd;margin-bottom:4px">Portal Rekrutmen Kerja • Politeknik Negeri Lampung</div>
                <h1>{{ $isCorrectionMode ? 'Perbaiki Lowongan Kerja' : ($isEditMode ? 'Edit Lowongan Kerja' : 'Pasang Lowongan Kerja Baru') }}</h1>
                <p>{{ $isCorrectionMode ? 'Perbarui informasi sesuai catatan Admin POLAR, lalu kirim ulang untuk diverifikasi. Lowongan belum ditayangkan kepada mahasiswa sampai disetujui.' : ($isEditMode ? 'Perbarui detail lowongan perusahaan. Setelah disimpan, lowongan akan masuk verifikasi Admin POLAR sebelum ditayangkan kembali kepada mahasiswa.' : 'Publikasikan kesempatan kerja untuk mahasiswa tingkat akhir dan lulusan Politeknik Negeri Lampung. Cantumkan jenis hubungan kerja, gaji, lokasi, serta durasi kontrak agar pelamar memahami ketentuan pekerjaan sejak awal.') }}</p>
            </div>
            <div class="cj-company-chip">
                <div class="cj-company-mark">{{ mb_substr($company['name'], 0, 1) }}</div>
                <div><small>Perusahaan Mitra</small><strong>{{ $company['name'] }}</strong><span>{{ $company['address'] ?: 'Alamat perusahaan belum diisi' }}</span></div>
            </div>
        </section>

        @if(! $companyVerified)
            <div class="cj-alert error">Status verifikasi perusahaan saat ini <strong>{{ $companyVerificationStatus }}</strong>. Perusahaan harus disetujui Admin POLAR sebelum dapat memublikasikan lowongan.</div>
        @endif
        @if($isCorrectionMode)
            <div class="cj-alert" style="border:1px solid #f1d4a5;background:#fff8ec;color:#85541b;margin-bottom:12px">
                <strong>Catatan perbaikan dari Admin POLAR</strong><br>
                {{ $adminCorrectionNote !== '' ? $adminCorrectionNote : 'Admin meminta perusahaan memeriksa dan memperbarui informasi lowongan.' }}
            </div>
        @endif
        @if($errors->has('company'))<div class="cj-alert error">{{ $errors->first('company') }}</div>@endif

        <form wire:submit="publish" class="cj-wrap">
            <section class="cj-section">
                <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">1</span><div><h2>Informasi Dasar &amp; Posisi Lowongan</h2><p>Tentukan posisi, bidang pekerjaan, dan jenis hubungan kerja yang ditawarkan.</p></div></div><span class="cj-step">Langkah<br>1/5</span></div>
                <div class="cj-field">
                    <label class="cj-label">Judul Posisi Lowongan <em>*</em><small>Contoh: Frontend Web Developer</small></label>
                    <input class="cj-input" type="text" maxlength="150" wire:model="title" placeholder="Masukkan nama posisi lowongan">
                    @error('title')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-field">
                    <label class="cj-label">Jenis Hubungan Kerja <em>*</em><small>Pilih status kepegawaian untuk posisi ini</small></label>
                    <div class="cj-scheme-grid">
                        @foreach($employmentTypes as $value => $label)
                            @php
                                $employmentDesc = $value === 'PERMANENT'
                                    ? 'Hubungan kerja tetap tanpa batas waktu kontrak tertentu.'
                                    : 'Hubungan kerja berdasarkan jangka waktu kontrak yang wajib dicantumkan.';
                            @endphp
                            <label class="cj-choice {{ $employmentType === $value ? 'selected' : '' }}">
                                <input type="radio" value="{{ $value }}" wire:model.live="employmentType">
                                <span><strong>{{ $label }}</strong><small>{{ $employmentDesc }}</small></span>
                            </label>
                        @endforeach
                    </div>
                    @error('employmentType')<span class="cj-error">{{ $message }}</span>@enderror
                    @if($employmentType === 'CONTRACT')
                        <div class="cj-field" style="margin-top:10px">
                            <label class="cj-label">Durasi Kontrak <em>*</em><small>Wajib agar pelamar mengetahui jangka waktu kerja</small></label>
                            <input class="cj-input" type="text" maxlength="100" wire:model="contractDuration" placeholder="Contoh: 6 bulan, 12 bulan, atau 2 tahun">
                            <span class="cj-hint">Tuliskan angka dan satuan waktu, misalnya 12 bulan atau 2 tahun.</span>
                            @error('contractDuration')<span class="cj-error">{{ $message }}</span>@enderror
                        </div>
                    @else
                        <div class="cj-callout" style="margin-top:10px"><x-polar-icon name="shield" size="18"/><div><strong>Karyawan Tetap</strong>Durasi kontrak tidak berlaku untuk posisi ini. Perusahaan dapat menjelaskan masa percobaan atau ketentuan lainnya pada deskripsi pekerjaan.</div></div>
                    @endif
                </div>
                <div class="cj-grid">
                    <div class="cj-field"><label class="cj-label">Kategori Bidang <em>*</em></label>
                        <select class="cj-select" wire:model="categoryId"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id_job_category }}">{{ $category->name }}</option>@endforeach</select>
                        @error('categoryId')<span class="cj-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="cj-field"><label class="cj-label">Batas Akhir Lamaran <small>Opsional</small></label>
                        <input class="cj-input" type="date" wire:model="applicationDeadline" min="{{ now()->toDateString() }}">
                        <span class="cj-hint">Kosongkan bila lowongan tidak memiliki batas akhir pendaftaran.</span>
                        @error('applicationDeadline')<span class="cj-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <section class="cj-section">
                <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">2</span><div><h2>Model Kerja &amp; Lokasi Penempatan</h2><p>Atur pola kerja dan alamat kantor atau lokasi operasional.</p></div></div><span class="cj-step">Langkah<br>2/5</span></div>
                <div class="cj-field"><label class="cj-label">Model Kerja <em>*</em></label>
                    <div class="cj-pill-grid">
                        @foreach($workModels as $value => $label)
                            <label class="cj-pill {{ $workModel === $value ? 'selected' : '' }}"><input type="radio" value="{{ $value }}" wire:model.live="workModel">{{ $label }}</label>
                        @endforeach
                    </div>
                    @error('workModel')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-field"><label class="cj-label">Alamat Kantor / Tempat Kerja <em>*</em><small>Sertakan detail lantai &amp; gedung</small></label>
                    <input class="cj-input" type="text" wire:model="placementAddress" maxlength="255" placeholder="Nama kantor, gedung, jalan, kota">
                    @error('placementAddress')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-callout"><x-polar-icon name="map-pin" size="18"/><div><strong>Pastikan lokasi kerja jelas</strong>Untuk posisi hybrid atau remote, jelaskan alamat kantor utama dan ketentuan kehadiran pada deskripsi pekerjaan.</div></div>
            </section>

            <section class="cj-section">
                <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">3</span><div><h2>Gaji &amp; Tunjangan</h2><p>Berikan rentang gaji bulanan dan fasilitas yang diterima karyawan.</p></div></div><span class="cj-step">Langkah<br>3/5</span></div>
                <div class="cj-grid">
                    <div class="cj-field"><label class="cj-label">Gaji Minimum (per bulan) <em>*</em></label><div class="cj-money-prefix"><b>Rp</b><input class="cj-input" type="number" min="0" step="50000" wire:model="salaryMin" placeholder="2500000"></div>@error('salaryMin')<span class="cj-error">{{ $message }}</span>@enderror</div>
                    <div class="cj-field"><label class="cj-label">Gaji Maksimum (per bulan) <em>*</em></label><div class="cj-money-prefix"><b>Rp</b><input class="cj-input" type="number" min="0" step="50000" wire:model="salaryMax" placeholder="3500000"></div>@error('salaryMax')<span class="cj-error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="cj-field"><label class="cj-label">Tunjangan &amp; Fasilitas Karyawan</label>
                    <div class="cj-benefit-grid">
                        @foreach($benefitOptions as $benefit)
                            <label class="cj-benefit"><input type="checkbox" value="{{ $benefit }}" wire:model="benefits">{{ $benefit }}</label>
                        @endforeach
                    </div>
                    @error('benefits.*')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-callout"><x-polar-icon name="briefcase" size="18"/><div><strong>Informasi hubungan kerja</strong>Untuk karyawan kontrak, durasi kontrak yang kamu isi akan ditampilkan secara jelas pada kartu dan halaman detail lowongan mahasiswa. Untuk karyawan tetap, durasi kontrak ditampilkan sebagai tidak terbatas.</div></div>
            </section>

            <section class="cj-section">
                <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">4</span><div><h2>Deskripsi Tugas &amp; Tanggung Jawab</h2><p>Jelaskan ruang lingkup pekerjaan, target, dan tanggung jawab posisi ini.</p></div></div><span class="cj-step">Langkah<br>4/5</span></div>
                <div class="cj-field"><label class="cj-label">Ringkasan Deskripsi Pekerjaan <em>*</em></label>
                    <textarea class="cj-textarea" wire:model="description" placeholder="Jelaskan konteks perusahaan, tim, proyek, dan kontribusi yang diharapkan dari peserta..."></textarea>
                    <div class="cj-hint">Minimal 30 karakter. Teks akan ditampilkan pada detail lowongan mahasiswa.</div>
                    @error('description')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-field"><label class="cj-label">Poin-Poin Tanggung Jawab Utama <em>*</em><small>Minimal 3 poin tugas</small></label>
                    <div class="cj-responsibility-list">
                        @foreach($responsibilities as $index => $responsibility)
                            <div class="cj-responsibility" wire:key="responsibility-{{ $index }}"><span style="color:#008578">✓</span><input class="cj-input" type="text" wire:model="responsibilities.{{ $index }}" maxlength="500" placeholder="Tulis tanggung jawab utama {{ $index + 1 }}">@if(count($responsibilities) > 3)<button class="cj-remove" type="button" wire:click="removeResponsibility({{ $index }})" aria-label="Hapus poin">×</button>@endif</div>
                            @error('responsibilities.'.$index)<span class="cj-error">{{ $message }}</span>@enderror
                        @endforeach
                    </div>
                    <button type="button" class="cj-add" wire:click="addResponsibility">＋ Tambah Tanggung Jawab</button>
                </div>
            </section>

            <section class="cj-section">
                <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">5</span><div><h2>Kualifikasi Pendidikan &amp; Keahlian</h2><p>Tentukan program studi yang relevan dan kompetensi yang dibutuhkan untuk pekerjaan ini.</p></div></div><span class="cj-step">Langkah<br>5/5</span></div>
                <div class="cj-field"><label class="cj-label">Program Studi yang Relevan <em>*</em><small>Klik untuk memilih prodi relevan</small></label>
                    <div class="cj-major-grid">
                        @foreach($majorOptions as $major)
                            <label class="cj-major {{ in_array($major, $recommendedMajors, true) ? 'selected' : '' }}"><input type="checkbox" value="{{ $major }}" wire:model.live="recommendedMajors">{{ $major }}</label>
                        @endforeach
                    </div>
                    @error('recommendedMajors')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
                <div class="cj-grid">
                    <div class="cj-field"><label class="cj-label">Minimal Semester (Mahasiswa Aktif) <em>*</em></label><select class="cj-select" wire:model="minimumSemester"><option value="1">Semester 1 ke atas</option><option value="3">Semester 3 ke atas</option><option value="5">Semester 5 ke atas (D3 / D4)</option><option value="7">Semester 7 ke atas</option></select>@error('minimumSemester')<span class="cj-error">{{ $message }}</span>@enderror</div>
                    <div class="cj-field"><label class="cj-label">Minimal Indeks Prestasi Kumulatif (IPK)</label><input class="cj-input" type="number" min="0" max="4" step="0.01" wire:model="minimumGpa" placeholder="3.00">@error('minimumGpa')<span class="cj-error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="cj-field"><label class="cj-label">Keahlian Teknis Utama (Wajib) <em>*</em></label>
                    <div class="cj-tags">@foreach($requiredCompetencies as $index => $skill)<span class="cj-tag">{{ $skill }}<button type="button" wire:click="removeRequiredSkill({{ $index }})" aria-label="Hapus keahlian">×</button></span>@endforeach</div>
                    <div class="cj-skill-add"><input class="cj-input" type="text" wire:model="requiredSkillInput" wire:keydown.enter.prevent="addRequiredSkill" placeholder="Ketik skill wajib, lalu tekan Enter"><button type="button" wire:click="addRequiredSkill">Tambah</button></div>
                    @error('requiredCompetencies')<span class="cj-error">{{ $message }}</span>@enderror @error('requiredSkillInput')<span class="cj-error">{{ $message }}</span>@enderror
                    @if(count($skillSuggestions))<div class="cj-pill-grid" style="margin-top:6px">@foreach($skillSuggestions as $skill) <button type="button" class="cj-pill" wire:click="$set('requiredSkillInput', @js($skill))">{{ $skill }}</button>@endforeach</div>@endif
                </div>
                <div class="cj-field"><label class="cj-label">Keahlian Nilai Tambah (Nice-to-have)</label>
                    <div class="cj-tags">@foreach($preferredCompetencies as $index => $skill)<span class="cj-tag" style="background:#dce9ff;color:#173550">{{ $skill }}<button type="button" style="color:#53677f" wire:click="removePreferredSkill({{ $index }})" aria-label="Hapus keahlian">×</button></span>@endforeach</div>
                    <div class="cj-skill-add"><input class="cj-input" type="text" wire:model="preferredSkillInput" wire:keydown.enter.prevent="addPreferredSkill" placeholder="Tambah skill opsional, lalu tekan Enter"><button type="button" wire:click="addPreferredSkill">Tambah</button></div>
                    @error('preferredSkillInput')<span class="cj-error">{{ $message }}</span>@enderror
                </div>
            </section>

            <div class="cj-footer">
                <div class="cj-footer-note"><x-polar-icon name="check" size="18"/><span>{{ $isCorrectionMode ? 'Perbaikan akan dikirim kembali ke antrean verifikasi Admin POLAR.' : ($isEditMode ? 'Perubahan akan disimpan dan lowongan masuk antrean verifikasi ulang sebelum tayang.' : 'Data lowongan kerja akan tersimpan di POLAR dan dikirim untuk proses verifikasi.') }}<br><strong>Mahasiswa dapat melihat lowongan setelah proses verifikasi disetujui.</strong></span></div>
                <button type="submit" class="cj-publish" wire:loading.attr="disabled" wire:target="publish" @disabled(! $companyVerified)><x-polar-icon name="send" size="14"/><span wire:loading.remove wire:target="publish">{{ $isCorrectionMode ? 'Kirim Ulang untuk Verifikasi' : ($isEditMode ? 'Simpan Perubahan & Ajukan Verifikasi' : 'Publikasikan Sekarang') }}</span><span wire:loading wire:target="publish">Menyimpan...</span></button>
            </div>
            @error('publish')<div class="cj-alert error">{{ $message }}</div>@enderror
        </form>
    </div>
</div>
