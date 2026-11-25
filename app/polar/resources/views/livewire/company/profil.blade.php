<div class="cp-page cp-profile-page">
    @include('livewire.company.partials.notice')

    <nav class="cp-profile-tabs" role="tablist" aria-label="Pengaturan profil perusahaan">
        <button type="button" role="tab" aria-selected="{{ $profileTab === 'company' ? 'true' : 'false' }}" class="{{ $profileTab === 'company' ? 'selected' : '' }}" wire:click="setProfileTab('company')">▦ 1. Informasi Perusahaan</button>
        <button type="button" role="tab" aria-selected="{{ $profileTab === 'account' ? 'true' : 'false' }}" class="{{ $profileTab === 'account' ? 'selected' : '' }}" wire:click="setProfileTab('account')">♙ 2. Pengaturan Akun</button>
        <button type="button" role="tab" aria-selected="{{ $profileTab === 'security' ? 'true' : 'false' }}" class="{{ $profileTab === 'security' ? 'selected' : '' }}" wire:click="setProfileTab('security')">⬟ 3. Keamanan</button>
    </nav>

    @php
        $coverSource = $coverUpload
            ? $coverUpload->temporaryUrl()
            : ($companyData['cover']
                ? (str_starts_with($companyData['cover'], 'http') ? $companyData['cover'] : asset('storage/'.$companyData['cover']))
                : null);
        $picPhotoSource = $picPhotoUpload ? $picPhotoUpload->temporaryUrl() : (!empty($accountPhoto) ? asset('storage/'.$accountPhoto) : null);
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
            <div class="cp-company-logo">
                @if($companyData['logo'])
                    <img src="{{ str_starts_with($companyData['logo'], 'http') ? $companyData['logo'] : asset('storage/'.$companyData['logo']) }}" alt="Logo {{ $companyData['name'] }}">
                @else
                    <span>{{ collect(explode(' ', $companyData['name']))->filter()->take(2)->map(fn($w) => mb_substr($w,0,1))->implode('') }}</span>
                @endif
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
                <div class="cp-legal-summary"><strong>⬟ Legalitas & PKS {{ $companyData['verified'] ? 'Terverifikasi' : 'Perlu Verifikasi' }}</strong><p>Status ditampilkan mengikuti catatan verifikasi perusahaan yang tersimpan di POLAR.</p></div>
                @forelse($documents as $document)
                    <div class="cp-legal-document"><div><small>{{ $document['type'] }}</small><strong>{{ $document['number'] ?: 'Nomor dokumen belum diisi' }}</strong>@if($document['valid_until'])<small>Berlaku sampai {{ \Carbon\Carbon::parse($document['valid_until'])->translatedFormat('d M Y') }}</small>@endif</div><b class="{{ in_array(strtoupper($document['status']), ['APPROVED','VALID','VERIFIED','DEMO'], true) ? 'valid' : 'pending' }}">{{ strtoupper($document['status']) }}</b>@if($document['url'])<a href="{{ str_starts_with($document['url'], 'http') ? $document['url'] : asset('storage/'.$document['url']) }}" target="_blank" rel="noopener">↗</a>@endif</div>
                @empty
                    <div class="cp-legal-empty">Dokumen legal perusahaan belum tercatat.</div>
                @endforelse
                <div class="cp-legal-upload"><label>＋ Unggah Addendum / Pembaruan SK<input type="file" accept="application/pdf" wire:model="legalDocumentUpload"></label><button type="button" class="cp-upload-submit" wire:click="uploadLegalDocument" wire:loading.attr="disabled" wire:target="uploadLegalDocument">Unggah PDF</button><small wire:loading wire:target="uploadLegalDocument">Mengunggah dokumen...</small></div>
                <div class="cp-legal-footnote">Berkas legalitas ditampilkan dari data dokumen perusahaan. Dokumen baru menunggu verifikasi Admin.</div>
            </aside>
        </div>
    @elseif($profileTab === 'account')
        @include('livewire.company.profile-account')
    @else
        @include('livewire.company.profile-security')
    @endif
</div>
