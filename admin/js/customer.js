function showSaveModal(id){
    $("#customer")[0].reset();
    $("#savedata").modal('show');
    $("#save_id").val(id || '');
}

function closeModal(){
    document.activeElement.blur();
    $("#savedata").modal('hide');
    $("#editdata").modal('hide');
    $("#deletedata").modal('hide');
}

function get_customer(){
    $.ajax({
        url: 'php/customer/get_customer.php',
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let html = '';
                if(res.data.length === 0){
                    html = '<tr><td colspan="7" class="text-center text-muted py-4">No customers found. Click "Add Customer" to create one.</td></tr>';
                } else {
                    res.data.forEach(function(c, index){
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td><strong>${c.last_name}</strong></td>
                                <td>${c.first_name}</td>
                                <td><span class="badge bg-light text-dark border">${c.email}</span></td>
                                <td>${c.contact_no || 'N/A'}</td>
                                <td>${c.address || 'N/A'}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="edit_customer(${c.customer_id})">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="confirm_delete(${c.customer_id}, ${c.user_id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                }
                $("#tb_customers").html(html);
            } else {
                alert('Error loading customers: ' + res.message);
            }
        },
        error: function(err){
            console.error('AJAX Error:', err);
        }
    });
}

function add_customer(){
    let lname = $("#lname").val().trim();
    let fname = $("#fname").val().trim();
    let email = $("#email").val().trim();
    let contact = $("#contact").val().trim();
    let address = $("#address").val().trim();
    let password = $("#password").val().trim();
    let role = $("#role").val() || 'customer';

    if(!lname || !fname || !email || !password){
        alert("Please fill in all required fields!");
        return;
    }

    $.ajax({
        url: 'php/customer/add_customer.php',
        type: 'POST',
        data: {
            lname: lname,
            fname: fname,
            email: email,
            contact: contact,
            address: address,
            password: password,
            role: role
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeModal();
                $("#customer")[0].reset();
                get_customer();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error adding customer.");
        }
    });
}

function edit_customer(id){
    $.ajax({
        url: 'php/customer/get_single_customer.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                let c = res.data;
                $("#edit_id").val(c.customer_id);
                $("#edit_lname").val(c.last_name);
                $("#edit_fname").val(c.first_name);
                $("#edit_email").val(c.email);
                $("#edit_contact").val(c.contact_no);
                $("#edit_address").val(c.address);
                $("#editdata").modal('show');
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error fetching customer data.");
        }
    });
}

function updateCustomer(){
    let id = $("#edit_id").val();
    let lname = $("#edit_lname").val().trim();
    let fname = $("#edit_fname").val().trim();
    let email = $("#edit_email").val().trim();
    let contact = $("#edit_contact").val().trim();
    let address = $("#edit_address").val().trim();

    if(!id || !lname || !fname || !email){
        alert("Please fill in all required fields.");
        return;
    }

    $.ajax({
        url: 'php/customer/update_customer.php',
        type: 'POST',
        data: {
            id: id,
            lname: lname,
            fname: fname,
            email: email,
            contact: contact,
            address: address
        },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeModal();
                get_customer();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error updating customer.");
        }
    });
}

function confirm_delete(id, user_id){
    $("#delete_id").val(id);
    $("#delete_user_id").val(user_id);
    $("#deletedata").modal('show');
}

function delete_customer(){
    let id = $("#delete_id").val();
    if(!id) return;

    $.ajax({
        url: 'php/customer/delete_customer.php',
        type: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){
                closeModal();
                get_customer();
                alert(res.message);
            } else {
                alert(res.message);
            }
        },
        error: function(err){
            console.error(err);
            alert("Error deleting customer.");
        }
    });
}
