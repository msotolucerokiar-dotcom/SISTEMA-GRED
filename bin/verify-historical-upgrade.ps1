$ErrorActionPreference = 'Stop'

$oldCommit = '02c2d38aeddf3b1c5c80bda3611e3995622d88b1'
$appId = (docker compose ps -q app).Trim()
if ($LASTEXITCODE -ne 0 -or $appId -eq '') { throw 'The app service must be running.' }
$network = (docker inspect --format '{{range $name, $network := .NetworkSettings.Networks}}{{println $name}}{{end}}' $appId | Select-Object -First 1).Trim()
if ($network -eq '') { throw 'Could not determine the Compose network.' }
$container = 'gred-history-check-' + [guid]::NewGuid().ToString('N').Substring(0, 8)
$root = (Get-Location).Path
$temp = Join-Path $root '.tmp-historical-upgrade'
if (-not $root.EndsWith('gred-soporte', [StringComparison]::OrdinalIgnoreCase)) { throw 'Unexpected project root.' }
if (Test-Path -LiteralPath $temp) { throw 'Temporary fixture path already exists; refusing to overwrite it.' }

try {
    foreach ($dir in @('old/migrations', 'old/seeds')) {
        New-Item -ItemType Directory -Path (Join-Path $temp $dir) -Force | Out-Null
    }
    $paths = git ls-tree -r --name-only $oldCommit database/migrations database/seeds
    if ($LASTEXITCODE -ne 0 -or $paths.Count -eq 0) { throw "Cannot read files from $oldCommit." }
    foreach ($relative in $paths) {
        $contents = git show "$oldCommit`:$relative"
        if ($LASTEXITCODE -ne 0) { throw "Cannot read $relative from $oldCommit." }
        $relativePath = ($relative -replace '^database/', 'old/') -replace '/', [IO.Path]::DirectorySeparatorChar
        $destination = Join-Path $temp $relativePath
        [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($destination)) | Out-Null
        [IO.File]::WriteAllText($destination, ($contents -join "`n"), [Text.UTF8Encoding]::new($false))
    }

    $fixture = @'
<?php
require '/var/www/app/vendor/autoload.php';
use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\MigrationRunner;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
$root='/var/www/app/.tmp-historical-upgrade';
$container=ContainerFactory::build();
$pdo=$container->get(PDO::class);
$runner=$container->get(MigrationRunner::class);
$runner->migrate($root.'/old/migrations', $root.'/old/seeds');
$area=(int)$pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
$users=[];
foreach (['worker','csi_manager','technician','intern'] as $role) {
    $q=$pdo->prepare("INSERT INTO users(role_id,area_id,email,full_name,password_hash) VALUES ((SELECT id FROM roles WHERE code=:role),:area,:email,:name,'synthetic-hash') RETURNING id");
    $q->execute(['role'=>$role,'area'=>$area,'email'=>'migration-'.$role.'@example.test','name'=>'Synthetic '.ucfirst($role)]);
    $users[$role]=(int)$q->fetchColumn();
}
$request=$pdo->prepare("INSERT INTO requests(public_code,requester_id,area_id,category_id,priority_id,status_id,title,description,created_at,updated_at) VALUES ('CSI-2025-990001',:worker,:area,(SELECT id FROM categories ORDER BY id LIMIT 1),(SELECT id FROM priorities WHERE code='high'),(SELECT id FROM statuses WHERE code='pending'),'Solicitud histórica sintética','Dato sintético de actualización.',TIMESTAMPTZ '2025-04-02 10:00:00+00',TIMESTAMPTZ '2025-04-02 10:00:00+00') RETURNING id");
$request->execute(['worker'=>$users['worker'],'area'=>$area]);
$requestId=(int)$request->fetchColumn();
$pdo->prepare("INSERT INTO request_assignments(request_id,technician_id,assigned_by,assigned_at) VALUES (:request,:tech,:manager,TIMESTAMPTZ '2025-04-02 11:00:00+00')")->execute(['request'=>$requestId,'tech'=>$users['technician'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_history(request_id,actor_id,action,details,created_at) VALUES (:request,:actor,'started','{\"observation\":\"Synthetic historical event\"}'::jsonb,TIMESTAMPTZ '2025-04-02 12:00:00+00')")->execute(['request'=>$requestId,'actor'=>$users['technician']]);
$pdo->prepare("INSERT INTO intern_supervision(technician_id,intern_id,assigned_by,assigned_at) VALUES (:tech,:intern,:manager,TIMESTAMPTZ '2025-04-02 09:00:00+00')")->execute(['tech'=>$users['technician'],'intern'=>$users['intern'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_tasks(request_id,intern_id,responsible_id,delegated_by,instructions,state,created_at) VALUES (:request,:intern,:tech,:manager,'Verificar conexión de prueba','assigned',TIMESTAMPTZ '2025-04-02 13:00:00+00')")->execute(['request'=>$requestId,'intern'=>$users['intern'],'tech'=>$users['technician'],'manager'=>$users['csi_manager']]);
$counts=[];
foreach (['users'=>'users','requests'=>'requests','assignments'=>'request_assignments','history'=>'request_history','tasks'=>'request_tasks','supervisions'=>'intern_supervision'] as $key=>$table) $counts[$key]=(int)$pdo->query("SELECT count(*) FROM $table")->fetchColumn();
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$migrationCount=(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$checks=[];
foreach ($counts as $key=>$count) {
    $table=['assignments'=>'request_assignments','history'=>'request_history','tasks'=>'request_tasks','supervisions'=>'intern_supervision'][$key] ?? $key;
    $checks[$key.'_preserved']=(int)$pdo->query("SELECT count(*) FROM $table")->fetchColumn()===$count;
}
$history=$pdo->prepare("SELECT actor_id=:actor AND created_at=TIMESTAMPTZ '2025-04-02 12:00:00+00' AND area_id_snapshot=:area AND status_code_snapshot='pending' FROM request_history WHERE request_id=:request AND action='started'");
$history->execute(['actor'=>$users['technician'],'area'=>$area,'request'=>$requestId]);
$checks['history_author_date_and_context']=in_array($history->fetchColumn(), [true,'t',1,'1'], true);
$checks['worker_permission_preserved']=(bool)$pdo->query("SELECT EXISTS(SELECT 1 FROM role_permission rp JOIN roles r ON r.id=rp.role_id JOIN permissions p ON p.id=rp.permission_id WHERE r.code='worker' AND p.code='request.create')")->fetchColumn();
$assigned=$container->get(PdoAssignedRequestRepository::class)->listAssigned($users['technician'],25,0);
$checks['locador_assignment_access']=count(array_filter($assigned,fn($row)=>$row['public_code']==='CSI-2025-990001'))===1;
$checks['migration_runner_idempotent']=$migrationCount===(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$result=['old_commit'=>'02c2d38aeddf3b1c5c80bda3611e3995622d88b1','synthetic_baseline_counts'=>$counts,'applied_migrations'=>$migrationCount,'checks'=>$checks];
file_put_contents($root.'/result.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),"\n";
if (in_array(false,$checks,true)) exit(1);
'@
    [IO.File]::WriteAllText((Join-Path $temp 'fixture.php'), $fixture, [Text.UTF8Encoding]::new($false))

    docker run -d --rm --name $container --network $network -e POSTGRES_DB=gred_history -e POSTGRES_USER=gred_history -e POSTGRES_PASSWORD=temporary-only postgres:16-alpine | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'Could not start isolated PostgreSQL.' }
    $ready = $false
    for ($i=0; $i -lt 40; $i++) {
        docker exec $container pg_isready -U gred_history -d gred_history *> $null
        if ($LASTEXITCODE -eq 0) { $ready = $true; break }
        Start-Sleep -Seconds 2
    }
    if (-not $ready) { throw 'Isolated PostgreSQL did not become ready.' }
    docker compose exec -T -e DB_HOST=$container -e DB_PORT=5432 -e DB_NAME=gred_history -e DB_USER=gred_history -e DB_PASSWORD=temporary-only app php /var/www/app/.tmp-historical-upgrade/fixture.php
    if ($LASTEXITCODE -ne 0) { throw 'Historical upgrade verification failed.' }
    Get-Content -Raw (Join-Path $temp 'result.json')
}
finally {
    docker stop $container *> $null
    if (Test-Path -LiteralPath $temp) {
        $resolvedTemp = (Resolve-Path -LiteralPath $temp).Path
        if (-not $resolvedTemp.StartsWith($root, [StringComparison]::OrdinalIgnoreCase)) { throw 'Refusing to remove a path outside the repository.' }
        Remove-Item -LiteralPath $resolvedTemp -Recurse -Force
    }
}
