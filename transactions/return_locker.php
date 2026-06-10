<?php
/**
 * File:        return_locker.php
 * Description: Checkout / Return Locker transaction — calculates late penalty
 *              at 1.5× rate, completes contract, frees locker, and logs return.
 * Author:      Saltat — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Checkout / Return';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$returnError = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $returnError = 'Invalid form submission. Please reload and try again.';
    } else {
        $cid = intval($_POST['contract_id']);
        $condNotes = sanitize($conn, $_POST['condition_notes']);

    // grab the contract details along with rate info
    $ctr = $conn->query("SELECT c.*, l.locker_id, lc.hourly_rate, lc.daily_rate FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE c.contract_id=$cid AND c.status IN ('Active','Extended')")->fetch_assoc();

    if (!$ctr) {
        $returnError = 'Contract not found or already returned.';
    } else {
        $rightNow = new DateTime();
        $dueDate = new DateTime($ctr['end_datetime']);

        // check if they're returning late - if so, charge 1.5x the rate as penalty
        $lateFee = 0;
        if ($rightNow > $dueDate) {
            $overdue = $dueDate->diff($rightNow);
            if ($ctr['rental_type'] == 'Hourly') {
                $lateHrs = ($overdue->days * 24) + $overdue->h + ($overdue->i > 0 ? 1 : 0);
                $lateHrs = max(1, $lateHrs);
                $lateFee = $lateHrs * $ctr['hourly_rate'] * 1.5;
            } else {
                $lateDays = $overdue->days + ($overdue->h > 0 || $overdue->i > 0 ? 1 : 0);
                $lateDays = max(1, $lateDays);
                $lateFee = $lateDays * $ctr['daily_rate'] * 1.5;
            }
        }

        $finalAmount = $ctr['total_amount'] + $lateFee;
        $returnTime = $rightNow->format('Y-m-d H:i:s');

        // mark contract as done
        $updCtr = $conn->prepare("UPDATE contracts SET status='Completed', actual_return_datetime=? WHERE contract_id=?");
        $updCtr->bind_param("si", $returnTime, $cid);
        $updCtr->execute();
        $updCtr->close();

        // free up the locker — but only if it's not currently Out of Service (maintenance)
        $lockerCurrent = $conn->query("SELECT status FROM lockers WHERE locker_id=" . $ctr['locker_id'])->fetch_assoc();
        if ($lockerCurrent && $lockerCurrent['status'] !== 'Out of Service') {
            $updLck = $conn->prepare("UPDATE lockers SET status='Available' WHERE locker_id=?");
            $updLck->bind_param("i", $ctr['locker_id']);
            $updLck->execute();
            $updLck->close();
        }

        // save return record
        $retStmt = $conn->prepare("INSERT INTO returns (contract_id, return_datetime, condition_notes, penalty_amount, total_paid) VALUES (?, ?, ?, ?, ?)");
        $retStmt->bind_param("issdd", $cid, $returnTime, $condNotes, $lateFee, $finalAmount);
        $retStmt->execute();
        $retStmt->close();

        // If the user was suspended and now has no more overdue contracts AND no unsettled penalties, reactivate them
        $userId = $ctr['user_id'];
        $userStatus = $conn->query("SELECT status FROM users WHERE user_id=$userId")->fetch_assoc();
        $reactivated = false;
        if ($userStatus && $userStatus['status'] === 'Suspended') {
            // Check if user still has other overdue contracts
            $otherOverdue = $conn->query("SELECT COUNT(*) as cnt FROM contracts WHERE user_id=$userId AND status IN ('Active','Extended') AND end_datetime < NOW()")->fetch_assoc();
            // Check if user has unsettled penalties from previous cancellations
            $unsettledPenalties = $conn->query("SELECT COUNT(*) as cnt FROM cancellations ca JOIN contracts c ON ca.contract_id=c.contract_id WHERE c.user_id=$userId AND ca.penalty_amount > 0 AND ca.settled=0")->fetch_assoc();

            if ($otherOverdue['cnt'] == 0 && $unsettledPenalties['cnt'] == 0) {
                $conn->query("UPDATE users SET status='Active' WHERE user_id=$userId");
                $reactivated = true;
            }
        }

        $msg = "Locker returned! Total: " . formatCurrency($finalAmount);
        if ($lateFee > 0) $msg .= " (late fee: " . formatCurrency($lateFee) . ")";
        if ($reactivated) {
            $msg .= " User account has been reactivated.";
        } elseif ($userStatus && $userStatus['status'] === 'Suspended') {
            $msg .= " Note: User account remains suspended due to outstanding penalties or other overdue contracts.";
        }
        setFlashMessage('success', $msg);
        redirect('../records/contract_view.php?id=' . $cid);
    }
    }
}

require_once '../includes/header.php';

$preselect = intval($_GET['contract_id'] ?? 0);

// pull all active contracts so user can pick which one to return
$activeContracts = $conn->query("
    SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name,
           l.locker_code, lc.category_code, s.station_name, lc.hourly_rate, lc.daily_rate
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE c.status IN ('Active','Extended')
    ORDER BY c.end_datetime
");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-arrow-return-left" aria-hidden="true"></i> Checkout / Return Locker
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if ($returnError): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $returnError ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-success text-white">
        <i class="bi bi-box-arrow-in-left" aria-hidden="true"></i> Process Checkout / Return
    </div>
    <div class="card-body">
        <form method="POST" action="" aria-label="Return locker">
            <?= csrfField() ?>
            <div class="alert alert-info" role="status">
                <i class="bi bi-info-circle" aria-hidden="true"></i> Late returns will incur a 1.5&times; penalty on the overdue period.
            </div>
            <div class="mb-3">
                <label for="contract_id" class="form-label">Which contract are you returning? <span aria-label="required">*</span></label>
                <select name="contract_id" id="contract_id" class="form-select" required>
                    <option value="">
                        -- pick one --
                    </option>
                    <?php while ($row = $activeContracts->fetch_assoc()):
                        $isOverdue = strtotime($row['end_datetime']) < time();
                    ?>
                        <option value="<?= $row['contract_id'] ?>" <?= $preselect == $row['contract_id'] ? 'selected' : '' ?>
                            data-user="<?= htmlspecialchars($row['user_name']) ?>"
                            data-locker="<?= $row['locker_code'] ?> (<?= $row['category_code'] ?>)"
                            data-station="<?= htmlspecialchars($row['station_name']) ?>"
                            data-contract="<?= $row['contract_number'] ?>"
                            data-type="<?= $row['rental_type'] ?>"
                            data-start="<?= $row['start_datetime'] ?>"
                            data-end="<?= $row['end_datetime'] ?>"
                            data-amount="<?= $row['total_amount'] ?>"
                            data-hourly="<?= $row['hourly_rate'] ?>"
                            data-daily="<?= $row['daily_rate'] ?>"
                            data-overdue="<?= $isOverdue ? '1' : '0' ?>">
                            <?= $row['contract_number'] ?> &ndash; <?= $row['user_name'] ?> &ndash; <?= $row['locker_code'] ?> [<?= $row['category_code'] ?>] (<?= $row['station_name'] ?>) due <?= formatDateTime($row['end_datetime']) ?>
                            <?= $isOverdue ? ' ⚠ OVERDUE' : '' ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Live Preview Panel -->
            <div id="returnPreview" class="card mb-3 border-0 d-none-initial">
                <div class="card-body p-0">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card mb-2">
                                <div class="card-header bg-secondary text-white py-2"><i class="bi bi-file-text" aria-hidden="true"></i> Contract Details</div>
                                <div class="card-body py-2">
                                    <table class="table table-sm table-borderless mb-0" aria-label="Contract details preview">
                                        <tr>
                                            <td class="text-muted w-40-cell">Contract:</td>
                                            <td id="pContract" class="fw-bold"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">User:</td>
                                            <td id="pUser"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Locker:</td>
                                            <td id="pLocker"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Station:</td>
                                            <td id="pStation"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Rental Type:</td>
                                            <td id="pType"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Start:</td>
                                            <td id="pStart"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Due:</td>
                                            <td id="pEnd"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card mb-2" id="pBillingCard">
                                <div class="card-header py-2" id="pBillingHeader"><i class="bi bi-cash-coin" aria-hidden="true"></i> Billing Summary</div>
                                <div class="card-body py-2">
                                    <table class="table table-sm table-borderless mb-0" aria-label="Billing summary preview">
                                        <tr>
                                            <td class="text-muted w-40-cell">Original Amount:</td>
                                            <td id="pOriginal"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Status:</td>
                                            <td id="pStatus"></td>
                                        </tr>
                                        <tr id="pOverdueRow" class="d-none-initial">
                                            <td class="text-muted">Overdue By:</td>
                                            <td id="pOverdueBy" class="fw-bold"></td>
                                        </tr>
                                        <tr id="pPenaltyRow" class="d-none-initial">
                                            <td class="text-muted">Penalty (1.5×):</td>
                                            <td id="pPenalty" class="fw-bold"></td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Total to Collect:</td>
                                            <td id="pTotal" class="fw-bold fs-5"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="condition_notes" class="form-label">Condition of locker</label>
                <textarea name="condition_notes" id="condition_notes" class="form-control" rows="2" placeholder="Any damage or notes...">Good condition</textarea>
            </div>
            <button type="submit" class="btn btn-success btn-lg">
                <i class="bi bi-check-circle" aria-hidden="true"></i> Process Return
            </button>
        </form>
    </div>
</div>

<script>
    function fmtPeso(n) { return '₱' + n.toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2}); }
    document.getElementById('contract_id').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        const preview = document.getElementById('returnPreview');

        if (!this.value) { preview.classList.add('d-none-initial'); return; }
        preview.classList.remove('d-none-initial');

        // Fill contract details
        document.getElementById('pContract').textContent = opt.dataset.contract;
        document.getElementById('pUser').textContent = opt.dataset.user;
        document.getElementById('pLocker').textContent = opt.dataset.locker;
        document.getElementById('pStation').textContent = opt.dataset.station;
        document.getElementById('pType').textContent = opt.dataset.type;

        const startDT = new Date(opt.dataset.start);
        const endDT = new Date(opt.dataset.end);
        const now = new Date();

        document.getElementById('pStart').textContent = startDT.toLocaleString();
        document.getElementById('pEnd').textContent = endDT.toLocaleString();

        const originalAmt = parseFloat(opt.dataset.amount);
        const hourlyRate = parseFloat(opt.dataset.hourly);
        const dailyRate = parseFloat(opt.dataset.daily);
        const rentalType = opt.dataset.type;

        document.getElementById('pOriginal').textContent = fmtPeso(originalAmt);

        // Calculate overdue and penalty
        let penalty = 0;
        const overdueRow = document.getElementById('pOverdueRow');
        const penaltyRow = document.getElementById('pPenaltyRow');
        const statusEl = document.getElementById('pStatus');
        const billingHeader = document.getElementById('pBillingHeader');
        const billingCard = document.getElementById('pBillingCard');

        if (now > endDT) {
            // Overdue
            const diffMs = now - endDT;
            const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
            const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
            const remainHours = diffHours - (diffDays * 24);

            let overdueText = '';
            if (diffDays > 0) overdueText += diffDays + ' day' + (diffDays > 1 ? 's' : '') + ' ';
            overdueText += (diffDays > 0 ? remainHours : diffHours) + ' hour' + ((diffDays > 0 ? remainHours : diffHours) !== 1 ? 's' : '');

            if (rentalType === 'Hourly') {
                const diffMins = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
                let lateHrs = diffHours + (diffMins > 0 ? 1 : 0);
                lateHrs = Math.max(1, lateHrs);
                penalty = lateHrs * hourlyRate * 1.5;
                overdueText += ' (' + lateHrs + ' hr' + (lateHrs > 1 ? 's' : '') + ' × ' + fmtPeso(hourlyRate) + ' × 1.5)';
            } else {
                const remainMs = diffMs - (diffDays * 24 * 60 * 60 * 1000);
                let lateDays = diffDays + (remainMs > 0 ? 1 : 0);
                lateDays = Math.max(1, lateDays);
                penalty = lateDays * dailyRate * 1.5;
                overdueText += ' (' + lateDays + ' day' + (lateDays > 1 ? 's' : '') + ' × ' + fmtPeso(dailyRate) + ' × 1.5)';
            }

            statusEl.innerHTML = '<span class="badge bg-danger">OVERDUE</span>';
            document.getElementById('pOverdueBy').textContent = overdueText;
            document.getElementById('pPenalty').textContent = '+ ' + fmtPeso(penalty);
            overdueRow.classList.remove('d-none-initial');
            penaltyRow.classList.remove('d-none-initial');
            billingHeader.className = 'card-header py-2 bg-danger text-white';
        } else {
            // On time
            const timeLeft = endDT - now;
            const hrsLeft = Math.floor(timeLeft / (1000 * 60 * 60));
            const minsLeft = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            statusEl.innerHTML = '<span class="badge bg-success">ON TIME</span> <small class="text-muted">(' + hrsLeft + 'h ' + minsLeft + 'm remaining)</small>';
            overdueRow.classList.add('d-none-initial');
            penaltyRow.classList.add('d-none-initial');
            billingHeader.className = 'card-header py-2 bg-success text-white';
        }

        const total = originalAmt + penalty;
        document.getElementById('pTotal').textContent = fmtPeso(total);
        document.getElementById('pTotal').className = penalty > 0 ? 'fw-bold fs-5 text-danger' : 'fw-bold fs-5 text-success';
    });

    // Auto-trigger if contract is preselected via URL
    if (document.getElementById('contract_id').value) {
        document.getElementById('contract_id').dispatchEvent(new Event('change'));
    }
</script>

<?php require_once '../includes/footer.php'; ?>
