<div class="page-stack" style="gap:20px">
    <style>
        .fd-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap}.fd-kicker{font-size:11px;font-weight:800;letter-spacing:.12em;color:#008c83}.fd-head h1{margin:6px 0;font-size:28px;color:#102b45}.fd-head p{margin:0;color:#66788c;font-size:13px;max-width:760px}.fd-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.fd-stat,.fd-card{background:#fff;border:1px solid #dce5f3;border-radius:14px;padding:17px}.fd-stat small{display:block;color:#738399;font-size:11px}.fd-stat strong{display:block;font-size:24px;color:#102b45;margin-top:5px}.fd-search{width:min(100%,400px);border:1px solid #dce5f3;border-radius:9px;padding:11px 13px;font-size:13px}.fd-card{margin-bottom:14px}.fd-card-top{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}.fd-card h2{margin:0 0 6px;font-size:17px;color:#102b45}.fd-meta{color:#6c7d92;font-size:12px;line-height:1.7}.fd-pill{display:inline-block;padding:5px 9px;border-radius:99px;font-size:10px;font-weight:800;background:#e8f2fb;color:#315b80}.fd-pill.open{background:#fff3dd;color:#9b5c00}.fd-pill.appeal{background:#f4eaff;color:#7541a5}.fd-details{margin:14px 0;padding:13px;background:#f5f8fd;border-radius:10px;color:#344b63;font-size:13px;line-height:1.7;white-space:pre-wrap}.fd-evidence{display:flex;gap:10px;flex-wrap:wrap;margin-top:9px}.fd-evidence a{font-size:12px;color:#087e75}.fd-actions{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:end;margin-top:15px}.fd-actions textarea{width:100%;border:1px solid #cbd7e7;border-radius:8px;padding:10px;font:inherit;min-height:75px}.fd-buttons{display:flex;gap:8px;flex-wrap:wrap}.fd-btn{border:0;border-radius:8px;padding:10px 12px;color:#fff;background:#102b45;font-weight:700;font-size:12px;cursor:pointer}.fd-btn.teal{background:#078e84}.fd-btn.warn{background:#a75e16}.fd-btn:disabled{opacity:.5;cursor:not-allowed}.fd-alert{border:1px solid #f3d6a1;background:#fff8e9;color:#86510a;padding:12px;border-radius:10px;font-size:12px;line-height:1.6}.fd-empty{background:#fff;border:1px dashed #cbd7e7;border-radius:14px;text-align:center;padding:35px;color:#6d7d91}.fd-resolution{margin-top:12px;color:#52677d;background:#f4f8fc;padding:12px;border-radius:9px;font-size:12px;line-height:1.6}
        @media(max-width:760px){.fd-stats{grid-template-columns:repeat(2,1fr)}.fd-actions{grid-template-columns:1fr}.fd-head h1{font-size:23px}}
    </style>
    <section class="fd-head">
        <div><span class="fd-kicker">ADMINISTRATOR · PUSAT RESOLUSI</span><h1>Moderasi Freelance</h1><p>Periksa bukti kedua pihak, tangani banding, dan putuskan apakah proyek dilanjutkan, hasil diterima, atau refund diajukan. Status refund di POLAR tidak otomatis mengubah transaksi di Midtrans.</p></div>
        <input class="fd-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cari kode pesanan, mahasiswa, pemesan...">
    </section>
    <section class="fd-stats">
        <div class="fd-stat"><small>Dalam pemeriksaan</small><strong>{{ number_format($stats['open']) }}</strong></div>
        <div class="fd-stat"><small>Menunggu banding</small><strong>{{ number_format($stats['appealed']) }}</strong></div>
        <div class="fd-stat"><small>Sengketa selesai</small><strong>{{ number_format($stats['resolved']) }}</strong></div>
        <div class="fd-stat"><small>Refund menunggu Midtrans</small><strong>{{ number_format($stats['refund_pending']) }}</strong></div>
    </section>
    @if(session('freelance-dispute-notice'))<div class="fd-card" style="border-color:#a9e6d5;color:#087e75">{{ session('freelance-dispute-notice') }}</div>@endif
    @if(session('freelance-dispute-error'))<div class="fd-alert">{{ session('freelance-dispute-error') }}</div>@endif
    @if(!$databaseReady)
        <div class="fd-empty">Tabel moderasi belum tersedia. Jalankan migration POLAR terlebih dahulu.</div>
    @elseif($records->isEmpty())
        <div class="fd-empty">Belum ada pengajuan pemeriksaan freelance.</div>
    @else
        @foreach($records as $item)
            <article class="fd-card" wire:key="fd-dispute-{{ $item['id_dispute'] }}">
                <div class="fd-card-top">
                    <div><h2>{{ $item['service_title'] }} <span class="fd-meta">· {{ $item['order_code'] }}</span></h2><div class="fd-meta">Mahasiswa: <strong>{{ $item['seller_display'] }}</strong> · Pemesan: <strong>{{ $item['buyer_display'] }}</strong><br>Nilai pesanan: Rp {{ number_format((float)$item['amount'],0,',','.') }} · Status proyek: {{ str_replace('_',' ',$item['current_order_status']) }}</div></div>
                    <div><span class="fd-pill {{ $item['status']==='UNDER_REVIEW'?'open':($item['status']==='APPEALED'?'appeal':'') }}">{{ str_replace('_',' ',$item['status']) }}</span><div class="fd-meta" style="margin-top:6px">Batas pemeriksaan<br><strong>{{ \Illuminate\Support\Carbon::parse($item['review_deadline_at'])->translatedFormat('d M Y, H:i') }}</strong></div></div>
                </div>
                <div class="fd-details"><strong>Alasan: {{ str_replace('_',' ',$item['reason_code']) }}</strong><br>{{ $item['details'] }}</div>
                @if($item['appeal_note'])<div class="fd-details"><strong>Isi banding</strong><br>{{ $item['appeal_note'] }}</div>@endif
                @if(count($item['evidence']))
                    <div class="fd-meta"><strong>Bukti terlampir</strong></div><div class="fd-evidence">
                        @foreach($item['evidence'] as $evidence)
                            @if($evidence['file_path'])<a href="{{ route('admin.freelance-disputes.evidence',['evidence'=>$evidence['id_evidence']]) }}" target="_blank">{{ $evidence['file_name'] ?: 'Lihat bukti' }}</a>@endif
                            @if($evidence['external_url'])<a href="{{ $evidence['external_url'] }}" target="_blank" rel="noopener">Tautan bukti eksternal ↗</a>@endif
                        @endforeach
                    </div>
                @endif
                @if($item['status']==='RESOLVED')
                    <div class="fd-resolution">Keputusan: <strong>{{ str_replace('_',' ',$item['decision']) }}</strong><br>{{ $item['admin_note'] }}<br>Refund: {{ $item['refund_status'] }}</div>
                @else
                    @if($selectedDisputeId !== (int) $item['id_dispute'])
                        <div style="margin-top:14px"><button class="fd-btn" wire:click="selectDispute({{ $item['id_dispute'] }})" type="button">Pilih kasus untuk diputuskan</button></div>
                    @else
                        <div class="fd-actions">
                            <label class="fd-meta">Catatan keputusan admin<textarea wire:model="adminNote" placeholder="Tulis ringkasan bukti dan alasan keputusan minimal 20 karakter..."></textarea>@error('adminNote')<span style="color:#b42318">{{ $message }}</span>@enderror</label>
                            <div class="fd-buttons">
                                <button class="fd-btn teal" wire:click="resolveDispute({{ $item['id_dispute'] }}, 'CONTINUE_PROJECT')" wire:confirm="Putuskan proyek dilanjutkan sesuai status sebelum sengketa?" wire:loading.attr="disabled" wire:target="resolveDispute">Lanjutkan proyek</button>
                                <button class="fd-btn" wire:click="resolveDispute({{ $item['id_dispute'] }}, 'RELEASE_TO_SELLER')" wire:confirm="Setujui hasil pekerjaan dan masukkan payout ke antrean internal?" wire:loading.attr="disabled" wire:target="resolveDispute">Setujui hasil</button>
                                <button class="fd-btn warn" wire:click="resolveDispute({{ $item['id_dispute'] }}, 'REFUND_BUYER')" wire:confirm="Setujui refund pembeli? Keputusan akan dicatat menunggu proses resmi payment provider." wire:loading.attr="disabled" wire:target="resolveDispute">Setujui refund</button>
                            </div>
                        </div>
                    @endif
                    @if(\Illuminate\Support\Carbon::parse($item['review_deadline_at'])->isFuture())<div class="fd-alert" style="margin-top:12px">Masa pemeriksaan normal maksimal 48 jam. Admin dapat mengambil keputusan lebih awal apabila bukti dan keterangan kedua pihak sudah cukup untuk dinilai.</div>@endif
                @endif
            </article>
        @endforeach
    @endif
</div>
