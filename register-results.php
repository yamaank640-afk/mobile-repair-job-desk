<div id="job-search-results">
    <?php if ($jobs): ?>
        <p class="scroll-hint register-scroll-hint">Scroll sideways for payments and actions.</p>
    <?php endif; ?>
    <section class="table-scroll" aria-labelledby="register-heading" tabindex="0">
        <table>
            <caption class="visually-hidden">Repair jobs, newest first. Amounts are in Pakistani rupees.</caption>
            <thead>
                <tr>
                    <th scope="col">Job</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Device / fault</th>
                    <th scope="col" class="numeric">Estimate</th>
                    <th scope="col" class="numeric">Advance</th>
                    <th scope="col" class="numeric">Balance</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $job): ?>
                    <?php $id = (int) $job['id']; $due = balance($job); ?>
                    <tr id="job-<?= $id ?>" tabindex="-1">
                        <th scope="row" class="job-number">#<?= $id ?></th>
                        <td><strong><?= escape($job['customer_name']) ?></strong><br><span class="cell-note"><?= escape($job['phone']) ?></span></td>
                        <td><strong><?= escape($job['device_model']) ?></strong><br><span class="cell-note"><?= escape($job['fault_type']) ?></span></td>
                        <td class="numeric"><?= money(cents($job['estimated_cost'])) ?></td>
                        <td class="numeric"><?= money(cents($job['advance_paid'])) ?></td>
                        <td class="numeric"><span class="balance <?= $due === 0 ? 'paid' : '' ?>"><?= $due === 0 ? 'Paid' : money($due) ?></span></td>
                        <td><div class="row-actions">
                            <a href="index.php?edit=<?= $id ?>#form-heading" aria-label="Edit job #<?= $id ?>">Edit</a>
                            <a href="index.php?delete=<?= $id ?>#confirm-heading" aria-label="Delete job #<?= $id ?>">Delete</a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$jobs): ?>
                    <tr><td class="empty" colspan="7">
                        <?php if ($pageError): ?>
                            <strong>No jobs to display</strong>
                            <span>Check the message above for details.</span>
                        <?php elseif ($search !== ''): ?>
                            <strong>No matching jobs</strong>
                            <span>Try a shorter name or clear the search.</span>
                        <?php else: ?>
                            <strong>No repair jobs yet</strong>
                            <span>Add a repair using the job form to get started.</span>
                        <?php endif; ?>
                    </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
    <p class="register-footer">
        <span class="result-count"><?= count($jobs) ?> <?= $search !== '' ? 'matching ' : '' ?><?= count($jobs) === 1 ? 'job' : 'jobs' ?></span>
        <span class="footer-separator" aria-hidden="true">·</span> All amounts in PKR
    </p>
</div>
