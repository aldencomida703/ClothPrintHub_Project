<?php
require_once __DIR__ . '/conn.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}

$ownerSession = $_SESSION['user']['details']['owner'] ?? null;
$ownerId      = intval($ownerSession['owner_id'] ?? 0);
$selectedCustId = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : 0;

// Get this owner's store
$storeStmt = $conn->prepare("SELECT store_id, store_name FROM tb_store WHERE owner_id = ? LIMIT 1");
$storeStmt->execute([$ownerId]);
$storeRow = $storeStmt->fetch();
$storeId   = intval($storeRow['store_id'] ?? 0);
$storeName = $storeRow['store_name'] ?? 'Your Store';

// Customers who have placed an order with this store
$custStmt = $conn->prepare("
    SELECT c.customer_id,
           CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
           c.email,
           (SELECT COUNT(*) FROM tb_order WHERE customer_id = c.customer_id AND store_id = ?) AS user_orders
    FROM tb_customer c
    WHERE c.customer_id IN (
        SELECT customer_id FROM tb_order WHERE store_id = ?
    )
    ORDER BY user_orders DESC, customer_name ASC
");
$custStmt->execute([$storeId, $storeId]);
$customerList = $custStmt->fetchAll();

// Auto-select first customer if none chosen in URL
if (!$selectedCustId && !empty($customerList)) {
    $selectedCustId = intval($customerList[0]['customer_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Messages - ClothPrintHub</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
    <style>
        .msg-layout { display: flex; height: calc(100vh - 120px); gap: 0; }
        .msg-sidebar { width: 260px; min-width: 200px; border-right: 1px solid #dee2e6; overflow-y: auto; background: #f8f9fa; }
        .msg-main { flex: 1; display: flex; flex-direction: column; background: #fff; border-radius: 0 12px 12px 0; }
        .chat-box { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 12px; }
        .bubble { max-width: 72%; padding: 10px 15px; border-radius: 14px; }
        .bubble-me { background: #198754; color: #fff; align-self: flex-end; border-bottom-right-radius: 3px; }
        .bubble-them { background: #f1f5f9; color: #1e293b; align-self: flex-start; border-bottom-left-radius: 3px; }
        .cust-item { cursor: pointer; padding: 12px 15px; border-bottom: 1px solid #e9ecef; }
        .cust-item:hover, .cust-item.active { background: #e8f7ee; }
        .order-card { font-size: 0.82rem; border-radius: 8px; padding: 8px 10px; background: #fff; border: 1px solid #dee2e6; margin-bottom: 8px; }
        .design-thumb { width: 100%; border-radius: 6px; border: 1px solid #dee2e6; cursor: pointer; object-fit: contain; max-height: 120px; background: #f8f9fa; display: block; margin-top: 6px; }
        .design-thumb:hover { border-color: #198754; opacity: 0.9; }
        .orders-panel { width: 240px; min-width: 190px; border-right: 1px solid #dee2e6; overflow-y: auto; padding: 12px; background: #fafafa; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="name-header">
    <div>
        <h2><i class="bi bi-chat-dots-fill text-success me-2"></i>Customer Messages</h2>
        <p class="text-muted mb-0">Reply to customers about their orders &amp; designs — <?= htmlspecialchars($storeName) ?></p>
    </div>
</div>

<div class="msg-layout border rounded shadow-sm" style="margin-bottom:20px;">

    <!-- Customer list sidebar -->
    <div class="msg-sidebar">
        <div class="p-3 border-bottom fw-bold text-muted small" style="background:#e9ecef;">CUSTOMERS</div>
        <?php if (empty($customerList)): ?>
            <div class="p-3 text-muted small">No customer conversations yet.</div>
        <?php else: ?>
            <?php foreach ($customerList as $cu): ?>
                <div class="cust-item <?= ($selectedCustId == $cu['customer_id']) ? 'active' : '' ?>"
                     onclick="window.location.href='message.php?customer_id=<?= $cu['customer_id'] ?>'">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="fw-semibold text-truncate" style="max-width: 170px;">
                            <i class="bi bi-person-circle me-1 text-success"></i><?= htmlspecialchars($cu['customer_name']) ?>
                        </div>
                        <?php if ($cu['user_orders'] > 0): ?>
                            <span class="badge bg-success-subtle text-success border" style="font-size: 0.7rem;"><?= $cu['user_orders'] ?> orders</span>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted"><?= htmlspecialchars($cu['email']) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Chat main -->
    <div class="msg-main">
        <?php if (!$selectedCustId): ?>
            <div class="d-flex flex-column justify-content-center align-items-center h-100 text-muted">
                <i class="bi bi-chat-left-dots display-3 mb-3 text-secondary-subtle"></i>
                <p>Select a customer from the left to view the conversation.</p>
            </div>
        <?php else: ?>
            <?php
                $selCust = null;
                foreach ($customerList as $cu) {
                    if ($cu['customer_id'] == $selectedCustId) { $selCust = $cu; break; }
                }
            ?>
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-person-fill text-success me-1"></i><?= htmlspecialchars($selCust['customer_name'] ?? 'Customer') ?></h5>
                    <small class="text-muted"><?= htmlspecialchars($selCust['email'] ?? '') ?></small>
                </div>
                <span class="badge bg-success px-3 py-2"><i class="bi bi-person-badge me-1"></i>Store Merchant</span>
            </div>

            <div class="d-flex flex-row h-100" style="overflow:hidden;">

                <!-- Order context panel with design viewer -->
                <div class="orders-panel">
                    <div class="fw-bold small text-muted mb-2">CUSTOMER ORDERS &amp; DESIGNS</div>
                    <div id="orders-loading"><div class="spinner-border spinner-border-sm me-1"></div> Loading…</div>
                    <div id="order-list-container"></div>
                </div>

                <!-- Chat column -->
                <div class="d-flex flex-column" style="flex:1;overflow:hidden;">
                    <div class="chat-box" id="chat_box">
                        <div class="text-center text-muted py-5" id="chat_loading">
                            <div class="spinner-border spinner-border-sm me-2"></div> Loading messages…
                        </div>
                    </div>

                    <div class="p-3 border-top bg-white">
                        <div class="d-flex gap-2 align-items-end">
                            <textarea id="input_msg" class="form-control" rows="1"
                                      placeholder="Reply to customer here…"
                                      style="resize:none;"
                                      onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMessage();}"></textarea>
                            <button type="button" id="btn_send_msg" class="btn btn-success px-4 fw-semibold" onclick="sendMessage()">
                                <i class="bi bi-send-fill me-1"></i>Send
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Design Upload Modal (owner uploads design proof for customer) -->
<div class="modal fade" id="designUploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Upload / Update Design for Order #<span id="du_order_id_lbl"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="frm_design_upload" enctype="multipart/form-data" onsubmit="event.preventDefault(); submitDesignUpload();">
                <div class="modal-body">
                    <input type="hidden" id="du_order_id" name="order_id">
                    <label class="form-label fw-semibold">Design File (JPG, PNG, PDF, AI, PSD)</label>
                    <input type="file" name="design_file" id="du_file" class="form-control"
                           accept="image/*,application/pdf,.ai,.psd" required>
                    <small class="text-muted d-block mt-1">Max recommended: 10MB. The customer will be able to view this design.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-cloud-upload me-1"></i>Upload Design</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Design Viewer Modal -->
<div class="modal fade" id="designViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-image me-2 text-success"></i>Design File — Order #<span id="dv_order_id_lbl"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="dv_img" src="" alt="Design" class="img-fluid rounded" style="max-height:70vh; display:none;">
                <div id="dv_pdf_msg" class="p-4" style="display:none;">
                    <i class="bi bi-file-earmark-pdf display-3 text-danger mb-3 d-block"></i>
                    <p class="mb-2">This design is a PDF or non-image file.</p>
                    <a id="dv_pdf_link" href="#" target="_blank" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open / Download File
                    </a>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small id="dv_status_badge" class="text-muted"></small>
                <div>
                    <a id="dv_download_link" href="#" download class="btn btn-outline-secondary btn-sm me-2">
                        <i class="bi bi-download me-1"></i>Download
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../js/jquery.js"></script>
<script src="../js/bootstrap.bundle.min.js"></script>
<script>
    const STORE_ID    = <?= intval($storeId) ?>;
    const CUSTOMER_ID = <?= intval($selectedCustId) ?>;
    const BASE_URL    = '../';   // relative from /owner/ up to project root

    // Owner can update design at any stage EXCEPT when already Approved
    function canUpdateDesign(approvalStatus){
        return approvalStatus !== 'Approved';
    }

    function loadMessages(){
        if(!STORE_ID || !CUSTOMER_ID) return;
        $.ajax({
            url: 'php/message/get_messages.php',
            type: 'GET',
            data: { store_id: STORE_ID, customer_id: CUSTOMER_ID },
            dataType: 'json',
            success: function(res){
                if(res.status !== 'success') return;
                let html = '';
                if(res.data.length === 0){
                    html = '<div class="text-center text-muted py-5"><i class="bi bi-chat-left-dots display-4 d-block mb-2 text-secondary-subtle"></i>No messages yet with this customer. Reach out to them!</div>';
                } else {
                    res.data.forEach(function(m){
                        let isMe = (m.sender_type === 'owner');
                        let cls  = isMe ? 'bubble-me' : 'bubble-them';
                        let lbl  = isMe ? 'You (Store)' : (m.customer_name || 'Customer');
                        let textHtml = m.message_content ? `<div>${escapeHtml(m.message_content)}</div>` : '';
                        html += `
                            <div class="bubble ${cls}">
                                <div class="small fw-bold mb-1 opacity-75">${escapeHtml(lbl)}</div>
                                ${textHtml}
                                <div class="text-end small opacity-50 mt-1" style="font-size:.72rem;">${m.sent_at}</div>
                            </div>`;
                    });
                }
                let box = document.getElementById('chat_box');
                if(!box) return;
                let atBottom = (box.scrollHeight - box.scrollTop - box.clientHeight < 80);
                box.innerHTML = html;
                if(atBottom) box.scrollTop = box.scrollHeight;
            }
        });
    }

    function loadOrders(){
        if(!STORE_ID || !CUSTOMER_ID) return;
        $.ajax({
            url: 'php/message/get_orders.php',
            type: 'GET',
            data: { store_id: STORE_ID, customer_id: CUSTOMER_ID },
            dataType: 'json',
            success: function(res){
                $('#orders-loading').hide();
                let container = $('#order-list-container');
                if(!res.orders || res.orders.length === 0){
                    container.html('<div class="text-muted small">No orders found for this customer.</div>');
                    return;
                }
                let html = '';
                res.orders.forEach(function(ord){
                    let designSection = '';
                    let canUpdate = canUpdateDesign(ord.approval_status || '');
                    let approvedNote = (ord.approval_status === 'Approved') ?
                        `<div class="mt-1 small text-success"><i class="bi bi-patch-check-fill me-1"></i>Design Approved</div>` : '';

                    if(ord.design_file){
                        let isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(ord.design_file);
                        let updateBtn = canUpdate ?
                            `<button class="btn btn-outline-warning btn-sm w-100 mt-1" style="font-size:0.72rem;"
                                     onclick="showDesignUpload(${ord.order_id})">
                                 <i class="bi bi-arrow-repeat me-1"></i>Update Design Proof
                             </button>` : '';

                        if(isImage){
                            designSection = `
                                <div class="mt-1 small text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Design on file</div>
                                ${approvedNote}
                                <img src="${BASE_URL}${escapeHtml(ord.design_file)}"
                                     class="design-thumb"
                                     title="Click to view full design"
                                     onclick="viewDesign(${ord.order_id}, '${escapeHtml(ord.design_file)}', '${escapeHtml(ord.approval_status || '')}')"
                                     onerror="this.style.display='none'">
                                ${updateBtn}`;
                        } else {
                            designSection = `
                                <div class="mt-1 small text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Design on file</div>
                                ${approvedNote}
                                <button class="btn btn-outline-secondary btn-sm w-100 mt-1" style="font-size:0.72rem;"
                                        onclick="viewDesign(${ord.order_id}, '${escapeHtml(ord.design_file)}', '${escapeHtml(ord.approval_status || '')}')">
                                    <i class="bi bi-file-earmark me-1"></i>View Design File
                                </button>
                                ${updateBtn}`;
                        }
                    } else {
                        designSection = `
                            <div class="mt-1">
                                <button class="btn btn-outline-warning btn-sm w-100" style="font-size:0.72rem;"
                                        onclick="showDesignUpload(${ord.order_id})">
                                    <i class="bi bi-upload me-1"></i>Upload Design Proof
                                </button>
                            </div>`;
                    }

                    let statusColor = {
                        'Pending': 'secondary',
                        'Processing': 'primary',
                        'Completed': 'success',
                        'Cancelled': 'danger',
                        'Artwork Approved': 'success',
                        'In Production': 'warning'
                    }[ord.order_status] || 'secondary';

                    html += `
                        <div class="order-card">
                            <div class="fw-semibold">#${ord.order_id}</div>
                            <div class="text-muted" style="font-size:0.78rem;">${escapeHtml(ord.products || 'Apparel')}</div>
                            <div class="text-muted" style="font-size:0.78rem;">${escapeHtml(ord.order_date || '')}</div>
                            <span class="badge bg-${statusColor}-subtle text-${statusColor} border" style="font-size:0.72rem;">${escapeHtml(ord.order_status)}</span>
                            ${designSection}
                        </div>`;
                });
                container.html(html);
            },
            error: function(){
                $('#orders-loading').text('Could not load orders.');
            }
        });
    }

    function sendMessage(){
        if(!STORE_ID || !CUSTOMER_ID){
            alert('Please select a customer from the left.');
            return;
        }
        let text = $('#input_msg').val().trim();
        if(!text) return;

        $('#btn_send_msg').prop('disabled', true);

        $.ajax({
            url: 'php/message/send_message.php',
            type: 'POST',
            data: { store_id: STORE_ID, customer_id: CUSTOMER_ID, message_content: text },
            dataType: 'json',
            success: function(res){
                $('#btn_send_msg').prop('disabled', false);
                if(res.status === 'success'){
                    $('#input_msg').val('').focus();
                    loadMessages();
                    setTimeout(function(){ let b=document.getElementById('chat_box'); if(b) b.scrollTop=b.scrollHeight; }, 200);
                } else {
                    alert(res.message);
                }
            },
            error: function(xhr, status, error){
                $('#btn_send_msg').prop('disabled', false);
                alert('Error sending message: ' + (error || 'Network error'));
            }
        });
    }

    function showDesignUpload(orderId){
        $('#du_order_id').val(orderId);
        $('#du_order_id_lbl').text(orderId);
        document.getElementById('du_file').value = '';
        new bootstrap.Modal(document.getElementById('designUploadModal')).show();
    }

    function viewDesign(orderId, filePath, approvalStatus){
        $('#dv_order_id_lbl').text(orderId);
        let isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(filePath);
        let fullUrl = BASE_URL + filePath;
        $('#dv_download_link').attr('href', fullUrl);
        $('#dv_status_badge').html(approvalStatus ?
            `<span class="badge bg-secondary-subtle text-dark border">${escapeHtml(approvalStatus)}</span>` : '');
        if(isImage){
            $('#dv_img').attr('src', fullUrl).show();
            $('#dv_pdf_msg').hide();
        } else {
            $('#dv_img').hide();
            $('#dv_pdf_link').attr('href', fullUrl);
            $('#dv_pdf_msg').show();
        }
        new bootstrap.Modal(document.getElementById('designViewModal')).show();
    }

    function submitDesignUpload(){
        let btn = $('#frm_design_upload button[type=submit]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Uploading…');
        let fd = new FormData(document.getElementById('frm_design_upload'));
        $.ajax({
            url: 'php/design/upload_design.php',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(res){
                btn.prop('disabled', false).html('<i class="bi bi-cloud-upload me-1"></i>Upload Design');
                if(res.status === 'success'){
                    bootstrap.Modal.getInstance(document.getElementById('designUploadModal')).hide();
                    loadOrders();   // refresh order panel
                } else {
                    alert(res.message);
                }
            },
            error: function(){
                btn.prop('disabled', false).html('<i class="bi bi-cloud-upload me-1"></i>Upload Design');
                alert('Upload failed. Please try again.');
            }
        });
    }

    function escapeHtml(s){
        if(!s) return '';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    $(document).ready(function(){
        if(STORE_ID && CUSTOMER_ID){
            loadMessages();
            loadOrders();
            setInterval(function(){
                loadMessages();
                loadOrders();
            }, 5000);
        }
    });
</script>
</body>
</html>
