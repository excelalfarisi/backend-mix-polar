<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ProjectHistory extends Component
{
    public string $search = '';
    public string $channel = 'all';
    public string $sort = 'recent';

    private function studentId(): ?string
    {
        if (Auth::check()) {
            abort_unless((Auth::user()->role ?? null) === 'STUDENT', 403);
            $id = DB::table('students')->where('id_user', Auth::id())->value('id_student');
            return $id !== null && $id !== '' ? (string) $id : null;
        }
        if (app()->environment('local')) {
            $id = DB::table('students')->join('users', 'users.id_user', '=', 'students.id_user')
                ->where('users.email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('users.role', 'STUDENT')->value('students.id_student');
            return $id !== null && $id !== '' ? (string) $id : null;
        }
        return null;
    }

    public function setChannel(string $channel): void
    {
        if (in_array($channel, ['all', 'industry', 'mbkm'], true)) $this->channel = $channel;
    }

    public function render()
    {
        $studentId = $this->studentId();
        abort_unless($studentId, 403);

        $query = DB::table('orders as o')
            ->join('clients as c', 'c.id_client', '=', 'o.id_client')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order')
            ->leftJoin('reviews as r', 'r.id_order', '=', 'o.id_order')
            ->where('o.id_student', $studentId)->where('o.status', 'COMPLETED')
            ->select(['o.id_order', 'o.price', 'o.updated_at', 'c.client_name', 'meta.project_code', 'meta.project_channel', 'meta.project_summary', 'r.rating', 'r.review'])
            ->selectRaw("COALESCE(offer.title, gig.title, 'Proyek freelance') AS project_title")
            ->selectSub(DB::table('payments as p')->select('p.status')->whereColumn('p.id_order', 'o.id_order')->orderByDesc('p.id_payment')->limit(1), 'payment_status');

        if ($this->channel === 'industry') $query->where('meta.project_channel', 'INDUSTRY');
        if ($this->channel === 'mbkm') $query->where('meta.project_channel', 'MBKM');
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($where) use ($term) {
                $where->where('offer.title', 'like', '%'.$term.'%')
                    ->orWhere('gig.title', 'like', '%'.$term.'%')
                    ->orWhere('c.client_name', 'like', '%'.$term.'%')
                    ->orWhere('meta.project_code', 'like', '%'.$term.'%');
            });
        }
        $query->orderBy('o.updated_at', $this->sort === 'oldest' ? 'asc' : 'desc');
        $legacyProjects = $query->get()->map(function ($row) {
            $row->is_marketplace = false;
            $row->project_code = $row->project_code ?: 'PRJ-'.str_pad((string) $row->id_order, 4, '0', STR_PAD_LEFT);
            $row->amount_label = 'Rp '.number_format((float) $row->price, 0, ',', '.');
            $row->completed_label = $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->locale('id')->translatedFormat('d M Y') : '—';
            $row->channel_label = match ($row->project_channel) { 'INDUSTRY' => 'Mitra Industri', 'MBKM' => 'Proyek MBKM Mandiri', default => 'Kemitraan / Freelance' };
            return $row;
        });

        $marketplaceProjects = collect();
        $marketplaceCount = 0;
        $marketplaceTotal = 0;
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('student_freelance_marketplace_payments')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $latestMarketplacePayment = DB::table('student_freelance_marketplace_payments as mp')
                ->select('mp.status')
                ->whereColumn('mp.marketplace_order_id', 'mo.id_marketplace_order')
                ->orderByDesc('mp.id_marketplace_payment')
                ->limit(1);

            $marketplaceCount = DB::table('student_freelance_marketplace_orders')
                ->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count();
            $marketplaceTotal = (float) DB::table('student_freelance_marketplace_orders')
                ->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->sum('amount');

            if ($this->channel === 'all') {
            $marketplaceQuery = DB::table('student_freelance_marketplace_orders as mo')
                ->leftJoin('students as buyer_student', 'buyer_student.id_student', '=', 'mo.buyer_student_id')
                ->leftJoin('users as buyer_student_user', 'buyer_student_user.id_user', '=', 'buyer_student.id_user')
                ->leftJoin('companies as buyer_company', 'buyer_company.id_company', '=', 'mo.buyer_company_id')
                ->leftJoin('clients as buyer_client', 'buyer_client.id_client', '=', 'mo.buyer_client_id')
                ->where('mo.seller_student_id', $studentId)
                ->where('mo.status', 'COMPLETED')
                ->selectRaw('mo.id_marketplace_order AS id_order')
                ->selectRaw('mo.amount AS price')
                ->selectRaw('mo.updated_at AS updated_at')
                ->selectRaw("COALESCE(buyer_client.client_name, buyer_company.company_name, buyer_student.name, buyer_student_user.full_name, 'Pemesan POLAR') AS client_name")
                ->selectRaw('mo.order_code AS project_code')
                ->selectRaw("'MARKETPLACE' AS project_channel")
                ->selectRaw('mo.service_title AS project_title')
                ->selectSub($latestMarketplacePayment, 'payment_status');

            if (Schema::hasTable('student_freelance_marketplace_reviews')) {
                $marketplaceQuery->leftJoin('student_freelance_marketplace_reviews as marketplace_review', function ($join): void {
                    $join->on('marketplace_review.marketplace_order_id', '=', 'mo.id_marketplace_order')
                        ->where('marketplace_review.is_visible', 1);
                })->addSelect('marketplace_review.rating as rating', 'marketplace_review.comment as review');
            } else {
                $marketplaceQuery->selectRaw('NULL AS rating')->selectRaw('NULL AS review');
            }

            if ($term !== '') {
                $marketplaceQuery->where(function ($where) use ($term) {
                    $where->where('mo.service_title', 'like', '%'.$term.'%')
                        ->orWhere('mo.order_code', 'like', '%'.$term.'%')
                        ->orWhere('buyer_client.client_name', 'like', '%'.$term.'%')
                        ->orWhere('buyer_company.company_name', 'like', '%'.$term.'%')
                        ->orWhere('buyer_student.name', 'like', '%'.$term.'%');
                });
            }

            $marketplaceProjects = $marketplaceQuery->get()->map(function ($row) {
                $row->is_marketplace = true;
                $row->amount_label = 'Rp '.number_format((float) $row->price, 0, ',', '.');
                $row->completed_label = $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->locale('id')->translatedFormat('d M Y') : '—';
                $row->channel_label = 'Freelance Marketplace';
                return $row;
            });
            }
        }

        $projects = $legacyProjects->concat($marketplaceProjects);
        $projects = $this->sort === 'oldest'
            ? $projects->sortBy('updated_at')->values()
            : $projects->sortByDesc('updated_at')->values();

        $allCount = DB::table('orders')->where('id_student', $studentId)->where('status', 'COMPLETED')->count() + $marketplaceCount;
        $industryCount = DB::table('orders as o')->leftJoin('order_project_metadata as m', 'm.id_order', '=', 'o.id_order')
            ->where('o.id_student', $studentId)->where('o.status', 'COMPLETED')->where('m.project_channel', 'INDUSTRY')->count();
        $mbkmCount = DB::table('orders as o')->leftJoin('order_project_metadata as m', 'm.id_order', '=', 'o.id_order')
            ->where('o.id_student', $studentId)->where('o.status', 'COMPLETED')->where('m.project_channel', 'MBKM')->count();
        $completedTotal = (float) DB::table('orders')->where('id_student', $studentId)->where('status', 'COMPLETED')->sum('price') + $marketplaceTotal;

        return view('livewire.student.project-history', compact('projects', 'allCount', 'industryCount', 'mbkmCount', 'completedTotal'))
            ->layout('layouts.student', ['activeMenu' => 'projects', 'pageTitle' => 'Riwayat Pengerjaan Jasa']);
    }
}
