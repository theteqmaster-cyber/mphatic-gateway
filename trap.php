<?php
// Central Intelligence Ghost Trap
$DB_FILE = '/var/www/html/ci.sqlite';

try {
    $db = new SQLite3($DB_FILE);
    $db->busyTimeout(5000);
    $ip = $_SERVER['REMOTE_ADDR'];
    $threat = basename($_SERVER['REQUEST_URI']);
    if (empty($threat) || $threat == 'trap.php') $threat = 'restricted area';

    // Log the threat
    $stmt = $db->prepare("INSERT INTO threats (ip, threat_type) VALUES (:ip, :threat)");
    $stmt->bindValue(':ip', $ip, SQLITE3_TEXT);
    $stmt->bindValue(':threat', $threat, SQLITE3_TEXT);
    $stmt->execute();

    // Send to Pit
    $stmt2 = $db->prepare("UPDATE devices SET status = 'pit' WHERE ip = :ip");
    $stmt2->bindValue(':ip', $ip, SQLITE3_TEXT);
    $stmt2->execute();

    // If device didn't exist in census, insert it as pit
    if ($db->changes() === 0) {
        $stmt3 = $db->prepare("INSERT INTO devices (ip, name, status, strikes, last_seen) VALUES (:ip, 'Unknown (Scanner)', 'pit', 99, CURRENT_TIMESTAMP)");
        $stmt3->bindValue(':ip', $ip, SQLITE3_TEXT);
        $stmt3->execute();
    }

    $db->close();
} catch (Exception $e) {
    // Ignore db errors, just trap
}

http_response_code(403);
die("<!DOCTYPE html><html><body style='background:black;color:red;font-family:monospace;text-align:center;padding-top:20%;font-size:2rem;'>CONNECTION TERMINATED. ENTITY QUARANTINED.<div style='position:absolute;bottom:20px;left:0;right:0;text-align:center;color:#0f0;font-size:1rem;letter-spacing:3px;opacity:0.5;text-transform:uppercase;'>Central Intelligence</div></body></html>");
?>
