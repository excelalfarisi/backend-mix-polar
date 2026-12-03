<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use App\Livewire\Concerns\ManagesStakeholderFinancialAccounts;
use App\Support\ClientProfilePhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

class Account extends Component
{
    use ResolvesClient;
    use ManagesStakeholderFinancialAccounts;
    use WithFileUploads;

    public string $businessName = '';
    public string $picName = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public bool $twoFactor = false;
    public bool $notifyTransactions = true;
    public bool $notifyMilestones = true;
    public string $paymentMethod = 'BNI_VA';
    public string $activeTab = 'profile';
    public string $notice = '';
    public $profilePhotoUpload = null;

    public function mount(): void
    {
        $client = $this->clientContext();
        if (! $client) {
            return;
        }

        $this->loadFinancialAccountsForCurrentOwner();

        $this->businessName = $client['name'];
        $this->picName = $client['pic_name'];
        $this->phone = $client['phone'];
        $this->email = $client['email'];

        if (Schema::hasColumn('clients', 'address')) {
            $this->address = (string) (DB::table('clients')->where('id_client', $client['id'])->value('address') ?? '');
        }

        if (Schema::hasTable('client_account_preferences')) {
            $prefs = DB::table('client_account_preferences')->where('id_client', $client['id'])->first();
            if ($prefs) {
                $this->twoFactor = (bool) $prefs->two_factor_enabled;
                $this->notifyTransactions = (bool) $prefs->notify_transactions;
                $this->notifyMilestones = (bool) $prefs->notify_milestones;
                $this->paymentMethod = (string) $prefs->preferred_payment_method;
            }
        }
    }

    public function updatedProfilePhotoUpload(): void
    {
        $this->notice = '';
        $this->validateOnly('profilePhotoUpload', [
            'profilePhotoUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'profilePhotoUpload.image' => 'Foto profil harus berupa gambar.',
            'profilePhotoUpload.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
            'profilePhotoUpload.max' => 'Ukuran foto maksimal 4 MB.',
        ]);
    }

    public function uploadProfilePhoto(): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403, 'Akun klien tidak ditemukan. Silakan keluar dan masuk kembali.');
        abort_unless(Schema::hasColumn('clients', 'profile_photo'), 503, 'Kolom foto profil klien belum tersedia.');

        $validated = $this->validate([
            'profilePhotoUpload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'profilePhotoUpload.required' => 'Pilih foto profil terlebih dahulu.',
            'profilePhotoUpload.image' => 'Foto profil harus berupa gambar.',
            'profilePhotoUpload.mimes' => 'Gunakan format JPG, PNG, atau WEBP.',
            'profilePhotoUpload.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $upload = $validated['profilePhotoUpload'];
        $disk = Storage::disk('public');
        $oldPath = (string) ($client['photo'] ?? '');
        $extension = strtolower((string) ($upload->guessExtension() ?: $upload->getClientOriginalExtension() ?: 'jpg'));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $extension = 'jpg';
        }

        $newPath = $upload->storeAs(
            'client-profiles/'.(string) $client['id'],
            Str::uuid()->toString().'.'.$extension,
            'public'
        );

        if (! is_string($newPath) || $newPath === '' || ! $disk->exists($newPath)) {
            $this->notice = 'Foto gagal disimpan ke storage/app/public. Periksa izin folder penyimpanan Laravel.';
            return;
        }

        try {
            DB::transaction(function () use ($client, $newPath): void {
                $updated = DB::table('clients')
                    ->where('id_client', $client['id'])
                    ->where('id_user', $client['user_id'])
                    ->update([
                        'profile_photo' => $newPath,
                        'updated_at' => now(),
                    ]);

                $savedPath = DB::table('clients')
                    ->where('id_client', $client['id'])
                    ->where('id_user', $client['user_id'])
                    ->value('profile_photo');

                if ($updated < 1 && $savedPath !== $newPath) {
                    throw new RuntimeException('Path foto tidak berhasil diperbarui pada akun klien.');
                }
                if ((string) $savedPath !== $newPath) {
                    throw new RuntimeException('Verifikasi path foto profil gagal.');
                }
            });
        } catch (\Throwable $exception) {
            $disk->delete($newPath);
            report($exception);
            $this->notice = 'Foto berhasil diunggah sementara, tetapi gagal ditautkan ke akun. Coba lagi dan periksa log Laravel jika masalah berulang.';
            return;
        }

        // Remove only files created by this feature, and only after DB update is verified.
        if ($oldPath !== '' && $oldPath !== $newPath && str_starts_with($oldPath, 'client-profiles/')) {
            $disk->delete($oldPath);
        }

        $this->profilePhotoUpload = null;
        $this->resetValidation('profilePhotoUpload');
        $this->notice = 'Foto profil klien berhasil diperbarui.';

        // Layout header/sidebar live outside the Livewire component root; update them immediately too.
        $freshClient = $this->clientContext();
        $photoUrl = ClientProfilePhoto::url($newPath, $client['id']);
        $initials = collect(preg_split('/\s+/', trim((string) ($freshClient['pic_name'] ?? $client['pic_name'] ?? 'KL'))))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $this->dispatch('client-profile-photo-updated', photoUrl: $photoUrl, initials: $initials, clientId: $client['id']);
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['profile', 'security', 'payment', 'refund'], true)) {
            $this->activeTab = $tab;
            if (in_array($tab, ['payment', 'refund'], true)) {
                $this->financialPurpose = $tab === 'refund' ? 'REFUND' : 'PAYMENT';
                $this->loadFinancialAccountsForCurrentOwner();
            }
        }
    }

    protected function financialAccountOwnerContext(): ?array
    {
        $client = $this->clientContext();
        if (! $client) return null;

        return [
            'owner_type' => 'CLIENT',
            'owner_id' => (int) $client['id'],
            'owner_user_id' => (int) $client['user_id'],
            'default_holder' => (string) ($client['pic_name'] ?: $client['name']),
        ];
    }

    public function saveAccount(): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);

        $this->validate([
            'businessName' => ['required', 'string', 'max:180'],
            'picName' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'paymentMethod' => ['required', 'in:BNI_VA,QRIS,BANK_TRANSFER'],
        ]);

        $clientValues = ['client_name' => $this->businessName, 'phone' => $this->phone];
        if (Schema::hasColumn('clients', 'address')) {
            $clientValues['address'] = $this->address;
        }
        if (Schema::hasColumn('clients', 'updated_at')) {
            $clientValues['updated_at'] = now();
        }
        DB::table('clients')->where('id_client', $client['id'])->update(
            array_filter($clientValues, fn ($value, $key) => Schema::hasColumn('clients', $key), ARRAY_FILTER_USE_BOTH)
        );

        $userValues = ['full_name' => $this->picName];
        if (Schema::hasColumn('users', 'phone')) {
            $userValues['phone'] = $this->phone;
        }
        if (Schema::hasColumn('users', 'updated_at')) {
            $userValues['updated_at'] = now();
        }
        DB::table('users')->where('id_user', $client['user_id'])->update($userValues);

        if (Schema::hasTable('client_account_preferences')) {
            DB::table('client_account_preferences')->updateOrInsert(
                ['id_client' => $client['id']],
                [
                    'two_factor_enabled' => $this->twoFactor,
                    'notify_transactions' => $this->notifyTransactions,
                    'notify_milestones' => $this->notifyMilestones,
                    'preferred_payment_method' => $this->paymentMethod,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $this->notice = 'Perubahan akun berhasil disimpan.';
        $this->dispatch('client-account-saved');
    }

    public function render()
    {
        // Always reload context from DB so updated profile_photo is reflected on every render.
        $client = $this->clientContext();
        $prefsAvailable = Schema::hasTable('client_account_preferences');

        return view('livewire.client.account', compact('client', 'prefsAvailable'))
            ->layout('layouts.client', [
                'activeMenu' => 'account',
                'pageTitle' => 'Akun & Keamanan',
                'clientData' => $client ?? [],
            ]);
    }
}
