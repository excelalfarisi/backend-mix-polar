<?php

namespace App\Livewire\Shared;

use App\Support\ClientProfilePhoto;
use App\Support\CompanyAccountPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class StakeholderPublicProfile extends Component
{
    public array $profile = [];

    public function mount(string $role, int $user): void
    {
        $role = strtolower(trim($role));
        abort_unless(in_array($role, ['client', 'company'], true), 404);
        abort_unless(Schema::hasTable('users'), 404);

        if ($role === 'client') {
            abort_unless(Schema::hasTable('clients'), 404);
            $clientColumns = [
                'c.id_client', 'c.client_name', 'c.phone', 'c.profile_photo', 'c.created_at',
                'u.full_name', 'u.email', 'u.phone as user_phone',
            ];
            if (Schema::hasColumn('clients', 'address')) {
                $clientColumns[] = 'c.address';
            }

            $record = DB::table('clients as c')
                ->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_user', $user)
                ->where('u.role', 'CLIENT')
                ->first($clientColumns);

            abort_unless($record, 404);
            $name = trim((string) ($record->client_name ?: $record->full_name ?: 'Klien POLAR'));
            $this->profile = [
                'role' => 'CLIENT',
                'role_label' => 'Akun Klien POLAR',
                'name' => $name,
                'subtitle' => 'Pemesan jasa dalam ekosistem POLAR',
                'photo_url' => ClientProfilePhoto::url($record->profile_photo, $record->id_client),
                'initials' => $this->initials(trim((string) ($record->full_name ?: $name))),
                'description' => 'Profil klien POLAR yang menampilkan identitas usaha dan informasi kontak yang tersimpan pada menu Akun.',
                'organization' => $name,
                'address' => trim((string) ($record->address ?? '')),
                'phone' => trim((string) ($record->phone ?: $record->user_phone ?: '')),
                'email' => trim((string) ($record->email ?? '')),
                'pic_name' => trim((string) ($record->full_name ?? '')),
                'pic_title' => '',
                'department' => '',
                'joined_at' => $record->created_at,
            ];
            return;
        }

        abort_unless(Schema::hasTable('companies'), 404);
        $companyQuery = DB::table('companies as c')->where('c.id_user', $user);
        if (Schema::hasTable('company_collaborators')) {
            $companyQuery->orWhereExists(function ($query) use ($user): void {
                $query->selectRaw('1')
                    ->from('company_collaborators as cc')
                    ->whereColumn('cc.id_company', 'c.id_company')
                    ->where('cc.id_user', $user)
                    ->where('cc.is_active', 1);
            });
        }
        $companyColumns = [
            'c.id_company',
            'c.company_name',
            'c.description',
            'c.address',
            'c.website',
            'c.logo',
            'c.created_at',
            'c.updated_at',
        ];
        // The public profile also displays the company's contact number.
        // Keep this conditional so the profile remains compatible with older schemas.
        if (Schema::hasColumn('companies', 'phone')) {
            $companyColumns[] = 'c.phone';
        }

        $company = $companyQuery
            ->select($companyColumns)
            ->orderByRaw('c.id_user = ? DESC', [$user])
            ->first();
        abort_unless($company, 404);

        $account = DB::table('users')
            ->where('id_user', $user)
            ->where('role', 'COMPANY')
            ->first(['full_name', 'email', 'phone']);
        abort_unless($account, 404);

        $profileDetails = null;
        if (Schema::hasTable('company_account_profiles')) {
            $profileDetails = DB::table('company_account_profiles')
                ->where('id_company', $company->id_company)
                ->where('id_user', $user)
                ->first(['profile_photo', 'recruiter_title', 'department']);
        }

        $name = trim((string) ($company->company_name ?: $account->full_name ?: 'Perusahaan POLAR'));
        $picPhotoUrl = $profileDetails
            ? CompanyAccountPhoto::url($profileDetails->profile_photo ?? null, $company->id_company, $user)
            : null;
        $storedLogoPath = trim((string) ($company->logo ?? ''));
        if ($storedLogoPath === '') {
            $companyLogoUrl = null;
        } elseif (preg_match('#^https?://#i', $storedLogoPath)) {
            $companyLogoUrl = $storedLogoPath;
        } else {
            $normalizedLogoPath = ltrim(str_replace('\\', '/', $storedLogoPath), '/');
            if (str_starts_with($normalizedLogoPath, 'storage/')) {
                $normalizedLogoPath = substr($normalizedLogoPath, strlen('storage/'));
            }

            if (str_starts_with($normalizedLogoPath, 'company-logos/'.(int) $company->id_company.'/')) {
                $logoVersion = substr(sha1($normalizedLogoPath.'|'.(string) $company->updated_at), 0, 16);
                $companyLogoUrl = route('company.logo.show', ['company' => (int) $company->id_company]).'?v='.$logoVersion;
            } else {
                // Legacy logo paths still use the original public-storage URL.
                $companyLogoUrl = asset('storage/'.$normalizedLogoPath).'?v='.substr(sha1($normalizedLogoPath.'|'.(string) $company->updated_at), 0, 16);
            }
        }
        $photoUrl = $companyLogoUrl ?: $picPhotoUrl;

        $legalDocuments = [];
        if (Schema::hasTable('company_legal_documents')) {
            $legalDocuments = DB::table('company_legal_documents')
                ->where('id_company', $company->id_company)
                ->whereNotNull('document_url')
                ->orderBy('document_type')
                ->get(['id_company_document', 'document_type', 'document_number', 'valid_until'])
                ->map(fn ($document): array => [
                    'id' => (int) $document->id_company_document,
                    'type' => (string) $document->document_type,
                    'number' => (string) ($document->document_number ?? ''),
                    'valid_until' => $document->valid_until,
                    'url' => route('company.legal-documents.show', [
                        'company' => (int) $company->id_company,
                        'document' => (int) $document->id_company_document,
                    ], false),
                ])->all();
        }

        $this->profile = [
            'role' => 'COMPANY',
            'role_label' => 'Akun Perusahaan POLAR',
            'name' => $name,
            'subtitle' => 'Mitra perusahaan dalam ekosistem POLAR',
            'photo_url' => $photoUrl,
            'organization_logo_url' => $companyLogoUrl,
            'pic_photo_url' => $picPhotoUrl,
            'initials' => $this->initials(trim((string) ($account->full_name ?: $name))),
            'description' => trim((string) ($company->description ?? '')) ?: 'Profil perusahaan yang terdaftar sebagai mitra dalam ekosistem POLAR.',
            'organization' => $name,
            'address' => trim((string) ($company->address ?? '')),
            'phone' => trim((string) (($company->phone ?? null) ?: ($account->phone ?? ''))),
            'email' => trim((string) ($account->email ?? '')),
            'website' => trim((string) ($company->website ?? '')),
            'pic_name' => trim((string) ($account->full_name ?? '')),
            'pic_title' => trim((string) ($profileDetails->recruiter_title ?? '')),
            'department' => trim((string) ($profileDetails->department ?? '')),
            'legal_documents' => $legalDocuments,
            'joined_at' => $company->created_at,
        ];
    }

    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'PL';
    }

    public function render()
    {
        return view('livewire.shared.stakeholder-public-profile')
            ->layout('layouts.public', ['pageTitle' => 'Profil Akun POLAR']);
    }
}
