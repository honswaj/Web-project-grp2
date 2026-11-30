<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/schema.php';

start_secure_session();
ensure_schema();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$msg = '';
$err = '';
$statuses = ['New', 'Current', 'Final'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err = 'Invalid request.';
    } elseif (isset($_POST['update']) && in_array($_POST['status'] ?? '', $statuses, true)) {
        $stmt = db()->prepare('UPDATE eoi SET status = ? WHERE EOInumber = ?');
        $stmt->execute([$_POST['status'], (int)$_POST['eoi_id']]);
        $msg = 'Status updated.';
    } elseif (isset($_POST['delete'])) {
        $ref = strtoupper(trim($_POST['delete_job_ref'] ?? ''));
        $stmt = db()->prepare('DELETE FROM eoi WHERE job_ref = ?');
        $stmt->execute([$ref]);
        $msg = "Deleted {$stmt->rowCount()} application(s) for {$ref}.";
    }
}

$jobRef    = strtoupper(trim($_GET['job_ref'] ?? ''));
$firstName = trim($_GET['first_name'] ?? '');
$lastName  = trim($_GET['last_name'] ?? '');

$where  = [];
$params = [];

if ($jobRef !== '') {
    $where[]  = 'job_ref = ?';
    $params[] = $jobRef;
}
if ($firstName !== '') {
    $where[]  = 'first_name LIKE ?';
    $params[] = "%$firstName%";
}
if ($lastName !== '') {
    $where[]  = 'last_name LIKE ?';
    $params[] = "%$lastName%";
}

$sql = 'SELECT * FROM eoi' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY EOInumber DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$eois = $stmt->fetchAll(PDO::FETCH_ASSOC);

$base       = '';
$pageTitle  = 'HR Management | Vinggroup';
$pageStyles = ['styles/manage.css'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/../includes/head.inc'; ?>
</head>
<body>
  <?php include __DIR__ . '/../includes/header.inc'; ?>

  <main class="box">
    <div class="titleRow">
      <h1>Manage Expressions of Interest</h1>
      <a href="logout.php" class="btn secondary">Log out</a>
    </div>

    <?php if ($msg): ?><p class="msg ok"><?= e($msg) ?></p><?php endif; ?>
    <?php if ($err): ?><p class="msg err"><?= e($err) ?></p><?php endif; ?>

    <form method="get" action="manage.php" class="filters">
      <div class="field">
        <label for="job_ref">Job Ref</label>
        <input type="text" id="job_ref" name="job_ref" value="<?= e($jobRef) ?>" maxlength="5">
      </div>
      <div class="field">
        <label for="first_name">First Name</label>
        <input type="text" id="first_name" name="first_name" value="<?= e($firstName) ?>">
      </div>
      <div class="field">
        <label for="last_name">Last Name</label>
        <input type="text" id="last_name" name="last_name" value="<?= e($lastName) ?>">
      </div>
      <div class="buttons">
        <button type="submit">Search</button>
        <a href="manage.php" class="btn secondary">Reset</a>
      </div>
    </form>

    <form method="post" action="manage.php" class="deleteForm" onsubmit="return confirm('Delete all applications for this job reference?');">
      <?= csrf_field() ?>
      <label for="delete_job_ref">Delete all EOIs for Job Ref:</label>
      <input type="text" id="delete_job_ref" name="delete_job_ref" maxlength="5" required>
      <button type="submit" name="delete" class="danger">Delete</button>
    </form>

    <div class="tableWrap">
      <?php if (!$eois): ?>
        <p class="empty">No applications found.</p>
      <?php else: ?>
        <table class="tableFact">
          <thead>
            <tr>
              <th>EOI #</th>
              <th>Job Ref</th>
              <th>Applicant</th>
              <th>Email / Phone</th>
              <th>Location</th>
              <th>Skills</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($eois as $row): ?>
              <tr>
                <td>#<?= (int)$row['EOInumber'] ?></td>
                <td><?= e($row['job_ref']) ?></td>
                <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= e($row['email']) ?><br><?= e($row['phone']) ?></td>
                <td><?= e($row['suburb'] . ', ' . $row['state'] . ' ' . $row['postcode']) ?></td>
                <td><?= e($row['skills']) ?></td>
                <td>
                  <form method="post" action="manage.php" class="statusForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="eoi_id" value="<?= (int)$row['EOInumber'] ?>">
                    <select name="status">
                      <?php foreach ($statuses as $st): ?>
                        <option value="<?= $st ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" name="update">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </main>

  <?php include __DIR__ . '/../includes/footer.inc'; ?>
</body>
</html>