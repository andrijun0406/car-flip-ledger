<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

function syncVehicleSale(PDO $db, int $vehicleId): void
{
    $stmt = $db->prepare("SELECT MIN(DATE(created_at)) FROM transactions WHERE vehicle_id = ? AND tx_type = 'car_sale'");
    $stmt->execute([$vehicleId]);
    $soldDate = $stmt->fetchColumn();
    $stmt = $db->prepare("UPDATE vehicles SET status = ?, sold_date = ? WHERE id = ?");
    $stmt->execute([$soldDate ? 'sold' : 'unsold', $soldDate ?: null, $vehicleId]);
}

function syncVehiclePurchaseDate(PDO $db, int $vehicleId): void
{
    $stmt = $db->prepare("SELECT COALESCE(MIN(CASE WHEN tx_type = 'car_purchase' THEN DATE(created_at) END), MIN(DATE(created_at)))
                          FROM transactions WHERE vehicle_id = ?");
    $stmt->execute([$vehicleId]);
    $purchaseDate = $stmt->fetchColumn();
    $stmt = $db->prepare('UPDATE vehicles SET purchase_date = ? WHERE id = ?');
    $stmt->execute([$purchaseDate ?: null, $vehicleId]);
}

function transactionDate(mixed $value): string
{
    if ($value === null || $value === '') {
        return date('Y-m-d H:i:s');
    }
    return validDate($value, 'transaction date') . ' 12:00:00';
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $user = requireUser();
    $db = getDb();
    $uploadedPhotoPath = null;

    if ($method === 'GET') {
        $limit = filter_var($_GET['limit'] ?? 150, FILTER_VALIDATE_INT);
        $limit = max(1, min(300, $limit ?: 150));
        $where = [];
        $params = [];
        if (isset($_GET['type']) && in_array($_GET['type'], ['car_purchase', 'car_expense', 'car_sale', 'capital_in', 'capital_out'], true)) {
            $where[] = 't.tx_type = ?';
            $params[] = $_GET['type'];
        }
        if (isset($_GET['q']) && trim($_GET['q']) !== '') {
            $where[] = '(v.title LIKE ? OR v.plate_or_notes LIKE ? OR t.description LIKE ? OR t.paid_by LIKE ?)';
            $search = '%' . trim($_GET['q']) . '%';
            array_push($params, $search, $search, $search, $search);
        }
        $sql = "SELECT t.id, t.vehicle_id, t.tx_type,
                       CASE WHEN t.tx_type = 'car_purchase' THEN 'purchase' ELSE t.cost_category END AS cost_category,
                       t.paid_by, t.amount, t.description, t.created_at,
                       DATE(t.created_at) AS tx_date,
                       v.title AS vehicle_title, v.plate_or_notes
                FROM transactions t LEFT JOIN vehicles v ON v.id = t.vehicle_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.created_at DESC, t.id DESC LIMIT ' . $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['transactions' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        requireCsrf();
        $isMultipart = str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
        $data = $isMultipart ? $_POST : requestData();
        $type = $data['tx_type'] ?? '';
        $types = ['car_purchase', 'car_expense', 'car_sale', 'capital_in', 'capital_out'];
        if (!in_array($type, $types, true)) {
            jsonResponse(['error' => 'Choose a valid transaction type.'], 422);
        }
        $amount = positiveAmount($data['amount'] ?? null);
        $paidBy = $data['paid_by'] ?? '';
        if (!in_array($paidBy, ['andri', 'ovan', 'pool'], true)) {
            jsonResponse(['error' => 'Choose who funded this transaction.'], 422);
        }
        if (in_array($type, ['capital_in', 'capital_out'], true)) {
            if ($paidBy !== 'andri') {
                jsonResponse(['error' => 'Capital movements must be recorded for Andri.'], 422);
            }
        }
        $date = transactionDate($data['date'] ?? null);
        $description = textValue($data['description'] ?? '', 'Description', 255);
        $costCategory = 'other';
        if ($type === 'car_purchase') {
            $costCategory = 'purchase';
        } elseif ($type === 'car_expense') {
            $costCategory = $data['cost_category'] ?? 'repair';
            if (!is_string($costCategory) || !in_array($costCategory, ['repair', 'pajak', 'denda', 'mediator_fee', 'other'], true)) {
                jsonResponse(['error' => 'Choose a valid expense category.'], 422);
            }
        }
        if ($type !== 'car_purchase' && isset($_FILES['photo'])) {
            jsonResponse(['error' => 'Photos can only be uploaded with a vehicle purchase.'], 422);
        }

        $db->beginTransaction();
        if ($type === 'car_purchase') {
            $title = textValue($data['vehicle_title'] ?? '', 'Vehicle title', 180, true);
            $notes = textValue($data['plate_or_notes'] ?? '', 'Plate or notes', 180);
            $andriSplit = filter_var($user['role'] === 'admin' ? ($data['andri_split'] ?? 50) : 50, FILTER_VALIDATE_FLOAT);
            if ($andriSplit === false || $andriSplit < 0 || $andriSplit > 100) {
                $db->rollBack();
                jsonResponse(['error' => 'Enter vehicle details and a valid Andri profit share (0–100%).'], 422);
            }
            if (isset($_FILES['photo'])) {
                $uploadedPhotoPath = saveVehiclePhotoUpload($_FILES['photo']);
            }
            $purchaseDate = substr($date, 0, 10);
            $stmt = $db->prepare("INSERT INTO vehicles (title, plate_or_notes, purchase_date, andri_split, ovan_split, status, photo_path) VALUES (?, ?, ?, ?, ?, 'unsold', ?)");
            $stmt->execute([$title, $notes, $purchaseDate, $andriSplit, 100 - $andriSplit, $uploadedPhotoPath]);
            $vehicleId = (int)$db->lastInsertId();
        } elseif (in_array($type, ['car_expense', 'car_sale'], true)) {
            $vehicleId = filter_var($data['vehicle_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$vehicleId) {
                $db->rollBack();
                jsonResponse(['error' => 'Choose a vehicle.'], 422);
            }
            $stmt = $db->prepare('SELECT id, status FROM vehicles WHERE id = ? FOR UPDATE');
            $stmt->execute([$vehicleId]);
            $vehicle = $stmt->fetch();
            if (!$vehicle || $vehicle['status'] !== 'unsold') {
                $db->rollBack();
                jsonResponse(['error' => 'Only an existing unsold vehicle can be selected.'], 422);
            }
            if ($type === 'car_sale') {
                $stmt = $db->prepare("SELECT COUNT(*) FROM transactions WHERE vehicle_id = ? AND tx_type = 'car_sale'");
                $stmt->execute([$vehicleId]);
                if ((int)$stmt->fetchColumn() > 0) {
                    $db->rollBack();
                    jsonResponse(['error' => 'This vehicle already has a sale recorded.'], 409);
                }
            }
        } else {
            $vehicleId = null;
        }

        $stmt = $db->prepare('INSERT INTO transactions (vehicle_id, tx_type, cost_category, paid_by, amount, description, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$vehicleId, $type, $costCategory, $paidBy, $amount, $description, $user['id'], $date]);
        if ($type === 'car_sale') {
            syncVehicleSale($db, (int)$vehicleId);
        }
        $db->commit();
        jsonResponse(['ok' => true, 'id' => (int)$db->lastInsertId()]);
    }

    if ($method === 'PATCH') {
        requireAdmin();
        requireCsrf();
        $data = requestData();
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            jsonResponse(['error' => 'A valid transaction ID is required.'], 422);
        }
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT * FROM transactions WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $transaction = $stmt->fetch();
        if (!$transaction) {
            $db->rollBack();
            jsonResponse(['error' => 'Transaction not found.'], 404);
        }
        $amount = positiveAmount($data['amount'] ?? $transaction['amount']);
        $paidBy = $data['paid_by'] ?? $transaction['paid_by'];
        if (!in_array($paidBy, ['andri', 'ovan', 'pool'], true)
            || (in_array($transaction['tx_type'], ['capital_in', 'capital_out'], true) && $paidBy !== 'andri')) {
            $db->rollBack();
            jsonResponse(['error' => 'Invalid funding partner for this transaction.'], 422);
        }
        $description = textValue($data['description'] ?? $transaction['description'], 'Description', 255);
        $date = !empty($data['date']) ? transactionDate($data['date']) : $transaction['created_at'];
        $costCategory = 'other';
        if ($transaction['tx_type'] === 'car_purchase') {
            $costCategory = 'purchase';
        } elseif ($transaction['tx_type'] === 'car_expense') {
            $costCategory = $data['cost_category'] ?? $transaction['cost_category'];
            if (!is_string($costCategory) || !in_array($costCategory, ['repair', 'pajak', 'denda', 'mediator_fee', 'other'], true)) {
                $db->rollBack();
                jsonResponse(['error' => 'Choose a valid expense category.'], 422);
            }
        }
        $stmt = $db->prepare('UPDATE transactions SET amount = ?, paid_by = ?, description = ?, created_at = ?, cost_category = ? WHERE id = ?');
        $stmt->execute([$amount, $paidBy, $description, $date, $costCategory, $id]);
        if ($transaction['vehicle_id'] && $transaction['tx_type'] === 'car_sale') {
            syncVehicleSale($db, (int)$transaction['vehicle_id']);
        } elseif ($transaction['vehicle_id'] && $transaction['tx_type'] === 'car_purchase') {
            syncVehiclePurchaseDate($db, (int)$transaction['vehicle_id']);
        }
        $db->commit();
        jsonResponse(['ok' => true]);
    }

    if ($method === 'DELETE') {
        requireAdmin();
        requireCsrf();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            jsonResponse(['error' => 'A valid transaction ID is required.'], 422);
        }
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT * FROM transactions WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $transaction = $stmt->fetch();
        if (!$transaction) {
            $db->rollBack();
            jsonResponse(['error' => 'Transaction not found.'], 404);
        }
        $stmt = $db->prepare('DELETE FROM transactions WHERE id = ?');
        $stmt->execute([$id]);
        if ($transaction['vehicle_id']) {
            if ($transaction['tx_type'] === 'car_purchase') {
                $remainingCount = $db->prepare('SELECT COUNT(*) FROM transactions WHERE vehicle_id = ?');
                $remainingCount->execute([$transaction['vehicle_id']]);
                if ((int)$remainingCount->fetchColumn() === 0) {
                    $stmt = $db->prepare('DELETE FROM vehicles WHERE id = ?');
                    $stmt->execute([$transaction['vehicle_id']]);
                } else {
                    syncVehiclePurchaseDate($db, (int)$transaction['vehicle_id']);
                }
            } elseif ($transaction['tx_type'] === 'car_sale') {
                syncVehicleSale($db, (int)$transaction['vehicle_id']);
            }
        }
        $db->commit();
        jsonResponse(['ok' => true]);
    }

    jsonResponse(['error' => 'Method not allowed.'], 405);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    if (isset($uploadedPhotoPath) && is_string($uploadedPhotoPath)) {
        $photoFile = dirname(__DIR__) . '/' . $uploadedPhotoPath;
        if (is_file($photoFile)) {
            unlink($photoFile);
        }
    }
    apiFailure($error);
}
