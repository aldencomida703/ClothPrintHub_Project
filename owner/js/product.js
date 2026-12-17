function toggleCustomField(selectId, inputId) {
    let val = $('#' + selectId).val();
    if (val === 'Other') {
        $('#' + inputId).slideDown(150).focus();
    } else {
        $('#' + inputId).slideUp(150).val('');
    }
}

function showAddProductModal(){
    $("#frm_product")[0].reset();
    $("#custom_garment_type").hide().val('');
    $("#custom_printing_method").hide().val('');
    // store_id is a hidden field pre-filled server-side — no store selector needed
    $("#savedata").modal('show');
}

function closeProductModal(){
    document.activeElement.blur();
    $("#savedata").modal('hide');
    $("#editdata").modal('hide');
    $("#deletedata").modal('hide');
}

function get_products(){
    let isAdminView = $("#is_admin_monitoring_view").length > 0;

    $.ajax({
        url: 'php/product/get_products.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let html = '';
                if(res.data.length === 0){
                    html = '<tr><td colspan="6" class="text-center text-muted py-4">No product offerings found in this store.</td></tr>';
                } else {
                    res.data.forEach(function(p, index){
                        let method = p.printing_method || 'Direct-to-Film (DTF)';
                        if(isAdminView){
                            html += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>
                                        <strong class="text-dark">${p.product_name}</strong>
                                        <div class="small text-muted text-truncate" style="max-width: 250px;">${p.description || 'No description provided.'}</div>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-dark border">${p.garment_type}</span></td>
                                    <td><span class="badge bg-primary-subtle text-primary border">${method}</span></td>
                                    <td>
                                        <span class="badge bg-light text-primary border">
                                            <i class="bi bi-shop me-1"></i> ${p.store_name || 'N/A'}
                                        </span>
                                    </td>
                                    <td><strong class="text-success">₱${parseFloat(p.base_price).toFixed(2)}</strong></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" onclick="view_product_details(${p.product_id})">
                                            <i class="bi bi-eye"></i> View Details
                                        </button>
                                    </td>
                                </tr>
                            `;
                        } else {
                            html += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>
                                        <strong class="text-dark">${p.product_name}</strong>
                                        <div class="small text-muted text-truncate" style="max-width: 280px;">${p.description || 'No fabric details'}</div>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-dark border">${p.garment_type}</span></td>
                                    <td><span class="badge bg-primary-subtle text-primary border"><i class="bi bi-palette me-1"></i>${method}</span></td>
                                    <td><strong class="text-success">₱${parseFloat(p.base_price).toFixed(2)}</strong></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick="edit_product(${p.product_id})">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="confirm_delete_product(${p.product_id})">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            `;
                        }
                    });
                }
                $("#tb_products").html(html);
            }
        }
    });
}

function view_product_details(id){
    $.ajax({
        url: 'php/product/get_single_product.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let p = res.data;
                $("#view_prod_store").text(p.store_name || 'Print Shop #' + p.store_id);
                $("#view_prod_name").text(p.product_name);
                $("#view_prod_type").text(p.garment_type);
                $("#view_prod_method").text(p.printing_method || 'Direct-to-Film (DTF)');
                $("#view_prod_price").text('₱' + parseFloat(p.base_price).toFixed(2));
                $("#view_prod_desc").text(p.description || 'No detailed specifications provided for this product.');
                $("#viewProductModal").modal('show');
            } else {
                alert(res.message);
            }
        }
    });
}

function add_product(){
    let store_id = $("#store_id").val();
    let product_name = $("#product_name").val().trim();
    let garment_type = $("#garment_type").val();
    if(garment_type === 'Other'){
        let customG = $("#custom_garment_type").val().trim();
        if(customG) garment_type = customG;
    }
    let printing_method = $("#printing_method").val();
    if(printing_method === 'Other'){
        let customP = $("#custom_printing_method").val().trim();
        if(customP) printing_method = customP;
    }
    let base_price = $("#base_price").val();
    let description = $("#description").val().trim();

    if(!store_id || !product_name || !base_price){
        alert("Please fill in required fields.");
        return;
    }

    $.ajax({
        url: 'php/product/add_product.php',
        type: 'POST',
        data: {
            store_id: store_id,
            product_name: product_name,
            garment_type: garment_type,
            printing_method: printing_method,
            base_price: base_price,
            description: description
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeProductModal();
                $("#frm_product")[0].reset();
                $("#custom_garment_type").hide().val('');
                $("#custom_printing_method").hide().val('');
                get_products();
                alert(res.message);
            } else {
                alert(res.message);
            }
        }
    });
}

function edit_product(id){
    $.ajax({
        url: 'php/product/get_single_product.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let p = res.data;
                $("#edit_product_id").val(p.product_id);
                $("#edit_product_name").val(p.product_name);

                // Handle garment type (standard vs custom)
                let gType = p.garment_type || 'T-Shirt';
                if ($("#edit_garment_type option[value='" + gType + "']").length > 0) {
                    $("#edit_garment_type").val(gType);
                    $("#edit_custom_garment_type").hide().val('');
                } else {
                    $("#edit_garment_type").val('Other');
                    $("#edit_custom_garment_type").show().val(gType);
                }

                // Handle printing method (standard vs custom)
                let pMethod = p.printing_method || 'Direct-to-Film (DTF)';
                if ($("#edit_printing_method option[value='" + pMethod + "']").length > 0) {
                    $("#edit_printing_method").val(pMethod);
                    $("#edit_custom_printing_method").hide().val('');
                } else {
                    $("#edit_printing_method").val('Other');
                    $("#edit_custom_printing_method").show().val(pMethod);
                }

                $("#edit_base_price").val(p.base_price);
                $("#edit_description").val(p.description);
                // edit_store_id is a hidden field pre-filled with this owner's store — no need to reload
                $("#editdata").modal('show');
            } else {
                alert(res.message);
            }
        }
    });
}

function update_product(){
    let product_id = $("#edit_product_id").val();
    let store_id = $("#edit_store_id").val();
    let product_name = $("#edit_product_name").val().trim();
    let garment_type = $("#edit_garment_type").val();
    if(garment_type === 'Other'){
        let customG = $("#edit_custom_garment_type").val().trim();
        if(customG) garment_type = customG;
    }
    let printing_method = $("#edit_printing_method").val();
    if(printing_method === 'Other'){
        let customP = $("#edit_custom_printing_method").val().trim();
        if(customP) printing_method = customP;
    }
    let base_price = $("#edit_base_price").val();
    let description = $("#edit_description").val().trim();

    if(!product_id || !store_id || !product_name || !base_price){
        alert("Please fill in required fields.");
        return;
    }

    $.ajax({
        url: 'php/product/update_product.php',
        type: 'POST',
        data: {
            product_id: product_id,
            store_id: store_id,
            product_name: product_name,
            garment_type: garment_type,
            printing_method: printing_method,
            base_price: base_price,
            description: description
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeProductModal();
                get_products();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error updating product.");
        }
    });
}

function confirm_delete_product(id){
    $("#delete_product_id").val(id);
    $("#deletedata").modal('show');
}

function delete_product(){
    let id = $("#delete_product_id").val();
    if(!id) return;

    $.ajax({
        url: 'php/product/delete_product.php',
        type: 'POST',
        data: { product_id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeProductModal();
                get_products();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error deleting product.");
        }
    });
}
