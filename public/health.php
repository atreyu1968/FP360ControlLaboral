<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
header('Cache-Control: no-store');
header('Content-Type: text/plain; charset=utf-8');
try {
    $expected=glob(__DIR__.'/../database/migrations/*.sql');
    $applied=query('SELECT filename,sha256 FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
    if(count($expected)!==count($applied))throw new RuntimeException();
    foreach($expected as $file)if(($applied[basename($file)]??'')!==hash_file('sha256',$file))throw new RuntimeException();
    echo "OK\n";
} catch(Throwable $e){http_response_code(503);echo "NOT READY\n";}
