
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Check that the user is logged in
require_login();

$user = current_user();

// Allow only these three roles
$allowedRoles = ['patient', 'doctor', 'admin'];

if (!$user || !in_array($user['role'], $allowedRoles, true)) {
    http_response_code(403);
    exit('Access denied.');
}

$pageTitle = 'My Profile';

require __DIR__ . '/../includes/header.php';

?>

<section class="welcome">

    <div>
        <p class="eyebrow">DaryeelCare Account</p>

        <h1>My Profile</h1>

        <p>Welcome to your personal account.</p>
    </div>

</section>

<div class="section section-head">
    <h2>Personal Information</h2>
</div>

<div class="tile" style="max-width:650px;">

    <div class="icon-box">
        <i class="icon ic-users"></i>
    </div>

    <h2><?= e($user['name']) ?></h2>

    <p>
        <b>Name:</b>
        <?= e($user['name']) ?>
    </p>

    <p>
        <b>Role:</b>
        <?= e(strtoupper($user['role'])) ?>
    </p>

    <p>
        <b>Account:</b>
        Active
    </p>

    <a class="btn btn-primary"
       href="<?= BASE_URL ?>/pages/<?= e($user['role']) ?>/dashboard.php">

        Back to Dashboard

    </a>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
