# POLAR API Endpoint Mapping

| Existing website feature | Existing implementation | API endpoint(s) |
|---|---|---|
| Unified login | `PortalLoginController` | `/api/v1/auth/login` |
| Registration | Role auth controllers | `/api/v1/auth/register` |
| Profile and password | Student/client/company Livewire accounts | `/api/v1/profile/*` and role profile endpoints |
| Notifications | Role notification Livewire components | `/api/v1/notifications/*` |
| Chat/inbox | Role Messages Livewire components | `/api/v1/chat/*` |
| Student dashboard/jobs/orders | Student Livewire components | `/api/v1/student/*` |
| Client dashboard/orders | Client Livewire components | `/api/v1/client/*` |
| Company dashboard/jobs | Company Livewire components | `/api/v1/company/*` |
| Marketplace | `App\Livewire\Freelance\Marketplace` | `/api/v1/marketplace/*` and role checkout endpoints |
| Midtrans | `MidtransSnapService` and `MidtransWebhookController` | Role checkout endpoints and `/api/v1/payments/midtrans/notification` |
| Admin dashboard/users | Admin Livewire components | `/api/v1/admin/*` |

## Ownership Rules

- Student marketplace orders are visible only to the buyer or seller student record owned by the token user.
- Client marketplace orders require `buyer_client_id` matching the authenticated client's profile.
- Company marketplace orders require `buyer_company_id` matching the authenticated company.
- Chat requires membership in `conversation_participants`.
- Notifications require `id_user` matching the bearer token identity.
- Admin account updates require the `ADMIN` role.
