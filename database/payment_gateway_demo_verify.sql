-- Verifikasi satu pesanan demo payment gateway POLAR.
-- Jalankan setelah PolarPaymentGatewayDemoSeeder selesai.
SELECT
    o.id_order,
    o.id_client,
    o.id_student,
    g.title AS jasa_freelance,
    gp.name AS paket,
    o.price AS nilai_pesanan,
    o.status AS status_pesanan,
    p.id_payment,
    p.amount AS nilai_tagihan,
    p.payment_method,
    p.gateway_transaction_id,
    p.status AS status_pembayaran,
    p.paid_at
FROM orders o
JOIN gigs g ON g.id_gig = o.id_gig
LEFT JOIN gig_packages gp ON gp.id_package = o.id_package
JOIN payments p ON p.id_order = o.id_order
WHERE g.title = '[DEMO PAYMENT] Integrasi QRIS Dinamis & Webhook'
ORDER BY p.id_payment DESC;
