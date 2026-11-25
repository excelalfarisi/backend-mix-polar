<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_freelance_offers')
            || ! Schema::hasTable('students')
            || ! Schema::hasTable('companies')
            || ! Schema::hasTable('notifications')) {
            return;
        }

        $columns = Schema::getColumnListing('notifications');
        if (! in_array('id_user', $columns, true)
            || ! in_array('title', $columns, true)
            || ! in_array('message', $columns, true)) {
            return;
        }

        $offers = DB::table('company_freelance_offers as fo')
            ->join('students as s', 's.id_student', '=', 'fo.id_student')
            ->join('companies as c', 'c.id_company', '=', 'fo.id_company')
            ->where('fo.status', 'SENT')
            ->orderBy('fo.id_freelance_offer')
            ->get([
                'fo.id_freelance_offer', 'fo.offer_code', 'fo.project_title', 'fo.budget_amount',
                'fo.sent_at', 'fo.created_at', 's.id_user', 'c.company_name',
            ]);

        foreach ($offers as $offer) {
            $code = (string) $offer->offer_code;
            $message = 'Kamu menerima penawaran proyek "'.$offer->project_title.'" dengan nilai Rp '
                .number_format((float) $offer->budget_amount, 0, ',', '.')
                .'. Kode '.$code.'. Buka Penawaran Kerja & Proyek untuk memeriksa ruang lingkup, deliverables, milestone, dan ketentuan kontrak.';

            $alreadyExists = false;
            if (in_array('type', $columns, true)) {
                $alreadyExists = DB::table('notifications')
                    ->where('id_user', (int) $offer->id_user)
                    ->where('type', 'FREELANCE_OFFER')
                    ->where('message', 'like', '%'.addcslashes($code, '%_\\').'%')
                    ->exists();
            } else {
                $alreadyExists = DB::table('notifications')
                    ->where('id_user', (int) $offer->id_user)
                    ->where('message', 'like', '%'.addcslashes($code, '%_\\').'%')
                    ->exists();
            }

            if ($alreadyExists) {
                continue;
            }

            $sentAt = $offer->sent_at ?: $offer->created_at ?: now();
            $row = [
                'id_user' => (int) $offer->id_user,
                'title' => 'Penawaran proyek freelance dari '.$offer->company_name,
                'message' => $message,
                'type' => 'FREELANCE_OFFER',
                'is_read' => 0,
                'read_at' => null,
                'created_at' => $sentAt,
                'updated_at' => now(),
            ];

            DB::table('notifications')->insert(array_intersect_key($row, array_flip($columns)));
        }
    }

    public function down(): void
    {
        // Keep notification history; rolling back must not erase messages already delivered.
    }
};
