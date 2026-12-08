<?php
/**
 * One-time script: set thumbnail = thumbnails/{id}.jpg for all videos on the server.
 * Run once in browser (e.g. https://yoursite.com/update-thumbnails-db.php), then DELETE this file.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain; charset=utf-8');

$db = getDB();
$stmt = $db->query("SELECT id FROM videos");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$update = $db->prepare("UPDATE videos SET thumbnail = :thumb WHERE id = :id");
$count = 0;
foreach ($rows as $row) {
    $id = (int) $row['id'];
    $thumb = 'thumbnails/' . $id . '.jpg';
    $update->execute([':thumb' => $thumb, ':id' => $id]);
    $count += $update->rowCount();
}

echo "OK. Updated thumbnail for {$count} video(s).\n";
echo "DELETE this file (update-thumbnails-db.php) from the server now.\n";
