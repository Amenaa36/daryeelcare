
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$pageTitle = "Today's Numbers";

$stmt = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM appointments
    WHERE appointment_date = ?
    GROUP BY status
");

$stmt->execute([date('Y-m-d')]);

$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$total = array_sum($counts);

$booked = (int)($counts['booked'] ?? 0);
$completed = (int)($counts['completed'] ?? 0);
$cancelled = (int)($counts['cancelled'] ?? 0);
$noShows = (int)($counts['no_show'] ?? 0);

require __DIR__ . '/../../includes/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Admin Dashboard</p>
        <h1>Today's Numbers</h1>
        <p>Appointment statistics for today.</p>
    </div>
</section>

<div class="section">
    <h2>Appointment Statistics</h2>
</div>

<div class="tiles">

    <div class="tile">
        <b>Total Appointments</b>
        <h1><?= e($total) ?></h1>
    </div>

    <div class="tile">
        <b>Booked</b>
        <h1><?= e($booked) ?></h1>
    </div>

    <div class="tile">
        <b>Completed</b>
        <h1><?= e($completed) ?></h1>
    </div>

    <div class="tile">
        <b>Cancelled</b>
        <h1><?= e($cancelled) ?></h1>
    </div>

    <div class="tile">
        <b>No-shows</b>
        <h1><?= e($noShows) ?></h1>
    </div>

</div>

<a class="btn btn-primary"
   href="<?= BASE_URL ?>/pages/admin/dashboard.php">
    Back to Dashboard
</a>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
