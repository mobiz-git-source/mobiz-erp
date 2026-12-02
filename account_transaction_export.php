<?php
// account_transaction_export.php

// Set headers to force download as CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="account_transactions.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Write the CSV column headers
fputcsv($output, ['in_date','reference_no','account_id','account_name','account_type','dr','cr','narration']);

// Database connection settings
$host = 'mobiz-mysqldb-do-user-17161361-0.i.db.ondigitalocean.com';       // DB host (usually 127.0.0.1)
$port = 25060;             // Your managed DB port
$db   = 'mobiz_van';       // Your database name
$user = 'mobiz_van_user';  // Your DB username
$pass = 'AVNS_DQC4zf_HTJeY1RqrDKX';   // Your DB password

try { 
   $pdo = new PDO(
    "mysql:host=$host;port=$port;dbname=$db;charset=utf8",
    $user,
    $pass,
    [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
        PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/do-mysql/ca-certificate.crt',
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
    ]
);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Your SQL query
$sql = "
SELECT at.in_date, at.reference_no, at.account_id, ah.name AS account_name, ah.account_type AS account_type ,at.dr, at.cr, at.narration
FROM account_transactions at
JOIN account_heads ah
  ON ah.id = at.account_id AND ah.store_id = at.store_id
WHERE at.store_id = 16 AND at.deleted_at IS NULL
ORDER BY at.in_date, at.reference_no
";

// Execute the query using unbuffered mode for large exports
$stmt = $pdo->query($sql);

// Stream rows directly to the CSV
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

// Close the output stream
fclose($output);
exit;
