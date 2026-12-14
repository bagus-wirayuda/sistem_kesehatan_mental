<?php
require __DIR__.'/../db.php';
require __DIR__.'/../local.php';
require __DIR__.'/../inference.php';
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!session_start(['use_strict_mode'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'])) send(['error'=>'Penyimpanan sesi PHP belum tersedia.'],500);
function send($data, $status=200): never {
    http_response_code($status);
    echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function check($valid,$message='Data tidak valid.', $status=422): void {
    if (!$valid) send(['error'=>$message],$status);
}
function field($value,$limit=60): string {
    check(is_string($value) && trim($value)!=='' && preg_match('/^.{1,'.$limit.'}$/usD',trim($value)),'Periksa isi dan panjang kolom.');
    return trim($value);
}
function demoAllowed(): int {
    return (int)(localRequest() && (!getenv('APP_ENV') || getenv('APP_ENV')==='local'));
}
function user() {
    return queryDb('SELECT id,name,role,(SELECT label FROM faculties WHERE code=users.faculty_code) AS faculty FROM users WHERE id=? AND active=1 AND session_version=? AND (local_demo=0 OR ?=1)',[$_SESSION['uid']??0,$_SESSION['sv']??0,demoAllowed()])->fetch(PDO::FETCH_ASSOC);
}
function requireAccess(array $user,string $permission): void {
    check(rows('SELECT 1 FROM role_permissions WHERE role_code=? AND permission_code=?',
        [$user['role'],$permission]),'Akses ditolak.',403);
}
function dashboard($user): array {
    $data=['user'=>$user,'token'=>$_SESSION['token']];
    $data['posts']=rows('SELECT slug,title,intro,body,section FROM posts ORDER BY slug');
    $data['faculties']=rows("SELECT code,label FROM faculties WHERE status='Aktif' ORDER BY label");
    if (!$user) return $data;
    $role=$user['role'];
    requireAccess($user,match($role) {
        'mahasiswa'=>'history','admin'=>'reports','pakar'=>'knowledge',default=>'denied'
    });
    if ($role==='mahasiswa') {
        $kb=knowledge();
        $data['version']=hash('sha256',json_encode($kb));
        $data['questions']=$kb['questions'];
        $data['options']=array_column($kb['options'],1);
        $data['history']=[];
        foreach (rows('SELECT id,created_at,snapshot FROM screenings WHERE user_id=? ORDER BY id DESC',[$user['id']]) as [$id,$date,$json]) {
            $data['history'][]=compact('id','date')+json_decode($json,true);
        }
        return $data;
    }
    $data['logs']=rows('SELECT created_at,area,entry_code FROM revisions WHERE actor=? ORDER BY id DESC',[$user['id']]);
    if ($role==='admin') {
        $data['tables']=[
            'pengguna'=>rows("SELECT id,name,role,IF(active,'Aktif','Nonaktif'),username FROM users ORDER BY id"),
            'data-master'=>rows('SELECT * FROM faculties ORDER BY code')
        ];
        $data['daily']=[];
        for ($i=6;$i>=0;$i--) {
            $data['daily'][]=rows("SELECT DATE_FORMAT(CURRENT_DATE - INTERVAL $i DAY,'%d/%m'),COUNT(*) FROM screenings WHERE DATE(created_at)=CURRENT_DATE - INTERVAL $i DAY")[0];
        }
        $data['weekly']=rows("SELECT DATE_FORMAT(created_at,'%x-W%v') AS week_id,COUNT(*) FROM screenings GROUP BY week_id ORDER BY week_id DESC");
    } else {
        $data['tables']=[
            'basis'=>rows("SELECT category,GROUP_CONCAT(code ORDER BY code SEPARATOR ' OR ') FROM symptoms GROUP BY category ORDER BY category"),
            'gejala'=>rows('SELECT code,statement,category FROM symptoms ORDER BY code'),
            'bobot'=>rows('SELECT weight,label FROM frequencies ORDER BY weight'),
            'diagnosis'=>rows('SELECT c.code,c.label,l.label,minimum FROM thresholds t JOIN categories c ON c.code=t.category JOIN levels l ON l.id=t.tier ORDER BY category,tier'),
            'solusi'=>rows("SELECT CONCAT(g.category,'-',g.tier),g.tip,c.label,l.label FROM guidance g JOIN categories c ON c.code=g.category JOIN levels l ON l.id=g.tier ORDER BY g.category,g.tier"),
            'umum'=>rows('SELECT id,advice,label FROM levels ORDER BY id')
        ];
    }
    return $data;
}
function edit($user,$input) {
    global $db;
    $area=$input['area']??'';
    check(is_string($area));
    requireAccess($user,'edit.'.$area);
    $row=$input['row']??null;
    check(is_array($row) && array_is_list($row) && count($row)>=2);
    $code=field($row[0],$area==='konten'?80:16);
    $value=field($row[1],500);
    $db->beginTransaction();
    if ($user['role']==='admin' && $area==='pengguna') {
        check(ctype_digit_safe($code) && (int)$code!==$user['id'],'Ubah profil sendiri melalui Pengaturan.');
        check(in_array($row[2]??'', ['mahasiswa','pakar','admin'],true) && in_array($row[3]??'',['Aktif','Nonaktif'],true));
        check(rows('SELECT id FROM users WHERE id=? FOR UPDATE',[$code]));
        queryDb('UPDATE users SET name=?,role=?,active=?,session_version=session_version+1 WHERE id=?',[field($value),$row[2],(int)($row[3]==='Aktif'),$code]);
    } elseif ($user['role']==='admin' && $area==='konten') {
        check(preg_match('/^[a-z0-9-]+$/D',$code),'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.');
        check(in_array($row[4]??'',['pengetahuan','berita'],true));
        $values=[field($value,120),field($row[2],220),field($row[3],5000),$row[4],$code];
        if (!empty($input['create'])) queryDb('INSERT INTO posts(title,intro,body,section,slug) VALUES(?,?,?,?,?)',$values);
        else queryDb('UPDATE posts SET title=?,intro=?,body=?,section=? WHERE slug=?',$values);
    } elseif ($user['role']==='admin' && $area==='data-master') {
        check(in_array($row[2]??'',['Aktif','Nonaktif'],true));
        if (!empty($input['create'])) queryDb('INSERT INTO faculties VALUES(?,?,?)',[$code,field($value,120),$row[2]]);
        else queryDb('UPDATE faculties SET label=?,status=? WHERE code=?',[field($value,120),$row[2],$code]);
    } elseif ($user['role']==='pakar' && $area==='gejala') {
        check(rows('SELECT code FROM symptoms WHERE code=?',[$code]));
        queryDb('UPDATE symptoms SET statement=? WHERE code=?',[field($value,250),$code]);
    } elseif ($user['role']==='pakar' && $area==='solusi') {
        check(preg_match('/^(P[123])-([1-5])$/D',$code,$rule));
        queryDb('UPDATE guidance SET tip=? WHERE category=? AND tier=?',[$value,$rule[1],$rule[2]]);
    } elseif ($user['role']==='pakar' && $area==='umum') {
        check(preg_match('/^[1-5]$/D',$code));
        queryDb('UPDATE levels SET advice=? WHERE id=?',[$value,$code]);
    } elseif ($user['role']==='pakar' && $area==='diagnosis') {
        check(in_array($code,['P1','P2','P3'],true));
        $limits=rows('SELECT tier,minimum FROM thresholds WHERE category=? ORDER BY tier FOR UPDATE',[$code]);
        check(count($row)===6 && $row[1]==='0');
        $prev=-1;
        foreach ($limits as [$tier]) {
            $min=$row[$tier];
            check(ctype_digit_safe($min) && (int)$min>$prev && (int)$min<=42,'Ambang harus naik dari 0 hingga paling tinggi 42.');
            $prev=(int)$min;
            queryDb('UPDATE thresholds SET minimum=? WHERE category=? AND tier=?',[$prev,$code,$tier]);
        }
    } else send(['error'=>'Akses ditolak.'],403);
    queryDb('INSERT INTO revisions(actor,area,entry_code) VALUES(?,?,?)',[$user['id'],$area,$code]);
    $db->commit();
}
function ctype_digit_safe($v): bool {
    return is_string($v) && preg_match('/^[0-9]+$/D',$v);
}
try {
    $_SESSION['token']??=bin2hex(random_bytes(32));
    if (isset($_GET['install'])) {
        check($_SERVER['REQUEST_METHOD']==='POST' && localInstallAllowed()
            && hash_equals($_SESSION['token'],$_SERVER['HTTP_X_CSRF']??''),'Penyiapan lokal tidak tersedia.',403);
        installLocal();
        send(['ok'=>true]);
    }
    $db=connect();
    $db->exec("SET time_zone = '+00:00'");
    $user=user();
    if ($_SERVER['REQUEST_METHOD']==='GET') send(dashboard($user));
    check($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($_SESSION['token'],$_SERVER['HTTP_X_CSRF']??''),'Muat ulang halaman.',403);
    $input=json_decode(file_get_contents('php://input'),true);
    $action=$input['action']??'';
    if ($action==='logout') {
        $_SESSION=[];
        session_destroy();
        send(['ok'=>true]);
    }
    if (in_array($action,['register','login'],true)) {
        check(!$user,'Keluar dahulu dari akun aktif.');
        $username=field($input['username']??null);
        $password=$input['password']??null;
        check(is_string($password) && strlen($password)>=8 && strlen($password)<=72 && !str_contains($password,"\0"),'Gunakan kata sandi 8–72 byte.');
        if ($action==='register') {
            $faculty=$input['faculty']??'';
            if ($faculty!=='') check(is_string($faculty) && rows("SELECT code FROM faculties WHERE code=? AND status='Aktif'",[$faculty]),'Fakultas tidak tersedia.');
            queryDb('INSERT INTO users(faculty_code,username,name,password_hash) VALUES(?,?,?,?)',[$faculty===''?null:$faculty,$username,field($input['name']??null),password_hash($password,PASSWORD_DEFAULT)]);
            $id=$db->lastInsertId();
            $version=1;
        } else {
            $account=queryDb('SELECT id,password_hash,session_version FROM users WHERE username=? AND active=1 AND (local_demo=0 OR ?=1)',[$username,demoAllowed()])->fetch();
            check($account && password_verify($password,$account['password_hash']),'Username atau kata sandi salah, atau akun nonaktif.',401);
            $id=$account['id'];
            $version=$account['session_version'];
        }
        queryDb('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?',[$id]);
        session_regenerate_id(true);
        $_SESSION=['uid'=>$id,'sv'=>$version,'token'=>bin2hex(random_bytes(32))];
    } else {
        check($user,'Silakan masuk kembali.',401);
        if ($action==='profile' || $action==='screen') requireAccess($user,$action);
        if ($action==='profile') queryDb('UPDATE users SET name=? WHERE id=?',[field($input['name']??null),$user['id']]);
        elseif ($action==='edit') edit($user,$input);
        elseif ($action==='screen' && $user['role']==='mahasiswa') {
            $db->beginTransaction();
            $kb=knowledge();
            check(($input['version']??'')===hash('sha256',json_encode($kb)),'Aturan berubah. Muat ulang dan ulangi skrining.',409);
            $answers=$input['answers']??null;
            check(is_array($answers));
            $results=infer($kb,$answers);
            $snapshot=compact('answers','results','kb');
            queryDb('INSERT INTO screenings(user_id,snapshot) VALUES(?,?)',[$user['id'],json_encode($snapshot)]);
            $db->commit();
        } else send(['error'=>'Akses ditolak.'],403);
    }
    send(dashboard(user()));
} catch (InvalidArgumentException $e) {
    send(['error'=>$e->getMessage()],422);
} catch (Throwable $e) {
    if (($e->errorInfo[1]??0)===1062) send(['error'=>'Username atau kode sudah digunakan.'],409);
    error_log('Ruang Pulih: '.get_class($e).' '.$e->getCode());
    if ($_SERVER['REQUEST_METHOD']==='GET' && localInstallAllowed()) {
        send(['install'=>true,'token'=>$_SESSION['token']],503);
    }
    send(['error'=>'Periksa layanan MySQL, ekstensi pdo_mysql dan konfigurasi di README.'],503);
}
