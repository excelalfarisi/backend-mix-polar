<?php

namespace App\Livewire\Student;

use App\Services\StudentPublicProfileData;
use Livewire\Component;

class FreelancerPublicProfile extends Component
{
    public string $studentId = '';

    public function mount(string $student): void
    {
        $this->studentId = $student;
    }

    public function render()
    {
        $data = app(StudentPublicProfileData::class)->build($this->studentId);
        $data['showCompanyActions'] = false;
        $data['isSaved'] = false;
        $data['notice'] = '';

        return view('livewire.shared.student-public-profile', $data)
            ->layout('layouts.public', ['pageTitle' => 'Profil Mahasiswa']);
    }
}
