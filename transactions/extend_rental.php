<?php
/**
 * File:        extend_rental.php
 * Description: Extend Rental transaction — calculates extension cost, pushes
 *              end date, updates contract total, and logs extension.
 * Author:      Blazhievskii — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Extend Locker Rental';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$extError = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $extError = 'Invalid form submission. Please reload and try again.';
    } else {
        $cid = intval($_POST['contract_id']);
        $addHours = intval($_POST['extension_hours']);
    $addDays = intval($_POST['extension_days']);

    // (b) Reading the active rental contract to retrieve current end time and pricing
    $rec = $conn->query("SELECT c.*, l.locker_id, lc.hourly_rate, lc.daily_rate FROM contracts c JOIN lockers l ON c.locker_id=l.locker_id JOIN locker_categories lc ON l.category_id=lc.category_id WHERE c.contract_id=$cid AND c.status IN ('Active','Extended')")->fetch_assoc();

    if (!$rec) {
        $extError = 'Contract not found or already completed.';
    }

    // Block extension if contract is overdue (past end_datetime)
    if (empty($extError)) {
        $endDT = new DateTime($rec['end_datetime']);
        $nowDT = new DateTime();
        if ($nowDT > $endDT) {
            $extError = 'This contract is overdue. Extensions are not allowed for overdue contracts. Please process a Return/Checkout first to settle the late fee.';
        }
    }

    // (a) Reading the record of the user requesting the extension to verify their account status
    if (empty($extError)) {
        $userCheck = $conn->query("SELECT * FROM users WHERE user_id=" . $rec['user_id'] . " AND status='Active'")->fetch_assoc();
        if (!$userCheck) {
            $extError = 'User account is not active. Extension denied.';
        }
    }

    if (empty($extError)) {
        $prevEnd = $rec['end_datetime'];
        $updatedEnd = new DateTime($prevEnd);

        // figure out how much extra time and what it costs
        if ($rec['rental_type'] == 'Hourly') {
            $h = max(1, min(24, $addHours));
            $updatedEnd->modify("+$h hours");
            $extraCost = $h * $rec['hourly_rate'];
        } else {
            $d = max(1, min(30, $addDays));
            $updatedEnd->modify("+$d days");
            $extraCost = $d * $rec['daily_rate'];
        }

        $updatedEndStr = $updatedEnd->format('Y-m-d H:i:s');
        $updatedTotal = $rec['total_amount'] + $extraCost;

        // (c) Recording the new extended end time in the rental contract
        $updCtr = $conn->prepare("UPDATE contracts SET end_datetime=?, total_amount=?, status='Extended' WHERE contract_id=?");
        $updCtr->bind_param("sdi", $updatedEndStr, $updatedTotal, $cid);
        $updCtr->execute();
        $updCtr->close();

        // (d) Recording the additional fee incurred into the billing log
        $logExt = $conn->prepare("INSERT INTO extensions (contract_id, old_end_datetime, new_end_datetime, extension_amount) VALUES (?, ?, ?, ?)");
        $logExt->bind_param("issd", $cid, $prevEnd, $updatedEndStr, $extraCost);
        $logExt->execute();
        $logExt->close();

        // (e) Updating the locker unit record to ensure it remains locked and unavailable
        $updLck = $conn->prepare("UPDATE lockers SET status='Occupied' WHERE locker_id=?");
        $updLck->bind_param("i", $rec['locker_id']);
        $updLck->execute();
        $updLck->close();

        setFlashMessage('success', "Extended! New end date: " . formatDateTime($updatedEndStr) . " (+" . formatCurrency($extraCost) . ")");
        redirect('../records/contract_view.php?id=' . $cid);
    }
    }
}

require_once '../includes/header.php';

/* load contracts that can still be extended */
$extendable = $conn->query("
    SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name,
    l.locker_code, lc.category_code, s.station_name, lc.hourly_rate, lc.daily_rate
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE c.status IN ('Active','Extended') AND c.end_datetime >= NOW()
    ORDER BY c.end_datetime");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-clock-history" aria-hidden="true"></i> Extend Locker Rental
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if (!empty($extError)): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $extError ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-indigo text-white">
        <i class="bi bi-calendar-plus" aria-hidden="true"></i> Extend Locker Rental
    </div>
    <div class="card-body">
        <form method="POST" action="" aria-label="Extend rental">
            <?= csrfField() ?>
            <div class="mb-3">
                <label for="contract_id" class="form-label"><strong>Contract to extend</strong></label>
                <select name="contract_id" id="contract_id" class="form-select" required>
                    <option value="">
                        -- pick a contract --
                    </option>
                    <?php while ($item = $extendable->fetch_assoc()): ?>
                        <option value="<?= $item['contract_id'] ?>"
                                data-type="<?= $item['rental_type'] ?>"
                                data-hourly="<?= $item['hourly_rate'] ?>"
                                data-daily="<?= $item['daily_rate'] ?>"
                                data-end="<?= $item['end_datetime'] ?>"
                                data-amount="<?= $item['total_amount'] ?>">
                            <?= $item['contract_number'] ?> | <?= $item['user_name'] ?> | <?= $item['locker_code'] ?> [<?= $item['category_code'] ?>] | ends <?= formatDateTime($item['end_datetime']) ?> [<?= $item['rental_type'] ?>]
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3 d-none-initial" id="hoursGroup">
                    <label for="extension_hours" class="form-label">Add Hours <span aria-label="required">*</span></label>
                    <input type="number" name="extension_hours" id="extension_hours" class="form-control" min="0" value="0">
                    <div class="form-text">Maximum 24 hours per extension.</div>
                </div>
                <div class="col-md-6 mb-3 d-none-initial" id="daysGroup">
                    <label for="extension_days" class="form-label">Add Days <span aria-label="required">*</span></label>
                    <input type="number" name="extension_days" id="extension_days" class="form-control" min="0" value="0">
                    <div class="form-text">Maximum 30 days per extension.</div>
                </div>
                <div class="col-md-6 mb-3 d-none-initial" id="extensionPreview">
                    <div class="card border-indigo">
                        <div class="card-body py-2">
                            <table class="table table-sm table-borderless mb-0" aria-label="Extension cost preview">
                                <tr>
                                    <td class="text-muted">Current End:</td>
                                    <td id="pCurrentEnd" class="fw-bold"></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">New End:</td>
                                    <td id="pNewEnd" class="fw-bold text-indigo"></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Extension Cost:</td>
                                    <td id="pExtCost" class="fw-bold"></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">New Total:</td>
                                    <td id="pNewTotal" class="fw-bold fs-5 text-indigo"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-indigo btn-lg d-none-initial" id="extendBtn">
                <i class="bi bi-clock" aria-hidden="true"></i> Extend Rental
            </button>
        </form>
    </div>
</div>

<script>
    function fmtPeso(n) { return '₱' + n.toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2}); }
    const contractSelect = document.getElementById('contract_id');
    const hoursGroup = document.getElementById('hoursGroup');
    const daysGroup = document.getElementById('daysGroup');
    const hoursInput = document.getElementById('extension_hours');
    const daysInput = document.getElementById('extension_days');
    const preview = document.getElementById('extensionPreview');
    const extendBtn = document.getElementById('extendBtn');

    function getSelectedData() {
        const opt = contractSelect.options[contractSelect.selectedIndex];
        if (!contractSelect.value) return null;
        return {
            type: opt.dataset.type,
            hourly: parseFloat(opt.dataset.hourly),
            daily: parseFloat(opt.dataset.daily),
            end: opt.dataset.end,
            amount: parseFloat(opt.dataset.amount)
        };
    }

    function clampInput(input, min, max, forceClamp) {
        let val = parseInt(input.value);
        if (isNaN(val) || val < min) {
            if (forceClamp) { input.value = min; }
            return min;
        }
        if (val > max) { val = max; input.value = val; }
        return val;
    }

    function updatePreview() {
        const data = getSelectedData();
        if (!data) { preview.classList.add('d-none-initial'); return; }

        const endDT = new Date(data.end);
        let extCost = 0;
        let newEnd = new Date(endDT);

        if (data.type === 'Hourly') {
            const h = clampInput(hoursInput, 1, 24, false);
            newEnd.setHours(newEnd.getHours() + h);
            extCost = h * data.hourly;
        } else {
            const d = clampInput(daysInput, 1, 30, false);
            newEnd.setDate(newEnd.getDate() + d);
            extCost = d * data.daily;
        }

        document.getElementById('pCurrentEnd').textContent = endDT.toLocaleString();
        document.getElementById('pNewEnd').textContent = newEnd.toLocaleString();
        document.getElementById('pExtCost').textContent = '+ ' + fmtPeso(extCost);
        document.getElementById('pNewTotal').textContent = fmtPeso(data.amount + extCost);
        preview.classList.remove('d-none-initial');
    }

    contractSelect.addEventListener('change', function() {
        const data = getSelectedData();
        if (!data) {
            hoursGroup.classList.add('d-none-initial');
            daysGroup.classList.add('d-none-initial');
            preview.classList.add('d-none-initial');
            extendBtn.classList.add('d-none-initial');
            return;
        }

        if (data.type === 'Hourly') {
            hoursGroup.classList.remove('d-none-initial');
            daysGroup.classList.add('d-none-initial');
            daysInput.value = '0';
            hoursInput.value = '1';
        } else {
            hoursGroup.classList.add('d-none-initial');
            daysGroup.classList.remove('d-none-initial');
            hoursInput.value = '0';
            daysInput.value = '1';
        }
        extendBtn.classList.remove('d-none-initial');
        updatePreview();
    });

    hoursInput.addEventListener('input', updatePreview);
    daysInput.addEventListener('input', updatePreview);
    hoursInput.addEventListener('blur', function() { clampInput(hoursInput, 1, 24, true); updatePreview(); });
    daysInput.addEventListener('blur', function() { clampInput(daysInput, 1, 30, true); updatePreview(); });
</script>

<?php require_once '../includes/footer.php'; ?>
