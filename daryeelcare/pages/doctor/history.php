<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

// Find logged-in doctor's ID
$stmt = $pdo->prepare(
    "SELECT id FROM doctors WHERE user_id = ?"
);

$stmt->execute([$_SESSION['user_id']]);

$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    exit('Doctor account not found.');
}

// Get patient ID from URL
$patientId = (int) ($_GET['patient'] ?? 0);

if ($patientId <= 0) {
    exit('Invalid patient.');
}

// Verify patient has visited this doctor
$stmt = $pdo->prepare(
    "SELECT u.full_name
     FROM patients p
     JOIN users u ON u.id = p.user_id
     WHERE p.id = ?
     AND EXISTS (
         SELECT 1
         FROM appointments a
         JOIN visits v ON v.appointment_id = a.id
         WHERE a.patient_id = p.id
         AND a.doctor_id = ?
     )"
);

$stmt->execute([$patientId, $doctorId]);

$patient = $stmt->fetch();

if (!$patient) {
    exit('Patient not found or no visit history.');
}

// Get patient's visits for this doctor only
$stmt = $pdo->prepare(
    "SELECT
        v.id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     WHERE a.patient_id = ?
     AND a.doctor_id = ?
     ORDER BY v.created_at DESC"
);

$stmt->execute([$patientId, $doctorId]);

$visits = $stmt->fetchAll();

$pageTitle = 'Patient History';

require __DIR__ . '/../../includes/header.php';

?>

<div class="page-head">
    <h1>Patient Medical History</h1>
</div>

<div class="card">

    <h2>Patient Information</h2>

    <p>
        <strong>Name:</strong>
        <?= e($patient['full_name']) ?>
    </p>

</div>

<?php if ($visits): ?>

    <?php foreach ($visits as $visit): ?>

        <div class="card">

            <h2>Visit Details</h2>

            <p>
                <strong>Date:</strong>
                <?= e($visit['appointment_date']) ?>
            </p>

            <p>
                <strong>Time:</strong>
                <?= e(substr($visit['appointment_time'], 0, 5)) ?>
            </p>

            <hr>

            <h3>Diagnosis</h3>

            <p>
                <?= e($visit['diagnosis']) ?>
            </p>

            <h3>Prescription</h3>

            <p>
                <?= nl2br(e($visit['prescription'] ?? 'No prescription')) ?>
            </p>

            <h3>Notes</h3>

            <p>
                <?= nl2br(e($visit['notes'] ?? 'No notes')) ?>
            </p>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="card">
        <p>No previous visits found for this patient.</p>
    </div>

<?php endif; ?>

<a href="today.php" class="btn btn-light">
    Back to Today's Appointments
</a>

<?php require __DIR__ . '/../../includes/footer.php'; ?>