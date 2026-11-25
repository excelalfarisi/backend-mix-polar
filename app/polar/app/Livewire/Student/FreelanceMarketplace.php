<?php

namespace App\Livewire\Student;

use App\Livewire\Freelance\Marketplace as BaseMarketplace;

class FreelanceMarketplace extends BaseMarketplace
{
    protected function portalRole(): string
    {
        return 'STUDENT';
    }
}
