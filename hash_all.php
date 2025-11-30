<?php
$koneksi = mysqli_connect("localhost", "root", "", "pp_db"); // ganti dbmu sesuai punya lu

// Ambil semua user yang passwordnya belum hash (panjang < 50)
$query = mysqli_query($koneksi, "SELECT id, password FROM users");
$updated = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $id = $row['id'];
    $pass = $row['password'];

    // cek kalau password belum di-hash (masih pendek)
    if (strlen($pass) < 50) {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);

        // update ke DB
        mysqli_query(
            $koneksi,
            "UPDATE users SET password = '$hashed' WHERE id = $id"
        );

        $updated++;
    }
}

echo "DONE. Total password yang berhasil di-hash: $updated";
