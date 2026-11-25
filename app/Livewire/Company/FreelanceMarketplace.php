<?php

namespace App\Livewire\Company;

use App\Livewire\Freelance\Marketplace as BaseMarketplace;

class FreelanceMarketplace extends BaseMarketplace
{
    protected function portalRole(): string
    {
        return 'COMPANY';
    }
}
