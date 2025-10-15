<?php
// admin/data_supplier.php

// 1. Muat file-file yang dibutuhkan
require '../config.php';

// 2. Logika untuk memproses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Aksi Tambah Supplier
    if (isset($_POST['tambah_supplier'])) {
        $nama_supplier = mysqli_real_escape_string($conn, $_POST['nama_supplier']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $no_telp = mysqli_real_escape_string($conn, $_POST['no_telp']);

        $query = "INSERT INTO supplier (nama_supplier, email, no_telp) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sss", $nama_supplier, $email, $no_telp);
        mysqli_stmt_execute($stmt);
    }

    // Aksi Edit Supplier
    if (isset($_POST['edit_supplier'])) {
        $id_supplier = (int)$_POST['id_supplier'];
        $nama_supplier = mysqli_real_escape_string($conn, $_POST['nama_supplier']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $no_telp = mysqli_real_escape_string($conn, $_POST['no_telp']);

        $query = "UPDATE supplier SET nama_supplier = ?, email = ?, no_telp = ? WHERE id_supplier = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssi", $nama_supplier, $email, $no_telp, $id_supplier);
        mysqli_stmt_execute($stmt);
    }

    // Aksi Hapus Supplier
    if (isset($_POST['hapus_supplier'])) {
        $id_supplier = (int)$_POST['id_supplier'];
        $query = "DELETE FROM supplier WHERE id_supplier = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_supplier);
        mysqli_stmt_execute($stmt);
    }
    
    header("Location: data_supplier.php");
    exit();
}

// 3. Ambil data untuk ditampilkan di tabel
$data_supplier = mysqli_query($conn, "SELECT * FROM supplier ORDER BY id_supplier DESC");
require '../template/header.php';
require '../template/sidebar.php';
?>

<div x-data="{ 
    isModalOpen: false, 
    isDeleteModalOpen: false,
    isEditConfirmModalOpen: false,
    modalTitle: '', 
    formData: { id_supplier: null, nama_supplier: '', email: '', no_telp: '' },
    deleteId: null
}">

    <h3 class="text-gray-700 text-3xl font-medium mb-4">Manajemen Data Supplier</h3>

    <div class="mb-4">
        <button @click="isModalOpen = true; modalTitle = 'Tambah Supplier Baru'; formData = {};" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah Supplier
        </button>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-lg overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">No</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Nama Supplier</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Email</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">No. Telepon</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php $no = 1; while ($supplier = mysqli_fetch_assoc($data_supplier)) { 
                    $supplier_json = htmlspecialchars(json_encode($supplier), ENT_QUOTES, 'UTF-8');
                ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4"><?php echo $no++; ?></td>
                    <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($supplier['nama_supplier']); ?></td>
                    <td class="py-3 px-4 text-sm"><?php echo htmlspecialchars($supplier['email']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($supplier['no_telp']); ?></td>
                    <td class="py-3 px-4 text-center">
                        <button @click="isModalOpen = true; modalTitle = 'Edit Data Supplier'; formData = JSON.parse('<?php echo $supplier_json; ?>')" class="text-yellow-500 hover:text-yellow-700 mr-3">Edit</button>
                        <button @click="isDeleteModalOpen = true; deleteId = <?php echo $supplier['id_supplier']; ?>" class="text-red-500 hover:text-red-700">Hapus</button>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
        <div @click.away="isModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-lg font-bold mb-4" x-text="modalTitle"></h3>
            <form method="POST" action="data_supplier.php" id="supplierForm">
                <input type="hidden" name="id_supplier" x-model="formData.id_supplier">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="nama_supplier">Nama Supplier</label>
                    <input x-model="formData.nama_supplier" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" id="nama_supplier" name="nama_supplier" type="text" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="email">Email</label>
                    <input x-model="formData.email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" id="email" name="email" type="email">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="no_telp">No. Telepon</label>
                    <input x-model="formData.no_telp" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700" id="no_telp" name="no_telp" type="text" required>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" x-show="!formData.id_supplier" name="tambah_supplier" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
                    <button type="button" @click.prevent="isEditConfirmModalOpen = true" x-show="formData.id_supplier" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Update</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="isEditConfirmModalOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isEditConfirmModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Perubahan</h3>
            <p class="mt-2 text-sm text-gray-600">Anda yakin ingin mengubah data supplier ini?</p>
            <div class="mt-4 flex justify-end space-x-2">
                <button type="button" @click="isEditConfirmModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                <button type="submit" name="edit_supplier" form="supplierForm" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Ya, Ubah</button>
            </div>
         </div>
    </div>

    <div x-show="isDeleteModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isDeleteModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Hapus</h3>
            <p class="mt-2 text-sm text-gray-600">Anda yakin ingin menghapus data supplier ini?</p>
            <form method="POST" action="data_supplier.php" class="mt-4">
                <input type="hidden" name="id_supplier" x-model="deleteId">
                <div class="flex justify-end space-x-2">
                   <button type="button" @click="isDeleteModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                   <button type="submit" name="hapus_supplier" class="px-4 py-2 bg-red-600 text-white rounded-lg">Ya, Hapus</button>
               </div>
            </form>
         </div>
    </div>
</div>

<?php
require '../template/footer.php';
?>