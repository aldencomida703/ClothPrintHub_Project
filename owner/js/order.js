let currentOrdersList = [];
let currentViewingOrder = null;

function resolveImagePath(path) {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    if (path.startsWith('../')) return path;
    return '../' + path.replace(/^\/+/, '');
}

function escapeHtml(s) {
    if (!s) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function get_orders() {
    $.ajax({
        url: 'php/order/get_orders.php',
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                currentOrdersList = res.data;
                let html = '';
                if (res.data.length === 0) {
                    html = '<tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-cart-x display-5 text-secondary d-block mb-3"></i>No customer apparel orders received yet.</td></tr>';
                } else {
                    res.data.forEach(function(o) {
                        let st = o.order_status || 'Pending';
                        let badgeClass = 'bg-secondary';
                        if (st.indexOf('Pending') !== -1) badgeClass = 'bg-warning text-dark';
                        else if (st.indexOf('Approved') !== -1) badgeClass = 'bg-info text-dark';
                        else if (st.indexOf('Production') !== -1 || st.indexOf('Printing') !== -1) badgeClass = 'bg-primary';
                        else if (st.indexOf('Completed') !== -1 || st.indexOf('Delivered') !== -1) badgeClass = 'bg-success';
                        else if (st.indexOf('Cancelled') !== -1 || st.indexOf('Rejected') !== -1) badgeClass = 'bg-danger';

                        let total = o.total_estimated_cost ? '₱' + parseFloat(o.total_estimated_cost).toFixed(2) : 'N/A';

                        // Uploaded artwork cell
                        let artworkHtml = '';
                        if (o.design_file) {
                            let imgUrl = resolveImagePath(o.design_file);
                            let fileName = o.design_file.split('/').pop();

                            artworkHtml = `
                                <div class="d-flex align-items-center gap-2">
                                    <img src="${imgUrl}" alt="Design Thumbnail" class="order-design-thumb" onclick="view_order_design(${o.order_id})" title="Click to view full design">
                                    <div>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.74rem;" onclick="view_order_design(${o.order_id})">
                                            <i class="bi bi-eye me-1"></i> View Design
                                        </button>
                                        <div class="small text-muted text-truncate mt-1" style="max-width: 120px;" title="${fileName}">${fileName}</div>
                                    </div>
                                </div>
                            `;
                        } else {
                            artworkHtml = '<span class="badge bg-light text-muted border">No design uploaded</span>';
                        }

                        let estDateBadge = '';
                        if (o.formatted_estimated_date) {
                            estDateBadge = `<div class="small text-muted mt-1"><i class="bi bi-calendar-event me-1"></i>Est: ${escapeHtml(o.formatted_estimated_date)}</div>`;
                        }

                        html += `
                            <tr>
                                <td class="text-nowrap"><strong class="text-dark">#${o.order_id}</strong></td>
                                <td style="min-width: 170px;">
                                    <div class="fw-semibold text-dark">${escapeHtml(o.customer_fname || '')} ${escapeHtml(o.customer_lname || 'Customer')}</div>
                                    <small class="text-muted"><i class="bi bi-envelope me-1"></i>${escapeHtml(o.customer_email || '')}</small>
                                </td>
                                <td style="min-width: 200px;">
                                    <div class="fw-semibold text-dark">${escapeHtml(o.product_name || 'Custom Garment')}</div>
                                    <small class="text-muted"><i class="bi bi-palette text-primary me-1"></i>${escapeHtml(o.printing_method || 'Direct-to-Film (DTF)')}</small>
                                </td>
                                <td style="min-width: 160px;">${artworkHtml}</td>
                                <td class="text-nowrap"><strong class="text-success">${total}</strong></td>
                                <td style="min-width: 160px;">
                                    <span class="badge ${badgeClass} mb-1">${escapeHtml(st)}</span>
                                    <div class="small text-muted text-truncate" style="max-width: 150px;" title="${escapeHtml(o.current_tracking || st)}">
                                        <i class="bi bi-clock-history"></i> ${escapeHtml(o.current_tracking || st)}
                                    </div>
                                    ${estDateBadge}
                                </td>
                                <td class="text-nowrap"><small class="text-muted">${o.order_date ? o.order_date.substring(0, 10) : ''}</small></td>
                                <td class="text-end text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" title="View Summary" onclick="view_order_details(${o.order_id})">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-secondary" title="Update Milestone" onclick="open_status_modal(${o.order_id}, '${escapeHtml(st)}', '${o.estimated_date || ''}')">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                        <a href="message.php?order_id=${o.order_id}" class="btn btn-outline-primary" title="Message Customer">
                                            <i class="bi bi-chat-dots"></i>
                                        </a>
                                        <button class="btn btn-outline-danger" title="Delete" onclick="confirm_delete_order(${o.order_id})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                }
                $("#tb_orders").html(html);
            }
        }
    });
}

// =========================================================================
// VIEW UPLOADED DESIGN MODAL
// =========================================================================

function view_order_design(order_id) {
    $.ajax({
        url: 'php/order/get_single_order.php',
        type: 'GET',
        data: { id: order_id },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                let o = res.data.order;
                let ds = res.data.design;

                $("#design_modal_title").text(`Customer Uploaded Artwork - Order #${o.order_id}`);
                $("#design_modal_subtitle").text(`${o.product_name} (${o.garment_type}) • ${o.customer_fname} ${o.customer_lname}`);

                if (ds && ds.file_path) {
                    let fullUrl = resolveImagePath(ds.file_path);
                    let fileName = ds.file_path.split('/').pop();

                    $("#design_full_image").attr('src', fullUrl).show();
                    $("#no_design_message").hide();
                    $("#design_file_name").text(fileName);
                    $("#design_file_meta").text(`Uploaded graphic for custom print order #${o.order_id}`);
                    $("#btn_download_full_design").attr('href', fullUrl).attr('download', fileName).show();
                } else {
                    $("#design_full_image").hide();
                    $("#no_design_message").show();
                    $("#design_file_name").text('No design file attached');
                    $("#design_file_meta").text('Customer ordered without an artwork file');
                    $("#btn_download_full_design").hide();
                }

                $("#viewDesignModal").modal('show');
            } else {
                alert(res.message);
            }
        },
        error: function() {
            alert('Error loading design artwork.');
        }
    });
}

// =========================================================================
// ORDER SUMMARY & STATUS MODALS
// =========================================================================

function view_order_details(order_id) {
    $.ajax({
        url: 'php/order/get_single_order.php',
        type: 'GET',
        data: { id: order_id },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                let o = res.data.order;
                let items = res.data.items || [];
                let trk = res.data.tracking || [];
                let ds = res.data.design;

                let designHtml = '<span class="text-muted">No artwork attached</span>';
                if (ds && ds.file_path) {
                    let fullUrl = resolveImagePath(ds.file_path);
                    let fileName = ds.file_path.split('/').pop();
                    designHtml = `
                        <div class="d-flex align-items-center gap-3">
                            <img src="${fullUrl}" alt="Design Preview" class="rounded border p-1" style="width: 75px; height: 75px; object-fit: contain; background: #fff; cursor: pointer;" onclick="view_order_design(${o.order_id})" title="Click to view full design">
                            <div>
                                <strong class="d-block text-dark small text-truncate" style="max-width: 200px;">${escapeHtml(fileName)}</strong>
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 mt-1 me-1" onclick="view_order_design(${o.order_id})">
                                    <i class="bi bi-eye me-1"></i> View Full Design
                                </button>
                                <a href="${fullUrl}" target="_blank" download class="btn btn-xs btn-primary py-0 px-2 mt-1">
                                    <i class="bi bi-download me-1"></i> Download
                                </a>
                            </div>
                        </div>
                    `;
                }

                // Build itemized table of all ordered items for this order number
                let itemsTableRows = '';
                if (items.length > 0) {
                    items.forEach(function(it){
                        let base = parseFloat(it.base_price || 0);
                        let q = parseInt(it.quantity || 0);
                        let sub = base * q;
                        itemsTableRows += `
                            <tr>
                                <td>${escapeHtml(it.product_name)} (${escapeHtml(it.garment_type)})</td>
                                <td>${escapeHtml(it.printing_method || 'Direct-to-Film (DTF)')}</td>
                                <td class="text-center"><span class="badge bg-secondary-subtle text-dark border">${escapeHtml(it.size)}</span></td>
                                <td class="text-center fw-bold">${q}</td>
                                <td class="text-end">₱${base.toFixed(2)}</td>
                                <td class="text-end text-success fw-bold">₱${sub.toFixed(2)}</td>
                            </tr>
                        `;
                    });
                } else {
                    itemsTableRows = `
                        <tr>
                            <td>${escapeHtml(o.product_name)} (${escapeHtml(o.garment_type)})</td>
                            <td>${escapeHtml(o.printing_method || 'N/A')}</td>
                            <td class="text-center">${escapeHtml(o.size || 'M')}</td>
                            <td class="text-center fw-bold">${o.quantity || 1}</td>
                            <td class="text-end">₱${parseFloat(o.base_price || 0).toFixed(2)}</td>
                            <td class="text-end text-success fw-bold">₱${parseFloat(o.total_estimated_cost || 0).toFixed(2)}</td>
                        </tr>
                    `;
                }

                // Milestone history with update timestamps
                let trkRowsHtml = '';
                if (trk.length > 0) {
                    trkRowsHtml = trk.map(t => {
                        let dateStr = t.formatted_date || (t.updated_at ? t.updated_at : 'Recent');
                        return `
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <span class="badge bg-success-subtle text-success border me-2"><i class="bi bi-check2-circle"></i> Milestone</span>
                                    <strong class="text-dark">${escapeHtml(t.status)}</strong>
                                </div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>${escapeHtml(dateStr)}</small>
                            </li>
                        `;
                    }).join('');
                } else {
                    trkRowsHtml = '<li class="list-group-item text-muted py-2">No milestone history logged yet.</li>';
                }

                let suspendedNotice = (o.store_status === 'Suspended' || o.order_status === 'Suspended') ? `
                    <div class="alert alert-danger py-2 mb-3 small d-flex align-items-center">
                        <i class="bi bi-exclamation-octagon-fill fs-5 me-2"></i>
                        <div>
                            <strong>Shop Suspended:</strong> This print shop is currently suspended. Active orders are paused.
                        </div>
                    </div>
                ` : '';

                let estDateNotice = o.formatted_estimated_date ? `
                    <div class="alert alert-warning py-2 mb-3 small d-flex align-items-center">
                        <i class="bi bi-calendar-event text-warning fs-5 me-2"></i>
                        <div>
                            <strong>Estimated Completion Date:</strong> ${escapeHtml(o.formatted_estimated_date)}
                        </div>
                    </div>
                ` : '';

                let html = `
                    <div class="row g-3">
                        ${suspendedNotice}
                        ${estDateNotice}
                        <div class="col-md-6 border-end">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-cart me-1"></i>Order Information</h6>
                            <p class="mb-1"><strong>Order ID:</strong> #${o.order_id}</p>
                            <p class="mb-1"><strong>Date:</strong> ${escapeHtml(o.order_date || 'N/A')}</p>
                            <p class="mb-1"><strong>Status:</strong> <span class="badge bg-primary">${escapeHtml(o.order_status || 'Pending')}</span></p>
                            <p class="mb-1"><strong>Print Shop:</strong> ${escapeHtml(o.store_name)} (${escapeHtml(o.store_location || '')})</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-person me-1"></i>Customer Information</h6>
                            <p class="mb-1"><strong>Name:</strong> ${escapeHtml(o.customer_fname)} ${escapeHtml(o.customer_lname)}</p>
                            <p class="mb-1"><strong>Email:</strong> ${escapeHtml(o.customer_email)}</p>
                            <p class="mb-1"><strong>Contact:</strong> ${escapeHtml(o.customer_contact || 'N/A')}</p>
                            <p class="mb-1"><strong>Delivery Address:</strong> ${escapeHtml(o.customer_address || 'N/A')}</p>
                        </div>
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-image me-1"></i>Uploaded Design Artwork</h6>
                            ${designHtml}
                        </div>
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-tag me-1"></i>Ordered Items &amp; Sizes (Order #${o.order_id})</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle mb-0">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th class="text-start">Garment Item</th>
                                            <th>Printing Technique</th>
                                            <th>Size</th>
                                            <th>Qty</th>
                                            <th class="text-end">Base Price</th>
                                            <th class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${itemsTableRows}
                                    </tbody>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td colspan="3" class="text-end">Total Across All Sizes:</td>
                                            <td class="text-center">${o.total_quantity || 1} pcs</td>
                                            <td colspan="2" class="text-end text-success fs-5">₱${parseFloat(o.total_estimated_cost || 0).toFixed(2)}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-clock-history me-1"></i>Milestone Progress</h6>
                            <ul class="list-group list-group-flush border rounded p-2">
                                ${trkRowsHtml}
                            </ul>
                        </div>
                    </div>
                `;
                $("#order_details_content").html(html);
                $("#detailsModal").modal('show');
            } else {
                alert(res.message);
            }
        }
    });
}

function open_status_modal(order_id, currentStatus, currentEstDate) {
    $("#status_order_id").val(order_id);
    $("#status_select").val(currentStatus);
    $("#status_estimated_date").val(currentEstDate || '');
    $("#status_remarks").val('');
    $("#statusModal").modal('show');
}

function update_order_status() {
    let order_id = $("#status_order_id").val();
    let status = $("#status_select").val();
    let estimated_date = $("#status_estimated_date").val();
    let remarks = $("#status_remarks").val().trim();

    if (!order_id || !status) return;

    $.ajax({
        url: 'php/order/update_order_status.php',
        type: 'POST',
        data: {
            order_id: order_id,
            status: status,
            estimated_date: estimated_date,
            remarks: remarks
        },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                $("#statusModal").modal('hide');
                get_orders();
                alert(res.message);
            } else {
                alert(res.message);
            }
        }
    });
}

function confirm_delete_order(id) {
    $("#delete_order_id").val(id);
    $("#deletedata").modal('show');
}

function delete_order() {
    let id = $("#delete_order_id").val();
    if (!id) return;

    $.ajax({
        url: 'php/order/delete_order.php',
        type: 'POST',
        data: { order_id: id },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                $("#deletedata").modal('hide');
                get_orders();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err) {
            console.error(err);
            alert("Error deleting order.");
        }
    });
}

// =========================================================================
// OWNER EDIT ORDER (Allowed until before production starts)
// =========================================================================

let cachedOwnerProducts = [];

function open_owner_edit_order_modal(order_id) {
    $.ajax({
        url: 'php/order/get_single_order.php',
        type: 'GET',
        data: { id: order_id },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                let o = res.data.order;
                let lockedProduction = ['In Production', 'Printing', 'Quality Checked', 'Ready for Pickup / Shipping', 'Completed', 'Delivered', 'Cancelled'];
                if (lockedProduction.indexOf(o.order_status) !== -1) {
                    alert('Orders cannot be edited once production has started.');
                    return;
                }

                $('#oeo_order_id').val(o.order_id);
                $('#oeo_order_id_lbl').text(o.order_id);
                $('#oeo_customer_name').val(`${o.customer_fname || ''} ${o.customer_lname || 'Customer'}`);

                // Populate Products
                cachedOwnerProducts = res.data.products || [];
                let pOptions = '';
                cachedOwnerProducts.forEach(function(p) {
                    let selected = (p.product_id == o.product_id) ? 'selected' : '';
                    pOptions += `<option value="${p.product_id}" data-price="${p.base_price}" ${selected}>
                        ${p.product_name} (${p.garment_type} • ${p.printing_method}) - ₱${parseFloat(p.base_price).toFixed(2)}
                    </option>`;
                });
                $('#oeo_product_id').html(pOptions);

                // Reset all size inputs
                $('.oeo-size-input').val(0);

                // Populate existing quantities from items
                let items = res.data.items || [];
                items.forEach(function(it) {
                    let input = $(`#oeo_qty_${it.size}`);
                    if (input.length) {
                        input.val(parseInt(it.quantity) || 0);
                    }
                });

                // Placement
                let ds = res.data.design;
                if (ds && ds.placement) {
                    $('#oeo_placement').val(ds.placement);
                } else {
                    $('#oeo_placement').val('Center Chest');
                }

                // Current artwork preview note
                if (ds && ds.file_path) {
                    let fullUrl = resolveImagePath(ds.file_path);
                    $('#oeo_current_design_lbl').html(`Current file: <a href="${fullUrl}" target="_blank">${ds.file_path.split('/').pop()}</a>`);
                } else {
                    $('#oeo_current_design_lbl').text('No design file currently uploaded.');
                }

                calculate_owner_edit_total();
                $('#ownerEditOrderModal').modal('show');
            } else {
                alert(res.message);
            }
        },
        error: function() {
            alert('Error loading order specifications.');
        }
    });
}

function calculate_owner_edit_total() {
    let selectedOpt = $('#oeo_product_id option:selected');
    let unitPrice = parseFloat(selectedOpt.data('price')) || 0;

    let totalQty = 0;
    $('.oeo-size-input').each(function() {
        let v = parseInt($(this).val()) || 0;
        if (v > 0) totalQty += v;
    });

    let totalCost = unitPrice * totalQty;
    $('#oeo_total_qty').text(totalQty + ' pcs');
    $('#oeo_total_cost').text('₱' + totalCost.toFixed(2));
}

function submit_owner_edit_order() {
    let totalQty = 0;
    $('.oeo-size-input').each(function() {
        let v = parseInt($(this).val()) || 0;
        if (v > 0) totalQty += v;
    });

    if (totalQty === 0) {
        alert('Please specify at least one garment piece quantity.');
        return;
    }

    let btn = $('#btn_owner_save_edit');
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving…');

    let fd = new FormData(document.getElementById('frm_owner_edit_order'));

    $.ajax({
        url: 'php/order/update_order.php',
        type: 'POST',
        data: fd,
        contentType: false,
        processData: false,
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Specifications');
            if (res.status === 'success') {
                $('#ownerEditOrderModal').modal('hide');
                alert(res.message);
                get_orders();
            } else {
                alert(res.message);
            }
        },
        error: function(xhr, status, error) {
            btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Save Specifications');
            alert('Error updating order: ' + (error || 'Network error'));
        }
    });
}
