# Mobile Repair Job Desk

A local workshop register for creating, editing, deleting, and exporting mobile repair jobs. Amounts are in Pakistani rupees (PKR). For a job with no advance, leave **Advance paid** at its default of `0.00`.

## Set up with XAMPP

1. Place the `mobile-repair-job-desk` folder directly in your XAMPP `htdocs` folder.
2. Start Apache and MySQL in the XAMPP Control Panel. Enable the PHP `pdo_mysql` and `mbstring` extensions if needed. Use PHP 8.0 or later and MySQL 8.0.16+ or MariaDB 10.4+.
3. In [phpMyAdmin](http://localhost/phpmyadmin/), open **Import** and select [database.sql](database.sql). It creates the `mobile_repair_job_desk` database and its `repair_jobs` table. Reimporting the script preserves existing jobs.
4. Open the [repair desk](http://localhost/mobile-repair-job-desk/).

The default database connection uses `127.0.0.1:3306` with XAMPP's local `root` account and an empty password. For a different setup, set `REPAIR_DB_HOST`, `REPAIR_DB_PORT`, `REPAIR_DB_NAME`, `REPAIR_DB_USER`, and `REPAIR_DB_PASSWORD` in the PHP environment as needed. The app assumes a trusted local installation. A shared deployment needs authentication and a dedicated database account.

## Files

| File | Purpose |
| --- | --- |
| [index.php](index.php) | Processes requests, checks CSRF tokens, and renders the desk. |
| [jobs.php](jobs.php) | Connects to MySQL, validates jobs, searches by name, and exports CSV. |
| [register-results.php](register-results.php) | Renders the job table and search result count. |
| [database.sql](database.sql) | Creates the database, table and integrity checks. |
| [styles.css](styles.css) | Defines the responsive layout, typography and focus styles. |
| [app.js](app.js) | Adds browser validation, live name search, and focus for server feedback. |
| [notes.md](notes.md) | Viva notes, examiner results for requirements 1–7, and manual checks. |

## Try the workflow

1. Add **Amina Demo**, phone `03001234567`, device **iPhone 13**, fault **Screen**, estimate `8500`, and advance `2500`. The balance should be **6,000.00**.
2. Refresh the page after the success message. There should still be one job.
3. Edit the job and raise the advance to `8500`. The balance should say **Paid**. Try an advance of `8500.01` to see the validation.
4. Export the CSV and open it in Excel. The phone cell should display **03001234567**. The file uses a UTF-8 byte order mark and a quoted Excel text formula generated solely from each validated phone number. A plain-text viewer will show the formula. Customer and device text that could be interpreted as formulas is prefixed with an apostrophe.
5. Choose **Delete**, then **Cancel**. The job should remain. Repeat and confirm **Delete job** to remove it.

Enter any part of a customer's name in **Search by customer name** to narrow the register. The result count updates as you type. Select **Clear** to show every job again. The **Search** button also works with JavaScript disabled. The dashboard totals and CSV export cover the whole register.

