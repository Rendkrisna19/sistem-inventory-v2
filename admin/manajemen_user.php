<?php
// admin/manajemen_user.php

require '../config.php';
// session_start(); // Pastikan session sudah dimulai di config.php atau header.php

// Logika untuk memproses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Aksi Tambah User
    if (isset($_POST['tambah_user'])) {
        $nama_user = mysqli_real_escape_string($conn, $_POST['nama_user']);
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Langsung hash password
        $role = mysqli_real_escape_string($conn, $_POST['role']);

        $query = "INSERT INTO login (nama_user, username, password, role) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssss", $nama_user, $username, $password, $role);
        mysqli_stmt_execute($stmt);
    }

    // Aksi Edit User
    if (isset($_POST['edit_user'])) {
        $id_user = (int)$_POST['id_user'];
        $nama_user = mysqli_real_escape_string($conn, $_POST['nama_user']);
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $role = mysqli_real_escape_string($conn, $_POST['role']);

        // Cek apakah password diisi atau tidak
        if (!empty($_POST['password'])) {
            // Jika diisi, update password
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query = "UPDATE login SET nama_user = ?, username = ?, password = ?, role = ? WHERE id_user = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssi", $nama_user, $username, $password, $role, $id_user);
        } else {
            // Jika kosong, jangan update password
            $query = "UPDATE login SET nama_user = ?, username = ?, role = ? WHERE id_user = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssi", $nama_user, $username, $role, $id_user);
        }
        mysqli_stmt_execute($stmt);
    }

    // Aksi Hapus User
    if (isset($_POST['hapus_user'])) {
        $id_user = (int)$_POST['id_user'];
        // Keamanan tambahan: jangan biarkan admin menghapus dirinya sendiri
        if (isset($_SESSION['id_user']) && $id_user != $_SESSION['id_user']) {
            $query = "DELETE FROM login WHERE id_user = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $id_user);
            mysqli_stmt_execute($stmt);
        }
    }
    
    header("Location: manajemen_user.php");
    exit();
}

$data_user = mysqli_query($conn, "SELECT * FROM login ORDER BY id_user DESC");
require '../template/header.php';
require '../template/sidebar.php';
?>

<div x-data="{ 
    isModalOpen: false, 
    isDeleteModalOpen: false,
    isEditConfirmModalOpen: false, 
    modalTitle: '', 
    formData: { id_user: null, nama_user: '', username: '', password: '', role: 'kasir' },
    deleteId: null
}">

    <h3 class="text-gray-700 text-3xl font-medium mb-4">Manajemen Pengguna</h3>

    <div class="mb-4">
        <button @click="isModalOpen = true; modalTitle = 'Tambah Pengguna Baru'; formData = { id_user: null, nama_user: '', username: '', password: '', role: 'kasir' };" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            Tambah Pengguna
        </button>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-lg overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-200">
                <tr>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Nama Lengkap</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Username</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Role</th>
                    <th class="text-center py-3 px-4 uppercase font-semibold text-sm">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php while ($user = mysqli_fetch_assoc($data_user)) { 
                    $user_json = htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8');
                ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($user['nama_user']); ?></td>
                    <td class="py-3 px-4"><?php echo htmlspecialchars($user['username']); ?></td>
                    <td class="py-3 px-4"><span class="px-2 py-1 font-semibold leading-tight <?php echo $user['role'] == 'admin' ? 'text-red-700 bg-red-100' : 'text-green-700 bg-green-100'; ?> rounded-full"><?php echo ucfirst($user['role']); ?></span></td>
                    <td class="py-3 px-4 text-center">
                        <button @click="isModalOpen = true; modalTitle = 'Edit Pengguna'; formData = JSON.parse('<?php echo $user_json; ?>'); formData.password = ''" class="text-yellow-500 hover:text-yellow-700 mr-3">Edit</button>
                        <?php if (isset($_SESSION['id_user']) && $user['id_user'] != $_SESSION['id_user']): // Tombol hapus tidak muncul untuk diri sendiri ?>
                        <button @click="isDeleteModalOpen = true; deleteId = <?php echo $user['id_user']; ?>" class="text-red-500 hover:text-red-700">Hapus</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
        <div @click.away="isModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-lg font-bold mb-4" x-text="modalTitle"></h3>
            <form method="POST" action="manajemen_user.php" id="userForm">
                <input type="hidden" name="id_user" x-model="formData.id_user">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="nama_user">Nama Lengkap</label>
                        <input x-model="formData.nama_user" class="shadow appearance-none border rounded w-full py-2 px-3" id="nama_user" name="nama_user" type="text" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="username">Username</label>
                        <input x-model="formData.username" class="shadow appearance-none border rounded w-full py-2 px-3" id="username" name="username" type="text" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="password">Password</label>
                    <input x-model="formData.password" class="shadow appearance-none border rounded w-full py-2 px-3" id="password" name="password" type="password" :placeholder="formData.id_user ? 'Kosongkan jika tidak ingin ganti' : 'Wajib diisi'">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="role">Role</label>
                    <select x-model="formData.role" class="shadow appearance-none border rounded w-full py-2 px-3" id="role" name="role" required>
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mt-6 flex justify-end space-x-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" x-show="!formData.id_user" name="tambah_user" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
                    <button type="button" @click.prevent="isEditConfirmModalOpen = true" x-show="formData.id_user" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Update</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="isEditConfirmModalOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isEditConfirmModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Perubahan</h3>
            <p class="mt-2 text-sm text-gray-600">Anda yakin ingin mengubah data pengguna ini?</p>
            <div class="mt-4 flex justify-end space-x-2">
                <button type="button" @click="isEditConfirmModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                <button type="submit" name="edit_user" form="userForm" class="px-4 py-2 bg-yellow-500 text-white rounded-lg">Ya, Ubah</button>
            </div>
         </div>
    </div>


    <div x-show="isDeleteModalOpen" x-cloak class="fixed inset-0 z-30 flex items-center justify-center bg-black bg-opacity-50" x-transition>
         <div @click.away="isDeleteModalOpen = false" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-sm">
            <h3 class="text-lg font-bold">Konfirmasi Hapus</h3>
            <p class="mt-2 text-sm text-gray-600">Anda yakin ingin menghapus pengguna ini?</p>
            <form method="POST" action="manajemen_user.php" class="mt-4">
                <input type="hidden" name="id_user" x-model="deleteId">
                <div class="flex justify-end space-x-2">
                   <button type="button" @click="isDeleteModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                   <button type="submit" name="hapus_user" class="px-4 py-2 bg-red-600 text-white rounded-lg">Ya, Hapus</button>
               </div>
            </form>
         </div>
    </div>
</div>

<?php
require '../template/footer.php';
?>