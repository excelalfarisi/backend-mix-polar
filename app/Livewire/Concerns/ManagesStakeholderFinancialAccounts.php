<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

trait ManagesStakeholderFinancialAccounts
{
    public string $financialPurpose = 'PAYMENT';
    public string $financialAccountType = 'BANK';
    public string $financialProvider = 'BNI';
    public string $financialAccountHolder = '';
    public string $financialAccountNumber = '';
    public $financialProof = null;
    public bool $financialFormOpen = false;
    public array $financialAccounts = [];

    /** Implemented by each stakeholder component; values must come from the authenticated account. */
    abstract protected function financialAccountOwnerContext(): ?array;

    protected function loadFinancialAccountsForCurrentOwner(): void
    {
        $owner = $this->financialAccountOwnerContext();
        if (! $owner || ! Schema::hasTable('stakeholder_financial_accounts')) {
            $this->financialAccounts = [];
            return;
        }

        $this->financialAccounts = DB::table('stakeholder_financial_accounts')
            ->where('owner_type', $owner['owner_type'])
            ->where('owner_id', $owner['owner_id'])
            ->where('owner_user_id', $owner['owner_user_id'])
            ->where('purpose', $this->financialPurpose)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get([
                'id_financial_account', 'purpose', 'account_type', 'provider_name',
                'account_holder', 'account_last4', 'proof_path', 'verification_status',
                'is_primary', 'review_note', 'created_at',
            ])
            ->map(static function ($row): array {
                $data = (array) $row;
                $data['masked_account'] = '•••• '.($row->account_last4 ?: '----');
                return $data;
            })
            ->all();
    }

    public function setFinancialPurpose(string $purpose): void
    {
        abort_unless(in_array($purpose, ['PAYMENT', 'REFUND'], true), 422);
        $this->financialPurpose = $purpose;
        if (property_exists($this, 'activeTab')) {
            $this->activeTab = $purpose === 'REFUND' ? 'refund' : 'payment';
        }
        $this->financialFormOpen = false;
        $this->financialAccountNumber = '';
        $this->financialProof = null;
        $this->resetValidation();
        $this->loadFinancialAccountsForCurrentOwner();
    }

    public function openFinancialAccountForm(): void
    {
        $owner = $this->financialAccountOwnerContext();
        abort_unless($owner, 403, 'Akun stakeholder tidak ditemukan. Silakan masuk kembali.');

        $this->financialAccountType = 'BANK';
        $this->financialProvider = 'BNI';
        $this->financialAccountHolder = trim((string) ($owner['default_holder'] ?? ''));
        $this->financialAccountNumber = '';
        $this->financialProof = null;
        $this->financialFormOpen = true;
        $this->resetValidation();
    }

    public function updatedFinancialAccountType(string $value): void
    {
        $this->financialProvider = $value === 'EWALLET' ? 'GoPay' : 'BNI';
        $this->resetValidation('financialProvider');
    }

    public function closeFinancialAccountForm(): void
    {
        $this->financialFormOpen = false;
        $this->financialAccountNumber = '';
        $this->financialProof = null;
        $this->resetValidation();
    }

    public function saveFinancialAccount(): void
    {
        $owner = $this->financialAccountOwnerContext();
        abort_unless($owner, 403, 'Akun stakeholder tidak ditemukan. Silakan masuk kembali.');

        if (! Schema::hasTable('stakeholder_financial_accounts')) {
            $this->notice = 'Modul rekening belum aktif. Jalankan php artisan migrate terlebih dahulu.';
            return;
        }

        $providers = $this->financialAccountType === 'BANK'
            ? 'BNI,BRI,Mandiri,BCA,BSI,BTN,OTHER'
            : 'GoPay,ShopeePay,DANA,OVO,LinkAja';

        $validated = $this->validate([
            'financialPurpose' => ['required', 'in:PAYMENT,REFUND'],
            'financialAccountType' => ['required', 'in:BANK,EWALLET'],
            'financialProvider' => ['required', 'in:'.$providers],
            'financialAccountHolder' => ['required', 'string', 'min:3', 'max:120'],
            'financialAccountNumber' => ['required', 'string', 'min:8', 'max:32', 'regex:/^\\+?[0-9][0-9\\s-]{6,30}$/'],
            'financialProof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'financialAccountNumber.regex' => 'Nomor rekening atau nomor HP e-wallet tidak valid.',
            'financialProof.mimes' => 'Bukti rekening harus JPG, PNG, atau PDF.',
            'financialProof.max' => 'Ukuran bukti rekening maksimal 5 MB.',
        ]);

        $normalized = preg_replace('/\\s+|-/', '', $validated['financialAccountNumber']);
        $proofPath = null;
        try {
            if ($this->financialProof) {
                $proofPath = $this->financialProof->store(
                    'stakeholder-financial-accounts/'.$owner['owner_type'].'/'.$owner['owner_id'].'/'.$validated['financialPurpose'],
                    'local'
                );
            }

            DB::transaction(function () use ($owner, $validated, $normalized, $proofPath): void {
                DB::table('stakeholder_financial_accounts')
                    ->where('owner_type', $owner['owner_type'])
                    ->where('owner_id', $owner['owner_id'])
                    ->where('owner_user_id', $owner['owner_user_id'])
                    ->where('purpose', $validated['financialPurpose'])
                    ->update(['is_primary' => 0, 'updated_at' => now()]);

                DB::table('stakeholder_financial_accounts')->insert([
                    'owner_type' => $owner['owner_type'],
                    'owner_id' => $owner['owner_id'],
                    'owner_user_id' => $owner['owner_user_id'],
                    'purpose' => $validated['financialPurpose'],
                    'account_type' => $validated['financialAccountType'],
                    'provider_name' => $validated['financialProvider'],
                    'account_holder' => trim($validated['financialAccountHolder']),
                    'account_number_encrypted' => Crypt::encryptString($normalized),
                    'account_last4' => substr($normalized, -4),
                    'proof_path' => $proofPath,
                    'verification_status' => 'VERIFIED',
                    'is_primary' => 1,
                    'review_note' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            $this->closeFinancialAccountForm();
            $this->loadFinancialAccountsForCurrentOwner();
            $this->notice = 'Rekening berhasil disimpan, langsung aktif, dan menjadi rekening utama untuk kategori ini.';
        } catch (Throwable $exception) {
            if ($proofPath) Storage::disk('local')->delete($proofPath);
            report($exception);
            $this->notice = 'Rekening gagal disimpan. Periksa migrasi database dan log Laravel.';
        }
    }

    public function makePrimaryFinancialAccount(int $accountId): void
    {
        $owner = $this->financialAccountOwnerContext();
        abort_unless($owner, 403);

        $account = DB::table('stakeholder_financial_accounts')
            ->where('id_financial_account', $accountId)
            ->where('owner_type', $owner['owner_type'])
            ->where('owner_id', $owner['owner_id'])
            ->where('owner_user_id', $owner['owner_user_id'])
            ->where('purpose', $this->financialPurpose)
            ->first();

        abort_unless($account, 404);
        abort_unless($account->verification_status === 'VERIFIED', 403, 'Rekening ini tidak aktif. Hapus lalu daftarkan ulang rekening yang benar.');

        DB::transaction(function () use ($owner, $accountId): void {
            DB::table('stakeholder_financial_accounts')
                ->where('owner_type', $owner['owner_type'])
                ->where('owner_id', $owner['owner_id'])
                ->where('owner_user_id', $owner['owner_user_id'])
                ->where('purpose', $this->financialPurpose)
                ->update(['is_primary' => 0, 'updated_at' => now()]);

            DB::table('stakeholder_financial_accounts')
                ->where('id_financial_account', $accountId)
                ->where('owner_type', $owner['owner_type'])
                ->where('owner_id', $owner['owner_id'])
                ->where('owner_user_id', $owner['owner_user_id'])
                ->where('purpose', $this->financialPurpose)
                ->update(['is_primary' => 1, 'updated_at' => now()]);
        });

        $this->loadFinancialAccountsForCurrentOwner();
        $this->notice = 'Rekening utama berhasil diperbarui.';
    }

    public function deleteFinancialAccount(int $accountId): void
    {
        $owner = $this->financialAccountOwnerContext();
        abort_unless($owner, 403);

        $account = DB::table('stakeholder_financial_accounts')
            ->where('id_financial_account', $accountId)
            ->where('owner_type', $owner['owner_type'])
            ->where('owner_id', $owner['owner_id'])
            ->where('owner_user_id', $owner['owner_user_id'])
            ->first();

        abort_unless($account, 404);
        abort_unless(! $account->is_primary, 403, 'Pilih rekening lain sebagai rekening utama sebelum menghapus rekening ini.');

        DB::table('stakeholder_financial_accounts')
            ->where('id_financial_account', $accountId)
            ->where('owner_type', $owner['owner_type'])
            ->where('owner_id', $owner['owner_id'])
            ->where('owner_user_id', $owner['owner_user_id'])
            ->delete();

        if ($account->proof_path) Storage::disk('local')->delete($account->proof_path);
        $this->loadFinancialAccountsForCurrentOwner();
        $this->notice = 'Rekening berhasil dihapus.';
    }

    public function downloadFinancialAccountProof(int $accountId): ?StreamedResponse
    {
        $owner = $this->financialAccountOwnerContext();
        abort_unless($owner, 403);

        $account = DB::table('stakeholder_financial_accounts')
            ->where('id_financial_account', $accountId)
            ->where('owner_type', $owner['owner_type'])
            ->where('owner_id', $owner['owner_id'])
            ->where('owner_user_id', $owner['owner_user_id'])
            ->first();

        abort_unless($account && $account->proof_path, 404);
        abort_unless(Storage::disk('local')->exists($account->proof_path), 404);

        return Storage::disk('local')->download($account->proof_path, 'bukti-rekening-'.$accountId.'.'.pathinfo($account->proof_path, PATHINFO_EXTENSION));
    }
}
