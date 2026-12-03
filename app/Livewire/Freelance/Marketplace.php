<?php

namespace App\Livewire\Freelance;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Services\MidtransSnapService;
use App\Support\StudentProfilePhoto;
use App\Support\StakeholderAvatar;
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
    public array $chatDrafts = [];
    public ?int $highlightOrderId = null;

    public bool $serviceFormOpen = false;
    public ?int $editingServiceId = null;
    public string $serviceTitle = '';
    public string $serviceCategory = 'Desain Grafis';
    public string $serviceDescription = '';
    public string $serviceDeliveryDays = '7';
    public string $serviceRevisionCount = '1';

    public bool $orderFormOpen = false;
    public ?int $selectedServiceId = null;
    public string $orderBrief = '';
    public string $orderDeadline = '';
    public string $orderOfferAmount = '';
    public string $orderScope = '';
    public string $orderDeliverables = '';

    public bool $negotiationFormOpen = false;
    public ?int $negotiationOrderId = null;
    public string $negotiationAmount = '';
    public string $negotiationDeadline = '';
    public string $negotiationScope = '';
    public string $negotiationDeliverables = '';
    public string $negotiationNote = '';

    public bool $disputeFormOpen = false;
    public ?int $disputeOrderId = null;
    public string $disputeReason = 'SCOPE_NOT_MATCHED';
    public string $disputeDetails = '';
    public $disputeEvidenceFile = null;
    public string $disputeEvidenceUrl = '';
    public string $disputeAppealNote = '';

    public bool $reviewFormOpen = false;
    public ?int $reviewOrderId = null;
    public int $reviewRating = 5;
    public string $reviewComment = '';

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
        $allowedTabs = $buyer['type'] === 'STUDENT' ? ['browse', 'services', 'company-offers', 'orders'] : ['browse', 'orders'];
        if (in_array($requestedTab, $allowedTabs, true)) {
            $this->activeTab = $requestedTab;
        }
        $requestedOrder = (int) request()->query('order', 0);
        if ($requestedOrder > 0) {
            $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $requestedOrder)->first();
            if ($order && ($this->isMarketplaceBuyer($buyer, $order) || (string) $order->seller_student_id === (string) ($buyer['id'] ?? ''))) {
                $this->activeTab = 'orders';
                $this->highlightOrderId = $requestedOrder;
            }
        }
    }

    public function setTab(string $tab): void
    {
        $allowed = $this->portalRole() === 'STUDENT' ? ['browse', 'services', 'company-offers', 'orders'] : ['browse', 'orders'];
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
            $this->notice = '';
            $this->resetValidation();
        }
    }

    private function companyFreelanceOfferQuery(array $buyer)
    {
        abort_unless($buyer['type'] === 'STUDENT', 403);
        abort_unless(Schema::hasTable('company_freelance_offers'), 503, 'Tabel penawaran proyek perusahaan belum tersedia.');

        return DB::table('company_freelance_offers as fo')
            ->join('companies as c', 'c.id_company', '=', 'fo.id_company')
            ->where('fo.id_student', (string) $buyer['id']);
    }

    private function notifyCompanyFreelanceOffer(object $offer, string $title, string $message): void
    {
        $companyUserId = DB::table('companies')->where('id_company', (int) $offer->id_company)->value('id_user');
        $actionUrl = filled($offer->id_student ?? null)
            ? route('company.talents.offer', ['student' => (string) $offer->id_student], false)
            : route('company.freelance', ['tab' => 'orders'], false);
        $this->notifyUser($companyUserId ? (int) $companyUserId : null, $title, $message, 'FREELANCE_OFFER_RESPONSE', $actionUrl);
    }

    public function acceptCompanyFreelanceOffer(int $offerId): void
    {
        $buyer = $this->marketplaceBuyer();
        abort_unless($buyer['type'] === 'STUDENT', 403);
        $offer = $this->companyFreelanceOfferQuery($buyer)
            ->where('fo.id_freelance_offer', $offerId)
            ->first(['fo.*', 'c.company_name']);
        abort_unless($offer, 404);
        abort_unless(strtoupper((string) $offer->status) === 'SENT', 409, 'Penawaran perusahaan ini sudah diproses.');

        DB::transaction(function () use ($offer, $offerId, $buyer): void {
            $affected = DB::table('company_freelance_offers')
                ->where('id_freelance_offer', $offerId)
                ->where('id_student', (string) $buyer['id'])
                ->where('status', 'SENT')
                ->update([
                    'status' => 'ACCEPTED',
                    'responded_at' => now(),
                    'accepted_at' => now(),
                    'accepted_terms_hash' => hash('sha256', (string) $offer->terms_snapshot),
                    'response_note' => 'Penawaran proyek perusahaan disetujui melalui menu Freelance POLAR.',
                    'updated_at' => now(),
                ]);
            abort_unless($affected === 1, 409, 'Penawaran baru saja diproses oleh sesi lain.');
            $this->notifyCompanyFreelanceOffer(
                $offer,
                'Penawaran proyek freelance disetujui',
                'Mahasiswa menyetujui proyek "'.$offer->project_title.'" ('.$offer->offer_code.'). Silakan lanjutkan koordinasi sesuai kontrak.'
            );
        });

        $this->flashNotice('Penawaran proyek dari perusahaan disetujui. Perusahaan telah menerima notifikasi. Catatan: penawaran kontrak perusahaan ini masih memakai alur kontrak lama, terpisah dari checkout marketplace Midtrans.');
    }

    public function rejectCompanyFreelanceOffer(int $offerId): void
    {
        $buyer = $this->marketplaceBuyer();
        abort_unless($buyer['type'] === 'STUDENT', 403);
        $offer = $this->companyFreelanceOfferQuery($buyer)
            ->where('fo.id_freelance_offer', $offerId)
            ->first(['fo.*', 'c.company_name']);
        abort_unless($offer, 404);
        abort_unless(strtoupper((string) $offer->status) === 'SENT', 409, 'Penawaran perusahaan ini sudah diproses.');

        DB::transaction(function () use ($offer, $offerId, $buyer): void {
            $affected = DB::table('company_freelance_offers')
                ->where('id_freelance_offer', $offerId)
                ->where('id_student', (string) $buyer['id'])
                ->where('status', 'SENT')
                ->update([
                    'status' => 'REJECTED',
                    'responded_at' => now(),
                    'response_note' => 'Penawaran proyek perusahaan ditolak melalui menu Freelance POLAR.',
                    'updated_at' => now(),
                ]);
            abort_unless($affected === 1, 409, 'Penawaran baru saja diproses oleh sesi lain.');
            $this->notifyCompanyFreelanceOffer(
                $offer,
                'Penawaran proyek freelance ditolak',
                'Mahasiswa belum dapat menerima proyek "'.$offer->project_title.'" ('.$offer->offer_code.').'
            );
        });

        $this->flashNotice('Penawaran proyek dari perusahaan ditolak. Perusahaan telah menerima notifikasi.');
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
        ], [
            'serviceDescription.min' => 'Jelaskan layanan minimal 30 karakter agar calon pemesan memahami ruang lingkupnya.',
        ]);

        $values = [
            'title' => trim($validated['serviceTitle']),
            'category' => trim($validated['serviceCategory']),
            'description' => trim($validated['serviceDescription']),
            // The legacy price column is still NOT NULL in existing databases.
            // Keep it at zero: service listings have no fixed/reference price anymore.
            // The actual project amount is stored on the order and negotiation offer.
            'price' => 0,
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
            $this->flashNotice('Jasa berhasil diperbarui. Nilai proyek akan ditentukan melalui negosiasi.');
        } else {
            DB::table('student_freelance_services')->insert($values + [
                'id_student' => $buyer['id'],
                'delivery_days' => 7, // legacy column retained for existing records; not shown or used in the new flow.
                'revision_count' => 255, // legacy column retained; marketplace revisions are no longer capped.
                'created_at' => now(),
            ]);
            $this->flashNotice('Jasa berhasil diterbitkan. Pemesan dapat mengajukan penawaran nilai proyek dan tenggat melalui negosiasi.');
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
            ->first(['fs.id_service', 'fs.id_student', 'fs.title', 's.name as seller_name']);
        abort_unless($service, 404, 'Jasa tidak ditemukan atau sudah tidak tersedia.');
        abort_unless(! ($buyer['type'] === 'STUDENT' && (string) $buyer['id'] === (string) $service->id_student), 422, 'Kamu tidak dapat memesan jasa milik akun sendiri.');

        $this->selectedServiceId = (int) $service->id_service;
        $this->orderBrief = '';
        $this->orderScope = '';
        $this->orderDeliverables = '';
        // Do not prefill an amount from the service: every project starts with a fresh negotiation.
        $this->orderOfferAmount = '';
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
        abort_unless(Schema::hasTable('student_freelance_marketplace_negotiations')
            && Schema::hasTable('student_freelance_marketplace_offers'), 503,
            'Fitur negosiasi belum siap. Jalankan php artisan migrate terlebih dahulu.');

        $validated = $this->validate([
            'selectedServiceId' => ['required', 'integer', 'exists:student_freelance_services,id_service'],
            'orderBrief' => ['required', 'string', 'min:20', 'max:5000'],
            'orderScope' => ['required', 'string', 'min:20', 'max:10000'],
            'orderDeliverables' => ['nullable', 'string', 'max:5000'],
            'orderOfferAmount' => ['required', 'integer', 'min:10000', 'max:999999999'],
            'orderDeadline' => ['required', 'date', 'after:today'],
        ], [
            'orderBrief.min' => 'Brief pekerjaan minimal 20 karakter.',
            'orderScope.min' => 'Ruang lingkup minimal 20 karakter.',
            'orderOfferAmount.integer' => 'Nominal penawaran harus berupa angka Rupiah bulat.',
            'orderOfferAmount.min' => 'Nominal penawaran minimum Rp10.000.',
            'orderDeadline.after' => 'Tenggat yang diajukan harus setelah hari ini.',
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
                'amount' => (int) $validated['orderOfferAmount'],
                'deadline' => $validated['orderDeadline'],
                'status' => 'NEGOTIATING',
                'revision_limit' => 255,
                'revision_count_used' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                $orderValues['buyer_client_id'] = $buyer['type'] === 'CLIENT' ? (int) $buyer['id'] : null;
            }
            $orderId = (int) DB::table('student_freelance_marketplace_orders')->insertGetId($orderValues);
            $negotiationId = (int) DB::table('student_freelance_marketplace_negotiations')->insertGetId([
                'marketplace_order_id' => $orderId,
                'current_version' => 1,
                'status' => 'OPEN',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $deliverables = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['orderDeliverables'] ?? '')))
                ->map(fn ($item) => trim($item))->filter()->values()->all();
            DB::table('student_freelance_marketplace_offers')->insert([
                'negotiation_id' => $negotiationId,
                'version' => 1,
                'sender_role' => $buyer['type'],
                'sender_user_id' => (int) $buyer['user_id'],
                'proposed_amount' => (int) $validated['orderOfferAmount'],
                'proposed_deadline' => $validated['orderDeadline'],
                'scope_of_work' => trim($validated['orderScope']),
                'deliverables' => json_encode($deliverables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'offer_note' => 'Penawaran awal dari pemesan jasa.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
            $conversationId = $this->ensureNegotiationConversation($order);
            if ($conversationId) {
                DB::table('messages')->insert([
                    'id_conversation' => $conversationId,
                    'id_user' => (int) $buyer['user_id'],
                    'message' => 'Pengajuan proyek baru. Brief: '.trim($validated['orderBrief'])."\n\nPenawaran awal: Rp ".number_format((int) $validated['orderOfferAmount'], 0, ',', '.')."\nTenggat yang diajukan: ".\Illuminate\Support\Carbon::parse($validated['orderDeadline'])->format('d M Y')."\nRuang lingkup: ".trim($validated['orderScope']),
                    'attachment_url' => null,
                    'sent_at' => now(),
                    'read_at' => null,
                ]);
                DB::table('conversations')->where('id_conversation', $conversationId)->update(['updated_at' => now()]);
            }
            $this->recordMarketplaceEvent($orderId, $buyer, 'NEGOTIATION_STARTED', 'Negosiasi dimulai dengan penawaran versi 1 dan ruang chat proyek dibuat.');

            return ['id' => $orderId, 'seller_id' => (string) $service->id_student, 'title' => (string) $service->title, 'code' => $orderCode];
        });

        $sellerUserId = DB::table('students')->where('id_student', $result['seller_id'])->value('id_user');
        $this->notifyUser(
            $sellerUserId ? (int) $sellerUserId : null,
            'Negosiasi jasa baru',
            $buyer['name'].' mengajukan proyek "'.$result['title'].'" ('.$result['code'].'). Periksa nilai penawaran, ruang lingkup, deliverables, dan tenggat lalu ajukan penawaran balasan atau kunci kesepakatan.',
            'FREELANCE_NEGOTIATION_STARTED',
            $this->marketplaceOrderUrlForUser($sellerUserId ? (int) $sellerUserId : null, (int) $result['id'])
        );

        $this->orderFormOpen = false;
        $this->selectedServiceId = null;
        $this->activeTab = 'orders';
        $this->flashNotice('Pengajuan masuk ke negosiasi. Pembayaran belum tersedia sampai kedua pihak mengunci kesepakatan dan mahasiswa menyetujui proyek.');
    }


    public function sendNegotiationMessage(int $orderId): void
    {
        $actor = $this->marketplaceBuyer();
        $message = trim((string) ($this->chatDrafts[$orderId] ?? ''));
        if ($message === '') {
            $this->addError('chatDrafts.'.$orderId, 'Tulis pesan terlebih dahulu.');
            return;
        }
        if (mb_strlen($message) > 5000) {
            $this->addError('chatDrafts.'.$orderId, 'Pesan maksimal 5.000 karakter.');
            return;
        }

        abort_unless(Schema::hasTable('conversations') && Schema::hasTable('conversation_participants') && Schema::hasTable('messages'), 503,
            'Fitur chat belum tersedia pada database. Periksa tabel conversations, conversation_participants, dan messages.');

        $result = DB::transaction(function () use ($actor, $orderId, $message): array {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)->lockForUpdate()->first();
            abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 404);
            abort_unless(in_array(strtoupper((string) $order->status), ['NEGOTIATING', 'AGREEMENT_LOCKED'], true), 409,
                'Chat negosiasi sudah ditutup karena proyek telah masuk ke tahap berikutnya.');

            $conversationId = $this->ensureNegotiationConversation($order);
            abort_unless($conversationId, 503, 'Ruang chat proyek tidak dapat dibuat.');

            DB::table('messages')->insert([
                'id_conversation' => $conversationId,
                'id_user' => (int) $actor['user_id'],
                'message' => $message,
                'attachment_url' => null,
                'sent_at' => now(),
                'read_at' => null,
            ]);
            DB::table('conversations')->where('id_conversation', $conversationId)->update(['updated_at' => now()]);

            // A new chat message changes the negotiation record. Both parties must lock again
            // so the final snapshot includes the latest chat history.
            $negotiation = DB::table('student_freelance_marketplace_negotiations')->where('marketplace_order_id', $orderId)->first();
            if ($negotiation) {
                DB::table('student_freelance_marketplace_agreements')
                    ->where('negotiation_id', $negotiation->id_negotiation)
                    ->whereIn('status', ['WAITING_BOTH', 'LOCKED'])
                    ->update([
                        'buyer_locked_at' => null,
                        'seller_locked_at' => null,
                        'locked_at' => null,
                        'status' => 'WAITING_BOTH',
                        'updated_at' => now(),
                    ]);
                DB::table('student_freelance_marketplace_negotiations')
                    ->where('id_negotiation', $negotiation->id_negotiation)
                    ->update(['status' => 'OPEN', 'updated_at' => now()]);
            }
            if (strtoupper((string) $order->status) === 'AGREEMENT_LOCKED') {
                DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
                    'status' => 'NEGOTIATING', 'agreement_locked_at' => null, 'updated_at' => now(),
                ]);
            }

            $this->recordMarketplaceEvent($orderId, $actor, 'NEGOTIATION_CHAT_MESSAGE', 'Pesan negosiasi baru dikirim melalui ruang chat proyek.');
            $sellerUserId = (int) (DB::table('students')->where('id_student', (string) $order->seller_student_id)->value('id_user') ?? 0);
            $buyerUserId = $this->buyerUserIdForOrder($order);
            $recipientId = $this->isMarketplaceBuyer($actor, $order) ? $sellerUserId : $buyerUserId;

            return [
                'recipient_id' => $recipientId ?: null,
                'order_code' => (string) $order->order_code,
                'title' => (string) $order->service_title,
                'url' => $this->marketplaceOrderUrlForUser($recipientId ?: null, $orderId),
            ];
        });

        $this->chatDrafts[$orderId] = '';
        $this->resetValidation();
        if ($result['recipient_id']) {
            $this->notifyUser(
                (int) $result['recipient_id'],
                'Pesan negosiasi baru',
                'Ada pesan baru pada negosiasi '.$result['order_code'].' · '.$result['title'].'. Buka ruang negosiasi untuk membalas.',
                'FREELANCE_NEGOTIATION_MESSAGE',
                $result['url']
            );
        }
        $this->flashNotice('Pesan negosiasi berhasil dikirim. Jika ada perubahan pembicaraan setelah penguncian, kedua pihak perlu mengunci ulang kesepakatan.');
    }

    public function openNegotiationForm(int $orderId): void
    {
        $actor = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
        abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 404);
        abort_unless(in_array(strtoupper((string) $order->status), ['NEGOTIATING', 'AGREEMENT_LOCKED'], true), 409, 'Negosiasi sudah ditutup untuk pesanan ini.');

        $negotiation = DB::table('student_freelance_marketplace_negotiations')->where('marketplace_order_id', $orderId)->first();
        abort_unless($negotiation, 404, 'Ruang negosiasi tidak ditemukan.');
        $offer = DB::table('student_freelance_marketplace_offers')
            ->where('negotiation_id', $negotiation->id_negotiation)
            ->where('version', $negotiation->current_version)->first();
        abort_unless($offer, 404, 'Penawaran terbaru tidak ditemukan.');

        $this->negotiationOrderId = $orderId;
        $this->negotiationAmount = (string) (int) $offer->proposed_amount;
        $this->negotiationDeadline = (string) $offer->proposed_deadline;
        $this->negotiationScope = (string) $offer->scope_of_work;
        $this->negotiationDeliverables = implode("\n", (array) json_decode((string) $offer->deliverables, true));
        $this->negotiationNote = '';
        $this->negotiationFormOpen = true;
        $this->resetValidation();
    }

    public function submitNegotiationOffer(): void
    {
        $actor = $this->marketplaceBuyer();
        $validated = $this->validate([
            'negotiationOrderId' => ['required', 'integer'],
            'negotiationAmount' => ['required', 'integer', 'min:10000', 'max:999999999'],
            'negotiationDeadline' => ['required', 'date', 'after:today'],
            'negotiationScope' => ['required', 'string', 'min:20', 'max:10000'],
            'negotiationDeliverables' => ['nullable', 'string', 'max:5000'],
            'negotiationNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $newVersion = DB::transaction(function () use ($actor, $validated): int {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', (int) $validated['negotiationOrderId'])
                ->lockForUpdate()->first();
            abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 404);
            abort_unless(in_array(strtoupper((string) $order->status), ['NEGOTIATING', 'AGREEMENT_LOCKED'], true), 409, 'Pesanan tidak lagi berada pada tahap negosiasi.');

            $negotiation = DB::table('student_freelance_marketplace_negotiations')
                ->where('marketplace_order_id', $order->id_marketplace_order)->lockForUpdate()->first();
            abort_unless($negotiation, 404);
            $version = (int) $negotiation->current_version + 1;
            $deliverables = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['negotiationDeliverables'] ?? '')))
                ->map(fn ($item) => trim($item))->filter()->values()->all();
            $offerId = (int) DB::table('student_freelance_marketplace_offers')->insertGetId([
                'negotiation_id' => $negotiation->id_negotiation,
                'version' => $version,
                'sender_role' => $actor['type'],
                'sender_user_id' => (int) $actor['user_id'],
                'proposed_amount' => (int) $validated['negotiationAmount'],
                'proposed_deadline' => $validated['negotiationDeadline'],
                'scope_of_work' => trim($validated['negotiationScope']),
                'deliverables' => json_encode($deliverables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'offer_note' => filled($validated['negotiationNote']) ? trim($validated['negotiationNote']) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('student_freelance_marketplace_negotiations')->where('id_negotiation', $negotiation->id_negotiation)->update([
                'current_version' => $version, 'status' => 'OPEN', 'updated_at' => now(),
            ]);
            DB::table('student_freelance_marketplace_agreements')
                ->where('negotiation_id', $negotiation->id_negotiation)
                ->whereIn('status', ['WAITING_BOTH', 'LOCKED'])->update(['status' => 'SUPERSEDED', 'updated_at' => now()]);
            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->update([
                'status' => 'NEGOTIATING',
                'amount' => (int) $validated['negotiationAmount'],
                'deadline' => $validated['negotiationDeadline'],
                'agreement_locked_at' => null,
                'updated_at' => now(),
            ]);
            $this->recordMarketplaceEvent((int) $order->id_marketplace_order, $actor, 'NEGOTIATION_OFFER_SENT', 'Penawaran negosiasi versi '.$version.' dibuat (ID '.$offerId.').');
            return $version;
        });

        $this->negotiationFormOpen = false;
        $this->negotiationOrderId = null;
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', (int) $validated['negotiationOrderId'])->first();
        $this->notifyMarketplaceParties($order, 'Penawaran negosiasi diperbarui', 'Versi penawaran '.$newVersion.' untuk '.$order->order_code.' telah dibuat. Periksa dan kunci versi terbaru jika sudah sesuai.', 'FREELANCE_NEGOTIATION_OFFER');
        $this->flashNotice('Penawaran versi '.$newVersion.' tersimpan. Penguncian dari versi sebelumnya tidak berlaku lagi.');
    }

    public function lockAgreement(int $orderId): void
    {
        $actor = $this->marketplaceBuyer();
        $result = DB::transaction(function () use ($actor, $orderId): array {
            $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->lockForUpdate()->first();
            abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 404);
            abort_unless(in_array(strtoupper((string) $order->status), ['NEGOTIATING', 'AGREEMENT_LOCKED'], true), 409, 'Kesepakatan tidak dapat dikunci pada status ini.');

            $negotiation = DB::table('student_freelance_marketplace_negotiations')->where('marketplace_order_id', $orderId)->lockForUpdate()->first();
            abort_unless($negotiation, 404);
            $offer = DB::table('student_freelance_marketplace_offers')
                ->where('negotiation_id', $negotiation->id_negotiation)
                ->where('version', $negotiation->current_version)->first();
            abort_unless($offer, 404);

            $buyerUserId = $this->buyerUserIdForOrder($order);
            $sellerUserId = (int) DB::table('students')->where('id_student', (string) $order->seller_student_id)->value('id_user');
            abort_unless($buyerUserId && $sellerUserId, 409, 'Identitas kedua pihak belum lengkap.');
            $conversationId = $this->ensureNegotiationConversation($order);
            $chatHistory = $conversationId
                ? DB::table('messages as m')->join('users as u', 'u.id_user', '=', 'm.id_user')
                    ->where('m.id_conversation', $conversationId)
                    ->orderBy('m.sent_at')->orderBy('m.id_message')
                    ->get(['m.id_message', 'm.id_user', 'm.message', 'm.attachment_url', 'm.sent_at', 'u.full_name', 'u.role'])
                    ->map(fn ($message): array => [
                        'message_id' => (int) $message->id_message,
                        'sender_user_id' => (int) $message->id_user,
                        'sender_name' => (string) ($message->full_name ?: 'Pengguna POLAR'),
                        'sender_role' => (string) $message->role,
                        'message' => (string) $message->message,
                        'attachment_url' => $message->attachment_url,
                        'sent_at' => (string) $message->sent_at,
                    ])->all()
                : [];
            $snapshot = [
                'order_code' => $order->order_code,
                'service_title' => $order->service_title,
                'project_description' => (string) $order->brief,
                'brief' => $order->brief,
                'price' => (int) $offer->proposed_amount,
                'deadline' => (string) $offer->proposed_deadline,
                'scope_of_work' => (string) $offer->scope_of_work,
                'deliverables' => json_decode((string) $offer->deliverables, true) ?: [],
                'offer_version' => (int) $offer->version,
                'chat_history' => $chatHistory,
                'chat_message_count' => count($chatHistory),
                'locked_snapshot_at' => now()->toDateTimeString(),
            ];
            $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $agreement = DB::table('student_freelance_marketplace_agreements')
                ->where('negotiation_id', $negotiation->id_negotiation)
                ->where('offer_id', $offer->id_offer)->lockForUpdate()->first();
            if (! $agreement) {
                $agreementId = (int) DB::table('student_freelance_marketplace_agreements')->insertGetId([
                    'negotiation_id' => $negotiation->id_negotiation,
                    'offer_id' => $offer->id_offer,
                    'offer_version' => (int) $offer->version,
                    'buyer_user_id' => $buyerUserId,
                    'seller_user_id' => $sellerUserId,
                    'agreement_hash' => hash('sha256', $snapshotJson),
                    'agreement_snapshot' => $snapshotJson,
                    'status' => 'WAITING_BOTH',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $agreement = DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreementId)->first();
            } else {
                DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreement->id_agreement)->update([
                    'agreement_hash' => hash('sha256', $snapshotJson),
                    'agreement_snapshot' => $snapshotJson,
                    'status' => 'WAITING_BOTH',
                    'updated_at' => now(),
                ]);
                $agreement = DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreement->id_agreement)->first();
            }

            $isBuyer = $this->isMarketplaceBuyer($actor, $order);
            $updates = ['updated_at' => now()];
            if ($isBuyer) {
                abort_unless((int) $agreement->buyer_user_id === (int) $actor['user_id'], 403);
                $updates['buyer_locked_at'] = now();
            } else {
                abort_unless((int) $agreement->seller_user_id === (int) $actor['user_id'], 403);
                $updates['seller_locked_at'] = now();
            }
            DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreement->id_agreement)->update($updates);
            $agreement = DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreement->id_agreement)->first();
            $bothLocked = $agreement->buyer_locked_at !== null && $agreement->seller_locked_at !== null;

            if ($bothLocked) {
                DB::table('student_freelance_marketplace_agreements')->where('id_agreement', $agreement->id_agreement)->update([
                    'status' => 'LOCKED', 'locked_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('student_freelance_marketplace_negotiations')->where('id_negotiation', $negotiation->id_negotiation)->update([
                    'status' => 'LOCKED', 'updated_at' => now(),
                ]);
                DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
                    'status' => 'AGREEMENT_LOCKED',
                    'amount' => (int) $offer->proposed_amount,
                    'deadline' => $offer->proposed_deadline,
                    'agreement_locked_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->recordMarketplaceEvent($orderId, $actor, 'AGREEMENT_LOCKED', 'Kedua pihak mengunci kesepakatan versi '.$offer->version.'. Hash: '.hash('sha256', $snapshotJson));
            } else {
                $this->recordMarketplaceEvent($orderId, $actor, $isBuyer ? 'BUYER_LOCKED_AGREEMENT' : 'SELLER_LOCKED_AGREEMENT', 'Satu pihak mengunci penawaran versi '.$offer->version.'. Menunggu pihak lainnya.');
            }

            return ['both' => $bothLocked, 'seller_user_id' => $sellerUserId, 'buyer_user_id' => $buyerUserId, 'order_code' => (string) $order->order_code];
        });

        $this->notifyUser($result['seller_user_id'], 'Status kesepakatan diperbarui', $result['both'] ? 'Kedua pihak sudah mengunci kesepakatan '.$result['order_code'].'. Mahasiswa dapat menerima atau menolak pengajuan proyek.' : 'Satu pihak telah mengunci kesepakatan '.$result['order_code'].'. Menunggu konfirmasi pihak lainnya.', 'FREELANCE_AGREEMENT_STATUS', $this->marketplaceOrderUrlForUser((int) $result['seller_user_id'], $orderId));
        $this->notifyUser($result['buyer_user_id'], 'Status kesepakatan diperbarui', $result['both'] ? 'Kedua pihak sudah mengunci kesepakatan '.$result['order_code'].'. Menunggu keputusan mahasiswa sebelum pembayaran.' : 'Penguncian kesepakatan '.$result['order_code'].' tersimpan. Menunggu pihak lainnya.', 'FREELANCE_AGREEMENT_STATUS', $this->marketplaceOrderUrlForUser((int) $result['buyer_user_id'], $orderId));
        $this->flashNotice($result['both'] ? 'Kesepakatan berhasil dikunci oleh kedua pihak. Mahasiswa dapat menerima pengajuan.' : 'Penguncian tersimpan. Kesepakatan baru aktif setelah pihak lainnya mengunci versi yang sama.');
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
            abort_unless($order, 404, 'Pengajuan tidak ditemukan pada akun mahasiswa ini.');
            abort_unless(strtoupper((string) $order->status) === 'AGREEMENT_LOCKED', 409,
                'Tombol terima hanya tersedia setelah pemesan dan mahasiswa sama-sama mengunci kesepakatan.');

            // Acceptance is only allowed for the latest negotiated offer after both
            // parties have explicitly locked the same agreement version.
            $negotiation = DB::table('student_freelance_marketplace_negotiations')
                ->where('marketplace_order_id', $orderId)->lockForUpdate()->first();
            abort_unless($negotiation, 409, 'Kesepakatan negosiasi belum tersedia.');
            abort_unless(strtoupper((string) $negotiation->status) === 'LOCKED', 409, 'Negosiasi belum dikunci oleh kedua pihak.');

            $latestOffer = DB::table('student_freelance_marketplace_offers')
                ->where('negotiation_id', $negotiation->id_negotiation)
                ->where('version', (int) $negotiation->current_version)
                ->first();
            abort_unless($latestOffer, 409, 'Versi penawaran terbaru tidak ditemukan.');

            $buyerUserId = $this->buyerUserIdForOrder($order);
            $agreement = DB::table('student_freelance_marketplace_agreements')
                ->where('negotiation_id', $negotiation->id_negotiation)
                ->where('offer_id', $latestOffer->id_offer)
                ->where('offer_version', (int) $negotiation->current_version)
                ->where('status', 'LOCKED')
                ->whereNotNull('buyer_locked_at')
                ->whereNotNull('seller_locked_at')
                ->where('buyer_user_id', (int) $buyerUserId)
                ->where('seller_user_id', (int) $seller['user_id'])
                ->lockForUpdate()->first();
            abort_unless($agreement, 409, 'Kesepakatan belum dikunci oleh kedua pihak pada versi penawaran terbaru.');

            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
                'status' => 'WAITING_PAYMENT',
                'accepted_at' => now(),
                'declined_at' => null,
                'decline_reason' => null,
                'updated_at' => now(),
            ]);

            $paymentExists = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $orderId)->whereIn('status', ['PENDING', 'PAID', 'SUCCESS', 'SETTLEMENT'])->exists();
            if (! $paymentExists) {
                DB::table('student_freelance_marketplace_payments')->insert([
                    'marketplace_order_id' => $orderId,
                    'amount' => (float) $latestOffer->proposed_amount,
                    'payment_method' => 'MIDTRANS_SNAP',
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->recordMarketplaceEvent($orderId, $seller, 'ACCEPTED', 'Mahasiswa menerima pengajuan setelah kedua pihak mengunci versi kesepakatan yang sama. Tagihan Midtrans dibuat.');
            return $order;
        });

        $this->notifyMarketplaceBuyer($order, 'Pengajuan proyek diterima', 'Mahasiswa menerima pengajuan '.$order->order_code.'. Silakan bayar nominal kesepakatan melalui Midtrans sebelum pengerjaan dimulai.', 'FREELANCE_MARKETPLACE_ACCEPTED');
        $this->flashNotice('Pengajuan diterima. Tagihan Midtrans berdasarkan kesepakatan final sudah tersedia.');
    }


    public function rejectOrder(int $orderId): void
    {
        abort_unless($this->portalRole() === 'STUDENT', 403);
        $seller = $this->marketplaceBuyer();

        $order = DB::transaction(function () use ($orderId, $seller): object {
            $order = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)
                ->where('seller_student_id', (string) $seller['id'])
                ->lockForUpdate()->first();
            abort_unless($order, 404, 'Pengajuan tidak ditemukan pada akun mahasiswa ini.');
            abort_unless(in_array(strtoupper((string) $order->status), ['REQUESTED', 'NEGOTIATING', 'AGREEMENT_LOCKED'], true), 409,
                'Pengajuan hanya dapat ditolak sebelum mahasiswa menyetujuinya dan sebelum pembayaran dimulai.');

            // A pending/paid payment should never exist while an order is still in
            // pre-acceptance states. Guard against inconsistent or partially-written data.
            $hasActivePayment = DB::table('student_freelance_marketplace_payments')
                ->where('marketplace_order_id', $orderId)
                ->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                ->exists();
            abort_unless(! $hasActivePayment, 409, 'Pengajuan tidak dapat ditolak karena pembayaran sudah terverifikasi. Ajukan pemeriksaan melalui alur pembatalan.');

            $negotiation = DB::table('student_freelance_marketplace_negotiations')
                ->where('marketplace_order_id', $orderId)->lockForUpdate()->first();
            if ($negotiation) {
                DB::table('student_freelance_marketplace_negotiations')
                    ->where('id_negotiation', $negotiation->id_negotiation)
                    ->update(['status' => 'REJECTED', 'updated_at' => now()]);
                DB::table('student_freelance_marketplace_agreements')
                    ->where('negotiation_id', $negotiation->id_negotiation)
                    ->whereIn('status', ['WAITING_BOTH', 'LOCKED'])
                    ->update(['status' => 'REJECTED', 'updated_at' => now()]);
            }

            DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->update([
                'status' => 'DECLINED',
                'declined_at' => now(),
                'decline_reason' => 'Mahasiswa menolak pengajuan proyek sebelum persetujuan dan pembayaran.',
                'updated_at' => now(),
            ]);
            $this->recordMarketplaceEvent(
                $orderId,
                $seller,
                'DECLINED',
                strtoupper((string) $order->status) === 'AGREEMENT_LOCKED'
                    ? 'Mahasiswa menolak pengajuan setelah kesepakatan dikunci kedua pihak, sebelum persetujuan dan pembayaran.'
                    : 'Mahasiswa menolak pengajuan pada tahap awal negosiasi, sebelum kesepakatan dikunci dan pembayaran.'
            );

            return $order;
        });

        $this->notifyMarketplaceBuyer($order, 'Pengajuan proyek ditolak', 'Pengajuan '.$order->order_code.' ditolak oleh mahasiswa. Penolakan dilakukan sebelum pembayaran, sehingga tidak ada tagihan yang perlu dibayar.', 'FREELANCE_MARKETPLACE_DECLINED');
        $this->flashNotice('Pengajuan ditolak. Pemesan sudah menerima notifikasi dan tidak ada pembayaran yang dibuat.');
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

        DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->update([
            'status' => 'REVISION_REQUESTED',
            // Revisions are unlimited. Count them from delivery/event history;
            // do not increment the legacy TINYINT counter (which can overflow).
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
        abort_unless($payment && in_array(strtoupper((string) $payment->status), ['PAID', 'SUCCESS', 'SETTLEMENT'], true), 409, 'Pembayaran belum terverifikasi Midtrans.');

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
            $this->recordReputationEvent((string) $locked->seller_student_id, 'JOB_COMPLETED', 'MARKETPLACE_ORDER', (int) $locked->id_marketplace_order, 2, 'Proyek freelance selesai dan disetujui pemesan.');
        });

        $this->notifyMarketplaceSeller($order, 'Pembayaran proyek disetujui', 'Pemesan menyetujui hasil pesanan '.$order->order_code.'. Pembayaran Midtrans sudah terverifikasi dan proyek selesai. Dana masuk antrean pencairan internal POLAR; dana baru dinyatakan diterima setelah transfer ke rekening benar-benar dikonfirmasi admin.', 'FREELANCE_PAYMENT_RELEASE_READY');
        $this->flashNotice('Hasil disetujui. Pesanan selesai dan pencairan masuk antrean admin POLAR.');
    }

    public function openReviewForm(int $orderId): void
    {
        $buyer = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
        abort_unless($order && $this->isMarketplaceBuyer($buyer, $order), 403, 'Hanya pemesan yang dapat memberi ulasan.');
        abort_unless(strtoupper((string) $order->status) === 'COMPLETED', 409, 'Ulasan hanya tersedia setelah proyek selesai.');
        abort_unless(! DB::table('student_freelance_marketplace_reviews')->where('marketplace_order_id', $orderId)->exists(), 409, 'Ulasan untuk pesanan ini sudah dikirim.');

        $this->reviewOrderId = $orderId;
        $this->reviewRating = 5;
        $this->reviewComment = '';
        $this->reviewFormOpen = true;
        $this->resetValidation();
    }

    public function submitReview(): void
    {
        $buyer = $this->marketplaceBuyer();
        $data = $this->validate([
            'reviewOrderId' => ['required', 'integer'],
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['nullable', 'string', 'max:2000'],
        ]);

        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', (int) $data['reviewOrderId'])->first();
        abort_unless($order && $this->isMarketplaceBuyer($buyer, $order), 403);
        abort_unless(strtoupper((string) $order->status) === 'COMPLETED', 409);
        $paid = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $order->id_marketplace_order)->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])->exists();
        abort_unless($paid, 409, 'Ulasan hanya dapat dikirim untuk transaksi yang pembayarannya terverifikasi.');

        DB::table('student_freelance_marketplace_reviews')->insertOrIgnore([
            'marketplace_order_id' => $order->id_marketplace_order,
            'seller_student_id' => (string) $order->seller_student_id,
            'buyer_type' => (string) $order->buyer_type,
            'buyer_reference_id' => (string) ($buyer['id'] ?? ''),
            'reviewer_user_id' => (int) $buyer['user_id'],
            'rating' => (int) $data['reviewRating'],
            'comment' => filled($data['reviewComment']) ? trim($data['reviewComment']) : null,
            'is_visible' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->refreshStudentReputation((string) $order->seller_student_id);
        $this->recordMarketplaceEvent((int) $order->id_marketplace_order, $buyer, 'REVIEW_SUBMITTED', 'Pemesan mengirim ulasan terverifikasi dengan rating '.$data['reviewRating'].'/5.');
        $this->notifyMarketplaceSeller($order, 'Ulasan baru diterima', 'Pemesan memberi rating '.$data['reviewRating'].'/5 pada proyek '.$order->order_code.'. Reputasi publikmu telah diperbarui.', 'FREELANCE_REVIEW_RECEIVED');

        $this->reviewFormOpen = false;
        $this->reviewOrderId = null;
        $this->flashNotice('Ulasan berhasil disimpan dan masuk ke profil publik mahasiswa.');
    }

    public function openDisputeForm(int $orderId): void
    {
        $actor = $this->marketplaceBuyer();
        $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $orderId)->first();
        abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 403);
        abort_unless(in_array(strtoupper((string) $order->status), ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true), 409, 'Pengajuan pemeriksaan hanya tersedia saat proyek berjalan atau menunggu pemeriksaan.');
        $paid = DB::table('student_freelance_marketplace_payments')->where('marketplace_order_id', $orderId)->whereIn('status', ['PAID', 'SUCCESS', 'SETTLEMENT'])->exists();
        abort_unless($paid, 409, 'Pemeriksaan pembatalan hanya tersedia untuk proyek yang telah dibayar.');
        $openExists = DB::table('student_freelance_marketplace_disputes')->where('marketplace_order_id', $orderId)->whereIn('status', ['UNDER_REVIEW', 'APPEALED'])->exists();
        abort_unless(! $openExists, 409, 'Sudah ada pemeriksaan aktif untuk pesanan ini.');

        $this->disputeOrderId = $orderId;
        $this->disputeReason = $actor['type'] === 'STUDENT' && ! $this->isMarketplaceBuyer($actor, $order) ? 'CLIENT_CANCELLATION_ABUSE' : 'SCOPE_NOT_MATCHED';
        $this->disputeDetails = '';
        $this->disputeEvidenceFile = null;
        $this->disputeEvidenceUrl = '';
        $this->disputeFormOpen = true;
        $this->resetValidation();
    }

    public function submitDispute(): void
    {
        $actor = $this->marketplaceBuyer();
        $data = $this->validate([
            'disputeOrderId' => ['required', 'integer'],
            'disputeReason' => ['required', 'in:SCOPE_NOT_MATCHED,DEADLINE_MISSED,CLIENT_CANCELLATION_ABUSE,QUALITY_ISSUE,OTHER'],
            'disputeDetails' => ['required', 'string', 'min:30', 'max:6000'],
            'disputeEvidenceFile' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp,zip,txt', 'max:10240'],
            'disputeEvidenceUrl' => ['nullable', 'url', 'max:2048'],
        ], [
            'disputeDetails.min' => 'Jelaskan kronologi dan alasan sengketa minimal 30 karakter.',
            'disputeEvidenceFile.max' => 'Lampiran maksimal 10 MB.',
        ]);

        $storedPath = $this->disputeEvidenceFile?->store('freelance-marketplace-disputes', 'local');
        $originalName = $this->disputeEvidenceFile?->getClientOriginalName();
        try {
            $order = DB::transaction(function () use ($actor, $data, $storedPath, $originalName): object {
                $order = DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', (int) $data['disputeOrderId'])->lockForUpdate()->first();
                abort_unless($order && ($this->isMarketplaceBuyer($actor, $order) || (string) $order->seller_student_id === (string) ($actor['id'] ?? '')), 403);
                abort_unless(in_array(strtoupper((string) $order->status), ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED'], true), 409);
                $active = DB::table('student_freelance_marketplace_disputes')->where('marketplace_order_id', $order->id_marketplace_order)->whereIn('status', ['UNDER_REVIEW', 'APPEALED'])->exists();
                abort_unless(! $active, 409, 'Pemeriksaan aktif sudah dibuat.');

                $disputeId = (int) DB::table('student_freelance_marketplace_disputes')->insertGetId([
                    'marketplace_order_id' => $order->id_marketplace_order,
                    'filed_by_role' => $actor['type'],
                    'filed_by_reference_id' => (string) $actor['id'],
                    'filed_by_user_id' => (int) $actor['user_id'],
                    'reason_code' => $data['disputeReason'],
                    'order_status_before_dispute' => (string) $order->status,
                    'details' => trim($data['disputeDetails']),
                    'status' => 'UNDER_REVIEW',
                    'review_deadline_at' => now()->addHours(48),
                    'refund_status' => 'NOT_REQUESTED',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($storedPath || filled($data['disputeEvidenceUrl'])) {
                    DB::table('student_freelance_marketplace_dispute_evidence')->insert([
                        'dispute_id' => $disputeId,
                        'submitted_by_user_id' => (int) $actor['user_id'],
                        'description' => 'Bukti awal pengajuan pemeriksaan.',
                        'file_path' => $storedPath,
                        'file_name' => $originalName ? mb_substr($originalName, 0, 255) : null,
                        'external_url' => filled($data['disputeEvidenceUrl']) ? trim($data['disputeEvidenceUrl']) : null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('student_freelance_marketplace_orders')->where('id_marketplace_order', $order->id_marketplace_order)->update([
                    'status' => 'UNDER_REVIEW', 'under_review_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('student_freelance_marketplace_payouts')->where('marketplace_order_id', $order->id_marketplace_order)->update([
                    'holding_status' => 'DISPUTE_HOLD', 'payout_status' => 'DISPUTE_REVIEW', 'updated_at' => now(),
                ]);
                $this->recordMarketplaceEvent((int) $order->id_marketplace_order, $actor, 'DISPUTE_OPENED', 'Pemeriksaan pembatalan/sengketa dibuka. Batas pemeriksaan 48 jam.');
                return $order;
            });
        } catch (Throwable $exception) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        $this->notifyMarketplaceParties($order, 'Pemeriksaan proyek dibuka', 'Salah satu pihak mengajukan pemeriksaan untuk '.$order->order_code.'. Dana dicatat dalam status penahanan internal POLAR selama proses peninjauan maksimal 48 jam. Admin akan meninjau bukti kedua pihak.', 'FREELANCE_DISPUTE_OPENED');
        $disputeId = (int) DB::table('student_freelance_marketplace_disputes')
            ->where('marketplace_order_id', (int) $order->id_marketplace_order)
            ->orderByDesc('id_dispute')->value('id_dispute');
        $adminUrl = $disputeId > 0
            ? route('admin.freelance-disputes', ['dispute' => $disputeId], false)
            : route('admin.freelance-disputes', [], false);
        $this->notifyUser($this->adminNotificationUserId(), 'Pemeriksaan freelance perlu ditinjau', 'Sengketa untuk pesanan '.$order->order_code.' menunggu pemeriksaan. Tenggat pemeriksaan: 48 jam.', 'FREELANCE_DISPUTE_OPENED', $adminUrl);
        $this->disputeFormOpen = false;
        $this->disputeOrderId = null;
        $this->flashNotice('Pengajuan pemeriksaan berhasil dibuat. Status dana ditahan pada ledger internal POLAR dan menunggu admin.');
    }

    public function submitDisputeAppeal(int $disputeId): void
    {
        $actor = $this->marketplaceBuyer();
        $validated = $this->validate(['disputeAppealNote' => ['required', 'string', 'min:30', 'max:4000']], [
            'disputeAppealNote.min' => 'Penjelasan banding minimal 30 karakter.',
        ]);
        $dispute = DB::table('student_freelance_marketplace_disputes as d')
            ->join('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'd.marketplace_order_id')
            ->where('d.id_dispute', $disputeId)->first(['d.*', 'o.buyer_type', 'o.buyer_student_id', 'o.buyer_company_id', 'o.buyer_client_id', 'o.seller_student_id']);
        abort_unless($dispute, 404);
        $order = (object) [
            'buyer_type' => $dispute->buyer_type, 'buyer_student_id' => $dispute->buyer_student_id,
            'buyer_company_id' => $dispute->buyer_company_id, 'buyer_client_id' => $dispute->buyer_client_id,
            'seller_student_id' => $dispute->seller_student_id,
        ];
        $isParticipant = $this->isMarketplaceBuyer($actor, $order) || (string) $dispute->seller_student_id === (string) $actor['id'];
        abort_unless($isParticipant, 403);
        abort_unless((int) $dispute->filed_by_user_id !== (int) $actor['user_id'], 403, 'Banding hanya dapat diajukan oleh pihak yang tidak membuka pemeriksaan.');
        abort_unless(in_array(strtoupper((string) $dispute->status), ['UNDER_REVIEW'], true), 409, 'Pemeriksaan sudah diputus atau banding sudah diajukan.');

        DB::table('student_freelance_marketplace_disputes')->where('id_dispute', $disputeId)->update([
            'status' => 'APPEALED', 'appealed_by_user_id' => (int) $actor['user_id'],
            'appeal_note' => trim($validated['disputeAppealNote']), 'appealed_at' => now(), 'updated_at' => now(),
        ]);
        $this->recordMarketplaceEvent((int) $dispute->marketplace_order_id, $actor, 'DISPUTE_APPEALED', 'Pihak lainnya mengajukan banding atas pemeriksaan.');
        $this->notifyUser(
            $this->adminNotificationUserId(),
            'Banding sengketa freelance',
            'Terdapat banding baru untuk pemeriksaan #'.$disputeId.'. Silakan tinjau di menu Moderasi Freelance.',
            'FREELANCE_DISPUTE_APPEALED',
            route('admin.freelance-disputes', ['dispute' => $disputeId], false)
        );
        $this->disputeAppealNote = '';
        $this->flashNotice('Banding berhasil dikirim kepada Admin POLAR.');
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
            ->get(['fs.id_service', 'fs.id_student', 'fs.title', 'fs.category', 'fs.description', 's.name as student_name', 's.profile_photo', 'u.full_name'])
            ->map(function ($row) use ($buyer): array {
                $data = (array) $row;
                $data['is_owner'] = $buyer['type'] === 'STUDENT' && (string) $buyer['id'] === (string) $row->id_student;
                $data['reputation_score'] = (float) (DB::table('student_freelance_reputations')->where('id_student', (string) $row->id_student)->value('reputation_score') ?? 60);
                $data['completed_jobs'] = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', (string) $row->id_student)->where('status', 'COMPLETED')->count();
                $data['active_jobs'] = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', (string) $row->id_student)->whereIn('status', ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'UNDER_REVIEW'])->count();
                $data['average_rating'] = (float) (DB::table('student_freelance_marketplace_reviews')->where('seller_student_id', (string) $row->id_student)->where('is_visible', 1)->avg('rating') ?? 0);
                $data['review_count'] = (int) DB::table('student_freelance_marketplace_reviews')->where('seller_student_id', (string) $row->id_student)->where('is_visible', 1)->count();
                $photo = trim((string) ($row->profile_photo ?? ''));
                $data['profile_photo_url'] = StudentProfilePhoto::url($photo, $row->id_student);
                $data['portfolio_count'] = Schema::hasTable('student_portfolios') ? (int) DB::table('student_portfolios')->where('id_student', (string) $row->id_student)->where('publication_status', 'PUBLISHED')->count() : 0;
                return $data;
            })->all();
    }

    protected function myServices(): array
    {
        if ($this->portalRole() !== 'STUDENT') return [];
        $buyer = $this->marketplaceBuyer();
        return DB::table('student_freelance_services')->where('id_student', (string) $buyer['id'])
            ->orderByDesc('created_at')->get()->map(function ($row): array {
                $data = (array) $row;
                unset($data['price']); // Never expose legacy service pricing to marketplace views.
                $studentId = (string) $row->id_student;
                $data['reputation_score'] = (float) (DB::table('student_freelance_reputations')->where('id_student', $studentId)->value('reputation_score') ?? 60);
                $data['completed_jobs'] = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count();
                $data['active_jobs'] = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->whereIn('status', ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'UNDER_REVIEW'])->count();
                $reviews = DB::table('student_freelance_marketplace_reviews')->where('seller_student_id', $studentId)->where('is_visible', 1);
                $data['average_rating'] = (float) ((clone $reviews)->avg('rating') ?? 0);
                $data['review_count'] = (int) (clone $reviews)->count();
                $data['portfolio_count'] = Schema::hasTable('student_portfolios') ? (int) DB::table('student_portfolios')->where('id_student', $studentId)->where('publication_status', 'PUBLISHED')->count() : 0;
                return $data;
            })->all();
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
                'seller.id_user as seller_user_id',
                'buyer_student.name as buyer_student_name',
                'buyer_student_user.full_name as buyer_student_full_name',
                'buyer_student_user.id_user as buyer_student_user_id',
                'buyer_company.company_name as buyer_company_name',
                'buyer_company.id_user as buyer_company_user_id',
                'buyer_client.client_name as buyer_client_name',
                'buyer_client_user.full_name as buyer_client_full_name',
                'buyer_client.id_user as buyer_client_user_id',
            ]);
        $query->addSelect([
            'payment_status' => DB::table('student_freelance_marketplace_payments as payment_status_row')
                ->select('payment_status_row.status')
                ->whereColumn('payment_status_row.marketplace_order_id', 'o.id_marketplace_order')
                ->orderByDesc('payment_status_row.id_marketplace_payment')
                ->limit(1),
        ]);
        if (Schema::hasTable('student_freelance_marketplace_negotiations')) {
            $query->addSelect([
                'negotiation_id' => DB::table('student_freelance_marketplace_negotiations as ng')->select('ng.id_negotiation')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
                'negotiation_status' => DB::table('student_freelance_marketplace_negotiations as ng')->select('ng.status')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
                'latest_offer_version' => DB::table('student_freelance_marketplace_negotiations as ng')->join('student_freelance_marketplace_offers as ofr', function ($join): void { $join->on('ofr.negotiation_id', '=', 'ng.id_negotiation')->on('ofr.version', '=', 'ng.current_version'); })->select('ofr.version')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
                'latest_offer_amount' => DB::table('student_freelance_marketplace_negotiations as ng')->join('student_freelance_marketplace_offers as ofr', function ($join): void { $join->on('ofr.negotiation_id', '=', 'ng.id_negotiation')->on('ofr.version', '=', 'ng.current_version'); })->select('ofr.proposed_amount')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
                'agreement_status' => DB::table('student_freelance_marketplace_agreements as ag')->join('student_freelance_marketplace_negotiations as ng', 'ng.id_negotiation', '=', 'ag.negotiation_id')->select('ag.status')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('ag.id_agreement')->limit(1),
                'buyer_locked_at' => DB::table('student_freelance_marketplace_agreements as ag')->join('student_freelance_marketplace_negotiations as ng', 'ng.id_negotiation', '=', 'ag.negotiation_id')->select('ag.buyer_locked_at')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('ag.id_agreement')->limit(1),
                'seller_locked_at' => DB::table('student_freelance_marketplace_agreements as ag')->join('student_freelance_marketplace_negotiations as ng', 'ng.id_negotiation', '=', 'ag.negotiation_id')->select('ag.seller_locked_at')->whereColumn('ng.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('ag.id_agreement')->limit(1),
                'latest_dispute_id' => DB::table('student_freelance_marketplace_disputes as dp')->select('dp.id_dispute')->whereColumn('dp.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('dp.id_dispute')->limit(1),
                'latest_dispute_status' => DB::table('student_freelance_marketplace_disputes as dp')->select('dp.status')->whereColumn('dp.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('dp.id_dispute')->limit(1),
                'latest_dispute_filed_by_user_id' => DB::table('student_freelance_marketplace_disputes as dp')->select('dp.filed_by_user_id')->whereColumn('dp.marketplace_order_id', 'o.id_marketplace_order')->orderByDesc('dp.id_dispute')->limit(1),
                'existing_review_id' => DB::table('student_freelance_marketplace_reviews as rv')->select('rv.id_review')->whereColumn('rv.marketplace_order_id', 'o.id_marketplace_order')->limit(1),
            ]);
        }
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
            $data['can_appeal'] = ! empty($row->latest_dispute_filed_by_user_id)
                && (int) $row->latest_dispute_filed_by_user_id !== (int) ($buyer['user_id'] ?? 0);
            $data['counterparty_name'] = $isBuyer
                ? (string) ($row->seller_name ?: $row->seller_full_name ?: 'Mahasiswa')
                : (string) ($row->buyer_company_name ?: $row->buyer_client_name ?: $row->buyer_client_full_name ?: $row->buyer_student_name ?: $row->buyer_student_full_name ?: 'Pemesan POLAR');
            $orderBuyerRole = strtoupper((string) ($row->buyer_type ?? 'CLIENT'));
            $counterpartyUserId = $isBuyer
                ? (int) ($row->seller_user_id ?? 0)
                : (int) match ($orderBuyerRole) {
                    'STUDENT' => $row->buyer_student_user_id ?? 0,
                    'COMPANY' => $row->buyer_company_user_id ?? 0,
                    default => $row->buyer_client_user_id ?? 0,
                };
            $counterpartyRole = $isBuyer ? 'STUDENT' : (in_array($orderBuyerRole, ['STUDENT', 'COMPANY', 'CLIENT'], true) ? $orderBuyerRole : 'CLIENT');
            $counterpartyParts = collect(preg_split('/\s+/', trim($data['counterparty_name'])) ?: [])
                ->filter()->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
            $data['counterparty_initials'] = $counterpartyParts ?: 'PL';
            $data['counterparty_profile_photo_url'] = $counterpartyUserId > 0
                ? StakeholderAvatar::urlForUser($counterpartyUserId, $counterpartyRole)
                : null;
            $data['counterparty_profile_url'] = $counterpartyUserId > 0
                ? StakeholderAvatar::profileUrlForUser($counterpartyUserId, $counterpartyRole)
                : null;
            $conversationId = Schema::hasTable('conversations')
                ? DB::table('conversations')->where('context_type', 'FREELANCE_MARKETPLACE')->where('context_id', (int) $row->id_marketplace_order)->value('id_conversation')
                : null;
            $data['chat_messages'] = $conversationId && Schema::hasTable('messages')
                ? DB::table('messages as m')->join('users as u', 'u.id_user', '=', 'm.id_user')
                    ->where('m.id_conversation', (int) $conversationId)
                    ->orderBy('m.sent_at')->orderBy('m.id_message')
                    ->limit(150)
                    ->get(['m.id_message', 'm.id_user', 'm.message', 'm.attachment_url', 'm.sent_at', 'u.full_name', 'u.role'])
                    ->map(function ($message) use ($buyer): array {
                        $senderRole = (string) $message->role;
                        $senderUserId = (int) $message->id_user;
                        $senderName = (string) ($message->full_name ?: 'Pengguna POLAR');
                        $initials = collect(preg_split('/\s+/', trim($senderName)) ?: [])
                            ->filter()->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('') ?: 'PL';

                        return [
                            'id' => (int) $message->id_message,
                            'sender_user_id' => $senderUserId,
                            'sender_name' => $senderName,
                            'sender_role' => $senderRole,
                            'initials' => $initials,
                            'profile_photo_url' => StakeholderAvatar::urlForUser($senderUserId, $senderRole),
                            'profile_url' => StakeholderAvatar::profileUrlForUser($senderUserId, $senderRole),
                            'message' => (string) $message->message,
                            'attachment_url' => $message->attachment_url,
                            'sent_at' => (string) $message->sent_at,
                            'is_mine' => $senderUserId === (int) $buyer['user_id'],
                        ];
                    })->all()
                : [];
            $snapshotRow = Schema::hasTable('student_freelance_marketplace_agreements')
                ? DB::table('student_freelance_marketplace_agreements as ag')
                    ->join('student_freelance_marketplace_negotiations as ng', 'ng.id_negotiation', '=', 'ag.negotiation_id')
                    ->where('ng.marketplace_order_id', (int) $row->id_marketplace_order)
                    ->orderByDesc('ag.id_agreement')->first(['ag.agreement_snapshot', 'ag.status as snapshot_status'])
                : null;
            $data['agreement_snapshot'] = $snapshotRow ? (json_decode((string) $snapshotRow->agreement_snapshot, true) ?: []) : [];
            if (! empty($data['agreement_snapshot']['chat_history']) && is_array($data['agreement_snapshot']['chat_history'])) {
                $data['agreement_snapshot']['chat_history'] = array_map(function (array $lockedMessage): array {
                    $senderUserId = (int) ($lockedMessage['sender_user_id'] ?? 0);
                    $senderRole = (string) ($lockedMessage['sender_role'] ?? '');
                    $senderName = (string) ($lockedMessage['sender_name'] ?? 'Pengguna POLAR');
                    $lockedMessage['initials'] = collect(preg_split('/\s+/', trim($senderName)) ?: [])
                        ->filter()->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('') ?: 'PL';
                    $lockedMessage['profile_photo_url'] = $senderUserId > 0
                        ? StakeholderAvatar::urlForUser($senderUserId, $senderRole)
                        : null;
                    $lockedMessage['profile_url'] = $senderUserId > 0
                        ? StakeholderAvatar::profileUrlForUser($senderUserId, $senderRole)
                        : null;
                    return $lockedMessage;
                }, $data['agreement_snapshot']['chat_history']);
            }
            $data['highlighted'] = (int) $this->highlightOrderId === (int) $row->id_marketplace_order;
            return $data;
        })->all();
    }

    private function buyerUserIdForOrder(object $order): ?int
    {
        $userId = match (strtoupper((string) $order->buyer_type)) {
            'STUDENT' => DB::table('students')->where('id_student', (string) $order->buyer_student_id)->value('id_user'),
            'COMPANY' => DB::table('companies')->where('id_company', (int) $order->buyer_company_id)->value('id_user'),
            'CLIENT' => DB::table('clients')->where('id_client', (int) ($order->buyer_client_id ?? 0))->value('id_user'),
            default => null,
        };
        return $userId ? (int) $userId : null;
    }

    private function refreshStudentReputation(string $studentId): void
    {
        $completed = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count();
        $total = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->whereNotIn('status', ['DECLINED'])->count();
        $active = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->whereIn('status', ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'UNDER_REVIEW'])->count();
        $cancelled = (int) DB::table('student_freelance_marketplace_orders')->where('seller_student_id', $studentId)->where('status', 'CANCELLED')->count();
        $reviews = DB::table('student_freelance_marketplace_reviews')->where('seller_student_id', $studentId)->where('is_visible', 1);
        $reviewCount = (int) (clone $reviews)->count();
        $averageRating = (float) ((clone $reviews)->avg('rating') ?? 0);
        $penalty = abs((int) DB::table('student_freelance_reputation_events')->where('id_student', $studentId)->where('event_type', 'DISPUTE_UPHELD')->sum('score_delta'));
        // Transparent 0-100 index: base 60, +2 per completed order (max +20),
        // rating adjustment around 3/5 at 10 points per star, and -10 for each upheld dispute.
        $score = 60 + min(20, $completed * 2) + ($reviewCount > 0 ? (($averageRating - 3) * 10) : 0) - $penalty;
        $score = max(0, min(100, round($score, 2)));

        DB::table('student_freelance_reputations')->updateOrInsert(
            ['id_student' => $studentId],
            [
                'reputation_score' => $score,
                'average_rating' => round($averageRating, 2),
                'review_count' => $reviewCount,
                'jobs_total' => $total,
                'jobs_completed' => $completed,
                'jobs_active' => $active,
                'jobs_cancelled' => $cancelled,
                'calculated_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function recordReputationEvent(string $studentId, string $eventType, string $sourceType, int $sourceId, int $scoreDelta, string $description): void
    {
        DB::table('student_freelance_reputation_events')->insertOrIgnore([
            'id_student' => $studentId,
            'event_type' => $eventType,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'score_delta' => $scoreDelta,
            'description' => mb_substr($description, 0, 255),
            'created_at' => now(),
        ]);
        $this->refreshStudentReputation($studentId);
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
        $this->notifyUser($userId ? (int) $userId : null, $title, $message, $type, $this->marketplaceOrderUrlForUser($userId ? (int) $userId : null, (int) $order->id_marketplace_order));
    }

    private function notifyMarketplaceSeller(object $order, string $title, string $message, string $type): void
    {
        $userId = DB::table('students')->where('id_student', $order->seller_student_id)->value('id_user');
        $this->notifyUser($userId ? (int) $userId : null, $title, $message, $type, $this->marketplaceOrderUrlForUser($userId ? (int) $userId : null, (int) $order->id_marketplace_order));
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

    private function adminNotificationUserId(): ?int
    {
        if (! Schema::hasTable('users')) return null;
        return DB::table('users')->where('role', 'ADMIN')->orderBy('id_user')->value('id_user') ?: null;
    }

    private function notifyMarketplaceParties(object $order, string $title, string $message, string $type): void
    {
        $sellerUserId = DB::table('students')->where('id_student', $order->seller_student_id)->value('id_user');
        if ($sellerUserId) $this->notifyUser((int) $sellerUserId, $title, $message, $type, $this->marketplaceOrderUrlForUser((int) $sellerUserId, (int) $order->id_marketplace_order));

        $buyerUserId = null;
        if ($order->buyer_type === 'STUDENT' && $order->buyer_student_id) {
            $buyerUserId = DB::table('students')->where('id_student', $order->buyer_student_id)->value('id_user');
        } elseif ($order->buyer_type === 'COMPANY' && $order->buyer_company_id) {
            $buyerUserId = DB::table('companies')->where('id_company', $order->buyer_company_id)->value('id_user');
        } elseif ($order->buyer_type === 'CLIENT' && ($order->buyer_client_id ?? null)) {
            $buyerUserId = DB::table('clients')->where('id_client', $order->buyer_client_id)->value('id_user');
        }
        if ($buyerUserId) $this->notifyUser((int) $buyerUserId, $title, $message, $type, $this->marketplaceOrderUrlForUser((int) $buyerUserId, (int) $order->id_marketplace_order));
    }

    private function marketplaceOrderUrlForUser(?int $userId, int $orderId): ?string
    {
        if (! $userId || $orderId < 1) return null;
        $role = strtoupper((string) DB::table('users')->where('id_user', $userId)->value('role'));
        $parameters = ['tab' => 'orders', 'order' => $orderId];
        $url = match ($role) {
            'STUDENT' => route('student.freelance', $parameters, false),
            'CLIENT' => route('client.freelance', $parameters, false),
            'COMPANY' => route('company.freelance', $parameters, false),
            default => null,
        };

        return $url ? $url.'#freelance-order-'.$orderId : null;
    }

    private function ensureNegotiationConversation(object $order): ?int
    {
        if (! Schema::hasTable('conversations') || ! Schema::hasTable('conversation_participants') || ! Schema::hasTable('messages')) {
            return null;
        }

        $orderId = (int) $order->id_marketplace_order;
        $conversation = DB::table('conversations')
            ->where('context_type', 'FREELANCE_MARKETPLACE')
            ->where('context_id', $orderId)
            ->first();

        if (! $conversation) {
            $context = [
                'created_at' => now(),
                'updated_at' => now(),
                'context_type' => 'FREELANCE_MARKETPLACE',
                'context_id' => $orderId,
                'context_label' => mb_substr('Negosiasi Freelance · '.(string) $order->service_title.' · '.(string) $order->order_code, 0, 180),
            ];
            $conversationId = (int) DB::table('conversations')->insertGetId($context);
        } else {
            $conversationId = (int) $conversation->id_conversation;
        }

        $buyerUserId = $this->buyerUserIdForOrder($order);
        $sellerUserId = (int) (DB::table('students')->where('id_student', (string) $order->seller_student_id)->value('id_user') ?? 0);
        foreach ([[$buyerUserId, strtoupper((string) $order->buyer_type)], [$sellerUserId, 'STUDENT']] as [$participantUserId, $role]) {
            $participantUserId = (int) ($participantUserId ?? 0);
            if ($participantUserId < 1) continue;
            $user = DB::table('users')->where('id_user', $participantUserId)->first(['full_name', 'role']);
            $displayName = (string) ($user->full_name ?? 'Pengguna POLAR');
            $organization = match ($role) {
                'STUDENT' => 'Mahasiswa POLAR',
                'COMPANY' => (string) (DB::table('companies')->where('id_user', $participantUserId)->value('company_name') ?? 'Perusahaan POLAR'),
                'CLIENT' => (string) (DB::table('clients')->where('id_user', $participantUserId)->value('client_name') ?? 'Klien POLAR'),
                default => 'Pengguna POLAR',
            };
            if ($role === 'STUDENT') {
                $studentName = DB::table('students')->where('id_user', $participantUserId)->value('name');
                if ($studentName) $displayName = (string) $studentName;
            }
            $avatar = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)
                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
            DB::table('conversation_participants')->updateOrInsert(
                ['id_conversation' => $conversationId, 'id_user' => $participantUserId],
                [
                    'participant_type' => $role,
                    'display_name' => mb_substr($displayName, 0, 150),
                    'organization_name' => mb_substr($organization, 0, 150),
                    'avatar_label' => mb_substr($avatar, 0, 8),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        return $conversationId;
    }

    private function notifyUser(?int $userId, string $title, string $message, string $type, ?string $actionUrl = null): void
    {
        if (! $userId || ! Schema::hasTable('notifications')) return;
        $values = [
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_url' => $actionUrl,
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
            && Schema::hasTable('student_freelance_marketplace_negotiations')
            && Schema::hasTable('student_freelance_marketplace_offers')
            && Schema::hasTable('student_freelance_marketplace_agreements')
            && Schema::hasTable('student_freelance_marketplace_reviews')
            && Schema::hasTable('student_freelance_reputations')
            && Schema::hasTable('student_freelance_marketplace_disputes')
            && ($buyer['type'] !== 'CLIENT' || Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id'));

        $services = $tablesReady ? $this->services() : [];
        $myServices = $tablesReady ? $this->myServices() : [];
        $orders = $tablesReady ? $this->orders() : [];
        $categories = $tablesReady ? $this->categories() : [];
        $companyFreelanceOffers = [];
        if ($buyer['type'] === 'STUDENT' && Schema::hasTable('company_freelance_offers')) {
            $companyFreelanceOffers = $this->companyFreelanceOfferQuery($buyer)
                ->orderByDesc('fo.created_at')
                ->limit(100)
                ->get(['fo.id_freelance_offer', 'fo.offer_code', 'fo.project_title', 'fo.project_type', 'fo.project_summary', 'fo.scope_of_work', 'fo.deliverables', 'fo.technology_stack', 'fo.start_date', 'fo.target_end_date', 'fo.budget_amount', 'fo.status', 'fo.terms_snapshot', 'fo.created_at', 'c.company_name'])
                ->map(function ($offer): array {
                    return [
                        'id' => (int) $offer->id_freelance_offer,
                        'code' => (string) $offer->offer_code,
                        'title' => (string) $offer->project_title,
                        'type' => (string) $offer->project_type,
                        'company' => (string) $offer->company_name,
                        'summary' => (string) $offer->project_summary,
                        'scope' => (string) $offer->scope_of_work,
                        'deliverables' => json_decode((string) $offer->deliverables, true) ?: [],
                        'stack' => json_decode((string) $offer->technology_stack, true) ?: [],
                        'start_date' => $offer->start_date,
                        'end_date' => $offer->target_end_date,
                        'budget' => (float) $offer->budget_amount,
                        'status' => strtoupper((string) $offer->status),
                    ];
                })->all();
        }

        if ($buyer['type'] === 'STUDENT') {
            $layout = 'layouts.student';
            $layoutData = ['activeMenu' => 'freelance', 'pageTitle' => 'Freelance'];
        } elseif ($buyer['type'] === 'COMPANY') {
            $layout = 'layouts.company';
            $layoutData = [
                'activeMenu' => 'freelance',
                'pageTitle' => 'Freelance',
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
                'pageTitle' => 'Freelance',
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

        return view('livewire.freelance.marketplace', compact('buyer', 'tablesReady', 'services', 'myServices', 'orders', 'categories', 'companyFreelanceOffers'))
            ->layout($layout, $layoutData);
    }
}
