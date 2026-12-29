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

// Get patient's medical history
$stmt = $pdo->prepare(
    "SELECT
        v.id AS visit_id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS doctor_name,
        d.specialization
     FROM visits v
     JOIN appointments a
        ON a.id = v.appointment_id
     JOIN doctors d
        ON d.id = a.doctor_id
     JOIN users u
        ON u.id = d.user_id
     WHERE a.patient_id = ?
     ORDER BY v.created_at DESC"
);

$stmt->execute([$patientId]);

$visits = $stmt->fetchAll();

// Get lab results for each visit
$labStmt = $pdo->prepare(
    "SELECT id, test_name, result, file_path, created_at
     FROM lab_results
     WHERE visit_id = ?
     ORDER BY created_at DESC"
);

$pageTitle = 'Medical History';

require __DIR__ . '/../../includes/header.php';

?>

<div class="page-head">
    <h1>My Medical History</h1>
</div>

<?php if ($visits): ?>

    <?php foreach ($visits as $visit): ?>

        <div class="card">

            <h2>Visit Information</h2>

            <p>
                <strong>Doctor:</strong>
                <?= e($visit['doctor_name']) ?>
            </p>

            <p>
                <strong>Specialization:</strong>
                <?= e($visit['specialization']) ?>
            </p>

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

            <h3>Doctor's Notes</h3>

            <p>
                <?= nl2br(e($visit['notes'] ?? 'No notes')) ?>
            </p>

            <hr>

            <h3>Lab Results</h3>

            <?php
            $labStmt->execute([$visit['visit_id']]);
            $labResults = $labStmt->fetchAll();
            ?>

            <?php if ($labResults): ?>

                <table class="table">

                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Result</th>
                            <th>Date</th>
                            <th>File</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($labResults as $lab): ?>

                            <tr>

                                <td>
                                    <?= e($lab['test_name']) ?>
                                </td>

                                <td>
                                    <?= e($lab['result'] ?? 'Not available') ?>
                                </td>

                                <td>
                                    <?= e($lab['created_at']) ?>
                                </td>

                                <td>

                                    <?php if ($lab['file_path']): ?>

                                        <a
                                            href="<?= e('/' . ltrim($lab['file_path'], '/')) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer">
                                            View File
                                        </a>

                                    <?php else: ?>

                                        No file

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <p>No lab results available.</p>

            <?php endif; ?>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="card">
        <p>You have no medical history yet.</p>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>