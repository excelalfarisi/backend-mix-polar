<?php

namespace App\Livewire\Freelance;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Services\MidtransSnapService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Throwable;

abstract class Marketplace extends Component
{
    use WithFileUploads;
    public string $activeTab = 'browse';
    public string $search = '';
    public string $category = 'all';
    public string $notice = '';
    public string $noticeType = 'success';

    public bool $serviceFormOpen = false;
    public ?int $editingServiceId = null;
    public string $serviceTitle = '';
    public string $serviceCategory = 'Desain Grafis';
    public string $serviceDescription = '';
    public string $servicePrice = '';
    public string $serviceDeliveryDays = '7';
    public string $serviceRevisionCount = '1';

    public bool $orderFormOpen = false;
    public ?int $selectedServiceId = null;
    public string $orderBrief = '';
    public string $orderDeadline = '';

    public bool $deliveryFormOpen = false;
    public ?int $deliveryOrderId = null;
    public string $deliveryNote = '';
    public string $deliveryUrl = '';
    public $deliveryFile = null;
    public bool $revisionFormOpen = false;
    public ?int $revisionOrderId = null;
    public string $revisionMessage = '';

    abstract protected function portalRole(): string;

    protected function marketplaceBuyer(): array
    {
        $role = $this->portalRole();
        abort_unless(in_array($role, ['STUDENT', 'COMPANY', 'CLIENT'], true), 403);
        abort_unless(Schema::hasTable('users'), 503, 'Tabel users belum tersedia.');

        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(strtoupper((string) ($user->role ?? '')) === $role, 403, 'Akun tidak memiliki akses ke marketplace ini.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $email = match ($role) {
                'STUDENT' => config('polar.demo_student_email', 'demo.student@polar.test'),
                'CLIENT' => config('polar.demo_client_email', 'demo.project.pahawang@polar.test'),
                default => config('polar.demo_company_email', 'demo.company.telkom@polar.test'),
            };
            $userId = DB::table('users')->where('email', $email)->where('role', $role)->value('id_user');
        }

        $roleLabel = match ($role) {
            'STUDENT' => 'mahasiswa',
            'COMPANY' => 'perusahaan',
            default => 'klien',
        };
        abort_unless($userId, 403, 'Silakan masuk menggunakan akun '.$roleLabel.'.');

        if ($role === 'STUDENT') {
            abort_unless(Schema::hasTable('students'), 503, 'Tabel students belum tersedia.');
            $row = DB::table('students as s')
                ->join('users as u', 'u.id_user', '=', 's.id_user')
                ->where('s.id_user', $userId)
                ->where('u.role', 'STUDENT')
                ->first(['s.id_student', 's.id_user', 's.name', 's.student_number', 'u.full_name', 'u.email', 'u.phone']);
            abort_unless($row, 403, 'Profil mahasiswa tidak ditemukan.');

            return [
                'type' => 'STUDENT',
                'id' => (string) $row->id_student,
                'user_id' => (int) $row->id_user,
                'name' => (string) ($row->name ?: $row->full_name ?: 'Mahasiswa POLAR'),
                'email' => (string) ($row->email ?? ''),
                'phone' => (string) ($row->phone ?? ''),
            ];
        }

        if ($role === 'CLIENT') {
            abort_unless(Schema::hasTable('clients'), 503, 'Tabel clients belum tersedia.');
            $row = DB::table('clients as c')
                ->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_user', $userId)
                ->where('u.role', 'CLIENT')
                ->first(['c.id_client', 'c.id_user', 'c.client_name', 'c.phone', 'c.profile_photo', 'u.full_name', 'u.email', 'u.phone as user_phone']);
            abort_unless($row, 403, 'Profil klien tidak ditemukan.');

            return [
                'type' => 'CLIENT',
                'id' => (int) $row->id_client,
                'user_id' => (int) $row->id_user,
                'name' => (string) ($row->client_name ?: $row->full_name ?: 'Klien POLAR'),
                'pic_name' => (string) ($row->full_name ?: $row->client_name ?: 'Pengguna Klien'),
                'email' => (string) ($row->email ?? ''),
                'phone' => (string) ($row->phone ?: $row->user_phone ?: ''),
                'photo' => $row->profile_photo ?? null,
                'escrow_amount' => 0,
            ];
        }

        abort_unless(Schema::hasTable('companies'), 503, 'Tabel companies belum tersedia.');
        $row = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)
            ->where('u.role', 'COMPANY')
            ->first(['c.id_company', 'c.id_user', 'c.company_name', 'c.phone', 'c.address', 'c.logo', 'u.full_name', 'u.email', 'u.phone as user_phone']);
        abort_unless($row, 403, 'Profil perusahaan tidak ditemukan.');

        return [
            'type' => 'COMPANY',
            'id' => (int) $row->id_company,
            'user_id' => (int) $row->id_user,
            'name' => (string) ($row->company_name ?: $row->full_name ?: 'Perusahaan POLAR'),
            'email' => (string) ($row->email ?? ''),
            'phone' => (string) ($row->phone ?: $row->user_phone ?: ''),
            'address' => (string) ($row->address ?? 'Alamat perusahaan belum diisi'),
            'logo' => $row->logo ?? null,
            'pic_email' => (string) ($row->email ?? ''),
            'verification_status' => (string) (Schema::hasTable('company_verifications')
                ? (DB::table('company_verifications')->where('id_company', $row->id_company)->orderByDesc('id_verification')->value('verification_status') ?? 'BELUM DIVERIFIKASI')
                : 'BELUM DIVERIFIKASI'),
            'verified' => Schema::hasTable('company_verifications')
                && DB::table('company_verifications')->where('id_company', $row->id_company)->where('verification_status', 'APPROVED')->exists(),
        ];
    }

    public function mount(): void
    {
        $buyer = $this->marketplaceBuyer();
        $this->orderDeadline = now()->addDays(14)->toDateString();
        $requestedTab = (string) request()->query('tab', '');
        $allowedTabs = $buyer['type'] === 'STUDENT' ? ['browse', 'services', 'orders'] : ['browse', 'orders'];
        if (in_array($requestedTab, $allowedTabs, true)) {
            $this->activeTab = $requestedTab;
        }
    }

    public function setTab(string $tab): void
    {
        $allowed = $this->portalRole() === 'STUDENT' ? ['browse', 'services', 'orders'] : ['browse', 'orders'];
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
            $this->notice = '';
            $this->resetValidation();
        }
    }

    public function openServiceForm(): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $this->resetServiceForm();
        $this->serviceFormOpen = true;
    }

    public function editService(int $serviceId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $buyer = $this->marketplaceBuyer();
        $service = DB::table('student_freelance_services')
            ->where('id_service', $serviceId)
            ->where('id_student', $buyer['id'])
            ->first();
        abort_unless($service, 404);

        $this->editingServiceId = (int) $service->id_service;
        $this->serviceTitle = (string) $service->title;
        $this->serviceCategory = (string) $service->category;
        $this->serviceDescription = (string) $service->description;
        $this->servicePrice = (string) $service->price;
        $this->serviceDeliveryDays = (string) $service->delivery_days;
        $this->serviceRevisionCount = (string) $service->revision_count;
        $this->serviceFormOpen = true;
        $this->resetValidation();
    }

    public function saveService(): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $buyer = $this->marketplaceBuyer();
        abort_unless(Schema::hasTable('student_freelance_services'), 503, 'Tabel jasa freelance belum tersedia. Jalankan php artisan migrate.');

        $validated = $this->validate([
            'serviceTitle' => ['required', 'string', 'min:5', 'max:160'],
            'serviceCategory' => ['required', 'string', 'max:80'],
            'serviceDescription' => ['required', 'string', 'min:30', 'max:5000'],
            'servicePrice' => ['required', 'integer', 'min:10000', 'max:999999999'],
            'serviceDeliveryDays' => ['required', 'integer', 'min:1', 'max:90'],
            'serviceRevisionCount' => ['required', 'integer', 'min:0', 'max:20'],
        ], [
            'serviceDescription.min' => 'Jelaskan layanan minimal 30 karakter agar calon pemesan memahami ruang lingkupnya.',
            'servicePrice.integer' => 'Harga harus berupa angka Rupiah bulat.',
            'servicePrice.min' => 'Harga minimum jasa adalah Rp10.000.',
        ]);

        $values = [
            'title' => trim($validated['serviceTitle']),
            'category' => trim($validated['serviceCategory']),
            'description' => trim($validated['serviceDescription']),
            'price' => (int) $validated['servicePrice'],
            'delivery_days' => (int) $validated['serviceDeliveryDays'],
            'revision_count' => (int) $validated['serviceRevisionCount'],
            'status' => 'ACTIVE',
            'updated_at' => now(),
        ];

        if ($this->editingServiceId) {
            $exists = DB::table('student_freelance_services')
                ->where('id_service', $this->editingServiceId)
                ->where('id_student', $buyer['id'])
                ->exists();
            abort_unless($exists, 404);
            DB::table('student_freelance_services')->where('id_service', $this->editingServiceId)->update($values);
            $this->flashNotice('Jasa berhasil diperbarui dan tetap tampil di katalog.');
        } else {
            DB::table('student_freelance_services')->insert($values + [
                'id_student' => $buyer['id'],
                'created_at' => now(),
            ]);
            $this->flashNotice('Jasa berhasil diterbitkan. Mahasiswa lain dan perusahaan kini dapat menemukannya.');
        }

        $this->serviceFormOpen = false;
        $this->resetServiceForm();
        $this->activeTab = 'services';
    }

    public function deactivateService(int $serviceId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $buyer = $this->marketplaceBuyer();
        $exists = DB::table('student_freelance_services')
            ->where('id_service', $serviceId)
            ->where('id_student', $buyer['id'])
            ->exists();
        abort_unless($exists, 404);

        DB::table('student_freelance_services')->where('id_service', $serviceId)->update([
            'status' => 'INACTIVE',
            'updated_at' => now(),
        ]);
        $this->flashNotice('Jasa disembunyikan dari katalog. Riwayat pesanan yang sudah ada tetap tersimpan.');
    }

    public function openOrder(int $serviceId): void
    {
        $buyer = $this->marketplaceBuyer();
        $service = DB::table('student_freelance_services as fs')
            ->join('students as s', 's.id_student', '=', 'fs.id_student')
            ->where('fs.id_service', $serviceId)
            ->where('fs.status', 'ACTIVE')
            ->first(['fs.id_service', 'fs.id_student', 'fs.title', 'fs.price', 's.name as seller_name']);
        abort_unless($service, 404, 'Jasa tidak ditemukan atau sudah tidak tersedia.');
        abort_unless(! ($buyer['type'] === 'STUDENT' && (string) $buyer['id'] === (string) $service->id_student), 422, 'Kamu tidak dapat memesan jasa milik akun sendiri.');

        $this->selectedServiceId = (int) $service->id_service;
        $this->orderBrief = '';
        $this->orderDeadline = now()->addDays(14)->toDateString();
        $this->orderFormOpen = true;
        $this->resetValidation();
    }

    public function closeOrderForm(): void
    {
        $this->orderFormOpen = false;
        $this->selectedServiceId = null;
        $this->resetValidation();
    }

    public function placeOrder(): void
    {
        $buyer = $this->marketplaceBuyer();
        $validated = $this->validate([
            'selectedServiceId' => ['required', 'integer', 'exists:student_freelance_services,id_service'],
            'orderBrief' => ['required', 'string', 'min:20', 'max:5000'],
            'orderDeadline' => ['required', 'date', 'after:today'],
        ], [
            'orderBrief.min' => 'Brief pekerjaan minimal 20 karakter.',
            'orderDeadline.after' => 'Target selesai harus setelah hari ini.',
        ]);

        $result = DB::transaction(function () use ($buyer, $validated): array {
            $service = DB::table('student_freelance_services')
                ->where('id_service', (int) $validated['selectedServiceId'])
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();
            abort_unless($service, 404, 'Jasa tidak tersedia lagi.');
            abort_unless(! ($buyer['type'] === 'STUDENT' && (string) $buyer['id'] === (string) $service->id_student), 422, 'Kamu tidak dapat memesan jasa milik akun sendiri.');

            $orderCode = 'POLAR-FL-'.Str::upper(Str::random(12));
            $orderValues = [
                'order_code' => $orderCode,
                'service_id' => (int) $service->id_service,
                'buyer_type' => $buyer['type'],
                'buyer_student_id' => $buyer['type'] === 'STUDENT' ? (string) $buyer['id'] : null,
                'buyer_company_id' => $buyer['type'] === 'COMPANY' ? (int) $buyer['id'] : null,
                'seller_student_id' => (string) $service->id_student,
                'service_title' => (string) $service->title,
                'brief' => trim($validated['orderBrief']),
                'amount' => (int) $service->price,
                'deadline' => $validated['orderDeadline'],
                'status' => 'REQUESTED',
                'revision_limit' => (int) ($service->revision_count ?? 1),
                'revision_count_used' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                $orderValues['buyer_client_id'] = $buyer['type'] === 'CLIENT' ? (int) $buyer['id'] : null;
            }
            $orderId = (int) DB::table('student_freelance_marketplace_orders')->insertGetId($orderValues);
            $this->recordMarketplaceEvent($orderId, $buyer, 'REQUESTED', 'Permintaan jasa dikirim dan menunggu keputusan mahasiswa.');

            return ['id' => $orderId, 'seller_id' => (string) $service->id_student, 'title' => (string) $service->title, 'code' => $orderCode];
        });

        $sellerUserId = DB::table('students')->where('id_student', $result['seller_id'])->value('id_user');
        $this->notifyUser(
            $sellerUserId ? (int) $sellerUserId : null,
            'Permintaan jasa baru',
            $buyer['name'].' meminta jasa "'.$result['title'].'" ('.$result['code'].'). Tinjau brief dan terima atau tolak sebelum pembayaran dibuat.',
            'FREELANCE_MARKETPLACE_REQUESTED'
        );

        $this->orderFormOpen = false;
        $this->selectedServiceId = null;
        $this->activeTab = 'orders';
        $this->flashNotice('Permintaan berhasil dikirim ke mahasiswa. Pembayaran baru tersedia setelah mahasiswa menerima permintaan.');
    }

    public function acceptOrder(int $orderId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $seller = $this->marketplaceBuyer();
        $order = DB::transaction(function () use ($orderId, $seller): object {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)
                ->where('seller_student_id', (string) $seller['id'])
                ->lockForUpdate()->first();
            abort_unless($order, 404, 'Permintaan tidak ditemukan pada akun mahasiswa ini.');
            abort_unless(strtoupper((string) $order->status) === 'REQUESTED', 409, 'Permintaan ini sudah diproses.');

            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
                'status' => 'WAITING_PAYMENT',
                'accepted_at' => now(),
                'declined_at' => null,
                'decline_reason' => null,
                'updated_at' => now(),
            ]);

            // The buyer receives a bill only after the student accepts the request.
            $paymentExists = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $orderId)->exists();
            if (! $paymentExists) {
                DB::table('student_freelance_marketplace_payments')->insert([
                    'marketplace_order_id' => $orderId,
                    'amount' => (float) $order->amount,
                    'payment_method' => 'MIDTRANS_SNAP',
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->recordMarketplaceEvent($orderId, $seller, 'ACCEPTED', 'Mahasiswa menerima permintaan. Tagihan pembayaran dibuat.');
            return $order;
        });

        $this->notifyMarketplaceBuyer($order, 'Permintaan jasa diterima', 'Mahasiswa menerima permintaan '.$order->order_code.'. Silakan buka Pesanan & Transaksi untuk menyelesaikan pembayaran.', 'FREELANCE_MARKETPLACE_ACCEPTED');
        $this->flashNotice('Permintaan diterima. Tagihan Midtrans sudah tersedia bagi pemesan.');
    }

    public function rejectOrder(int $orderId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $seller = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $orderId)
            ->where('seller_student_id', (string) $seller['id'])
            ->where('status', 'REQUESTED')->first();
        abort_unless($order, 404, 'Permintaan tidak ditemukan atau sudah diproses.');

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
            'status' => 'DECLINED',
            'declined_at' => now(),
            'decline_reason' => 'Mahasiswa belum dapat menerima permintaan ini.',
            'updated_at' => now(),
        ]);
        $this->recordMarketplaceEvent($orderId, $seller, 'DECLINED', 'Mahasiswa menolak permintaan jasa.');
        $this->notifyMarketplaceBuyer($order, 'Permintaan jasa ditolak', 'Permintaan '.$order->order_code.' ditolak oleh mahasiswa. Tidak ada tagihan yang dibuat.', 'FREELANCE_MARKETPLACE_DECLINED');
        $this->flashNotice('Permintaan ditolak. Pemesan sudah menerima notifikasi.');
    }

    public function openDeliveryForm(int $orderId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $seller = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)
            ->where('seller_student_id', (string) $seller['id'])->first();
        abort_unless($order && in_array(strtoupper((string) $order->status), ['IN_PROGRESS', 'REVISION_REQUESTED'], true), 409, 'Pekerjaan belum dapat dikirim.');
        $this->deliveryOrderId = $orderId;
        $this->deliveryNote = '';
        $this->deliveryUrl = '';
        $this->deliveryFile = null;
        $this->deliveryFormOpen = true;
        $this->resetValidation();
    }

    public function submitDelivery(): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $seller = $this->marketplaceBuyer();
        $data = $this->validate([
            'deliveryOrderId' => ['required', 'integer'],
            'deliveryNote' => ['required', 'string', 'min:20', 'max:5000'],
            'deliveryUrl' => ['nullable', 'url', 'max:2048'],
            'deliveryFile' => ['nullable', 'file', 'mimes:pdf,zip,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,txt', 'max:20480'],
        ], [
            'deliveryNote.min' => 'Catatan hasil pekerjaan minimal 20 karakter.',
            'deliveryUrl.url' => 'Tautan hasil harus berupa URL lengkap yang dapat dibuka.',
        ]);

        $storedPath = $this->deliveryFile?->store('freelance-marketplace-deliveries/'.(int) $data['deliveryOrderId'], 'local');
        $originalName = $this->deliveryFile?->getClientOriginalName();

        try {
            $order = DB::transaction(function () use ($seller, $data, $storedPath, $originalName): object {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', (int) $data['deliveryOrderId'])
                ->where('seller_student_id', (string) $seller['id'])
                ->lockForUpdate()->first();
            abort_unless($order, 404, 'Pesanan tidak ditemukan.');
            abort_unless(in_array(strtoupper((string) $order->status), ['IN_PROGRESS', 'REVISION_REQUESTED'], true), 409, 'Pesanan tidak sedang menunggu hasil pekerjaan.');

            $version = (int) DB::table('student_freelance_marketplace_deliveries')->where('marketplace_order_id', $order->id_marketplace_order)->max('version') + 1;
            DB::table('student_freelance_marketplace_deliveries')->insert([
                'marketplace_order_id' => $order->id_marketplace_order,
                'seller_student_id' => (string) $seller['id'],
                'version' => $version,
                'submission_note' => trim($data['deliveryNote']),
                'submission_url' => filled($data['deliveryUrl']) ? trim($data['deliveryUrl']) : null,
                'submission_file_path' => $storedPath,
                'submission_file_name' => $originalName ? mb_substr($originalName, 0, 255) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->update([
                'status' => 'SUBMITTED_FOR_REVIEW',
                'submitted_at' => now(),
                'updated_at' => now(),
            ]);
            $this->recordMarketplaceEvent((int) $order->id_marketplace_order, $seller, 'DELIVERY_SUBMITTED', 'Mahasiswa mengirim hasil pekerjaan versi '.$version.'.');
                return $order;
            });
        } catch (Throwable $exception) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        $this->deliveryFormOpen = false;
        $this->deliveryOrderId = null;
        $this->deliveryFile = null;
        $this->notifyMarketplaceBuyer($order, 'Hasil pekerjaan siap diperiksa', 'Mahasiswa mengirim hasil untuk pesanan '.$order->order_code.'. Periksa hasil dan setujui atau minta revisi.', 'FREELANCE_MARKETPLACE_SUBMITTED');
        $this->flashNotice('Hasil pekerjaan berhasil dikirim. Pemesan sudah diminta melakukan pemeriksaan.');
    }

    public function openRevisionForm(int $orderId): void
    {
        $buyer = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
        abort_unless($order && $this->isMarketplaceBuyer($buyer, $order), 404);
        abort_unless(strtoupper((string) $order->status) === 'SUBMITTED_FOR_REVIEW', 409, 'Hasil belum siap direvisi.');
        abort_unless((int) ($order->revision_count_used ?? 0) < (int) ($order->revision_limit ?? 0), 422, 'Batas revisi untuk pesanan ini sudah habis.');
        $this->revisionOrderId = $orderId;
        $this->revisionMessage = '';
        $this->revisionFormOpen = true;
        $this->resetValidation();
    }

    public function requestRevision(): void
    {
        $buyer = $this->marketplaceBuyer();
        $data = $this->validate([
            'revisionOrderId' => ['required', 'integer'],
            'revisionMessage' => ['required', 'string', 'min:10', 'max:3000'],
        ], ['revisionMessage.min' => 'Jelaskan revisi minimal 10 karakter.']);

        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', (int) $data['revisionOrderId'])->first();
        abort_unless($order && $this->isMarketplaceBuyer($buyer, $order), 404);
        abort_unless(strtoupper((string) $order->status) === 'SUBMITTED_FOR_REVIEW', 409, 'Status pesanan berubah. Muat ulang halaman.');
        abort_unless((int) ($order->revision_count_used ?? 0) < (int) ($order->revision_limit ?? 0), 422, 'Batas revisi untuk pesanan ini sudah habis.');

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->update([
            'status' => 'REVISION_REQUESTED',
            'revision_count_used' => (int) ($order->revision_count_used ?? 0) + 1,
            'revision_message' => trim($data['revisionMessage']),
            'updated_at' => now(),
        ]);
        $this->recordMarketplaceEvent((int) $order->id_marketplace_order, $buyer, 'REVISION_REQUESTED', trim($data['revisionMessage']));
        $this->notifyMarketplaceSeller($order, 'Pemesan meminta revisi', 'Pesanan '.$order->order_code.' perlu diperbaiki: '.trim($data['revisionMessage']), 'FREELANCE_MARKETPLACE_REVISION');
        $this->revisionFormOpen = false;
        $this->revisionOrderId = null;
        $this->flashNotice('Permintaan revisi dikirim kepada mahasiswa.');
    }

    public function approveDelivery(int $orderId): void
    {
        $buyer = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
        abort_unless($order && $this->isMarketplaceBuyer($buyer, $order), 404);
        abort_unless(strtoupper((string) $order->status) === 'SUBMITTED_FOR_REVIEW', 409, 'Hasil pekerjaan belum menunggu persetujuan.');
        $payment = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $orderId)->orderByDesc('id_marketplace_payment')->first();
        abort_unless($payment && strtoupper((string) $payment->status) === 'PAID', 409, 'Pembayaran belum terverifikasi Midtrans.');

        DB::transaction(function () use ($order, $payment): void {
            $locked = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->lockForUpdate()->first();
            abort_unless($locked && strtoupper((string) $locked->status) === 'SUBMITTED_FOR_REVIEW', 409, 'Pesanan sudah berubah.');

            $account = Schema::hasTable('student_payout_accounts')
                ? DB::table('student_payout_accounts')->where('id_student', (string) $locked->seller_student_id)->where('verification_status', 'VERIFIED')->where('is_primary', 1)->orderByDesc('id_payout_account')->first()
                : null;

            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $locked->id_marketplace_order)->update([
                'status' => 'COMPLETED',
                'buyer_approved_at' => now(),
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                DB::table('student_freelance_marketplace_payouts')->updateOrInsert(
                    ['marketplace_order_id' => $locked->id_marketplace_order],
                    [
                        'marketplace_payment_id' => $payment->id_marketplace_payment,
                        'seller_student_id' => (string) $locked->seller_student_id,
                        'payout_account_id' => $account->id_payout_account ?? null,
                        'gross_amount' => (float) $payment->amount,
                        'platform_fee' => 0,
                        'net_amount' => (float) $payment->amount,
                        'holding_status' => 'RELEASE_READY',
                        'payout_status' => $account ? 'READY_FOR_PAYOUT' : 'WAITING_STUDENT_ACCOUNT',
                        'payout_provider' => 'MANUAL_BANK_TRANSFER',
                        'requested_at' => now(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
            $this->recordMarketplaceEvent((int) $locked->id_marketplace_order, $this->marketplaceBuyer(), 'BUYER_APPROVED', 'Pemesan menyetujui hasil pekerjaan. Pesanan selesai dan pencairan masuk antrean.');
        });

        $this->notifyMarketplaceSeller($order, 'Pembayaran proyek disetujui', 'Pemesan menyetujui hasil pesanan '.$order->order_code.'. Pembayaran Midtrans sudah terverifikasi dan proyek selesai. Dana masuk antrean pencairan internal POLAR; dana baru dinyatakan diterima setelah transfer ke rekening benar-benar dikonfirmasi admin.', 'FREELANCE_PAYMENT_RELEASE_READY');
        $this->flashNotice('Hasil disetujui. Pesanan selesai dan pencairan masuk antrean admin POLAR.');
    }

    public function refreshOrderStatus(int $orderId, MidtransSnapService $midtrans): void
    {
        $buyer = $this->marketplaceBuyer();
        $orderQuery = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId);
        if ($buyer['type'] === 'STUDENT') {
            $orderQuery->where(function ($query) use ($buyer): void {
                $query->where('buyer_student_id', (string) $buyer['id'])
                    ->orWhere('seller_student_id', (string) $buyer['id']);
            });
        } elseif ($buyer['type'] === 'COMPANY') {
            $orderQuery->where('buyer_company_id', (int) $buyer['id']);
        } else {
            $orderQuery->where('buyer_client_id', (int) $buyer['id']);
        }
        $order = $orderQuery->first();
        abort_unless($order, 404, 'Pesanan tidak ditemukan pada akun ini.');

        // Do not short-circuit IN_PROGRESS / later states here: this action can
        // repair a missed internal-ledger row even after a payment callback has
        // already moved the order forward.

        try {
            $payment = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $orderId)
                ->orderByDesc('id_marketplace_payment')->first();
            abort_unless($payment, 404, 'Data pembayaran belum tersedia.');

            $gateway = DB::table('student_freelance_marketplace_gateway_transactions')
                ->where('marketplace_payment_id', $payment->id_marketplace_payment)
                ->whereNotNull('gateway_order_id')
                ->orderByDesc('id_marketplace_gateway')->first();
            abort_unless($gateway, 404, 'Referensi transaksi Midtrans belum tersedia. Klik Bayar Sekarang terlebih dahulu.');

            $status = $midtrans->getTransactionStatus((string) $gateway->gateway_order_id);
            abort_unless((string) ($status['order_id'] ?? '') === (string) $gateway->gateway_order_id, 409, 'Referensi transaksi dari Midtrans tidak cocok.');
            abort_unless((string) ($status['status_code'] ?? '') === '200', 409, 'Midtrans belum mengonfirmasi transaksi ini.');

            $expectedAmount = number_format((float) $payment->amount, 2, '.', '');
            $providerAmount = number_format((float) ($status['gross_amount'] ?? 0), 2, '.', '');
            abort_unless($expectedAmount === $providerAmount, 422, 'Nominal transaksi Midtrans tidak sesuai dengan pesanan POLAR.');

            $transactionStatus = strtolower((string) ($status['transaction_status'] ?? ''));
            $isPaid = in_array($transactionStatus, ['settlement', 'capture'], true)
                && strtolower((string) ($status['fraud_status'] ?? 'accept')) === 'accept';
            $isFailed = in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true);
            $paymentStatus = $isPaid ? 'PAID' : ($isFailed ? 'FAILED' : 'PENDING');

            DB::transaction(function () use ($order, $payment, $gateway, $status, $paymentStatus, $isPaid): void {
                $lockedPayment = DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $payment->id_marketplace_payment)
                    ->lockForUpdate()->first();
                if (! $lockedPayment) return;

                $alreadyPaid = strtoupper((string) $lockedPayment->status) === 'PAID';
                DB::table('student_freelance_marketplace_payments')
                    ->where('id_marketplace_payment', $payment->id_marketplace_payment)
                    ->update([
                        'status' => $alreadyPaid ? 'PAID' : $paymentStatus,
                        'gateway_transaction_id' => $status['transaction_id'] ?? $lockedPayment->gateway_transaction_id,
                        'payment_method' => $status['payment_type'] ?? $lockedPayment->payment_method,
                        'paid_at' => $isPaid ? ($status['settlement_time'] ?? now()) : $lockedPayment->paid_at,
                        'updated_at' => now(),
                    ]);

                DB::table('student_freelance_marketplace_gateway_transactions')
                    ->where('id_marketplace_gateway', $gateway->id_marketplace_gateway)
                    ->update([
                        'status' => $alreadyPaid ? 'PAID' : $paymentStatus,
                        'transaction_id' => $status['transaction_id'] ?? null,
                        'payment_type' => $status['payment_type'] ?? null,
                        'raw_response' => json_encode(['status_check' => $status], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);

                if ($isPaid) {
                    $lockedOrder = DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->lockForUpdate()->first();
                    if ($lockedOrder) {
                        $orderState = strtoupper((string) $lockedOrder->status);
                        $wasPromoted = in_array($orderState, ['WAITING_PAYMENT', 'PENDING_PAYMENT'], true);
                        if ($wasPromoted) {
                            DB::table('student_freelance_marketplace_orders')
                                ->where('id_marketplace_order', $lockedOrder->id_marketplace_order)
                                ->update(['status' => 'IN_PROGRESS', 'paid_at' => $status['settlement_time'] ?? now(), 'updated_at' => now()]);
                            $orderState = 'IN_PROGRESS';
                        }

                        if (in_array($orderState, ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'COMPLETED'], true)) {
                            $this->ensureMarketplacePayoutHold($lockedOrder, (int) $payment->id_marketplace_payment);
                        }

                        if ($wasPromoted && ! $alreadyPaid) {
                            $this->notifyMarketplaceParties(
                                $lockedOrder,
                                'Pembayaran marketplace berhasil',
                                'Pembayaran untuk '.$lockedOrder->service_title.' telah terverifikasi. Mahasiswa dapat mulai mengerjakan pesanan.',
                                'FREELANCE_MARKETPLACE_PAID'
                            );
                        }
                    }
                }
            });

            $this->flashNotice($isPaid
                ? 'Pembayaran terverifikasi dari Midtrans. Pesanan sekarang berstatus IN PROGRESS.'
                : ($isFailed ? 'Midtrans menyatakan pembayaran gagal/kedaluwarsa. Kamu dapat mencoba pembayaran ulang.' : 'Status dari Midtrans masih '.$transactionStatus.'. Pesanan tetap menunggu pembayaran.'));
        } catch (Throwable $exception) {
            report($exception);
            $message = method_exists($exception, 'getStatusCode') ? $exception->getMessage() : 'Status belum dapat diperiksa ke Midtrans. Coba lagi beberapa saat lagi.';
            $this->flashNotice($message, 'error');
        }
    }

    protected function services(): array
    {
        $buyer = $this->marketplaceBuyer();
        $query = DB::table('student_freelance_services as fs')
            ->join('students as s', 's.id_student', '=', 'fs.id_student')
            ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
            ->where('fs.status', 'ACTIVE');

        if ($this->search !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('fs.title', 'like', $term)
                    ->orWhere('fs.category', 'like', $term)
                    ->orWhere('fs.description', 'like', $term)
                    ->orWhere('s.name', 'like', $term)
                    ->orWhere('u.full_name', 'like', $term);
            });
        }
        if ($this->category !== 'all') $query->where('fs.category', $this->category);

        return $query->orderByDesc('fs.created_at')->limit(100)
            ->get(['fs.id_service', 'fs.id_student', 'fs.title', 'fs.category', 'fs.description', 'fs.price', 'fs.delivery_days', 'fs.revision_count', 's.name as student_name', 'u.full_name'])
            ->map(function ($row) use ($buyer): array {
                $data = (array) $row;
                $data['is_owner'] = $buyer['type'] === 'STUDENT' && (string) $buyer['id'] === (string) $row->id_student;
                return $data;
            })->all();
    }

    protected function myServices(): array
    {
        if ($this->portalRole() !== 'STUDENT') return [];
        $buyer = $this->marketplaceBuyer();
        return DB::table('student_freelance_services')->where('id_student', (string) $buyer['id'])
            ->orderByDesc('created_at')->get()->map(fn ($row): array => (array) $row)->all();
    }

    protected function orders(): array
    {
        $buyer = $this->marketplaceBuyer();
        $query = DB::table('student_freelance_marketplace_orders as o')
            ->join('students as seller', 'seller.id_student', '=', 'o.seller_student_id')
            ->leftJoin('users as seller_user', 'seller_user.id_user', '=', 'seller.id_user')
            ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'o.buyer_student_id')
            ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
            ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'o.buyer_company_id')
            ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'o.buyer_client_id')
            ->leftJoin('users as buyer_client_user', 'buyer_client_user.id_user', '=', 'buyer_client.id_user')
            ->select([
                'o.*',
                'seller.name as seller_name',
                'seller_user.full_name as seller_full_name',
                'buyer_student.name as buyer_student_name',
                'buyer_student_user.full_name as buyer_student_full_name',
                'buyer_company.company_name as buyer_company_name',
                'buyer_client.client_name as buyer_client_name',
                'buyer_client_user.full_name as buyer_client_full_name',
            ]);
        $query->addSelect([
            'payment_status' => DB::table('student_freelance_marketplace_payments as payment_status_row')
                ->select('payment_status_row.status')
                ->whereColumn('payment_status_row.marketplace_order_id', 'o.id_marketplace_order')
                ->orderByDesc('payment_status_row.id_marketplace_payment')
                ->limit(1),
        ]);
        if (Schema::hasTable('student_freelance_marketplace_deliveries')) {
            $query->addSelect([
                'latest_delivery_note' => DB::table('student_freelance_marketplace_deliveries as d')
                    ->select('d.submission_note')->whereColumn('d.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('d.version')->limit(1),
                'latest_delivery_url' => DB::table('student_freelance_marketplace_deliveries as d')
                    ->select('d.submission_url')->whereColumn('d.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('d.version')->limit(1),
                'latest_delivery_file_name' => DB::table('student_freelance_marketplace_deliveries as d')
                    ->select('d.submission_file_name')->whereColumn('d.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('d.version')->limit(1),
                'latest_delivery_id' => DB::table('student_freelance_marketplace_deliveries as d')
                    ->select('d.id_delivery')->whereColumn('d.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('d.version')->limit(1),
                'latest_delivery_version' => DB::table('student_freelance_marketplace_deliveries as d')
                    ->select('d.version')->whereColumn('d.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('d.version')->limit(1),
            ]);
        }
        if (Schema::hasTable('student_freelance_marketplace_payouts')) {
            $query->addSelect([
                'payout_status' => DB::table('student_freelance_marketplace_payouts as po')
                    ->select('po.payout_status')->whereColumn('po.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
            ]);
        }

        if ($buyer['type'] === 'STUDENT') {
            $query->where(function ($q) use ($buyer): void {
                $q->where('o.buyer_student_id', (string) $buyer['id'])
                    ->orWhere('o.seller_student_id', (string) $buyer['id']);
            });
        } elseif ($buyer['type'] === 'COMPANY') {
            $query->where('o.buyer_company_id', (int) $buyer['id']);
        } else {
            $query->where('o.buyer_client_id', (int) $buyer['id']);
        }

        return $query->orderByDesc('o.created_at')->limit(100)->get()->map(function ($row) use ($buyer): array {
            $data = (array) $row;
            $isBuyer = match ($buyer['type']) {
                'STUDENT' => (string) $row->buyer_student_id === (string) $buyer['id'],
                'COMPANY' => (string) $row->buyer_company_id === (string) $buyer['id'],
                default => (string) ($row->buyer_client_id ?? '') === (string) $buyer['id'],
            };
            $data['is_buyer'] = $isBuyer;
            $data['is_seller'] = ! $isBuyer;
            $data['counterparty_name'] = $isBuyer
                ? (string) ($row->seller_name ?: $row->seller_full_name ?: 'Mahasiswa')
                : (string) ($row->buyer_company_name ?: $row->buyer_client_name ?: $row->buyer_client_full_name ?: $row->buyer_student_name ?: $row->buyer_student_full_name ?: 'Pemesan POLAR');
            return $data;
        })->all();
    }

    protected function categories(): array
    {
        return DB::table('student_freelance_services')->where('status', 'ACTIVE')
            ->distinct()->orderBy('category')->pluck('category')->filter()->values()->all();
    }

    private function isMarketplaceBuyer(array $buyer, object $order): bool
    {
        return match ($buyer['type']) {
            'STUDENT' => (string) ($order->buyer_student_id ?? '') === (string) $buyer['id'],
            'COMPANY' => (string) ($order->buyer_company_id ?? '') === (string) $buyer['id'],
            'CLIENT' => (string) ($order->buyer_client_id ?? '') === (string) $buyer['id'],
            default => false,
        };
    }

    private function notifyMarketplaceBuyer(object $order, string $title, string $message, string $type): void
    {
        $userId = match (strtoupper((string) $order->buyer_type)) {
            'STUDENT' => $order->buyer_student_id ? DB::table('students')->where('id_student', $order->buyer_student_id)->value('id_user') : null,
            'COMPANY' => $order->buyer_company_id ? DB::table('companies')->where('id_company', $order->buyer_company_id)->value('id_user') : null,
            'CLIENT' => ($order->buyer_client_id ?? null) ? DB::table('clients')->where('id_client', $order->buyer_client_id)->value('id_user') : null,
            default => null,
        };
        $this->notifyUser($userId ? (int) $userId : null, $title, $message, $type);
    }

    private function notifyMarketplaceSeller(object $order, string $title, string $message, string $type): void
    {
        $userId = DB::table('students')->where('id_student', $order->seller_student_id)->value('id_user');
        $this->notifyUser($userId ? (int) $userId : null, $title, $message, $type);
    }

    private function recordMarketplaceEvent(int $orderId, array $actor, string $event, string $notes): void
    {
        if (! Schema::hasTable('student_freelance_marketplace_order_events')) return;
        DB::table('student_freelance_marketplace_order_events')->insert([
            'marketplace_order_id' => $orderId,
            'actor_role' => (string) ($actor['type'] ?? ''),
            'actor_user_id' => (string) ($actor['user_id'] ?? $actor['id'] ?? ''),
            'event_type' => $event,
            'notes' => $notes,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureMarketplacePayoutHold(object $order, int $paymentId): void
    {
        if (! Schema::hasTable('student_freelance_marketplace_payouts')) return;
        $exists = DB::table('student_freelance_marketplace_payouts')->where('marketplace_order_id', $order->id_marketplace_order)->exists();
        if ($exists) return;
        DB::table('student_freelance_marketplace_payouts')->insert([
            'marketplace_order_id' => $order->id_marketplace_order,
            'marketplace_payment_id' => $paymentId,
            'seller_student_id' => (string) $order->seller_student_id,
            'gross_amount' => (float) $order->amount,
            'platform_fee' => 0,
            'net_amount' => (float) $order->amount,
            'holding_status' => 'INTERNAL_HOLD',
            'payout_status' => 'AWAITING_BUYER_COMPLETION',
            'payout_provider' => 'MANUAL_BANK_TRANSFER',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function notifyMarketplaceParties(object $order, string $title, string $message, string $type): void
    {
        $sellerUserId = DB::table('students')->where('id_student', $order->seller_student_id)->value('id_user');
        if ($sellerUserId) $this->notifyUser((int) $sellerUserId, $title, $message, $type);

        $buyerUserId = null;
        if ($order->buyer_type === 'STUDENT' && $order->buyer_student_id) {
            $buyerUserId = DB::table('students')->where('id_student', $order->buyer_student_id)->value('id_user');
        } elseif ($order->buyer_type === 'COMPANY' && $order->buyer_company_id) {
            $buyerUserId = DB::table('companies')->where('id_company', $order->buyer_company_id)->value('id_user');
        } elseif ($order->buyer_type === 'CLIENT' && ($order->buyer_client_id ?? null)) {
            $buyerUserId = DB::table('clients')->where('id_client', $order->buyer_client_id)->value('id_user');
        }
        if ($buyerUserId) $this->notifyUser((int) $buyerUserId, $title, $message, $type);
    }

    private function notifyUser(?int $userId, string $title, string $message, string $type): void
    {
        if (! $userId || ! Schema::hasTable('notifications')) return;
        $values = [
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $insert = [];
        foreach ($values as $column => $value) {
            if (Schema::hasColumn('notifications', $column)) $insert[$column] = $value;
        }
        if (! isset($insert['id_user'], $insert['title'], $insert['message'])) {
            return;
        }

        try {
            DB::table('notifications')->insert($insert);
        } catch (Throwable $exception) {
            // The marketplace order is committed before notification delivery.
            // Do not turn a successfully-created request into a Livewire 500 just
            // because a legacy notification schema is temporarily incompatible.
            report($exception);
            Log::warning('Notifikasi marketplace freelance gagal disimpan.', [
                'user_id' => $userId,
                'type' => $type,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function resetServiceForm(): void
    {
        $this->editingServiceId = null;
        $this->serviceTitle = '';
        $this->serviceCategory = 'Desain Grafis';
        $this->serviceDescription = '';
        $this->servicePrice = '';
        $this->serviceDeliveryDays = '7';
        $this->serviceRevisionCount = '1';
        $this->resetValidation();
    }

    private function flashNotice(string $message, string $type = 'success'): void
    {
        $this->notice = $message;
        $this->noticeType = $type;
    }

    public function render()
    {
        $buyer = $this->marketplaceBuyer();
        $tablesReady = Schema::hasTable('student_freelance_services')
            && Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('student_freelance_marketplace_payments')
            && Schema::hasTable('student_freelance_marketplace_gateway_transactions')
            && Schema::hasTable('student_freelance_marketplace_deliveries')
            && Schema::hasTable('student_freelance_marketplace_order_events')
            && Schema::hasTable('student_freelance_marketplace_payouts')
            && Schema::hasTable('student_payout_accounts')
            && ($buyer['type'] !== 'CLIENT' || Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id'));

        $services = $tablesReady ? $this->services() : [];
        $myServices = $tablesReady ? $this->myServices() : [];
        $orders = $tablesReady ? $this->orders() : [];
        $categories = $tablesReady ? $this->categories() : [];

        if ($buyer['type'] === 'STUDENT') {
            $layout = 'layouts.student';
            $layoutData = ['activeMenu' => 'freelance', 'pageTitle' => 'Marketplace Freelance'];
        } elseif ($buyer['type'] === 'COMPANY') {
            $layout = 'layouts.company';
            $layoutData = [
                'activeMenu' => 'freelance',
                'pageTitle' => 'Marketplace Freelance Mahasiswa',
                'companyData' => [
                    'name' => $buyer['name'],
                    'address' => $buyer['address'] ?? 'Alamat perusahaan belum diisi',
                    'logo' => $buyer['logo'] ?? null,
                    'pic_name' => $buyer['name'],
                    'pic_email' => $buyer['pic_email'] ?? $buyer['email'] ?? '',
                    'verification_status' => $buyer['verification_status'] ?? 'BELUM DIVERIFIKASI',
                    'verified' => (bool) ($buyer['verified'] ?? false),
                ],
            ];
        } else {
            $layout = 'layouts.client';
            $layoutData = [
                'activeMenu' => 'freelance',
                'pageTitle' => 'Marketplace Freelance Mahasiswa',
                'clientData' => [
                    'name' => $buyer['name'],
                    'pic_name' => $buyer['pic_name'] ?? $buyer['name'],
                    'email' => $buyer['email'] ?? '',
                    'phone' => $buyer['phone'] ?? '',
                    'photo' => $buyer['photo'] ?? null,
                    'escrow_amount' => $buyer['escrow_amount'] ?? 0,
                ],
            ];
        }

        return view('livewire.freelance.marketplace', compact('buyer', 'tablesReady', 'services', 'myServices', 'orders', 'categories'))
            ->layout($layout, $layoutData);
    }
}
