-- POLAR Marketplace Freelance: READ-ONLY database diagnostics
-- Database POLAR pada salinan proyek ini bernama polar_db.
-- Jika DB_DATABASE di .env berbeda, ubah nama pada baris USE berikut.
-- Semua query SELECT; tidak ada data yang diubah atau dihapus.
USE `polar_db`;
SELECT DATABASE() AS database_yang_diperiksa;


-- 1) Confirm how many services exist in the NEW marketplace table.
SELECT
    COUNT(*) AS new_marketplace_services,
    SUM(CASE WHEN status = 'ACTIVE' THEN 1 ELSE 0 END) AS active_services,
    SUM(CASE WHEN status <> 'ACTIVE' THEN 1 ELSE 0 END) AS inactive_services
FROM student_freelance_services;

-- 2) Show the latest new services as they should appear in Student, Company, and Client portals.
SELECT
    fs.id_service,
    fs.id_student,
    COALESCE(s.name, u.full_name, 'Mahasiswa POLAR') AS student_name,
    fs.title,
    fs.category,
    fs.price,
    fs.status,
    fs.created_at,
    fs.updated_at
FROM student_freelance_services AS fs
LEFT JOIN students AS s ON s.id_student = fs.id_student
LEFT JOIN users AS u ON u.id_user = s.id_user
ORDER BY fs.created_at DESC, fs.id_service DESC
LIMIT 50;

-- 3) Compare the old client catalogue source (legacy gigs) with the new source.
-- The current shared marketplace UI must read student_freelance_services, not gigs.
SELECT COUNT(*) AS legacy_gigs_rows FROM gigs;

-- 4) See the latest marketplace orders and all three payment records (payment, gateway, provider IDs).
SELECT
    o.id_marketplace_order,
    o.order_code,
    o.buyer_type,
    o.buyer_student_id,
    o.buyer_company_id,
    o.buyer_client_id,
    o.seller_student_id,
    o.service_title,
    o.amount,
    o.status AS order_status,
    o.paid_at,
    p.id_marketplace_payment,
    p.status AS payment_status,
    p.amount AS payment_amount,
    p.gateway_transaction_id,
    g.gateway_order_id,
    g.status AS gateway_status,
    g.transaction_id AS midtrans_transaction_id,
    g.payment_type,
    g.updated_at AS gateway_updated_at
FROM student_freelance_marketplace_orders AS o
LEFT JOIN student_freelance_marketplace_payments AS p
    ON p.marketplace_order_id = o.id_marketplace_order
LEFT JOIN student_freelance_marketplace_gateway_transactions AS g
    ON g.marketplace_payment_id = p.id_marketplace_payment
ORDER BY o.created_at DESC, g.id_marketplace_gateway DESC
LIMIT 100;

-- 5) Count orders by buyer type and order state.
SELECT
    buyer_type,
    status AS order_status,
    COUNT(*) AS total_orders
FROM student_freelance_marketplace_orders
GROUP BY buyer_type, status
ORDER BY buyer_type, status;

-- 6) Check whether the Client buyer key migration has been applied.
SELECT
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'student_freelance_marketplace_orders'
  AND COLUMN_NAME = 'buyer_client_id';

-- 7) Inspect legacy client payments separately (for previous POLAR-<id>-... orders).
SELECT
    o.id_order,
    o.status AS order_status,
    o.price,
    p.id_payment,
    p.status AS payment_status,
    p.paid_at,
    g.gateway_order_id,
    g.status AS gateway_status,
    g.transaction_id,
    g.updated_at AS gateway_updated_at
FROM orders AS o
LEFT JOIN payments AS p ON p.id_order = o.id_order
LEFT JOIN payment_gateway_transactions AS g ON g.id_payment = p.id_payment
ORDER BY o.updated_at DESC, p.id_payment DESC
LIMIT 100;


-- 8) Inspect internal POLAR hold / payout state. This is not a Midtrans escrow balance.
SELECT
    po.id_marketplace_payout,
    o.order_code,
    o.service_title,
    po.gross_amount,
    po.platform_fee,
    po.net_amount,
    po.holding_status,
    po.payout_status,
    po.payout_provider,
    po.provider_reference,
    po.paid_at
FROM student_freelance_marketplace_payouts AS po
JOIN student_freelance_marketplace_orders AS o
    ON o.id_marketplace_order = po.marketplace_order_id
ORDER BY po.updated_at DESC
LIMIT 100;

-- 9) Inspect student delivery history and revision versions.
SELECT
    d.id_delivery,
    o.order_code,
    o.service_title,
    d.version,
    d.submission_note,
    d.submission_url,
    d.submission_file_name,
    d.created_at
FROM student_freelance_marketplace_deliveries AS d
JOIN student_freelance_marketplace_orders AS o
    ON o.id_marketplace_order = d.marketplace_order_id
ORDER BY d.marketplace_order_id DESC, d.version DESC
LIMIT 100;
