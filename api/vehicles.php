<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    requireUser();
    $db = getDb();

    if ($method === 'GET') {
        $status = $_GET['status'] ?? '';
        $sql = "SELECT v.id, v.title, v.plate_or_notes, v.purchase_date, v.sold_date, v.status,
                       v.andri_split, v.ovan_split,
                       COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') THEN t.amount ELSE 0 END), 0) AS total_cost,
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
        jsonResponse(['vehicles' => $stmt->fetchAll()]);
    }

    if ($method !== 'PATCH') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    requireAdmin();
    requireCsrf();
    $data = requestData();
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
    $stmt = $db->prepare('UPDATE vehicles SET title = ?, plate_or_notes = ?, andri_split = ?, ovan_split = ? WHERE id = ?');
    $stmt->execute([$title, $notes, $andriSplit, $ovanSplit, $id]);
    jsonResponse(['ok' => true]);
} catch (Throwable $error) {
    apiFailure($error);
}
