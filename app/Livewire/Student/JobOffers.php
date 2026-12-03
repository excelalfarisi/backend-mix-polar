<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class JobOffers extends Component
{
    public string $filter = 'PENDING';
    public string $search = '';
    public string $notice = '';
    private ?string $studentId = null;
    private ?int $userId = null;

    public function mount(): void
    {
        $this->resolveStudent();
    }

    private function resolveStudent(): void
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403, 'Halaman ini hanya untuk akun mahasiswa.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))->where('role', 'STUDENT')->value('id_user');
        }
        abort_unless($userId, 403, 'Silakan masuk menggunakan akun mahasiswa.');
        $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
        abort_unless($studentId !== null, 403, 'Profil mahasiswa belum terdaftar.');
        $this->userId = $userId;
        $this->studentId = (string) $studentId;
    }

    private function ensureStudent(): void
    {
        if (! $this->userId || $this->studentId === null) {
            $this->resolveStudent();
        }
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['ALL', 'PENDING', 'ACCEPTED', 'REJECTED'], true), 422);
        $this->filter = $filter;
    }

    private function offerQuery()
    {
        $this->ensureStudent();
        return DB::table('company_job_offers as o')
            ->join('companies as c', 'c.id_company', '=', 'o.id_company')
            ->leftJoin('jobs as j', 'j.id_job', '=', 'o.id_job')
            ->where('o.id_student', $this->studentId);
    }

    private function freelanceOfferQuery()
    {
        $this->ensureStudent();
        return DB::table('company_freelance_offers as fo')
            ->join('companies as c', 'c.id_company', '=', 'fo.id_company')
            ->where('fo.id_student', $this->studentId);
    }

    private function notifyCompany(object $offer, string $title, string $message, string $type = 'JOB_OFFER_RESPONSE'): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }
        $companyUserId = DB::table('companies')->where('id_company', $offer->id_company)->value('id_user');
        if (! $companyUserId) {
            return;
        }
        $columns = Schema::getColumnListing('notifications');
        $row = ['id_user' => (int) $companyUserId, 'title' => $title, 'message' => $message, 'type' => $type, 'is_read' => 0];
        if (in_array('created_at', $columns, true)) {
            $row['created_at'] = now();
        }
        if (in_array('updated_at', $columns, true)) {
            $row['updated_at'] = now();
        }
        DB::table('notifications')->insert(array_intersect_key($row, array_flip($columns)));
    }

    private function addApplicationHistory(int $applicationId, string $status, string $note): void
    {
        if (! Schema::hasTable('application_status_histories')) {
            return;
        }
        $columns = Schema::getColumnListing('application_status_histories');
        $row = ['id_application' => $applicationId, 'status' => $status, 'note' => $note];
        if (in_array('changed_at', $columns, true)) {
            $row['changed_at'] = now();
        }
        if (in_array('created_at', $columns, true)) {
            $row['created_at'] = now();
        }
        if (in_array('updated_at', $columns, true)) {
            $row['updated_at'] = now();
        }
        DB::table('application_status_histories')->insert(array_intersect_key($row, array_flip($columns)));
    }

    public function accept(int $offerId): void
    {
        $this->ensureStudent();
        abort_unless(Schema::hasTable('company_job_offers'), 503);
        $offer = $this->offerQuery()->where('o.id_company_job_offer', $offerId)->first([
            'o.*', 'c.company_name', 'j.title as job_title',
        ]);
        abort_unless($offer, 404);
        abort_unless($offer->status === 'SENT', 422, 'Penawaran ini sudah diproses.');

        DB::transaction(function () use ($offer, $offerId): void {
            DB::table('company_job_offers')->where('id_company_job_offer', $offerId)->where('id_student', $this->studentId)->update([
                'status' => 'ACCEPTED', 'responded_at' => now(), 'response_note' => 'Disetujui mahasiswa melalui akun POLAR.', 'updated_at' => now(),
            ]);

            if (Schema::hasTable('job_applications') && $offer->id_job) {
                $existing = DB::table('job_applications')->where('id_job', $offer->id_job)->where('id_student', $this->studentId)->first();
                if ($existing) {
                    DB::table('job_applications')->where('id_application', $existing->id_application)->update(['status' => 'ACCEPTED']);
                    $this->addApplicationHistory((int) $existing->id_application, 'ACCEPTED', 'Mahasiswa menerima penawaran kerja '.$offer->offer_code.'.');
                } else {
                    $student = DB::table('students')->where('id_student', $this->studentId)->first();
                    $cvUrl = $student->cv_url ?? null;
                    if (! $cvUrl && Schema::hasTable('student_documents')) {
                        $cvUrl = DB::table('student_documents')->where('id_student', $this->studentId)->where('document_type', 'CV')->whereIn('verification_status', ['PENDING', 'VERIFIED', 'APPROVED', 'DEMO'])->value('file_url');
                    }
                    $portfolioUrl = null;
                    if (Schema::hasTable('student_portfolios')) {
                        $portfolioId = DB::table('student_portfolios')->where('id_student', $this->studentId)->where('publication_status', 'PUBLISHED')->orderByDesc('updated_at')->value('id_portfolio');
                        if ($portfolioId) {
                            $portfolioUrl = route('student.portfolio.public', ['portfolio' => $portfolioId]);
                        }
                    }
                    $columns = Schema::getColumnListing('job_applications');
                    $application = ['id_job' => $offer->id_job, 'id_student' => $this->studentId, 'cv_url' => $cvUrl, 'portfolio_url' => $portfolioUrl, 'cover_letter' => 'Mahasiswa menerima penawaran kerja '.$offer->offer_code.' dari '.$offer->company_name.'.', 'status' => 'ACCEPTED', 'applied_at' => now()];
                    $applicationId = (int) DB::table('job_applications')->insertGetId(array_intersect_key($application, array_flip($columns)));
                    $this->addApplicationHistory($applicationId, 'ACCEPTED', 'Lamaran dibuat otomatis setelah mahasiswa menyetujui penawaran kerja '.$offer->offer_code.'.');
                }
            }

            $this->notifyCompany($offer, 'Kandidat menerima penawaran kerja', ($offer->position_title ?: $offer->job_title).' telah disetujui oleh mahasiswa.');
        });
        $this->notice = 'Penawaran kerja berhasil disetujui. Perusahaan telah menerima pemberitahuan.';
    }

    public function reject(int $offerId): void
    {
        $this->ensureStudent();
        $offer = $this->offerQuery()->where('o.id_company_job_offer', $offerId)->first(['o.*', 'c.company_name']);
        abort_unless($offer, 404);
        abort_unless($offer->status === 'SENT', 422, 'Penawaran ini sudah diproses.');
        DB::transaction(function () use ($offer, $offerId): void {
            DB::table('company_job_offers')->where('id_company_job_offer', $offerId)->where('id_student', $this->studentId)->update([
                'status' => 'REJECTED', 'responded_at' => now(), 'response_note' => 'Ditolak mahasiswa melalui akun POLAR.', 'updated_at' => now(),
            ]);
            $this->notifyCompany($offer, 'Kandidat menolak penawaran kerja', ($offer->position_title).' belum dapat diterima oleh mahasiswa.');
        });
        $this->notice = 'Penawaran kerja ditolak. Perusahaan telah menerima pemberitahuan.';
    }

    public function acceptFreelance(int $offerId): void
    {
        $this->ensureStudent();
        abort_unless(Schema::hasTable('company_freelance_offers'), 503, 'Fitur penawaran proyek belum tersedia.');
        $offer = $this->freelanceOfferQuery()->where('fo.id_freelance_offer', $offerId)->first();
        abort_unless($offer, 404);
        abort_unless($offer->status === 'SENT', 422, 'Penawaran proyek ini sudah diproses.');

        DB::transaction(function () use ($offer, $offerId): void {
            $snapshotHash = hash('sha256', (string) $offer->terms_snapshot);
            DB::table('company_freelance_offers')
                ->where('id_freelance_offer', $offerId)
                ->where('id_student', $this->studentId)
                ->where('status', 'SENT')
                ->update([
                    'status' => 'ACCEPTED',
                    'responded_at' => now(),
                    'accepted_at' => now(),
                    'accepted_terms_hash' => $snapshotHash,
                    'response_note' => 'Penawaran proyek disetujui mahasiswa melalui akun POLAR.',
                    'updated_at' => now(),
                ]);

            $this->notifyCompany(
                $offer,
                'Penawaran proyek freelance disetujui',
                'Mahasiswa menyetujui proyek "'.$offer->project_title.'" ('.$offer->offer_code.'). Silakan koordinasikan kick-off dan dokumen kerja lanjutan.',
                'FREELANCE_OFFER_RESPONSE'
            );
        });

        $this->notice = 'Kontrak proyek freelance berhasil disetujui. Perusahaan telah menerima pemberitahuan. Simpan salinan rincian kesepakatan dan koordinasikan kick-off proyek.';
    }

    public function rejectFreelance(int $offerId): void
    {
        $this->ensureStudent();
        abort_unless(Schema::hasTable('company_freelance_offers'), 503);
        $offer = $this->freelanceOfferQuery()->where('fo.id_freelance_offer', $offerId)->first();
        abort_unless($offer, 404);
        abort_unless($offer->status === 'SENT', 422, 'Penawaran proyek ini sudah diproses.');

        DB::transaction(function () use ($offer, $offerId): void {
            DB::table('company_freelance_offers')
                ->where('id_freelance_offer', $offerId)
                ->where('id_student', $this->studentId)
                ->where('status', 'SENT')
                ->update([
                    'status' => 'REJECTED',
                    'responded_at' => now(),
                    'response_note' => 'Penawaran proyek ditolak mahasiswa melalui akun POLAR.',
                    'updated_at' => now(),
                ]);

            $this->notifyCompany(
                $offer,
                'Penawaran proyek freelance ditolak',
                'Mahasiswa belum dapat menerima proyek "'.$offer->project_title.'" ('.$offer->offer_code.').',
                'FREELANCE_OFFER_RESPONSE'
            );
        });

        $this->notice = 'Penawaran proyek freelance ditolak. Perusahaan telah menerima pemberitahuan.';
    }

    /**
     * Incoming orders from the student freelance marketplace are separate from
     * company_job_offers/company_freelance_offers. Include them here so the
     * student's Penawaran Kerja & Proyek workspace is the central inbox.
     */
    private function marketplaceOrderQuery()
    {
        $this->ensureStudent();

        $query = DB::table('student_freelance_marketplace_orders as mo')
            ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id')
            ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
            ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id')
            ->where('mo.seller_student_id', (string) $this->studentId);

        if (Schema::hasTable('clients') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $query->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id')
                ->leftJoin('users as buyer_client_user', 'buyer_client_user.id_user', '=', 'buyer_client.id_user');
        }

        return $query;
    }

    private function notifyMarketplaceBuyer(object $order, string $title, string $message, string $type): void
    {
        $buyerUserId = null;
        $buyerType = strtoupper((string) ($order->buyer_type ?? ''));

        if ($buyerType === 'STUDENT' && ! empty($order->buyer_student_id)) {
            $buyerUserId = DB::table('students')->where('id_student', $order->buyer_student_id)->value('id_user');
        } elseif ($buyerType === 'COMPANY' && ! empty($order->buyer_company_id)) {
            $buyerUserId = DB::table('companies')->where('id_company', $order->buyer_company_id)->value('id_user');
        } elseif ($buyerType === 'CLIENT' && ! empty($order->buyer_client_id) && Schema::hasTable('clients')) {
            $buyerUserId = DB::table('clients')->where('id_client', $order->buyer_client_id)->value('id_user');
        }

        $this->notifyUser($buyerUserId ? (int) $buyerUserId : null, $title, $message, $type);
    }

    private function notifyUser(?int $userId, string $title, string $message, string $type): void
    {
        if (! $userId || ! Schema::hasTable('notifications')) {
            return;
        }

        $values = [
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $columns = Schema::getColumnListing('notifications');
        $insert = array_intersect_key($values, array_flip($columns));
        if (isset($insert['id_user'], $insert['title'], $insert['message'])) {
            DB::table('notifications')->insert($insert);
        }
    }

    private function recordMarketplaceEvent(int $orderId, string $event, string $notes): void
    {
        if (! Schema::hasTable('student_freelance_marketplace_order_events')) {
            return;
        }

        $values = [
            'marketplace_order_id' => $orderId,
            'actor_role' => 'STUDENT',
            'actor_user_id' => (string) ($this->userId ?? ''),
            'event_type' => $event,
            'notes' => $notes,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $columns = Schema::getColumnListing('student_freelance_marketplace_order_events');
        DB::table('student_freelance_marketplace_order_events')->insert(array_intersect_key($values, array_flip($columns)));
    }

    public function acceptMarketplaceRequest(int $orderId): void
    {
        $this->ensureStudent();
        abort_unless(Schema::hasTable('student_freelance_marketplace_orders'), 503, 'Tabel pesanan marketplace belum tersedia.');

        $order = DB::transaction(function () use ($orderId): object {
            $lockedOrder = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)
                ->where('seller_student_id', (string) $this->studentId)
                ->lockForUpdate()
                ->first();

            abort_unless($lockedOrder, 404, 'Permintaan jasa tidak ditemukan pada akun mahasiswa ini.');
            abort_unless(strtoupper((string) $lockedOrder->status) === 'REQUESTED', 409, 'Permintaan ini sudah diproses.');

            $updates = ['status' => 'WAITING_PAYMENT', 'updated_at' => now()];
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'accepted_at')) {
                $updates['accepted_at'] = now();
            }
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'declined_at')) {
                $updates['declined_at'] = null;
            }
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'decline_reason')) {
                $updates['decline_reason'] = null;
            }
            DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)
                ->update($updates);

            // Create the Midtrans bill only after the student accepts the request.
            if (Schema::hasTable('student_freelance_marketplace_payments')) {
                $paymentExists = DB::table('student_freelance_marketplace_payments')
                    ->where('marketplace_order_id', $orderId)
                    ->exists();

                if (! $paymentExists) {
                    DB::table('student_freelance_marketplace_payments')->insert([
                        'marketplace_order_id' => $orderId,
                        'amount' => (float) $lockedOrder->amount,
                        'payment_method' => 'MIDTRANS_SNAP',
                        'status' => 'PENDING',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $this->recordMarketplaceEvent($orderId, 'ACCEPTED', 'Mahasiswa menerima permintaan dari halaman Penawaran Kerja & Proyek. Tagihan Midtrans tersedia bagi pemesan.');
            return $lockedOrder;
        });

        $this->notifyMarketplaceBuyer(
            $order,
            'Permintaan jasa diterima',
            'Mahasiswa menerima permintaan '.$order->order_code.'. Silakan buka Pesanan & Transaksi untuk menyelesaikan pembayaran melalui Midtrans.',
            'FREELANCE_MARKETPLACE_ACCEPTED'
        );

        $this->notice = 'Permintaan diterima. Tagihan pembayaran Midtrans sekarang tersedia bagi pemesan.';
        $this->filter = 'ACCEPTED';
    }

    public function rejectMarketplaceRequest(int $orderId): void
    {
        $this->ensureStudent();
        abort_unless(Schema::hasTable('student_freelance_marketplace_orders'), 503, 'Tabel pesanan marketplace belum tersedia.');

        $order = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $orderId)
            ->where('seller_student_id', (string) $this->studentId)
            ->where('status', 'REQUESTED')
            ->first();

        abort_unless($order, 404, 'Permintaan tidak ditemukan atau sudah diproses.');

        DB::transaction(function () use ($orderId): void {
            $updates = ['status' => 'DECLINED', 'updated_at' => now()];
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'declined_at')) {
                $updates['declined_at'] = now();
            }
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'decline_reason')) {
                $updates['decline_reason'] = 'Mahasiswa belum dapat menerima permintaan jasa ini.';
            }

            $changed = DB::table('student_freelance_marketplace_orders')
                ->where('id_marketplace_order', $orderId)
                ->where('seller_student_id', (string) $this->studentId)
                ->where('status', 'REQUESTED')
                ->update($updates);
            abort_unless($changed, 409, 'Permintaan sudah diproses oleh sesi lain.');

            $this->recordMarketplaceEvent($orderId, 'DECLINED', 'Mahasiswa menolak permintaan jasa dari halaman Penawaran Kerja & Proyek.');
        });

        $this->notifyMarketplaceBuyer(
            $order,
            'Permintaan jasa ditolak',
            'Permintaan '.$order->order_code.' ditolak oleh mahasiswa. Tidak ada tagihan pembayaran yang dibuat.',
            'FREELANCE_MARKETPLACE_DECLINED'
        );

        $this->notice = 'Permintaan ditolak. Pemesan telah menerima notifikasi.';
        $this->filter = 'REJECTED';
    }

    private function decodeList(?string $json): array
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? array_values(array_filter($decoded, fn ($value) => is_scalar($value) && trim((string) $value) !== '')) : [];
    }

    public function render()
    {
        $this->ensureStudent();
        $offers = collect();
        $freelanceOffers = collect();
        $marketplaceRequests = collect();
        $counts = ['ALL' => 0, 'PENDING' => 0, 'ACCEPTED' => 0, 'REJECTED' => 0];

        if (Schema::hasTable('company_job_offers') && Schema::hasTable('companies')) {
            $base = $this->offerQuery();
            foreach (['ALL' => null, 'PENDING' => 'SENT', 'ACCEPTED' => 'ACCEPTED', 'REJECTED' => 'REJECTED'] as $key => $status) {
                $query = clone $base;
                if ($status !== null) {
                    $query->where('o.status', $status);
                }
                $counts[$key] += $query->count();
            }

            $query = $base->select([
                'o.id_company_job_offer', 'o.offer_code', 'o.position_title', 'o.division_name', 'o.employment_type', 'o.contract_duration',
                'o.salary_amount', 'o.salary_period', 'o.work_mode', 'o.work_schedule', 'o.work_location', 'o.start_date', 'o.end_date',
                'o.benefits', 'o.responsibilities', 'o.terms', 'o.status', 'o.sent_at', 'o.responded_at', 'c.company_name', 'j.title as job_title',
            ]);
            if ($this->filter !== 'ALL') {
                $query->where('o.status', $this->filter === 'PENDING' ? 'SENT' : $this->filter);
            }
            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($q) => $q->where('o.position_title', 'like', $term)->orWhere('c.company_name', 'like', $term)->orWhere('o.offer_code', 'like', $term));
            }
            $offers = $query->orderByDesc('o.sent_at')->get();
        }

        if (Schema::hasTable('company_freelance_offers') && Schema::hasTable('companies')) {
            $baseFreelance = $this->freelanceOfferQuery();
            foreach (['ALL' => null, 'PENDING' => 'SENT', 'ACCEPTED' => 'ACCEPTED', 'REJECTED' => 'REJECTED'] as $key => $status) {
                $query = clone $baseFreelance;
                if ($status !== null) {
                    $query->where('fo.status', $status);
                }
                $counts[$key] += $query->count();
            }

            $query = $baseFreelance->select('fo.*', 'c.company_name');
            if ($this->filter !== 'ALL') {
                $query->where('fo.status', $this->filter === 'PENDING' ? 'SENT' : $this->filter);
            }
            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($q) => $q->where('fo.project_title', 'like', $term)->orWhere('c.company_name', 'like', $term)->orWhere('fo.offer_code', 'like', $term));
            }
            $freelanceOffers = $query->orderByDesc('fo.sent_at')->get();

            foreach ($freelanceOffers as $freelanceOffer) {
                $freelanceOffer->milestones = collect();
                $freelanceOffer->deliverables_list = $this->decodeList($freelanceOffer->deliverables ?? null);
                $freelanceOffer->technology_stack_list = $this->decodeList($freelanceOffer->technology_stack ?? null);
            }
            if ($freelanceOffers->isNotEmpty() && Schema::hasTable('company_freelance_offer_milestones')) {
                $milestones = DB::table('company_freelance_offer_milestones')
                    ->whereIn('id_freelance_offer', $freelanceOffers->pluck('id_freelance_offer')->all())
                    ->orderBy('milestone_order')
                    ->get()
                    ->groupBy('id_freelance_offer');
                foreach ($freelanceOffers as $freelanceOffer) {
                    $freelanceOffer->milestones = $milestones->get($freelanceOffer->id_freelance_offer, collect());
                }
            }
        }

        if (Schema::hasTable('student_freelance_marketplace_orders')) {
            $baseMarketplace = $this->marketplaceOrderQuery();
            $acceptedStates = ['WAITING_PAYMENT', 'PENDING_PAYMENT', 'IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'COMPLETED'];

            $counts['ALL'] += (clone $baseMarketplace)->count();
            $counts['PENDING'] += (clone $baseMarketplace)->where('mo.status', 'REQUESTED')->count();
            $counts['ACCEPTED'] += (clone $baseMarketplace)->whereIn('mo.status', $acceptedStates)->count();
            $counts['REJECTED'] += (clone $baseMarketplace)->whereIn('mo.status', ['DECLINED', 'REJECTED'])->count();

            $marketplaceQuery = clone $baseMarketplace;
            if ($this->filter === 'PENDING') {
                $marketplaceQuery->where('mo.status', 'REQUESTED');
            } elseif ($this->filter === 'ACCEPTED') {
                $marketplaceQuery->whereIn('mo.status', $acceptedStates);
            } elseif ($this->filter === 'REJECTED') {
                $marketplaceQuery->whereIn('mo.status', ['DECLINED', 'REJECTED']);
            }

            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $marketplaceQuery->where(function ($q) use ($term): void {
                    $q->where('mo.order_code', 'like', $term)
                        ->orWhere('mo.service_title', 'like', $term)
                        ->orWhere('mo.brief', 'like', $term)
                        ->orWhere('buyer_student.name', 'like', $term)
                        ->orWhere('buyer_student_user.full_name', 'like', $term)
                        ->orWhere('buyer_company.company_name', 'like', $term);
                    if (Schema::hasTable('clients') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                        $q->orWhere('buyer_client.client_name', 'like', $term)
                            ->orWhere('buyer_client_user.full_name', 'like', $term);
                    }
                });
            }

            $marketplaceRequests = $marketplaceQuery
                ->orderByDesc('mo.created_at')
                ->limit(100)
                ->select([
                    'mo.*',
                    'buyer_student.name as buyer_student_name',
                    'buyer_student_user.full_name as buyer_student_full_name',
                    'buyer_company.company_name as buyer_company_name',
                ]);

            if (Schema::hasTable('clients') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                $marketplaceRequests->addSelect('buyer_client.client_name as buyer_client_name', 'buyer_client_user.full_name as buyer_client_full_name');
            }

            $latestPaymentStatus = Schema::hasTable('student_freelance_marketplace_payments')
                ? DB::table('student_freelance_marketplace_payments as mp')->select('mp.status')
                    ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')->orderByDesc('mp.id_marketplace_payment')->limit(1)
                : null;
            $latestPaymentPaidAt = Schema::hasTable('student_freelance_marketplace_payments')
                ? DB::table('student_freelance_marketplace_payments as mp')->select('mp.paid_at')
                    ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')->whereNotNull('mp.paid_at')->orderByDesc('mp.id_marketplace_payment')->limit(1)
                : null;
            $latestPayoutStatus = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.payout_status')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutReference = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.provider_reference')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;
            $latestPayoutPaidAt = Schema::hasTable('student_freelance_marketplace_payouts')
                ? DB::table('student_freelance_marketplace_payouts as po')->select('po.paid_at')
                    ->whereColumn('po.marketplace_order_id', 'mo.id_marketplace_order')->limit(1)
                : null;

            if ($latestPaymentStatus) $marketplaceRequests->selectSub($latestPaymentStatus, 'payment_status');
            if ($latestPaymentPaidAt) $marketplaceRequests->selectSub($latestPaymentPaidAt, 'payment_paid_at');
            if ($latestPayoutStatus) $marketplaceRequests->selectSub($latestPayoutStatus, 'payout_status');
            if ($latestPayoutReference) $marketplaceRequests->selectSub($latestPayoutReference, 'payout_reference');
            if ($latestPayoutPaidAt) $marketplaceRequests->selectSub($latestPayoutPaidAt, 'payout_paid_at');

            $marketplaceRequests = $marketplaceRequests->get();
            foreach ($marketplaceRequests as $request) {
                $request->requester_name = match (strtoupper((string) $request->buyer_type)) {
                    'STUDENT' => (string) ($request->buyer_student_name ?: $request->buyer_student_full_name ?: 'Mahasiswa'),
                    'COMPANY' => (string) ($request->buyer_company_name ?: 'Perusahaan'),
                    'CLIENT' => (string) (($request->buyer_client_name ?? null) ?: ($request->buyer_client_full_name ?? null) ?: 'Klien'),
                    default => 'Pemesan POLAR',
                };
            }
        }

        return view('livewire.student.job-offers', compact('offers', 'freelanceOffers', 'marketplaceRequests', 'counts'))
            ->layout('layouts.student', ['activeMenu' => 'offers', 'pageTitle' => 'Penawaran Kerja & Proyek']);
    }
}
