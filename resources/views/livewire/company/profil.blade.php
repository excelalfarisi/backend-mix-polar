<div class="cp-page cp-profile-page">
    @include('livewire.company.partials.notice')

    <nav class="cp-profile-tabs" role="tablist" aria-label="Pengaturan profil perusahaan">
        <button type="button" role="tab" aria-selected="{{ $profileTab === 'company' ? 'true' : 'false' }}" class="{{ $profileTab === 'company' ? 'selected' : '' }}" wire:click="setProfileTab('company')">▦ 1. Informasi Perusahaan</button>
        <button type="button" role="tab" aria-selected="{{ $profileTab === 'account' ? 'true' : 'false' }}" class="{{ $profileTab === 'account' ? 'selected' : '' }}" wire:click="setProfileTab('account')">♙ 2. Pengaturan Akun</button>
    </nav>

    @php
        $coverSource = $coverUpload
            ? $coverUpload->temporaryUrl()
            : ($companyData['cover']
                ? (str_starts_with($companyData['cover'], 'http') ? $companyData['cover'] : asset('storage/'.$companyData['cover']))
                : null);
        $picPhotoSource = $picPhotoUpload ? $picPhotoUpload->temporaryUrl() : ($companyData['pic_photo_url'] ?? null);
        $logoSource = $companyLogoUpload
            ? $companyLogoUpload->temporaryUrl()
            : ($companyData['logo_url'] ?? null);
        $companyInitials = collect(preg_split('/\s+/', trim((string) ($companyData['name'] ?? 'Perusahaan POLAR'))) ?: [])->filter()->take(2)->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'PL';
    @endphp

    <section class="cp-profile-hero">
        <div class="cp-profile-cover" @if($coverSource) style="background-image:linear-gradient(105deg,rgba(8,31,52,.38),rgba(4,91,92,.18)),url('{{ $coverSource }}')" @endif>
            <div class="cp-cover-upload-actions">
                <label class="cp-cover-upload">
                    <span class="cp-cover-upload-icon">▧</span>
                    <span>{{ $coverUpload ? 'Pratinjau sampul terpilih' : 'Perbarui Sampul Profil' }}</span>
                    <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="coverUpload" aria-label="Pilih gambar sampul profil perusahaan">
                </label>
                <button type="button" class="cp-cover-save" wire:click="saveCompanyCover" wire:loading.attr="disabled" wire:target="coverUpload,saveCompanyCover">Simpan Sampul</button>
                <span wire:loading wire:target="coverUpload,saveCompanyCover" class="cp-cover-loading">Mengunggah...</span>
                <small class="cp-cover-help">JPG, PNG, atau WEBP · Maks. 5 MB</small>
            </div>
        </div>
        <div class="cp-profile-identity">
            <div class="cp-company-logo-wrap">
                <div class="cp-company-logo" wire:key="company-organization-logo-{{ $companyData['id'] }}-{{ sha1((string) ($companyData['logo'] ?? '')) }}">
                    @if($logoSource)
                        <img src="{{ $logoSource }}" alt="Logo {{ $companyData['name'] }}" onerror="this.style.display='none';const fallback=this.nextElementSibling;if(fallback){fallback.hidden=false;fallback.style.display='grid';}">
                        <span class="cp-company-logo-fallback" hidden>{{ $companyInitials }}</span>
                    @else
                        <span class="cp-company-logo-fallback">{{ $companyInitials }}</span>
                    @endif
                </div>
                <div class="cp-company-logo-controls">
                    <label class="cp-logo-pick-button">
                        <span>{{ $companyLogoUpload ? 'Logo dipilih' : 'Ganti Logo Perusahaan' }}</span>
                        <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="companyLogoUpload" aria-label="Pilih logo perusahaan">
                    </label>
                    <button type="button" class="cp-logo-save-button" wire:click="saveCompanyLogo" wire:loading.attr="disabled" wire:target="companyLogoUpload,saveCompanyLogo">Simpan Logo</button>
                    <small wire:loading wire:target="companyLogoUpload,saveCompanyLogo">Mengunggah logo...</small>
                    @error('companyLogoUpload')<small class="cp-logo-error" role="alert">{{ $message }}</small>@enderror
                    <small class="cp-logo-help">JPG, PNG, WEBP · Maks. 5 MB</small>
                </div>
            </div>
            <div class="cp-company-head-copy">
                <h1>{{ $companyData['name'] }} <span class="cp-verified-tag">{{ $companyData['verified'] ? 'MITRA TERVERIFIKASI' : $companyData['verification_status'] }}</span></h1>
                <span class="cp-partner-grade">Mitra Industri • POLAR Polinela</span>
                <p>⌖ {{ $companyData['operational_area'] ?: $companyData['address'] }}</p>
            </div>
            <div class="cp-partner-code">ID Rekanan Polinela:<strong>MITRA-{{ str_pad((string) $companyData['id'], 4, '0', STR_PAD_LEFT) }}</strong></div>
        </div>
    </section>

    @if($profileTab === 'company')
        <section class="cp-profile-stats">
            <article><span>LOWONGAN AKTIF ▣</span><strong>{{ number_format($stats['active_jobs']) }} Posisi</strong><small>Lowongan perusahaan</small></article>
            <article><span>PELAMAR TERDATA ♧</span><strong>{{ number_format($stats['applicants']) }} Mahasiswa</strong><small>Akumulasi pelamar unik</small></article>
            <article><span>BATCH BERJALAN ◈</span><strong>{{ $stats['batches'] === null ? '—' : number_format($stats['batches']).' Batch' }}</strong><small>{{ $stats['batches'] === null ? 'Data batch belum terhubung' : 'Batch program berjalan' }}</small></article>
            <article><span>KEPUASAN MENTOR ☆</span><strong>{{ $stats['mentor_rating'] === null ? '—' : $stats['mentor_rating'].' / 5.0' }}</strong><small>{{ $stats['mentor_rating'] === null ? 'Belum ada data evaluasi' : 'Berdasarkan evaluasi' }}</small></article>
        </section>

        <div class="cp-profile-columns">
            <section class="cp-profile-form-card">
                <div class="cp-card-section-heading"><div><h2>▦ Data Perusahaan <span>Bagian A</span></h2><p>Identitas resmi entitas bisnis, divisi operasional, deskripsi visi, alamat kantor witel, kontak & website</p></div><b class="cp-status-verified">{{ $companyData['verified'] ? 'Profil Terverifikasi' : 'Menunggu Verifikasi' }}</b></div>
                <form wire:submit="saveCompanyProfile" class="cp-company-form">
                    <label>Nama Resmi Entitas Bisnis<input type="text" wire:model="profileName" required></label>
                    <div class="cp-form-row"><label>Divisi / Wilayah Operasional<input type="text" wire:model="operationalArea" placeholder="Witel / unit operasional"></label><label>Sektor / Bidang Industri<input type="text" wire:model="industrySector" placeholder="Telekomunikasi & Teknologi"></label></div>
                    <label>Deskripsi & Visi Industri Mitra<textarea rows="4" wire:model="profileDescription" placeholder="Jelaskan profil dan fokus kemitraan perusahaan"></textarea></label>
                    <label>Alamat Kantor Operasional Wilayah<input type="text" wire:model="profileAddress"></label>
                    <div class="cp-form-row"><label>Website Resmi Perusahaan<input type="url" wire:model="profileWebsite" placeholder="https://"></label><label>Email Rekrutmen Kampus Polinela<input type="email" wire:model="officialHrEmail" placeholder="rekrutmen@perusahaan.co.id"></label></div>
                    <label>Nomor Telepon Sekretariat Kantor Witel<input type="text" wire:model="profilePhone"></label>
                    <div class="cp-form-section-title">PIC REKRUTMEN / PENGELOLA AKUN</div>
                    <div class="cp-form-row"><label>Nama PIC<input type="text" wire:model="picName" required></label><label>Email PIC<input type="email" wire:model="picEmail" required></label></div>
                    <div class="cp-form-row"><label>Telepon PIC<input type="text" wire:model="picPhone"></label><label>Telepon Rekrutmen<input type="text" wire:model="officialHrPhone"></label></div>
                    <div class="cp-form-submit"><button class="cp-dark-button" type="submit">▣ Simpan Perubahan</button><span wire:loading wire:target="saveCompanyProfile">Menyimpan...</span></div>
                </form>
            </section>

            <aside class="cp-legal-card">
                <div class="cp-legal-heading"><div><h2>⬟ Legalitas <span>Bagian B</span></h2><p>MoU Polinela, NIB OSS RBA, NPWP, SK Kemenkumham & PKS</p></div><b>BAAK<br>Polinela</b></div>
                <div class="cp-legal-summary"><strong>⬟ Dokumen legalitas tersedia</strong><p>Dokumen yang berhasil diunggah langsung dapat dilihat oleh pengguna POLAR dari semua role.</p></div>
                @forelse($documents as $document)
                    <div class="cp-legal-document"><div><small>{{ $document['type'] }}</small><strong>{{ $document['number'] ?: 'Nomor dokumen belum diisi' }}</strong>@if($document['valid_until'])<small>Berlaku sampai {{ \Carbon\Carbon::parse($document['valid_until'])->translatedFormat('d M Y') }}</small>@endif</div><b class="valid">TERSEDIA</b>@if($document['url'])<a href="{{ $document['url'] }}" target="_blank" rel="noopener noreferrer">Lihat PDF ↗</a>@endif</div>
                @empty
                    <div class="cp-legal-empty">Dokumen legal perusahaan belum tercatat.</div>
                @endforelse
                @if(session('legal_document_success'))
                    <div class="cp-legal-upload-success" role="status" aria-live="polite">{{ session('legal_document_success') }}</div>
                @endif
                <form class="cp-legal-upload" method="POST" action="{{ route('company.legal-documents.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="cp-legal-upload-title">＋ Tambahkan / Perbarui Dokumen Legalitas</div>
                    <label class="cp-legal-upload-field">Jenis dokumen
                        <select name="document_type" required>
                            <option value="MoU Polinela" @selected(old('document_type', 'Addendum / Pembaruan SK') === 'MoU Polinela')>MoU Polinela</option>
                            <option value="NIB OSS RBA" @selected(old('document_type') === 'NIB OSS RBA')>NIB OSS RBA</option>
                            <option value="NPWP" @selected(old('document_type') === 'NPWP')>NPWP</option>
                            <option value="SK Kemenkumham" @selected(old('document_type') === 'SK Kemenkumham')>SK Kemenkumham</option>
                            <option value="Perjanjian Kerja Sama (PKS)" @selected(old('document_type') === 'Perjanjian Kerja Sama (PKS)')>Perjanjian Kerja Sama (PKS)</option>
                            <option value="Addendum / Pembaruan SK" @selected(old('document_type', 'Addendum / Pembaruan SK') === 'Addendum / Pembaruan SK')>Addendum / Pembaruan SK</option>
                        </select>
                    </label>
                    <label class="cp-legal-upload-field">File dokumen (PDF, maksimal 10 MB)
                        <input type="file" name="document_pdf" accept=".pdf,application/pdf" required>
                    </label>
                    @error('document_type')<small class="cp-legal-upload-error" role="alert">{{ $message }}</small>@enderror
                    @error('document_pdf')<small class="cp-legal-upload-error" role="alert">{{ $message }}</small>@enderror
                    <div class="cp-legal-upload-actions">
                        <button type="submit" class="cp-upload-submit">Unggah Dokumen</button>
                    </div>
                </form>
                <div class="cp-legal-footnote">Setiap dokumen yang berhasil diunggah langsung tersedia untuk dilihat oleh mahasiswa, perusahaan lain, dan klien yang masuk ke POLAR. Tidak memerlukan persetujuan Admin.</div>
            </aside>
        </div>
    @elseif($profileTab === 'account')
        @include('livewire.company.profile-account')
    @endif
</div>
