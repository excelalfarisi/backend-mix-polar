<div class="admin-panel-stack">
    <style>
        .fp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
        .fp-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;display:grid;gap:10px;min-width:0}
        .fp-card h3{font-size:15px;color:#122b45;margin:0}.fp-muted{color:#64748b;font-size:12px;line-height:1.5}.fp-row{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.fp-amount{font-weight:800;color:#102b45;font-size:20px}.fp-actions{display:flex;gap:8px;flex-wrap:wrap}.fp-primary{background:#082d4e;color:white;border:0;border-radius:8px;padding:9px 12px;font-weight:700;cursor:pointer}.fp-field{display:grid;gap:5px;font-size:12px;font-weight:700;color:#34445a}.fp-field input{border:1px solid #cbd5e1;border-radius:8px;padding:9px;font:inherit;width:100%;box-sizing:border-box}.fp-alert{background:#eaf8f1;color:#08744e;border-radius:9px;padding:11px 13px;margin-bottom:14px}.fp-alert.error{background:#fff1f0;color:#a52222}.fp-code{font-family:monospace;overflow-wrap:anywhere}
    </style>
    <div class="admin-page-heading"><div><span class="admin-eyebrow">MARKETPLACE FREELANCE</span><h1>Pencairan Dana Mahasiswa</h1><p>Rekening mahasiswa aktif otomatis setelah disimpan. Admin tetap mencatat transfer setelah dana benar-benar dikirim.</p></div></div>
    @if($notice)<div class="fp-alert {{ $noticeType === 'error' ? 'error' : '' }}">{{ $notice }}</div>@endif

    <section class="admin-content-card">
        <div class="admin-card-heading"><div><h2>Antrean Pencairan</h2><p>Hanya pesanan yang telah disetujui pemesan dan pembayarannya terkonfirmasi yang masuk antrean.</p></div><span class="admin-count-badge">{{ $payouts->count() }} antrean</span></div>
        <div class="fp-grid">
            @forelse($payouts as $payout)
                <article class="fp-card" wire:key="freelance-payout-{{ $payout->id_marketplace_payout }}">
                    <div class="fp-row"><span class="fp-code">{{ $payout->order_code }}</span><span class="admin-status-pill">{{ str_replace('_',' ',$payout->payout_status) }}</span></div>
                    <h3>{{ $payout->service_title }}</h3>
                    <div class="fp-muted">Mahasiswa: {{ $payout->student_name ?: $payout->user_name }} · ID {{ $payout->seller_student_id }}</div>
                    <div class="fp-amount">Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }}</div>
                    @if($payout->payout_status === 'WAITING_STUDENT_ACCOUNT' || !$payout->payout_account_id)
                        <div class="fp-muted">Menunggu mahasiswa menambahkan rekening pencairan. Rekening akan langsung aktif setelah disimpan oleh mahasiswa.</div>
                    @else
                        <div><strong>{{ $payout->provider_name }}</strong> · a.n. {{ $payout->account_holder }} · •••• {{ $payout->account_last4 }}</div>
                        <label class="fp-field">Referensi transfer bank
                            <input type="text" wire:model="payoutReference" placeholder="Nomor referensi / bukti transfer">
                            <small>Isi hanya setelah transfer dana benar-benar dilakukan. Ini mencatat transfer manual, bukan mengirim transfer otomatis.</small>
                        </label>
                        <button type="button" class="fp-primary" wire:click="markPayoutSent({{ $payout->id_marketplace_payout }})" wire:confirm="Pastikan dana sudah benar-benar ditransfer ke rekening mahasiswa. Catat transfer sebagai selesai?">Catat Transfer Selesai</button>
                    @endif
                </article>
            @empty
                <p class="fp-muted">Belum ada pencairan yang siap diproses. Pencairan muncul setelah pemesan menyetujui hasil pekerjaan.</p>
            @endforelse
        </div>
    </section>
    <p class="fp-muted" style="margin-top:12px">Catatan: Midtrans Snap standar menyelesaikan settlement ke merchant POLAR, bukan escrow terpisah per mahasiswa. Status “ditahan” di layar ini adalah ledger internal POLAR. Pencairan aktual pada versi ini dicatat setelah admin melakukan transfer bank manual. Otomatisasi payout memerlukan aktivasi Midtrans Iris dan kredensial/API Iris tersendiri.</p>
</div>
