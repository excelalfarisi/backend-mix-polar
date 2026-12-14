# React Native Integration

## Base URL

Development on Android emulator: use the computer LAN IP, not `localhost`.

```text
http://192.168.1.100:8000/api/v1
```

For production, use the HTTPS domain and `/api/v1`.

## Axios Login

```js
const response = await axios.post(`${BASE_URL}/auth/login`, {
  email,
  password,
  device_name: 'react-native',
});

await SecureStore.setItemAsync('polar_token', response.data.data.token);
```

## Authenticated Request

```js
const token = await SecureStore.getItemAsync('polar_token');
const response = await axios.get(`${BASE_URL}/auth/me`, {
  headers: { Authorization: `Bearer ${token}` },
});
```

## Logout

POST `/auth/logout` for the current token or `/auth/logout-all` for every token.

## Upload

Use `multipart/form-data`:

```js
const form = new FormData();
form.append('avatar', { uri, name: 'avatar.jpg', type: 'image/jpeg' });
await axios.post(`${BASE_URL}/profile/avatar`, form, {
  headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'multipart/form-data' },
});
```

## Pagination

Read `meta.current_page`, `meta.last_page`, `meta.per_page`, and `meta.total`. Fetch the next page with `?page=N&per_page=15`.

## Payment Flow

1. Create an order through the role-specific marketplace endpoint.
2. POST the order checkout endpoint to receive `snap_token` and `gateway_order_id`.
3. Open Midtrans Snap using the existing mobile payment integration.
4. Poll `GET /marketplace/orders/{order}/payment-status`; the server reconciles payment state from Midtrans and never trusts a status sent by the mobile app.

## Error Handling

Use HTTP status plus `success`, `message`, and `errors`. Never cache or display a token in UI payloads.
