<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
try {
    $email=checked_email($argv[1]??'');
    $name=checked_text($argv[2]??'',180);
    if(function_exists('stream_isatty')&&stream_isatty(STDIN))throw new DomainException('Utilice una entrada estándar no interactiva y oculta.');
    fwrite(STDERR,"Leyendo contraseña inicial desde entrada estándar.\n");
    $password=checked_password(rtrim((string)fgets(STDIN),"\r\n"));
    query('INSERT INTO users(email,name,password_hash,platform_admin) VALUES(?,?,?,1)',[$email,$name,hash_password($password)]);
    echo "Administrador creado.\n";
} catch(Throwable $e) { fwrite(STDERR,"No se pudo crear el administrador. Revise los datos y la configuración.\n"); exit(1); }
