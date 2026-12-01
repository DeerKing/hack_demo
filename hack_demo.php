<?php
// Classroom-only security lab. Restrict requests to loopback clients.
session_start();

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
$allowedHosts = ['localhost', '127.0.0.1'];
$allowedAddresses = ['127.0.0.1', '::1'];

if (!in_array($remoteAddress, $allowedAddresses, true) || !in_array($host, $allowedHosts, true)) {
    http_response_code(403);
    exit('Lab chỉ chạy qua localhost/127.0.0.1.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$db = new mysqli('127.0.0.1', 'root', '', 'hack_lab');

if ($db->connect_errno) {
    http_response_code(500);
    $errorMessage = htmlspecialchars($db->connect_error, ENT_QUOTES, 'UTF-8');
    exit(
        'Không kết nối được MySQL. Hãy import hack_lab.sql và kiểm tra Laragon/MySQL đang chạy. '
        . 'Chi tiết: ' . $errorMessage
    );
}

$db->set_charset('utf8mb4');

function xss_remove($value): string
{
    //Dùng hàm này để loại bỏ XSS
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$notice = '';
$vulnerable = isset($_REQUEST['vuln']);
$userId = (int) ($_SESSION['user_id'] ?? 1);

if (isset($_GET['reset'])) {
    session_destroy();
    header('Location: hack_demo.php');
    exit;
}

// Lab 1: SQL injection. The unsafe branch deliberately concatenates user input.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($vulnerable) {
        //Chế độ sẽ bị hack, không chống SQL injection
        $sql = "SELECT id, username, full_name FROM users "
            . "WHERE username='$username' AND password='$password' LIMIT 1";
        $result = $db->query($sql);
        $user = $result ? $result->fetch_assoc() : null;

        if (!$result) {
            $notice = 'SQL lỗi: ' . $db->error;
        }
    } else {
        //Chế độ bảo mật, có chống SQL injection
        $statement = $db->prepare(
            'SELECT id, username, full_name FROM users WHERE username = ? AND password = ? LIMIT 1'
        );
        $statement->bind_param('ss', $username, $password);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement->close();
    }

    if ($user) {
        $_SESSION['user_id'] = (int) $user['id'];
        $userId = (int) $user['id'];
        $notice = 'Đăng nhập thành công: ' . $user['full_name'];
    } elseif (!$notice) {
        $notice = 'Sai tên đăng nhập hoặc mật khẩu.';
    }
}

// Lab 4: state mutation via GET, intentionally without a CSRF token.
if (isset($_GET['email'])) {
    $email = (string) $_GET['email'];
    $statement = $db->prepare('UPDATE users SET email = ? WHERE id = ?');
    $statement->bind_param('si', $email, $userId);
    $statement->execute();
    $statement->close();

    $notice = 'Email đã cập nhật thành ' . $email . ' (Lab CSRF: thao tác qua GET).';
}

$meStatement = $db->prepare(
    'SELECT id, username, full_name, email, role FROM users WHERE id = ?'
);
$meStatement->bind_param('i', $userId);
$meStatement->execute();
$currentUser = $meStatement->get_result()->fetch_assoc();
$meStatement->close();

if (!$currentUser) {
    $_SESSION['user_id'] = 1;
    header('Location: hack_demo.php');
    exit;
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WebSec Lab PHP/MySQL</title>
    <style>
        body {
            max-width: 980px;
            margin: 2rem auto;
            padding: 0 1rem;
            color: #172033;
            font: 16px system-ui, sans-serif;
        }

        header,
        .box {
            margin: 1rem 0;
            padding: 1rem;
            border: 1px solid #ccd3df;
            border-radius: 12px;
        }

        header { background: #f3f6fb; }
        code { padding: 0.15rem 0.3rem; background: #eef; }
        input, button { margin: 0.2rem; padding: 0.5rem; }
        a { color: #1457a6; }
        .warn, .mode { color: #a32626; }
        .mode { font-weight: bold; }
    </style>
</head>
<body>
    <header>
        <h1>WebSec Lab — PHP + MySQL</h1>
        <p>
            Đăng nhập:
            <b><?= xss_remove($currentUser['full_name']) ?></b>
            (<?= xss_remove($currentUser['username']) ?>, ID <?= (int) $currentUser['id'] ?>,
            <?= xss_remove($currentUser['role']) ?>)
            · <a href="hack_demo.php?reset=1">Đăng xuất/reset</a>
        </p>
        <p class="warn">
            <b>Chỉ chạy local.</b>
            Chế độ:
            <?php if ($vulnerable): ?>
                <span class="mode">VULNERABLE</span>
            <?php else: ?>
                AN TOÀN (mặc định)
            <?php endif; ?>
            . Dữ liệu trong database là giả lập.
        </p>
    </header>

    <?php if ($notice): ?>
        <p role="status"><?= xss_remove($notice) ?></p>
    <?php endif; ?>

    <section class="box">
        <h2>Chế độ demo</h2>
        <p>
            <a href="hack_demo.php">An toàn (prepared statement + output encoding)</a>
            · <a href="hack_demo.php?vuln=1">Hack (chỉ bật trong lớp)</a>
        </p>
        <p>
            Trong hack mode, đăng nhập ghép input vào SQL và kết quả tìm kiếm
            được in thô. Dùng reset để đổi lại tài khoản mặc định.
        </p>
    </section>

    <section class="box">
        <h2>Lab 1 — SQL injection trên truy vấn đăng nhập</h2>
        <p>
            Tài khoản mẫu <code>student / student123</code>. Ở Hack mode, thử
            tên <code>' OR '1'='1' #</code> và mật khẩu bất kỳ; quan sát cấu trúc query.
            Ở chế độ an toàn, input đi qua prepared statement.
        </p>
        <form method="post">
            <input name="username" placeholder="Tên đăng nhập">
            <input name="password" placeholder="Mật khẩu">
            <button name="login" value="1">Đăng nhập</button>
        </form>
        <p>
            <b>Phòng thủ:</b> prepared statements; lưu mật khẩu bằng password hashing
            (dữ liệu lab để plaintext cho dễ quan sát); giới hạn thử đăng nhập.
        </p>
    </section>

    <section class="box">
        <h2>Lab 2 — IDOR / thiếu kiểm tra quyền</h2>
        <p>
            Hồ sơ:
            <a href="?page=profile&amp;id=1<?= $vulnerable ? '&amp;vuln=1' : '' ?>">ID 1</a>
            · <a href="?page=profile&amp;id=2<?= $vulnerable ? '&amp;vuln=1' : '' ?>">ID 2</a>
            · <a href="?page=profile&amp;id=3<?= $vulnerable ? '&amp;vuln=1' : '' ?>">ID 3</a>.
        </p>

        <?php if (($_GET['page'] ?? '') === 'profile'): ?>
            <?php
            $profileId = (int) ($_GET['id'] ?? 0);
            $profileStatement = $db->prepare(
                'SELECT id, full_name, email, role FROM users WHERE id = ?'
            );
            $profileStatement->bind_param('i', $profileId);
            $profileStatement->execute();
            $profile = $profileStatement->get_result()->fetch_assoc();
            $profileStatement->close();
            ?>

            <?php if ($profile): ?>
                <p>
                    Hồ sơ: <?= xss_remove($profile['full_name']) ?> —
                    <?= xss_remove($profile['email']) ?> — <?= xss_remove($profile['role']) ?>
                </p>
            <?php else: ?>
                <p>Không tìm thấy.</p>
            <?php endif; ?>
        <?php endif; ?>

        <p>
            Ứng dụng cố ý cho phép đọc hồ sơ mọi ID.
            <b>Phòng thủ:</b> kiểm tra quyền trên từng đối tượng ở server.
        </p>
    </section>

    <section class="box">
        <h2>Lab 3 — Reflected XSS qua tìm kiếm</h2>
        <form method="get">
            <input type="hidden" name="page" value="search">
            <?php if ($vulnerable): ?>
                <input type="hidden" name="vuln" value="1">
            <?php endif; ?>
            <input name="q" placeholder="Tìm sản phẩm" value="<?= xss_remove($_GET['q'] ?? '') ?>">
            <button>Tìm</button>
        </form>

        <?php if (isset($_GET['q'])): ?>
            <?php $query = (string) $_GET['q']; ?>
            <p>
                Kết quả tìm kiếm cho:
                <?= $vulnerable ? $query : xss_remove($query) ?>
            </p>
            <ul>
                <?php
                $products = $db->query('SELECT name, price FROM products ORDER BY id');
                while ($product = $products->fetch_assoc()):
                ?>
                    <li>
                        <?= xss_remove($product['name']) ?> —
                        <?= number_format((float) $product['price'], 0, ',', '.') ?> ₫
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>

        <p>
            Thử chuỗi HTML/JS mẫu được gợi ý trong README.
            <b>Phòng thủ:</b> encode đầu ra theo ngữ cảnh (mặc định đã bật).
        </p>
    </section>

    <section class="box">
        <h2>Lab 4 — CSRF qua GET</h2>
        <p>
            Đổi email của tài khoản đang đăng nhập:
            <a href="?email=demo%40example.test<?= $vulnerable ? '&amp;vuln=1' : '' ?>">
                đổi sang demo@example.test
            </a>.
            Hành động thay đổi trạng thái không có CSRF token.
        </p>
        <p>
            <b>Phòng thủ:</b> POST, CSRF token, cookie SameSite và xác minh nguồn gốc request.
        </p>
    </section>

    <footer>
        <p>Chỉ dùng trên localhost với tài khoản/dữ liệu lab. Không dùng trên website thật.</p>
    </footer>
</body>
</html>
