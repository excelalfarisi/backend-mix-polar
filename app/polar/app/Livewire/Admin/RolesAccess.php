<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class RolesAccess extends Component
{
    use ResolvesAdmin;
    use WithPagination;

    public string $selectedRole = 'STUDENT';
    public string $memberSearch = '';
    public array $moduleAccess = [];

    private const ROLES = [
        'ADMIN' => [
            'label' => 'Administrator',
            'description' => 'Pengelola utama sistem dengan akses penuh ke seluruh area administrasi.',
            'short' => 'Kontrol penuh sistem',
            'icon' => 'shield',
            'tone' => 'navy',
            'protected' => true,
        ],
        'STUDENT' => [
            'label' => 'Mahasiswa',
            'description' => 'Pengguna mahasiswa dan alumni yang mengakses karier, proyek, dan portofolio.',
            'short' => 'Portal mahasiswa & alumni',
            'icon' => 'graduation',
            'tone' => 'blue',
            'protected' => false,
        ],
        'COMPANY' => [
            'label' => 'Perusahaan',
            'description' => 'Mitra perusahaan yang mengelola lowongan, pelamar, dan pencarian talenta.',
            'short' => 'Portal mitra perusahaan',
            'icon' => 'building',
            'tone' => 'teal',
            'protected' => false,
        ],
        'CLIENT' => [
            'label' => 'Klien',
            'description' => 'Klien yang mengelola layanan, transaksi, komunikasi, dan dukungan proyek.',
            'short' => 'Portal klien & proyek',
            'icon' => 'briefcase-business',
            'tone' => 'purple',
            'protected' => false,
        ],
    ];

    private const MODULES = [
        'STUDENT' => [
            ['group' => 'Aktivitas Utama', 'key' => 'student.dashboard', 'label' => 'Dashboard', 'description' => 'Ringkasan aktivitas dan rekomendasi akun mahasiswa.'],
            ['group' => 'Aktivitas Utama', 'key' => 'student.jobs', 'label' => 'Lowongan & Penawaran', 'description' => 'Daftar lowongan, detail lowongan, dan penawaran kerja.'],
            ['group' => 'Aktivitas Utama', 'key' => 'student.freelance', 'label' => 'Marketplace Freelance', 'description' => 'Jelajah layanan dan aktivitas freelance mahasiswa.'],
            ['group' => 'Aktivitas Utama', 'key' => 'student.projects', 'label' => 'Proyek & Riwayat', 'description' => 'Daftar proyek, detail pesanan, dan riwayat pekerjaan.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'student.portfolio', 'label' => 'Portofolio', 'description' => 'Portofolio, media, dan hasil pengajuan.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'student.messages', 'label' => 'Pesan', 'description' => 'Percakapan dengan perusahaan dan klien.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'student.notifications', 'label' => 'Notifikasi', 'description' => 'Pemberitahuan aktivitas akun.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'student.account', 'label' => 'Pengaturan Akun', 'description' => 'Profil dan pengaturan akun mahasiswa.'],
        ],
        'COMPANY' => [
            ['group' => 'Operasional', 'key' => 'company.dashboard', 'label' => 'Dashboard', 'description' => 'Ringkasan aktivitas rekrutmen perusahaan.'],
            ['group' => 'Operasional', 'key' => 'company.jobs', 'label' => 'Manajemen Lowongan & Pelamar', 'description' => 'Kelola lowongan, data pelamar, dan dokumen lamaran.'],
            ['group' => 'Operasional', 'key' => 'company.freelance', 'label' => 'Marketplace Freelance', 'description' => 'Akses layanan freelance pada portal perusahaan.'],
            ['group' => 'Operasional', 'key' => 'company.talent', 'label' => 'Pencarian Talenta', 'description' => 'Lihat profil, dokumen, dan penawaran talenta.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'company.messages', 'label' => 'Pesan', 'description' => 'Percakapan dengan mahasiswa dan tim POLAR.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'company.notifications', 'label' => 'Notifikasi', 'description' => 'Pemberitahuan aktivitas perusahaan.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'company.profile', 'label' => 'Profil Perusahaan', 'description' => 'Informasi dan identitas mitra perusahaan.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'company.support', 'label' => 'Bantuan', 'description' => 'Pusat bantuan dan dukungan perusahaan.'],
        ],
        'CLIENT' => [
            ['group' => 'Aktivitas Utama', 'key' => 'client.dashboard', 'label' => 'Dashboard', 'description' => 'Ringkasan proyek dan aktivitas klien.'],
            ['group' => 'Aktivitas Utama', 'key' => 'client.freelance', 'label' => 'Marketplace Freelance', 'description' => 'Jelajah dan pesan layanan freelance.'],
            ['group' => 'Aktivitas Utama', 'key' => 'client.orders', 'label' => 'Pesanan & Transaksi', 'description' => 'Pantau pesanan, pembayaran, dan transaksi.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'client.messages', 'label' => 'Pesan', 'description' => 'Percakapan dengan penyedia layanan.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'client.notifications', 'label' => 'Notifikasi', 'description' => 'Pemberitahuan aktivitas akun klien.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'client.account', 'label' => 'Pengaturan Akun', 'description' => 'Profil dan pengaturan akun klien.'],
            ['group' => 'Akun & Komunikasi', 'key' => 'client.support', 'label' => 'Bantuan', 'description' => 'Pusat bantuan dan tiket dukungan.'],
        ],
    ];

    public function mount(): void
    {
        $this->requireAdmin();
        $this->loadRolePermissions();
    }

    public function selectRole(string $role): void
    {
        $this->requireAdmin();
        abort_unless(array_key_exists($role, self::ROLES), 404);

        $this->selectedRole = $role;
        $this->memberSearch = '';
        $this->resetPage('membersPage');
        $this->loadRolePermissions();
    }

    public function updatedMemberSearch(): void
    {
        $this->resetPage('membersPage');
    }

    public function savePermissions(): void
    {
        $this->requireAdmin();
        abort_unless(in_array($this->selectedRole, ['STUDENT', 'COMPANY', 'CLIENT'], true), 403);
        abort_unless(Schema::hasTable('polar_role_module_access'), 503, 'Tabel hak akses belum tersedia. Jalankan migration Roles & Hak Akses terlebih dahulu.');

        $catalog = self::MODULES[$this->selectedRole] ?? [];
        $adminId = $this->adminUserId();

        DB::transaction(function () use ($catalog, $adminId): void {
            foreach ($catalog as $module) {
                $property = $this->propertyKey($module['key']);
                $enabled = filter_var($this->moduleAccess[$property] ?? false, FILTER_VALIDATE_BOOLEAN);

                DB::table('polar_role_module_access')->updateOrInsert(
                    ['role_key' => $this->selectedRole, 'module_key' => $module['key']],
                    [
                        'module_label' => $module['label'],
                        'module_group' => $module['group'],
                        'is_enabled' => $enabled ? 1 : 0,
                        'updated_by_user_id' => $adminId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });

        $roleLabel = self::ROLES[$this->selectedRole]['label'];
        $this->recordAdminActivity(
            'Roles & Hak Akses',
            'ROLE_MODULE_ACCESS_UPDATED',
            'Memperbarui akses menu untuk role '.$roleLabel.'.',
            'role',
            null
        );

        session()->flash('roles-access-notice', 'Hak akses role '.$roleLabel.' berhasil disimpan. Perubahan berlaku saat pengguna membuka halaman berikutnya.');
        $this->loadRolePermissions();
    }

    public function restoreDefaults(): void
    {
        $this->requireAdmin();
        abort_unless(in_array($this->selectedRole, ['STUDENT', 'COMPANY', 'CLIENT'], true), 403);
        foreach (self::MODULES[$this->selectedRole] as $module) {
            $this->moduleAccess[$this->propertyKey($module['key'])] = true;
        }
        $this->savePermissions();
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $counts = [];
        $totalUsers = 0;

        if (Schema::hasTable('users')) {
            $counts = DB::table('users')
                ->selectRaw('UPPER(role) as role_key, COUNT(*) as total')
                ->groupByRaw('UPPER(role)')
                ->pluck('total', 'role_key')
                ->all();
            $totalUsers = (int) DB::table('users')->count();
        }

        $roleCards = [];
        foreach (self::ROLES as $key => $definition) {
            $roleCards[] = $definition + [
                'key' => $key,
                'count' => (int) ($counts[$key] ?? 0),
                'active' => $this->selectedRole === $key,
            ];
        }

        $selectedDefinition = self::ROLES[$this->selectedRole] ?? self::ROLES['STUDENT'];
        $modules = self::MODULES[$this->selectedRole] ?? [];
        $moduleGroups = collect($modules)->groupBy('group')->map(function ($items) {
            return $items->map(function ($module) {
                $module['property'] = $this->propertyKey($module['key']);
                $module['enabled'] = (bool) ($this->moduleAccess[$module['property']] ?? false);
                return $module;
            })->values();
        });

        $members = null;
        if (Schema::hasTable('users')) {
            $query = DB::table('users')
                ->whereRaw('UPPER(role) = ?', [$this->selectedRole])
                ->orderBy('full_name');

            if (trim($this->memberSearch) !== '') {
                $term = '%'.trim($this->memberSearch).'%';
                $query->where(function ($where) use ($term): void {
                    $where->where('full_name', 'like', $term)->orWhere('email', 'like', $term);
                });
            }

            $members = $query->paginate(8, ['id_user', 'full_name', 'email', 'created_at'], 'membersPage');
        }

        $enabledCount = $this->selectedRole === 'ADMIN'
            ? 4
            : collect($modules)->filter(fn ($module) => (bool) ($this->moduleAccess[$this->propertyKey($module['key'])] ?? false))->count();
        $moduleCount = $this->selectedRole === 'ADMIN' ? 4 : count($modules);

        return view('livewire.admin.roles-access', [
            'roleCards' => $roleCards,
            'selectedDefinition' => $selectedDefinition,
            'moduleGroups' => $moduleGroups,
            'members' => $members,
            'totalUsers' => $totalUsers,
            'totalRoles' => count(self::ROLES),
            'moduleCount' => $moduleCount,
            'enabledCount' => $enabledCount,
        ])->layout('layouts.admin', [
            'activeMenu' => 'roles-hak-akses',
            'pageTitle' => 'Roles & Hak Akses',
            'adminUser' => $admin,
        ]);
    }

    private function loadRolePermissions(): void
    {
        $this->moduleAccess = [];
        if (!in_array($this->selectedRole, ['STUDENT', 'COMPANY', 'CLIENT'], true)) {
            return;
        }

        foreach (self::MODULES[$this->selectedRole] as $module) {
            $enabled = true;
            if (Schema::hasTable('polar_role_module_access')) {
                $stored = DB::table('polar_role_module_access')
                    ->where('role_key', $this->selectedRole)
                    ->where('module_key', $module['key'])
                    ->value('is_enabled');
                if ($stored !== null) $enabled = (bool) $stored;
            }
            $this->moduleAccess[$this->propertyKey($module['key'])] = $enabled;
        }
    }

    private function propertyKey(string $moduleKey): string
    {
        return str_replace('.', '_', $moduleKey);
    }
}
