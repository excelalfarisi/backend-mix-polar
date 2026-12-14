# POLAR REST API Audit

## Scope Audited

- Laravel 13.43, Livewire 4.4.8, PHP project, Midtrans SDK 2.6.2
- Central authentication in `app/Http/Controllers/PortalLoginController.php`
- Existing role routes in `routes/{student,client,company,admin}.php`
- Existing role middleware in `app/Http/Middleware/EnsurePolarRoleModuleAccess.php` and `EnsureActivePolarAccount.php`
- Existing user/profile models and marketplace tables
- Existing Livewire marketplace, chat, notification, account and payment flows
- Existing Midtrans webhook implementation

## Existing Roles

| Role | Profile table | Existing login | Existing registration |
|---|---|---|---|
| STUDENT | `students` | Implemented | Implemented |
| CLIENT | `clients` | Implemented | Implemented |
| COMPANY | `companies` + `company_verifications` | Implemented, approval required | Implemented, pending approval |
| ADMIN | `admins` | Implemented | No public registration |

## Feature Inventory

- Authentication: unified website login for four roles, account moderation, company verification, password recovery, registration controllers.
- Student: dashboard, account, documents, CV, portfolios, jobs, job offers, marketplace orders, chat, notifications.
- Client: dashboard, account, freelance marketplace, transactions, messages, notifications and support.
- Company: dashboard, jobs, applicants, talent, offers, freelance marketplace, messages and account modules.
- Admin: dashboard, customer service, job verification, role access, dispute moderation and payout review.
- Marketplace: services, orders, payments, gateway transactions, negotiations, offers, agreements, deliveries, disputes, reviews and reputation.
- Chat: `conversations`, `conversation_participants` and `messages`, including attachment support in existing Livewire flows.
- Notifications: `notifications`, `notification_event_reads` and `notification_preferences`.
- Payments: Midtrans Snap and server-to-server notification, with provider status and amount verification.

## Existing Data Model Highlights

- Central identity: `users.id_user` with `role`, `account_status` and optional moderation fields.
- Student identity: `students.id_student` linked to `users.id_user`.
- Client identity: `clients.id_client` linked to `users.id_user`.
- Company identity: `companies.id_company` linked to `users.id_user`.
- Admin identity: `admins.id_admin` linked to `users.id_user`.
- Marketplace: `student_freelance_services`, `student_freelance_marketplace_orders`, payments and gateway transactions.
- Negotiation/dispute: negotiations, offers, agreements, reviews, reputations, disputes and evidence.
- Chat: conversations and participants protected by user membership checks.
- Existing profile/document tables include student documents and portfolios, company legal documents and stakeholder account data.

## Existing Route Mapping

| Website area | Existing web routes | Planned API area |
|---|---|---|
| Unified/login | `routes/portal-login.php` | `/api/v1/auth/*` |
| Student | `routes/student.php` | `/api/v1/student/*` |
| Client | `routes/client.php` | `/api/v1/client/*` |
| Company | `routes/company.php` | `/api/v1/company/*` |
| Admin | `routes/admin.php` | `/api/v1/admin/*` |
| Marketplace | Livewire and existing controllers | `/api/v1/marketplace/*` |
| Chat | Livewire role messages | `/api/v1/chat/*` |
| Notifications | Livewire role notifications | `/api/v1/notifications/*` |
| Midtrans | `/midtrans/notification` | Existing webhook plus protected payment status APIs |

## API Readiness

- Ready for bearer authentication: existing `users` identity and account moderation rules.
- Ready for role separation: role values are stored server-side and profile tables exist.
- Ready for chat: existing conversation membership tables provide ownership checks.
- Ready for notification listing: existing notifications table and event-read table exist.
- Ready for marketplace listing/detail: existing services and orders tables exist.
- Requires careful implementation: registration validation, company approval, student CV/document uploads and marketplace status transitions.
- Not recommended for generic CRUD: Midtrans, offer/negotiation, dispute and order state transitions must retain existing status rules.

## Risks

1. Legacy database tables are not fully modeled as Eloquent classes; API implementation must use schema-aware database access for compatibility.
2. API must not trust requested role values or buyer/seller IDs.
3. Company mobile login must preserve pending/rejected approval gates.
4. Marketplace status changes must use database transactions and ownership checks.
5. Midtrans callbacks must remain signature-verified and idempotent.
6. Private chat and delivery files must remain outside public storage or use protected download routes.
7. The database contains data and may have schema repair migrations; no `migrate:fresh` is allowed.

## Implementation Phases

1. Sanctum bearer-token infrastructure and role middleware.
2. Consistent JSON response/error handling and account resource.
3. Shared profile, notification and chat endpoints.
4. Student dashboard/profile/document/portfolio endpoints.
5. Client and company dashboard/profile/job/talent endpoints.
6. Marketplace service/order/status/negotiation endpoints.
7. Midtrans payment status and existing callback compatibility.
8. Admin read/moderation endpoints and authorization tests.
9. Feature tests and API documentation.
