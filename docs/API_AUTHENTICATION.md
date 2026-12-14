# POLAR API Authentication

## Login

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"mahasiswa@student.polinela.ac.id","password":"Password1!","device_name":"android"}'
```

The server determines role from `users.role`. The requested role is never trusted.

## Bearer Token

```bash
curl http://127.0.0.1:8000/api/v1/auth/me \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

## Logout

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

## Logout All

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/logout-all \
  -H 'Authorization: Bearer YOUR_TOKEN'
```

## Account Rules

- Login is limited to 5 attempts per minute per email/IP combination.
- `BLOCKED`, `INACTIVE`, and `DELETED` accounts cannot authenticate or remain authenticated.
- Company accounts require the latest `company_verifications.verification_status` to be `APPROVED`.
- Public registration excludes `ADMIN` role.
- Student registration requires an accepted POLINELA student email pattern.
