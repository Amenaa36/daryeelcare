<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$errors = [];

$doctor_id = '';
$day_of_week = '';
$start_time = '';
$end_time = '';
$slot_minutes = '20';

// Get all active doctors
$stmt = $pdo->query(
    "SELECT d.id, u.full_name
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     WHERE u.is_active = 1
     ORDER BY u.full_name"
);

$doctors = $stmt->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $doctor_id = (int) ($_POST['doctor_id'] ?? 0);
    $day_of_week = (int) ($_POST['day_of_week'] ?? 0);
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $slot_minutes = (int) ($_POST['slot_minutes'] ?? 20);

    // Check doctor
    $checkDoctor = $pdo->prepare(
        "SELECT id FROM doctors WHERE id = ?"
    );
    $checkDoctor->execute([$doctor_id]);

    if (!$checkDoctor->fetch()) {
        $errors[] = 'Please select a valid doctor.';
    }

    // Check day
    if (!isset($days[$day_of_week])) {
        $errors[] = 'Please select a valid day.';
    }

    // Check times
    if (
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start_time) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end_time)
    ) {
        $errors[] = 'Please enter valid working hours.';
    } elseif ($start_time >= $end_time) {
        $errors[] = 'Start time must be before end time.';
    }

    // Check slot minutes
    if ($slot_minutes < 5 || $slot_minutes > 60) {
        $errors[] = 'Slot length must be between 5 and 60 minutes.';
    }

    // Check duplicate schedule
    if (!$errors) {

        $check = $pdo->prepare(
            "SELECT id FROM doctor_schedules
             WHERE doctor_id = ? AND day_of_week = ?"
        );

        $check->execute([$doctor_id, $day_of_week]);

        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule on this day.';
        }
    }

    // Insert schedule
    if (!$errors) {

        $stmt = $pdo->prepare(
            "INSERT INTO doctor_schedules
             (doctor_id, day_of_week, start_time, end_time, slot_minutes)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $doctor_id,
            $day_of_week,
            $start_time,
            $end_time,
            $slot_minutes
        ]);

        flash('success', 'Doctor schedule added successfully.');

        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Add schedule';

require __DIR__ . '/../../../includes/header.php';
?>

<div class="card form-card">

    <h1>Add Doctor Schedule</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <form method="POST">

        <?= csrf_field() ?>

        <label>Doctor</label>

        <select name="doctor_id" required>
            <option value="">Select Doctor</option>

            <?php foreach ($doctors as $doctor): ?>
                <option
                    value="<?= (int)$doctor['id'] ?>"
                    <?= $doctor_id == $doctor['id'] ? 'selected' : '' ?>>

                    <?= e($doctor['full_name']) ?>

                </option>
            <?php endforeach; ?>

        </select>

        <label>Day of Week</label>

        <select name="day_of_week" required>

            <option value="">Select Day</option>

            <?php foreach ($days as $number => $day): ?>

                <option
                    value="<?= $number ?>"
                    <?= $day_of_week == $number ? 'selected' : '' ?>>

                    <?= e($day) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <label>Start Time</label>

        <input
            type="time"
            name="start_time"
            value="<?= e($start_time) ?>"
            required
        >

        <label>End Time</label>

        <input
            type="time"
            name="end_time"
            value="<?= e($end_time) ?>"
            required
        >

        <label>Slot Minutes</label>

        <input
            type="number"
            name="slot_minutes"
            min="5"
            max="60"
            value="<?= e($slot_minutes) ?>"
            required
        >

        <button type="submit" class="btn btn-primary">
            Save Schedule
        </button>

        <a href="index.php" class="btn btn-light">
            Cancel
        </a>

    </form>

</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>