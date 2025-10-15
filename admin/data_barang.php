<?php
// admin/data_barang.php

// 1. Muat file-file yang dibutuhkan
require '../config.php';

// 2. Logika untuk memproses form (Tambah, Edit, Hapus)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Aksi Tambah Barang
    if (isset($_POST['tambah_barang'])) {
        $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
        $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
        $stok = (int)$_POST['stok'];
        $id_supplier = (int)$_POST['id_supplier'];

        $query = "INSERT INTO barang (nama_barang, keterangan, stok, id_supplier) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssii", $nama_barang, $keterangan, $stok, $id_supplier);
        mysqli_stmt_execute($stmt);
    }

    // Aksi Edit Barang
    if (isset($_POST['edit_barang'])) {
        $id_barang = (int)$_POST['id_barang'];
        $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
        $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
        $stok = (int)$_POST['stok'];
        $id_supplier = (int)$_POST['id_supplier'];

        $query = "UPDATE barang SET nama_barang = ?, keterangan = ?, stok = ?, id_supplier = ? WHERE id_barang = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssiii", $nama_barang, $keterangan, $stok, $id_supplier, $id_barang);
        mysqli_stmt_execute($stmt);
    }

    // Aksi Hapus Barang
    if (isset($_POST['hapus_barang'])) {
        $id_barang = (int)$_POST['id_barang'];
        $query = "DELETE FROM barang WHERE id_barang = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_barang);
        mysqli_stmt_execute($stmt);
    }
    
    // Redirect untuk menghindari resubmit form
    header("Location: data_barang.php");
    exit();
}

// 3. Ambil data untuk ditampilkan di tabel dan dropdown
$data_barang = mysqli_query($conn, "SELECT b.*, s.nama_supplier FROM barang b LEFT JOIN supplier s ON b.id_supplier = s.id_supplier ORDER BY b.id_barang DESC");
$data_supplier = mysqli_query($conn, "SELECT * FROM supplier ORDER BY nama_supplier ASC");
require '../template/header.php';
require '../template/sidebar.php';
?>

<div x-data="{ 
    isModalOpen: false, 
    isDeleteModalOpen: false,
    isEditConfirmModalOpen: false,
    modalTitle: '', 
    formData: { id_barang: null, nama_barang: '', keterangan: '', stok: 0, id_supplier: '' },
    deleteId: null
}">

    <h3 class="text-gray-700 text-3xl font-medium mb-4">Manajemen Data Barang</h3>

    <div class="mb-4">
        <button @click="isModalOpen = true; modalTitle = 'Tambah Barang Baru'; formData = { id_barang: null, nama_barang: '', keterangan: '', stok: 0, id_supplier: '' };" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah Barang
        </button>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-lg overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">No</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Nama Barang</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Keterangan</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Stok</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Supplier</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php $no = 1; while ($barang = mysqli_fetch_assoc($data_barang)) { 
                    // Encode data barang ke JSON untuk Alpine.js
                    $barang_json = htmlspecialchars(json_encode($barang), ENT_QUOTES, 'UTF-8');
                ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4"><?php echo $no++; ?></td>
                    <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
                    <td class="py-3 px-4 text-sm"><?php echo htmlspecialchars($barang['keterangan']); ?></td>
                    <td class="py-3 px-4 text-center font-bold"><?php echo $barang['stok']; ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($barang['nama_supplier'] ?? '<i>Tidak ada</i>'); ?></td>
                    <td class="py-3 px-4 text-center">
                        <button @click="isModalOpen = true; modalTitle = 'Edit Data Barang'; formData = JSON.parse('<?php echo $barang_json; ?>')" class="text-yellow-500 hover:text-yellow-700 mr-3">Edit</button>
                        <button @click="isDeleteModalOpen = true; deleteId = <?php echo $barang['id_barang']; ?>" class="text-red-500 hover:text-red-700">Hapus</button>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
        <div @click.away="isModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-lg font-bold mb-4" x-text="modalTitle"></h3>
            <form method="POST" action="data_barang.php" id="barangForm">
                <input type="hidden" name="id_barang" x-model="formData.id_barang">

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="nama_barang">Nama Barang</label>
                    <input x-model="formData.nama_barang" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="nama_barang" name="nama_barang" type="text" placeholder="Contoh: Keyboard Mekanikal" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="keterangan">Keterangan</label>
                    <textarea x-model="formData.keterangan" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="keterangan" name="keterangan" placeholder="Detail atau spesifikasi barang"></textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="stok">Stok</label>
                    <input x-model="formData.stok" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="stok" name="stok" type="number" min="0" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="id_supplier">Supplier</label>
                    <select x-model="formData.id_supplier" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="id_supplier" name="id_supplier" required>
                        <option value="" disabled>-- Pilih Supplier --</option>
                        <?php mysqli_data_seek($data_supplier, 0); // Reset pointer
                        while ($supplier = mysqli_fetch_assoc($data_supplier)) { ?>
                            <option value="<?php echo $supplier['id_supplier']; ?>"><?php echo htmlspecialchars($supplier['nama_supplier']); ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" x-show="!formData.id_barang" name="tambah_barang" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
                    <button type="button" @click.prevent="isEditConfirmModalOpen = true" x-show="formData.id_barang" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Update</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="isEditConfirmModalOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isEditConfirmModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Perubahan</h3>
            <p class="mt-2 text-sm text-gray-600">Apakah Anda yakin ingin mengubah data barang ini? Pastikan data yang dimasukkan benar.</p>
            <div class="mt-4 flex justify-end space-x-2">
                <button type="button" @click="isEditConfirmModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                <button type="submit" name="edit_barang" form="barangForm" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Ya, Ubah</button>
            </div>
         </div>
    </div>


    <div x-show="isDeleteModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isDeleteModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Hapus</h3>
            <p class="mt-2 text-sm text-gray-600">Apakah Anda yakin ingin menghapus data barang ini? Tindakan ini tidak dapat dibatalkan.</p>
            <form method="POST" action="data_barang.php" class="mt-4">
                <input type="hidden" name="id_barang" x-model="deleteId">
                <div class="flex justify-end space-x-2">
                   <button type="button" @click="isDeleteModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                   <button type="submit" name="hapus_barang" class="px-4 py-2 bg-red-600 text-white rounded-lg">Ya, Hapus</button>
               </div>
            </form>
         </div>
    </div>

</div>

<?php
// 5. Muat footer
require '../template/footer.php';
?>