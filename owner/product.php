<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../conn.php';
require_once __DIR__ . '/php/auth/auth_helper.php';

$owner = getOwnerInfo($conn);
$storeId = $owner['store_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products & Printing Offerings - Store Owner</title>
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap-icons.min.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Delete Modal -->
    <div class="modal fade" id="deletedata" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this product offering from your store?</p>
                    <input type="hidden" id="delete_product_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="delete_product()">Confirm Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editdata" tabindex="-1">
        <form id="frm_edit_product" onsubmit="event.preventDefault(); update_product();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Product & Technique</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_product_id">
                        <input type="hidden" id="edit_store_id" value="<?= $storeId ?>">

                        <label class="form-label fw-semibold">Product / Garment Name :</label>
                        <input type="text" id="edit_product_name" class="form-control mb-2" required>

                        <div class="row g-2 mb-2">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">Garment Category :</label>
                                <select id="edit_garment_type" class="form-select" onchange="toggleCustomField('edit_garment_type', 'edit_custom_garment_type')">
                                    <option value="T-Shirt">T-Shirt</option>
                                    <option value="Hoodie">Hoodie</option>
                                    <option value="Polo Shirt">Polo Shirt</option>
                                    <option value="Jersey">Jersey</option>
                                    <option value="Longsleeve">Longsleeve</option>
                                    <option value="Tote Bag">Tote Bag</option>
                                    <option value="Apron">Apron</option>
                                    <option value="Cap / Hat">Cap / Hat</option>
                                    <option value="Other">Other (Specify Custom...)</option>
                                </select>
                                <input type="text" id="edit_custom_garment_type" class="form-control mt-1" placeholder="Enter custom garment type" style="display:none;">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">Printing Method :</label>
                                <select id="edit_printing_method" class="form-select" onchange="toggleCustomField('edit_printing_method', 'edit_custom_printing_method')">
                                    <option value="Direct-to-Film (DTF)">Direct-to-Film (DTF)</option>
                                    <option value="Silkscreen Printing">Silkscreen Printing</option>
                                    <option value="Sublimation Printing">Sublimation Printing</option>
                                    <option value="Heat Press Vinyl">Heat Press Vinyl</option>
                                    <option value="Direct-to-Garment (DTG)">Direct-to-Garment (DTG)</option>
                                    <option value="Embroidery">Embroidery</option>
                                    <option value="Other">Other (Specify Custom...)</option>
                                </select>
                                <input type="text" id="edit_custom_printing_method" class="form-control mt-1" placeholder="Enter custom printing technique" style="display:none;">
                            </div>
                        </div>

                        <label class="form-label fw-semibold">Base Price:</label>
                        <input type="number" id="edit_base_price" min="1" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Description / Fabric Details :</label>
                        <textarea id="edit_description" class="form-control mb-2" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Product</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="savedata" tabindex="-1">
        <form id="frm_product" onsubmit="event.preventDefault(); add_product();">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-tag-fill me-2"></i>Add Product & Printing Offering</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="store_id" value="<?= $storeId ?>">

                        <label class="form-label fw-semibold">Product / Garment Name :</label>
                        <input type="text" id="product_name" placeholder="e.g. Premium Cotton Shirt with Custom Print" class="form-control mb-2" required>

                        <div class="row g-2 mb-2">
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">Garment Category :</label>
                                <select id="garment_type" class="form-select" onchange="toggleCustomField('garment_type', 'custom_garment_type')">
                                    <option value="T-Shirt">T-Shirt</option>
                                    <option value="Hoodie">Hoodie</option>
                                    <option value="Polo Shirt">Polo Shirt</option>
                                    <option value="Jersey">Jersey</option>
                                    <option value="Longsleeve">Longsleeve</option>
                                    <option value="Tote Bag">Tote Bag</option>
                                    <option value="Apron">Apron</option>
                                    <option value="Cap / Hat">Cap / Hat</option>
                                    <option value="Other">Other (Specify Custom...)</option>
                                </select>
                                <input type="text" id="custom_garment_type" class="form-control mt-1" placeholder="Enter custom garment type" style="display:none;">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label fw-semibold">Printing Method :</label>
                                <select id="printing_method" class="form-select" onchange="toggleCustomField('printing_method', 'custom_printing_method')">
                                    <option value="Direct-to-Film (DTF)">Direct-to-Film (DTF)</option>
                                    <option value="Silkscreen Printing">Silkscreen Printing</option>
                                    <option value="Sublimation Printing">Sublimation Printing</option>
                                    <option value="Heat Press Vinyl">Heat Press Vinyl</option>
                                    <option value="Direct-to-Garment (DTG)">Direct-to-Garment (DTG)</option>
                                    <option value="Embroidery">Embroidery</option>
                                    <option value="Other">Other (Specify Custom...)</option>
                                </select>
                                <input type="text" id="custom_printing_method" class="form-control mt-1" placeholder="Enter custom printing technique" style="display:none;">
                            </div>
                        </div>

                        <label class="form-label fw-semibold">Base Price :</label>
                        <input type="number" id="base_price" placeholder="e.g. 250" min="1" class="form-control mb-2" required>

                        <label class="form-label fw-semibold">Description / Fabric Details :</label>
                        <textarea id="description" placeholder="Material, colors, wash care, sizing notes..." class="form-control mb-2" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Add Product</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Main Header -->
    <div class="name-header">
        <div>
            <h2><i class="bi bi-tag text-primary me-2"></i>My Products & Printing Offerings</h2>
            <p class="text-muted mb-0">Manage blank garments and integrated printing methods served by your print shop with unified pricing.</p>
        </div>
        <button onclick="showAddProductModal()" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Product
        </button>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-secondary mb-0">Listed Items in Your Store</h5>
            <div class="w-25">
                <input type="text" id="search_product" class="form-control form-control-sm" placeholder="Search items...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Product / Apparel Name</th>
                        <th>Garment Category</th>
                        <th>Printing Method</th>
                        <th>All-In Base Price</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="tb_products">
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading products...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/product.js"></script>
    <script>
        $(document).ready(function(){
            get_products();
            $("#search_product").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tb_products tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
</body>
</html>
