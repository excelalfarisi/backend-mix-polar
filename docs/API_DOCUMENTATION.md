# POLAR REST API Documentation

Base URL: `/api/v1`

## Response Format

Success:

```json
{"success":true,"message":"Berhasil","data":{}}
```

Collection:

```json
{"success":true,"message":"Data berhasil diambil","data":[],"meta":{"current_page":1,"last_page":1,"per_page":15,"total":0}}
```

Error:

```json
{"success":false,"message":"Terjadi kesalahan","errors":{}}
```

## Authentication

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `POST /api/v1/auth/logout-all`
- `GET /api/v1/auth/me`
- `POST /api/v1/auth/refresh-profile`

Login body: `email`, `password`, optional `device_name`.
Register body: `role` (`STUDENT`, `CLIENT`, `COMPANY`), `full_name`, `email`, `password`, `password_confirmation`, and `terms`. Student registration additionally requires `student_number` (8 digits). Company registration additionally requires `company_name` and `address`.

Bearer token: `Authorization: Bearer <token>`.

## Shared

- `PATCH /api/v1/profile`
- `PUT /api/v1/profile/password`
- `POST /api/v1/profile/avatar` multipart field `avatar`
- `GET /api/v1/notifications`
- `GET /api/v1/notifications/unread-count`
- `POST /api/v1/notifications/{notification}/read`
- `POST /api/v1/notifications/read-all`

## Student

- `GET /api/v1/student/dashboard`
- `GET /api/v1/student/profile`
- `PATCH /api/v1/student/profile`
- `GET /api/v1/student/jobs`
- `GET /api/v1/student/orders`
- `POST /api/v1/student/cv` multipart field `cv`
- `POST /api/v1/student/marketplace/orders`
- `POST /api/v1/student/marketplace/orders/{order}/checkout`

## Client

- `GET /api/v1/client/dashboard`
- `GET /api/v1/client/profile`
- `PATCH /api/v1/client/profile`
- `GET /api/v1/client/orders`
- `POST /api/v1/client/marketplace/orders`
- `POST /api/v1/client/marketplace/orders/{order}/checkout`

## Company

- `GET /api/v1/company/dashboard`
- `GET /api/v1/company/profile`
- `PATCH /api/v1/company/profile`
- `GET /api/v1/company/jobs`
- `POST /api/v1/company/marketplace/orders`
- `POST /api/v1/company/marketplace/orders/{order}/checkout`

## Marketplace

- `GET /api/v1/marketplace/services`
- `GET /api/v1/marketplace/services/{service}`
- `GET /api/v1/marketplace/orders`
- `GET /api/v1/marketplace/orders/{order}`
- `GET /api/v1/marketplace/orders/{order}/payment-status`

Create order body: `service_id`, `brief`, `deadline`.

## Chat

- `GET /api/v1/chat/conversations`
- `GET /api/v1/chat/conversations/{conversation}/messages`
- `POST /api/v1/chat/conversations/{conversation}/messages`
- `GET /api/v1/chat/unread-count`

Send message body: optional `message` and optional multipart `attachment`.

## Admin

- `GET /api/v1/admin/dashboard`
- `GET /api/v1/admin/users`
- `PATCH /api/v1/admin/users/{user}/account-status`

Account status body: `ACTIVE`, `BLOCKED`, `INACTIVE`, or `DELETED`.

## Midtrans

- `POST /api/v1/payments/midtrans/notification`

This endpoint is a compatibility route for the existing signed Midtrans webhook. Signature verification and provider status/amount validation remain server-side.
