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

$pdo = getPdo();
if (!isset($_GET['type']) || $_GET['type'] !== 'overdue') {
    header('HTTP/1.1 400 Bad Request');
    echo 'Неверный тип отчета';
    exit;
}

$threshold = date('Y-m-d', strtotime('-30 days'));
$stmt = $pdo->prepare('SELECT pl.*, pb.inventory_number, pb.title, pb.author, pb.location FROM physical_loans pl JOIN physical_books pb ON pl.book_id = pb.id WHERE pl.date_returned IS NULL AND pl.date_taken < ?');
$stmt->execute([$threshold]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$xml = new SimpleXMLElement('<overdue/>');
foreach ($rows as $row) {
    $loan = $xml->addChild('loan');
    $loan->addChild('loan_id', $row['id']);
    $loan->addChild('inventory_number', htmlspecialchars($row['inventory_number']));
    $loan->addChild('title', htmlspecialchars($row['title']));
    $loan->addChild('author', htmlspecialchars($row['author']));
    $loan->addChild('reader_card', htmlspecialchars($row['reader_card']));
    $loan->addChild('date_taken', $row['date_taken']);
    $loan->addChild('days_overdue', (new DateTime())->diff(new DateTime($row['date_taken']))->days);
}

if (isset($_GET['raw']) && $_GET['raw'] == '1') {
    header('Content-Type: text/xml; charset=UTF-8');
    echo $xml->asXML();
    exit;
}

$xmlStr = $xml->asXML();
$dom = new DOMDocument();
$dom->loadXML($xmlStr);
$xsl = new DOMDocument();
$xsl->load(__DIR__ . '/report.xsl');
$proc = new XSLTProcessor();
$proc->importStylesheet($xsl);
$html = $proc->transformToXML($dom);

header('Content-Type: text/html; charset=UTF-8');
echo $html;
