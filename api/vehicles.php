<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uploadedPhotoPath = null;
    $multipartPatch = $method === 'POST'
        && ($_POST['_method'] ?? '') === 'PATCH'
        && str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    if ($multipartPatch) {
        $method = 'PATCH';
    }
    requireUser();
    $db = getDb();

    if ($method === 'GET') {
        $status = $_GET['status'] ?? '';
        $sql = "SELECT v.id, v.title, v.plate_or_notes, v.purchase_date, v.sold_date, v.status,
                       v.andri_split, v.ovan_split, v.photo_path,
                       COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') THEN t.amount ELSE 0 END), 0) AS total_cost,
                       COALESCE(SUM(CASE WHEN t.tx_type = 'car_purchase' THEN t.amount ELSE 0 END), 0) AS purchase_cost,
                       COALESCE(SUM(CASE WHEN t.tx_type = 'car_expense' THEN t.amount ELSE 0 END), 0) AS expense_cost,
                       COALESCE(SUM(CASE WHEN t.tx_type = 'car_sale' THEN t.amount ELSE 0 END), 0) AS sale_amount
                FROM vehicles v LEFT JOIN transactions t ON t.vehicle_id = v.id";
        $params = [];
        if (in_array($status, ['sold', 'unsold'], true)) {
            $sql .= ' WHERE v.status = ?';
            $params[] = $status;
        }
        $sql .= ' GROUP BY v.id ORDER BY CASE WHEN v.status = \'unsold\' THEN 0 ELSE 1 END, COALESCE(v.sold_date, v.purchase_date) DESC, v.id DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $vehicles = $stmt->fetchAll();
        $transactions = $db->query("SELECT id, vehicle_id, tx_type,
                                           CASE WHEN tx_type = 'car_purchase' THEN 'purchase' ELSE cost_category END AS cost_category,
                                           amount, description, paid_by, DATE(created_at) AS tx_date
                                    FROM transactions
                                    WHERE vehicle_id IS NOT NULL AND tx_type IN ('car_purchase', 'car_expense', 'car_sale')
                                    ORDER BY created_at, id")->fetchAll();
        $byVehicle = [];
        foreach ($transactions as $transaction) {
            $byVehicle[(int)$transaction['vehicle_id']][] = $transaction;
        }
        foreach ($vehicles as &$vehicle) {
            $vehicle['transactions'] = $byVehicle[(int)$vehicle['id']] ?? [];
            $vehicle['net_profit'] = (int)$vehicle['sale_amount'] - (int)$vehicle['total_cost'];
            $vehicle['andri_profit'] = (int)round($vehicle['net_profit'] * (float)$vehicle['andri_split'] / 100);
            $vehicle['ovan_profit'] = $vehicle['net_profit'] - $vehicle['andri_profit'];
        }
        unset($vehicle);
        jsonResponse(['vehicles' => $vehicles]);
    }

    if ($method !== 'PATCH') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    requireAdmin();
    requireCsrf();
    $data = $multipartPatch ? $_POST : requestData();
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        jsonResponse(['error' => 'A valid vehicle ID is required.'], 422);
    }
    $stmt = $db->prepare('SELECT * FROM vehicles WHERE id = ?');
    $stmt->execute([$id]);
    $vehicle = $stmt->fetch();
    if (!$vehicle) {
        jsonResponse(['error' => 'Vehicle not found.'], 404);
    }
    $title = textValue($data['title'] ?? $vehicle['title'], 'Vehicle title', 180, true);
    $notes = textValue($data['plate_or_notes'] ?? $vehicle['plate_or_notes'], 'Plate or notes', 180);
    $andriSplit = filter_var($data['andri_split'] ?? $vehicle['andri_split'], FILTER_VALIDATE_FLOAT);
    $ovanSplit = filter_var($data['ovan_split'] ?? $vehicle['ovan_split'], FILTER_VALIDATE_FLOAT);
    if ($andriSplit === false || $ovanSplit === false) {
        jsonResponse(['error' => 'Enter valid profit shares totaling 100%.'], 422);
    }
    $andriSplit = round((float)$andriSplit, 2);
    $ovanSplit = round((float)$ovanSplit, 2);
    if (!is_finite($andriSplit) || !is_finite($ovanSplit)
        || $andriSplit < 0 || $andriSplit > 100 || $ovanSplit < 0 || $ovanSplit > 100
        || abs($andriSplit + $ovanSplit - 100) > 0.001) {
        jsonResponse(['error' => 'Enter a title and valid profit shares totaling 100%.'], 422);
    }
    $photoPath = $multipartPatch ? saveVehiclePhotoUpload($_FILES['photo'] ?? null) : null;
    if ($photoPath !== null) {
        $uploadedPhotoPath = $photoPath;
        $stmt = $db->prepare('UPDATE vehicles SET title = ?, plate_or_notes = ?, andri_split = ?, ovan_split = ?, photo_path = ? WHERE id = ?');
        $stmt->execute([$title, $notes, $andriSplit, $ovanSplit, $photoPath, $id]);
    } else {
        $stmt = $db->prepare('UPDATE vehicles SET title = ?, plate_or_notes = ?, andri_split = ?, ovan_split = ? WHERE id = ?');
        $stmt->execute([$title, $notes, $andriSplit, $ovanSplit, $id]);
    }
    jsonResponse(['ok' => true]);
} catch (Throwable $error) {
    if (isset($uploadedPhotoPath) && is_string($uploadedPhotoPath)) {
        $photoFile = dirname(__DIR__) . '/' . $uploadedPhotoPath;
        if (is_file($photoFile)) {
            unlink($photoFile);
        }
    }
    apiFailure($error);
}
