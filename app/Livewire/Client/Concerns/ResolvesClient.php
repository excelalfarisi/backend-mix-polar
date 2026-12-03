<?php

namespace App\Livewire\Client\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\ClientProfilePhoto;

trait ResolvesClient
{
    protected function clientContext(): ?array
    {
        if (! Schema::hasTable('clients') || ! Schema::hasTable('users')) {
            return null;
        }

        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'CLIENT', 403, 'Halaman ini hanya untuk akun klien.');
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $email = config('polar.demo_client_email', 'demo.project.pahawang@polar.test');
            $userId = DB::table('users')->where('email', $email)->where('role', 'CLIENT')->value('id_user');
        }

        if (! $userId) {
            return null;
        }

        $query = DB::table('clients as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId);

        $client = $query->first([
            'c.id_client', 'c.id_user', 'c.client_name', 'c.phone', 'c.profile_photo',
            'u.full_name', 'u.email', 'u.phone as user_phone',
        ]);

        if (! $client) {
            return null;
        }

        $escrowAmount = 0.0;
        if (Schema::hasTable('payments') && Schema::hasTable('orders') && Schema::hasColumn('payments', 'amount') && Schema::hasColumn('payments', 'status')) {
            $escrowAmount = (float) DB::table('payments as p')
                ->join('orders as o', 'o.id_order', '=', 'p.id_order')
                ->where('o.id_client', $client->id_client)
                ->whereIn('p.status', ['HELD', 'ESCROWED'])
                ->sum('p.amount');
        }

        return [
            'id' => (int) $client->id_client,
            'user_id' => (int) $client->id_user,
            'name' => (string) ($client->client_name ?: $client->full_name ?: 'Klien POLAR'),
            'pic_name' => (string) ($client->full_name ?: $client->client_name ?: 'Pengguna Klien'),
            'phone' => (string) ($client->phone ?: $client->user_phone ?: ''),
            'email' => (string) ($client->email ?? ''),
            'photo' => $client->profile_photo,
            'photo_url' => ClientProfilePhoto::url($client->profile_photo, $client->id_client),
            'escrow_amount' => $escrowAmount,
        ];
    }

    protected function clientNotification(int $userId, string $title, string $message, string $type = 'SYSTEM', ?string $actionUrl = null): void
    {
        if (! Schema::hasTable('notifications')) return;

        $values = [];
        foreach ([
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'action_url' => $actionUrl,
            'is_read' => 0,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ] as $column => $value) {
            if (Schema::hasColumn('notifications', $column)) $values[$column] = $value;
        }

        if (isset($values['id_user'], $values['title'], $values['message'])) {
            DB::table('notifications')->insert($values);
        }
    }
}
