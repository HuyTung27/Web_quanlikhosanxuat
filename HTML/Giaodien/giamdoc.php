<?php session_start(); ?>
<?php
include '../Chucnang/auth.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Giám đốc</title>
    <link rel="stylesheet" href="../../CSS/index.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
</head>
<header>
      <h1>Trang chủ</h1>
    </header>

<body>
    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>
        <main>
            <div class="banner">
                <h2>Xin chào, <?= $_SESSION['user']['Ten'] ?>! 👋</h2>
                <p>Chức vụ: <strong><?= $_SESSION['user']['ChucVu'] ?></strong></p>
            </div>
            <p>Nội dung dành cho Giám đốc </p>
        </main>
    </div>
</body>
</html>