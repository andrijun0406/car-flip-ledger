<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $user = requireUser();
    $db = getDb();
    $uploadedPhotoPath = null;
    $isMultipart = str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
    $multipartPatch = $method === 'POST' && ($_POST['_method'] ?? '') === 'PATCH' && $isMultipart;
    if ($multipartPatch) {
        $method = 'PATCH';
    }

    if ($method === 'GET') {
        $status = $_GET['status'] ?? '';
        $sql = "SELECT v.id, v.title, v.vehicle_year, v.model, v.plate_or_notes, v.plate_no, v.color,
                       v.no_rangka, v.no_mesin, v.pajak_status, v.stnk_status, v.bpkb_status,
                       v.purchase_date, v.sold_date, v.status, v.andri_split, v.ovan_split, v.photo_path,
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

    if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    requireDealerPartner();
    requireCsrf();

    if ($method === 'DELETE') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            jsonResponse(['error' => 'A valid vehicle ID is required.'], 422);
        }
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT photo_path FROM vehicles WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $vehicle = $stmt->fetch();
        if (!$vehicle) {
            $db->rollBack();
            jsonResponse(['error' => 'Vehicle not found.'], 404);
        }
        $stmt = $db->prepare('DELETE FROM transactions WHERE vehicle_id = ?');
        $stmt->execute([$id]);
        $stmt = $db->prepare('DELETE FROM vehicles WHERE id = ?');
        $stmt->execute([$id]);
        $db->commit();
        $photoPath = $vehicle['photo_path'];
        if (is_string($photoPath) && str_starts_with($photoPath, 'uploads/vehicles/')) {
            $photoFile = dirname(__DIR__) . '/' . $photoPath;
            if (is_file($photoFile)) {
                unlink($photoFile);
            }
        }
        jsonResponse(['ok' => true]);
    }

    $data = $isMultipart ? $_POST : requestData();
    $isAdmin = isAdminUser($user);
    $id = $method === 'PATCH'
        ? filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : null;
    if ($method === 'PATCH' && !$id) {
        jsonResponse(['error' => 'A valid vehicle ID is required.'], 422);
    }
    $vehicle = null;
    if ($id) {
        $stmt = $db->prepare('SELECT * FROM vehicles WHERE id = ?');
        $stmt->execute([$id]);
        $vehicle = $stmt->fetch();
        if (!$vehicle) {
            jsonResponse(['error' => 'Vehicle not found.'], 404);
        }
    }
    if (!$isAdmin && (array_key_exists('andri_split', $data) || array_key_exists('ovan_split', $data))) {
        jsonResponse(['error' => 'Only investors can change profit splits.'], 403);
    }

    $title = textValue($data['title'] ?? ($vehicle['title'] ?? ''), 'Vehicle title', 180, true);
    $yearKey = array_key_exists('vehicle_year', $data) ? 'vehicle_year' : (array_key_exists('year', $data) ? 'year' : null);
    $year = $yearKey !== null
        ? vehicleYearValue($data[$yearKey])
        : ($vehicle['vehicle_year'] ?? null);
    $specs = [
        'model' => textValue($data['model'] ?? ($vehicle['model'] ?? ''), 'Model', 120),
        'plate_or_notes' => textValue($data['plate_or_notes'] ?? ($vehicle['plate_or_notes'] ?? ''), 'Plate or notes', 180),
        'plate_no' => textValue($data['plate_no'] ?? ($vehicle['plate_no'] ?? ''), 'Plate number', 40),
        'color' => textValue($data['color'] ?? ($vehicle['color'] ?? ''), 'Color', 60),
        'no_rangka' => textValue($data['no_rangka'] ?? ($vehicle['no_rangka'] ?? ''), 'Chassis number', 100),
        'no_mesin' => textValue($data['no_mesin'] ?? ($vehicle['no_mesin'] ?? ''), 'Engine number', 100),
        'pajak_status' => textValue($data['pajak_status'] ?? ($vehicle['pajak_status'] ?? ''), 'Pajak status', 60),
        'stnk_status' => textValue($data['stnk_status'] ?? ($vehicle['stnk_status'] ?? ''), 'STNK status', 60),
        'bpkb_status' => textValue($data['bpkb_status'] ?? ($vehicle['bpkb_status'] ?? ''), 'BPKB status', 60),
    ];
    $notes = $specs['plate_or_notes'];
    $andriSplit = $isAdmin
        ? filter_var($data['andri_split'] ?? ($vehicle['andri_split'] ?? 50), FILTER_VALIDATE_FLOAT)
        : ($vehicle['andri_split'] ?? 50.0);
    $ovanSplit = $isAdmin
        ? filter_var($data['ovan_split'] ?? ($vehicle['ovan_split'] ?? 50), FILTER_VALIDATE_FLOAT)
        : ($vehicle['ovan_split'] ?? 50.0);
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

    $photoPath = $isMultipart ? saveVehiclePhotoUpload($_FILES['photo'] ?? null) : null;
    if ($photoPath !== null) {
        $uploadedPhotoPath = $photoPath;
    } elseif ($vehicle) {
        $photoPath = $vehicle['photo_path'];
    }

    if ($method === 'POST') {
        $stmt = $db->prepare("INSERT INTO vehicles
            (title, vehicle_year, model, plate_or_notes, plate_no, color, no_rangka, no_mesin, pajak_status, stnk_status, bpkb_status, andri_split, ovan_split, photo_path, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unsold')");
        $stmt->execute([
            $title, $year, $specs['model'], $notes, $specs['plate_no'], $specs['color'],
            $specs['no_rangka'], $specs['no_mesin'], $specs['pajak_status'], $specs['stnk_status'],
            $specs['bpkb_status'], $andriSplit, $ovanSplit, $photoPath,
        ]);
        jsonResponse(['ok' => true, 'id' => (int)$db->lastInsertId()]);
    }

    $stmt = $db->prepare('UPDATE vehicles SET title = ?, vehicle_year = ?, model = ?, plate_or_notes = ?, plate_no = ?, color = ?, no_rangka = ?, no_mesin = ?, pajak_status = ?, stnk_status = ?, bpkb_status = ?, andri_split = ?, ovan_split = ?, photo_path = ? WHERE id = ?');
    $stmt->execute([
        $title, $year, $specs['model'], $notes, $specs['plate_no'], $specs['color'],
        $specs['no_rangka'], $specs['no_mesin'], $specs['pajak_status'], $specs['stnk_status'],
        $specs['bpkb_status'], $andriSplit, $ovanSplit, $photoPath, $id,
    ]);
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
