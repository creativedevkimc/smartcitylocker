<?php
/**
 * File:        cancel_booking.php
 * Description: Cancel Booking transaction — calculates cancellation penalty,
 *              cancels contract, frees locker, logs cancellation, and may
 *              suspend user until penalty is settled.
 * Author:      Castillo — Group 13, IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Cancel Booking';
require_once '../config/database.php';
require_once '../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

$cancelErr = '';
$REFUND_RATE = 0.80; // we refund 80%, keep 20% as cancellation fee

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $cancelErr = 'Invalid form submission. Please reload and try again.';
    } else {
        $cid = intval($_POST['contract_id']);
        $cancelReason = sanitize($conn, $_POST['reason']);

        $ctrQ = $conn->prepare("SELECT * FROM contracts WHERE contract_id=? AND status IN ('Active','Extended')");
        $ctrQ->bind_param("i", $cid);
        $ctrQ->execute();
        $ctr = $ctrQ->get_result()->fetch_assoc();

        if (!$ctr) {
            $cancelErr = 'Contract not found or already closed.';
        }

    // Block cancellation of overdue contracts — must go through Checkout/Return
    if (empty($cancelErr)) {
        $endDT = new DateTime($ctr['end_datetime']);
        $nowDT = new DateTime();
        if ($nowDT > $endDT) {
            $cancelErr = 'This contract is overdue. You cannot cancel an overdue contract. Use <a href="' . BASE_URL . '/transactions/return_locker.php?contract_id=' . $cid . '">Checkout / Return</a> to settle the late fee first.';
        }
    }

    if (empty($cancelErr)) {
        // 80% goes back to the customer
        $refundAmt = $ctr['total_amount'] * $REFUND_RATE;

        // cancel the contract and release the locker
        $updCtr = $conn->prepare("UPDATE contracts SET status='Cancelled' WHERE contract_id=?");
        $updCtr->bind_param("i", $cid);
        $updCtr->execute();
        $updCtr->close();

        // only set locker to Available if it's not currently Out of Service (maintenance)
        $lockerQ = $conn->prepare("SELECT status FROM lockers WHERE locker_id=?");
        $lockerQ->bind_param("i", $ctr['locker_id']);
        $lockerQ->execute();
        $lockerStatus = $lockerQ->get_result()->fetch_assoc();
        if ($lockerStatus && $lockerStatus['status'] !== 'Out of Service') {
            $updLck = $conn->prepare("UPDATE lockers SET status='Available' WHERE locker_id=?");
            $updLck->bind_param("i", $ctr['locker_id']);
            $updLck->execute();
            $updLck->close();
        }

        // record the cancellation
        $q = $conn->prepare("INSERT INTO cancellations (contract_id, reason, refund_amount) VALUES (?, ?, ?)");
        $q->bind_param("isd", $cid, $cancelReason, $refundAmt);
        $q->execute();
        $q->close();

        setFlashMessage('success', "Cancelled. Refund: " . formatCurrency($refundAmt) . " (80% of " . formatCurrency($ctr['total_amount']) . ")");
        redirect('../records/contract_view.php?id=' . $cid);
    }
    }
}

require_once '../includes/header.php';

$preselect = intval($_GET['contract_id'] ?? 0);

$cancelList = $conn->query("
    SELECT c.*, CONCAT(u.first_name,' ',u.last_name) as user_name,
    l.locker_code, lc.category_code, s.station_name
    FROM contracts c
    JOIN users u ON c.user_id=u.user_id
    JOIN lockers l ON c.locker_id=l.locker_id
    JOIN stations s ON l.station_id=s.station_id
    JOIN locker_categories lc ON l.category_id=lc.category_id
    WHERE c.status IN ('Active','Extended') AND c.end_datetime >= NOW()
    ORDER BY c.contract_number");
?>

<div class="page-header">
    <h3>
        <i class="bi bi-x-circle" aria-hidden="true"></i> Cancel Booking
    </h3>
    <a href="javascript:history.back()" class="btn btn-secondary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Back
    </a>
</div>

<?php if ($cancelErr): ?>
    <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $cancelErr ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-danger text-white">
        <i class="bi bi-x-octagon" aria-hidden="true"></i> Cancel a Booking
    </div>
    <div class="card-body">
        <form method="POST" action="" id="cancelForm" aria-label="Cancel booking">
            <?= csrfField() ?>
            <div class="alert alert-info mb-3" role="status">
                <i class="bi bi-info-circle" aria-hidden="true"></i> The customer will receive an 80% refund. 20% is retained as cancellation fee.
            </div>
            <div class="mb-3">
                <label for="contract_id" class="form-label"><strong>Select the booking to cancel</strong></label>
                <select name="contract_id" id="contract_id" class="form-select" required>
                    <option value="">
                        ---
                    </option>
                    <?php while ($c = $cancelList->fetch_assoc()) { ?>
                        <option value="<?= $c['contract_id'] ?>"
                                <?= $preselect == $c['contract_id'] ? 'selected' : '' ?>>
                            <?= $c['contract_number'] ?> | <?= $c['user_name'] ?> | <?= $c['locker_code'] ?> [<?= $c['category_code'] ?>] (<?= $c['station_name'] ?>) | <?= formatCurrency($c['total_amount']) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="reason" class="form-label"><strong>Reason</strong> <span aria-label="required">*</span></label>
                <textarea name="reason" id="reason" class="form-control" rows="3" required placeholder="Why is this being cancelled?"></textarea>
            </div>
            <button type="button" class="btn btn-danger btn-lg" id="cancelBtn">
                <i class="bi bi-x-circle" aria-hidden="true"></i> Cancel Booking
            </button>
        </form>

        <!-- Cancel Confirmation Modal -->
        <div class="modal fade" id="cancelConfirmModal" tabindex="-1" aria-labelledby="cancelConfirmLabel" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="cancelConfirmLabel">
                    <i class="bi bi-exclamation-triangle"></i> Confirm Cancellation
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <p class="mb-0">Are you sure you want to cancel this booking? The customer will receive an 80% refund.</p>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No, Go Back</button>
                <button type="button" class="btn btn-danger" id="cancelConfirmBtn">
                    <i class="bi bi-x-circle"></i> Yes, Cancel Booking
                </button>
              </div>
            </div>
          </div>
        </div>

        <script>
            document.getElementById('cancelBtn').addEventListener('click', function(){
                var form = document.getElementById('cancelForm');
                if(!form.checkValidity()){ form.reportValidity(); return; }
                var modal = new bootstrap.Modal(document.getElementById('cancelConfirmModal'));
                modal.show();
            });
            document.getElementById('cancelConfirmBtn').addEventListener('click', function(){
                document.getElementById('cancelForm').submit();
            });
        </script>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
