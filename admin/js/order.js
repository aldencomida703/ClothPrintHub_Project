function closeOrderModal(){
    document.activeElement.blur();
    $("#detailsModal").modal('hide');
}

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

function get_orders(){
    $.ajax({
        url: 'php/order/get_orders.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let html = '';
                if(res.data.length === 0){
                    html = '<tr><td colspan="8" class="text-center text-muted py-4">No printing orders placed yet.</td></tr>';
                } else {
                    res.data.forEach(function(o){
                        let st = o.order_status || 'Pending';
                        let badgeClass = 'bg-secondary';
                        if (st.indexOf('Pending') !== -1) badgeClass = 'bg-warning text-dark';
                        else if (st.indexOf('Approved') !== -1) badgeClass = 'bg-info text-dark';
                        else if (st.indexOf('Production') !== -1 || st.indexOf('Printing') !== -1) badgeClass = 'bg-primary';
                        else if (st.indexOf('Completed') !== -1 || st.indexOf('Delivered') !== -1) badgeClass = 'bg-success';
                        else if (st.indexOf('Cancelled') !== -1 || st.indexOf('Suspended') !== -1) badgeClass = 'bg-danger';

                        let total = o.total_estimated_cost ? '₱' + parseFloat(o.total_estimated_cost).toFixed(2) : '₱0.00';

                        let estDateBadge = '';
                        if (o.formatted_estimated_date) {
                            estDateBadge = `<div class="small text-muted mt-1"><i class="bi bi-calendar-event me-1"></i>Est: ${escapeHtml(o.formatted_estimated_date)}</div>`;
                        }

                        html += `
                            <tr>
                                <td class="text-nowrap"><strong class="text-dark">#${o.order_id}</strong></td>
                                <td style="min-width:160px;">
                                    <div class="fw-semibold text-dark">${escapeHtml(o.customer_fname || '')} ${escapeHtml(o.customer_lname || 'Customer')}</div>
                                    <small class="text-muted">${escapeHtml(o.customer_email || '')}</small>
                                </td>
                                <td style="min-width:160px;">
                                    <div class="fw-semibold text-dark">${escapeHtml(o.store_name || 'N/A')}</div>
                                    ${o.store_status === 'Suspended' ? '<span class="badge bg-danger">Shop Suspended</span>' : `<small class="text-muted">${escapeHtml(o.store_location || '')}</small>`}
                                </td>
                                <td style="min-width:190px;">
                                    <div class="fw-semibold text-dark">${escapeHtml(o.product_name || 'Custom Garment')}</div>
                                    <small class="text-muted"><i class="bi bi-palette text-primary me-1"></i>${escapeHtml(o.printing_method || 'DTF')}</small>
                                </td>
                                <td class="text-nowrap"><strong class="text-success">${total}</strong></td>
                                <td style="min-width:140px;">
                                    <span class="badge ${badgeClass} mb-1">${escapeHtml(st)}</span>
                                    ${estDateBadge}
                                </td>
                                <td class="text-nowrap" style="min-width:120px;"><small class="text-muted">${escapeHtml(o.order_date ? o.order_date.substring(0, 10) : '')}</small></td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" title="View Order Details" onclick="view_order_details(${o.order_id})">
                                            <i class="bi bi-eye"></i>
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

function view_order_details(order_id){
    $("#order_details_content").html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-info me-2"></div> Loading details...</div>');
    $("#detailsModal").modal('show');

    $.ajax({
        url: 'php/order/get_single_order.php',
        type: 'GET',
        data: { id: order_id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let o = res.data.order;
                let items = res.data.items || [];
                let trk = res.data.tracking || [];
                let ds = res.data.design;

                // Build item rows
                let itemsRowsHtml = '';
                if(items.length > 0){
                    items.forEach(function(it){
                        let base = parseFloat(it.base_price || 0);
                        let q = parseInt(it.quantity || 0);
                        let sub = base * q;
                        itemsRowsHtml += `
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
                    itemsRowsHtml = `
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

                // Build timeline with updated_at timestamps
                let trkHtml = '';
                if(trk.length > 0){
                    trkHtml = trk.map(t => {
                        let dateStr = t.formatted_date || (t.updated_at ? t.updated_at : 'Initial');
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
                    trkHtml = '<li class="list-group-item text-muted py-2">No milestone history logged yet.</li>';
                }

                // Artwork proof
                let designProofHtml = '<span class="text-muted">No artwork attached</span>';
                if(ds && ds.file_path){
                    let imgUrl = resolveImagePath(ds.file_path);
                    let fileName = ds.file_path.split('/').pop();
                    designProofHtml = `
                        <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
                            <img src="${imgUrl}" alt="Proof" class="rounded border p-1" style="width: 75px; height: 75px; object-fit: contain; background: #fff;">
                            <div>
                                <strong class="d-block text-dark small text-truncate" style="max-width: 240px;">${escapeHtml(fileName)}</strong>
                                <span class="badge bg-info-subtle text-info border me-1">${escapeHtml(ds.approval_status || 'Submitted')}</span>
                                <a href="${imgUrl}" target="_blank" download class="btn btn-xs btn-primary py-0 px-2 mt-1">
                                    <i class="bi bi-download me-1"></i> Download
                                </a>
                            </div>
                        </div>
                    `;
                }

                let suspendedNotice = (o.store_status === 'Suspended' || o.order_status === 'Suspended') ? `
                    <div class="alert alert-danger py-2 mb-3 small d-flex align-items-center">
                        <i class="bi bi-exclamation-octagon-fill fs-5 me-2"></i>
                        <div>
                            <strong>Shop Suspended:</strong> This print shop is currently suspended. Active orders are paused.
                        </div>
                    </div>
                ` : '';

                let estDateDisplay = o.formatted_estimated_date ? `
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
                        ${estDateDisplay}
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
                            ${designProofHtml}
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
                                        ${itemsRowsHtml}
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
                                ${trkHtml}
                            </ul>
                        </div>
                    </div>
                `;
                $("#order_details_content").html(html);
            } else {
                alert(res.message);
            }
        }
    });
}
