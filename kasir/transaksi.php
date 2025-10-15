<?php
// kasir/transaksi.php (Versi Final dengan Kode Otomatis)

// 1. Muat file-file yang dibutuhkan
require '../config.php';

// Keamanan: Pastikan yang akses adalah Kasir atau Admin
if (!isset($_SESSION['id_user']) || !in_array($_SESSION['role'], ['kasir', 'admin'])) {
    header("Location: ../auth/login.php");
    exit();
}

// FUNGSI BARU: Untuk membuat kode transaksi otomatis (TRM001, TRK001, dst.)
function generateTransactionCode($conn, $status) {
    $prefix = ($status == 'masuk') ? 'TRM' : 'TRK';
    $query = "SELECT MAX(kode_transaksi) as max_kode FROM transaksi WHERE kode_transaksi LIKE ?";
    $stmt = $conn->prepare($query);
    $like_prefix = $prefix . '%';
    $stmt->bind_param("s", $like_prefix);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $max_kode = $result['max_kode'];

    if ($max_kode) {
        $nomor_lama = (int) substr($max_kode, 3);
        $nomor_baru = $nomor_lama + 1;
    } else {
        $nomor_baru = 1; // Jika ini transaksi pertama untuk jenis ini
    }

    // Format nomor menjadi 3 digit dengan angka nol di depan (001, 002, ..., 010, dst.)
    $kode_baru = $prefix . sprintf("%03d", $nomor_baru);
    return $kode_baru;
}

// 2. Handler untuk request AJAX (Detail & Edit)
if (isset($_GET['action']) && $_GET['action'] == 'get_transaction_data') {
    if (isset($_GET['kode'])) {
        $kode_transaksi = $_GET['kode'];
        
        $header_stmt = $conn->prepare("SELECT * FROM transaksi WHERE kode_transaksi = ?");
        $header_stmt->bind_param("s", $kode_transaksi);
        $header_stmt->execute();
        $header = $header_stmt->get_result()->fetch_assoc();

        $detail_stmt = $conn->prepare("
            SELECT td.id_barang as id, td.jumlah, b.nama_barang as name 
            FROM transaksi_detail td 
            JOIN barang b ON td.id_barang = b.id_barang
            WHERE td.id_transaksi = ?
        ");
        $detail_stmt->bind_param("i", $header['id_transaksi']);
        $detail_stmt->execute();
        $result = $detail_stmt->get_result();
        $details = [];
        while ($row = $result->fetch_assoc()) {
            $details[] = ['id' => $row['id'], 'name' => $row['name'], 'qty' => $row['jumlah']];
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'header' => $header, 'details' => $details]);
        exit();
    }
}

// 3. Logika untuk memproses form POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn->begin_transaction();
    try {
        // Aksi TAMBAH TRANSAKSI
        if (isset($_POST['tambah_transaksi'])) {
            $status = $_POST['status'];
            $id_user = $_SESSION['id_user'];
            $tgl_transaksi = date('Y-m-d H:i:s');
            
            $kode_transaksi = generateTransactionCode($conn, $status);

            $stmt_transaksi = $conn->prepare("INSERT INTO transaksi (kode_transaksi, tgl_transaksi, status, id_user) VALUES (?, ?, ?, ?)");
            $stmt_transaksi->bind_param("sssi", $kode_transaksi, $tgl_transaksi, $status, $id_user);
            $stmt_transaksi->execute();
            $last_transaksi_id = $conn->insert_id;

            $items = json_decode($_POST['items'], true);
            foreach ($items as $item) {
                $id_barang = (int)$item['id'];
                $jumlah = (int)$item['qty'];
                
                $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (id_transaksi, id_barang, jumlah, subtotal) VALUES (?, ?, ?, 0)");
                $stmt_detail->bind_param("iii", $last_transaksi_id, $id_barang, $jumlah);
                $stmt_detail->execute();

                $op = ($status == 'masuk') ? '+' : '-';
                $stmt_stok = $conn->prepare("UPDATE barang SET stok = stok {$op} ? WHERE id_barang = ?");
                $stmt_stok->bind_param("ii", $jumlah, $id_barang);
                $stmt_stok->execute();
            }
        }

        // Aksi EDIT TRANSAKSI
        if (isset($_POST['edit_transaksi'])) {
            $kode_transaksi = $_POST['kode_transaksi'];
            $status_baru = $_POST['status'];
            $items_baru = json_decode($_POST['items'], true);

            $stmt_get_id = $conn->prepare("SELECT id_transaksi FROM transaksi WHERE kode_transaksi = ?");
            $stmt_get_id->bind_param("s", $kode_transaksi);
            $stmt_get_id->execute();
            $transaksi_id = $stmt_get_id->get_result()->fetch_assoc()['id_transaksi'];

            $stmt_get_old = $conn->prepare("SELECT td.id_barang, td.jumlah, t.status FROM transaksi_detail td JOIN transaksi t ON td.id_transaksi = t.id_transaksi WHERE t.id_transaksi = ?");
            $stmt_get_old->bind_param("i", $transaksi_id);
            $stmt_get_old->execute();
            $details_result = $stmt_get_old->get_result();
            while ($item_lama = $details_result->fetch_assoc()) {
                $op_revert = ($item_lama['status'] == 'masuk') ? '-' : '+';
                $stmt_revert = $conn->prepare("UPDATE barang SET stok = stok {$op_revert} ? WHERE id_barang = ?");
                $stmt_revert->bind_param("ii", $item_lama['jumlah'], $item_lama['id_barang']);
                $stmt_revert->execute();
            }

            $stmt_delete_details = $conn->prepare("DELETE FROM transaksi_detail WHERE id_transaksi = ?");
            $stmt_delete_details->bind_param("i", $transaksi_id);
            $stmt_delete_details->execute();

            $stmt_update_header = $conn->prepare("UPDATE transaksi SET status = ? WHERE id_transaksi = ?");
            $stmt_update_header->bind_param("si", $status_baru, $transaksi_id);
            $stmt_update_header->execute();

            foreach ($items_baru as $item) {
                $id_barang = (int)$item['id'];
                $jumlah = (int)$item['qty'];
                $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (id_transaksi, id_barang, jumlah, subtotal) VALUES (?, ?, ?, 0)");
                $stmt_detail->bind_param("iii", $transaksi_id, $id_barang, $jumlah);
                $stmt_detail->execute();

                $op_apply = ($status_baru == 'masuk') ? '+' : '-';
                $stmt_stok = $conn->prepare("UPDATE barang SET stok = stok {$op_apply} ? WHERE id_barang = ?");
                $stmt_stok->bind_param("ii", $jumlah, $id_barang);
                $stmt_stok->execute();
            }
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
    }

    header("Location: transaksi.php");
    exit();
}

// 4. Ambil data untuk ditampilkan
$data_transaksi = mysqli_query($conn, "SELECT t.*, l.nama_user FROM transaksi t JOIN login l ON t.id_user = l.id_user ORDER BY t.tgl_transaksi DESC LIMIT 20");
$data_barang = mysqli_query($conn, "SELECT id_barang, nama_barang, stok FROM barang ORDER BY nama_barang ASC");
$barang_array = [];
while($row = mysqli_fetch_assoc($data_barang)) {
    $barang_array[] = $row;
}
$barang_json = json_encode($barang_array);

require '../template/header.php';
require '../template/sidebar.php';
?>

<!-- Konten Halaman -->
<!-- MODIFIKASI 1: Tambahkan state 'isEditConfirmModalOpen' di x-data -->
<div x-data="transaksiApp()">

    <h3 class="text-gray-700 text-3xl font-medium mb-4">Halaman Transaksi</h3>

    <?php
    if (isset($_SESSION['error_message'])) {
        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert"><span class="block sm:inline"> ' . $_SESSION['error_message'] . '</span></div>';
        unset($_SESSION['error_message']);
    }
    ?>

    <div class="mb-4">
        <button @click="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Buat Transaksi Baru
        </button>
    </div>

    <!-- Tabel Daftar Transaksi Terakhir -->
    <div class="bg-white p-6 rounded-lg shadow-lg overflow-x-auto">
         <h4 class="font-bold mb-2">20 Transaksi Terakhir</h4>
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Kode</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Tanggal</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Status</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php while ($trx = mysqli_fetch_assoc($data_transaksi)) { ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4 font-mono text-sm"><?php echo htmlspecialchars($trx['kode_transaksi']); ?></td>
                    <td class="py-3 px-4"><?php echo date('d M Y, H:i', strtotime($trx['tgl_transaksi'])); ?></td>
                    <td class="py-3 px-4 text-center">
                        <span class="px-2 py-1 font-semibold leading-tight rounded-full <?php echo $trx['status'] == 'masuk' ? 'text-green-700 bg-green-100' : 'text-orange-700 bg-orange-100'; ?>">
                            <?php echo ucfirst($trx['status']); ?>
                        </span>
                    </td>
                    <td class="py-3 px-4 text-center space-x-2">
                        <button @click="viewDetails('<?php echo $trx['kode_transaksi']; ?>')" class="text-blue-500 hover:text-blue-700 text-sm">Detail</button>
                        <button @click="openEditModal('<?php echo $trx['kode_transaksi']; ?>')" class="text-yellow-500 hover:text-yellow-700 text-sm">Edit</button>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Tambah/Edit Transaksi -->
    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
        <div @click.away="isModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl max-h-[90vh] flex flex-col">
            <h3 class="text-lg font-bold mb-4" x-text="modalTitle"></h3>
            <!-- MODIFIKASI 2: Beri id pada form -->
            <form method="POST" action="transaksi.php" id="transaksiForm" class="flex-grow flex flex-col">
                <input type="hidden" name="items" :value="JSON.stringify(items.map(item => ({id: item.id, qty: item.qty})))">
                <input type="hidden" name="kode_transaksi" x-model="editKode">

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Jenis Transaksi</label>
                    <select name="status" x-model="status" class="shadow border rounded w-full py-2 px-3" required>
                        <option value="keluar">Barang Keluar</option>
                        <option value="masuk">Barang Masuk</option>
                    </select>
                </div>
                
                <div class="border rounded p-4 mb-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 text-sm font-bold mb-2">Pilih Barang</label>
                            <select x-model="selectedBarangId" class="shadow border rounded w-full py-2 px-3">
                                <option value="">-- Pilih Barang --</option>
                                <template x-for="barang in availableBarang" :key="barang.id_barang">
                                    <option :value="barang.id_barang" x-text="barang.nama_barang + ' (Stok: ' + barang.stok + ')'"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Jumlah</label>
                            <input type="number" x-model.number="quantity" min="1" class="shadow border rounded w-full py-2 px-3">
                        </div>
                    </div>
                    <button type="button" @click="addItem" class="mt-3 bg-gray-700 hover:bg-gray-800 text-white font-bold py-2 px-4 rounded-lg w-full">Tambah ke Daftar</button>
                </div>
                <div class="flex-grow border rounded h-40 overflow-y-auto p-2 mb-4">
                    <template x-if="items.length === 0">
                        <p class="text-center text-gray-500 py-4">Belum ada barang.</p>
                    </template>
                    <table class="min-w-full">
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td x-text="item.name" class="py-1"></td>
                                <td x-text="'x ' + item.qty" class="py-1 text-right"></td>
                                <td class="py-1 text-right w-16">
                                    <button type="button" @click="removeItem(index)" class="text-red-500 text-xs">Hapus</button>
                                </td>
                            </tr>
                        </template>
                    </table>
                </div>
                <div class="mt-auto pt-4 flex justify-end space-x-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" name="tambah_transaksi" x-show="!editKode" class="px-4 py-2 bg-blue-600 text-white rounded-lg" :disabled="items.length === 0">Simpan Transaksi</button>
                    <!-- MODIFIKASI 3: Ubah tombol Update agar memanggil modal konfirmasi -->
                    <button type="button" @click.prevent="isEditConfirmModalOpen = true" x-show="editKode" class="px-4 py-2 bg-yellow-500 text-white rounded-lg" :disabled="items.length === 0">Update Transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODIFIKASI 4: Buat modal baru untuk konfirmasi edit -->
    <!-- Modal Konfirmasi Edit -->
    <div x-show="isEditConfirmModalOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isEditConfirmModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Perubahan</h3>
            <p class="mt-2 text-sm text-gray-600">Apakah Anda yakin ingin mengubah transaksi ini?</p>
            <div class="mt-4 flex justify-end space-x-2">
                <button type="button" @click="isEditConfirmModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                <!-- Tombol ini men-submit form utama dengan id 'transaksiForm' -->
                <button type="submit" name="edit_transaksi" form="transaksiForm" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Ya, Ubah</button>
            </div>
         </div>
    </div>

    <!-- Modal Detail Transaksi -->
    <div x-show="isDetailModalOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-black bg-opacity-50" x-transition>
        <div @click.away="isDetailModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
            <div id="struk">
                <h3 class="text-lg font-bold mb-2 text-center">Detail Transaksi</h3>
                <p class="text-center text-xs font-mono" x-text="detailData.kode_transaksi"></p>
                <hr class="my-3">
                <table class="min-w-full text-sm">
                    <thead><tr><th class="text-left">Barang</th><th class="text-right">Jumlah</th></tr></thead>
                    <tbody>
                        <template x-for="item in detailData.items" :key="item.id">
                            <tr>
                                <td x-text="item.name"></td>
                                <td class="text-right" x-text="item.qty"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <hr class="my-3">
                <p class="text-xs text-center">Dicatat oleh: <?php echo htmlspecialchars($_SESSION['nama_user']); ?><br><?php echo date('d M Y H:i:s'); ?></p>
            </div>
            <div class="mt-6 flex justify-end space-x-2">
                <button @click="printStruk()" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm">Cetak</button>
                <button @click="isDetailModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function transaksiApp() {
    return {
        isModalOpen: false,
        isDetailModalOpen: false,
        isEditConfirmModalOpen: false, // MODIFIKASI 5: Tambahkan state di script
        modalTitle: 'Buat Transaksi Baru',
        editKode: null,
        detailData: { kode_transaksi: '', items: [] },
        status: 'keluar',
        items: [],
        allBarang: <?php echo $barang_json; ?>,
        selectedBarangId: '',
        quantity: 1,

        openModal() {
            this.isModalOpen = true;
            this.modalTitle = 'Buat Transaksi Baru';
            this.editKode = null;
            this.items = [];
            this.status = 'keluar';
        },
        
        async openEditModal(kode) {
            try {
                const response = await fetch(`transaksi.php?action=get_transaction_data&kode=${kode}`);
                const data = await response.json();
                if (data.success) {
                    this.modalTitle = 'Edit Transaksi';
                    this.editKode = kode;
                    this.status = data.header.status;
                    this.items = data.details;
                    this.isModalOpen = true;
                } else {
                    alert('Gagal memuat data transaksi untuk diedit.');
                }
            } catch (error) {
                alert('Terjadi kesalahan saat mengambil data.');
            }
        },

        async viewDetails(kode) {
            this.isDetailModalOpen = true;
            this.detailData = { kode_transaksi: kode, items: [] };
            try {
                const response = await fetch(`transaksi.php?action=get_transaction_data&kode=${kode}`);
                const data = await response.json();
                if (data.success) {
                    this.detailData.items = data.details;
                }
            } catch (error) {
                alert('Gagal memuat detail transaksi.');
            }
        },

        get availableBarang() {
            const addedIds = this.items.map(item => item.id);
            return this.allBarang.filter(barang => !addedIds.includes(parseInt(barang.id_barang)));
        },
        addItem() {
            if (!this.selectedBarangId || this.quantity <= 0) return;
            const barang = this.allBarang.find(b => b.id_barang == this.selectedBarangId);
            if (this.status === 'keluar' && this.quantity > parseInt(barang.stok)) {
                alert(`Stok tidak mencukupi! Stok ${barang.nama_barang} saat ini: ${barang.stok}.`);
                return;
            }
            this.items.push({ id: parseInt(barang.id_barang), name: barang.nama_barang, qty: this.quantity });
            this.selectedBarangId = '';
            this.quantity = 1;
        },
        removeItem(index) { this.items.splice(index, 1); },
        
        printStruk() {
            let strukToPrint = document.getElementById('struk').innerHTML;
            let newWin = window.open("");
            newWin.document.write('<html><head><title>Struk</title><style>body{font-family:monospace;font-size:10pt;} table{width:100%;} hr{border:none;border-top:1px dashed #000;}</style></head><body>' + strukToPrint + '</body></html>');
            newWin.print();
            newWin.close();
        }
    }
}
</script>

<?php
require '../template/footer.php';
?>