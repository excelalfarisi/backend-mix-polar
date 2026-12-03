<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_legal_documents')) {
            return;
        }

        $public = Storage::disk('public');
        $private = Storage::disk('local');

        DB::table('company_legal_documents')
            ->orderBy('id_company_document')
            ->chunk(100, function ($documents) use ($public, $private): void {
                foreach ($documents as $document) {
                    $path = ltrim(str_replace('\\', '/', (string) ($document->document_url ?? '')), '/');
                    $prefix = 'company-legal-documents/'.(int) $document->id_company.'/';
                    if ($path !== '' && str_starts_with($path, $prefix) && ! str_contains($path, '../')) {
                        try {
                            if ($public->exists($path) && ! $private->exists($path)) {
                                $contents = $public->get($path);
                                if ($private->put($path, $contents)) {
                                    $public->delete($path);
                                }
                            } elseif ($public->exists($path) && $private->exists($path)) {
                                $public->delete($path);
                            }
                        } catch (\Throwable $exception) {
                            report($exception);
                        }
                    }

                    if (! empty($document->document_url)) {
                        DB::table('company_legal_documents')
                            ->where('id_company_document', $document->id_company_document)
                            ->update([
                                'verification_status' => 'PUBLISHED',
                                'updated_at' => now(),
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Intentionally irreversible: published legal files should not be moved back
        // to the public web directory or returned to the Admin-approval queue.
    }
};
