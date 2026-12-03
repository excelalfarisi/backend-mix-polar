<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\StudentProfilePhoto;
use Livewire\Component;

class Dashboard extends Component
{
    use ResolvesClient;

    public string $search = '';

    private function ordersQuery(int $clientId)
    {
        $query = DB::table('orders as o')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->leftJoin('students as s', 's.id_student', '=', 'o.id_student')
            ->leftJoin('users as u', 'u.id_user', '=', 's.id_user')
            ->where('o.id_client', $clientId);

        $query->select([
            'o.id_order', 'o.id_client', 'o.id_student', 'o.price', 'o.deadline', 'o.status', 'o.created_at',
            's.name as student_name', 'u.full_name as student_full_name',
        ])->selectRaw("COALESCE(offer.title, gig.title, CONCAT('Pesanan #', o.id_order)) as title");

        if (Schema::hasTable('order_project_metadata')) {
            $query->leftJoin('order_project_metadata as meta', 'meta.id_order', '=', 'o.id_order')
                ->addSelect('meta.project_code');
        } else {
            $query->addSelect(DB::raw('NULL as project_code'));
        }

        return $query;
    }

    private function services(): array
    {
        if (! Schema::hasTable('gigs')) return [];

        $query = DB::table('gigs as g');
        if (Schema::hasColumn('gigs', 'id_student') && Schema::hasTable('students')) {
            $query->leftJoin('students as s', 's.id_student', '=', 'g.id_student')
                ->leftJoin('users as u', 'u.id_user', '=', 's.id_user');
        }
        $select = ['g.id_gig', 'g.title', 'g.description'];
        foreach (['id_student', 'status', 'price', 'price_min', 'price_max', 'category', 'created_at'] as $column) {
            if (Schema::hasColumn('gigs', $column)) $select[] = 'g.'.$column;
        }
        if (Schema::hasTable('students') && Schema::hasColumn('gigs', 'id_student')) {
            $select[] = 's.name as student_name';
            $select[] = 'u.full_name as student_full_name';
            if (Schema::hasColumn('students', 'student_number')) $select[] = 's.student_number';
            if (Schema::hasColumn('students', 'profile_photo')) $select[] = 's.profile_photo as student_profile_photo';
        }
        if (Schema::hasColumn('gigs', 'status')) {
            $query->whereNotIn('g.status', ['DRAFT', 'REJECTED', 'ARCHIVED', 'INACTIVE']);
        }
        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($where) use ($term) {
                $where->where('g.title', 'like', $term)->orWhere('g.description', 'like', $term);
                if (Schema::hasColumn('gigs', 'category')) $where->orWhere('g.category', 'like', $term);
            });
        }
        return $query->orderByDesc('g.id_gig')->limit(4)->get($select)->map(function ($row): array {
            $data = (array) $row;
            $data['student_photo_url'] = ! empty($data['id_student'])
                ? StudentProfilePhoto::url($data['student_profile_photo'] ?? null, $data['id_student'])
                : null;
            return $data;
        })->all();
    }

    public function render()
    {
        $client = $this->clientContext();
        $orders = collect();
        $payments = collect();
        $activeCount = $completedCount = $talentCount = $escrowAmount = $pendingPayment = 0;
        $unreadMessages = $unreadNotifications = 0;
        $latestTransactions = collect();

        if ($client) {
            if (Schema::hasTable('orders')) {
                $base = $this->ordersQuery($client['id']);
                $orders = (clone $base)->orderByDesc('o.updated_at')->limit(5)->get();
                $activeCount = (clone $base)->whereIn('o.status', ['IN_PROGRESS', 'ACTIVE', 'PROCESSING', 'REVISION', 'WAITING_CONFIRMATION'])->count();
                $completedCount = (clone $base)->whereIn('o.status', ['COMPLETED', 'FINISHED'])->count();
                $talentCount = (int) (clone $base)->distinct('o.id_student')->count('o.id_student');
            }
            if (Schema::hasTable('payments') && Schema::hasTable('orders')) {
                $paymentBase = DB::table('payments as p')->join('orders as o', 'o.id_order', '=', 'p.id_order')->where('o.id_client', $client['id']);
                $latestTransactions = (clone $paymentBase)->orderByDesc('p.id_payment')->limit(5)->get([
                    'p.id_payment', 'p.id_order', 'p.status', 'p.amount', 'p.payment_method', 'p.paid_at',
                ]);
                $escrowAmount = (float) (clone $paymentBase)->whereIn('p.status', ['HELD', 'ESCROWED'])->sum('p.amount');
                $pendingPayment = (float) (clone $paymentBase)->whereIn('p.status', ['PENDING', 'WAITING_PAYMENT'])->sum('p.amount');
            }
            if (Schema::hasTable('messages') && Schema::hasTable('conversation_participants')) {
                $unreadMessages = DB::table('conversation_participants as cp')
                    ->join('messages as m', 'm.id_conversation', '=', 'cp.id_conversation')
                    ->where('cp.id_user', $client['user_id'])->where('m.id_user', '<>', $client['user_id'])
                    ->whereNull('m.read_at')->count();
            }
            if (Schema::hasTable('notifications')) {
                $unreadMessages = (int) $unreadMessages;
                $unreadNotifications = DB::table('notifications')->where('id_user', $client['user_id'])->where('is_read', 0)->count();
            }
        }

        if ($client) $client['escrow_amount'] = $escrowAmount;

        return view('livewire.client.dashboard', [
            'client' => $client,
            'orders' => $orders,
            'services' => $this->services(),
            'activeCount' => $activeCount,
            'completedCount' => $completedCount,
            'talentCount' => $talentCount,
            'escrowAmount' => $escrowAmount,
            'pendingPayment' => $pendingPayment,
            'latestTransactions' => $latestTransactions,
            'unreadMessages' => $unreadMessages,
            'unreadNotifications' => $unreadNotifications,
        ])->layout('layouts.client', ['activeMenu' => 'home', 'pageTitle' => 'Beranda Klien', 'clientData' => $client ?? []]);
    }
}
