<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "lw_db";

// 1. Koneksi ke MySQL server (tanpa pilih database dulu)
$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Koneksi MySQL gagal: " . mysqli_connect_error());
}

// 2. Buat database jika belum ada, lalu pilih databasenya
mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$db`");
mysqli_select_db($conn, $db);
mysqli_set_charset($conn, "utf8mb4");

// 3. Buat 6 Tabel sesuai ERD
$queries = [
    "CREATE TABLE IF NOT EXISTS Users (
        userID INT(10) AUTO_INCREMENT PRIMARY KEY,
        userName VARCHAR(100) NOT NULL UNIQUE,
        userEmail VARCHAR(100) NOT NULL UNIQUE,
        userPassword VARCHAR(100) NOT NULL,
        userRole VARCHAR(20) NOT NULL DEFAULT 'Member'
    )",
    "CREATE TABLE IF NOT EXISTS Brands (
        brandID INT(10) AUTO_INCREMENT PRIMARY KEY,
        brandName VARCHAR(100) NOT NULL,
        brandOrigin VARCHAR(100) NOT NULL
    )",
    "CREATE TABLE IF NOT EXISTS Products (
        productID INT(10) AUTO_INCREMENT PRIMARY KEY,
        brandID INT(10) NOT NULL,
        productName VARCHAR(100) NOT NULL,
        productDescription VARCHAR(255) NULL,
        productPrice INT(10) NOT NULL,
        productStock INT(10) NOT NULL,
        productImage VARCHAR(255) NOT NULL,
        FOREIGN KEY (brandID) REFERENCES Brands(brandID)
    )",
    "CREATE TABLE IF NOT EXISTS Carts (
        userID INT(10) NOT NULL,
        productID INT(10) NOT NULL,
        quantity INT(10) NOT NULL,
        PRIMARY KEY (userID, productID),
        FOREIGN KEY (userID) REFERENCES Users(userID) ON DELETE CASCADE,
        FOREIGN KEY (productID) REFERENCES Products(productID) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS Transactions (
        transactionID INT(10) AUTO_INCREMENT PRIMARY KEY,
        userID INT(10) NOT NULL,
        transactionDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        totalAmount INT(10) NOT NULL,
        shippingAddress VARCHAR(255) NOT NULL,
        FOREIGN KEY (userID) REFERENCES Users(userID)
    )",
    "CREATE TABLE IF NOT EXISTS TransactionDetails (
        transactionID INT(10) NOT NULL,
        productID INT(10) NOT NULL,
        quantity INT(10) NOT NULL,
        subtotalPrice INT(10) NOT NULL,
        PRIMARY KEY (transactionID, productID),
        FOREIGN KEY (transactionID) REFERENCES Transactions(transactionID) ON DELETE CASCADE,
        FOREIGN KEY (productID) REFERENCES Products(productID)
    )"
];

foreach ($queries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        die("Error creating table: " . mysqli_error($conn));
    }
}

// 4. Insert Dummy Data hanya jika tabel Users masih kosong (aman kalau di-run berkali-kali)
$cekUser = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Users"))['total'];

if ($cekUser == 0) {
    mysqli_query($conn, "INSERT INTO Users (userName, userEmail, userPassword, userRole) VALUES
        ('AdminLW', 'admin@gmail.com', 'admin123', 'Admin'),
        ('AraMember', 'ara@gmail.com', 'member123', 'Member')
    ");

    mysqli_query($conn, "INSERT INTO Brands (brandName, brandOrigin) VALUES
        ('GIORGIO ARMANI', 'Italy'),
        ('YVES SAINT LAURENT', 'France'),
        ('KHADLAJ', 'UAE'),
        ('MAUBOUSSIN', 'France'),
        ('WOMEN''SECRET', 'Spain'),
        ('MARYAJ', 'UAE'),
        ('ZIMAYA', 'UAE')
    ");

    mysqli_query($conn, "INSERT INTO Products (brandID, productName, productDescription, productPrice, productStock, productImage) VALUES
        (1, 'Giorgio Armani Stronger With You Powerfully EDP 100 ml', 'Parfum elegan dengan aroma kuat dan maskulin, cocok untuk pria modern.', 1970000, 50, 'armani_swy.jpg'),
        (2, 'Yves Saint Laurent MYSLF Gift Set EDP 100 ml + 10 ml', 'Aroma floral woody modern yang segar dan tahan lama.', 2450000, 30, 'ysl_myslf.jpg'),
        (3, 'Khadlaj Island Dreams Extrait de Parfum 100 ml', 'Aroma tropis hangat dengan sentuhan amber dan vanilla.', 430000, 42, 'khadlaj_island_dreams.jpg'),
        (3, 'Khadlaj Aura Crisp Flower EDP 100 ml', 'Wangi bunga segar dan lembut untuk pemakaian sehari-hari.', 300000, 40, 'khadlaj_aura.jpg'),
        (4, 'Mauboussin Star Cherie EDP 90 ml + Free 20 ml Miniature', 'Aroma manis elegan berpadu sentuhan cherry dan musk.', 2250000, 25, 'mauboussin_star.jpg'),
        (5, 'Women''Secret Intimate EDP 100 ml Free Miniature', 'Aroma feminin lembut dengan nuansa floral dan almond.', 850000, 35, 'womensecret_intimate.jpg'),
        (6, 'Maryaj Red Force 100 ml', 'Aroma spicy segar dan energik untuk aktivitas harian.', 420000, 45, 'maryaj_red_force.jpg'),
        (7, 'Zimaya Mazaaj Rhythm EDP 100 ml', 'Aroma dinamis yang menyatu dengan ritme modern.', 510000, 47, 'zimaya_mazaaj.jpg')
    ");

    mysqli_query($conn, "INSERT INTO Transactions (userID, transactionDate, totalAmount, shippingAddress) VALUES
        (2, '2026-04-29 10:06:00', 3740000, 'Jl. Kebon Jeruk Raya No. 27, Jakarta Barat')
    ");

    mysqli_query($conn, "INSERT INTO TransactionDetails (transactionID, productID, quantity, subtotalPrice) VALUES
        (1, 2, 1, 2450000),
        (1, 3, 3, 1290000)
    ");
}

echo "<h3>Database 'lw_db', 6 tables, and dummy data are ready!</h3>";
echo "<p><a href='index.php'>Go to Home Page</a></p>";
?>