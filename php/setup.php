<?php
$dbPath = __DIR__ . '/db/physical.db';
if (!is_dir(__DIR__ . '/db')) {
    mkdir(__DIR__ . '/db', 0755, true);
}
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS physical_books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    inventory_number TEXT UNIQUE,
    title TEXT,
    author TEXT,
    year INTEGER,
    location TEXT,
    status TEXT CHECK(status IN ('available','borrowed','lost')) DEFAULT 'available'
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS physical_loans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id INTEGER,
    reader_card TEXT,
    date_taken TEXT,
    date_returned TEXT NULL,
    FOREIGN KEY(book_id) REFERENCES physical_books(id)
)");

$exists = $pdo->query("SELECT COUNT(*) FROM physical_books")->fetchColumn();
if (!$exists) {
    $books = [
        ['LIB-2024-001', 'Мастер и Маргарита', 'Булгаков Михаил Афанасьевич', 1966, 'Секция А, стеллаж 5, полка 3', 'available'],
        ['LIB-2024-002', 'Clean Code', 'Robert C. Martin', 2008, 'Секция B, стеллаж 2, полка 1', 'borrowed'],
        ['LIB-2024-003', 'Война и мир', 'Лев Толстой', 1869, 'Секция A, стеллаж 1, полка 4', 'available']
    ];

    $stmt = $pdo->prepare('INSERT INTO physical_books (inventory_number, title, author, year, location, status) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($books as $b) {
        $stmt->execute($b);
    }

    $stmt2 = $pdo->prepare('INSERT INTO physical_loans (book_id, reader_card, date_taken, date_returned) VALUES (?, ?, ?, ?)');
    $stmt2->execute([2, 'R-12345', date('Y-m-d', strtotime('-5 days')), null]);
}

echo "setup complete\n";
