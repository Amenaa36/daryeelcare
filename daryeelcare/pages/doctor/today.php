<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');



$pageTitle = 'Today Appointments';

$userId = $_SESSION['user_id'] ?? null;

// Hel doctor ID
$stmt = $pdo->prepare("
    SELECT id
    FROM doctors
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    flash('error', 'Doctor account not found.');
    redirect('../../index.php');
}

$doctorId = $doctor['id'];

// Soo qaad ballamaha maanta
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        p.id AS patient_id,
        u.full_name AS patient_name
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = ?
      AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC
");
$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container">
    <h2>Today's Appointments</h2>

    <?php if (empty($appointments)): ?>
        <div class="alert alert-info">
            No appointments scheduled for today.
        </div>
    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($appointments as $index => $appointment): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= e($appointment['patient_name']) ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'h:i A',
                                    strtotime($appointment['appointment_time'])
                                )) ?>
                            </td>

                            <td>
                                <?= e($appointment['reason'] ?? 'N/A') ?>
                            </td>

                            <td>
                                <?= e(ucfirst($appointment['status'])) ?>
                            </td>

                            <td>
                                <?php if ($appointment['status'] === 'booked'): ?>

                                    <a
                                        href="visit.php?appointment=<?= e($appointment['id']) ?>"
                                        class="btn btn-success btn-sm"
                                    >
                                        Record Visit
                                    </a>

                                    <form
                                        method="POST"
                                        action="no-show.php"
                                        style="display:inline;"
                                        onsubmit="return confirm('Mark this appointment as no-show?');"
                                    >
                                        <?= csrf_field() ?>

                                        <input
                                            type="hidden"
                                            name="appointment_id"
                                            value="<?= e($appointment['id']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                        >
                                            No Show
                                        </button>
                                    </form>

                                <?php elseif ($appointment['status'] === 'completed'): ?>

                                    <span class="text-success">
                                        Visit Completed
                                    </span>

                                <?php elseif ($appointment['status'] === 'no_show'): ?>

                                    <span class="text-danger">
                                        No Show
                                    </span>

                                <?php elseif ($appointment['status'] === 'cancelled'): ?>

                                    <span class="text-muted">
                                        Cancelled
                                    </span>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>