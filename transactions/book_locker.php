<?php
/**
 * File:        book_locker.php
 * Description: Book Locker transaction — validates user status, checks locker
 *              availability via AJAX, calculates rental cost, creates contract,
 *              updates locker status, and logs booking (4 tables touched).
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Book Locker';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$err_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $err_msg = 'Invalid form submission. Please reload and try again.';
    } else {
        $uid = intval($_POST['user_id']);
        $lid = intval($_POST['locker_id']);
    $rental_type = sanitize($conn, $_POST['rental_type']);
    $dt_start = sanitize($conn, $_POST['start_datetime']);
    $dt_end = sanitize($conn, $_POST['end_datetime']);
    $notes = sanitize($conn, $_POST['notes']);

    // first we need to make sure the user account is still active
    $userQ = $conn->prepare("SELECT * FROM users WHERE user_id=? AND status='Active'");
    $userQ->bind_param("i", $uid);
    $userQ->execute();
    $userCheck = $userQ->get_result()->fetch_assoc();
    if (!$userCheck) {
        $err_msg = 'User is not active or does not exist.';
    }

    // check if user has any currently overdue contracts (Active/Extended past end_datetime)
    if (empty($err_msg)) {
        $overdueContract = $conn->query("
            SELECT contract_number FROM contracts
            WHERE user_id=$uid AND status IN ('Active','Extended') AND end_datetime < NOW()
            LIMIT 1
        ")->fetch_assoc();
        if ($overdueContract) {
            $err_msg = 'This user has an overdue contract (' . $overdueContract['contract_number'] . '). New bookings are blocked until the overdue contract is returned and settled via Checkout / Return.';
        }
    }

    // check if user has unsettled penalties from auto-cancelled overdue contracts
    if (empty($err_msg)) {
        $outstandingPenalty = $conn->query("
            SELECT SUM(ca.penalty_amount) as total_penalty
            FROM cancellations ca
            JOIN contracts c ON ca.contract_id=c.contract_id
            WHERE c.user_id=$uid AND ca.penalty_amount > 0 AND ca.settled=0
        ")->fetch_assoc();
        if ($outstandingPenalty && $outstandingPenalty['total_penalty'] > 0) {
            $err_msg = 'This user has an outstanding overdue penalty of ' . formatCurrency($outstandingPenalty['total_penalty']) . '. Booking is blocked until the balance is settled at the counter. You can view details on the user\'s profile page.';
        }
    }

    // then verify the locker hasnt been taken by someone else
    if (empty($err_msg)) {
        $lockerQ = $conn->prepare("SELECT l.*, lc.hourly_rate, lc.daily_rate, lc.status as category_status, s.status as station_status FROM lockers l JOIN locker_categories lc ON l.category_id=lc.category_id JOIN stations s ON l.station_id=s.station_id WHERE l.locker_id=? AND l.status='Available'");
        $lockerQ->bind_param("i", $lid);
        $lockerQ->execute();
        $lockerInfo = $lockerQ->get_result()->fetch_assoc();
        if (!$lockerInfo) {
            $err_msg = 'Locker is not available.';
        } elseif ($lockerInfo['station_status'] !== 'Active') {
            $err_msg = 'The station for this locker is not currently active.';
        } elseif ($lockerInfo['category_status'] !== 'Active') {
            $err_msg = 'The locker category for this locker is currently inactive. No new bookings can be made.';
        }
    }

    // validate dates
    if (empty($err_msg)) {
        $startDT = new DateTime($dt_start);
        $endDT = new DateTime($dt_end);
        $now = new DateTime();
        if ($startDT < $now) {
            $err_msg = 'Start date/time cannot be in the past.';
        } elseif ($endDT <= $startDT) {
            $err_msg = 'End date/time must be after the start date/time.';
        }
    }

    // compute the rental cost based on duration
    if (empty($err_msg)) {
        $interval = $startDT->diff($endDT);

        if ($rental_type == 'Hourly') {
            $numHours = max(1, ($interval->days * 24) + $interval->h + ($interval->i > 0 ? 1 : 0));
            $cost = $numHours * $lockerInfo['hourly_rate'];
        } else {
            $numDays = max(1, $interval->days + ($interval->h > 0 || $interval->i > 0 ? 1 : 0));
            $cost = $numDays * $lockerInfo['daily_rate'];
        }

        // generate contract number and save everything
        $ctrNum = generateNumber('CTR', $conn, 'contracts', 'contract_number');
        $stmt = $conn->prepare("INSERT INTO contracts (contract_number, user_id, locker_id, start_datetime, end_datetime, rental_type, total_amount, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', ?)");
        $stmt->bind_param("siisssds", $ctrNum, $uid, $lid, $dt_start, $dt_end, $rental_type, $cost, $notes);

        if ($stmt->execute()) {
            $newContractId = $conn->insert_id;

            // mark the locker as occupied now
            $updLck = $conn->prepare("UPDATE lockers SET status='Occupied' WHERE locker_id=?");
            $updLck->bind_param("i", $lid);
            $updLck->execute();
            $updLck->close();

            // also log this booking for audit trail
            $who = $_SESSION['full_name'] ?? 'Admin';
            $note = "Booked via system";
            $logStmt = $conn->prepare("INSERT INTO bookings (contract_id, booked_by, remarks) VALUES (?, ?, ?)");
            $logStmt->bind_param("iss", $newContractId, $who, $note);
            $logStmt->execute();
            $logStmt->close();

            setFlashMessage('success', "Locker booked successfully! Contract: $ctrNum | Amount: " . formatCurrency($cost));
            redirect('../records/user_view.php?id=' . $uid);
        } else {
            $err_msg = "Error creating contract: " . $stmt->error;
        }
        $stmt->close();
    }
    }
    }

require_once '../includes/header.php';
$users = $conn->query("
    SELECT * FROM users
    WHERE status='Active'
    AND user_id NOT IN (
        SELECT DISTINCT user_id FROM contracts
        WHERE status IN ('Active','Extended') AND end_datetime < NOW()
    )
    AND user_id NOT IN (
        SELECT DISTINCT c.user_id FROM cancellations ca
        JOIN contracts c ON ca.contract_id=c.contract_id
        WHERE ca.penalty_amount > 0 AND ca.settled=0
    )
    ORDER BY last_name
");
$stations = $conn->query("SELECT DISTINCT s.* FROM stations s INNER JOIN lockers l ON s.station_id = l.station_id WHERE s.status='Active' AND l.status='Available' ORDER BY s.station_name");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-plus-circle" aria-hidden="true"></i> Book a Locker
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if ($err_msg): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $err_msg ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-info text-white">
        <i class="bi bi-calendar-plus" aria-hidden="true"></i> New Locker Booking
    </div>
    <div class="card-body">
        <form method="POST" aria-label="Book a locker">
            <?= csrfField() ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="user_id" class="form-label">Select User <span aria-label="required">*</span></label>
                    <select name="user_id" id="user_id" class="form-select" required>
                        <option value="">
                            -- Choose User --
                        </option>
                        <?php while ($u = $users->fetch_assoc()): ?>
                            <option value="<?= $u['user_id'] ?>">
                                <?= $u['last_name'] ?>, <?= $u['first_name'] ?> (<?= $u['commuter_number'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="stationSelect" class="form-label">Select Station <span aria-label="required">*</span></label>
                    <select name="station_id" class="form-select" id="stationSelect" required>
                        <option value="">
                            -- Choose Station --
                        </option>
                        <?php while ($s = $stations->fetch_assoc()): ?>
                            <option value="<?= $s['station_id'] ?>">
                                <?= $s['station_name'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="lockerSelect" class="form-label">Select Available Locker <span aria-label="required">*</span></label>
                    <select name="locker_id" class="form-select" id="lockerSelect" required>
                        <option value="">
                            -- Choose Station First --
                        </option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="rental_type" class="form-label">Rental Type <span aria-label="required">*</span></label>
                    <select name="rental_type" id="rental_type" class="form-select" required>
                        <option value="Hourly">
                            Hourly
                        </option>
                        <option value="Daily">
                            Daily
                        </option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="start_datetime" class="form-label">Start Date/Time <span aria-label="required">*</span></label>
                    <input type="datetime-local"
                           name="start_datetime"
                           id="start_datetime"
                           class="form-control"
                           min="<?= date('Y-m-d\TH:i') ?>"
                           required
                    >
                </div>
                <div class="col-md-6 mb-3" style="position: relative;">
                    <label for="end_datetime" class="form-label">Rental Duration <span aria-label="required">*</span></label>
                    <div class="dropdown" id="durationDropdown">
                        <button class="form-select text-start"
                                type="button"
                                id="durationBtn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="true"
                                aria-expanded="false">
                            -- Select Start Date/Time First --
                        </button>
                        <ul class="dropdown-menu w-100" id="durationMenu" style="max-height: 250px; overflow-y: auto;"></ul>
                    </div>
                    <input type="hidden" name="end_datetime" id="end_datetime" required>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label">Estimated Cost</label>
                    <div id="estimatedCost" class="form-control bg-light estimated-cost">-- select locker and duration --</div>
                </div>
                <div class="col-md-12 mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-info btn-lg text-white">
                <i class="bi bi-check-circle" aria-hidden="true"></i> Confirm Booking
            </button>
        </form>
    </div>
</div>

<script>
    function fmtPeso(n) { return '₱' + n.toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2}); }

    // --- Locker rate storage ---
    var lockerRates = {}; // { locker_id: { hourly_rate, daily_rate } }

    // --- Station → Locker dropdown ---
    document.getElementById('stationSelect').addEventListener('change', function() {
        const stationId = this.value;
        const lockerSelect = document.getElementById('lockerSelect');
        lockerSelect.innerHTML = '<option value="">Loading...</option>';
        lockerRates = {};
        if (stationId) {
            fetch('get_lockers.php?station_id=' + stationId)
                .then(r => r.json())
                .then(data => {
                    lockerSelect.innerHTML = '<option value="">-- Choose Locker --</option>';
                    data.forEach(l => {
                        lockerRates[l.locker_id] = { hourly: parseFloat(l.hourly_rate), daily: parseFloat(l.daily_rate) };
                        lockerSelect.innerHTML += `<option value="${l.locker_id}">${l.locker_code} - ${l.category_code} - ${l.size_name} (₱${l.hourly_rate}/hr | ₱${l.daily_rate}/day)</option>`;
                    });
                });
        }
        updateEstimatedCost();
    });

    document.getElementById('lockerSelect').addEventListener('change', updateEstimatedCost);

    // --- Duration dropdown logic ---
    function updateDurationOptions() {
        var rentalType = document.getElementById('rental_type').value;
        var startVal = document.getElementById('start_datetime').value;
        var endHidden = document.getElementById('end_datetime');
        var durationBtn = document.getElementById('durationBtn');
        var durationMenu = document.getElementById('durationMenu');
        durationMenu.innerHTML = '';
        endHidden.value = '';

        if (!startVal) {
            durationBtn.textContent = '-- Select Start Date/Time First --';
            updateEstimatedCost();
            return;
        }

        var startDate = new Date(startVal);
        if (isNaN(startDate.getTime())) {
            durationBtn.textContent = '-- Invalid Start Date --';
            updateEstimatedCost();
            return;
        }

        durationBtn.textContent = '-- Select Duration --';
        var max = rentalType === 'Hourly' ? 12 : 30;
        var unit = rentalType === 'Hourly' ? 3600000 : 86400000;
        var unitLabel = rentalType === 'Hourly' ? 'hour' : 'day';

        for (var i = 1; i <= max; i++) {
            var endDate = new Date(startDate.getTime() + i * unit);
            var label = i + ' ' + unitLabel + (i > 1 ? 's' : '') + ' — ' + formatDT(endDate);
            var val = toLocalISOString(endDate);
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.className = 'dropdown-item';
            a.href = '#';
            a.textContent = label;
            a.setAttribute('data-value', val);
            a.setAttribute('data-units', i);
            a.addEventListener('click', function(e) {
                e.preventDefault();
                endHidden.value = this.getAttribute('data-value');
                durationBtn.textContent = this.textContent;
                durationBtn.setAttribute('data-units', this.getAttribute('data-units'));
                updateEstimatedCost();
            });
            li.appendChild(a);
            durationMenu.appendChild(li);
        }
        updateEstimatedCost();
    }

    // --- Estimated cost calculation ---
    function updateEstimatedCost() {
        var costDiv = document.getElementById('estimatedCost');
        var lockerId = document.getElementById('lockerSelect').value;
        var rentalType = document.getElementById('rental_type').value;
        var durationBtn = document.getElementById('durationBtn');
        var unitsAttr = durationBtn.getAttribute('data-units');

        if (!lockerId || !lockerRates[lockerId] || !unitsAttr) {
            costDiv.textContent = '-- select locker and duration --';
            costDiv.classList.remove('has-value');
            return;
        }

        var units = parseInt(unitsAttr);
        var rates = lockerRates[lockerId];
        var cost, breakdown;

        if (rentalType === 'Hourly') {
            cost = units * rates.hourly;
            breakdown = units + ' hour' + (units > 1 ? 's' : '') + ' × ' + fmtPeso(rates.hourly) + '/hr';
        } else {
            cost = units * rates.daily;
            breakdown = units + ' day' + (units > 1 ? 's' : '') + ' × ' + fmtPeso(rates.daily) + '/day';
        }

        costDiv.textContent = fmtPeso(cost) + '  (' + breakdown + ')';
        costDiv.classList.add('has-value');
    }

    function formatDT(d) {
        var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        var h = d.getHours(), m = d.getMinutes();
        var ampm = h >= 12 ? 'PM' : 'AM';
        var h12 = h % 12 || 12;
        var mm = m < 10 ? '0' + m : m;
        return months[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear() + ' ' + h12 + ':' + mm + ' ' + ampm;
    }

    function toLocalISOString(d) {
        var y = d.getFullYear();
        var mo = ('0' + (d.getMonth() + 1)).slice(-2);
        var da = ('0' + d.getDate()).slice(-2);
        var hh = ('0' + d.getHours()).slice(-2);
        var mi = ('0' + d.getMinutes()).slice(-2);
        return y + '-' + mo + '-' + da + 'T' + hh + ':' + mi;
    }

    function setStartDateMin() {
        var startInput = document.getElementById('start_datetime');
        var now = new Date();
        now.setSeconds(0, 0);
        startInput.min = toLocalISOString(now);

        if (startInput.value && new Date(startInput.value) < now) {
            startInput.value = '';
            document.getElementById('durationBtn').textContent = '-- Select Start Date/Time First --';
            document.getElementById('durationBtn').removeAttribute('data-units');
            document.getElementById('end_datetime').value = '';
            updateEstimatedCost();
        }
    }

    document.getElementById('rental_type').addEventListener('change', function() {
        document.getElementById('durationBtn').textContent = '-- Select Duration --';
        document.getElementById('durationBtn').removeAttribute('data-units');
        document.getElementById('end_datetime').value = '';
        updateDurationOptions();
    });
    document.getElementById('start_datetime').addEventListener('change', function() {
        document.getElementById('durationBtn').textContent = '-- Select Duration --';
        document.getElementById('durationBtn').removeAttribute('data-units');
        document.getElementById('end_datetime').value = '';
        updateDurationOptions();
    });

    document.querySelector('form').addEventListener('submit', function(e) {
        var startVal = document.getElementById('start_datetime').value;
        if (startVal) {
            var startDate = new Date(startVal);
            var now = new Date();
            now.setSeconds(0, 0);
            if (startDate < now) {
                e.preventDefault();
                alert('Start date/time cannot be in the past.');
                return false;
            }
        }
    });

    document.addEventListener('DOMContentLoaded', setStartDateMin);
</script>

<?php require_once '../includes/footer.php'; ?>
