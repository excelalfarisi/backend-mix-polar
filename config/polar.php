<?php

return [
    // Local development fallback for the Admin portal.
    'demo_admin_email' => env('POLAR_DEMO_ADMIN_EMAIL', 'demo.admin.dosen@polar.test'),
    // Local development fallback only while the POLAR login page is not implemented.
    'demo_student_email' => env('POLAR_DEMO_STUDENT_EMAIL', 'demo.student@polar.test'),
    // Local development fallback for company portal; override in .env when testing another company.
    'demo_company_email' => env('POLAR_DEMO_COMPANY_EMAIL', 'demo.company.telkom@polar.test'),
    // Local development fallback for client portal. Override to test another CLIENT account.
    'demo_client_email' => env('POLAR_DEMO_CLIENT_EMAIL', 'demo.project.pahawang@polar.test'),
];
