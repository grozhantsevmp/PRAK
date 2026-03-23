<?php
$soapUrl = 'http://localhost:8080/php/soap-server.php?wsdl';
$client = new SoapClient($soapUrl, ['trace' => 1, 'exceptions' => 1]);

$inventory = 'LIB-2024-001';
try {
    $res = $client->getBookByInventory(['inventory_number' => $inventory]);
    echo '<h3>getBookByInventory for ' . htmlspecialchars($inventory) . '</h3>';
    echo '<pre>' . htmlspecialchars(print_r($res, true)) . '</pre>';
} catch (Exception $e) {
    echo '<pre>SOAP Error: ' . htmlspecialchars($e->getMessage()) . '</pre>';
}

try {
    $overdue = file_get_contents('http://localhost:8080/php/report.php?type=overdue');
    echo '<h3>Overdue report (via XSLT)</h3>';
    echo $overdue;
} catch (Exception $e) {
    echo '<pre>Report Error: ' . htmlspecialchars($e->getMessage()) . '</pre>';
}
