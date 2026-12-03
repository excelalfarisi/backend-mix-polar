<?php

namespace App\Services;

use App\Support\StudentProfilePhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for the student profile shown to every POLAR stakeholder.
 * Only data stored in the student's account and verified/completed POLAR activity is exposed.
 */
class StudentPublicProfileData
{
    public function build(string $studentId): array
    {
        abort_unless(Schema::hasTable('students') && Schema::hasTable('users'), 404);

        $record = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $studentId)
            ->where('u.role', 'STUDENT')
            ->first(['s.*', 'u.full_name', 'u.email', 'u.phone as user_phone']);

        abort_unless($record, 404, 'Profil mahasiswa tidak ditemukan.');

        $row = (array) $record;
        $details = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', $studentId)->first()
            : null;

        $documents = Schema::hasTable('student_documents')
            ? DB::table('student_documents')
                ->where('id_student', $studentId)
                ->orderByDesc('updated_at')
                ->orderByDesc('id_student_document')
                ->get()
            : collect();

        $cvDocument = $documents->first(fn ($document) => strtoupper((string) ($document->document_type ?? '')) === 'CV');
        $cvPath = trim((string) (($record->cv_url ?? '') ?: ($cvDocument->file_url ?? '')));
        $cvUrl = $cvPath !== '' ? route('freelancer.cv', ['student' => $studentId]) : null;
        $cvName = trim((string) ($cvDocument->file_name ?? ''));
        if ($cvName === '' && $cvPath !== '') {
            $cvName = basename((string) (parse_url($cvPath, PHP_URL_PATH) ?: $cvPath));
        }

        $portfolios = Schema::hasTable('student_portfolios')
            ? DB::table('student_portfolios')
                ->where('id_student', $studentId)
                ->where('publication_status', 'PUBLISHED')
                ->orderByDesc('updated_at')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($portfolio): array => $this->mapPortfolio($portfolio))
                ->all()
            : [];

        $skills = $this->skills($studentId, $portfolios);
        [$projects, $completedCount] = $this->projects($studentId);
        [$reviews, $reviewAverage, $reviewCount] = $this->reviews($studentId);

        $reputation = Schema::hasTable('student_freelance_reputations')
            ? DB::table('student_freelance_reputations')->where('id_student', $studentId)->first()
            : null;

        $program = $this->firstValue($row, ['program_study', 'study_program', 'program_name', 'prodi', 'major']);
        $semester = $this->firstValue($row, ['semester', 'current_semester', 'semester_number', 'semester_label']);
        $academicStatus = $this->firstValue($row, ['academic_status', 'status_akademik', 'student_status']);

        $student = [
            'id' => $studentId,
            'name' => trim((string) (($record->full_name ?? '') ?: ($record->name ?? 'Mahasiswa POLAR'))),
            'npm' => $this->firstValue($row, ['student_number']),
            'program' => $program,
            'institution' => $this->firstValue($row, ['institution', 'institution_name', 'university', 'campus_name']) ?: 'Politeknik Negeri Lampung',
            'academic_status' => $academicStatus,
            'semester' => $semester,
            'ipk' => $this->firstValue($row, ['ipk', 'gpa', 'grade_point_average']),
            'advisor' => $this->firstValue($row, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']),
            'email' => trim((string) ($record->email ?? '')),
            'phone' => trim((string) (($record->phone ?? '') ?: ($record->user_phone ?? ''))),
            'whatsapp' => trim((string) ($details->whatsapp_number ?? '')),
            'industry_email' => trim((string) ($details->industry_email ?? '')),
            'domicile' => trim((string) ($details->domicile ?? '')),
            'bio' => trim((string) (($details->bio ?? '') ?: ($record->bio ?? ''))),
            'photo_url' => StudentProfilePhoto::url($record->profile_photo ?? null, $studentId),
            'cv_url' => $cvUrl,
            'cv_name' => $cvName,
            'cv_status' => strtoupper((string) ($cvDocument->verification_status ?? '')),
        ];

        return [
            'student' => $student,
            'stats' => [
                'reputation_score' => $reputation ? (float) ($reputation->reputation_score ?? 0) : null,
                'completed_projects' => $completedCount,
                'portfolio_count' => count($portfolios),
                'rating' => $reviewAverage > 0 ? $reviewAverage : (float) ($reputation->average_rating ?? 0),
                'review_count' => $reviewCount > 0 ? $reviewCount : (int) ($reputation->review_count ?? 0),
            ],
            'skills' => $skills,
            'projects' => $projects,
            'portfolios' => $portfolios,
            'reviews' => $reviews,
        ];
    }

    private function mapPortfolio(object $portfolio): array
    {
        $technologies = collect(preg_split('/[,;\n]+/', (string) ($portfolio->tech_stack ?? '')) ?: [])
            ->map(fn ($value) => trim($value))
            ->filter()
            ->unique()
            ->take(12)
            ->values()
            ->all();

        return [
            'id' => (int) $portfolio->id_portfolio,
            'title' => (string) ($portfolio->title ?? 'Portofolio'),
            'category' => (string) ($portfolio->category ?? ''),
            'execution_type' => (string) ($portfolio->execution_type ?? ''),
            'client_name' => (string) ($portfolio->client_name ?? ''),
            'period_label' => (string) ($portfolio->period_label ?? ''),
            'summary' => (string) ($portfolio->summary ?? ''),
            'responsibilities' => (string) ($portfolio->responsibilities ?? ''),
            'tech_stack' => (string) ($portfolio->tech_stack ?? ''),
            'technologies' => $technologies,
            'thumbnail_url' => ! empty($portfolio->thumbnail_path)
                ? route('freelancer.portfolio-thumbnail', ['portfolio' => $portfolio->id_portfolio])
                : null,
            'figma_url' => (string) ($portfolio->figma_url ?? ''),
            'github_url' => (string) ($portfolio->github_url ?? ''),
            'demo_url' => (string) ($portfolio->demo_url ?? ''),
            'review_score' => $portfolio->review_score !== null ? (float) $portfolio->review_score : null,
        ];
    }

    private function skills(string $studentId, array $portfolios): array
    {
        $names = collect();

        if (Schema::hasTable('student_skills') && Schema::hasTable('skills')
            && Schema::hasColumn('student_skills', 'id_student') && Schema::hasColumn('student_skills', 'id_skill')
            && Schema::hasColumn('skills', 'id_skill') && Schema::hasColumn('skills', 'name')) {
            $names = DB::table('student_skills as ss')
                ->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
                ->where('ss.id_student', $studentId)
                ->orderBy('sk.name')
                ->pluck('sk.name');
        }

        $portfolioSkills = collect($portfolios)->flatMap(fn (array $portfolio) => $portfolio['technologies'] ?? []);

        return $names->merge($portfolioSkills)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique(fn ($value) => mb_strtolower($value))
            ->sort()
            ->values()
            ->all();
    }

    /** @return array{0: array<int,array<string,mixed>>, 1: int} */
    private function projects(string $studentId): array
    {
        $items = collect();
        $completedCount = 0;

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'id_student') && Schema::hasColumn('orders', 'status')) {
            $legacyQuery = DB::table('orders as o')->where('o.id_student', $studentId)->where('o.status', 'COMPLETED');
            $titleParts = [];
            $partnerParts = [];

            if (Schema::hasTable('customer_offers') && Schema::hasColumn('customer_offers', 'id_offer') && Schema::hasColumn('orders', 'id_offer')) {
                $legacyQuery->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer');
                if (Schema::hasColumn('customer_offers', 'title')) $titleParts[] = 'offer.title';
            }
            if (Schema::hasTable('gigs') && Schema::hasColumn('gigs', 'id_gig') && Schema::hasColumn('orders', 'id_gig')) {
                $legacyQuery->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig');
                if (Schema::hasColumn('gigs', 'title')) $titleParts[] = 'gig.title';
            }
            if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'id_client') && Schema::hasColumn('orders', 'id_client')) {
                $legacyQuery->leftJoin('clients as client', 'client.id_client', '=', 'o.id_client');
                if (Schema::hasColumn('clients', 'client_name')) $partnerParts[] = 'client.client_name';
            }
            if (Schema::hasTable('order_project_metadata') && Schema::hasColumn('order_project_metadata', 'id_order')) {
                $legacyQuery->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order');
                if (Schema::hasColumn('order_project_metadata', 'project_summary')) $titleParts[] = 'meta.project_summary';
            }

            $legacyQuery->select(['o.id_order', 'o.updated_at']);
            if (Schema::hasColumn('orders', 'created_at')) $legacyQuery->addSelect('o.created_at');
            if (Schema::hasTable('order_project_metadata') && Schema::hasColumn('order_project_metadata', 'project_code')) $legacyQuery->addSelect('meta.project_code');
            if (Schema::hasTable('order_project_metadata') && Schema::hasColumn('order_project_metadata', 'project_channel')) $legacyQuery->addSelect('meta.project_channel');
            $titleSql = $titleParts ? 'COALESCE('.implode(', ', $titleParts).", 'Proyek kemitraan POLAR') as project_title" : "'Proyek kemitraan POLAR' as project_title";
            $partnerSql = $partnerParts ? 'COALESCE('.implode(', ', $partnerParts).", 'Mitra POLAR') as project_partner" : "'Mitra POLAR' as project_partner";
            $legacyQuery->selectRaw($titleSql);
            $legacyQuery->selectRaw($partnerSql);

            $legacyRows = $legacyQuery->orderByDesc('o.updated_at')->get();
            $completedCount += $legacyRows->count();
            foreach ($legacyRows as $row) {
                $items->push([
                    'key' => 'legacy-'.$row->id_order,
                    'title' => (string) $row->project_title,
                    'code' => (string) (($row->project_code ?? '') ?: ('PRJ-'.str_pad((string) $row->id_order, 4, '0', STR_PAD_LEFT))),
                    'partner' => (string) ($row->project_partner ?? 'Mitra POLAR'),
                    'date' => $row->updated_at ?? $row->created_at ?? null,
                    'channel' => (string) ($row->project_channel ?? 'Kemitraan / Freelance'),
                ]);
            }
        }

        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'seller_student_id')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'status')) {
            $marketQuery = DB::table('student_freelance_marketplace_orders as mo')
                ->where('mo.seller_student_id', $studentId)
                ->where('mo.status', 'COMPLETED');

            $partnerParts = [];
            if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'id_client') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
                $marketQuery->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id');
                if (Schema::hasColumn('clients', 'client_name')) $partnerParts[] = 'buyer_client.client_name';
            }
            if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'id_company') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_company_id')) {
                $marketQuery->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id');
                if (Schema::hasColumn('companies', 'company_name')) $partnerParts[] = 'buyer_company.company_name';
            }
            if (Schema::hasTable('students') && Schema::hasColumn('students', 'id_student') && Schema::hasColumn('students', 'id_user') && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_student_id')) {
                $marketQuery->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id');
                if (Schema::hasColumn('students', 'name')) $partnerParts[] = 'buyer_student.name';
                if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_user')) {
                    $marketQuery->leftJoin('users as buyer_user', 'buyer_user.id_user', '=', 'buyer_student.id_user');
                    if (Schema::hasColumn('users', 'full_name')) $partnerParts[] = 'buyer_user.full_name';
                }
            }

            $marketQuery->select(['mo.id_marketplace_order', 'mo.order_code', 'mo.service_title', 'mo.updated_at']);
            if (Schema::hasColumn('student_freelance_marketplace_orders', 'completed_at')) $marketQuery->addSelect('mo.completed_at');
            $partnerSql = $partnerParts ? 'COALESCE('.implode(', ', $partnerParts).", 'Pengguna POLAR') as project_partner" : "'Pengguna POLAR' as project_partner";
            $marketQuery->selectRaw($partnerSql);

            $marketRows = Schema::hasColumn('student_freelance_marketplace_orders', 'completed_at')
                ? $marketQuery->orderByDesc('mo.completed_at')->orderByDesc('mo.updated_at')->get()
                : $marketQuery->orderByDesc('mo.updated_at')->get();
            $completedCount += $marketRows->count();
            foreach ($marketRows as $row) {
                $items->push([
                    'key' => 'market-'.$row->id_marketplace_order,
                    'title' => (string) ($row->service_title ?? 'Proyek Freelance'),
                    'code' => (string) ($row->order_code ?? ''),
                    'partner' => (string) ($row->project_partner ?? 'Pengguna POLAR'),
                    'date' => $row->completed_at ?? $row->updated_at ?? null,
                    'channel' => 'Freelance Marketplace',
                ]);
            }
        }

        $sorted = $items->sortByDesc(fn (array $item) => (string) ($item['date'] ?? ''))->take(40)->values()->all();

        return [$sorted, $completedCount];
    }

    /** @return array{0: array<int,array<string,mixed>>, 1: float, 2: int} */
    private function reviews(string $studentId): array
    {
        $reviews = collect();
        $ratingSum = 0.0;
        $ratingCount = 0;

        if (Schema::hasTable('student_freelance_marketplace_reviews')
            && Schema::hasColumn('student_freelance_marketplace_reviews', 'seller_student_id')
            && Schema::hasColumn('student_freelance_marketplace_reviews', 'rating')) {
            $base = DB::table('student_freelance_marketplace_reviews as r')
                ->where('r.seller_student_id', $studentId);
            if (Schema::hasColumn('student_freelance_marketplace_reviews', 'is_visible')) $base->where('r.is_visible', 1);
            $aggregate = (clone $base)->selectRaw('COUNT(*) as total, AVG(r.rating) as average')->first();
            $ratingCount += (int) ($aggregate->total ?? 0);
            $ratingSum += (float) ($aggregate->average ?? 0) * (int) ($aggregate->total ?? 0);

            if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_user') && Schema::hasColumn('users', 'full_name') && Schema::hasColumn('student_freelance_marketplace_reviews', 'reviewer_user_id')) $base->leftJoin('users as reviewer', 'reviewer.id_user', '=', 'r.reviewer_user_id');
            if (Schema::hasTable('student_freelance_marketplace_orders') && Schema::hasColumn('student_freelance_marketplace_reviews', 'marketplace_order_id')) $base->leftJoin('student_freelance_marketplace_orders as order_row', 'order_row.id_marketplace_order', '=', 'r.marketplace_order_id');
            $select = ['r.rating'];
            if (Schema::hasColumn('student_freelance_marketplace_reviews', 'comment')) $select[] = 'r.comment';
            else $select[] = DB::raw('NULL as comment');
            if (Schema::hasColumn('student_freelance_marketplace_reviews', 'created_at')) $select[] = 'r.created_at';
            else $select[] = DB::raw('NULL as created_at');
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'full_name') && Schema::hasColumn('student_freelance_marketplace_reviews', 'reviewer_user_id')) $select[] = 'reviewer.full_name as reviewer_name';
            if (Schema::hasTable('student_freelance_marketplace_orders') && Schema::hasColumn('student_freelance_marketplace_reviews', 'marketplace_order_id')) $select[] = 'order_row.service_title as context_title';
            if (Schema::hasColumn('student_freelance_marketplace_reviews', 'buyer_type')) $select[] = 'r.buyer_type';
            if (Schema::hasColumn('student_freelance_marketplace_reviews', 'created_at')) $base->orderByDesc('r.created_at');
            foreach ($base->limit(30)->get($select) as $review) {
                $reviews->push([
                    'reviewer' => (string) ($review->reviewer_name ?? 'Pengguna POLAR'),
                    'title' => (string) ($review->context_title ?? 'Proyek POLAR'),
                    'rating' => (int) ($review->rating ?? 0),
                    'comment' => (string) ($review->comment ?? ''),
                    'date' => $review->created_at ?? null,
                ]);
            }
        }

        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'id_student') && Schema::hasColumn('reviews', 'rating')) {
            $legacyBase = DB::table('reviews as r')->where('r.id_student', $studentId);
            $aggregate = (clone $legacyBase)->selectRaw('COUNT(*) as total, AVG(r.rating) as average')->first();
            $ratingCount += (int) ($aggregate->total ?? 0);
            $ratingSum += (float) ($aggregate->average ?? 0) * (int) ($aggregate->total ?? 0);

            if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_user') && Schema::hasColumn('users', 'full_name') && Schema::hasColumn('reviews', 'id_user')) $legacyBase->leftJoin('users as reviewer', 'reviewer.id_user', '=', 'r.id_user');
            $select = ['r.rating'];
            $select[] = Schema::hasColumn('reviews', 'review') ? 'r.review as comment' : DB::raw('NULL as comment');
            $select[] = Schema::hasColumn('reviews', 'created_at') ? 'r.created_at' : DB::raw('NULL as created_at');
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'full_name') && Schema::hasColumn('reviews', 'id_user')) $select[] = 'reviewer.full_name as reviewer_name';
            if (Schema::hasColumn('reviews', 'created_at')) $legacyBase->orderByDesc('r.created_at');
            foreach ($legacyBase->limit(30)->get($select) as $review) {
                $reviews->push([
                    'reviewer' => (string) ($review->reviewer_name ?? 'Pengguna POLAR'),
                    'title' => 'Proyek Kemitraan',
                    'rating' => (int) ($review->rating ?? 0),
                    'comment' => (string) ($review->comment ?? ''),
                    'date' => $review->created_at ?? null,
                ]);
            }
        }

        $reviews = $reviews->sortByDesc(fn (array $review) => (string) ($review['date'] ?? ''))->take(30)->values()->all();
        $average = $ratingCount > 0 ? round($ratingSum / $ratingCount, 2) : 0.0;

        return [$reviews, $average, $ratingCount];
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }
}
