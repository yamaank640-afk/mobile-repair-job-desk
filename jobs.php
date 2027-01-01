<?php
declare(strict_types=1);

const FAULT_TYPES = ['Screen', 'Battery', 'Charging', 'Software'];
const MONEY_PATTERN = '[0-9]{1,7}(?:[.][0-9]{1,2})?';

function connect(): PDO
{
    $host = getenv('REPAIR_DB_HOST') ?: '127.0.0.1';
    $port = getenv('REPAIR_DB_PORT') ?: '3306';
    $database = getenv('REPAIR_DB_NAME') ?: 'mobile_repair_job_desk';
    $user = getenv('REPAIR_DB_USER') ?: 'root';
    $password = getenv('REPAIR_DB_PASSWORD');

    return new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $user,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? $source[$key] : '';
}

function jobId(array $source, string $key): int
{
    return (int) filter_var(input($source, $key), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
}

// Convert a validated decimal string to integer cents for exact comparisons.
function cents(string $amount): int
{
    [$whole, $decimal] = array_pad(explode('.', $amount, 2), 2, '');
    return (int) $whole * 100 + (int) str_pad($decimal, 2, '0');
}

function money(int $amount, string $thousands = ','): string
{
    return number_format(intdiv($amount, 100), 0, '.', $thousands)
        . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
}

function balance(array $job): int
{
    return cents($job['estimated_cost']) - cents($job['advance_paid']);
}

function jobValues(array $source): array
{
    $fields = [
        'customer_name' => '',
        'phone' => '',
        'device_model' => '',
        'fault_type' => '',
        'estimated_cost' => '',
        'advance_paid' => '0.00',
    ];

    foreach ($fields as $key => $default) {
        if (array_key_exists($key, $source)) {
            $fields[$key] = input($source, $key);
        }
    }
    return $fields;
}

function validateJob(array $values): array
{
    $errors = [];
    foreach (['customer_name' => 'customer name', 'device_model' => 'device model'] as $key => $label) {
        if (!preg_match('/(*UCP)\S/u', $values[$key])) {
            $errors[$key] = "Enter a $label.";
        } elseif (mb_strlen($values[$key], 'UTF-8') > 100) {
            $errors[$key] = "Use up to 100 characters for the $label.";
        }
    }

    if (!preg_match('/\A03[0-9]{9}\z/', $values['phone'])) {
        $errors['phone'] = 'Enter 11 digits starting with 03.';
    }
    if (!in_array($values['fault_type'], FAULT_TYPES, true)) {
        $errors['fault_type'] = 'Choose one of the listed fault types.';
    }

    foreach (['estimated_cost', 'advance_paid'] as $key) {
        if (!preg_match('/\A' . MONEY_PATTERN . '\z/', $values[$key])) {
            $errors[$key] = 'Enter an amount from 0 to 9,999,999.99, without commas.';
        }
    }
    if (!isset($errors['estimated_cost']) && !isset($errors['advance_paid'])
        && cents($values['advance_paid']) > cents($values['estimated_cost'])) {
        $errors['advance_paid'] = 'Advance paid cannot exceed the estimated cost.';
    }

    return $errors;
}

function findJob(PDO $db, int $id): ?array
{
    $statement = $db->prepare('SELECT * FROM repair_jobs WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function saveJob(PDO $db, array $values, int $id): bool
{
    $values['customer_name'] = trim($values['customer_name']);
    $values['device_model'] = trim($values['device_model']);

    if ($id === 0) {
        $statement = $db->prepare(
            'INSERT INTO repair_jobs (customer_name, phone, device_model, fault_type, estimated_cost, advance_paid)
             VALUES (:customer_name, :phone, :device_model, :fault_type, :estimated_cost, :advance_paid)'
        );
    } else {
        $statement = $db->prepare(
            'UPDATE repair_jobs SET customer_name = :customer_name, phone = :phone,
             device_model = :device_model, fault_type = :fault_type, estimated_cost = :estimated_cost,
             advance_paid = :advance_paid WHERE id = :id'
        );
        $values['id'] = $id;
    }

    $statement->execute($values);
    // A valid update can affect zero rows when all values are already the same.
    return $id === 0 || $statement->rowCount() > 0 || findJob($db, $id) !== null;
}

function csvText(string $value): string
{
    // Keep user-entered text from being interpreted as a spreadsheet formula.
    return preg_match('/^[\s\p{Z}\p{Cf}]*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]|^[\t\r\n]/u', $value)
        ? "'" . $value
        : $value;
}

function exportJobs(array $jobs): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="repair-jobs.csv"');
    $file = fopen('php://output', 'wb');
    fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel.
    fputcsv($file, ['Job ID', 'Customer name', 'Phone', 'Device model', 'Fault type',
        'Estimated cost (PKR)', 'Advance paid (PKR)', 'Balance (PKR)'], ',', '"', '');

    foreach ($jobs as $job) {
        $phone = $job['phone'];
        // Only this strictly validated string of digits goes into an Excel formula.
        $excelPhone = preg_match('/\A03[0-9]{9}\z/', $phone) ? '="' . $phone . '"' : csvText($phone);
        $due = balance($job);
        fputcsv($file, [
            $job['id'],
            csvText($job['customer_name']),
            $excelPhone,
            csvText($job['device_model']),
            $job['fault_type'],
            $job['estimated_cost'],
            $job['advance_paid'],
            $due === 0 ? 'Paid' : money($due, ''),
        ], ',', '"', '');
    }
    fclose($file);
}

function listJobs(PDO $db, string $search = ''): array
{
    if ($search === '') {
        return $db->query('SELECT * FROM repair_jobs ORDER BY id DESC')->fetchAll();
    }

    $statement = $db->prepare(
        "SELECT * FROM repair_jobs WHERE customer_name LIKE ? ESCAPE '!' ORDER BY id DESC"
    );
    $literal = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
    $statement->execute(['%' . $literal . '%']);
    return $statement->fetchAll();
}

function jobTotals(PDO $db): array
{
    return $db->query(
        'SELECT COUNT(*) AS total,
                COUNT(CASE WHEN estimated_cost > advance_paid THEN 1 END) AS unpaid,
                COALESCE(SUM(estimated_cost - advance_paid), 0) AS outstanding
         FROM repair_jobs'
    )->fetch();
}

