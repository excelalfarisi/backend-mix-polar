<?php

namespace App\Livewire\Client;

use App\Livewire\Freelance\Marketplace as BaseMarketplace;

/**
 * Client portal uses the exact same live marketplace catalog and payment tables
 * as the student and company portals. This avoids the old gigs-only client list.
 */
class Freelance extends BaseMarketplace
{
    protected function portalRole(): string
    {
        return 'CLIENT';
    }
}
