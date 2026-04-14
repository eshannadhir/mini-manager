<?php
// Function untuk membaca data
function readData()
{
    // nama file untuk menyimpan data
    $file = "inventory.json";

    // Cek file json apakah sudah ada
    if (!file_exists($file)) {
        // jika belum ada, maka membuat file baru dengan isi array kosong
        file_put_contents($file, json_encode([]));
    }

    // Membaca data dari inventory.json disimpan ke variabel $data
    $data = file_get_contents($file);

    // mengembalikan nilai berbentuk array dari object
    return json_decode($data, true);
}

// Function untuk menyimpan data
function saveData($data)
{
    //menyimpan isi array ke inventory.json
    file_put_contents(
        "inventory.json",
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
}

// menampung error validasi input
$errors = [];

// mencek apakah ada tombol tambah
if (isset($_POST['tambah'])) {
    // ambil semua nilai di dalam input
    $nama = $_POST["nama"];
    $deskripsi = $_POST["deskripsi"];
    $foto = $_POST["foto"];
    $kategori = $_POST["kategori"];
    $deadline = $_POST["deadline"]; 

    // validasi input nama tugas
    if ($nama == "") {
        $errors[] = "Nama perangkat wajib diisi.";
    }

    //validasi input deskripsi
    if ($deskripsi == "") {
        $errors[] = "deskripsi wajib diisi."; 
    }

    // validasi deadline
    if ($deadline == "") {
        $errors[] = "Deadline wajib diisi.";
    }

    // validasi input untuk url foto
    if ($foto == "") {
        $errors[] = "Link gambar wajib diisi.";
    } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
        $errors[] = "format url tidak valid.";
    } else {
        // validasi ekstensi file gambar
        $allowedExtensions = ["jpg"];

        // Mengambil ekstensi file dari URL str
        $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));

        // mencek apakah ekstensi file termasuk dalam daftar ekstensi yang diizinkan
        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "URL harus berupa file gambar .jpg.";
        }
    }

    // jika tidak ada error, maka data akan disimpan
    if (empty($errors)) {
        // panggil function readData
        $data = readData();

        // menambahkan data baru ke dalam array $data
        $data[] = [
            "id" => time(), // membuat id berdasarkan waktu
            "nama" => $nama,
            "deskripsi" => $deskripsi,
            "foto" => $foto,
            "kategori" => $kategori,
            "deadline" => $deadline // simpan deadline
        ];

        // simpan data
        saveData($data);
        header("Location: index.php");
        exit();
    }
}

// Cek apakah ada parameter hapus di URL
if (isset($_GET['hapus'])) {

    //mengammbil id dari parameter hapus
    $id = $_GET['hapus'];

    // memanggil semua data dari inventory.json
    $data = readData();

    //filter data: ambil semua data kecuali id nya sama dengan id yng di hapus
    $data = array_filter($data, function ($item) use ($id) {
        return $item["id"] != $id;
    });

    // menyimpan data yang sudah di filter dan kembali ke halamab index.php
    saveData(array_values($data));
    header("Location: index.php");
    exit;
}

// membaca data untuk di tampilkan di halaman
$data = readData();
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mini Task Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

    <div class="container py-5">
        <h1>mini task manager</h1>

        <div class="card mb-4">
            <div class="card-body">

                <!-- Menampilkan pesan validasi error -->
                <?php if (!empty($errors)) : ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <!-- menampilkan error satu persatu -->
                            <?php foreach ($errors as $error) : ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="post">
                    <div class="mb-3">
                        <input type="text" name="nama" class="form-control" placeholder="Nama tugas">
                    </div>
                    <div class="mb-3">
                        <input type="text" name="deskripsi" class="form-control" placeholder="Deskripsi">
                    </div>
                    <div class="mb-3">
                        <input type="text" name="foto" class="form-control" placeholder="Link gambar .jpg">
                    </div>

                    <!-- input deadline -->
                    <div class="mb-3">
                        <input type="datetime-local" name="deadline" class="form-control">
                    </div>

                    <div class="mb-3">
                        <select name="kategori" class="form-select">
                            <option value="sekolah">Sekolah</option>
                            <option value="pribadi">Pribadi</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>

                    <button type="submit" name="tambah" class="btn btn-md btn-primary">simpan</button>
                </form>
            </div>
        </div>

        <div class="text-center mb-4">
            <button class="btn btn-primary filter-btn" data-filter="semua">Semua</button>
            <button class="btn btn-primary filter-btn" data-filter="sekolah">Sekolah</button>
            <button class="btn btn-primary filter-btn" data-filter="pribadi">Pribadi</button>
            <button class="btn btn-primary filter-btn" data-filter="lainnya">Lainnya</button>
        </div>

        <div class="row">

            <!-- me loop semua data perangkat -->
            <?php foreach ($data as $item): ?>

                <?php
                // cek apakah deadline ada (untuk menghindari error data lama)
                $sekarang = time();
                $deadlineTime = isset($item["deadline"]) ? strtotime($item["deadline"]) : null;
                $terlambat = $deadlineTime ? ($sekarang > $deadlineTime) : false;
                ?>

                <!-- kolom card -->
                <div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">
                    <div class="card h-100 shadow-md">

                        <!-- menampilkan gambar jpg yang di di input kan -->
                        <img src="<?= $item["foto"] ?>" style="height: 200px; object-fit: cover;" />

                        <div class="card-body text-center">

                            <!-- menampilkan nama tugas -->
                            <h5 class="card-title"><?= $item["nama"] ?></h5>
                            <p class="card-text"><?= $item["deskripsi"] ?></p>

                            <!-- menampilkan deadline -->
                            <p>
                                <strong>Deadline:</strong>
                                <?= isset($item["deadline"]) ? date("d-m-Y H:i", strtotime($item["deadline"])) : "Belum ada deadline" ?>
                            </p>

                            <!-- status deadline -->
                            <?php if (isset($item["deadline"])): ?>
                                <p class="btn btn-sm <?= $terlambat ? "btn-danger" : "btn-success" ?>">
                                    <?= $terlambat ? "Terlambat" : "On Time" ?>
                                </p>
                            <?php else: ?>
                                <p class="btn btn-sm btn-secondary">No Deadline</p>
                            <?php endif; ?>

                            <br>

                            <p class="mb-1 btn btn-sm <?= $item["kategori"] === "sekolah" ? "btn-success" : ($item["kategori"] === "pribadi" ? "btn-primary" : "btn-warning") ?>">
                                <?= $item["kategori"] ?>
                            </p><br>

                            <!-- tombol hapus -->
                            <a href="?hapus=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
                                onclick="return confirm('Apakah Anda yakin ingin menghapus item ini?')">
                                Hapus
                            </a>
                        </div>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        //mengambil semua tombol dengan class filter-btn
        document.querySelectorAll(".filter-btn").forEach((button) => {

            // tombol di klik
            button.addEventListener("click", function() {

                // mengambil nilai filter dari data-filter pada tombol yang di klik
                let kategori = this.dataset.filter;

                // mengambil semua elemen dengan class card-item untuk di filter
                document.querySelectorAll(".card-item").forEach((card) => {

                    // menampilkan card jika filter = semua atau kategori card sama
                    if (kategori === "semua" || card.dataset.kategori === kategori) {
                        card.style.display = "block";
                    } else {
                        // untuk meyembunyikan card yang tidak cocok
                        card.style.display = "none";
                    }
                });
            });
        });
    </script>

</body>

</html>