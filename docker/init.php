<?php
declare(strict_types=1);
// Only the one-shot init service receives database root credentials.
function secret(string $name): string {
    $v = (string)getenv($name);
    if (!preg_match('/\A[0-9a-f]{64}\z/D', $v)) {
        throw new RuntimeException("$name debe contener 64 caracteres hexadecimales.");
    }
    return $v;
}
$locked = false;
try {
    $root = secret('FP360_DB_ROOT_PASSWORD');
    $app = secret('FP360_DB_PASSWORD');
    $key = secret('FP360_TERMINAL_SECRET');
    if (count(array_unique([$root,$app,$key])) !== 3) throw new RuntimeException('Los tres secretos deben ser distintos.');
    $origin = (string)getenv('FP360_PUBLIC_ORIGIN');
    if (!preg_match('~\Ahttps://[a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,63}\z~D', $origin)) throw new RuntimeException('FP360_PUBLIC_ORIGIN debe ser un origen HTTPS sin barra final.');
    $pdo = new PDO('mysql:host=db;dbname=fp360_laboral;charset=utf8mb4','root',$root,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $locked = (int)$pdo->query("SELECT GET_LOCK('fp360_schema',60)")->fetchColumn() === 1;
    if (!$locked) throw new RuntimeException('Otra migración está en curso.');
    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations(filename VARCHAR(180) PRIMARY KEY, sha256 CHAR(64) NOT NULL, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $read = $pdo->prepare('SELECT sha256 FROM schema_migrations WHERE filename=?');
    $write = $pdo->prepare('INSERT INTO schema_migrations(filename,sha256) VALUES(?,?)');
    $files = glob('/opt/fp360/database/migrations/*.sql');
    if (!$files) throw new RuntimeException('No hay migraciones.');
    sort($files, SORT_STRING);
    foreach ($files as $file) {
        $name = basename($file);
        if (!preg_match('/\A[0-9]{3}_[a-z0-9_]+\.sql\z/D',$name)) throw new RuntimeException('Nombre de migración inválido.');
        $hash = hash_file('sha256',$file);
        $read->execute([$name]);
        $old = $read->fetchColumn();
        $read->closeCursor();
        if ($old !== false) {
            if ($old !== $hash) throw new RuntimeException("Migración histórica modificada: $name");
            continue;
        }
        echo "Aplicando $name\n";
        // Keep the advisory lock on the PDO connection while the SQL client runs.
        $proc = proc_open(['mariadb','--host=db','--user=root','--database=fp360_laboral','--default-character-set=utf8mb4'],[
            0=>['file',$file,'r'],1=>STDOUT,2=>STDERR
        ],$pipes,null,['MYSQL_PWD'=>$root,'PATH'=>'/usr/local/bin:/usr/bin:/bin']);
        if (!is_resource($proc) || proc_close($proc)!==0) throw new RuntimeException("Error en $name. Detenga el despliegue y revise la copia previa; DDL puede haber quedado aplicado.");
        $write->execute([$name,$hash]);
    }
    $pdo->exec("CREATE USER IF NOT EXISTS 'fp360_app'@'%' IDENTIFIED BY '$app'");
    $pdo->exec("ALTER USER 'fp360_app'@'%' IDENTIFIED BY '$app'");
    $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON fp360_laboral.* TO 'fp360_app'@'%'");
    $dir = '/var/lib/fp360-control-laboral/documents';
    if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('No se pudo crear el almacén.');
    if (!chown($dir,33) || !chgrp($dir,33) || !chmod($dir,0700)) throw new RuntimeException('No se pudieron establecer permisos del almacén.');
    echo "Inicialización completada.\n";
} catch (Throwable $e) {
    // PDO authentication messages can expose connection details.
    fwrite(STDERR, ($e instanceof PDOException ? 'Error de MariaDB; revise credenciales y registro del servicio.' : $e->getMessage())."\n");
    exit(1);
} finally {
    if ($locked) $pdo->query("SELECT RELEASE_LOCK('fp360_schema')");
}
