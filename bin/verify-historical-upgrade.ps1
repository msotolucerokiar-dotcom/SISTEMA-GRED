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
$pdo->prepare("INSERT INTO intern_supervision(technician_id,intern_id,assigned_by,assigned_at,ended_at) VALUES (:tech,:intern,:manager,TIMESTAMPTZ '2025-04-02 09:00:00+00',TIMESTAMPTZ '2025-04-02 14:00:00+00')")->execute(['tech'=>$users['technician'],'intern'=>$users['intern'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_tasks(request_id,intern_id,responsible_id,delegated_by,instructions,state,created_at) VALUES (:request,:intern,:tech,:manager,'Verificar conexión de prueba','assigned',TIMESTAMPTZ '2025-04-02 13:00:00+00')")->execute(['request'=>$requestId,'intern'=>$users['intern'],'tech'=>$users['technician'],'manager'=>$users['csi_manager']]);
$insertUser=$pdo->prepare("INSERT INTO users(role_id,area_id,email,full_name,password_hash,is_active) VALUES ((SELECT id FROM roles WHERE code=:role),:area,:email,:name,'synthetic-hash',:active) RETURNING id");
$insertUser->execute(['role'=>'technician','area'=>$area,'email'=>'migration-technician-next@example.test','name'=>'Synthetic Technician Next','active'=>'true']);
$users['technician_next']=(int)$insertUser->fetchColumn();
$insertUser->execute(['role'=>'worker','area'=>$area,'email'=>'migration-inactive-worker@example.test','name'=>'Synthetic Inactive Worker','active'=>'false']);
$users['inactive_worker']=(int)$insertUser->fetchColumn();
$createRequest=static function(string $code,string $status,int $requester,int $area,string $title) use($pdo): int {
    $q=$pdo->prepare("INSERT INTO requests(public_code,requester_id,area_id,category_id,priority_id,status_id,title,description,created_at,updated_at) VALUES (:code,:worker,:area,(SELECT id FROM categories ORDER BY id LIMIT 1),(SELECT id FROM priorities WHERE code='high'),(SELECT id FROM statuses WHERE code=:status),:title,'Synthetic historical record.',TIMESTAMPTZ '2025-04-02 10:00:00+00',TIMESTAMPTZ '2025-04-02 10:00:00+00') RETURNING id");
    $q->execute(['code'=>$code,'worker'=>$requester,'area'=>$area,'status'=>$status,'title'=>$title]);
    return (int)$q->fetchColumn();
};
$requestIds=[
    'waiting'=>$createRequest('CSI-2025-990002','waiting',$users['worker'],$area,'Historical waiting synthetic'),
    'resolved'=>$createRequest('CSI-2025-990003','resolved',$users['worker'],$area,'Historical resolved synthetic'),
    'cancelled'=>$createRequest('CSI-2025-990004','cancelled',$users['inactive_worker'],$area,'Historical cancelled synthetic'),
    'retrospective'=>$createRequest('CSI-2025-990005','resolved',$users['worker'],$area,'Historical retrospective synthetic'),
    'reassigned'=>$createRequest('CSI-2025-990006','in_progress',$users['worker'],$area,'Historical reassigned synthetic'),
];
$pdo->prepare("INSERT INTO request_assignments(request_id,technician_id,assigned_by,assigned_at,ended_at) VALUES (:request,:old,:manager,TIMESTAMPTZ '2025-04-02 11:00:00+00',TIMESTAMPTZ '2025-04-02 14:00:00+00')")->execute(['request'=>$requestIds['reassigned'],'old'=>$users['technician'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_assignments(request_id,technician_id,assigned_by,assigned_at) VALUES (:request,:next,:manager,TIMESTAMPTZ '2025-04-02 14:00:00+00')")->execute(['request'=>$requestIds['reassigned'],'next'=>$users['technician_next'],'manager'=>$users['csi_manager']]);
$event=$pdo->prepare("INSERT INTO request_history(request_id,actor_id,action,details,created_at,occurred_at) VALUES (:request,:actor,:action,CAST(:details AS JSONB),:created,:occurred)");
foreach ([['waiting','wait',$users['technician'],'2025-04-02 15:00:00+00'],['waiting','resume',$users['technician'],'2025-04-02 16:00:00+00'],['resolved','resolved',$users['technician'],'2025-04-02 17:00:00+00'],['retrospective','retrospective_resolved',$users['csi_manager'],'2025-04-01 17:00:00+00'],['cancelled','cancel',$users['csi_manager'],'2025-04-02 17:30:00+00'],['reassigned','reassigned',$users['csi_manager'],'2025-04-02 14:00:00+00'],['reassigned','started',$users['technician_next'],'2025-04-02 15:00:00+00']] as [$requestKey,$action,$actor,$at]) {
    $details=['observation'=>'Synthetic '.$action];
    if ($action==='retrospective_resolved') $details['effective_at']='2025-04-01T17:00:00+00:00';
    $event->execute(['request'=>$requestIds[$requestKey],'actor'=>$actor,'action'=>$action,'details'=>json_encode($details),'created'=>$at,'occurred'=>$at]);
}
$pdo->prepare("INSERT INTO request_solutions(request_id,author_id,solution,created_at) VALUES (:request,:actor,'Synthetic solution preserved.',TIMESTAMPTZ '2025-04-02 17:00:00+00')")->execute(['request'=>$requestIds['resolved'],'actor'=>$users['technician']]);
$pdo->prepare("INSERT INTO intern_supervision(technician_id,intern_id,assigned_by,assigned_at) VALUES (:tech,:intern,:manager,TIMESTAMPTZ '2025-04-02 14:00:00+00')")->execute(['tech'=>$users['technician_next'],'intern'=>$users['intern'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_tasks(request_id,intern_id,responsible_id,delegated_by,instructions,work_note,state,created_at,submitted_at) VALUES (:request,:intern,:tech,:manager,'Check synthetic incident','Synthetic delivery note','submitted',TIMESTAMPTZ '2025-04-02 13:00:00+00',TIMESTAMPTZ '2025-04-02 14:00:00+00')")->execute(['request'=>$requestIds['waiting'],'intern'=>$users['intern'],'tech'=>$users['technician_next'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_tasks(request_id,intern_id,responsible_id,delegated_by,instructions,work_note,state,created_at,returned_at,review_note) VALUES (:request,:intern,:tech,:manager,'Review synthetic cancellation','Synthetic correction','returned',TIMESTAMPTZ '2025-04-02 13:00:00+00',TIMESTAMPTZ '2025-04-02 15:00:00+00','Synthetic correction required')")->execute(['request'=>$requestIds['cancelled'],'intern'=>$users['intern'],'tech'=>$users['technician'],'manager'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO request_tasks(request_id,intern_id,responsible_id,delegated_by,instructions,work_note,state,created_at,submitted_at,approved_at,approved_by) VALUES (:request,:intern,:tech,:manager,'Review synthetic solution','Synthetic reviewed work','approved',TIMESTAMPTZ '2025-04-02 13:00:00+00',TIMESTAMPTZ '2025-04-02 14:00:00+00',TIMESTAMPTZ '2025-04-02 16:00:00+00',:reviewer)")->execute(['request'=>$requestIds['resolved'],'intern'=>$users['intern'],'tech'=>$users['technician'],'manager'=>$users['csi_manager'],'reviewer'=>$users['technician']]);
$permission=(int)$pdo->query("SELECT id FROM permissions WHERE code='request.assign'")->fetchColumn();
$pdo->prepare("INSERT INTO user_permissions(user_id,permission_id,granted_by,granted_at) VALUES (:user,:permission,:actor,TIMESTAMPTZ '2025-04-02 08:00:00+00')")->execute(['user'=>$users['technician_next'],'permission'=>$permission,'actor'=>$users['csi_manager']]);
$pdo->prepare("INSERT INTO user_permission_history(user_id,permission_id,actor_id,action,created_at) VALUES (:user,:permission,:actor,'granted',TIMESTAMPTZ '2025-04-02 08:00:00+00'),(:user,:permission,:actor,'revoked',TIMESTAMPTZ '2025-04-02 08:30:00+00')")->execute(['user'=>$users['technician_next'],'permission'=>$permission,'actor'=>$users['csi_manager']]);
$counts=[];
foreach (['users'=>'users','requests'=>'requests','assignments'=>'request_assignments','history'=>'request_history','tasks'=>'request_tasks','supervisions'=>'intern_supervision','delegated_permissions'=>'user_permissions','permission_history'=>'user_permission_history','solutions'=>'request_solutions'] as $key=>$table) $counts[$key]=(int)$pdo->query("SELECT count(*) FROM $table")->fetchColumn();
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$migrationCount=(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$checks=[];
foreach ($counts as $key=>$count) {
    $table=['assignments'=>'request_assignments','history'=>'request_history','tasks'=>'request_tasks','supervisions'=>'intern_supervision','delegated_permissions'=>'user_permissions','permission_history'=>'user_permission_history','solutions'=>'request_solutions'][$key] ?? $key;
    $checks[$key.'_preserved']=(int)$pdo->query("SELECT count(*) FROM $table")->fetchColumn()===$count;
}
$history=$pdo->prepare("SELECT actor_id=:actor AND created_at=TIMESTAMPTZ '2025-04-02 12:00:00+00' AND area_id_snapshot=:area AND status_code_snapshot='pending' FROM request_history WHERE request_id=:request AND action='started'");
$history->execute(['actor'=>$users['technician'],'area'=>$area,'request'=>$requestId]);
$checks['history_author_date_and_context']=in_array($history->fetchColumn(), [true,'t',1,'1'], true);
$checks['worker_permission_preserved']=(bool)$pdo->query("SELECT EXISTS(SELECT 1 FROM role_permission rp JOIN roles r ON r.id=rp.role_id JOIN permissions p ON p.id=rp.permission_id WHERE r.code='worker' AND p.code='request.create')")->fetchColumn();
$checks['inactive_account_preserved']=!(bool)$pdo->query("SELECT is_active FROM users WHERE email='migration-inactive-worker@example.test'")->fetchColumn();
$checks['request_states_preserved']=(int)$pdo->query("SELECT count(DISTINCT s.code) FROM requests r JOIN statuses s ON s.id=r.status_id WHERE r.public_code IN ('CSI-2025-990001','CSI-2025-990002','CSI-2025-990003','CSI-2025-990004','CSI-2025-990005','CSI-2025-990006')")->fetchColumn()===5;
$checks['reassignment_chain_preserved']=(int)$pdo->query("SELECT count(*) FROM request_assignments a JOIN requests r ON r.id=a.request_id WHERE r.public_code='CSI-2025-990006'")->fetchColumn()===2 && (int)$pdo->query("SELECT count(*) FROM request_assignments a JOIN requests r ON r.id=a.request_id WHERE r.public_code='CSI-2025-990006' AND a.ended_at IS NULL AND a.technician_id=".(int)$users['technician_next'])->fetchColumn()===1;
$checks['retrospective_event_preserved']=(int)$pdo->query("SELECT count(*) FROM request_history h JOIN requests r ON r.id=h.request_id WHERE r.public_code='CSI-2025-990005' AND h.action='retrospective_resolved' AND h.occurred_at=TIMESTAMPTZ '2025-04-01 17:00:00+00'")->fetchColumn()===1;
$checks['task_lifecycle_states_preserved']=(int)$pdo->query("SELECT count(DISTINCT t.state) FROM request_tasks t JOIN requests r ON r.id=t.request_id WHERE r.public_code IN ('CSI-2025-990001','CSI-2025-990002','CSI-2025-990003','CSI-2025-990004')")->fetchColumn()===4;
$checks['permission_grant_revocation_history_preserved']=(int)$pdo->query("SELECT count(DISTINCT action) FROM user_permission_history h JOIN users u ON u.id=h.user_id WHERE u.email='migration-technician-next@example.test'")->fetchColumn()===2;
$checks['supervision_transfer_preserved']=(int)$pdo->query("SELECT count(*) FROM intern_supervision s JOIN users i ON i.id=s.intern_id WHERE i.email='migration-intern@example.test'")->fetchColumn()===2;
$checks['solution_author_date_preserved']=(int)$pdo->query("SELECT count(*) FROM request_solutions s JOIN requests r ON r.id=s.request_id JOIN users u ON u.id=s.author_id WHERE r.public_code='CSI-2025-990003' AND u.email='migration-technician@example.test' AND s.created_at=TIMESTAMPTZ '2025-04-02 17:00:00+00'")->fetchColumn()===1;
$assigned=$container->get(PdoAssignedRequestRepository::class)->listAssigned($users['technician'],25,0);
$checks['locador_assignment_access']=count(array_filter($assigned,fn($row)=>$row['public_code']==='CSI-2025-990001'))===1;
$checks['migration_runner_idempotent']=$migrationCount===(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$pdo->exec('CREATE SCHEMA phase5_clean_install');
$pdo->exec('SET search_path TO phase5_clean_install');
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$cleanMigrationCount=(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$runner->migrate('/var/www/app/database/migrations','/var/www/app/database/seeds');
$checks['clean_install_succeeded']=$cleanMigrationCount===$migrationCount && (int)$pdo->query("SELECT count(*) FROM roles WHERE code IN ('worker','technician','csi_manager','intern')")->fetchColumn()===4;
$checks['clean_install_idempotent']=$cleanMigrationCount===(int)$pdo->query('SELECT count(*) FROM schema_migrations')->fetchColumn();
$pdo->exec('SET search_path TO public');
$pdo->exec('DROP SCHEMA phase5_clean_install CASCADE');
$result=['old_commit'=>'02c2d38aeddf3b1c5c80bda3611e3995622d88b1','synthetic_baseline_counts'=>$counts,'historical_migrations_applied'=>$migrationCount,'clean_install_migrations'=>$cleanMigrationCount,'checks'=>$checks];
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
