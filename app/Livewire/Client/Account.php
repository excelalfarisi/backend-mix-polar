<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Account extends Component
{
    use ResolvesClient;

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

    public function mount(): void
    {
        $client = $this->clientContext();
        if (! $client) return;
        $this->businessName = $client['name'];
        $this->picName = $client['pic_name'];
        $this->phone = $client['phone'];
        $this->email = $client['email'];
        if (Schema::hasColumn('clients', 'address')) $this->address = (string) (DB::table('clients')->where('id_client', $client['id'])->value('address') ?? '');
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

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['profile', 'security', 'payment', 'refund'], true)) $this->activeTab = $tab;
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
        if (Schema::hasColumn('clients', 'address')) $clientValues['address'] = $this->address;
        if (Schema::hasColumn('clients', 'updated_at')) $clientValues['updated_at'] = now();
        DB::table('clients')->where('id_client', $client['id'])->update(array_filter($clientValues, fn ($v, $k) => Schema::hasColumn('clients', $k), ARRAY_FILTER_USE_BOTH));

        $userValues = ['full_name' => $this->picName];
        if (Schema::hasColumn('users', 'phone')) $userValues['phone'] = $this->phone;
        if (Schema::hasColumn('users', 'updated_at')) $userValues['updated_at'] = now();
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
        $client = $this->clientContext();
        $prefsAvailable = Schema::hasTable('client_account_preferences');
        return view('livewire.client.account', compact('client', 'prefsAvailable'))
            ->layout('layouts.client', ['activeMenu' => 'account', 'pageTitle' => 'Akun & Keamanan', 'clientData' => $client ?? []]);
    }
}
