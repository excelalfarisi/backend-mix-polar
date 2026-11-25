<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class CustomerServiceBadge extends Component
{
    use ResolvesAdmin;

    public function render()
    {
        $this->requireAdmin();
        $count = 0;

        if (Schema::hasTable('conversations') && Schema::hasTable('messages')
            && Schema::hasColumn('conversations', 'context_type')) {
            $count = (int) DB::table('messages as m')
                ->join('conversations as c', 'c.id_conversation', '=', 'm.id_conversation')
                ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                ->where('c.context_type', 'CUSTOMER_SERVICE')
                ->where('sender.role', '<>', 'ADMIN')
                ->whereNull('m.read_at')
                ->count();
        }

        return view('livewire.admin.customer-service-badge', compact('count'));
    }
}
