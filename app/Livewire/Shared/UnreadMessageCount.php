<?php

namespace App\Livewire\Shared;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class UnreadMessageCount extends Component
{
    public string $portal = '';

    public function mount(string $portal): void
    {
        $portal = strtoupper(trim($portal));
        abort_unless(in_array($portal, ['STUDENT', 'CLIENT', 'COMPANY'], true), 404);

        $this->portal = $portal;
    }

    private function currentUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (strtoupper((string) ($user->role ?? '')) !== $this->portal) {
                return null;
            }

            $id = $user->id_user ?? $user->getAuthIdentifier();
            return $id ? (int) $id : null;
        }

        if (! app()->environment('local')) {
            return null;
        }

        $email = match ($this->portal) {
            'STUDENT' => config('polar.demo_student_email', 'demo.student@polar.test'),
            'CLIENT' => config('polar.demo_client_email', 'demo.project.pahawang@polar.test'),
            'COMPANY' => config('polar.demo_company_email', 'demo.company.telkom@polar.test'),
        };

        $id = DB::table('users')
            ->where('email', $email)
            ->where('role', $this->portal)
            ->value('id_user');

        return $id ? (int) $id : null;
    }

    private function unreadCount(?int $userId): int
    {
        if (! $userId
            || ! Schema::hasTable('messages')
            || ! Schema::hasTable('conversation_participants')
            || ! Schema::hasColumn('messages', 'id_conversation')
            || ! Schema::hasColumn('messages', 'id_user')
            || ! Schema::hasColumn('messages', 'read_at')
            || ! Schema::hasColumn('messages', 'id_message')
            || ! Schema::hasColumn('conversation_participants', 'id_conversation')
            || ! Schema::hasColumn('conversation_participants', 'id_user')) {
            return 0;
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

    public function render()
    {
        return view('livewire.shared.unread-message-count', [
            'unreadCount' => $this->unreadCount($this->currentUserId()),
        ]);
    }
}
