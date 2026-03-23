<?php

function getPdo() {
    $dbPath = __DIR__ . '/db/physical.db';
    if (!file_exists($dbPath)) {
        throw new Exception('DB не найдена, выполните setup.php');
    }
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}

function getBookByInventory($inventory_number) {
    $pdo = getPdo();
    $stmt = $pdo->prepare('SELECT * FROM physical_books WHERE inventory_number = ?');
    $stmt->execute([$inventory_number]);
    $book = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$book) {
        return '<book><success>false</success><message>Не найдена</message></book>';
    }

    $xml = new SimpleXMLElement('<book/>');
    foreach ($book as $k => $v) {
        $xml->addChild($k, htmlspecialchars($v));
    }
    return $xml->asXML();
}

function searchBooksByAuthor($author_name) {
    $pdo = getPdo();
    $stmt = $pdo->prepare('SELECT * FROM physical_books WHERE author LIKE ?');
    $stmt->execute(['%' . $author_name . '%']);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $root = new SimpleXMLElement('<books/>');
    foreach ($books as $book) {
        $b = $root->addChild('book');
        foreach ($book as $k => $v) {
            $b->addChild($k, htmlspecialchars($v));
        }
    }
    return $root->asXML();
}

function registerLoan($inventory_number, $reader_card) {
    $pdo = getPdo();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM physical_books WHERE inventory_number = ? FOR UPDATE');
        $stmt->execute([$inventory_number]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Книга не найдена', 'loan_id' => null];
        }
        if ($book['status'] !== 'available') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Книга уже не доступна', 'loan_id' => null];
        }
        if (!preg_match('/^[A-Za-z0-9\-]+$/', $reader_card)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Неверный чит. билет', 'loan_id' => null];
        }

        $date = date('Y-m-d');
        $stmtLoan = $pdo->prepare('INSERT INTO physical_loans (book_id, reader_card, date_taken, date_returned) VALUES (?, ?, ?, NULL)');
        $stmtLoan->execute([$book['id'], $reader_card, $date]);
        $loanId = $pdo->lastInsertId();

        $stmtUpdate = $pdo->prepare('UPDATE physical_books SET status = ? WHERE id = ?');
        $stmtUpdate->execute(['borrowed', $book['id']]);

        $pdo->commit();
        return ['success' => true, 'message' => "Книга успешно выдана читателю {$reader_card}", 'loan_id' => $loanId, 'inventory_number' => $inventory_number, 'date_taken' => $date];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Ошибка выдачи: ' . $e->getMessage(), 'loan_id' => null];
    }
}

function returnBook($inventory_number) {
    $pdo = getPdo();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM physical_books WHERE inventory_number = ?');
        $stmt->execute([$inventory_number]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$book) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Книга не найдена', 'return_id' => null];
        }
        if ($book['status'] !== 'borrowed') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Книга не находится в выдаче', 'return_id' => null];
        }

        $stmtLoan = $pdo->prepare('SELECT * FROM physical_loans WHERE book_id = ? AND date_returned IS NULL ORDER BY date_taken DESC LIMIT 1');
        $stmtLoan->execute([$book['id']]);
        $loan = $stmtLoan->fetch(PDO::FETCH_ASSOC);
        if (!$loan) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Не найдена активная выдача', 'return_id' => null];
        }

        $today = date('Y-m-d');
        $stmtUpdateLoan = $pdo->prepare('UPDATE physical_loans SET date_returned = ? WHERE id = ?');
        $stmtUpdateLoan->execute([$today, $loan['id']]);
        $stmtUpdateBook = $pdo->prepare('UPDATE physical_books SET status = ? WHERE id = ?');
        $stmtUpdateBook->execute(['available', $book['id']]);
        $pdo->commit();

        return ['success' => true, 'message' => 'Книга возвращена', 'return_id' => $loan['id'], 'inventory_number' => $inventory_number, 'date_returned' => $today];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Ошибка возврата: ' . $e->getMessage(), 'return_id' => null];
    }
}

if (isset($_GET['wsdl'])) {
    $wsdl = __DIR__ . '/soap.wsdl';
    if (!file_exists($wsdl)) {
        die('WSDL файл отсутствует');
    }
    header('Content-Type: text/xml');
    echo file_get_contents($wsdl);
    exit;
}

$options = ['uri' => 'http://library.example.com/'];
$server = new SoapServer(NULL, $options);
$server->addFunction('getBookByInventory');
$server->addFunction('searchBooksByAuthor');
$server->addFunction('registerLoan');
$server->addFunction('returnBook');
$server->handle();
