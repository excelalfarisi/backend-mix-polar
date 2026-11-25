<form wire:submit="submitFreelanceOffer" class="cj-wrap">
    <div class="fo-note" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
        <span><strong>Zona waktu sistem:</strong> WIB (Asia/Jakarta)</span>
        <span>Waktu server saat ini: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB</span>
    </div>
    <style>
        .fo-note{padding:11px 13px;border-radius:9px;background:#edf8ff;border:1px solid #d6e9fb;color:#435f7a;font-size:10px;line-height:1.55}.fo-warning{background:#fff8e9;border-color:#f1dfb6;color:#795b23}.fo-progress{display:flex;align-items:center;gap:10px;padding:10px 12px;background:#f4f8ff;border-radius:8px;font-size:10px;color:#52647c}.fo-progress strong{color:#102b45}.fo-progress .good{color:#00776d}.fo-milestone{display:grid;grid-template-columns:minmax(0,1fr) 100px 145px 34px;gap:8px;align-items:start;padding:11px;background:#f5f8fd;border:1px solid #e5edf7;border-radius:9px}.fo-milestone .cj-field{gap:4px}.fo-milestone label{font-size:9px;font-weight:800;color:#5e6f84}.fo-milestone input,.fo-milestone textarea{width:100%;border:1px solid #dfe8f2;background:#fff;border-radius:7px;padding:8px;font-size:10px;color:#17334e}.fo-milestone textarea{min-height:52px;resize:vertical}.fo-milestone-remove{border:0;background:#ffeaea;color:#a33;border-radius:7px;height:32px;font-size:17px;cursor:pointer}.fo-option{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:8px;background:#eff4ff;color:#394d63;font-size:10px}.fo-option input{accent-color:#008578}.fo-check-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.fo-readonly{padding:10px 11px;background:#eff4ff;border-radius:8px;font-size:10px;color:#243d56;min-height:36px}.fo-total{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:10px;font-weight:850;padding:10px 12px;border-radius:8px;background:#e7f8f4;color:#006d66}.fo-help{font-size:9px;color:#7c899b;line-height:1.5}.fo-divider{height:1px;background:#e8eef5;margin:2px 0}@media(max-width:760px){.fo-milestone{grid-template-columns:1fr 1fr}.fo-milestone .wide{grid-column:1/-1}.fo-check-grid{grid-template-columns:1fr}}
    </style>

    <div style="display:flex;justify-content:flex-end;align-items:center;gap:8px;flex-wrap:wrap">
        <span class="fo-help">Butuh gambaran isi form?</span>
        <button type="button" class="cj-add" wire:click="fillPahawangExample">Isi Contoh Proyek Website Wisata Pahawang</button>
    </div>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">1</span><div><h2>Identitas &amp; Ringkasan Proyek</h2><p>Jelaskan kebutuhan klien dan hasil yang ingin dicapai. Contoh: Website destinasi wisata Pulau Pahawang.</p></div></div><span class="cj-step">Langkah<br>1/6</span></div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Nama Proyek <em>*</em></label><input class="cj-input" type="text" maxlength="180" wire:model="projectTitle" placeholder="Contoh: Pembuatan Website Wisata Pulau Pahawang">@error('projectTitle')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Jenis Proyek <em>*</em></label><select class="cj-select" wire:model="projectType">@foreach($freelanceProjectTypes as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@error('projectType')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field full"><label class="cj-label">Kode Referensi / Nama Klien</label><input class="cj-input" type="text" maxlength="80" wire:model="projectReference" placeholder="Opsional, misalnya: PHW-WEB-2026 atau Dinas Pariwisata Pesawaran">@error('projectReference')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field full"><label class="cj-label">Ringkasan Kebutuhan Klien <em>*</em></label><textarea class="cj-textarea" wire:model="projectSummary" placeholder="Ceritakan masalah yang ingin diselesaikan, target pengguna, tujuan bisnis, dan hasil yang diharapkan."></textarea><span class="fo-help">Minimal 40 karakter. Tuliskan konteks proyek yang cukup agar developer memahami kebutuhan klien.</span>@error('projectSummary')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field full"><label class="cj-label">Ruang Lingkup Pekerjaan (Scope of Work) <em>*</em></label><textarea class="cj-textarea" style="min-height:145px" wire:model="projectScope" placeholder="Contoh: analisis kebutuhan; desain UI/UX halaman beranda, destinasi, paket wisata, galeri dan kontak; frontend responsif; backend CMS; integrasi formulir pemesanan; pengujian; deployment."></textarea><span class="fo-help">Tuliskan fitur, integrasi, jenis pengguna, halaman, platform, dan pekerjaan teknis yang memang diminta.</span>@error('projectScope')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field full"><label class="cj-label">Di Luar Ruang Lingkup (Out of Scope) <em>*</em></label><textarea class="cj-textarea" style="min-height:80px" wire:model="projectExclusions"></textarea><span class="fo-help">Perjelas hal yang tidak termasuk agar tidak muncul ekspektasi pekerjaan tambahan tanpa persetujuan.</span>@error('projectExclusions')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field full"><label class="cj-label">Deliverables / Hasil yang Wajib Diserahkan <em>*</em><small>Minimal 2 hasil</small></label>
                <div class="cj-responsibility-list">@foreach($projectDeliverables as $index=>$deliverable)<div class="cj-responsibility" wire:key="freelance-deliverable-{{ $index }}"><span style="color:#008578">✓</span><input class="cj-input" type="text" maxlength="500" wire:model="projectDeliverables.{{ $index }}" placeholder="Hasil pekerjaan {{ $index+1 }}">@if(count($projectDeliverables)>2)<button type="button" class="cj-remove" wire:click="removeProjectDeliverable({{ $index }})">×</button>@endif</div>@error('projectDeliverables.'.$index)<span class="cj-error">{{ $message }}</span>@enderror @endforeach</div>
                <button type="button" class="cj-add" wire:click="addProjectDeliverable">＋ Tambah Deliverable</button>@error('projectDeliverables')<span class="cj-error">{{ $message }}</span>@enderror
            </div>
        </div>
    </section>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">2</span><div><h2>Teknis, Lokasi &amp; Jadwal Proyek</h2><p>Tetapkan pola kolaborasi, teknologi, dan batas waktu yang realistis.</p></div></div><span class="cj-step">Langkah<br>2/6</span></div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Tech Stack / Teknologi</label><input class="cj-input" type="text" wire:model="projectTechStack" placeholder="Laravel, Vue.js, MySQL, Figma, REST API">@error('projectTechStack')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Model Kolaborasi <em>*</em></label><select class="cj-select" wire:model="projectWorkModel">@foreach($freelanceWorkModels as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@error('projectWorkModel')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Lokasi / Alamat Kerja @if($projectWorkModel!=='REMOTE')<em>*</em>@endif</label><input class="cj-input" type="text" wire:model="projectLocation" placeholder="Bandar Lampung / alamat lokasi klien">@error('projectLocation')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Estimasi Durasi <em>*</em></label><input class="cj-input" type="text" wire:model="projectDuration" maxlength="80" placeholder="Contoh: 6 minggu">@error('projectDuration')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Tanggal Mulai <em>*</em></label><input class="cj-input" type="date" wire:model="projectStartDate">@error('projectStartDate')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Target Selesai <em>*</em></label><input class="cj-input" type="date" wire:model="projectEndDate">@error('projectEndDate')<span class="cj-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="fo-note"><strong>Aturan perubahan jadwal:</strong> keterlambatan pemberian materi, akses, keputusan, atau feedback dari klien dapat menggeser jadwal secara proporsional setelah dikonfirmasi kedua pihak.</div>
    </section>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">3</span><div><h2>Nilai Proyek &amp; Termin Pembayaran</h2><p>Tetapkan nilai total proyek dan pembayaran berdasarkan hasil kerja yang dapat diperiksa.</p></div></div><span class="cj-step">Langkah<br>3/6</span></div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Nilai Total Proyek (IDR) <em>*</em></label><div class="cj-money-prefix"><b>Rp</b><input class="cj-input" type="number" min="100000" step="10000" wire:model="projectBudget" placeholder="15000000"></div><span class="fo-help">Nilai total jasa proyek. Biaya layanan pihak ketiga dan pajak dijelaskan pada ketentuan.</span>@error('projectBudget')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Batas Pembayaran Invoice (hari) <em>*</em></label><input class="cj-input" type="number" min="1" max="30" wire:model="projectPaymentDueDays">@error('projectPaymentDueDays')<span class="cj-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="fo-note">Pembayaran dilakukan langsung antara klien dan developer berdasarkan invoice serta termin yang disepakati. <strong>POLAR pada tahap ini tidak menahan dana (escrow), tidak memproses transfer, dan tidak menjamin pembayaran.</strong></div>
        <div class="cj-field"><label class="cj-label">Milestone &amp; Termin Pembayaran <em>*</em><small>Total persentase wajib 100%</small></label>
            @php $milestonePercentTotal = collect($projectMilestones)->sum(fn($milestone)=>(float)($milestone['percent']??0)); @endphp
            <div class="fo-total"><span>Total alokasi pembayaran</span><strong class="{{ abs(round($milestonePercentTotal,2)-100)<0.01?'good':'' }}">{{ number_format($milestonePercentTotal,2,',','.') }}%</strong></div>
            <div class="cj-responsibility-list">@foreach($projectMilestones as $index=>$milestone)<div class="fo-milestone" wire:key="freelance-milestone-{{ $index }}">
                <div class="cj-field wide"><label>Milestone {{ $index+1 }} · Nama Tahap</label><input type="text" maxlength="150" wire:model="projectMilestones.{{ $index }}.title" placeholder="Contoh: Persetujuan desain UI/UX">@error('projectMilestones.'.$index.'.title')<span class="cj-error">{{ $message }}</span>@enderror</div>
                <div class="cj-field"><label>Persentase (%)</label><input type="number" min="0.01" max="100" step="0.01" wire:model="projectMilestones.{{ $index }}.percent" placeholder="30">@error('projectMilestones.'.$index.'.percent')<span class="cj-error">{{ $message }}</span>@enderror</div>
                <div class="cj-field"><label>Target Tanggal</label><input type="date" wire:model="projectMilestones.{{ $index }}.due_date">@error('projectMilestones.'.$index.'.due_date')<span class="cj-error">{{ $message }}</span>@enderror</div>
                <div class="cj-field"><label>&nbsp;</label>@if(count($projectMilestones)>2)<button type="button" class="fo-milestone-remove" wire:click="removeProjectMilestone({{ $index }})" aria-label="Hapus milestone">×</button>@else<span class="fo-help">Wajib 2+</span>@endif</div>
                <div class="cj-field wide"><label>Trigger / Hasil yang Harus Dicapai</label><textarea wire:model="projectMilestones.{{ $index }}.description" placeholder="Jelaskan kondisi saat termin ini dapat ditagihkan."></textarea>@error('projectMilestones.'.$index.'.description')<span class="cj-error">{{ $message }}</span>@enderror</div>
            </div>@endforeach</div>
            <button type="button" class="cj-add" wire:click="addProjectMilestone">＋ Tambah Milestone</button>
            @error('projectMilestones')<span class="cj-error">{{ $message }}</span>@enderror
        </div>
    </section>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">4</span><div><h2>Kriteria Penerimaan, Revisi &amp; Dukungan</h2><p>Pastikan definisi selesai dan masa perbaikan disepakati sebelum pekerjaan dimulai.</p></div></div><span class="cj-step">Langkah<br>4/6</span></div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Jumlah Putaran Revisi <em>*</em></label><input class="cj-input" type="number" min="0" max="10" wire:model="projectRevisionRounds"><span class="fo-help">Revisi adalah penyesuaian dalam scope, bukan fitur baru.</span>@error('projectRevisionRounds')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Masa Pemeriksaan Klien (hari) <em>*</em></label><input class="cj-input" type="number" min="2" max="20" wire:model="projectAcceptanceDays"><span class="fo-help">Periode untuk menguji dan memberi catatan tertulis atas milestone.</span>@error('projectAcceptanceDays')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Garansi Perbaikan Bug (hari) <em>*</em></label><input class="cj-input" type="number" min="0" max="365" wire:model="projectWarrantyDays">@error('projectWarrantyDays')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Dukungan Pasca-Serah Terima (hari) <em>*</em></label><input class="cj-input" type="number" min="0" max="365" wire:model="projectSupportDays">@error('projectSupportDays')<span class="cj-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="cj-field"><label class="cj-label">Kriteria Penerimaan / Acceptance Criteria <em>*</em></label><textarea class="cj-textarea" wire:model="projectAcceptanceCriteria"></textarea>@error('projectAcceptanceCriteria')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-field"><label class="cj-label">Materi, Akses &amp; Kewajiban Klien <em>*</em></label><textarea class="cj-textarea" wire:model="projectClientInputs"></textarea>@error('projectClientInputs')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="fo-note">Masa garansi mencakup perbaikan bug yang dapat direproduksi dan menyimpang dari scope yang disetujui. Penambahan fitur, perubahan kebutuhan, gangguan hosting/domain, dan layanan pihak ketiga tidak otomatis menjadi pekerjaan garansi.</div>
    </section>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">5</span><div><h2>Perubahan Scope, Hak Kekayaan Intelektual &amp; Kerahasiaan</h2><p>Klausul ini melindungi kedua pihak dan menjelaskan pemakaian hasil kerja.</p></div></div><span class="cj-step">Langkah<br>5/6</span></div>
        <div class="cj-field"><label class="cj-label">Prosedur Change Request <em>*</em></label><textarea class="cj-textarea" wire:model="projectChangeTerms"></textarea>@error('projectChangeTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-field"><label class="cj-label">Hak Cipta, Source Code &amp; Lisensi <em>*</em></label><textarea class="cj-textarea" wire:model="projectIpTerms"></textarea>@error('projectIpTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-field"><label class="cj-label">Kerahasiaan Informasi (NDA) <em>*</em></label><textarea class="cj-textarea" wire:model="projectConfidentialityTerms"></textarea>@error('projectConfidentialityTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-field"><label class="cj-label">Keamanan Data &amp; Akses Sistem <em>*</em></label><textarea class="cj-textarea" wire:model="projectSecurityTerms"></textarea>@error('projectSecurityTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <label class="fo-option"><input type="checkbox" wire:model="projectPortfolioPermission"><span>Developer boleh menampilkan hasil proyek yang sudah dipublikasikan sebagai portofolio profesional, tanpa membocorkan informasi rahasia. Jika tidak dicentang, publikasi memerlukan izin tertulis terpisah.</span></label>
    </section>

    <section class="cj-section">
        <div class="cj-section-head"><div class="cj-heading"><span class="cj-number">6</span><div><h2>Pengakhiran, Pajak, Komunikasi &amp; Otorisasi</h2><p>Periksa ketentuan akhir sebelum penawaran dikirim sebagai draft kontrak proyek.</p></div></div><span class="cj-step">Langkah<br>6/6</span></div>
        <div class="cj-field"><label class="cj-label">Pembatalan &amp; Pengakhiran Kerja Sama <em>*</em></label><textarea class="cj-textarea" wire:model="projectTerminationTerms"></textarea>@error('projectTerminationTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-field"><label class="cj-label">Penyelesaian Perselisihan <em>*</em></label><textarea class="cj-textarea" wire:model="projectDisputeTerms"></textarea>@error('projectDisputeTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Pajak &amp; Biaya Pihak Ketiga <em>*</em></label><textarea class="cj-textarea" wire:model="projectTaxTerms"></textarea>@error('projectTaxTerms')<span class="cj-error">{{ $message }}</span>@enderror</div>
            <div class="cj-field"><label class="cj-label">Kanal Komunikasi &amp; Pelaporan <em>*</em></label><textarea class="cj-textarea" wire:model="projectCommunication"></textarea>@error('projectCommunication')<span class="cj-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="cj-grid">
            <div class="cj-field"><label class="cj-label">Perwakilan / PIC Klien</label><div class="fo-readonly">{{ $companyData['pic_name'] }}</div></div>
            <div class="cj-field"><label class="cj-label">Perusahaan / Klien</label><div class="fo-readonly">{{ $companyData['name'] }}</div></div>
        </div>
        <div class="fo-note fo-warning">Penawaran ini menjadi dasar kesepakatan proyek setelah disetujui kedua pihak. Untuk proyek bernilai besar atau berisiko tinggi, para pihak sebaiknya meninjau dan menandatangani perjanjian jasa/kontrak tertulis tersendiri. Persetujuan di POLAR mencatat penerimaan penawaran, bukan tanda tangan tersertifikasi atau escrow.</div>
        <div class="to-terms"><label><input type="checkbox" wire:model="confirmFreelanceOffer"><span>Saya mewakili perusahaan/klien dan menyatakan telah memeriksa ruang lingkup, deliverables, jadwal, anggaran, termin pembayaran, revisi, hak cipta, kerahasiaan, dan seluruh ketentuan. Penawaran ini akan dikirim secara pribadi kepada mahasiswa yang tertera di atas.</span></label>@error('confirmFreelanceOffer')<span class="cj-error">{{ $message }}</span>@enderror</div>
    </section>

    <div class="cj-footer">
        <div class="cj-footer-note"><x-polar-icon name="check" size="18"/><span>Penawaran proyek dikirim kepada <strong>{{ $student->full_name ?: $student->name }}</strong>. Mahasiswa dapat memeriksa semua detail dan menyetujui atau menolak melalui menu Penawaran Kerja di akun POLAR.</span></div>
        <button type="submit" class="cj-publish" wire:loading.attr="disabled" wire:target="submitFreelanceOffer"><x-polar-icon name="send" size="14"/><span wire:loading.remove wire:target="submitFreelanceOffer">Kirim Penawaran Proyek Freelance</span><span wire:loading wire:target="submitFreelanceOffer">Mengirim...</span></button>
    </div>
</form>
