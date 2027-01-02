
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$user = current_user();
$pageTitle = 'Record a Visit';

$success = '';
$error = '';

// Get doctor ID
$stmt = $pdo->prepare("
    SELECT id FROM doctors WHERE user_id = ?
");
$stmt->execute([$user['id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    exit('Doctor account not found.');
}

$doctorId = (int)$doctor['id'];

// EDIT AND DELETE ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $visitId = (int)($_POST['visit_id'] ?? 0);

    // EDIT VISIT
    if ($action === 'edit') {

        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $prescription = trim($_POST['prescription'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($visitId <= 0 || $diagnosis === '') {

            $error = 'Diagnosis is required.';

        } else {

            $update = $pdo->prepare("
                UPDATE visits v
                INNER JOIN appointments a
                    ON v.appointment_id = a.id
                SET
                    v.diagnosis = ?,
                    v.prescription = ?,
                    v.notes = ?
                WHERE v.id = ?
                AND a.doctor_id = ?
            ");

            $update->execute([
                $diagnosis,
                $prescription,
                $notes,
                $visitId,
                $doctorId
            ]);

            header(
                'Location: ' . BASE_URL .
                '/pages/doctor/visit.php?updated=1'
            );
            exit;
        }
    }

    // DELETE VISIT
    if ($action === 'delete') {

        if ($visitId <= 0) {

            $error = 'Invalid visit selected.';

        } else {

            try {

                $pdo->beginTransaction();

                // Verify visit belongs to doctor
                $check = $pdo->prepare("
                    SELECT v.id, v.appointment_id
                    FROM visits v
                    INNER JOIN appointments a
                        ON v.appointment_id = a.id
                    WHERE v.id = ?
                    AND a.doctor_id = ?
                    FOR UPDATE
                ");

                $check->execute([$visitId, $doctorId]);
                $visit = $check->fetch(PDO::FETCH_ASSOC);

                if (!$visit) {

                    throw new Exception('Visit not found.');

                }

                // Delete visit record
                $delete = $pdo->prepare("
                    DELETE FROM visits
                    WHERE id = ?
                ");

                $delete->execute([$visitId]);

                // Return appointment to booked status
                $update = $pdo->prepare("
                    UPDATE appointments
                    SET status = 'booked'
                    WHERE id = ?
                    AND doctor_id = ?
                    AND status = 'completed'
                ");

                $update->execute([
                    $visit['appointment_id'],
                    $doctorId
                ]);

                $pdo->commit();

                header(
                    'Location: ' . BASE_URL .
                    '/pages/doctor/visit.php?deleted=1'
                );
                exit;

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }

    // NEW VISIT
    if ($action === 'save') {

        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $prescription = trim($_POST['prescription'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($appointmentId <= 0 || $diagnosis === '') {

            $error = 'Select appointment and enter diagnosis.';

        } else {

            try {

                $pdo->beginTransaction();

                $check = $pdo->prepare("
                    SELECT id
                    FROM appointments
                    WHERE id = ?
                    AND doctor_id = ?
                    AND status = 'booked'
                    FOR UPDATE
                ");

                $check->execute([$appointmentId, $doctorId]);

                if (!$check->fetch()) {
                    throw new Exception('Appointment unavailable.');
                }

                $insert = $pdo->prepare("
                    INSERT INTO visits
                    (appointment_id, diagnosis, prescription, notes)
                    VALUES (?, ?, ?, ?)
                ");

                $insert->execute([
                    $appointmentId,
                    $diagnosis,
                    $prescription,
                    $notes
                ]);

                $update = $pdo->prepare("
                    UPDATE appointments
                    SET status = 'completed'
                    WHERE id = ?
                    AND doctor_id = ?
                ");

                $update->execute([$appointmentId, $doctorId]);

                $pdo->commit();

                header(
                    'Location: ' . BASE_URL .
                    '/pages/doctor/visit.php?saved=1'
                );
                exit;

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = $e->getMessage();
            }
        }
    }
}

// Messages
if (isset($_GET['saved'])) {
    $success = 'Visit successfully recorded!';
}

if (isset($_GET['updated'])) {
    $success = 'Visit successfully updated!';
}

if (isset($_GET['deleted'])) {
    $success = 'Visit successfully deleted!';
}

// Get visit to edit
$editVisit = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT v.*
        FROM visits v
        INNER JOIN appointments a
            ON v.appointment_id = a.id
        WHERE v.id = ?
        AND a.doctor_id = ?
    ");

    $stmt->execute([$editId, $doctorId]);
    $editVisit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Available appointments
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS patient_name

    FROM appointments a

    INNER JOIN patients p
        ON a.patient_id = p.id

    INNER JOIN users u
        ON p.user_id = u.id

    WHERE a.doctor_id = ?
    AND a.status = 'booked'

    AND NOT EXISTS (
        SELECT 1
        FROM visits v
        WHERE v.appointment_id = a.id
    )

    ORDER BY a.appointment_date, a.appointment_time
");

$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Previous visits
$stmt = $pdo->prepare("
    SELECT
        v.id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS patient_name

    FROM visits v

    INNER JOIN appointments a
        ON v.appointment_id = a.id

    INNER JOIN patients p
        ON a.patient_id = p.id

    INNER JOIN users u
        ON p.user_id = u.id

    WHERE a.doctor_id = ?

    ORDER BY v.created_at DESC
");

$stmt->execute([$doctorId]);
$previousVisits = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';

?>

<div class="section">

    <h1>Record a Visit</h1>

    <p>
        Record patient diagnosis, prescription and medical notes.
    </p>

</div>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <?= e($error) ?>
    </div>
<?php endif; ?>


<!-- EDIT VISIT -->

<?php if ($editVisit): ?>

<div class="tile" style="max-width:850px;">

    <h2>Edit Previous Visit</h2>

    <form method="POST">

        <input type="hidden" name="action" value="edit">

        <input
            type="hidden"
            name="visit_id"
            value="<?= (int)$editVisit['id'] ?>"
        >

        <label>Diagnosis</label>

        <textarea
            name="diagnosis"
            rows="4"
            required
            style="width:100%;padding:12px;margin:10px 0 20px;"
        ><?= e($editVisit['diagnosis']) ?></textarea>

        <label>Prescription</label>

        <textarea
            name="prescription"
            rows="4"
            style="width:100%;padding:12px;margin:10px 0 20px;"
        ><?= e($editVisit['prescription'] ?? '') ?></textarea>

        <label>Doctor Notes</label>

        <textarea
            name="notes"
            rows="5"
            style="width:100%;padding:12px;margin:10px 0 20px;"
        ><?= e($editVisit['notes'] ?? '') ?></textarea>

        <button type="submit" class="btn btn-primary">
            Update Visit
        </button>

        <a
            href="<?= BASE_URL ?>/pages/doctor/visit.php"
            class="btn"
        >
            Cancel
        </a>

    </form>

</div>

<?php endif; ?>


<!-- NEW VISIT -->

<div class="tile" style="max-width:850px;">

    <h2>Patient Visit Information</h2>

    <?php if (empty($appointments)): ?>

        <p>No available appointments found.</p>

    <?php else: ?>

        <form method="POST">

            <input type="hidden" name="action" value="save">

            <label>Select Patient / Appointment</label>

            <select
                name="appointment_id"
                required
                style="width:100%;padding:12px;margin:10px 0 20px;"
            >

                <option value="">-- Select Appointment --</option>

                <?php foreach ($appointments as $appointment): ?>

                    <option value="<?= (int)$appointment['id'] ?>">

                        <?= e($appointment['patient_name']) ?>
                        -
                        <?= e($appointment['appointment_date']) ?>
                        -
                        <?= e($appointment['appointment_time']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label>Diagnosis</label>

            <textarea
                name="diagnosis"
                rows="4"
                required
                placeholder="Enter diagnosis..."
                style="width:100%;padding:12px;margin:10px 0 20px;"
            ></textarea>

            <label>Prescription</label>

            <textarea
                name="prescription"
                rows="4"
                placeholder="Enter prescription..."
                style="width:100%;padding:12px;margin:10px 0 20px;"
            ></textarea>

            <label>Doctor Notes</label>

            <textarea
                name="notes"
                rows="5"
                placeholder="Enter notes..."
                style="width:100%;padding:12px;margin:10px 0 20px;"
            ></textarea>

            <button type="submit" class="btn btn-primary">
                Save Visit
            </button>

        </form>

    <?php endif; ?>

</div>


<!-- PREVIOUS VISITS -->

<div class="section section-head">
    <h2>Previous Visits</h2>
</div>

<div class="tile" style="max-width:100%;">

    <?php if (empty($previousVisits)): ?>

        <p>No previous visits recorded yet.</p>

    <?php else: ?>

        <div style="overflow-x:auto;">

            <table style="width:100%;border-collapse:collapse;">

                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Diagnosis</th>
                        <th>Prescription</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($previousVisits as $visit): ?>

                    <tr>

                        <td><?= e($visit['patient_name']) ?></td>

                        <td><?= e($visit['appointment_date']) ?></td>

                        <td><?= nl2br(e($visit['diagnosis'])) ?></td>

                        <td><?= nl2br(e($visit['prescription'] ?? '')) ?></td>

                        <td><?= nl2br(e($visit['notes'] ?? '')) ?></td>

                        <td style="white-space:nowrap;">

                            <a
                                href="<?= BASE_URL ?>/pages/doctor/visit.php?edit=<?= (int)$visit['id'] ?>"
                                class="btn btn-primary"
                            >
                                Edit
                            </a>

                            <form
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Are you sure you want to delete this visit?');"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="visit_id"
                                    value="<?= (int)$visit['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn"
                                    style="background:#dc2626;color:white;"
                                >
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
