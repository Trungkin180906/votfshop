<?php
/**
 * Kết nối CSDL bằng PDO (dùng chung một kết nối cho cả request).
 * PDO + prepared statement giúp chống SQL Injection.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<div style="font-family:sans-serif;max-width:640px;margin:60px auto;line-height:1.6">'
                . '<h2>Không kết nối được cơ sở dữ liệu</h2>'
                . '<p>Hãy kiểm tra: MySQL trong XAMPP đã bật chưa, đã import file <b>database/voltshop.sql</b> chưa, '
                . 'và thông tin trong <b>config/config.php</b> có đúng không.</p>'
                . '<p style="color:#888">Chi tiết: ' . htmlspecialchars($ex->getMessage()) . '</p></div>';
            exit;
        }
    }
    return $pdo;
}

/** Chạy câu truy vấn có tham số và trả về PDOStatement */
function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Lấy một dòng */
function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** Lấy nhiều dòng */
function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

/** Lấy một giá trị đơn (COUNT, SUM...) */
function db_value(string $sql, array $params = [])
{
    return db_query($sql, $params)->fetchColumn();
}

/** Thêm một bản ghi, trả về id vừa thêm */
function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (:' . implode(', :', $cols) . ')';
    db_query($sql, $data);
    return (int) db()->lastInsertId();
}

/** Cập nhật bản ghi theo id */
function db_update(string $table, array $data, int $id): void
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = "`$col` = :$col";
    }
    $data['__id'] = $id;
    db_query('UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE id = :__id', $data);
}
