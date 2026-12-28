<?php

/*
|--------------------------------------------------------------------------
| Runs before every page on Vercel. Not used by XAMPP.
|--------------------------------------------------------------------------
| 1. Connects with the project's environment variables.
| 2. Keeps logins and carts in the database, because Vercel starts and
|    stops copies of the site and their files do not last.
|
| Variables: DATABASE_URL, or DB_HOST, DB_PORT, DB_USER, DB_PASSWORD and
| DB_NAME. TiDB Cloud's own TIDB_... names work too.
| DB_SSL_CA (optional): the text of your provider's CA certificate.
| DB_SSL=off (optional): only for a database on a private test network.
*/

function hostedDatabase()
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $url = parse_url((string) getenv('DATABASE_URL')) ?: [];
    $setting = function ($name, $fromUrl, $default) {
        return getenv('DB_' . $name) ?: getenv('TIDB_' . $name) ?: rawurldecode((string) $fromUrl) ?: $default;
    };
    $host = $setting('HOST', $url['host'] ?? '', '');
    $port = (int) $setting('PORT', $url['port'] ?? '', '3306');
    $user = $setting('USER', $url['user'] ?? '', '');
    $password = $setting('PASSWORD', $url['pass'] ?? '', '');
    $name = getenv('DB_NAME') ?: $setting('DATABASE', ltrim($url['path'] ?? '', '/'), 'agrihub');

    if ($host === '') {
        throw new PDOException('No database settings found in the environment variables.');
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+06:00'",
    ];

    // The connection crosses the internet, so it is encrypted and the server is checked.
    if (getenv('DB_SSL') !== 'off') {
        $ca = '/etc/ssl/certs/ca-certificates.crt';
        if (getenv('DB_SSL_CA')) {
            $ca = '/tmp/database-ca.pem';
            file_put_contents($ca, str_replace('\n', "\n", getenv('DB_SSL_CA')), LOCK_EX);
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
    }

    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, $options);
    } catch (PDOException $e) {
        if ((int) $e->getCode() !== 1049) { // 1049: the database does not exist yet
            throw $e;
        }
        $quoted = '`' . str_replace('`', '``', $name) . '`';
        $new = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $password, $options);
        $new->exec("CREATE DATABASE IF NOT EXISTS $quoted CHARACTER SET utf8mb4");
        $new->exec("USE $quoted");
        $pdo = $new;
    }

    return $pdo;
}

// Sessions in the "sessions" table. While the database is missing or not set up,
// visitors simply have an empty session and the page itself explains what to do.
class DatabaseSessions implements SessionHandlerInterface
{
    private $locks = [];

    public function open($path, $name): bool
    {
        return true;
    }

    public function read($id): string|false
    {
        try {
            // One request at a time per visitor, so two quick clicks cannot overwrite each other.
            $lock = 'agrihub_' . md5($id);
            $this->run('SELECT GET_LOCK(?, 10)', [$lock]);
            $this->locks[] = $lock;

            return (string) $this->run('SELECT data FROM sessions WHERE id = ? AND last_used > ?', [
                $id, time() - (int) ini_get('session.gc_maxlifetime'),
            ])->fetchColumn();
        } catch (PDOException $e) {
            return '';
        }
    }

    public function write($id, $data): bool
    {
        try {
            if ($data === '') {
                return $this->destroy($id);
            }
            $this->run('REPLACE INTO sessions (id, data, last_used) VALUES (?, ?, ?)', [$id, $data, time()]);
        } catch (PDOException $e) {
            error_log('AgriHub session: ' . $e->getMessage());
        }
        return true;
    }

    public function destroy($id): bool
    {
        try {
            $this->run('DELETE FROM sessions WHERE id = ?', [$id]);
        } catch (PDOException $e) {
            // Nothing is stored yet.
        }
        return true;
    }

    public function close(): bool
    {
        foreach ($this->locks as $lock) {
            try {
                $this->run('SELECT RELEASE_LOCK(?)', [$lock]);
            } catch (PDOException $e) {
                // The database releases it when the connection ends.
            }
        }
        $this->locks = [];
        return true;
    }

    public function gc($seconds): int|false
    {
        try {
            return $this->run('DELETE FROM sessions WHERE last_used < ?', [time() - $seconds])->rowCount();
        } catch (PDOException $e) {
            return false;
        }
    }

    private function run($sql, array $values)
    {
        $stmt = hostedDatabase()->prepare($sql);
        $stmt->execute($values);
        return $stmt;
    }
}

if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    ini_set('session.cookie_secure', '1');
}
session_set_save_handler(new DatabaseSessions(), true);
