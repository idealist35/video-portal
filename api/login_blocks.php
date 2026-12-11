<?php

$db = getDB();
$parts = explode('/', trim($apiPath, '/'));
$ref = strtoupper((string) ($parts[1] ?? ''));

switch ($method) {
    case 'GET':
        $rows = $db->query("SELECT ref, created_at FROM bl_login_blocks WHERE created_at >= datetime('now', '-1 day') ORDER BY created_at DESC")->fetchAll();
        echo json_encode($rows);
        break;

    case 'DELETE':
        $stmt = $db->prepare("SELECT device_id FROM bl_login_blocks WHERE ref = :ref");
        $stmt->execute([':ref' => $ref]);
        $deviceId = $stmt->fetchColumn();
        if ($deviceId === false) {
            http_response_code(404);
            echo json_encode(['error' => 'Block not found']);
            break;
        }
        $db->prepare("DELETE FROM bl_login_blocks WHERE ref = :ref")->execute([':ref' => $ref]);
        blClearMisses((string) $deviceId);
        echo json_encode(['message' => 'Device unblocked', 'ref' => $ref]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
