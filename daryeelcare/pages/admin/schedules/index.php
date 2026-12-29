<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

// Get all doctor schedules
$stmt = $pdo->query(
    "SELECT s.id, s.day_of_week, s.start_time,
            s.end_time, s.slot_minutes, u.full_name
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u ON u.id = d.user_id
     ORDER BY u.full_name, s.day_of_week"
);

$schedules = $stmt->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$pageTitle = 'Doctor Schedules';

require __DIR__ . '/../../../includes/header.php';
?>

<div class="page-head">
    <h1>Doctor Schedules</h1>

    <a href="create.php" class="btn btn-primary">
        + Add Schedule
    </a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Doctor</th>
            <th>Day</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Slot Minutes</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>

    <?php foreach ($schedules as $schedule): ?>

        <tr>
            <td>
                <?= e($schedule['full_name']) ?>
            </td>

            <td>
                <?= e($days[(int)$schedule['day_of_week']] ?? 'Unknown') ?>
            </td>

            <td>
                <?= e(substr($schedule['start_time'], 0, 5)) ?>
            </td>

            <td>
                <?= e(substr($schedule['end_time'], 0, 5)) ?>
            </td>

            <td>
                <?= e($schedule['slot_minutes']) ?> minutes
            </td>

            <td>
                <a
                    href="edit.php?id=<?= (int)$schedule['id'] ?>"
                    class="btn btn-light btn-sm">
                    Edit
                </a>

                <form method="POST"
                      action="delete.php"
                      class="inline"
                      onsubmit="return confirm('Are you sure you want to delete?')">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="id"
                           value="<?= (int)$schedule['id'] ?>">

                    <button type="submit"
                            class="btn btn-light btn-sm">
                        Delete
                    </button>

                </form>
            </td>
        </tr>

    <?php endforeach; ?>

    <?php if (empty($schedules)): ?>

        <tr>
            <td colspan="6">
                No doctor schedules found.
            </td>
        </tr>

    <?php endif; ?>

    </tbody>
</table>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>