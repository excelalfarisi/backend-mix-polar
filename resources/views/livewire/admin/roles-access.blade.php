<div class="admin-page polar-roles-page">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Pengaturan</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Roles &amp; Hak Akses</strong>
    </div>

    <section class="admin-page-heading polar-roles-heading">
        <div>
            <h1>Roles &amp; Hak Akses</h1>
            <p>Atur akses menu untuk setiap jenis pengguna POLAR agar setiap akun hanya melihat area yang sesuai dengan kebutuhannya.</p>
        </div>
        <span class="polar-roles-secure"><x-polar-icon name="shield" size="17" /> Pengaturan akses</span>
    </section>

    @if(session()->has('roles-access-notice'))
        <div class="admin-flash-notice"><x-polar-icon name="check-circle" size="17" /> {{ session('roles-access-notice') }}</div>
    @endif

    <section class="polar-roles-stats">
        <article class="polar-roles-stat">
            <span class="polar-roles-stat-icon navy"><x-polar-icon name="user" size="21" /></span>
            <div><small>Total Pengguna</small><strong>{{ number_format($totalUsers, 0, ',', '.') }}</strong><span>Seluruh akun terdaftar</span></div>
        </article>
        <article class="polar-roles-stat">
            <span class="polar-roles-stat-icon teal"><x-polar-icon name="shield" size="21" /></span>
            <div><small>Role Sistem</small><strong>{{ $totalRoles }}</strong><span>Jenis akun yang tersedia</span></div>
        </article>
        <article class="polar-roles-stat">
            <span class="polar-roles-stat-icon blue"><x-polar-icon name="grid" size="21" /></span>
            <div><small>Menu pada Role Terpilih</small><strong>{{ $moduleCount }}</strong><span>{{ $enabledCount }} menu sedang diizinkan</span></div>
        </article>
    </section>

    <section class="polar-role-catalog">
        <div class="polar-role-section-heading">
            <div><h2>Daftar Role</h2><p>Pilih peran untuk memfilter pengguna, mencari akun, dan mengatur hak akses menunya.</p></div>
            <span class="polar-role-count">{{ $totalRoles }} role tersedia</span>
        </div>
        <div class="polar-role-cards">
            @foreach($roleCards as $role)
                <button type="button" class="polar-role-card {{ $role['active'] ? 'active' : '' }}" wire:click="selectRole('{{ $role['key'] }}')" wire:key="role-card-{{ $role['key'] }}">
                    <span class="polar-role-card-top">
                        <span class="polar-role-icon {{ $role['tone'] }}"><x-polar-icon :name="$role['icon']" size="22" /></span>
                        @if($role['protected'])<span class="polar-role-lock"><x-polar-icon name="lock" size="13" /> Dilindungi</span>@else<span class="polar-role-arrow"><x-polar-icon name="arrow" size="16" /></span>@endif
                    </span>
                    <strong>{{ $role['label'] }}</strong>
                    <small>{{ $role['short'] }}</small>
                    <span class="polar-role-card-bottom"><b>{{ number_format($role['count'], 0, ',', '.') }}</b> pengguna <span>{{ $role['protected'] ? 'Akses penuh' : 'Kelola akses' }}</span></span>
                </button>
            @endforeach
        </div>
    </section>

    <section class="polar-role-detail-grid">
        <div class="polar-role-access-card">
            <div class="polar-role-detail-heading">
                <div class="polar-role-detail-title">
                    <span class="polar-role-icon {{ $selectedDefinition['tone'] }}"><x-polar-icon :name="$selectedDefinition['icon']" size="22" /></span>
                    <div><small>Pengaturan role</small><h2>{{ $selectedDefinition['label'] }}</h2><p>{{ $selectedDefinition['description'] }}</p></div>
                </div>
                @if($selectedDefinition['protected'])
                    <span class="polar-role-readonly"><x-polar-icon name="lock" size="14" /> Akses inti</span>
                @else
                    <span class="polar-role-editable"><i></i> Dapat diatur</span>
                @endif
            </div>

            @if($selectedDefinition['protected'])
                <div class="polar-role-protected-note">
                    <span><x-polar-icon name="shield" size="24" /></span>
                    <div><strong>Administrator memiliki akses penuh</strong><p>Role Administrator dilindungi agar pengaturan hak akses tidak mengunci akun pengelola sistem. Akun Admin tetap dikelola melalui menu Data Administrator.</p></div>
                </div>
                <div class="polar-role-admin-capabilities">
                    <span><x-polar-icon name="check-circle" size="16" /> Dashboard Admin</span>
                    <span><x-polar-icon name="check-circle" size="16" /> Manajemen Pengguna</span>
                    <span><x-polar-icon name="check-circle" size="16" /> Verifikasi &amp; Moderasi</span>
                    <span><x-polar-icon name="check-circle" size="16" /> Manajemen Akun</span>
                </div>
            @else
                <div class="polar-role-permission-intro"><div><strong>Matriks Hak Akses Menu</strong><p>Aktifkan atau nonaktifkan akses halaman untuk seluruh pengguna dengan role ini.</p></div><span>{{ $enabledCount }} / {{ $moduleCount }} aktif</span></div>

                @foreach($moduleGroups as $groupName => $modules)
                    <div class="polar-permission-group" wire:key="permission-group-{{ $groupName }}">
                        <div class="polar-permission-group-title"><span>{{ $groupName }}</span><small>{{ $modules->count() }} menu</small></div>
                        @foreach($modules as $module)
                            <label class="polar-permission-row" wire:key="permission-{{ $module['property'] }}">
                                <span class="polar-permission-copy"><strong>{{ $module['label'] }}</strong><small>{{ $module['description'] }}</small></span>
                                <span class="polar-switch-wrap">
                                    <input type="checkbox" wire:model.live="moduleAccess.{{ $module['property'] }}" aria-label="Akses {{ $module['label'] }}">
                                    <span class="polar-switch"></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endforeach

                <div class="polar-role-savebar">
                    <button type="button" class="polar-role-reset" wire:click="restoreDefaults" wire:confirm="Pulihkan semua akses menu untuk role ini?"><x-polar-icon name="workflow" size="16" /> Pulihkan Default</button>
                    <button type="button" class="polar-role-save" wire:click="savePermissions" wire:loading.attr="disabled" wire:target="savePermissions"><x-polar-icon name="check" size="16" /><span wire:loading.remove wire:target="savePermissions">Simpan Perubahan</span><span wire:loading wire:target="savePermissions">Menyimpan...</span></button>
                </div>
            @endif
        </div>

        <aside class="polar-role-members-card">
            <div class="polar-role-members-heading"><div><h2>Pengguna dalam Role</h2><p>Daftar akun yang menggunakan role {{ $selectedDefinition['label'] }}.</p></div><span>{{ $members?->total() ?? 0 }}</span></div>
            <label class="polar-role-member-search"><x-polar-icon name="search" size="17" /><input type="search" wire:model.live.debounce.300ms="memberSearch" placeholder="Cari nama, email, atau ID akun..."></label>
            <div class="polar-account-status-filters" aria-label="Filter status akun">
                @foreach(['ALL' => 'Semua', 'ACTIVE' => 'Aktif', 'INACTIVE' => 'Nonaktif', 'BLOCKED' => 'Diblokir', 'DELETED' => 'Dihapus'] as $filterKey => $filterLabel)
                    <button type="button" class="{{ $accountStatusFilter === $filterKey ? 'active' : '' }}" wire:click="setAccountStatusFilter('{{ $filterKey }}')">{{ $filterLabel }}</button>
                @endforeach
            </div>
            <div class="polar-role-member-list">
                @forelse($members ?? [] as $member)
                    @php
                        $memberStatus = strtoupper((string) ($member->account_status ?? 'ACTIVE'));
                    @endphp
                    <div class="polar-role-member polar-role-member-managed" wire:key="role-member-{{ $member->id_user }}">
                        <span class="polar-member-avatar">{{ mb_strtoupper(mb_substr(trim((string) $member->full_name), 0, 1)) }}</span>
                        <span class="polar-member-copy"><strong>{{ $member->full_name }}</strong><small>{{ $member->email }} · #{{ $member->id_user }}</small>
                            <span class="polar-account-status-badge {{ strtolower($memberStatus) }}">{{ ['ACTIVE' => 'Aktif', 'INACTIVE' => 'Nonaktif', 'BLOCKED' => 'Diblokir', 'DELETED' => 'Dihapus'][$memberStatus] ?? $memberStatus }}</span>
                            @if(!empty($member->account_status_reason))<small class="polar-account-reason">Alasan: {{ $member->account_status_reason }}</small>@endif
                        </span>
                        @if($selectedRole !== 'ADMIN')
                            <span class="polar-account-actions">
                                @if($memberStatus === 'ACTIVE')
                                    <button type="button" class="subtle" wire:click="beginAccountAction({{ $member->id_user }}, 'INACTIVE')">Nonaktifkan</button>
                                    <button type="button" class="warning" wire:click="beginAccountAction({{ $member->id_user }}, 'BLOCKED')">Blokir</button>
                                    <button type="button" class="danger" wire:click="beginAccountAction({{ $member->id_user }}, 'DELETED')">Hapus</button>
                                @else
                                    <button type="button" class="restore" wire:click="beginAccountAction({{ $member->id_user }}, 'ACTIVE')">{{ $memberStatus === 'DELETED' ? 'Pulihkan' : 'Aktifkan' }}</button>
                                @endif
                            </span>
                        @else
                            <span class="polar-member-id">Dilindungi</span>
                        @endif
                    </div>
                @empty
                    <div class="polar-role-empty"><span><x-polar-icon name="user" size="22" /></span><strong>Belum ada pengguna</strong><p>Akun dengan role dan status ini akan muncul di sini setelah terdaftar.</p></div>
                @endforelse
            </div>
            @if($members && $members->hasPages())<div class="polar-role-members-pagination">{{ $members->links() }}</div>@endif
            <div class="polar-role-members-foot"><x-polar-icon name="info" size="15" /> Filter role berada di kartu atas. Nonaktif, blokir, dan hapus akan mencegah akun masuk ke portal.</div>
        </aside>
    </section>

    @if($accountActionUserId && $accountActionUser)
        <div class="polar-account-action-overlay" role="presentation">
            <section class="polar-account-action-modal" role="dialog" aria-modal="true" aria-labelledby="polar-account-action-title">
                <div class="polar-account-action-heading">
                    <span><x-polar-icon name="shield-alert" size="22" /></span>
                    <div><h2 id="polar-account-action-title">{{ ['ACTIVE' => 'Aktifkan akun', 'INACTIVE' => 'Nonaktifkan akun', 'BLOCKED' => 'Blokir akun', 'DELETED' => 'Hapus akun dari portal'][$accountActionStatus] ?? 'Ubah status akun' }}</h2><p>{{ $accountActionUser->full_name }} · {{ $accountActionUser->email }}</p></div>
                </div>
                <div class="polar-account-action-warning">
                    @if($accountActionStatus === 'DELETED')
                        Akun akan dikeluarkan dari akses POLAR dan tidak dapat login. Riwayat transaksi, lamaran, serta percakapan tetap disimpan agar relasi data dan audit tidak rusak. Ini adalah penghapusan lunak (soft delete), bukan penghapusan fisik.
                    @elseif($accountActionStatus === 'BLOCKED')
                        Akun akan diblokir dan tidak dapat login sampai Admin mengaktifkannya kembali.
                    @elseif($accountActionStatus === 'INACTIVE')
                        Akun akan dinonaktifkan sementara dan tidak dapat login sampai diaktifkan kembali.
                    @else
                        Akun akan diaktifkan kembali dan dapat login sesuai status verifikasi role-nya.
                    @endif
                </div>
                <label class="polar-account-action-reason">Alasan tindakan<textarea rows="3" wire:model="accountActionReason" placeholder="Tuliskan alasan minimal 8 karakter..."></textarea></label>
                @error('accountActionReason')<small class="polar-account-action-error">{{ $message }}</small>@enderror
                <div class="polar-account-action-buttons">
                    <button type="button" class="cancel" wire:click="cancelAccountAction">Batal</button>
                    <button type="button" class="confirm" wire:click="applyAccountAction" wire:loading.attr="disabled" wire:target="applyAccountAction"><span wire:loading.remove wire:target="applyAccountAction">Konfirmasi</span><span wire:loading wire:target="applyAccountAction">Memproses...</span></button>
                </div>
            </section>
        </div>
    @endif
</div>
