<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI!=='cli') exit(1);
try {
    $email=checked_email($argv[1]??'');
    $name=checked_text($argv[2]??'',180);
    if (function_exists('stream_isatty') && stream_isatty(STDIN)) throw new DomainException('Use el asistente de consola.');
    $password=checked_password(rtrim((string)fgets(STDIN),"\r\n"));
    if ((int)query("SELECT GET_LOCK('fp360_first_admin',10)")->fetchColumn()!==1) throw new DomainException('Otra operación en curso.');
    try {
        if ((int)query('SELECT COUNT(*) FROM users')->fetchColumn()!==0) throw new DomainException('Ya existen usuarios; no se crea otro administrador inicial.');
        query('INSERT INTO users(email,name,password_hash,platform_admin) VALUES(?,?,?,1)',[$email,$name,hash_password($password)]);
        echo "Administrador inicial creado.\n";
    } finally {query("SELECT RELEASE_LOCK('fp360_first_admin')");}
} catch (Throwable $e) {
    fwrite(STDERR,($e instanceof DomainException?$e->getMessage():'No se pudo crear el administrador inicial.')."\n");
    exit(1);
}
