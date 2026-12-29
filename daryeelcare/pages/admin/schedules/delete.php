<?php

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Check CSRF token
check_csrf();

// Get schedule ID
$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Invalid schedule ID.');
    redirect('/pages/admin/schedules/index.php');
}

// Check if schedule exists
$stmt = $pdo->prepare(
    'SELECT id FROM doctor_schedules WHERE id = ?'
);

$stmt->execute([$id]);

if (!$stmt->fetch()) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

// Delete schedule
$stmt = $pdo->prepare(
    'DELETE FROM doctor_schedules WHERE id = ?'
);

$stmt->execute([$id]);

flash('success', 'Schedule deleted successfully.');

redirect('/pages/admin/schedules/index.php');