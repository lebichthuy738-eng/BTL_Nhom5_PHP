<?php
/** MODULE A - Model tài khoản. */
class User
{
    public static function all(): array
    {
        return Database::all('SELECT id,name,username,role,phone,email,active,created_at FROM users ORDER BY id');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id=?', [$id]);
    }

    public static function isValidUsername(string $u): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_.@-]{1,50}$/', $u);
    }

    public static function findByUsername(string $u): ?array
    {
        if (!self::isValidUsername($u)) return null;
        return Database::one('SELECT * FROM users WHERE username=?', [$u]);
    }

    public static function usernameTaken(string $u, int $exceptId = 0): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM users WHERE username=? AND id<>?', [$u, $exceptId]);
    }

    public static function create(array $d): int
    {
        return Database::insert(
            'INSERT INTO users (name,username,password,role,phone,email,recovery_pin,security_question,security_answer,active)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$d['name'], $d['username'], password_hash($d['password'], PASSWORD_BCRYPT), 'cashier',
             $d['phone'] ?: null, $d['email'] ?: null,
             password_hash($d['pin'], PASSWORD_BCRYPT), $d['question'],
             password_hash(mb_strtolower(trim($d['answer'])), PASSWORD_BCRYPT), 1]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::exec('UPDATE users SET name=?, phone=?, email=?, security_question=? WHERE id=?',
            [$d['name'], $d['phone'] ?: null, $d['email'] ?: null, $d['question'], $id]);
        if ($d['answer'] !== '') {
            Database::exec('UPDATE users SET security_answer=? WHERE id=?',
                [password_hash(mb_strtolower(trim($d['answer'])), PASSWORD_BCRYPT), $id]);
        }
        if ($d['password'] !== '') {
            Database::exec('UPDATE users SET password=? WHERE id=?', [password_hash($d['password'], PASSWORD_BCRYPT), $id]);
        }
        if ($d['pin'] !== '') {
            Database::exec('UPDATE users SET recovery_pin=? WHERE id=?', [password_hash($d['pin'], PASSWORD_BCRYPT), $id]);
        }
    }

    public static function setActive(int $id, int $active): void
    {
        Database::exec('UPDATE users SET active=? WHERE id=?', [$active, $id]);
    }

    public static function setPassword(int $id, string $pw): void
    {
        Database::exec('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_BCRYPT), $id]);
    }

    /** Tài khoản đã phát sinh dữ liệu giao dịch thì không được xóa. */
    public static function hasTransactions(int $id): bool
    {
        return (bool) Database::value(
            'SELECT (SELECT COUNT(*) FROM sales WHERE user_id=?) + (SELECT COUNT(*) FROM purchase_orders WHERE user_id=?)
                   + (SELECT COUNT(*) FROM stock_movements WHERE user_id=?)', [$id, $id, $id]);
    }

    public static function delete(int $id): void
    {
        Database::exec("DELETE FROM users WHERE id<>? AND role<>'admin'", [$id]);
    }
}
