<?php
require_once __DIR__ . '/../includes/schema.php';

// Block direct URL access: must be a POST containing the form's fields.
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_POST['first_name'], $_POST['last_name'], $_POST['email'])) {
    header('Location: apply.php');
    exit;
}

// Trim whitespace and strip slashes. HTML is escaped with e() when output,
// and the database is protected by prepared statements.
function clean($v): string
{
    return is_string($v) ? trim(stripslashes($v)) : '';
}

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$in = [];
foreach (['job_ref', 'first_name', 'last_name', 'dob', 'gender', 'street', 'suburb',
          'state', 'postcode', 'email', 'phone', 'other_skills'] as $field) {
    $in[$field] = clean($_POST[$field] ?? '');
}

$allowedSkills = [
    'communication'   => 'Communication',
    'teamwork'        => 'Teamwork',
    'problem-solving' => 'Problem solving',
    'first-aid'       => 'First aid',
    'licence'         => 'Driver licence',
    'computing'       => 'Computer skills',
];
$skills = array_values(array_intersect(
    array_map('clean', array_filter((array)($_POST['skills'] ?? []), 'is_string')),
    array_keys($allowedSkills)
));
$skillsLabels = array_map(
    fn(string $skill): string => $allowedSkills[$skill],
    $skills
);
// Postcode ranges per state.
function postcode_matches_state(string $state, string $pc): bool
{
    $p2 = (int)substr($pc, 0, 2);
    $p1 = (int)substr($pc, 0, 1);
    switch ($state) {
        case 'VIC': return in_array($p1, [3, 8], true);
        case 'NSW': return in_array($p1, [1, 2], true);
        case 'QLD': return in_array($p1, [4, 9], true);
        case 'NT':  return $p1 === 0 && in_array($p2, [8, 9], true);
        case 'WA':  return $p1 === 6;
        case 'SA':  return $p1 === 5;
        case 'TAS': return $p1 === 7;
        case 'ACT': return $p1 === 0 && $p2 === 2;
    }
    return false;
}

// ---- Validation ----
$errors = [];

if (!preg_match('/^[A-Za-z0-9]{5}$/', $in['job_ref'])) {
    $errors[] = 'Job reference number must be exactly 5 letters or numbers.';
}
if (!preg_match('/^[A-Za-z]{1,20}$/', $in['first_name'])) {
    $errors[] = 'First name must be 1 to 20 letters only.';
}
if (!preg_match('/^[A-Za-z]{1,20}$/', $in['last_name'])) {
    $errors[] = 'Last name must be 1 to 20 letters only.';
}

$dobSql = null;
$dobDate = DateTime::createFromFormat('!d/m/Y', $in['dob']);
$dobErr  = DateTime::getLastErrors();
$dobBad  = !$dobDate || ($dobErr !== false && ($dobErr['warning_count'] + $dobErr['error_count']) > 0);
if ($dobBad || !preg_match('#^\d{2}/\d{2}/\d{4}$#', $in['dob'])) {
    $errors[] = 'Date of birth must be a real date in the format dd/mm/yyyy.';
} else {
    $age = $dobDate->diff(new DateTime('today'))->y;
    if ($dobDate > new DateTime('today') || $age < 15 || $age > 80) {
        $errors[] = 'Applicants must be between 15 and 80 years old.';
    } else {
        $dobSql = $dobDate->format('Y-m-d');
    }
}

if (!in_array($in['gender'], ['female', 'male', 'other'], true)) {
    $errors[] = 'Please choose a gender.';
}
if ($in['street'] === '' || strlen($in['street']) > 40) {
    $errors[] = 'Street address is required (maximum 40 characters).';
}
if ($in['suburb'] === '' || strlen($in['suburb']) > 40) {
    $errors[] = 'Suburb/Town is required (maximum 40 characters).';
}

$states = ['VIC', 'NSW', 'QLD', 'NT', 'WA', 'SA', 'TAS', 'ACT'];
if (!in_array($in['state'], $states, true)) {
    $errors[] = 'Please choose a valid state.';
}
if (!preg_match('/^[0-9]{4}$/', $in['postcode'])) {
    $errors[] = 'Postcode must be exactly 4 digits.';
} elseif (in_array($in['state'], $states, true) && !postcode_matches_state($in['state'], $in['postcode'])) {
    $errors[] = 'The postcode does not match the selected state.';
}

if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen($in['email']) > 100) {
    $errors[] = 'Please enter a valid email address.';
}
if (!preg_match('/^[0-9 ]{8,12}$/', $in['phone'])) {
    $errors[] = 'Phone number must be 8 to 12 digits (spaces allowed).';
}
if (strlen($in['other_skills']) > 2000) {
    $errors[] = 'Other skills must be under 2000 characters.';
}

// ---- Save ----
$eoiNumber = null;
if (!$errors) {
    try {
        ensure_schema();
        $stmt = db()->prepare(
            'INSERT INTO eoi (job_ref, first_name, last_name, dob, gender, street, suburb,
                              state, postcode, email, phone, skills, other_skills)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            strtoupper($in['job_ref']),
            $in['first_name'],
            $in['last_name'],
            $dobSql,
            $in['gender'],
            $in['street'],
            $in['suburb'],
            $in['state'],
            $in['postcode'],
            $in['email'],
            $in['phone'],
            implode(', ', $skillsLabels),
            $in['other_skills'],
        ]);
        $eoiNumber = (int)db()->lastInsertId();
    } 
    catch (PDOException $ex) {
        error_log('EOI insert failed: ' . $ex->getMessage());
        $errors[] = 'Sorry, we could not save your application. Please try again later.';
    }
}

$base       = '';
$pageTitle  = $eoiNumber ? 'Thank you | Vinggroup' : 'Check your application | Vinggroup';
$pageStyles = ['styles/confirmation.css'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/../includes/head.inc'; ?>
</head>

<body>
  <?php include __DIR__ . '/../includes/header.inc'; ?>

  <main class="content-container">
    <?php if ($eoiNumber): ?>
      <h1>Thank you for applying</h1>
      <p>Your application was received. Your Expression of Interest number is
         <strong>#<?= $eoiNumber ?></strong>. Please keep it for your records.</p>
      <p>We will get in touch with you soon.</p>
    <?php else: ?>
      <h1>We couldn't submit your application</h1>
      <p>Please fix the following and try again:</p>
      <ul>
        <?php foreach ($errors as $msg): ?>
          <li><?= e($msg) ?></li>
        <?php endforeach; ?>
      </ul>
      <p><a href="apply.php">Back to the application form</a></p>
    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/../includes/footer.inc'; ?>
</body>
</html>

