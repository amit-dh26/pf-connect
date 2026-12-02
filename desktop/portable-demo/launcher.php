<?php

declare(strict_types=1);
use Illuminate\Encryption\Encrypter;

final class PFConnectDemo
{
    private array $settings;

    private array $processes = [];

    private $lock;

    private string $data;

    private string $app;

    private string $mysql;

    private string $mysqlBase;

    private string $root;

    private string $php;

    private bool $stopped = false;

    private bool $ownsLock = false;

    public function __construct(private bool $test = false)
    {
        $this->root = __DIR__;
        $this->app = $this->root.'/app';
        $this->php = PHP_BINARY;
        $this->mysqlBase = $this->root.'/runtime/mysql';
        $this->mysql = $this->mysqlBase.'/bin/mysqld.exe';
        $this->data = (getenv('LOCALAPPDATA') ?: '').'/PFConnect-Demo';
        if ($test) {
            $this->data = getenv('PFCONNECT_DEMO_TEST_DATA') ?: throw new RuntimeException('Test data directory is required.');
            $this->mysql = getenv('PFCONNECT_DEMO_TEST_MYSQL') ?: throw new RuntimeException('Test MySQL binary is required.');
            $this->mysqlBase = '/usr';
        } elseif (PHP_OS_FAMILY !== 'Windows' || ! getenv('LOCALAPPDATA')) {
            throw new RuntimeException('This demo package requires 64-bit Windows.');
        }
    }

    public static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $code, $message);
        if (! $socket) {
            throw new RuntimeException('Cannot allocate a local port: '.$message);
        }
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($address, strrpos($address, ':') + 1);
    }

    public static function writeJson(string $path, array $data): void
    {
        if (file_put_contents($path.'.tmp', json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new RuntimeException('Cannot write local settings.');
        }
        if (! rename($path.'.tmp', $path)) {
            throw new RuntimeException('Cannot save local settings.');
        }
        @chmod($path, 0600);
    }

    private function run(array $command, string $log, int $timeout = 180, ?string $cwd = null): void
    {
        $pipes = [];
        $process = proc_open($command, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $cwd ?? $this->root, null, ['bypass_shell' => true, 'create_process_group' => true]);
        if (! is_resource($process)) {
            throw new RuntimeException('Could not start '.basename($command[0]));
        }
        $deadline = time() + $timeout;
        do {
            $status = proc_get_status($process);
            if (! $status['running']) {
                proc_close($process);
                if ($status['exitcode'] !== 0) {
                    throw new RuntimeException(basename($command[0]).' failed. See '.$log);
                }

                return;
            }
            if (time() >= $deadline) {
                proc_terminate($process);
                proc_close($process);
                throw new RuntimeException('Startup timed out. See '.$log);
            }
            usleep(100000);
        } while (true);
    }

    private function spawn(string $name, array $command, ?string $cwd = null): void
    {
        $pipes = [];
        $log = $this->data.'/logs/'.$name.'.log';
        $process = proc_open($command, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $cwd ?? $this->root, null, ['bypass_shell' => true, 'create_process_group' => true]);
        if (! is_resource($process)) {
            throw new RuntimeException('Could not start '.$name);
        }
        $this->processes[$name] = $process;
    }

    private function isRunning(string $name): bool
    {
        return isset($this->processes[$name]) && proc_get_status($this->processes[$name])['running'];
    }

    private function database(bool $admin = false): PDO
    {
        return new PDO('mysql:host=127.0.0.1;port='.$this->settings['mysql_port'].';charset=utf8mb4', $admin ? 'root' : 'pfconnect', $admin ? $this->settings['admin_password'] : $this->settings['database_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
    }

    private function environment(int $port): void
    {
        $environment = [
            'APP_NAME' => 'PFConnect Demo', 'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_KEY' => $this->settings['app_key'], 'APP_URL' => 'http://127.0.0.1:'.$port,
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => (string) $this->settings['mysql_port'], 'DB_DATABASE' => 'pfconnect', 'DB_USERNAME' => 'pfconnect', 'DB_PASSWORD' => $this->settings['database_password'], 'DB_URL' => '',
            'LARAVEL_STORAGE_PATH' => $this->data.'/storage', 'APP_CONFIG_CACHE' => $this->data.'/cache/config.php', 'APP_PACKAGES_CACHE' => $this->data.'/cache/packages.php', 'APP_SERVICES_CACHE' => $this->data.'/cache/services.php', 'APP_EVENTS_CACHE' => $this->data.'/cache/events.php', 'APP_ROUTES_CACHE' => $this->data.'/cache/routes.php',
            'SESSION_DRIVER' => 'file', 'SESSION_ENCRYPT' => 'true', 'SESSION_SECURE_COOKIE' => 'false', 'SESSION_COOKIE' => 'pfconnect_demo_session', 'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'sync', 'LOG_CHANNEL' => 'single', 'LOG_LEVEL' => 'warning', 'MAIL_MAILER' => 'log',
        ];
        foreach ($environment as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }

    public function requestStop(): void
    {
        if (! is_dir($this->data)) {
            echo "PFConnect Demo is not running.\n";

            return;
        }
        file_put_contents($this->data.'/stop.request', 'stop');
        echo "Stop requested. Wait for the PFConnect window to report that it has stopped.\n";
    }

    public function start(): void
    {
        foreach (['bcmath', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'dom'] as $extension) {
            if (! extension_loaded($extension)) {
                throw new RuntimeException('PHP extension missing: '.$extension.'. See runtime/php/php.ini.');
            }
        }
        foreach (['', '/logs', '/mysql', '/cache', '/backups', '/storage/app/private', '/storage/framework/cache/data', '/storage/framework/sessions', '/storage/framework/views', '/storage/logs'] as $directory) {
            if (! is_dir($this->data.$directory) && ! mkdir($this->data.$directory, 0700, true)) {
                throw new RuntimeException('Cannot create the local data directory.');
            }
        }
        $this->lock = fopen($this->data.'/launcher.lock', 'c');
        if (! flock($this->lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('PFConnect Demo is already running. Use its existing window, or Stop-PFConnect.cmd first.');
        }
        $this->ownsLock = true;
        if (! $this->test) {
            $identity = getenv('USERDOMAIN').'\\'.getenv('USERNAME');
            $this->run(['icacls.exe', $this->data, '/inheritance:r', '/grant:r', $identity.':(OI)(CI)F', '*S-1-5-18:(OI)(CI)F'], $this->data.'/logs/permissions.log', 30);
        }
        @unlink($this->data.'/stop.request');
        register_shutdown_function(fn () => $this->stop());
        if (function_exists('sapi_windows_set_ctrl_handler')) {
            sapi_windows_set_ctrl_handler(function (): void {
                $this->stop();
                exit(0);
            });
        }
        $settingsPath = $this->data.'/settings.json';
        if (is_file($settingsPath)) {
            $this->settings = json_decode(file_get_contents($settingsPath), true, 512, JSON_THROW_ON_ERROR);
            foreach (['admin_password', 'database_password', 'app_key'] as $key) {
                if (empty($this->settings[$key])) {
                    throw new RuntimeException('Local settings are incomplete. Preserve the data directory and contact support.');
                }
            }
        } else {
            if (is_file($this->data.'/mysql/auto.cnf') || is_file($this->data.'/mysql/mysql.ibd')) {
                throw new RuntimeException('Database exists but settings are missing. Restore settings.json from your backup; do not reset the database.');
            }
            $this->settings = ['app_key' => 'base64:'.base64_encode(random_bytes(32)), 'database_password' => bin2hex(random_bytes(24)), 'admin_password' => bin2hex(random_bytes(24))];
        }
        $this->settings['mysql_port'] = self::freePort();
        self::writeJson($settingsPath, $this->settings);
        $webPort = self::freePort();
        $this->environment($webPort);
        echo "PFConnect Windows demo\nData: ".$this->data."\nPreparing database. First start can take a few minutes...\n";
        if (! is_file($this->data.'/mysql/auto.cnf')) {
            $this->run([$this->mysql, '--no-defaults', '--initialize-insecure', '--basedir='.$this->mysqlBase, '--datadir='.$this->data.'/mysql', '--log-error='.$this->data.'/logs/mysql-init.log'], $this->data.'/logs/mysql-init-console.log', 300);
        }
        $initFile = $this->data.'/mysql-bootstrap.sql';
        if (! is_file($this->data.'/database-ready')) {
            $password = $this->settings['database_password'];
            $admin = $this->settings['admin_password'];
            $sql = "ALTER USER 'root'@'localhost' IDENTIFIED BY '{$admin}';\nCREATE DATABASE IF NOT EXISTS pfconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER IF NOT EXISTS 'pfconnect'@'127.0.0.1' IDENTIFIED BY '{$password}';\nGRANT ALL PRIVILEGES ON pfconnect.* TO 'pfconnect'@'127.0.0.1';\n";
            file_put_contents($initFile, $sql);
            @chmod($initFile, 0600);
        }
        $command = [$this->mysql, '--no-defaults', '--basedir='.$this->mysqlBase, '--datadir='.$this->data.'/mysql', '--port='.$this->settings['mysql_port'], '--bind-address=127.0.0.1', '--mysqlx=OFF', '--innodb-buffer-pool-size=128M', '--max-connections=25', '--log-error='.$this->data.'/logs/mysql.log', '--pid-file='.$this->data.'/mysql.pid', '--socket='.$this->data.'/mysql.sock'];
        if (is_file($initFile)) {
            $command[] = '--init-file='.str_replace('\\', '/', $initFile);
        }
        $this->spawn('mysql', $command);
        $ready = false;
        $deadline = time() + 120;
        while (time() < $deadline && $this->isRunning('mysql')) {
            try {
                $this->database()->query('SELECT 1');
                $ready = true;
                break;
            } catch (PDOException) {
                usleep(250000);
            }
        }
        if (! $ready) {
            throw new RuntimeException('MySQL did not become ready. See '.$this->data.'/logs/mysql.log. If a previous demo was interrupted, close it or restart Windows before retrying.');
        }
        file_put_contents($this->data.'/database-ready', 'ready');
        @unlink($initFile);
        if (is_file($this->data.'/demo-ready')) {
            echo "Saving a database safety copy before migration...\n";
            $backup = $this->data.'/backups/'.date('Ymd-His');
            mkdir($backup, 0700, true);
            copy($settingsPath, $backup.'/settings.json');
            $dump = $this->test ? '/usr/bin/mysqldump' : $this->mysqlBase.'/bin/mysqldump.exe';
            putenv('MYSQL_PWD='.$this->settings['database_password']);
            try {
                $this->run([$dump, '--host=127.0.0.1', '--port='.$this->settings['mysql_port'], '--user=pfconnect', '--single-transaction', '--no-tablespaces', '--result-file='.$backup.'/database.sql', 'pfconnect'], $this->data.'/logs/backup.log');
            } finally {
                putenv('MYSQL_PWD');
            }
        }
        foreach (glob($this->data.'/cache/*.php') ?: [] as $cache) {
            unlink($cache);
        }
        $this->run([$this->php, '-c', $this->phpIni(), $this->app.'/artisan', 'migrate', '--force', '--no-interaction'], $this->data.'/logs/setup.log', 300, $this->app);
        if (! is_file($this->data.'/demo-ready')) {
            $this->run([$this->php, '-c', $this->phpIni(), $this->app.'/artisan', 'db:seed', '--class=DemoEcrSeeder', '--force', '--no-interaction'], $this->data.'/logs/setup.log', 180, $this->app);
            file_put_contents($this->data.'/demo-ready', '0.6.0-demo');
        }
        $this->run([$this->php, '-c', $this->phpIni(), $this->app.'/artisan', 'geography:install', '--no-interaction'], $this->data.'/logs/setup.log', 180, $this->app);
        $address = 'http://127.0.0.1:'.$webPort;
        $this->spawn('web', [$this->php, '-c', $this->phpIni(), '-S', '127.0.0.1:'.$webPort, '-t', $this->app.'/public', $this->root.'/router.php'], $this->app.'/public');
        $ready = false;
        for ($attempt = 0; $attempt < 60 && $this->isRunning('web'); $attempt++) {
            $body = @file_get_contents($address.'/desktop-health', false, stream_context_create(['http' => ['timeout' => 2]]));
            if ($body && (json_decode($body, true)['application'] ?? null) === 'PFConnect') {
                $ready = true;
                break;
            }
            usleep(250000);
        }
        if (! $ready) {
            throw new RuntimeException('Application did not become ready. See '.$this->data.'/storage/logs/laravel.log');
        }
        self::writeJson($this->data.'/running.json', ['url' => $address, 'launcher_pid' => getmypid()]);
        echo "\nReady: {$address}\nLogin: demo@pfconnect.test\nPassword: PFConnect-Demo-2026!\n\nKeep this window open. Double-click Stop-PFConnect.cmd to stop safely.\n";
        if ($this->test) {
            $this->verifyDemoPages($address);
            echo "Integration startup, demo login and module page checks passed.\n";

            return;
        }
        putenv('PFCONNECT_DEMO_URL='.$address);
        try {
            $this->run(self::browserCommand($address), $this->data.'/logs/browser.log', 15);
        } catch (Throwable) {
            echo "Could not open the browser automatically. Open {$address} manually; PFConnect is still running.\n";
        } finally {
            putenv('PFCONNECT_DEMO_URL');
        }
        while (! file_exists($this->data.'/stop.request')) {
            if (! $this->isRunning('web') || ! $this->isRunning('mysql')) {
                throw new RuntimeException('A local service stopped unexpectedly. See the logs folder.');
            }
            usleep(250000);
        }
    }

    public static function browserCommand(string $address): array
    {
        if (! preg_match('~^http://127[.]0[.]0[.]1:([1-9][0-9]{0,4})$~D', $address, $matches) || (int) $matches[1] > 65535) {
            throw new InvalidArgumentException('Only a local demo address can be opened.');
        }
        $windows = getenv('SystemRoot');
        $powershell = $windows ? $windows.'/System32/WindowsPowerShell/v1.0/powershell.exe' : 'powershell.exe';

        return [$powershell, '-NoProfile', '-NonInteractive', '-Command', 'Start-Process -FilePath $env:PFCONNECT_DEMO_URL -ErrorAction Stop'];
    }

    private function verifyDemoPages(string $address): void
    {
        $curl = curl_init();
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 15]);
        curl_setopt($curl, CURLOPT_URL, $address.'/login');
        $body = curl_exec($curl);
        if (! $body || ! preg_match('/name="_token" value="([^"]+)"/', $body, $matches)) {
            throw new RuntimeException('Demo login page did not load.');
        }
        curl_setopt_array($curl, [CURLOPT_URL => $address.'/login', CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['_token' => $matches[1], 'email' => 'demo@pfconnect.test', 'password' => 'PFConnect-Demo-2026!'])]);
        curl_exec($curl);
        curl_setopt($curl, CURLOPT_POST, false);
        foreach (['/companies/create', '/companies/5/employees', '/companies/5/employees/52/edit', '/companies/5/ecr', '/companies/5/masters/state', '/companies/5/reports/employees'] as $path) {
            curl_setopt($curl, CURLOPT_URL, $address.$path);
            $body = curl_exec($curl);
            $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $effective = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
            if ($code !== 200 || str_ends_with($effective, '/login') || ! $body || str_contains($body, 'SQLSTATE')) {
                throw new RuntimeException('Demo module smoke check failed: '.$path.' HTTP '.$code);
            }
            echo 'Verified '.$path."\n";
        }
        curl_close($curl);
        require_once $this->app.'/vendor/autoload.php';
        $crypt = new Encrypter(base64_decode(substr($this->settings['app_key'], 7)), 'AES-256-CBC');
        $database = $this->database();
        $profile = $database->query('SELECT profile FROM pfconnect.employees WHERE id = 52')->fetchColumn();
        if ($profile) {
            $decoded = json_decode($crypt->decryptString($profile), true, 512, JSON_THROW_ON_ERROR);
            if (($decoded['middle_name'] ?? null) !== 'Demo retention marker') {
                throw new RuntimeException('Persisted encryption test did not match.');
            }
            echo "Persisted encrypted employee details verified.\n";
        } else {
            $statement = $database->prepare('UPDATE pfconnect.employees SET profile = ? WHERE id = 52');
            $statement->execute([$crypt->encryptString(json_encode(['middle_name' => 'Demo retention marker'], JSON_THROW_ON_ERROR))]);
            echo "Encrypted retention marker saved in isolated integration data.\n";
        }
    }

    private function phpIni(): string
    {
        return $this->test ? php_ini_loaded_file() : $this->root.'/runtime/php/php.ini';
    }

    public function stop(): void
    {
        if ($this->stopped || ! $this->ownsLock) {
            return;
        }
        $this->stopped = true;
        if (isset($this->processes['web'])) {
            if ($this->isRunning('web')) {
                proc_terminate($this->processes['web']);
            }
            proc_close($this->processes['web']);
        }
        if (isset($this->processes['mysql'])) {
            if ($this->isRunning('mysql')) {
                try {
                    $database = $this->database(true);
                    $actual = $database->query('SELECT @@datadir')->fetchColumn();
                    if (strtolower(rtrim(str_replace('\\', '/', $actual), '/')) === strtolower(rtrim(str_replace('\\', '/', $this->data.'/mysql'), '/'))) {
                        $database->exec('SHUTDOWN');
                    }
                } catch (Throwable) {
                    // The connection can close while MySQL performs its shutdown.
                }
                $deadline = time() + 30;
                while ($this->isRunning('mysql') && time() < $deadline) {
                    usleep(200000);
                }
                if ($this->isRunning('mysql')) {
                    echo "MySQL has not stopped. Do not delete or move its data; restart Windows before retrying.\n";

                    return;
                }
            }
            proc_close($this->processes['mysql']);
        }
        @unlink($this->data.'/stop.request');
        @unlink($this->data.'/running.json');
        if (is_resource($this->lock)) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
        }
        echo "PFConnect stopped.\n";
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    set_time_limit(0);
    $demo = null;
    try {
        $demo = new PFConnectDemo(in_array('--integration-test', $argv, true));
        if (in_array('--stop', $argv, true)) {
            $demo->requestStop();
        } else {
            try {
                $demo->start();
            } finally {
                $demo->stop();
            }
        }
    } catch (Throwable $exception) {
        fwrite(STDERR, "\nPFConnect could not start: ".$exception->getMessage()."\n");
        exit(1);
    }
}
