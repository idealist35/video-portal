<?php
/**
 * Users API
 * 
 * GET    /api/users           — list all users
 * GET    /api/users/{id}      — get single user
 * POST   /api/users           — create user (with optional subscription)
 * PUT    /api/users/{id}      — update user (extend subscription, etc.)
 * DELETE /api/users/{id}      — delete user
 */

$db = getDB();

/** @param array<string, mixed> $input */
function apiSubscriptionError(array &$input): ?string
{
    foreach (['email', 'password', 'phone', 'source', 'subscription_plan'] as $field) {
        if (isset($input[$field]) && !is_string($input[$field])) {
            return "$field must be a string";
        }
    }
    if (!in_array($input['subscription_status'] ?? null, [null, 'active', 'inactive'], true)) {
        return 'subscription_status must be active or inactive';
    }
    foreach (['subscription_until', 'subscription_started_at'] as $field) {
        if (!array_key_exists($field, $input)) {
            continue;
        }
        $value = $input[$field];
        $time = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1
            ? date_create($value, new DateTimeZone(SITE_TIMEZONE))
            : false;
        if ($time === false && $value !== null && $value !== '') {
            return "$field must be a date and time";
        }
        $input[$field] = $time ? $time->setTimezone(new DateTimeZone(SITE_TIMEZONE))->format('Y-m-d H:i:s') : null;
    }
    return null;
}

$parts = explode('/', trim($apiPath, '/'));
$id = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : null;

// Fields safe to return (no password hash)
$safeFields = 'id, email, phone, source, is_verified, subscription_until, subscription_status, subscription_plan, '
    . 'subscription_started_at, created_at';

switch ($method) {

    case 'GET':
        if ($id) {
            $stmt = $db->prepare("SELECT $safeFields FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $user = $stmt->fetch();
            if (!$user) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                break;
            }
            // Add subscription status
            $user['is_subscribed'] = !empty($user['subscription_until']) && $user['subscription_until'] >= date('Y-m-d H:i:s');
            echo json_encode($user);
        } else {
            // List with optional search
            $search = $_GET['search'] ?? '';
            if ($search) {
                $stmt = $db->prepare("SELECT $safeFields FROM users WHERE email LIKE :search OR phone LIKE :search ORDER BY created_at DESC");
                $stmt->execute([':search' => '%' . $search . '%']);
            } else {
                $stmt = $db->query("SELECT $safeFields FROM users ORDER BY created_at DESC");
            }
            $users = $stmt->fetchAll();
            // Add subscription status
            foreach ($users as &$u) {
                $u['is_subscribed'] = !empty($u['subscription_until']) && $u['subscription_until'] >= date('Y-m-d H:i:s');
            }
            echo json_encode($users);
        }
        break;

    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true) ?: [];

        if (empty($input['email']) || empty($input['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'email and password are required']);
            break;
        }

        $error = apiSubscriptionError($input);
        if ($error !== null) {
            http_response_code(400);
            echo json_encode(['error' => $error]);
            break;
        }

        $source = $input['source'] ?? null;
        if ($source !== null && $source !== BL_SOURCE) {
            http_response_code(400);
            echo json_encode(['error' => 'Unknown source']);
            break;
        }

        $phone = $source === BL_SOURCE
            ? blNormalizeMsisdn((string) ($input['phone'] ?? ''))
            : (empty($input['phone']) ? null : normalizePhoneNumber((string) $input['phone']));
        if (($source === BL_SOURCE && $phone === null) || $phone === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid mobile number']);
            break;
        }

        if ($source === BL_SOURCE) {
            $stmt = $db->prepare("SELECT id FROM users WHERE phone IN (?, ?, ?) AND phone <> '' ORDER BY phone = ? DESC LIMIT 1");
            $stmt->execute([...blPhoneSpellings($phone), $phone]);
            $holder = $stmt->fetchColumn();
            if ($holder !== false) {
                http_response_code(409);
                echo json_encode(['error' => 'Email or mobile number already exists', 'id' => (int) $holder]);
                break;
            }
        }

        try {
            $hash = password_hash($input['password'], PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO users (email, phone, password_hash, is_verified, subscription_until, source,
                                   subscription_status, subscription_plan, subscription_started_at)
                VALUES (:email, :phone, :hash, :verified, :sub, :source, :status, :plan, :started)
            ");
            $stmt->execute([
                ':email'    => strtolower(trim($input['email'])),
                ':phone'    => $phone,
                ':hash'     => $hash,
                ':verified' => (int) ($input['is_verified'] ?? 1),
                ':sub'      => $input['subscription_until'] ?? null,
                ':source'   => $source,
                ':status'   => $input['subscription_status'] ?? null,
                ':plan'     => $input['subscription_plan'] ?? null,
                ':started'  => $input['subscription_started_at'] ?? null,
            ]);

            $newId = (int) $db->lastInsertId();
            http_response_code(201);
            echo json_encode(['id' => $newId, 'message' => 'User created']);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE')) {
                $stmt = $db->prepare("SELECT id FROM users WHERE email = :email OR (phone = :phone AND phone <> '')
                    ORDER BY (phone = :phone AND phone <> '') DESC LIMIT 1");
                $stmt->execute([':email' => strtolower(trim($input['email'])), ':phone' => $phone]);
                http_response_code(409);
                echo json_encode(['error' => 'Email or mobile number already exists', 'id' => (int) $stmt->fetchColumn()]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to create user']);
            }
        }
        break;

    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'User ID required']);
            break;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $error = apiSubscriptionError($input);
        if ($error !== null) {
            http_response_code(400);
            echo json_encode(['error' => $error]);
            break;
        }

        $stmt = $db->prepare("SELECT source FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $blUser = $stmt->fetchColumn() === BL_SOURCE;
        if (array_key_exists('phone', $input) && ($blUser || !empty($input['phone']))) {
            $input['phone'] = $blUser ? blNormalizeMsisdn((string) $input['phone']) : normalizePhoneNumber((string) $input['phone']);
            if (!$input['phone']) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid mobile number']);
                break;
            }
        }

        $allowed = ['email', 'phone', 'is_verified', 'subscription_until', 'subscription_status', 'subscription_plan',
            'subscription_started_at'];
        $sets = [];
        $params = [':id' => $id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $input)) {
                $sets[] = "$field = :$field";
                $params[":$field"] = $field === 'phone' && empty($input[$field]) ? null : $input[$field];
            }
        }

        // Password update (separate handling for hashing)
        if (!empty($input['password'])) {
            $sets[] = "password_hash = :hash";
            $params[':hash'] = password_hash($input['password'], PASSWORD_BCRYPT);
        }

        if (empty($sets)) {
            http_response_code(400);
            echo json_encode(['error' => 'No fields to update']);
            break;
        }

        $sql = "UPDATE users SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        try {
            $stmt->execute($params);
        } catch (\PDOException $e) {
            if (!str_contains($e->getMessage(), 'UNIQUE')) {
                throw $e;
            }
            http_response_code(409);
            echo json_encode(['error' => 'Email or mobile number already exists']);
            break;
        }

        echo json_encode(['message' => 'User updated', 'affected' => $stmt->rowCount()]);
        break;

    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'User ID required']);
            break;
        }
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        echo json_encode(['message' => 'User deleted', 'affected' => $stmt->rowCount()]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
