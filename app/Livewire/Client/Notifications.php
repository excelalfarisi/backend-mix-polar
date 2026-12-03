<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Notifications extends Component
{
    use ResolvesClient;

    public string $filter = 'all';
    public string $search = '';

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'unread', 'orders', 'messages', 'system'], true)) $this->filter = $filter;
    }

    public function markRead(int $notificationId): void
    {
        $client = $this->clientContext(); abort_unless($client, 403);
        abort_unless(Schema::hasTable('notifications'), 503);
        $query = DB::table('notifications')->where('id_user', $client['user_id']);
        $idColumn = Schema::hasColumn('notifications', 'id_notification') ? 'id_notification' : 'id';
        $values = ['is_read' => 1];
        if (Schema::hasColumn('notifications', 'read_at')) $values['read_at'] = now();
        if (Schema::hasColumn('notifications', 'updated_at')) $values['updated_at'] = now();
        $query->where($idColumn, $notificationId)->update($values);
    }

    public function openNotification(int $notificationId): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless(Schema::hasTable('notifications'), 503);
        $notification = DB::table('notifications')
            ->where('id_user', $client['user_id'])
            ->where('id_notification', $notificationId)
            ->first();
        abort_unless($notification, 404, 'Notifikasi tidak ditemukan pada akun ini.');

        $values = ['is_read' => 1];
        if (Schema::hasColumn('notifications', 'read_at')) $values['read_at'] = now();
        if (Schema::hasColumn('notifications', 'updated_at')) $values['updated_at'] = now();
        DB::table('notifications')->where('id_notification', $notificationId)->where('id_user', $client['user_id'])->update($values);

        $type = strtoupper((string) ($notification->type ?? ''));
        $url = ! empty($notification->action_url) ? (string) $notification->action_url : null;
        if (! $url) {
            $url = match (true) {
                str_contains($type, 'FREELANCE'), str_contains($type, 'MARKETPLACE'), str_contains($type, 'ORDER'), str_contains($type, 'PAYMENT')
                    => route('client.freelance', ['tab' => 'orders']),
                str_contains($type, 'MESSAGE') => route('client.messages'),
                default => route('client.dashboard'),
            };
        }
        $this->redirect($url, navigate: true);
    }

    public function markAllRead(): void
    {
        $client = $this->clientContext(); abort_unless($client, 403);
        if (! Schema::hasTable('notifications')) return;
        $values = ['is_read' => 1];
        if (Schema::hasColumn('notifications', 'read_at')) $values['read_at'] = now();
        if (Schema::hasColumn('notifications', 'updated_at')) $values['updated_at'] = now();
        DB::table('notifications')->where('id_user', $client['user_id'])->where('is_read', 0)->update($values);
    }

    public function render()
    {
        $client = $this->clientContext();
        $items = collect(); $unread = $total = 0;
        if ($client && Schema::hasTable('notifications')) {
            $base = DB::table('notifications')->where('id_user', $client['user_id']);
            $total = (clone $base)->count();
            $unread = (clone $base)->where('is_read', 0)->count();
            $query = clone $base;
            if ($this->filter === 'unread') $query->where('is_read', 0);
            elseif ($this->filter === 'orders') $query->whereIn('type', ['CLIENT_OFFER', 'STUDENT_ACCEPTED_OFFER', 'ORDER_STATUS', 'PAYMENT_STATUS', 'ORDER_REVISION', 'FREELANCE_NEGOTIATION_STARTED', 'FREELANCE_NEGOTIATION_OFFER', 'FREELANCE_AGREEMENT_STATUS', 'FREELANCE_MARKETPLACE_ACCEPTED', 'FREELANCE_MARKETPLACE_DECLINED', 'FREELANCE_DISPUTE_OPENED', 'FREELANCE_DISPUTE_APPEALED', 'FREELANCE_DISPUTE_RESOLVED']);
            elseif ($this->filter === 'messages') $query->whereIn('type', ['NEW_MESSAGE', 'FREELANCE_NEGOTIATION_MESSAGE']);
            elseif ($this->filter === 'system') $query->whereIn('type', ['SYSTEM', 'ADMIN', 'VERIFICATION']);
            if ($this->search !== '') $query->where(function ($q) { $q->where('title', 'like', '%'.$this->search.'%')->orWhere('message', 'like', '%'.$this->search.'%'); });
            $items = $query->orderByDesc('created_at')->limit(100)->get();
        }
        return view('livewire.client.notifications', compact('client', 'items', 'unread', 'total'))
            ->layout('layouts.client', ['activeMenu' => 'notifications', 'pageTitle' => 'Notifikasi', 'clientData' => $client ?? []]);
    }
}
