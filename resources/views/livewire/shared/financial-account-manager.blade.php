<section class="polar-financial-account-manager">
    <style>
        .polar-financial-account-manager{display:grid;gap:14px;margin-top:18px;padding:18px;border:1px solid #e1e9f2;border-radius:14px;background:#fbfdff;color:#203a54}
        .polar-financial-account-manager .pfam-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
        .polar-financial-account-manager h3{font-size:15px;font-weight:800;margin:0 0 5px;color:#17334e}
        .polar-financial-account-manager p{font-size:11px;line-height:1.55;color:#718096;margin:0}
        .polar-financial-account-manager .pfam-purpose{display:flex;gap:6px;flex-wrap:wrap;padding:5px;border:1px solid #e3eaf3;border-radius:10px;background:#f1f5fa}
        .polar-financial-account-manager button{cursor:pointer;font:inherit}
        .polar-financial-account-manager .pfam-purpose button{border:0;border-radius:7px;padding:8px 11px;background:transparent;color:#52677d;font-size:10px;font-weight:800}
        .polar-financial-account-manager .pfam-purpose button.active{background:#183650;color:#fff}
        .polar-financial-account-manager .pfam-actions{display:flex;gap:8px;flex-wrap:wrap}
        .polar-financial-account-manager .pfam-button{border:1px solid #d6e1ed;border-radius:9px;background:#fff;color:#23425e;padding:9px 12px;font-size:10px;font-weight:800}
        .polar-financial-account-manager .pfam-button.primary{background:#163650;color:#fff;border-color:#163650}
        .polar-financial-account-manager .pfam-list{display:grid;gap:9px}
        .polar-financial-account-manager .pfam-account{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:10px;padding:13px;border:1px solid #e2eaf3;border-radius:11px;background:#fff}
        .polar-financial-account-manager .pfam-account strong{display:block;font-size:11px;color:#24415c}
        .polar-financial-account-manager .pfam-account small{display:block;margin-top:4px;font-size:10px;color:#738196;line-height:1.5}
        .polar-financial-account-manager .pfam-account-actions{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
        .polar-financial-account-manager .pfam-status{display:inline-flex;margin-top:6px;padding:4px 7px;border-radius:99px;background:#fff5dd;color:#93621a;font-size:9px;font-weight:800}
        .polar-financial-account-manager .pfam-status.verified{background:#e6f8f1;color:#08765e}
        .polar-financial-account-manager .pfam-status.rejected{background:#fff0f0;color:#b13c3c}
        .polar-financial-account-manager .pfam-form{display:grid;gap:12px;padding:14px;border:1px solid #dce7f1;border-radius:11px;background:#fff}
        .polar-financial-account-manager .pfam-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}
        .polar-financial-account-manager label{display:grid;gap:6px;font-size:10px;font-weight:800;color:#3b526b;min-width:0}
        .polar-financial-account-manager input,.polar-financial-account-manager select{width:100%;min-width:0;border:1px solid #d8e2ed;border-radius:8px;padding:9px 10px;background:#fff;color:#183650;font:inherit;font-size:11px}
        .polar-financial-account-manager .pfam-wide{grid-column:1/-1}
        .polar-financial-account-manager .pfam-help{font-size:9px;color:#7a899a;font-weight:500;line-height:1.5}
        .polar-financial-account-manager .pfam-error{font-size:9px;color:#bf3c3c;font-weight:600}
        .polar-financial-account-manager .pfam-empty{padding:18px;border:1px dashed #d7e2ed;border-radius:10px;background:#fff;color:#748398;text-align:center;font-size:10px;line-height:1.6}
        .polar-financial-account-manager .pfam-note{padding:10px 12px;border-radius:9px;background:#eef5fb;color:#52677e;font-size:10px;line-height:1.55}
        @media(max-width:600px){.polar-financial-account-manager{padding:13px}.polar-financial-account-manager .pfam-grid{grid-template-columns:1fr}.polar-financial-account-manager .pfam-wide{grid-column:auto}.polar-financial-account-manager .pfam-account{grid-template-columns:1fr}.polar-financial-account-manager .pfam-account-actions{justify-content:flex-start}}
    </style>

    <div class="pfam-heading">
        <div>
            <h3>{{ $financialPurpose === 'PAYMENT' ? 'Rekening untuk Pembayaran' : 'Rekening Penerimaan / Pengembalian Dana' }}</h3>
            <p>{{ $financialPurpose === 'PAYMENT' ? 'Simpan rekening yang akan digunakan sebagai referensi pembayaran melalui transfer bank atau e-wallet.' : 'Simpan rekening tujuan apabila transaksi memenuhi syarat penerimaan dana atau pengembalian dana (refund).' }}</p>
        </div>
        <div class="pfam-purpose" aria-label="Tujuan rekening">
            <button type="button" class="{{ $financialPurpose === 'PAYMENT' ? 'active' : '' }}" wire:click="setFinancialPurpose('PAYMENT')">Pembayaran</button>
            <button type="button" class="{{ $financialPurpose === 'REFUND' ? 'active' : '' }}" wire:click="setFinancialPurpose('REFUND')">Penerimaan / Refund</button>
        </div>
    </div>

    @if(!\Illuminate\Support\Facades\Schema::hasTable('stakeholder_financial_accounts'))
        <div class="pfam-empty">Modul rekening belum aktif. Jalankan <code>php artisan migrate</code> terlebih dahulu.</div>
    @else
        <div class="pfam-actions">
            <button type="button" class="pfam-button primary" wire:click="openFinancialAccountForm">＋ Tambah Rekening</button>
        </div>

        @if($financialFormOpen)
            <form class="pfam-form" wire:submit="saveFinancialAccount">
                <div class="pfam-grid">
                    <label>Jenis akun
                        <select wire:model.live="financialAccountType"><option value="BANK">Rekening Bank</option><option value="EWALLET">E-Wallet</option></select>
                    </label>
                    <label>Bank / Provider
                        <select wire:model="financialProvider">
                            @if($financialAccountType === 'BANK')
                                <option value="BNI">BNI</option><option value="BRI">BRI</option><option value="Mandiri">Mandiri</option><option value="BCA">BCA</option><option value="BSI">BSI</option><option value="BTN">BTN</option><option value="OTHER">Bank lainnya</option>
                            @else
                                <option value="GoPay">GoPay</option><option value="ShopeePay">ShopeePay</option><option value="DANA">DANA</option><option value="OVO">OVO</option><option value="LinkAja">LinkAja</option>
                            @endif
                        </select>
                    </label>
                    <label class="pfam-wide">Nama pemilik rekening
                        <input type="text" wire:model="financialAccountHolder" maxlength="120" placeholder="Sesuai nama pemilik rekening">
                        @error('financialAccountHolder')<span class="pfam-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="pfam-wide">{{ $financialAccountType === 'BANK' ? 'Nomor rekening' : 'Nomor HP e-wallet' }}
                        <input type="text" wire:model="financialAccountNumber" maxlength="32" autocomplete="off" placeholder="Masukkan nomor rekening atau nomor HP">
                        <span class="pfam-help">Nomor lengkap disimpan terenkripsi. Di halaman ini hanya empat digit terakhir yang terlihat.</span>
                        @error('financialAccountNumber')<span class="pfam-error">{{ $message }}</span>@enderror
                    </label>
                    <label class="pfam-wide">Bukti kepemilikan rekening (opsional)
                        <input type="file" wire:model="financialProof" accept="image/png,image/jpeg,application/pdf">
                        <span class="pfam-help">JPG, PNG, atau PDF maksimal 5 MB.</span>
                        @error('financialProof')<span class="pfam-error">{{ $message }}</span>@enderror
                    </label>
                </div>
                <div class="pfam-note">Rekening langsung aktif dan menjadi rekening utama setelah disimpan. Menambahkan rekening hanya menyimpan tujuan pembayaran/penerimaan; sistem tidak otomatis mendebit, mentransfer, atau memproses refund.</div>
                <div class="pfam-actions"><button type="button" class="pfam-button" wire:click="closeFinancialAccountForm">Batal</button><button type="submit" class="pfam-button primary" wire:loading.attr="disabled" wire:target="saveFinancialAccount">Simpan & Aktifkan Rekening</button></div>
                <span class="pfam-help" wire:loading wire:target="financialProof,saveFinancialAccount">Memproses data rekening...</span>
            </form>
        @endif

        <div class="pfam-list">
            @forelse($financialAccounts as $account)
                <article class="pfam-account" wire:key="stakeholder-financial-account-{{ $account['id_financial_account'] }}">
                    <div>
                        <strong>{{ $account['provider_name'] }} · {{ $account['account_type'] === 'BANK' ? 'Bank' : 'E-Wallet' }}</strong>
                        <small>{{ $account['account_holder'] }} · {{ $account['masked_account'] }}</small>
                        <span class="pfam-status {{ $account['verification_status'] === 'VERIFIED' ? 'verified' : 'rejected' }}">{{ $account['verification_status'] === 'VERIFIED' ? 'Aktif' : 'Tidak Aktif · Daftarkan Ulang' }}</span>
                        @if($account['is_primary'])<span class="pfam-status verified">Rekening Utama</span>@endif
                        
                    </div>
                    <div class="pfam-account-actions">
                        @if($account['proof_path'])<button type="button" class="pfam-button" wire:click="downloadFinancialAccountProof({{ $account['id_financial_account'] }})">Lihat Bukti</button>@endif
                        @if($account['verification_status'] === 'VERIFIED' && !$account['is_primary'])<button type="button" class="pfam-button" wire:click="makePrimaryFinancialAccount({{ $account['id_financial_account'] }})">Jadikan Utama</button>@endif
                        @if(!$account['is_primary'])<button type="button" class="pfam-button" wire:click="deleteFinancialAccount({{ $account['id_financial_account'] }})" wire:confirm="Hapus data rekening ini?">Hapus</button>@endif
                    </div>
                </article>
            @empty
                <div class="pfam-empty">Belum ada rekening untuk kategori {{ $financialPurpose === 'PAYMENT' ? 'pembayaran' : 'penerimaan / refund' }} ini. Tambahkan rekening agar langsung aktif sebagai rekening utama.</div>
            @endforelse
        </div>
    @endif
</section>
