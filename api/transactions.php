<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

function syncVehicleDerivedState(PDO $db, int $vehicleId): void
{
    $stmt = $db->prepare("SELECT
                              COALESCE(MIN(CASE WHEN tx_type = 'car_purchase' THEN DATE(created_at) END), MIN(DATE(created_at))) AS purchase_date,
                              MIN(CASE WHEN tx_type = 'car_sale' THEN DATE(created_at) END) AS sold_date
                          FROM transactions WHERE vehicle_id = ?");
    $stmt->execute([$vehicleId]);
    $dates = $stmt->fetch();
    $soldDate = $dates['sold_date'] ?: null;
    $purchaseDate = $dates['purchase_date'] ?: null;
    $stmt = $db->prepare('UPDATE vehicles SET status = ?, sold_date = ?, purchase_date = ? WHERE id = ?');
    $stmt->execute([$soldDate ? 'sold' : 'unsold', $soldDate, $purchaseDate, $vehicleId]);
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
        if (!isAdminUser($user)) {
            $where[] = "t.tx_type IN ('car_purchase', 'car_expense', 'car_sale')";
        }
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
                       v.title AS vehicle_title, v.vehicle_year, v.model, v.plate_no, v.plate_or_notes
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
        requireTransactionAccess($user, $type);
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

        $newVehicle = $type === 'car_purchase' && empty($data['vehicle_id']);
        $vehicleTitle = '';
        $vehicleSpecs = [];
        $vehicleYear = null;
        $andriSplit = 50.0;
        if ($newVehicle) {
            $vehicleTitle = textValue($data['vehicle_title'] ?? '', 'Vehicle title', 180, true);
            $vehicleYear = vehicleYearValue($data['vehicle_year'] ?? $data['year'] ?? null);
            $vehicleSpecs = [
                'model' => textValue($data['model'] ?? '', 'Model', 120),
                'plate_or_notes' => textValue($data['plate_or_notes'] ?? '', 'Plate or notes', 180),
                'plate_no' => textValue($data['plate_no'] ?? '', 'Plate number', 40),
                'color' => textValue($data['color'] ?? '', 'Color', 60),
                'no_rangka' => textValue($data['no_rangka'] ?? '', 'Chassis number', 100),
                'no_mesin' => textValue($data['no_mesin'] ?? '', 'Engine number', 100),
                'pajak_status' => textValue($data['pajak_status'] ?? '', 'Pajak status', 60),
                'stnk_status' => textValue($data['stnk_status'] ?? '', 'STNK status', 60),
                'bpkb_status' => textValue($data['bpkb_status'] ?? '', 'BPKB status', 60),
            ];
            $andriSplit = filter_var(isAdminUser($user) ? ($data['andri_split'] ?? 50) : 50, FILTER_VALIDATE_FLOAT);
            if ($andriSplit === false || $andriSplit < 0 || $andriSplit > 100) {
                jsonResponse(['error' => 'Enter vehicle details and a valid Andri profit share (0–100%).'], 422);
            }
        }

        $db->beginTransaction();
        $vehicleId = null;
        if ($type === 'car_purchase' && $newVehicle) {
            if (isset($_FILES['photo'])) {
                $uploadedPhotoPath = saveVehiclePhotoUpload($_FILES['photo']);
            }
            $purchaseDate = substr($date, 0, 10);
            $stmt = $db->prepare("INSERT INTO vehicles
                (title, vehicle_year, model, plate_or_notes, plate_no, color, no_rangka, no_mesin, pajak_status, stnk_status, bpkb_status, purchase_date, andri_split, ovan_split, status, photo_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unsold', ?)");
            $stmt->execute([
                $vehicleTitle, $vehicleYear, $vehicleSpecs['model'], $vehicleSpecs['plate_or_notes'],
                $vehicleSpecs['plate_no'], $vehicleSpecs['color'], $vehicleSpecs['no_rangka'],
                $vehicleSpecs['no_mesin'], $vehicleSpecs['pajak_status'], $vehicleSpecs['stnk_status'],
                $vehicleSpecs['bpkb_status'], $purchaseDate, $andriSplit, 100 - $andriSplit, $uploadedPhotoPath,
            ]);
            $vehicleId = (int)$db->lastInsertId();
        } elseif (in_array($type, ['car_purchase', 'car_expense', 'car_sale'], true)) {
            $vehicleId = filter_var($data['vehicle_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$vehicleId) {
                $db->rollBack();
                jsonResponse(['error' => 'Choose a vehicle.'], 422);
            }
            $stmt = $db->prepare('SELECT id, status FROM vehicles WHERE id = ? FOR UPDATE');
            $stmt->execute([$vehicleId]);
            $vehicle = $stmt->fetch();
            if (!$vehicle || ($type === 'car_sale' && $vehicle['status'] !== 'unsold')) {
                $db->rollBack();
                jsonResponse(['error' => 'Only an existing unsold vehicle can be selected for sale.'], 422);
            }
            if ($type === 'car_purchase' && isset($_FILES['photo'])) {
                $uploadedPhotoPath = saveVehiclePhotoUpload($_FILES['photo']);
                $stmt = $db->prepare('UPDATE vehicles SET photo_path = ? WHERE id = ?');
                $stmt->execute([$uploadedPhotoPath, $vehicleId]);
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
        if ($vehicleId !== null) {
            syncVehicleDerivedState($db, (int)$vehicleId);
        }
        $db->commit();
        jsonResponse(['ok' => true, 'id' => (int)$db->lastInsertId()]);
    }

    if (in_array($method, ['PATCH', 'PUT'], true)) {
        requireDealerPartner();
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
        requireTransactionAccess($user, $transaction['tx_type']);
        $type = $data['tx_type'] ?? $transaction['tx_type'];
        $isCapital = in_array($transaction['tx_type'], ['capital_in', 'capital_out'], true);
        $allowedTypes = $isCapital
            ? ['capital_in', 'capital_out']
            : ['car_purchase', 'car_expense', 'car_sale'];
        if (!is_string($type) || !in_array($type, $allowedTypes, true)) {
            $db->rollBack();
            jsonResponse(['error' => 'Choose a valid transaction type for this entry.'], 422);
        }
        requireTransactionAccess($user, $type);
        $amount = positiveAmount($data['amount'] ?? $transaction['amount']);
        $paidBy = $data['paid_by'] ?? $transaction['paid_by'];
        if (!in_array($paidBy, ['andri', 'ovan', 'pool'], true)
            || (in_array($type, ['capital_in', 'capital_out'], true) && $paidBy !== 'andri')) {
            $db->rollBack();
            jsonResponse(['error' => 'Invalid funding partner for this transaction.'], 422);
        }
        $description = textValue($data['description'] ?? $transaction['description'], 'Description', 255);
        $date = !empty($data['date']) ? transactionDate($data['date']) : $transaction['created_at'];
        $costCategory = 'other';
        if ($type === 'car_purchase') {
            $costCategory = 'purchase';
        } elseif ($type === 'car_expense') {
            $costCategory = $data['cost_category'] ?? $transaction['cost_category'];
            if (!is_string($costCategory) || !in_array($costCategory, ['repair', 'pajak', 'denda', 'mediator_fee', 'other'], true)) {
                $db->rollBack();
                jsonResponse(['error' => 'Choose a valid expense category.'], 422);
            }
        }
        if ($type === 'car_sale' && $transaction['vehicle_id']) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM transactions WHERE vehicle_id = ? AND tx_type = 'car_sale' AND id <> ?");
            $stmt->execute([$transaction['vehicle_id'], $id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $db->rollBack();
                jsonResponse(['error' => 'This vehicle already has a sale recorded.'], 409);
            }
        }
        $stmt = $db->prepare('UPDATE transactions SET tx_type = ?, amount = ?, paid_by = ?, description = ?, created_at = ?, cost_category = ? WHERE id = ?');
        $stmt->execute([$type, $amount, $paidBy, $description, $date, $costCategory, $id]);
        if ($transaction['vehicle_id']) {
            syncVehicleDerivedState($db, (int)$transaction['vehicle_id']);
        }
        $db->commit();
        jsonResponse(['ok' => true]);
    }

    if ($method === 'DELETE') {
        requireDealerPartner();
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
        requireTransactionAccess($user, $transaction['tx_type']);
        $stmt = $db->prepare('DELETE FROM transactions WHERE id = ?');
        $stmt->execute([$id]);
        if ($transaction['vehicle_id']) {
            syncVehicleDerivedState($db, (int)$transaction['vehicle_id']);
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
