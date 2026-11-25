@if($isSecurityPage)
    @include('livewire.admin.security-backup')
@else
<div class="admin-page">
    <div class="admin-breadcrumb"><span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14"/><span>Manajemen Portal</span><x-polar-icon name="chevron-right" size="14"/><strong>{{ $heading }}</strong></div>

    <section class="admin-page-heading module-heading">
        <div><h1>{{ $heading }}</h1><p>{{ $description }}</p></div>
        @if($isSecurityPage)<span class="admin-live-status"><i></i> Pemeriksaan koneksi</span>@endif
    </section>

    @if(count($summary) && !$isSecurityPage)
        <section class="admin-module-summary">
            @foreach($summary as $item)
                <article><small>{{ $item['label'] }}</small><strong>{{ is_numeric($item['value']) ? number_format((float)$item['value'], 0, ',', '.') : $item['value'] }}</strong></article>
            @endforeach
        </section>
    @endif

    @if($this->section === 'keamanan-backup')
        <section class="admin-security-grid">
            @foreach($summary as $item)
                <article class="admin-security-item"><span class="admin-stat-icon teal"><x-polar-icon name="shield" size="22"/></span><small>{{ $item['label'] }}</small><strong>{{ $item['value'] }}</strong></article>
            @endforeach
        </section>
    @endif

    @if(session()->has('admin-module-notice'))<div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17"/> {{ session('admin-module-notice') }}</div>@endif

    @if($this->section !== 'keamanan-backup')
        <section class="admin-table-card">
            <div class="admin-table-toolbar">
                <div><h2>{{ $heading }}</h2><p>Gunakan pencarian untuk menemukan data tanpa menelusuri satu per satu.</p></div>
                <label class="admin-table-search"><x-polar-icon name="search" size="18"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Cari data, nama, kode, status..."></label>
            </div>
            @if($note)<div class="admin-info-note"><x-polar-icon name="info" size="16"/><span>{{ $note }}</span></div>@endif
            <div class="admin-table-scroll">
                <table class="admin-data-table">
                    <thead><tr>@foreach($columns as $column)<th>{{ $column['label'] }}</th>@endforeach @if(in_array($this->section, ['mitra-perusahaan','verifikasi-lowongan'], true))<th>Aksi</th>@endif</tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                @foreach($columns as $column)
                                    @php
                                        $value = data_get($row, $column['key']);
                                        $key = $column['key'];
                                        if ($key === 'read_label') $value = (int) data_get($row, 'is_read') === 1 ? 'Dibaca' : 'Belum dibaca';
                                        if ($value instanceof \DateTimeInterface) $value = $value->format('d M Y H:i');
                                        elseif (is_string($value) && in_array($key, ['created_at','updated_at','admin_since','baak_review_submitted_at','sent_at'], true) && $value !== '') { try { $value = \Illuminate\Support\Carbon::parse($value)->format('d M Y H:i'); } catch (\Throwable $e) {} }
                                        $display = trim((string)($value ?? ''));
                                    @endphp
                                    <td>
                                        @if($key === 'status' || $key === 'verification_status' || $key === 'baak_review_status' || $key === 'event' || $key === 'priority' || $key === 'role' || $key === 'type')
                                            @if($display !== '')<span class="admin-status-pill {{ in_array(strtoupper($display), ['APPROVED','PUBLISHED','PAID','COMPLETED','RESOLVED','DIBACA','ADMIN'], true) ? 'success' : (in_array(strtoupper($display), ['PENDING','OPEN','NORMAL','SUBMITTED','BELUM DIBACA'], true) ? 'warning' : 'info') }}">{{ str_replace('_', ' ', $display) }}</span>@else<span class="admin-muted">—</span>@endif
                                        @elseif(in_array($key, ['description','message','last_message','chronology'], true))
                                            <span class="admin-cell-long" title="{{ $display }}">{{ $display !== '' ? \Illuminate\Support\Str::limit($display, 125) : '—' }}</span>
                                        @else
                                            <span>{{ $display !== '' ? $display : '—' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                @if($this->section === 'mitra-perusahaan')
                                    <td><div class="admin-row-actions">
                                        @if(data_get($row, 'verification_status') === 'PENDING')
                                            <button type="button" class="admin-action-approve" wire:click="approveCompany({{ (int) data_get($row, 'id_company') }})" wire:confirm="Setujui verifikasi mitra ini?">Setujui</button>
                                            <button type="button" class="admin-action-reject" wire:click="startReject('company', {{ (int) data_get($row, 'id_company') }})">Tolak</button>
                                        @else <span class="admin-muted">Tidak ada tindakan</span> @endif
                                    </div></td>
                                @elseif($this->section === 'verifikasi-lowongan')
                                    <td><div class="admin-row-actions">
                                        @if(in_array(data_get($row, 'baak_review_status'), ['PENDING','SUBMITTED','UNDER_REVIEW'], true))
                                            <button type="button" class="admin-action-approve" wire:click="approveJob({{ (int) data_get($row, 'id_job') }})" wire:confirm="Setujui dan publikasikan lowongan ini?">Setujui</button>
                                            <button type="button" class="admin-action-reject" wire:click="startReject('job', {{ (int) data_get($row, 'id_job') }})">Tolak</button>
                                        @else <span class="admin-muted">Tidak ada tindakan</span> @endif
                                    </div></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ max(count($columns), 1) }}"><div class="admin-empty-state"><span class="admin-empty-icon"><x-polar-icon name="inbox" size="25"/></span><strong>Belum ada data yang ditampilkan</strong><p>Data akan muncul otomatis ketika tersedia pada database POLAR atau sesuai kata kunci pencarian.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rejectTargetType && $rejectTargetId)
                <form class="admin-rejection-panel" wire:submit="submitRejection">
                    <div><strong>Tolak {{ $rejectTargetType === 'company' ? 'verifikasi mitra' : 'pengajuan lowongan' }} #{{ $rejectTargetId }}</strong><p>Masukkan alasan yang akan tersimpan pada catatan verifikasi dan log audit.</p></div>
                    <textarea wire:model="rejectionReason" rows="3" placeholder="Tuliskan alasan penolakan minimal 8 karakter..."></textarea>
                    @error('rejectionReason')<small class="admin-validation-error">{{ $message }}</small>@enderror
                    <div class="admin-row-actions"><button class="admin-action-reject" type="submit">Simpan Penolakan</button><button class="admin-action-neutral" type="button" wire:click="cancelReject">Batal</button></div>
                </form>
            @endif
            @if(method_exists($rows, 'links'))<div class="admin-pagination">{{ $rows->links() }}</div>@endif
        </section>
    @endif
</div>

@endif
