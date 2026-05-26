<?php
// api/calendar.php - Calendar Events JSON API
require_once __DIR__ . '/../config/auth.php';
// requireLogin(); // API is public now
header('Content-Type: application/json');

$pdo = getDB();
$events = [];

// Calendar events
$rows = $pdo->query("SELECT ce.*, p.name as project_name FROM calendar_events ce LEFT JOIN projects p ON ce.project_id=p.id ORDER BY ce.event_date")->fetchAll();
foreach ($rows as $r) {
    $events[] = [
        'id'    => 'evt_' . $r['id'],
        'title' => $r['title'],
        'start' => $r['event_date'],
        'end'   => $r['end_date'] ?? null,
        'color' => $r['color'],
        'extendedProps' => [
            'type'        => $r['event_type'],
            'description' => $r['description'],
            'project'     => $r['project_name']
        ]
    ];
}

// Project deadlines
$projs = $pdo->query("SELECT id, name, end_date, status FROM projects WHERE is_deleted=0 AND end_date IS NOT NULL ORDER BY end_date")->fetchAll();
foreach ($projs as $p) {
    if ($p['status'] === 'completed' || $p['status'] === 'closed') continue;
    $events[] = [
        'id'    => 'prj_' . $p['id'],
        'title' => '📌 ' . mb_substr($p['name'],0,30),
        'start' => $p['end_date'],
        'color' => '#1565C0',
        'url'   => BASE_URL . '/projects/view.php?id=' . $p['id'],
        'extendedProps' => ['type'=>'project','project'=>$p['name']]
    ];
}

echo json_encode($events, JSON_UNESCAPED_UNICODE);
