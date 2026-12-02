
<?php
// Job Openings Page
?>
<?php
$base       = '';
$pageTitle  = 'Job Openings';
$pageStyles = ['styles/jobs.css'];
?>
<?php

require_once __DIR__ . '/../includes/db.inc';
require_once __DIR__ . '/../includes/schema.php';

ensure_schema();

$pdo = db();

// Retrieve search keyword
$search = trim($_GET['search'] ?? '');

// Retrieve jobs
if ($search !== '') {

    $stmt = $pdo->prepare("
        SELECT *
        FROM jobs
        WHERE job_title LIKE :search
           OR job_ref LIKE :search
           OR location LIKE :search
           OR description LIKE :search
    ");

    $stmt->execute([
        ':search' => '%' . $search . '%'
    ]);

} else {

    $stmt = $pdo->query("
        SELECT *
        FROM jobs
        ORDER BY job_id
    ");
}

$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$base       = '';
$pageTitle  = 'Job Openings';
$pageStyles = ['styles/jobs.css'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <?php include __DIR__ . '/../includes/head.inc'; ?>

    <style>
    .cornerLogo {
      height: 60px;
      width: auto;
    }
    </style>
</head>

<body>
  <?php include __DIR__ . '/../includes/header.inc'; ?>
    <header>
        <section class="intro">
    <h1 id="job-openings">Job Openings</h1>

    <p class="job-subtitle">
        <b>Come join our team and help shape the future of smart cities!</b>
    </p>

    <div class="search_bar">
        <form action="jobs.php" method="GET">
            <input
                type="text"
                name="search"
                placeholder="search..."
            >
            <button type="submit">Search</button>
        </form>
    </div>
</section>
    </header>

    <main>
        <section class="job-listings">

            <?php if (count($jobs) > 0): ?>

                <?php foreach ($jobs as $job): ?>
                    <div class="job_container">
                        <article class="box1">
                            <div class="job-text">
                                <h2 class="J">
                                    <?= htmlspecialchars($job['job_title']) ?>
                                </h2>
                                <aside class="job-aside">
                                    <img
                                        class="jo1_img"
                                        src="<?= htmlspecialchars($job['image_path']) ?>"
                                        alt="<?= htmlspecialchars($job['job_title']) ?>"
                                    >
                                    <p>
                                        <?= htmlspecialchars($job['location']) ?>
                                        <br>

                                        <?= htmlspecialchars($job['currency']) ?>
                                        $<?= number_format($job['salary_min']) ?>
                                        to
                                        $<?= number_format($job['salary_max']) ?>
                                    </p>
                                </aside>
                                <p>
                                    <strong class="bold">Reports to:</strong>
                                    <?= htmlspecialchars($job['reports_to']) ?>
                                </p>
                                <p>
                                    <?= htmlspecialchars($job['description']) ?>
                                </p>
                                <h3>Responsibilities include:</h3>
                                <ul>
                                    <?php
                                    $responsibilities = preg_split(
                                        '/\r\n|\r|\n/',
                                        $job['responsibilities']
                                    );
                                    ?>
                                    <?php foreach ($responsibilities as $item): ?>
                                        <?php if (trim($item) !== ''): ?>
                                            <li>
                                                <?= htmlspecialchars(trim($item)) ?>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                                <h3>Requirements:</h3>
                                <ul>
                                    <?php
                                    $requirements = preg_split(
                                        '/\r\n|\r|\n/',
                                        $job['requirements']
                                    );
                                    ?>

                                    <?php foreach ($requirements as $item): ?>
                                        <?php if (trim($item) !== ''): ?>
                                            <li>
                                                <?= htmlspecialchars(trim($item)) ?>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </article>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No jobs found matching your search.</p>

            <?php endif; ?>

        </section>
    </main>

    <?php include __DIR__ . '/../includes/footer.inc'; ?>
</body>
</html>
