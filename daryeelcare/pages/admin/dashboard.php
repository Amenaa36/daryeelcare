
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$user = current_user();

// Today's appointment statistics
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM appointments
    WHERE appointment_date = ?
    GROUP BY status
");

$stmt->execute([date('Y-m-d')]);

$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$total = array_sum($counts);

$completed = (int)($counts['completed'] ?? 0);
$cancelled = (int)($counts['cancelled'] ?? 0);
$noShows = (int)($counts['no_show'] ?? 0);

$pageTitle = 'Admin Dashboard';

require __DIR__ . '/../../includes/header.php';

?>

<section class="welcome">

    <div>
        <p class="eyebrow">Admin Dashboard</p>

        <h1>
            Welcome, <?= e($user['name']) ?>
        </h1>

        <p>
            You are logged in as <b>admin</b>.
            Manage the clinic below.
        </p>
    </div>

    <span class="chip">
        <i class="icon ic-calendar"></i>
        <?= date('l, j F Y') ?>
    </span>

</section>

<div class="section section-head">
    <h2>Manage the Clinic</h2>
</div>

<div class="tiles">

    <!-- Departments -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/admin/departments/index.php">

        <span class="icon-box">
            <i class="icon ic-building"></i>
        </span>

        <b>Departments</b>

        <span>Add and edit clinic sections</span>

        <em>Open</em>

    </a>


    <!-- Doctors -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/admin/doctors/index.php">

        <span class="icon-box">
            <i class="icon ic-users"></i>
        </span>

        <b>Doctors</b>

        <span>Add, edit and deactivate doctors</span>

        <em>Open</em>

    </a>


    <!-- Schedules -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/admin/schedules/index.php">

        <span class="icon-box">
            <i class="icon ic-clock"></i>
        </span>

        <b>Schedules</b>

        <span>Working days and hours</span>

        <em>Open</em>

    </a>


    <!-- Today's Numbers -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/admin/today-numbers.php">

        <span class="icon-box">
            <i class="icon ic-chart"></i>
        </span>

        <b>Today's Numbers</b>

        <span>
            Appointments: <?= e($total) ?>
            · Completed: <?= e($completed) ?>
            · Cancelled: <?= e($cancelled) ?>
            · No-shows: <?= e($noShows) ?>
        </span>

        <em>View details</em>

    </a>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
