function showAddOwnerModal(){
    $("#frm_owner")[0].reset();
    $("#savedata").modal('show');
}

function closeOwnerModal(){
    document.activeElement.blur();
    $("#savedata").modal('hide');
    $("#editdata").modal('hide');
    $("#deletedata").modal('hide');
}

function get_owners(){
    $.ajax({
        url: 'php/store/get_owners.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let html = '';
                if(res.data.length === 0){
                    html = '<tr><td colspan="7" class="text-center text-muted py-4">No store owners found.</td></tr>';
                } else {
                    res.data.forEach(function(o, index){
                        let statusBadge = o.status === 'Active' ? 'bg-success' : 'bg-secondary';
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td><strong>${o.last_name}</strong>, ${o.first_name}</td>
                                <td><span class="badge bg-light text-dark border">${o.email}</span></td>
                                <td>${o.contact_no || 'N/A'}</td>
                                <td><span class="badge bg-primary-subtle text-primary border">${o.total_stores || 0} Stores</span></td>
                                <td><span class="badge ${statusBadge}">${o.status || 'Active'}</span></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="edit_owner(${o.owner_id})">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="confirm_delete_owner(${o.owner_id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                }
                $("#tb_owners").html(html);
            }
        }
    });
}

function add_owner(){
    let lname = $("#lname").val().trim();
    let fname = $("#fname").val().trim();
    let email = $("#email").val().trim();
    let contact = $("#contact").val().trim();
    let status = $("#status").val() || 'Active';
    let password = $("#password").val().trim();

    if(!lname || !fname || !email || !password){
        alert("Please fill in required fields.");
        return;
    }

    $.ajax({
        url: 'php/store/add_owner.php',
        type: 'POST',
        data: {
            lname: lname,
            fname: fname,
            email: email,
            contact: contact,
            status: status,
            password: password
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeOwnerModal();
                $("#frm_owner")[0].reset();
                get_owners();
                alert(res.message);
            } else {
                alert(res.message);
            }
        }
    });
}

function edit_owner(id){
    $.ajax({
        url: 'php/store/get_single_owner.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let o = res.data;
                $("#edit_owner_id").val(o.owner_id);
                $("#edit_lname").val(o.last_name);
                $("#edit_fname").val(o.first_name);
                $("#edit_email").val(o.email);
                $("#edit_contact").val(o.contact_no);
                $("#edit_status").val(o.status);
                $("#editdata").modal('show');
            } else {
                alert(res.message);
            }
        }
    });
}

function update_owner(){
    let id = $("#edit_owner_id").val();
    let lname = $("#edit_lname").val().trim();
    let fname = $("#edit_fname").val().trim();
    let email = $("#edit_email").val().trim();
    let contact = $("#edit_contact").val().trim();
    let status = $("#edit_status").val() || 'Active';

    if(!id || !lname || !fname || !email){
        alert("Please fill in required fields.");
        return;
    }

    $.ajax({
        url: 'php/store/update_owner.php',
        type: 'POST',
        data: {
            owner_id: id,
            lname: lname,
            fname: fname,
            email: email,
            contact: contact,
            status: status
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeOwnerModal();
                get_owners();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error updating store owner.");
        }
    });
}

function confirm_delete_owner(id){
    $("#delete_owner_id").val(id);
    $("#deletedata").modal('show');
}

function delete_owner(){
    let id = $("#delete_owner_id").val();
    if(!id) return;

    $.ajax({
        url: 'php/store/delete_owner.php',
        type: 'POST',
        data: { owner_id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeOwnerModal();
                get_owners();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error deleting store owner.");
        }
    });
}

