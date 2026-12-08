<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
try {
    foreach (glob(__DIR__.'/../database/migrations/*.sql') as $f) {
        $sum=query('SELECT sha256 FROM schema_migrations WHERE filename=?',[basename($f)])->fetchColumn();
        if ($sum!==hash_file('sha256',$f)) exit(1);
    }
    query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable $e) { exit(1); }
