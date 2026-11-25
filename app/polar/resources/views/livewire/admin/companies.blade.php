<div class="admin-page polar-company-directory">
    <div class="admin-breadcrumb">
        <span>Admin Portal</span><x-polar-icon name="chevron-right" size="13"/>
        <span>Manajemen Pengguna</span><x-polar-icon name="chevron-right" size="13"/>
        <strong>Mitra Perusahaan</strong>
    </div>

    <header class="polar-company-page-heading">
        <h1>Direktori &amp; Manajemen Mitra Industri &amp; MBKM</h1>
        <p>Pengelolaan data legalitas Memorandum of Understanding (MoU), Perjanjian Kerja Sama (PKS), verifikasi kuota magang 20 SKS, serta monitoring transaksi proyek teaching factory (TEFA).</p>
    </header>

    <section class="polar-company-filter-card" aria-label="Filter mitra perusahaan">
        <label class="polar-company-search">
            <x-polar-icon name="search" size="18"/>
            <input type="search" wire:model.live.debounce.350ms="companySearch" placeholder="Cari nama perusahaan, PIC, bidang industri, nomor MoU..." aria-label="Cari mitra perusahaan">
        </label>
        <select wire:model.live="companyCategoryFilter" aria-label="Kategori industri">
            <option value="ALL">Semua Kategori Industri</option>
            <option value="BUMN">BUMN Resmi</option>
            <option value="SWASTA">Swasta &amp; Agrotech</option>
            <option value="UMKM">UMKM Binaan</option>
        </select>
        <select wire:model.live="companyVerificationFilter" aria-label="Status kerja sama">
            <option value="ALL">Status Kerja Sama</option>
            <option value="APPROVED">Terverifikasi</option>
            <option value="PENDING">Menunggu Verifikasi</option>
            <option value="REJECTED">Perlu Perbaikan</option>
        </select>
        <select wire:model.live="companySort" aria-label="Urutkan mitra">
            <option value="newest">Urutan: Terbaru</option>
            <option value="name">Nama Perusahaan</option>
            <option value="active">Aktivitas Terbanyak</option>
        </select>
    </section>

    @if (session()->has('admin-module-notice'))
        <div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17"/> {{ session('admin-module-notice') }}</div>
    @endif

    <section class="polar-company-table-card">
        <div class="polar-company-table-wrap">
            <table class="polar-company-table">
                <thead>
                    <tr>
                        <th>MITRA INDUSTRI &amp; DOMISILI</th>
                        <th>PERSON IN CHARGE (PIC)</th>
                        <th>LEGALITAS &amp; MASA BERLAKU</th>
                        <th>KETERLIBATAN VOKASI / KUOTA</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($companies as $company)
                        @php
                            $ownership = strtoupper((string) ($company->ownership_type ?? ''));
                            $verification = strtoupper((string) ($company->verification_status ?? 'BELUM DIVERIFIKASI'));
                            $name = (string) ($company->company_name ?? 'Perusahaan');
                            $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1));
                            $activeJobs = (int) ($company->active_jobs ?? 0);
                            $totalJobs = (int) ($company->total_jobs ?? 0);
                            $quota = (int) ($company->quota_total ?? 0);
                            $legalClass = $verification === 'APPROVED' ? 'approved' : ($verification === 'PENDING' ? 'pending' : ($verification === 'REJECTED' ? 'rejected' : 'unknown'));
                            $picEmail = $company->pic_email ?? null;
                            $picPhone = $company->pic_phone ?? $company->phone ?? null;
                        @endphp
                        <tr wire:key="company-row-{{ $company->id_company }}">
                            <td>
                                <div class="polar-company-identity">
                                    <span class="polar-company-avatar">{{ $initial !== '' ? $initial : 'M' }}</span>
                                    <div class="polar-company-identity-copy">
                                        <strong>{{ $name }}</strong>
                                        <span class="polar-company-address"><x-polar-icon name="pin" size="13"/> {{ $company->address ?? 'Domisili belum dicatat' }}</span>
                                        <small>{{ $company->industry_sector ?? 'Bidang industri belum dicatat' }}</small>
                                    </div>
                                    @if (str_contains($ownership, 'BUMN'))
                                        <span class="polar-company-ownership navy">BUMN Resmi</span>
                                    @elseif (str_contains($ownership, 'UMKM'))
                                        <span class="polar-company-ownership blue">Binaan Vokasi</span>
                                    @elseif (str_contains($ownership, 'SWASTA'))
                                        <span class="polar-company-ownership blue">Swasta</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="polar-company-pic">
                                    <strong>{{ $company->pic_name ?? 'PIC belum dicatat' }}</strong>
                                    @if ($picEmail)<a href="mailto:{{ $picEmail }}">{{ $picEmail }}</a>@else<span>Email belum dicatat</span>@endif
                                    @if ($picPhone)<small>{{ $picPhone }}</small>@endif
                                </div>
                            </td>
                            <td>
                                <div class="polar-company-legal">
                                    <span class="polar-company-status {{ $legalClass }}"><x-polar-icon name="check-circle" size="13"/> {{ $verification === 'APPROVED' ? 'MoU Aktif' : str_replace('_', ' ', $verification) }}</span>
                                    @if ($company->latest_valid_until ?? null)
                                        <small>Berlaku s/d {{ \Illuminate\Support\Carbon::parse($company->latest_valid_until)->format('Y') }}</small>
                                    @endif
                                    <small>{{ (int) ($company->document_count ?? 0) }} dokumen legal tercatat</small>
                                </div>
                            </td>
                            <td>
                                <div class="polar-company-involvement">
                                    <strong>{{ $activeJobs }} {{ $activeJobs === 1 ? 'Program Aktif' : 'Program Aktif' }}</strong>
                                    <span>{{ $quota > 0 ? number_format($quota, 0, ',', '.').' Kuota Mahasiswa' : 'Kuota belum dicatat' }}</span>
                                    <small>{{ $totalJobs }} lowongan/program tersimpan</small>
                                </div>
                            </td>
                            <td class="polar-company-action-cell">
                                <a class="polar-company-detail-button" href="{{ route('admin.companies.show', ['id' => $company->id_company]) }}" wire:navigate>Detail &amp; Kuota</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="polar-company-empty">
                                    <x-polar-icon name="building" size="25"/>
                                    <strong>Belum ada mitra yang cocok</strong>
                                    <p>Periksa kembali kata kunci dan filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="polar-company-table-footer">
            <span>Menampilkan <strong>{{ $companies->firstItem() ?? 0 }}–{{ $companies->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($companies->total(), 0, ',', '.') }}</strong> Mitra Industri POLAR</span>
            <div class="polar-company-pagination">{{ $companies->links() }}</div>
        </footer>
    </section>
    <p class="polar-company-data-note">Data direktori ditampilkan dari database POLAR. Informasi yang belum tersedia pada database ditandai sebagai belum dicatat.</p>
</div>
