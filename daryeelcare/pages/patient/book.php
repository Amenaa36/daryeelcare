<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$errors = [];
$freeTimes = [];

$departments = $pdo->query(
    "SELECT id, name FROM departments
     WHERE is_active = 1 ORDER BY name"
)->fetchAll();

// Find logged-in patient's ID
$stmt = $pdo->prepare(
    "SELECT id FROM patients WHERE user_id = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    exit('Patient account not found.');
}

$departmentId = (int) ($_GET['department_id'] ?? $_POST['department_id'] ?? 0);
$doctorId = (int) ($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$date = $_GET['date'] ?? $_POST['date'] ?? '';
$reason = trim($_POST['reason'] ?? '');
$selectedTime = $_POST['appointment_time'] ?? '';

$doctors = [];

if ($departmentId > 0) {
    $stmt = $pdo->prepare(
        "SELECT d.id, u.full_name
         FROM doctors d
         JOIN users u ON u.id = d.user_id
         WHERE d.department_id = ?
         AND u.is_active = 1
         ORDER BY u.full_name"
    );
    $stmt->execute([$departmentId]);
    $doctors = $stmt->fetchAll();
}

// Generate free appointment times
$getFreeTimes = function ($doctorId, $date) use ($pdo) {

    $day = (int) date('N', strtotime($date));

    $stmt = $pdo->prepare(
        "SELECT start_time, end_time, slot_minutes
         FROM doctor_schedules
         WHERE doctor_id = ? AND day_of_week = ?"
    );
    $stmt->execute([$doctorId, $day]);

    $schedule = $stmt->fetch();

    if (!$schedule) {
        return [];
    }

    $stmt = $pdo->prepare(
        "SELECT appointment_time
         FROM appointments
         WHERE doctor_id = ?
         AND appointment_date = ?
         AND slot_active = 1"
    );
    $stmt->execute([$doctorId, $date]);

    $taken = array_map(
        fn($t) => substr($t, 0, 5),
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

    $free = [];

    $time = strtotime($schedule['start_time']);
    $end = strtotime($schedule['end_time']);

    while ($time < $end) {

        $t = date('H:i', $time);

        if (!in_array($t, $taken, true)) {
            $free[] = $t;
        }

        $time += (int) $schedule['slot_minutes'] * 60;
    }

    return $free;
};

// Validate date and doctor
$validDate = false;

if ($date !== '') {

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    $today = new DateTime('today');
    $lastDay = (clone $today)->modify('+30 days');

    if (
        $dateObject &&
        $dateObject->format('Y-m-d') === $date &&
        $dateObject >= $today &&
        $dateObject <= $lastDay
    ) {
        $validDate = true;
    }
}

// Handle booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    if (!$validDate) {
        $errors[] = 'Choose a valid date within the next 30 days.';
    }

    if (!$errors) {

        $stmt = $pdo->prepare(
            "SELECT id FROM doctors
             WHERE id = ? AND department_id = ?"
        );
        $stmt->execute([$doctorId, $departmentId]);

        if (!$stmt->fetch()) {
            $errors[] = 'Invalid doctor selection.';
        }
    }

    if (!$errors) {

        $freeTimes = $getFreeTimes($doctorId, $date);

        if (!in_array($selectedTime, $freeTimes, true)) {
            $errors[] = 'This appointment time is no longer available.';
        }

        // Check the appointment time is still in the future
        if (
            $date === date('Y-m-d') &&
            strtotime($date . ' ' . $selectedTime) <= time()
        ) {
            $errors[] = 'Choose a future appointment time.';
        }
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO appointments
                 (patient_id, doctor_id, appointment_date,
                  appointment_time, reason, status, slot_active)
                 VALUES (?, ?, ?, ?, ?, 'booked', 1)"
            );

            $stmt->execute([
                $patientId,
                $doctorId,
                $date,
                $selectedTime,
                $reason ?: null
            ]);

            flash('success', 'Appointment booked successfully.');

            redirect('/pages/patient/my-appointments.php');

        } catch (PDOException $e) {

            $errors[] = 'This time has already been booked. Please choose another time.';
        }
    }
}

// Show free times after GET form submission
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    $departmentId > 0 &&
    $doctorId > 0 &&
    $validDate
) {

    $stmt = $pdo->prepare(
        "SELECT id FROM doctors
         WHERE id = ? AND department_id = ?"
    );
    $stmt->execute([$doctorId, $departmentId]);

    if ($stmt->fetch()) {
        $freeTimes = $getFreeTimes($doctorId, $date);
    }
}

$pageTitle = 'Book an appointment';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Book an Appointment</h1>
</div>

<div class="card form-card">

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <!-- PART 1: Choose doctor and date -->

    <h2>1. Choose Doctor and Date</h2>

    <form method="GET">

        <label>Department</label>

        <select name="department_id" required
                onchange="this.form.submit()">

            <option value="">Choose Department</option>

            <?php foreach ($departments as $dep): ?>
                <option value="<?= (int)$dep['id'] ?>"
                    <?= $departmentId == $dep['id'] ? 'selected' : '' ?>>
                    <?= e($dep['name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Doctor</label>

        <select name="doctor_id" required>

            <option value="">Choose Doctor</option>

            <?php foreach ($doctors as $doctor): ?>
                <option value="<?= (int)$doctor['id'] ?>"
                    <?= $doctorId == $doctor['id'] ? 'selected' : '' ?>>
                    <?= e($doctor['full_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Appointment Date</label>

        <input
            type="date"
            name="date"
            min="<?= date('Y-m-d') ?>"
            max="<?= date('Y-m-d', strtotime('+30 days')) ?>"
            value="<?= e($date) ?>"
            required
        >

        <button type="submit" class="btn btn-primary">
            Show Free Times
        </button>

    </form>

    <hr>

    <!-- PART 2: Choose free time and book -->

    <h2>2. Available Appointment Times</h2>

    <?php if ($freeTimes): ?>

        <form method="POST">

            <?= csrf_field() ?>

            <input type="hidden" name="department_id"
                   value="<?= $departmentId ?>">

            <input type="hidden" name="doctor_id"
                   value="<?= $doctorId ?>">

            <input type="hidden" name="date"
                   value="<?= e($date) ?>">

            <label>Select Time</label>

            <?php foreach ($freeTimes as $time): ?>

                <label>
                    <input
                        type="radio"
                        name="appointment_time"
                        value="<?= e($time) ?>"
                        <?= $selectedTime === $time ? 'checked' : '' ?>
                        required
                    >
                    <?= e($time) ?>
                </label>

            <?php endforeach; ?>

            <label>Reason for Appointment</label>

            <textarea name="reason"
                      maxlength="255"
                      placeholder="Write your reason here..."><?= e($reason) ?></textarea>

            <button type="submit" class="btn btn-primary">
                Book Appointment
            </button>

        </form>

    <?php elseif ($validDate && $doctorId > 0): ?>

        <p>No free appointment times found for this date.</p>

    <?php else: ?>

        <p>Select a department, doctor and date to see available times.</p>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>