<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

// Find patient ID
$stmt = $pdo->prepare(
    "SELECT id FROM patients WHERE user_id = ?"
);
$stmt->execute([$_SESSION['user_id']]);

$patientId = $stmt->fetchColumn();

if (!$patientId) {
    exit('Patient account not found.');
}

// Get appointment ID
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Invalid appointment.');
    redirect('/pages/patient/my-appointments.php');
}

// Find appointment belonging to this patient
$stmt = $pdo->prepare(
    "SELECT *
     FROM appointments
     WHERE id = ? AND patient_id = ?"
);

$stmt->execute([$id, $patientId]);

$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/patient/my-appointments.php');
}

// Check appointment time
$appointmentDateTime =
    $appointment['appointment_date'] . ' ' .
    $appointment['appointment_time'];

$errors = [];
$reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $reason = trim($_POST['cancel_reason'] ?? '');

    if ($appointment['status'] !== 'booked') {
        $errors[] = 'This appointment cannot be cancelled.';
    }

    if (strtotime($appointmentDateTime) <= time()) {
        $errors[] = 'You can only cancel before the appointment time.';
    }

    if ($reason === '') {
        $errors[] = 'Please provide a cancellation reason.';
    }

    if (strlen($reason) > 255) {
        $errors[] = 'Reason must not exceed 255 characters.';
    }

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'cancelled',
                     cancel_reason = ?,
                     slot_active = NULL
                 WHERE id = ?
                 AND patient_id = ?
                 AND status = 'booked'
                 AND appointment_date >= CURDATE()"
            );

            $stmt->execute([
                $reason,
                $id,
                $patientId
            ]);

            if ($stmt->rowCount() !== 1) {
                $errors[] = 'Appointment could not be cancelled.';
            } else {

                flash('success', 'Appointment cancelled successfully.');

                redirect('/pages/patient/my-appointments.php');
            }

        } catch (PDOException $e) {
            $errors[] = 'An error occurred. Please try again.';
        }
    }
}

$pageTitle = 'Cancel Appointment';

require __DIR__ . '/../../includes/header.php';

?>

<div class="page-head">
    <h1>Cancel Appointment</h1>
</div>

<div class="card form-card">

    <h2>Appointment Details</h2>

    <p>
        <strong>Date:</strong>
        <?= e($appointment['appointment_date']) ?>
    </p>

    <p>
        <strong>Time:</strong>
        <?= e(substr($appointment['appointment_time'], 0, 5)) ?>
    </p>

    <p>
        <strong>Status:</strong>
        <?= e(ucfirst($appointment['status'])) ?>
    </p>

    <?php foreach ($errors as $error): ?>

        <div class="alert alert-error">
            <?= e($error) ?>
        </div>

    <?php endforeach; ?>

    <form method="POST">

        <?= csrf_field() ?>

        <input type="hidden" name="id"
               value="<?= (int)$appointment['id'] ?>">

        <label>Reason for Cancellation</label>

        <textarea
            name="cancel_reason"
            maxlength="255"
            required
            placeholder="Write why you want to cancel..."><?= e($reason) ?></textarea>

        <button type="submit" class="btn btn-primary">
            Confirm Cancellation
        </button>

        <a href="my-appointments.php" class="btn btn-light">
            Go Back
        </a>

    </form>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>