<?php
declare(strict_types=1);

require __DIR__ . '/jobs.php';

$search = trim(mb_substr(mb_scrub(input($_GET, 'q'), 'UTF-8'), 0, 100, 'UTF-8'));
if ($_SERVER['REQUEST_METHOD'] === 'GET' && input($_GET, 'view') === 'register') {
    try {
        $jobs = listJobs(connect(), $search);
        $pageError = '';
        header('Cache-Control: no-store');
        require __DIR__ . '/register-results.php';
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
    }
    exit;
}

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$_SESSION['add_forms'] ??= [];
$csrf = $_SESSION['csrf'];
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);

function redirectWithNotice(string $message): void
{
    $_SESSION['notice'] = $message;
    header('Location: index.php', true, 303);
    exit;
}

$fields = jobValues([]);
$errors = [];
$pageError = '';
$jobs = [];
$totals = ['total' => 0, 'unpaid' => 0, 'outstanding' => '0.00'];
$editId = 0;
$deleteJob = null;
$databaseReady = false;

try {
    $db = connect();
    $databaseReady = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = input($_POST, 'action');
        $id = jobId($_POST, 'id');

        if (!hash_equals($csrf, input($_POST, 'csrf'))) {
            http_response_code(403);
            $pageError = 'The security token is invalid. Reload the desk and try again.';
        } elseif ($action === 'delete' && $id > 0) {
            $statement = $db->prepare('DELETE FROM repair_jobs WHERE id = ?');
            $statement->execute([$id]);
            redirectWithNotice($statement->rowCount() ? 'Job deleted.' : 'That job no longer exists.');
        } elseif ($action === 'add' || ($action === 'update' && $id > 0)) {
            $addToken = input($_POST, 'add_token');
            if ($action === 'add' && !isset($_SESSION['add_forms'][$addToken])) {
                redirectWithNotice('This add form was already used or has expired. Check the job register.');
            }
            $editId = $action === 'update' ? $id : 0;
            $fields = jobValues($_POST);
            // An omitted advance is invalid on POST, even though the new form starts at zero.
            $fields['advance_paid'] = input($_POST, 'advance_paid');
            $errors = validateJob($fields);
            if ($errors) {
                http_response_code(422);
            } elseif (saveJob($db, $fields, $editId)) {
                if ($action === 'add') {
                    // Keep the session lock until the successful insert has consumed this form.
                    unset($_SESSION['add_forms'][$addToken]);
                }
                redirectWithNotice($editId ? 'Job updated.' : 'Job added.');
            } else {
                http_response_code(404);
                $pageError = 'That job no longer exists.';
            }
        } else {
            http_response_code(400);
            $pageError = 'The requested action is invalid.';
        }
    } else {
        $editId = jobId($_GET, 'edit');
        $deleteId = jobId($_GET, 'delete');
        if (isset($_GET['edit'])) {
            $record = $editId > 0 ? findJob($db, $editId) : null;
            if ($record) {
                $fields = jobValues($record);
            } else {
                $editId = 0;
                http_response_code(404);
                $pageError = 'That job no longer exists.';
            }
        } elseif (isset($_GET['delete'])) {
            $deleteJob = $deleteId > 0 ? findJob($db, $deleteId) : null;
            if (!$deleteJob) {
                http_response_code(404);
                $pageError = 'That job no longer exists.';
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && input($_GET, 'export') === 'csv') {
        exportJobs(listJobs($db));
        exit;
    }
    $jobs = listJobs($db, $search);
    $totals = jobTotals($db);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code($databaseReady ? 500 : 503);
    $pageError = $databaseReady
        ? 'The database operation failed. Check the job list before trying again.'
        : 'The database is unavailable. Start MySQL and import database.sql to set up the desk.';
}

$addToken = '';
if ($databaseReady && !$editId) {
    $addToken = bin2hex(random_bytes(16));
    $_SESSION['add_forms'][$addToken] = true;
    $_SESSION['add_forms'] = array_slice($_SESSION['add_forms'], -25, null, true);
}
session_write_close();

$labels = [
    'customer_name' => 'Customer name',
    'phone' => 'Phone',
    'device_model' => 'Device model',
    'fault_type' => 'Fault type',
    'estimated_cost' => 'Estimated cost',
    'advance_paid' => 'Advance paid',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mobile Repair Job Desk</title>
    <link rel="stylesheet" href="styles.css">
    <script src="app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><span></span></span> Repair Desk</a>
        <a class="top-link" href="#job-register">Job register <span aria-hidden="true">↗</span></a>
    </div>
</header>

<main class="shell main" id="main" tabindex="-1">
    <div class="page-heading">
        <div>
            <h1>Mobile Repair Job Desk</h1>
            <p>Log repairs, record payments, and track what customers owe.</p>
        </div>
        <?php if ($databaseReady): ?>
            <a class="button button-secondary" href="index.php?export=csv"><span class="download-icon" aria-hidden="true">↓</span> Export CSV</a>
        <?php endif; ?>
    </div>

    <?php if ($notice !== ''): ?>
        <p class="message success" role="status" tabindex="-1" data-focus><?= escape($notice) ?></p>
    <?php endif; ?>
    <?php if ($pageError !== ''): ?>
        <p class="message error" tabindex="-1" data-focus><?= escape($pageError) ?></p>
    <?php endif; ?>

    <?php if ($deleteJob): ?>
        <section class="panel confirm-panel" aria-labelledby="confirm-heading">
            <h2 id="confirm-heading" tabindex="-1" data-focus>Delete job #<?= escape((string) $deleteJob['id']) ?>?</h2>
            <p>This will permanently remove the repair for <strong><?= escape($deleteJob['customer_name']) ?></strong>
                (<?= escape($deleteJob['device_model']) ?>).</p>
            <form class="actions" method="post" action="index.php">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= escape((string) $deleteJob['id']) ?>">
                <a class="button button-secondary" href="index.php#job-<?= escape((string) $deleteJob['id']) ?>">Cancel</a>
                <button type="submit" class="button button-danger">Delete job</button>
            </form>
        </section>
    <?php endif; ?>

    <dl class="summary">
        <div class="metric"><dt>Total jobs</dt><dd><?= (int) $totals['total'] ?></dd></div>
        <div class="metric"><dt>Jobs with a balance</dt><dd><?= (int) $totals['unpaid'] ?></dd></div>
        <div class="metric metric-accent"><dt>Outstanding balance</dt><dd><span>PKR</span> <?= money(cents($totals['outstanding'])) ?></dd></div>
    </dl>

    <div class="workspace">
        <section class="panel intake" aria-labelledby="form-heading">
            <header class="panel-heading">
                <h2 id="form-heading" tabindex="-1" <?= $editId && !$errors ? 'data-focus' : '' ?>>
                    <?= $editId ? 'Edit job #' . $editId : 'New repair job' ?>
                </h2>
                <p>All fields are required.</p>
            </header>
            <form class="job-form" id="job-form" action="index.php" method="post">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <input type="hidden" name="action" value="<?= $editId ? 'update' : 'add' ?>">
                <?php if ($editId): ?>
                    <input type="hidden" name="id" value="<?= $editId ?>">
                <?php else: ?>
                    <input type="hidden" name="add_token" value="<?= escape($addToken) ?>">
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="error error-summary" tabindex="-1" data-focus>
                        <p><strong>Check the highlighted fields</strong></p>
                        <ul>
                            <?php foreach ($errors as $key => $error): ?>
                                <li><a href="#<?= escape($key) ?>"><?= escape($labels[$key] . ' — ' . $error) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <div class="form-grid">
                    <?php foreach ($labels as $key => $label): ?>
                        <?php
                        $isAmount = in_array($key, ['estimated_cost', 'advance_paid'], true);
                        $hint = match ($key) {
                            'phone' => '11 digits starting with 03.',
                            default => '',
                        };
                        $descriptions = [];
                        if ($hint !== '') {
                            $descriptions[] = "$key-hint";
                        }
                        if ($isAmount) {
                            $descriptions[] = 'amount-hint';
                        }
                        if (isset($errors[$key])) {
                            $descriptions[] = "$key-error";
                        }
                        $attributes = 'id="' . escape($key) . '" name="' . escape($key) . '" required';
                        if ($descriptions) {
                            $attributes .= ' aria-describedby="' . escape(implode(' ', $descriptions)) . '"';
                        }
                        if (isset($errors[$key])) {
                            $attributes .= ' aria-invalid="true"';
                        }
                        ?>
                        <div class="field <?= $isAmount ? 'amount-field' : '' ?>">
                            <label for="<?= escape($key) ?>"><?= escape($label) ?><?= $isAmount ? ' (PKR)' : '' ?></label>
                            <?php if ($key === 'fault_type'): ?>
                                <select <?= $attributes ?>>
                                    <option value="">Select fault type</option>
                                    <?php foreach (FAULT_TYPES as $fault): ?>
                                        <option <?= $fields[$key] === $fault ? 'selected' : '' ?>><?= escape($fault) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($key === 'phone'): ?>
                                <input <?= $attributes ?> type="tel" inputmode="numeric" autocomplete="off"
                                    pattern="03[0-9]{9}" maxlength="11" placeholder="03001234567" value="<?= escape($fields[$key]) ?>">
                            <?php elseif ($isAmount): ?>
                                <input <?= $attributes ?> type="text" inputmode="decimal" pattern="<?= escape(MONEY_PATTERN) ?>"
                                    placeholder="0.00" value="<?= escape($fields[$key]) ?>">
                            <?php else: ?>
                                <input <?= $attributes ?> type="text" maxlength="100" pattern=".*\S.*"
                                    <?= $key === 'customer_name' ? 'autocomplete="name" placeholder="e.g. Amina Khan"' : 'placeholder="e.g. iPhone 13"' ?>
                                    value="<?= escape($fields[$key]) ?>">
                            <?php endif; ?>
                            <?php if ($hint !== ''): ?>
                                <small id="<?= escape("$key-hint") ?>"><?= escape($hint) ?></small>
                            <?php endif; ?>
                            <?php if (isset($errors[$key])): ?>
                                <small id="<?= escape("$key-error") ?>" class="field-error"><?= escape($errors[$key]) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <p class="amount-hint" id="amount-hint">Use 0 or more with up to two decimal places and no commas. If no advance was paid, enter 0.</p>
                </div>
                <div class="actions form-actions">
                    <button class="button button-primary" type="submit" <?= $databaseReady ? '' : 'disabled' ?>>
                        <?php if (!$editId): ?><span aria-hidden="true">+</span><?php endif; ?>
                        <?= $editId ? 'Save changes' : 'Add job' ?>
                    </button>
                    <?php if ($editId): ?>
                        <a class="button button-secondary" href="index.php#job-<?= $editId ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <div class="panel register" id="job-register" tabindex="-1">
            <header class="panel-heading">
                <h2 id="register-heading">Job register</h2>
                <p>Newest jobs first.</p>
            </header>
            <form class="job-search" id="job-search" method="get" action="index.php#job-register" role="search" aria-label="Search repair jobs">
                <label for="job-search-name">Search by customer name</label>
                <input id="job-search-name" name="q" type="search" maxlength="100" placeholder="Enter a name" value="<?= escape($search) ?>">
                <button class="button button-primary" type="submit">Search</button>
                <a class="button button-secondary" href="index.php#job-register" id="clear-job-search">Clear</a>
            </form>
            <p id="job-search-status" class="visually-hidden" aria-live="polite"></p>
            <?php require __DIR__ . '/register-results.php'; ?>
        </div>
    </div>
</main>
</body>
</html>
