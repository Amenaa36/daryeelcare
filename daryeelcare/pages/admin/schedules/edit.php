
<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

// Find schedule
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT * FROM doctor_schedules WHERE id = ?"
);
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$errors = [];

$old = [
    'start_time' => $schedule['start_time'],
    'end_time' => $schedule['end_time'],
    'slot_minutes' => $schedule['slot_minutes']
];

// Update schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    // Validate times
    if (!$old['start_time'] || !$old['end_time']) {
        $errors[] = 'Enter both start and end times.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'Start time must be before end time.';
    }

    // Validate slot minutes
    $slot = filter_var(
        $old['slot_minutes'],
        FILTER_VALIDATE_INT
    );

    if ($slot === false || $slot < 1 || $slot > 255) {
        $errors[] = 'Slot minutes must be between 1 and 255.';
    }

    // Save changes
    if (!$errors) {
        $stmt = $pdo->prepare(
            "UPDATE doctor_schedules
             SET start_time = ?,
                 end_time = ?,
                 slot_minutes = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $old['start_time'],
            $old['end_time'],
            $slot,
            $id
        ]);

        flash('success', 'Schedule updated successfully.');

        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Edit schedule';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="card form-card">

    <h1>Edit Doctor Schedule</h1>

    <p>
        Doctor:
        <b><?= e($schedule['doctor_id']) ?></b>
    </p>

    <p>
        Working Day:
        <b><?= e($days[$schedule['day_of_week']] ?? 'Unknown') ?></b>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <form method="post">

        <?= csrf_field() ?>

        <label>Start Time
            <input
                type="time"
                name="start_time"
                value="<?= e($old['start_time']) ?>"
                required>
        </label>

        <label>End Time
            <input
                type="time"
                name="end_time"
                value="<?= e($old['end_time']) ?>"
                required>
        </label>

        <label>Appointment Length (Minutes)
            <input
                type="number"
                name="slot_minutes"
                min="1"
                max="255"
                value="<?= e($old['slot_minutes']) ?>"
                required>
        </label>

        <button class="btn btn-primary" type="submit">
            Save Changes
        </button>

        <a class="btn btn-light" href="index.php">
            Cancel
        </a>

    </form>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
