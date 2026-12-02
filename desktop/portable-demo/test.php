<?php

require __DIR__.'/launcher.php';

$directory = sys_get_temp_dir().'/pfconnect-launcher-test-'.bin2hex(random_bytes(8));
mkdir($directory, 0700);
putenv('PFCONNECT_DEMO_TEST_DATA='.$directory);
putenv('PFCONNECT_DEMO_TEST_MYSQL=/unused/mysql');
$running = $directory.'/running.json';
PFConnectDemo::writeJson($running, ['url' => 'http://127.0.0.1:12345']);
$lock = fopen($directory.'/launcher.lock', 'c');
flock($lock, LOCK_EX);
$demo = new PFConnectDemo(true);
try {
    $demo->start();
    throw new RuntimeException('A duplicate launcher acquired the lock.');
} catch (RuntimeException $exception) {
    if (! str_contains($exception->getMessage(), 'already running')) {
        throw $exception;
    }
} finally {
    $demo->stop();
}
if (! is_file($running)) {
    throw new RuntimeException('Duplicate startup deleted the active instance state.');
}
$port = PFConnectDemo::freePort();
$socket = stream_socket_server('tcp://127.0.0.1:'.$port);
if (! $socket) {
    throw new RuntimeException('Port allocator did not release its reservation.');
}
fclose($socket);
flock($lock, LOCK_UN);
fclose($lock);
echo "Passed: duplicate-instance protection, state preservation and loopback port allocation.\n";

$browser = PFConnectDemo::browserCommand('http://127.0.0.1:45678');
if (! str_ends_with($browser[0], 'powershell.exe') || in_array('start', $browser, true) || ! str_contains(end($browser), '$env:PFCONNECT_DEMO_URL')) {
    throw new RuntimeException('Browser launch must use PowerShell and pass the address through the environment.');
}
foreach (['https://example.com', 'http://127.0.0.1:99999', 'http://127.0.0.1:1234;calc.exe'] as $invalid) {
    try {
        PFConnectDemo::browserCommand($invalid);
        throw new RuntimeException('Invalid browser address was accepted.');
    } catch (InvalidArgumentException) {
        // Expected: never pass untrusted addresses to a process launcher.
    }
}
echo "Passed: Windows browser command and local-address validation.\n";
