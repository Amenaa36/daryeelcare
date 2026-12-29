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

// Get all appointments
$stmt = $pdo->prepare(
    "SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS doctor_name,
        d.specialization
     FROM appointments a
     JOIN doctors d ON d.id = a.doctor_id
     JOIN users u ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);

$stmt->execute([$patientId]);

$appointments = $stmt->fetchAll();

$upcoming = [];
$past = [];

$now = date('Y-m-d H:i:s');

foreach ($appointments as $appointment) {

    $appointmentDateTime =
        $appointment['appointment_date'] . ' ' .
        $appointment['appointment_time'];

    if (
        $appointmentDateTime >= $now &&
        $appointment['status'] === 'booked'
    ) {
        $upcoming[] = $appointment;
    } else {
        $past[] = $appointment;
    }
}

$pageTitle = 'My Appointments';

require __DIR__ . '/../../includes/header.php';

?>

<div class="page-head">
    <h1>My Appointments</h1>
</div>

<div class="card">

    <h2>Upcoming Appointments</h2>

    <?php if ($upcoming): ?>

        <table class="table">

            <thead>
                <tr>
                    <th>Doctor</th>
                    <th>Specialization</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($upcoming as $a): ?>

                    <tr>

                        <td><?= e($a['doctor_name']) ?></td>

                        <td><?= e($a['specialization']) ?></td>

                        <td><?= e($a['appointment_date']) ?></td>

                        <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>

                        <td><?= e($a['reason'] ?? 'N/A') ?></td>

                        <td><?= e(ucfirst($a['status'])) ?></td>

                        <td>
                            <a
                                href="cancel.php?id=<?= (int)$a['id'] ?>"
                                class="btn btn-light btn-sm">
                                Cancel
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <p>You have no upcoming appointments.</p>

    <?php endif; ?>

</div>

<div class="card">

    <h2>Past Appointments</h2>

    <?php if ($past): ?>

        <table class="table">

            <thead>
                <tr>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($past as $a): ?>

                    <tr>

                        <td><?= e($a['doctor_name']) ?></td>

                        <td><?= e($a['appointment_date']) ?></td>

                        <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>

                        <td><?= e($a['reason'] ?? 'N/A') ?></td>

                        <td><?= e(ucfirst($a['status'])) ?></td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <p>No past appointments found.</p>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>