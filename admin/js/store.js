function showAddStoreModal(){
    $("#frm_store")[0].reset();
    loadOwnersForSelect('#owner_id');
    $("#savedata").modal('show');
}

function closeStoreModal(){
    document.activeElement.blur();
    $("#savedata").modal('hide');
    $("#editdata").modal('hide');
    $("#deletedata").modal('hide');
}

function loadOwnersForSelect(selector, selectedVal = null){
    $.ajax({
        url: 'php/store/get_owners.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let opts = '<option value="">-- Select Store Owner --</option>';
                res.data.forEach(function(o){
                    let sel = (selectedVal && selectedVal == o.owner_id) ? 'selected' : '';
                    opts += `<option value="${o.owner_id}" ${sel}>${o.first_name} ${o.last_name} (${o.email})</option>`;
                });
                $(selector).html(opts);
            }
        }
    });
}

function get_stores(){
    $.ajax({
        url: 'php/store/get_stores.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let html = '';
                if(res.data.length === 0){
                    html = '<tr><td colspan="6" class="text-center text-muted py-4">No stores found. Click "Add Store" to register one.</td></tr>';
                } else {
                    res.data.forEach(function(s, index){
                        let rating = s.avg_rating
                            ? `<span class="badge bg-warning text-dark"><i class="bi bi-star-fill"></i> ${s.avg_rating}</span>`
                            : '<span class="text-muted small d-inline-block" title="No rating"><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i><i class="bi bi-star"></i></span>';
                        let statusBadgeHtml = '';
                        if (s.status === 'Active') {
                            statusBadgeHtml = '<span class="badge bg-success me-1"><i class="bi bi-patch-check-fill me-1"></i> Verified Active</span>';
                        } else if (s.status === 'Pending Verification') {
                            statusBadgeHtml = '<span class="badge bg-warning text-dark me-1"><i class="bi bi-hourglass-split me-1"></i> Pending Verification</span>';
                        } else if (s.status === 'Suspended') {
                            statusBadgeHtml = '<span class="badge bg-danger me-1"><i class="bi bi-slash-circle me-1"></i> Suspended</span>';
                        } else {
                            statusBadgeHtml = `<span class="badge bg-secondary me-1">${s.status}</span>`;
                        }

                        html += `
                            <tr>
                                <td class="text-nowrap">${index + 1}</td>
                                <td style="min-width:200px;">
                                    <strong>${s.store_name}</strong>
                                    <div class="small text-muted text-truncate" style="max-width: 280px;">${s.description || ''}</div>
                                </td>
                                <td style="min-width:150px;">${s.owner_fname ? (s.owner_fname + ' ' + s.owner_lname) : '<span class="text-muted">Unassigned</span>'}</td>
                                <td style="min-width:190px;">
                                    <div><i class="bi bi-geo-alt text-danger me-1"></i>${s.location || 'N/A'}</div>
                                    <small class="text-muted"><i class="bi bi-telephone text-primary me-1"></i>${s.contact_information || 'N/A'}</small>
                                </td>
                                <td style="min-width:170px;">
                                    <div class="mb-1">${statusBadgeHtml}</div>
                                    <div>${rating}</div>
                                </td>
                                <td class="text-end text-nowrap pe-3">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="edit_store(${s.store_id})">
                                        <i class="bi bi-shield-check"></i> Verify / Audit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="confirm_delete_store(${s.store_id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                }
                $("#tb_stores").html(html);
            }
        },
        error: function(err){
            console.error('Error fetching stores:', err);
        }
    });
}

let _editingStoreOriginalLocation = '';
let _editingStoreLat = 11.0553;
let _editingStoreLng = 122.4820;

function geocodeStoreLocation(address, fallbackLat, fallbackLng, callback){
    let query = (address || '').trim();
    if(!query){
        callback(fallbackLat, fallbackLng);
        return;
    }
    $.ajax({
        url: 'https://nominatim.openstreetmap.org/search',
        type: 'GET',
        data: { format: 'json', limit: 1, q: query + ', Philippines' },
        dataType: 'json',
        timeout: 4000,
        success: function(data){
            if(data && data.length > 0){
                callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
            } else {
                callback(fallbackLat, fallbackLng);
            }
        },
        error: function(){
            callback(fallbackLat, fallbackLng);
        }
    });
}

function add_store(){
    let owner_id = $("#owner_id").val();
    let store_name = $("#store_name").val().trim();
    let location = $("#location").val().trim();
    let contact_information = $("#contact_information").val().trim();
    let description = $("#description").val().trim();
    let status = $("#status").val() || 'Active';

    if(!owner_id || !store_name){
        alert("Please select an owner and enter a store name.");
        return;
    }

    geocodeStoreLocation(location, 11.0553, 122.4820, function(lat, lng){
        $.ajax({
            url: 'php/store/add_store.php',
            type: 'POST',
            data: {
                owner_id: owner_id,
                store_name: store_name,
                location: location,
                latitude: lat,
                longitude: lng,
                contact_information: contact_information,
                description: description,
                status: status
            },
            dataType: 'json',
            success: function(res){
                if(res.status === 'success'){
                    closeStoreModal();
                    $("#frm_store")[0].reset();
                    get_stores();
                    alert(res.message);
                } else {
                    alert(res.message);
                }
            },
            error: function(err){
                console.error(err);
                alert("Error adding store.");
            }
        });
    });
}

function edit_store(id){
    $.ajax({
        url: 'php/store/get_single_store.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let s = res.data;
                $("#edit_store_id").val(s.store_id);
                $("#edit_store_name").val(s.store_name);
                $("#edit_location").val(s.location);
                _editingStoreOriginalLocation = (s.location || '').trim();
                _editingStoreLat = (s.latitude && !isNaN(parseFloat(s.latitude))) ? parseFloat(s.latitude) : 11.0553;
                _editingStoreLng = (s.longitude && !isNaN(parseFloat(s.longitude))) ? parseFloat(s.longitude) : 122.4820;
                $("#edit_contact_information").val(s.contact_information);
                $("#edit_description").val(s.description);
                $("#edit_status").val(s.status);
                loadOwnersForSelect('#edit_owner_id', s.owner_id);
                $("#editdata").modal('show');
            } else {
                alert(res.message);
            }
        }
    });
}

function update_store(){
    let store_id = $("#edit_store_id").val();
    let owner_id = $("#edit_owner_id").val();
    let store_name = $("#edit_store_name").val().trim();
    let location = $("#edit_location").val().trim();
    let contact_information = $("#edit_contact_information").val().trim();
    let description = $("#edit_description").val().trim();
    let status = $("#edit_status").val() || 'Active';

    if(!store_id || !owner_id || !store_name){
        alert("Please provide required fields.");
        return;
    }

    function sendUpdate(lat, lng){
        $.ajax({
            url: 'php/store/update_store.php',
            type: 'POST',
            data: {
                store_id: store_id,
                owner_id: owner_id,
                store_name: store_name,
                location: location,
                latitude: lat,
                longitude: lng,
                contact_information: contact_information,
                description: description,
                status: status
            },
            dataType: 'json',
            success: function(res){
                if(res.status === 'success'){
                    closeStoreModal();
                    get_stores();
                    alert(res.message);
                } else {
                    alert(res.message);
                }
            },
            error: function(err){
                console.error(err);
                alert("Error updating store.");
            }
        });
    }

    if(location !== _editingStoreOriginalLocation){
        geocodeStoreLocation(location, _editingStoreLat, _editingStoreLng, sendUpdate);
    } else {
        sendUpdate(_editingStoreLat, _editingStoreLng);
    }
}

function confirm_delete_store(id){
    $("#delete_store_id").val(id);
    $("#deletedata").modal('show');
}

function delete_store(){
    let id = $("#delete_store_id").val();
    if(!id) return;

    $.ajax({
        url: 'php/store/delete_store.php',
        type: 'POST',
        data: { store_id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeStoreModal();
                get_stores();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error deleting store.");
        }
    });
}

