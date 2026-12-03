<?php

namespace App\Livewire\Student;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

class Notifications extends Component
{
    public string $activeCategory = 'ALL';
    public string $orderFilter = 'ALL';
    public bool $showPreferences = false;
    public array $preferences = [
        'WEB_APP' => true,
        'WHATSAPP' => false,
        'EMAIL' => true,
    ];
    public string $preferenceMessage = '';

    private function currentUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $id = $user->id_user ?? $user->getAuthIdentifier();
            return $id ? (int) $id : null;
        }

        if (app()->environment('local')) {
            $id = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('role', 'STUDENT')
                ->value('id_user');
            return $id ? (int) $id : null;
        }

        return null;
    }

    public function mount(): void
    {
        $userId = $this->currentUserId();
        if ($userId && Schema::hasTable('notification_preferences')) {
            $rows = DB::table('notification_preferences')->where('id_user', $userId)->get();
            foreach ($rows as $row) {
                if (array_key_exists($row->channel, $this->preferences)) {
                    $this->preferences[$row->channel] = (bool) $row->is_enabled;
                }
            }
        }
    }

    public function setCategory(string $category): void
    {
        $allowed = ['ALL', 'JOB', 'MESSAGE', 'DEADLINE', 'APPLICATION', 'FREELANCE', 'SYSTEM', 'ORDER'];
        if (in_array($category, $allowed, true)) {
            $this->activeCategory = $category;
            $this->orderFilter = 'ALL';
        }
    }

    public function setOrderFilter(string $filter): void
    {
        if (in_array($filter, ['ALL', 'ACTIVE', 'COMPLETED', 'REVISION'], true)) {
            $this->orderFilter = $filter;
            $this->activeCategory = 'ORDER';
        }
    }

    public function togglePreferences(): void
    {
        $this->showPreferences = ! $this->showPreferences;
        $this->preferenceMessage = '';
    }

    public function updatePreference(string $channel, bool $enabled): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);
        abort_unless(in_array($channel, ['WEB_APP', 'WHATSAPP', 'EMAIL'], true), 422);

        if (! Schema::hasTable('notification_preferences')) {
            $this->preferenceMessage = 'Tabel preferensi notifikasi belum tersedia. Jalankan SQL pendukung notifikasi.';
            return;
        }

        DB::table('notification_preferences')->updateOrInsert(
            ['id_user' => $userId, 'channel' => $channel],
            ['is_enabled' => $enabled ? 1 : 0, 'updated_at' => now(), 'created_at' => now()]
        );
        $this->preferences[$channel] = $enabled;
        $this->preferenceMessage = 'Preferensi saluran berhasil disimpan.';
    }

    public function markRead(string $key): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);

        if (str_starts_with($key, 'db:')) {
            $id = substr($key, 3);
            $idColumn = $this->notificationIdColumn();
            if ($idColumn && Schema::hasTable('notifications')) {
                $updates = ['is_read' => 1];
                if (Schema::hasColumn('notifications', 'read_at')) $updates['read_at'] = now();
                DB::table('notifications')->where($idColumn, $id)->where('id_user', $userId)->update($updates);
            }
            return;
        }

        if (str_starts_with($key, 'event:') && Schema::hasTable('notification_event_reads')) {
            DB::table('notification_event_reads')->updateOrInsert(
                ['id_user' => $userId, 'event_key' => substr($key, 6)],
                ['read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function openNotification(string $key): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);
        $items = $this->buildFeed($userId);
        $item = collect($items)->firstWhere('key', $key);
        abort_unless($item, 404);
        $this->markRead($key);
        $this->redirect($item['action_url'], navigate: true);
    }

    public function markAllRead(): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'is_read')) {
            $updates = ['is_read' => 1];
            if (Schema::hasColumn('notifications', 'read_at')) $updates['read_at'] = now();
            DB::table('notifications')->where('id_user', $userId)->where('is_read', 0)->update($updates);
        }

        if (Schema::hasTable('notification_event_reads')) {
            foreach ($this->buildDomainEvents($userId) as $event) {
                DB::table('notification_event_reads')->updateOrInsert(
                    ['id_user' => $userId, 'event_key' => $event['event_key']],
                    ['read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    private function notificationIdColumn(): ?string
    {
        if (! Schema::hasTable('notifications')) return null;
        $columns = Schema::getColumnListing('notifications');
        foreach (['id_notification', 'notification_id', 'id'] as $column) {
            if (in_array($column, $columns, true)) return $column;
        }
        return null;
    }

    private function categoryForType(string $type): string
    {
        $value = strtoupper($type);
        // Negotiation chat is still a Freelance activity, not the generic inbox.
        // This keeps its notification filter and destination aligned with the order workspace.
        if (str_contains($value, 'FREELANCE') || str_contains($value, 'PROJECT_OFFER') || str_contains($value, 'PENAWARAN_PROYEK')) return 'FREELANCE';
        if (str_contains($value, 'MESSAGE')) return 'MESSAGE';
        if (str_contains($value, 'DEADLINE') || str_contains($value, 'MILESTONE')) return 'DEADLINE';
        if (str_contains($value, 'APPLICATION') || str_contains($value, 'LAMARAN') || str_contains($value, 'INTERVIEW')) return 'APPLICATION';
        if (str_contains($value, 'JOB') || str_contains($value, 'LOWONGAN')) return 'JOB';
        if (str_contains($value, 'PROJECT') || str_contains($value, 'ORDER') || str_contains($value, 'OFFER') || str_contains($value, 'ESCROW') || str_contains($value, 'PAYMENT')) return 'ORDER';
        return 'SYSTEM';
    }

    private function categoryMeta(string $category): array
    {
        return match ($category) {
            'JOB' => ['icon' => 'briefcase', 'tone' => 'blue', 'label' => 'Lowongan'],
            'MESSAGE' => ['icon' => 'message-circle', 'tone' => 'navy', 'label' => 'Pesan Mitra'],
            'DEADLINE' => ['icon' => 'alarm-clock', 'tone' => 'orange', 'label' => 'Deadline'],
            'APPLICATION' => ['icon' => 'file-check', 'tone' => 'blue', 'label' => 'Status Lamaran'],
            'FREELANCE' => ['icon' => 'briefcase', 'tone' => 'teal', 'label' => 'Freelance & Pencairan'],
            'ORDER' => ['icon' => 'workflow', 'tone' => 'teal', 'label' => 'Status Pesanan'],
            default => ['icon' => 'bell', 'tone' => 'teal', 'label' => 'Sistem POLAR'],
        };
    }

    private function buildDatabaseNotifications(int $userId): array
    {
        if (! Schema::hasTable('notifications')) return [];
        foreach (['id_user', 'title', 'message', 'type', 'is_read', 'created_at'] as $required) {
            if (! Schema::hasColumn('notifications', $required)) return [];
        }

        $idColumn = $this->notificationIdColumn();
        $query = DB::table('notifications')->where('id_user', $userId)->orderByDesc('created_at');
        if ($idColumn) $query->orderByDesc($idColumn);
        $rows = $query->limit(100)->get();

        return $rows->map(function ($row) use ($idColumn): ?array {
            $type = (string) $row->type;
            // For message events, use the unread state on the messages table as the source of truth.
            if (strtoupper($type) === 'NEW_MESSAGE' && Schema::hasTable('messages') && Schema::hasTable('conversation_participants')) {
                return null;
            }
            $category = $this->categoryForType($type);
            $meta = $this->categoryMeta($category);
            $key = $idColumn && isset($row->{$idColumn})
                ? 'db:'.$row->{$idColumn}
                : 'db:'.sha1($row->title.'|'.$row->message.'|'.$row->created_at);
            $searchable = strtoupper($type.' '.(string) $row->title.' '.(string) $row->message);
            $orderStatus = null;
            if ($category === 'ORDER') {
                if (str_contains($searchable, 'REVISION') || str_contains($searchable, 'REVISI')) $orderStatus = 'REVISION';
                elseif (str_contains($searchable, 'COMPLETED') || str_contains($searchable, 'SELESAI')) $orderStatus = 'COMPLETED';
                elseif (str_contains($searchable, 'IN_PROGRESS') || str_contains($searchable, 'BERJALAN')) $orderStatus = 'IN_PROGRESS';
            }
            $normalizedType = strtoupper($type);
            $isMarketplaceActivity = str_contains($normalizedType, 'FREELANCE_NEGOTIATION')
                || str_contains($normalizedType, 'FREELANCE_AGREEMENT')
                || str_contains($normalizedType, 'FREELANCE_MARKETPLACE')
                || str_contains($normalizedType, 'FREELANCE_DISPUTE')
                || str_contains($normalizedType, 'FREELANCE_REVIEW');
            $isCompanyFreelanceOffer = str_contains($normalizedType, 'PROJECT_OFFER')
                || str_contains($normalizedType, 'PENAWARAN_PROYEK')
                || in_array($normalizedType, ['FREELANCE_OFFER', 'FREELANCE_OFFER_RESPONSE'], true);
            $isFreelanceOffer = $isMarketplaceActivity || $isCompanyFreelanceOffer;
            $isNegotiation = str_contains($normalizedType, 'FREELANCE_NEGOTIATION') || str_contains($normalizedType, 'FREELANCE_AGREEMENT');
            $isEmploymentOffer = str_contains($normalizedType, 'JOB_OFFER');
            $actionUrl = ! empty($row->action_url) ? (string) $row->action_url : match (true) {
                $isMarketplaceActivity => route('student.freelance', ['tab' => 'orders']),
                $isCompanyFreelanceOffer => route('student.freelance', ['tab' => 'company-offers']),
                $isEmploymentOffer => route('student.jobs'),
                $category === 'MESSAGE' => route('student.messages'),
                $category === 'ORDER' => route('student.freelance', ['tab' => 'orders']),
                $category === 'JOB', $category === 'APPLICATION' => route('student.jobs'),
                default => route('student.dashboard'),
            };
            $actionLabel = match (true) {
                $isNegotiation => 'Buka Ruang Negosiasi',
                $isMarketplaceActivity => 'Buka Pesanan Freelance',
                $isCompanyFreelanceOffer => 'Tinjau Penawaran Proyek',
                $isEmploymentOffer => 'Tinjau Tawaran Kerja',
                $category === 'MESSAGE' => 'Buka Pesan',
                $category === 'ORDER' => 'Buka Workspace Proyek',
                $category === 'APPLICATION' => 'Pantau Status Lamaran',
                $category === 'JOB' => 'Lihat Lowongan',
                default => 'Lihat Detail',
            };

            return [
                'key' => $key,
                'event_key' => null,
                'source' => 'database',
                'category' => $category,
                'type' => $type,
                'title' => (string) $row->title,
                'message' => (string) $row->message,
                'created_at' => Carbon::parse($row->created_at),
                'is_read' => (bool) $row->is_read,
                'icon' => $meta['icon'], 'tone' => $meta['tone'], 'tag' => $meta['label'],
                'action_label' => $actionLabel,
                'action_url' => $actionUrl,
                'order_status' => $orderStatus,
            ];
        })->filter()->values()->all();
    }

    private function buildDomainEvents(int $userId): array
    {
        $events = [];
        $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
        if (! $studentId) return $events;

        // Lamaran: ambil riwayat status yang memang tercatat di database.
        if (Schema::hasTable('application_status_histories') && Schema::hasTable('job_applications') && Schema::hasTable('jobs')) {
            try {
                $rows = DB::table('application_status_histories as h')
                    ->join('job_applications as ja', 'ja.id_application', '=', 'h.id_application')
                    ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
                    ->where('ja.id_student', $studentId)
                    ->orderByDesc('h.changed_at')
                    ->limit(30)
                    ->get(['h.id_application', 'h.status', 'h.note', 'h.changed_at', 'ja.id_job', 'j.title as job_title']);
                foreach ($rows as $row) {
                    $status = strtoupper((string) $row->status);
                    $events[] = $this->domainEvent(
                        'application:'.$row->id_application.':'.$status.':'.$row->changed_at,
                        'APPLICATION_STATUS', 'Status Lamaran: '.$this->applicationStatusLabel($status),
                        trim((string) ($row->note ?: 'Status lamaran diperbarui oleh mitra rekrutmen.')).' Posisi: '.$row->job_title.'.',
                        $row->changed_at, 'file-check', 'blue', 'Status Lamaran',
                        'Pantau Status Lamaran', route('student.job-detail', ['job' => $row->id_job])
                    );
                }
            } catch (Throwable $exception) { report($exception); }
        }

        // Pesanan/proyek: histori perubahan status berasal dari order_status_histories.
        if (Schema::hasTable('order_status_histories') && Schema::hasTable('orders')) {
            try {
                $rows = DB::table('order_status_histories as h')
                    ->join('orders as o', 'o.id_order', '=', 'h.id_order')
                    ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                    ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                    ->where('o.id_student', $studentId)
                    ->orderByDesc('h.changed_at')
                    ->limit(40)
                    ->selectRaw("h.id_order, h.status, h.notes, h.changed_at, o.status AS current_status, COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
                    ->get();
                foreach ($rows as $row) {
                    $status = strtoupper((string) $row->status);
                    $label = $this->orderStatusLabel($status);
                    $events[] = $this->domainEvent(
                        'order:'.$row->id_order.':'.$status.':'.$row->changed_at,
                        'PROJECT_STATUS', 'Pembaruan Proyek: '.$label,
                        trim((string) ($row->notes ?: 'Status pesanan proyek diperbarui.')).' Proyek: '.$row->project_title.'.',
                        $row->changed_at, 'workflow', $status === 'REVISION' ? 'red' : 'teal', 'Status Pesanan',
                        'Buka Workspace Proyek', route('student.project-detail', ['order' => $row->id_order]), $row->current_status
                    );
                }
            } catch (Throwable $exception) { report($exception); }

            // Deadline dekat diturunkan dari tenggat pesanan aktif; event key stabil agar bisa ditandai dibaca.
            try {
                $orders = DB::table('orders as o')
                    ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
                    ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
                    ->where('o.id_student', $studentId)
                    ->whereNotNull('o.deadline')
                    ->whereIn('o.status', ['IN_PROGRESS', 'ACTIVE', 'PROCESSING', 'REVISION'])
                    ->whereDate('o.deadline', '<=', now()->addDays(3)->toDateString())
                    ->orderBy('o.deadline')
                    ->limit(20)
                    ->selectRaw("o.id_order, o.deadline, o.status, COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
                    ->get();
                foreach ($orders as $row) {
                    $deadline = Carbon::parse($row->deadline);
                    $isOverdue = $deadline->lt(Carbon::today());
                    $lead = $isOverdue ? 'Tenggat terlewati' : ($deadline->isToday() ? 'Tenggat hari ini' : 'Tenggat mendekat');
                    $events[] = $this->domainEvent(
                        'deadline:'.$row->id_order.':'.$deadline->toDateString(), 'DEADLINE', $lead.': '.$row->project_title,
                        ($isOverdue ? 'Proyek ini melewati tenggat pada ' : 'Batas waktu proyek ini adalah ').$deadline->translatedFormat('d F Y').'. Segera periksa progres dan berkas pengajuan.',
                        now(), 'alarm-clock', 'orange', 'Pengingat Deadline', 'Cek Lembar Kerja & Submit',
                        route('student.project-detail', ['order' => $row->id_order]), $row->status
                    );
                }
            } catch (Throwable $exception) { report($exception); }
        }

        // Lowongan baru yang sudah terbit dari mitra terverifikasi menjadi pemberitahuan kategori Lowongan.
        if (Schema::hasTable('jobs') && Schema::hasTable('companies') && Schema::hasTable('company_verifications')
            && Schema::hasColumn('jobs', 'created_at') && Schema::hasColumn('jobs', 'status')) {
            try {
                $jobs = DB::table('jobs as j')
                    ->join('companies as c', 'c.id_company', '=', 'j.id_company')
                    ->join('company_verifications as cv', 'cv.id_company', '=', 'c.id_company')
                    ->leftJoin('job_details as jd', 'jd.id_job', '=', 'j.id_job')
                    ->where('j.status', 'PUBLISHED')
                    ->where('cv.verification_status', 'APPROVED')
                    ->where(function ($query) {
                        $query->whereNull('jd.baak_review_status')
                            ->orWhere('jd.baak_review_status', 'APPROVED');
                    })
                    ->where('j.created_at', '>=', now()->subDays(7))
                    ->orderByDesc('j.created_at')->limit(12)
                    ->get(['j.id_job', 'j.title', 'j.location', 'j.created_at', 'c.company_name']);
                foreach ($jobs as $job) {
                    $events[] = $this->domainEvent(
                        'job:'.$job->id_job.':'.$job->created_at, 'NEW_JOB',
                        'Rekomendasi Lowongan Baru: '.$job->title,
                        'Lowongan baru dari '.$job->company_name.' telah dipublikasikan. Lokasi: '.($job->location ?: 'Belum dicantumkan').'. Periksa kualifikasi dan tenggat pendaftaran.',
                        $job->created_at, 'briefcase', 'blue', 'Lowongan Mitra Terverifikasi',
                        'Lihat Detail Lowongan', route('student.job-detail', ['job' => $job->id_job])
                    );
                }
            } catch (Throwable $exception) { report($exception); }
        }

        // Penawaran freelance yang belum memiliki baris notifikasi tetap ditampilkan dari tabel penawaran.
        // Ini juga memulihkan penawaran yang sudah terkirim sebelum tabel notifications tersedia.
        if (Schema::hasTable('company_freelance_offers') && Schema::hasTable('companies')) {
            try {
                $offers = DB::table('company_freelance_offers as fo')
                    ->join('companies as c', 'c.id_company', '=', 'fo.id_company')
                    ->where('fo.id_student', $studentId)
                    ->where('fo.status', 'SENT')
                    ->orderByDesc('fo.sent_at')
                    ->limit(30)
                    ->get([
                        'fo.id_freelance_offer', 'fo.offer_code', 'fo.project_title', 'fo.budget_amount',
                        'fo.sent_at', 'fo.created_at', 'c.company_name',
                    ]);

                foreach ($offers as $offer) {
                    $sentAt = $offer->sent_at ?: $offer->created_at;
                    if (! $sentAt) continue;

                    // Always build a domain event from the SENT offer. buildFeed() removes duplicates
                    // only when a persisted notification row is actually readable by the UI.

                    $events[] = $this->domainEvent(
                        'freelance-offer:'.$offer->id_freelance_offer,
                        'FREELANCE_OFFER',
                        'Penawaran proyek freelance dari '.$offer->company_name,
                        'Kamu menerima penawaran proyek "'.$offer->project_title.'" dengan nilai Rp '.number_format((float) $offer->budget_amount, 0, ',', '.').'. Kode '.$offer->offer_code.'. Buka Penawaran Kerja & Proyek untuk memeriksa ruang lingkup, deliverables, milestone, dan ketentuan kontrak.',
                        $sentAt,
                        'briefcase', 'teal', 'Penawaran Proyek',
                        'Tinjau Penawaran Proyek', route('student.freelance', ['tab' => 'company-offers'])
                    );
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // Pesan masuk yang belum dibaca ditampilkan sebagai event meski notifikasi lama belum dibuat.
        if (Schema::hasTable('messages') && Schema::hasTable('conversation_participants') && Schema::hasTable('conversations')) {
            try {
                $rows = DB::table('messages as m')
                    ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'm.id_conversation')
                    ->join('conversations as c', 'c.id_conversation', '=', 'm.id_conversation')
                    ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                    ->where('cp.id_user', $userId)
                    ->where('m.id_user', '<>', $userId)
                    ->whereNull('m.read_at')
                    ->orderByDesc('m.sent_at')->limit(20)
                    ->get(['m.id_message', 'm.message', 'm.sent_at', 'm.id_conversation', 'sender.full_name as sender_name', 'c.context_label']);
                foreach ($rows as $row) {
                    $events[] = $this->domainEvent(
                        'message:'.$row->id_message, 'NEW_MESSAGE', 'Pesan baru dari '.$row->sender_name,
                        'Konteks: '.($row->context_label ?: 'Percakapan POLAR').'. '.mb_strimwidth((string) $row->message, 0, 180, '…'),
                        $row->sent_at, 'message-circle', 'navy', 'Pesan Mitra', 'Balas Pesan', route('student.messages', ['conversation' => (int) $row->id_conversation])
                    );
                }
            } catch (Throwable $exception) { report($exception); }
        }

        return $events;
    }

    private function domainEvent(string $eventKey, string $type, string $title, string $message, $createdAt, string $icon, string $tone, string $tag, string $actionLabel, string $actionUrl, ?string $orderStatus = null): array
    {
        return [
            'key' => 'event:'.$eventKey, 'event_key' => $eventKey, 'source' => 'event',
            'category' => $this->categoryForType($type), 'type' => $type,
            'title' => $title, 'message' => $message,
            'created_at' => Carbon::parse($createdAt), 'is_read' => false,
            'icon' => $icon, 'tone' => $tone, 'tag' => $tag,
            'action_label' => $actionLabel, 'action_url' => $actionUrl,
            'order_status' => $orderStatus,
        ];
    }

    private function applicationStatusLabel(string $status): string
    {
        return match ($status) {
            'SUBMITTED' => 'Terkirim', 'REVIEWING' => 'Sedang Ditinjau', 'SHORTLISTED' => 'Masuk Daftar Kandidat',
            'INTERVIEW' => 'Undangan Wawancara', 'ACCEPTED' => 'Diterima', 'REJECTED' => 'Belum Berhasil',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };
    }

    private function orderStatusLabel(string $status): string
    {
        return match ($status) {
            'IN_PROGRESS', 'ACTIVE' => 'Proyek Berjalan', 'REVISION' => 'Revisi Tindakan',
            'COMPLETED', 'FINISHED' => 'Proyek Selesai', 'WAITING_CONFIRMATION' => 'Menunggu Konfirmasi',
            'WAITING_PAYMENT', 'PENDING_PAYMENT' => 'Menunggu Pembayaran', 'REVISION_RESUBMITTED' => 'Perbaikan Dikirim',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };
    }

    private function eventReadStates(int $userId, array $events): array
    {
        if (! Schema::hasTable('notification_event_reads') || $events === []) return [];
        $keys = collect($events)->pluck('event_key')->filter()->unique()->values()->all();
        if ($keys === []) return [];
        return DB::table('notification_event_reads')->where('id_user', $userId)->whereIn('event_key', $keys)
            ->pluck('event_key')->flip()->all();
    }

    private function buildFeed(int $userId): array
    {
        $database = $this->buildDatabaseNotifications($userId);
        $events = $this->buildDomainEvents($userId);

        // Avoid duplicate cards when both a notifications row and the offer-table fallback are readable.
        // Crucially, do not suppress the fallback merely because a malformed/unreadable DB row exists.
        $databaseFreelanceMessages = collect($database)
            ->where('category', 'FREELANCE')
            ->pluck('message')
            ->all();
        $events = array_values(array_filter($events, function (array $event) use ($databaseFreelanceMessages): bool {
            if (($event['category'] ?? null) !== 'FREELANCE') return true;
            if (preg_match('/Kode\s+([A-Z0-9-]+)/i', (string) ($event['message'] ?? ''), $matches) !== 1) return true;
            foreach ($databaseFreelanceMessages as $message) {
                if (str_contains((string) $message, $matches[1])) return false;
            }
            return true;
        }));

        $databaseMessageTimes = collect($database)->where('category', 'MESSAGE')->pluck('created_at')->all();
        if ($databaseMessageTimes !== []) {
            $events = array_values(array_filter($events, function ($event) use ($databaseMessageTimes) {
                if ($event['category'] !== 'MESSAGE') return true;
                foreach ($databaseMessageTimes as $time) {
                    if (abs($event['created_at']->getTimestamp() - $time->getTimestamp()) <= 120) return false;
                }
                return true;
            }));
        }
        $readStates = $this->eventReadStates($userId, $events);
        foreach ($events as &$event) {
            $event['is_read'] = isset($readStates[$event['event_key']]);
        }
        unset($event);

        $all = array_merge($database, $events);
        usort($all, fn ($a, $b) => $b['created_at']->getTimestamp() <=> $a['created_at']->getTimestamp());
        return array_slice($all, 0, 100);
    }

    private function orderFilterMatches(array $item): bool
    {
        if ($this->orderFilter === 'ALL' || $item['category'] !== 'ORDER' && $item['category'] !== 'DEADLINE') return true;
        $status = strtoupper((string) ($item['order_status'] ?? ''));
        return match ($this->orderFilter) {
            'ACTIVE' => in_array($status, ['IN_PROGRESS', 'ACTIVE', 'PROCESSING'], true),
            'COMPLETED' => in_array($status, ['COMPLETED', 'FINISHED'], true),
            'REVISION' => in_array($status, ['REVISION', 'REVISION_REQUESTED'], true) || str_contains(strtoupper((string) $item['type']), 'REVISION'),
            default => true,
        };
    }

    private function groupLabel(Carbon $date): string
    {
        if ($date->isToday()) return 'Hari Ini';
        if ($date->isYesterday()) return 'Kemarin';
        if ($date->greaterThanOrEqualTo(now()->subDays(7)->startOfDay())) return 'Minggu Ini';
        return 'Sebelumnya';
    }

    private function activitySummary(int $userId): array
    {
        $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
        $summary = ['applications' => 0, 'projects' => 0, 'revisions' => 0];
        if (! $studentId) return $summary;

        if (Schema::hasTable('job_applications')) {
            $summary['applications'] = (int) DB::table('job_applications')->where('id_student', $studentId)
                ->whereNotIn('status', ['REJECTED', 'WITHDRAWN'])->count();
        }
        if (Schema::hasTable('orders')) {
            $summary['projects'] = (int) DB::table('orders')->where('id_student', $studentId)
                ->whereIn('status', ['IN_PROGRESS', 'ACTIVE', 'PROCESSING'])->count();
            $summary['revisions'] = (int) DB::table('orders')->where('id_student', $studentId)
                ->whereIn('status', ['REVISION', 'REVISION_REQUESTED'])->count();
        }
        return $summary;
    }

    public function render()
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403, 'Akun mahasiswa tidak ditemukan.');

        $allNotifications = $this->buildFeed($userId);
        $unreadCount = collect($allNotifications)->where('is_read', false)->count();
        $counts = ['ALL' => count($allNotifications)];
        foreach (['JOB', 'MESSAGE', 'DEADLINE', 'APPLICATION', 'FREELANCE', 'SYSTEM', 'ORDER'] as $category) {
            $counts[$category] = collect($allNotifications)->where('category', $category)->count();
        }

        $filtered = collect($allNotifications)
            ->when($this->activeCategory !== 'ALL', fn ($items) => $items->where('category', $this->activeCategory))
            ->filter(fn ($item) => $this->orderFilterMatches($item))
            ->values();

        $groups = $filtered->groupBy(fn ($item) => $this->groupLabel($item['created_at']))
            ->map(fn ($items) => $items->values());
        $summary = $this->activitySummary($userId);
        $currentStudent = DB::table('students')->where('id_user', $userId)->first(['phone']);
        $currentUser = DB::table('users')->where('id_user', $userId)->first(['email']);

        return view('livewire.student.notifications', [
            'groups' => $groups,
            'counts' => $counts,
            'unreadCount' => $unreadCount,
            'summary' => $summary,
            'studentPhone' => $currentStudent->phone ?? null,
            'studentEmail' => $currentUser->email ?? null,
            'preferenceRows' => $this->preferences,
        ])->layout('layouts.student', ['activeMenu' => 'notifications', 'pageTitle' => 'Notifikasi & Pembaruan Sistem']);
    }
}
