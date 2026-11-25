<?php

namespace App\Livewire\Shared;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Throwable;

/**
 * Small, role-scoped live badge for one actionable feature in a portal sidebar.
 * Counts are derived from POLAR's existing application tables; no read state is
 * fabricated and this component never writes to the database.
 */
class PortalNavigationBadge extends Component
{
    public string $portal = '';
    public string $feature = '';

    public function mount(string $portal, string $feature): void
    {
        $portal = strtoupper(trim($portal));
        $feature = strtolower(trim($feature));

        $allowed = [
            'STUDENT' => ['jobs', 'freelance', 'offers', 'projects', 'messages', 'notifications'],
            'CLIENT' => ['freelance', 'orders', 'messages', 'notifications', 'support'],
            'COMPANY' => ['jobs', 'talent', 'freelance', 'messages', 'notifications', 'support'],
        ];

        abort_unless(isset($allowed[$portal]) && in_array($feature, $allowed[$portal], true), 404);

        $this->portal = $portal;
        $this->feature = $feature;
    }

    /** @return array{user_id:int,entity_id:int|string}|null */
    private function identity(): ?array
    {
        $userId = null;

        if (Auth::check()) {
            $user = Auth::user();
            if (strtoupper((string) ($user->role ?? '')) !== $this->portal) {
                return null;
            }
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local') && Schema::hasTable('users')) {
            $email = match ($this->portal) {
                'STUDENT' => config('polar.demo_student_email', 'demo.student@polar.test'),
                'CLIENT' => config('polar.demo_client_email', 'demo.project.pahawang@polar.test'),
                'COMPANY' => config('polar.demo_company_email', 'demo.company.telkom@polar.test'),
            };

            $userId = (int) DB::table('users')
                ->where('email', $email)
                ->where('role', $this->portal)
                ->value('id_user');
        }

        if (! $userId) {
            return null;
        }

        [$table, $key] = match ($this->portal) {
            'STUDENT' => ['students', 'id_student'],
            'CLIENT' => ['clients', 'id_client'],
            'COMPANY' => ['companies', 'id_company'],
        };

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id_user')) {
            return null;
        }

        $entityId = DB::table($table)->where('id_user', $userId)->value($key);
        if ($entityId === null || $entityId === '') {
            return null;
        }

        return ['user_id' => $userId, 'entity_id' => $entityId];
    }

    private function countMessages(int $userId): int
    {
        if (! Schema::hasTable('messages') || ! Schema::hasTable('conversation_participants')) {
            return 0;
        }

        foreach ([
            ['messages', 'id_conversation'], ['messages', 'id_user'], ['messages', 'read_at'], ['messages', 'id_message'],
            ['conversation_participants', 'id_conversation'], ['conversation_participants', 'id_user'],
        ] as [$table, $column]) {
            if (! Schema::hasColumn($table, $column)) return 0;
        }

        return (int) DB::table('messages as m')
            ->join('conversation_participants as cp', function ($join) use ($userId): void {
                $join->on('cp.id_conversation', '=', 'm.id_conversation')
                    ->where('cp.id_user', '=', $userId);
            })
            ->where('m.id_user', '<>', $userId)
            ->whereNull('m.read_at')
            ->distinct()
            ->count('m.id_message');
    }

    private function countNotifications(int $userId): int
    {
        if (! Schema::hasTable('notifications')
            || ! Schema::hasColumn('notifications', 'id_user')
            || ! Schema::hasColumn('notifications', 'is_read')) {
            return 0;
        }

        return (int) DB::table('notifications')
            ->where('id_user', $userId)
            ->where('is_read', 0)
            ->count();
    }

    private function marketplaceOrders(array $identity, string $side)
    {
        if (! Schema::hasTable('student_freelance_marketplace_orders')) {
            return null;
        }

        $query = DB::table('student_freelance_marketplace_orders');

        if ($side === 'seller') {
            if ($this->portal !== 'STUDENT' || ! Schema::hasColumn('student_freelance_marketplace_orders', 'seller_student_id')) return null;
            $query->where('seller_student_id', (string) $identity['entity_id']);
        } else {
            $buyerColumn = match ($this->portal) {
                'STUDENT' => 'buyer_student_id',
                'CLIENT' => 'buyer_client_id',
                'COMPANY' => 'buyer_company_id',
            };
            if (! Schema::hasColumn('student_freelance_marketplace_orders', $buyerColumn)) return null;
            $query->where('buyer_type', $this->portal)->where($buyerColumn, $identity['entity_id']);
        }

        return $query;
    }

    private function studentFeatureCount(string $feature, array $identity): int
    {
        $studentId = (string) $identity['entity_id'];

        return match ($feature) {
            'messages' => $this->countMessages($identity['user_id']),
            'notifications' => $this->countNotifications($identity['user_id']),
            'jobs' => Schema::hasTable('job_applications')
                ? (int) DB::table('job_applications')->where('id_student', $studentId)
                    ->whereIn('status', ['SUBMITTED', 'REVIEWING', 'SHORTLISTED', 'INTERVIEW'])->count()
                : 0,
            'offers' => $this->countStudentOffers($studentId),
            'projects' => $this->countStudentWork($studentId),
            'freelance' => $this->countStudentBuyerOrders($identity),
            default => 0,
        };
    }

    private function countStudentOffers(string $studentId): int
    {
        $count = 0;
        if (Schema::hasTable('company_job_offers')) {
            $count += (int) DB::table('company_job_offers')->where('id_student', $studentId)->where('status', 'SENT')->count();
        }
        if (Schema::hasTable('company_freelance_offers')) {
            $count += (int) DB::table('company_freelance_offers')->where('id_student', $studentId)->where('status', 'SENT')->count();
        }
        $marketplace = $this->marketplaceOrders(['entity_id' => $studentId], 'seller');
        if ($marketplace) {
            $count += (int) $marketplace->where('status', 'REQUESTED')->count();
        }

        return $count;
    }

    private function countStudentWork(string $studentId): int
    {
        $count = 0;
        if (Schema::hasTable('orders')
            && Schema::hasColumn('orders', 'id_student')
            && Schema::hasColumn('orders', 'status')) {
            $count += (int) DB::table('orders')
                ->where('id_student', $studentId)
                ->whereIn('status', ['IN_PROGRESS', 'REVISION'])
                ->count();
        }

        $marketplace = $this->marketplaceOrders(['entity_id' => $studentId], 'seller');
        if ($marketplace) {
            $count += (int) $marketplace->whereIn('status', ['IN_PROGRESS', 'REVISION_REQUESTED'])->count();
        }

        return $count;
    }

    private function countStudentBuyerOrders(array $identity): int
    {
        $query = $this->marketplaceOrders($identity, 'buyer');
        return $query
            ? (int) $query->whereIn('status', ['REQUESTED', 'WAITING_PAYMENT', 'PENDING_PAYMENT', 'SUBMITTED_FOR_REVIEW'])->count()
            : 0;
    }

    private function companyFeatureCount(string $feature, array $identity): int
    {
        $companyId = (int) $identity['entity_id'];

        return match ($feature) {
            'messages' => $this->countMessages($identity['user_id']),
            'notifications' => $this->countNotifications($identity['user_id']),
            'jobs' => $this->countCompanyApplications($companyId),
            'talent' => Schema::hasTable('company_saved_talents')
                ? (int) DB::table('company_saved_talents')->where('id_company', $companyId)->count()
                : 0,
            'freelance' => $this->countCompanyFreelanceOrders($companyId),
            'support' => $this->countOpenTickets('company_issue_reports', 'id_company', $companyId),
            default => 0,
        };
    }

    private function countCompanyApplications(int $companyId): int
    {
        if (! Schema::hasTable('job_applications') || ! Schema::hasTable('jobs')) return 0;

        return (int) DB::table('job_applications as ja')
            ->join('jobs as j', 'j.id_job', '=', 'ja.id_job')
            ->where('j.id_company', $companyId)
            ->whereIn('ja.status', ['SUBMITTED', 'REVIEWING'])
            ->count('ja.id_application');
    }

    private function countCompanyFreelanceOrders(int $companyId): int
    {
        if (! Schema::hasTable('student_freelance_marketplace_orders')
            || ! Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_company_id')) return 0;

        return (int) DB::table('student_freelance_marketplace_orders')
            ->where('buyer_type', 'COMPANY')
            ->where('buyer_company_id', $companyId)
            ->whereIn('status', ['REQUESTED', 'WAITING_PAYMENT', 'PENDING_PAYMENT', 'SUBMITTED_FOR_REVIEW'])
            ->count();
    }

    private function clientFeatureCount(string $feature, array $identity): int
    {
        $clientId = (int) $identity['entity_id'];

        return match ($feature) {
            'messages' => $this->countMessages($identity['user_id']),
            'notifications' => $this->countNotifications($identity['user_id']),
            'freelance' => $this->countClientFreelanceRequests($clientId),
            'orders' => $this->countClientOrderActions($clientId),
            'support' => $this->countOpenTickets('client_support_tickets', 'id_client', $clientId),
            default => 0,
        };
    }

    private function countClientFreelanceRequests(int $clientId): int
    {
        if (! Schema::hasTable('student_freelance_marketplace_orders')
            || ! Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) return 0;

        // Requests waiting for the student provider to respond are shown on Freelance.
        return (int) DB::table('student_freelance_marketplace_orders')
            ->where('buyer_type', 'CLIENT')
            ->where('buyer_client_id', $clientId)
            ->where('status', 'REQUESTED')
            ->count();
    }

    private function countClientOrderActions(int $clientId): int
    {
        $count = 0;
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'id_client') && Schema::hasColumn('orders', 'status')) {
            $count += (int) DB::table('orders')
                ->where('id_client', $clientId)
                ->whereIn('status', ['WAITING_CONFIRMATION', 'WAITING_PAYMENT', 'PENDING_PAYMENT'])
                ->count();
        }

        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $count += (int) DB::table('student_freelance_marketplace_orders')
                ->where('buyer_type', 'CLIENT')
                ->where('buyer_client_id', $clientId)
                ->whereIn('status', ['WAITING_PAYMENT', 'PENDING_PAYMENT', 'SUBMITTED_FOR_REVIEW'])
                ->count();
        }

        return $count;
    }

    private function countOpenTickets(string $table, string $ownerColumn, int $ownerId): int
    {
        if (! Schema::hasTable($table)
            || ! Schema::hasColumn($table, $ownerColumn)
            || ! Schema::hasColumn($table, 'status')) return 0;

        return (int) DB::table($table)
            ->where($ownerColumn, $ownerId)
            ->whereNotIn('status', ['RESOLVED', 'CLOSED', 'REJECTED', 'CANCELLED'])
            ->count();
    }

    private function count(): int
    {
        $identity = $this->identity();
        if (! $identity) return 0;

        return match ($this->portal) {
            'STUDENT' => $this->studentFeatureCount($this->feature, $identity),
            'CLIENT' => $this->clientFeatureCount($this->feature, $identity),
            'COMPANY' => $this->companyFeatureCount($this->feature, $identity),
            default => 0,
        };
    }

    private function label(): string
    {
        return match ($this->feature) {
            'messages' => 'pesan belum dibaca',
            'notifications' => 'notifikasi belum dibaca',
            'jobs' => $this->portal === 'COMPANY' ? 'lamaran perlu ditinjau' : 'lamaran aktif',
            'talent' => 'talenta tersimpan',
            'freelance' => $this->portal === 'CLIENT' ? 'permintaan menunggu respons mahasiswa' : 'pesanan freelance aktif',
            'offers' => 'penawaran menunggu jawaban',
            'projects' => 'pekerjaan perlu ditindaklanjuti',
            'orders' => 'pesanan perlu tindakan',
            'support' => 'laporan masih terbuka',
            default => 'item',
        };
    }

    public function render()
    {
        $count = 0;
        try {
            $count = $this->count();
        } catch (Throwable $exception) {
            // A missing optional legacy table must never break the portal sidebar.
            report($exception);
        }

        return view('livewire.shared.portal-navigation-badge', [
            'count' => $count,
            'label' => $this->label(),
            'tone' => in_array($this->feature, ['notifications'], true) ? 'notification'
                : (in_array($this->feature, ['messages'], true) ? 'message'
                    : (in_array($this->feature, ['talent'], true) ? 'collection' : 'action')),
        ]);
    }
}
