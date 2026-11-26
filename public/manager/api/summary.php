<?php
require __DIR__ . '/../../../includes/auth.php';
require __DIR__ . '/../../../includes/db.php';

requireRole('manager');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

try {
    $timezone = new DateTimeZone('Africa/Nairobi');
    $today = new DateTimeImmutable('today', $timezone);

    $period = $_GET['period'] ?? 'all';
    $allowedPeriods = [
        'all', 'today', 'yesterday',
        '7days', '30days', 'year', 'custom'
    ];

    if (!in_array($period, $allowedPeriods, true)) {
        http_response_code(400);
        throw new InvalidArgumentException('Invalid reporting period.');
    }

    $facility = $_GET['facility'] ?? 'all';

    if (!in_array($facility, ['all', '1', '2'], true)) {
        http_response_code(400);
        throw new InvalidArgumentException('Invalid facility selection.');
    }

    $facilityId = $facility === 'all' ? null : (int) $facility;

    $startDate = null;
    $endDate = null;

    switch ($period) {
        case 'today':
            $startDate = $today;
            $endDate = $today->modify('+1 day');
            break;

        case 'yesterday':
            $startDate = $today->modify('-1 day');
            $endDate = $today;
            break;

        case '7days':
            $startDate = $today->modify('-6 days');
            $endDate = $today->modify('+1 day');
            break;

        case '30days':
            $startDate = $today->modify('-29 days');
            $endDate = $today->modify('+1 day');
            break;

        case 'year':
            $startDate = $today->setDate(
                (int) $today->format('Y'), 1, 1
            );
            $endDate = $today->modify('+1 day');
            break;

        case 'custom':
            $startInput = $_GET['start_date'] ?? '';
            $endInput = $_GET['end_date'] ?? '';

            $startParsed = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $startInput,
                $timezone
            );

            $endParsed = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $endInput,
                $timezone
            );

            if (
                !$startParsed ||
                !$endParsed ||
                $startParsed->format('Y-m-d') !== $startInput ||
                $endParsed->format('Y-m-d') !== $endInput ||
                $endParsed < $startParsed
            ) {
                http_response_code(400);
                throw new InvalidArgumentException(
                    'Please provide a valid custom date range.'
                );
            }

            $startDate = $startParsed;
            $endDate = $endParsed->modify('+1 day');
            break;
    }

    $conditions = [];
    $params = [];

    if ($startDate !== null && $endDate !== null) {
        $conditions[] = "created_at >= :start_at AND created_at < :end_at";
        $params[':start_at'] = $startDate->format('Y-m-d H:i:s');
        $params[':end_at'] = $endDate->format('Y-m-d H:i:s');
    }

    if ($facilityId !== null) {
        $conditions[] = "facility_id = :facility_id";
        $params[':facility_id'] = $facilityId;
    }

    $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

    // Determine whether to group trends daily or monthly.
    $daysInRange = null;

    if ($startDate !== null && $endDate !== null) {
        $daysInRange = (int) $startDate->diff($endDate)->days;
    }

    $trendFormat = (
        $daysInRange !== null && $daysInRange <= 90
    ) ? '%Y-%m-%d' : '%Y-%m';

    // 1. Summary statistics.
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_calls,
            COALESCE(SUM(did_ring = 'yes'), 0) AS calls_rang,
            COALESCE(SUM(did_ring = 'no'), 0) AS calls_not_rang
        FROM outgoing_call_register
        $where
    ");

    $stmt->execute($params);
    $summary = $stmt->fetch();

    // 2. Operators currently on active duty.
    $activeSql = "
        SELECT COUNT(DISTINCT ds.operator_id)
        FROM operator_duty_sessions ds
        INNER JOIN users u ON u.id = ds.operator_id
        WHERE ds.ended_at IS NULL
          AND u.role = 'switchboard'
          AND u.status = 'active'
    ";

    $activeParams = [];

    if ($facilityId !== null) {
        $activeSql .= " AND ds.facility_id = :active_facility";
        $activeParams[':active_facility'] = $facilityId;
    }

    $activeStmt = $pdo->prepare($activeSql);
    $activeStmt->execute($activeParams);
    $activeOperators = (int) $activeStmt->fetchColumn();

    // 3. Number of active operators who registered calls.
    $operatorConditions = ["u.role = 'switchboard'", "u.status = 'active'"];
    $operatorParams = [];

    if ($startDate !== null && $endDate !== null) {
        $operatorConditions[] = "c.created_at >= :start_at AND c.created_at < :end_at";
        $operatorParams[':start_at'] = $params[':start_at'];
        $operatorParams[':end_at'] = $params[':end_at'];
    }

    if ($facilityId !== null) {
        $operatorConditions[] = "c.facility_id = :facility_id";
        $operatorParams[':facility_id'] = $facilityId;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.operator_id)
        FROM outgoing_call_register c
        INNER JOIN users u ON u.id = c.operator_id
        WHERE " . implode(" AND ", $operatorConditions)
    );

    $stmt->execute($operatorParams);
    $operatorsWithCalls = (int) $stmt->fetchColumn();

    // 4. Daily or monthly call trends.
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(created_at, '$trendFormat') AS period_label,
            COUNT(*) AS total_calls,
            COALESCE(SUM(did_ring = 'yes'), 0) AS calls_rang,
            COALESCE(SUM(did_ring = 'no'), 0) AS calls_not_rang
        FROM outgoing_call_register
        $where
        GROUP BY period_label
        ORDER BY period_label ASC
    ");

    $stmt->execute($params);
    $trends = $stmt->fetchAll();

    // 5. Peak calling hours.
    $stmt = $pdo->prepare("
        SELECT
            HOUR(created_at) AS hour,
            COUNT(*) AS total_calls
        FROM outgoing_call_register
        $where
        GROUP BY HOUR(created_at)
        ORDER BY hour ASC
    ");

    $stmt->execute($params);
    $hourlyResults = $stmt->fetchAll();

    // Include all 24 hours, including hours with zero calls.
    $hourly = array_fill(0, 24, 0);

    foreach ($hourlyResults as $row) {
        $hourly[(int) $row['hour']] = (int) $row['total_calls'];
    }

    $hourlyData = [];

    for ($hour = 0; $hour < 24; $hour++) {
        $hourlyData[] = [
            'hour' => sprintf('%02d:00', $hour),
            'total_calls' => $hourly[$hour]
        ];
    }

    // 6. Operator performance.
    // These are aggregate counts, not individual call records.
    $stmt = $pdo->prepare("
        SELECT
            u.id AS operator_id,
            COALESCE(
                NULLIF(u.full_name, ''),
                u.username
            ) AS operator_name,
            COUNT(c.id) AS total_calls,
            COALESCE(SUM(c.did_ring = 'yes'), 0) AS calls_rang,
            COALESCE(SUM(c.did_ring = 'no'), 0) AS calls_not_rang
        FROM users u
        LEFT JOIN outgoing_call_register c
            ON c.operator_id = u.id
            " . ($startDate !== null && $endDate !== null ? "
                AND c.created_at >= :start_at
                AND c.created_at < :end_at
            " : "") . "
            " . ($facilityId !== null ? "
                AND c.facility_id = :facility_id
            " : "") . "
        WHERE u.role = 'switchboard'
        AND u.status = 'active'
        GROUP BY u.id, u.full_name, u.username
        ORDER BY total_calls DESC, operator_name ASC
    ");

    $stmt->execute($params);
    $operatorResults = $stmt->fetchAll();

    $operators = [];

    foreach ($operatorResults as $row) {
        $operators[] = [
            'operator_name' => $row['operator_name'],
            'total_calls' => (int) $row['total_calls'],
            'calls_rang' => (int) $row['calls_rang'],
            'calls_not_rang' => (int) $row['calls_not_rang']
        ];
    }

    // 7. Frequently dialled numbers.
    $stmt = $pdo->prepare("
        SELECT
            number_called,
            COUNT(*) AS total_calls,
            COALESCE(SUM(did_ring = 'yes'), 0) AS calls_rang,
            COALESCE(SUM(did_ring = 'no'), 0) AS calls_not_rang
        FROM outgoing_call_register
        $where
        GROUP BY number_called
        ORDER BY total_calls DESC, number_called ASC
        LIMIT 10
    ");

    $stmt->execute($params);
    $popularResults = $stmt->fetchAll();

    $popularNumbers = [];

    foreach ($popularResults as $row) {
        $popularNumbers[] = [
            'number_called' => $row['number_called'],
            'total_calls' => (int) $row['total_calls'],
            'calls_rang' => (int) $row['calls_rang'],
            'calls_not_rang' => (int) $row['calls_not_rang']
        ];
    }

    // 8. Response containing aggregate data only.
    echo json_encode([
        'success' => true,
        'facility' => $facility,
        'period' => [
            'type' => $period,
            'start_date' => $startDate?->format('Y-m-d'),
            'end_date' => $endDate?->modify('-1 day')->format('Y-m-d'),
            'timezone' => 'Africa/Nairobi',
            'trend_grouping' => $trendFormat === '%Y-%m-%d'
                ? 'daily'
                : 'monthly'
        ],
        'data' => [
            'total_calls' => (int) $summary['total_calls'],
            'calls_rang' => (int) $summary['calls_rang'],
            'calls_not_rang' => (int) $summary['calls_not_rang'],
            'active_operators' => $activeOperators,
            'operators_with_calls' => $operatorsWithCalls
        ],
        'trends' => $trends,
        'hourly' => $hourlyData,
        'operators' => $operators,
        'popular_numbers' => $popularNumbers
    ], JSON_THROW_ON_ERROR);

} catch (InvalidArgumentException $e) {
    if (http_response_code() < 400) {
        http_response_code(400);
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    error_log('Manager analytics error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve management statistics.'
    ]);
}
