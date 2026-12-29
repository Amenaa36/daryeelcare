
<?php
// pages/doctor/dashboard.php
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$user = current_user();
$pageTitle = 'Doctor dashboard';

require __DIR__ . '/../../includes/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Doctor dashboard</p>

        <h1>Welcome, <?= e($user['name']) ?></h1>

        <p>
            You are logged in as <b>doctor</b>.
            Your pages are listed below.
        </p>
    </div>

    <span class="chip">
        <i class="icon ic-calendar"></i>
        <?= date('l, j F Y') ?>
    </span>
</section>

<div class="section section-head">
    <h2>My work</h2>
</div>

<div class="tiles">

    <!-- Today's appointments -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/doctor/today.php">

        <span class="icon-box">
            <i class="icon ic-clock"></i>
        </span>

        <b>Today</b>

        <span>Today's appointments in time order</span>

        <em>Open appointments</em>
    </a>


    <!-- Record patient visit -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/doctor/visit.php">

        <span class="icon-box">
            <i class="icon ic-clipboard"></i>
        </span>

        <b>Record visit</b>

        <span>Diagnosis, prescription, notes</span>

        <em>Record visit</em>
    </a>


    <!-- Laboratory results -->
    <a class="tile"
       href="<?= BASE_URL ?>/pages/doctor/lab-result.php">

        <span class="icon-box">
            <i class="icon ic-file"></i>
        </span>

        <b>Lab results</b>

        <span>Add a test and a file to a visit</span>

        <em>Manage lab results</em>
    </a>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
