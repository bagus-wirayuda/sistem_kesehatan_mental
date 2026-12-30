<?php
require __DIR__.'/../db.php';
require __DIR__.'/../local.php';
require __DIR__.'/../inference.php';
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!session_start(['use_strict_mode'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'])) send(['error'=>'Penyimpanan sesi PHP belum tersedia.'],500);

// Area dan aksi yang diizinkan. Izin peran tetap diperiksa di tabel role_permissions.
const RECORD_MODES = [
    'pengguna'=>['update'],
    'konten'=>['create','update','delete'],
    'data-master'=>['create','update','delete'],
    'gejala'=>['create','update','delete'],
    'bobot'=>['create','update','delete'],
    'solusi'=>['update'],
    'umum'=>['update'],
    'diagnosis'=>['update'],
];
const KB_AREAS = ['gejala','bobot','solusi','umum','diagnosis'];
const REVISION_ACTIONS = ['create'=>'tambah','update'=>'ubah','delete'=>'hapus'];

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
function ctype_digit_safe($v): bool {
    return is_string($v) && preg_match('/^[0-9]+$/D',$v);
}
function user() {
    return queryDb('SELECT id,name,role,(SELECT label FROM faculties WHERE code=users.faculty_code) AS faculty FROM users WHERE id=? AND active=1 AND session_version=?',[$_SESSION['uid']??0,$_SESSION['sv']??0])->fetch(PDO::FETCH_ASSOC);
}
function requireAccess(array $user,string $permission): void {
    check(rows('SELECT 1 FROM role_permissions WHERE role_code=? AND permission_code=?',
        [$user['role'],$permission]),'Akses ditolak.',403);
}
function dashboard($user): array {
    $data=['user'=>$user,'token'=>$_SESSION['token']];
    $data['posts']=rows('SELECT slug,title,intro,body,section FROM posts ORDER BY slug');
    $data['faculties']=rows("SELECT code,label FROM faculties WHERE status='Aktif' ORDER BY label");
    $data['butir']=(int)rows('SELECT COUNT(*) FROM symptoms')[0][0];
    if (!$user) return $data;
    $role=$user['role'];
    requireAccess($user,match($role) {
        'mahasiswa'=>'history','admin'=>'reports','pakar'=>'knowledge',default=>'denied'
    });
    if ($role==='mahasiswa') {
        $kb=knowledge();
        $data['version']=hash('sha256',json_encode($kb));
        $data['questions']=$kb['questions'];
        $data['options']=$kb['options'];
        $data['history']=[];
        foreach (rows('SELECT id,created_at,snapshot FROM screenings WHERE user_id=? ORDER BY id DESC',[$user['id']]) as [$id,$date,$json]) {
            $data['history'][]=compact('id','date')+json_decode($json,true);
        }
        return $data;
    }
    $data['logs']=rows('SELECT created_at,action,area,entry_code FROM revisions WHERE actor=? ORDER BY id DESC LIMIT 200',[$user['id']]);
    $data['maks']=['P1'=>groupMax('P1'),'P2'=>groupMax('P2'),'P3'=>groupMax('P3')];
    if ($role==='admin') {
        $data['tables']=[
            'konten'=>rows('SELECT slug,title,intro,body,section FROM posts ORDER BY slug'),
            'pengguna'=>rows("SELECT id,name,role,IF(active,'Aktif','Nonaktif'),username FROM users ORDER BY id"),
            'data-master'=>rows('SELECT code,label,status FROM faculties ORDER BY code')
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

// Skor maksimum satu kelompok mengikuti jumlah gejala dan bobot tertinggi yang berlaku sekarang.
function groupMax(string $group): int {
    return (int)rows('SELECT 2*COUNT(*)*(SELECT MAX(weight) FROM frequencies) FROM symptoms WHERE category=?',[$group])[0][0];
}

// Satu pintu untuk tambah, ubah, dan hapus. Izin dan aturan diperiksa di server.
function recordChange(array $user, array $input): void {
    global $db;
    $area=$input['area']??'';
    $mode=$input['mode']??'';
    check(is_string($area) && isset(RECORD_MODES[$area]) && is_string($mode) && in_array($mode,RECORD_MODES[$area],true),'Aksi ini tidak tersedia untuk data tersebut.',403);
    requireAccess($user,'edit.'.$area);
    $row=$input['row']??[];
    $db->beginTransaction();

    if ($area==='pengguna') {
        check(is_array($row) && array_is_list($row) && count($row)>=4,'Periksa isi kolom.');
        $code=field($row[0],16);
        check(ctype_digit_safe($code) && (int)$code!==$user['id'],'Ubah profil sendiri melalui Pengaturan.');
        $name=field($row[1],60);
        check(in_array($row[2]??'',['mahasiswa','pakar','admin'],true) && in_array($row[3]??'',['Aktif','Nonaktif'],true),'Peran atau status tidak valid.');
        check(rows('SELECT id FROM users WHERE id=? FOR UPDATE',[$code]),'Akun tidak ditemukan.',404);
        queryDb('UPDATE users SET name=?,role=?,active=?,session_version=session_version+1 WHERE id=?',[$name,$row[2],(int)($row[3]==='Aktif'),$code]);
    } elseif ($area==='konten') {
        if ($mode==='delete') {
            $code=field($input['code']??null,80);
        } else {
            check(is_array($row) && array_is_list($row) && count($row)>=5,'Periksa isi kolom.');
            $code=field($row[0],80);
            check(preg_match('/^[a-z0-9-]+$/D',$code),'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.');
            $title=field($row[1],120);
            $intro=field($row[2],220);
            $body=field($row[3],5000);
            $section=$row[4]??'';
            check(in_array($section,['pengetahuan','berita'],true),'Rubrik tidak valid.');
        }
        if ($mode!=='create') check(rows('SELECT slug FROM posts WHERE slug=? FOR UPDATE',[$code]),'Entri tidak ditemukan.',404);
        if ($mode==='delete') queryDb('DELETE FROM posts WHERE slug=?',[$code]);
        elseif ($mode==='create') queryDb('INSERT INTO posts(slug,title,intro,body,section) VALUES(?,?,?,?,?)',[$code,$title,$intro,$body,$section]);
        else queryDb('UPDATE posts SET title=?,intro=?,body=?,section=? WHERE slug=?',[$title,$intro,$body,$section,$code]);
    } elseif ($area==='data-master') {
        if ($mode==='delete') {
            $code=field($input['code']??null,16);
            check(rows('SELECT code FROM faculties WHERE code=? FOR UPDATE',[$code]),'Fakultas tidak ditemukan.',404);
            queryDb('DELETE FROM faculties WHERE code=?',[$code]);
        } else {
            check(is_array($row) && array_is_list($row) && count($row)>=3,'Periksa isi kolom.');
            $code=field($row[0],16);
            check(preg_match('/^[A-Za-z0-9_-]{2,16}$/D',$code),'Kode hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah (2–16 karakter).');
            $label=field($row[1],120);
            check(in_array($row[2]??'',['Aktif','Nonaktif'],true),'Status tidak valid.');
            if ($mode==='create') {
                queryDb('INSERT INTO faculties(code,label,status) VALUES(?,?,?)',[$code,$label,$row[2]]);
            } else {
                check(rows('SELECT code FROM faculties WHERE code=? FOR UPDATE',[$code]),'Fakultas tidak ditemukan.',404);
                queryDb('UPDATE faculties SET label=?,status=? WHERE code=?',[$label,$row[2],$code]);
            }
        }
    } elseif ($area==='gejala') {
        if ($mode==='delete') {
            $code=field($input['code']??null,4);
            check(rows('SELECT code FROM symptoms WHERE code=? FOR UPDATE',[$code]),'Gejala tidak ditemukan.',404);
            queryDb('DELETE FROM symptoms WHERE code=?',[$code]);
        } else {
            check(is_array($row) && array_is_list($row) && count($row)>=3,'Periksa isi kolom.');
            $statement=field($row[1],250);
            check(in_array($row[2]??'',['P1','P2','P3'],true),'Kelompok tidak valid.');
            if ($mode==='create') {
                $next=(int)rows("SELECT COALESCE(MAX(CAST(SUBSTRING(code,2) AS UNSIGNED)),0)+1 FROM symptoms FOR UPDATE")[0][0];
                $code=sprintf('G%03d',$next);
                queryDb('INSERT INTO symptoms(code,statement,category) VALUES(?,?,?)',[$code,$statement,$row[2]]);
            } else {
                $code=field($row[0],4);
                check(preg_match('/^G[0-9]{3}$/D',$code),'Kode gejala tidak valid.');
                check(rows('SELECT code FROM symptoms WHERE code=? FOR UPDATE',[$code]),'Gejala tidak ditemukan.',404);
                queryDb('UPDATE symptoms SET statement=?,category=? WHERE code=?',[$statement,$row[2],$code]);
            }
        }
    } elseif ($area==='bobot') {
        if ($mode==='delete') {
            $code=field($input['code']??null,1);
            check(rows('SELECT weight FROM frequencies WHERE weight=? FOR UPDATE',[$code]),'Bobot tidak ditemukan.',404);
            queryDb('DELETE FROM frequencies WHERE weight=?',[$code]);
        } else {
            check(is_array($row) && array_is_list($row) && count($row)>=2,'Periksa isi kolom.');
            $label=field($row[1],40);
            if ($mode==='create') {
                check(ctype_digit_safe($row[0]??'') && strlen((string)$row[0])===1 && (int)$row[0]<=9,'Bobot harus angka 0–9.');
                $code=(string)(int)$row[0];
                check(!rows('SELECT weight FROM frequencies WHERE weight=?',[$code]),'Bobot itu sudah ada.',409);
                queryDb('INSERT INTO frequencies(weight,label) VALUES(?,?)',[(int)$code,$label]);
            } else {
                $code=field($row[0],1);
                check(rows('SELECT weight FROM frequencies WHERE weight=? FOR UPDATE',[$code]),'Bobot tidak ditemukan.',404);
                queryDb('UPDATE frequencies SET label=? WHERE weight=?',[$label,$code]);
            }
        }
    } elseif ($area==='solusi') {
        check(is_array($row) && array_is_list($row) && count($row)>=2,'Periksa isi kolom.');
        $code=field($row[0],16);
        check(preg_match('/^(P[123])-([1-5])$/D',$code,$rule),'Kode saran tidak valid.');
        $tip=field($row[1],500);
        check(rows('SELECT 1 FROM guidance WHERE category=? AND tier=? FOR UPDATE',[$rule[1],$rule[2]]),'Saran tidak ditemukan.',404);
        queryDb('UPDATE guidance SET tip=? WHERE category=? AND tier=?',[$tip,$rule[1],$rule[2]]);
    } elseif ($area==='umum') {
        check(is_array($row) && array_is_list($row) && count($row)>=2,'Periksa isi kolom.');
        $code=field($row[0],1);
        check(preg_match('/^[1-5]$/D',$code),'Tingkat tidak valid.');
        $advice=field($row[1],500);
        check(rows('SELECT id FROM levels WHERE id=? FOR UPDATE',[$code]),'Tingkat tidak ditemukan.',404);
        queryDb('UPDATE levels SET advice=? WHERE id=?',[$advice,$code]);
    } elseif ($area==='diagnosis') {
        check(is_array($row) && array_is_list($row) && count($row)===6,'Periksa isi kolom.');
        $code=field($row[0],2);
        check(in_array($code,['P1','P2','P3'],true) && ($row[1]??'')==='0','Kode kelompok tidak valid.');
        $limits=rows('SELECT tier,minimum FROM thresholds WHERE category=? ORDER BY tier FOR UPDATE',[$code]);
        check($limits,'Kelompok tidak ditemukan.',404);
        $max=groupMax($code);
        $prev=-1;
        foreach ($limits as [$tier]) {
            $min=$row[$tier]??'';
            check(ctype_digit_safe($min) && (int)$min>$prev && (int)$min<=$max,"Ambang harus naik dari 0 hingga paling tinggi $max.");
            $prev=(int)$min;
            queryDb('UPDATE thresholds SET minimum=? WHERE category=? AND tier=?',[$prev,$code,$tier]);
        }
    }

    // Setiap perubahan basis pengetahuan harus lulus pemeriksaan aturan sebelum disimpan.
    if (in_array($area,KB_AREAS,true)) {
        try {
            knowledge();
        } catch (RuntimeException $e) {
            $db->rollBack();
            send(['error'=>$e->getMessage()],422);
        }
    }
    queryDb('INSERT INTO revisions(actor,area,entry_code,action) VALUES(?,?,?,?)',[$user['id'],$area,$code,REVISION_ACTIONS[$mode]]);
    $db->commit();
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
            $account=queryDb('SELECT id,password_hash,session_version FROM users WHERE username=? AND active=1',[$username])->fetch(PDO::FETCH_ASSOC);
            check($account && password_verify($password,$account['password_hash']),'Username atau kata sandi salah, atau akun nonaktif.',401);
            $id=$account['id'];
            $version=$account['session_version'];
        }
        queryDb('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?',[$id]);
        session_regenerate_id(true);
        $_SESSION=['uid'=>$id,'sv'=>$version,'token'=>bin2hex(random_bytes(32))];
    } else {
        check($user,'Silakan masuk kembali.',401);
        if ($action==='profile' || $action==='password') requireAccess($user,'profile');
        if ($action==='screen') requireAccess($user,'screen');
        if ($action==='profile') {
            queryDb('UPDATE users SET name=? WHERE id=?',[field($input['name']??null,60),$user['id']]);
        } elseif ($action==='password') {
            $current=$input['current']??null;
            $new=$input['password']??null;
            $hash=queryDb('SELECT password_hash FROM users WHERE id=?',[$user['id']])->fetchColumn();
            check(is_string($current) && $current!=='' && password_verify($current,$hash),'Kata sandi saat ini salah.');
            check(is_string($new) && strlen($new)>=8 && strlen($new)<=72 && !str_contains($new,"\0"),'Gunakan kata sandi baru 8–72 byte.');
            queryDb('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$user['id']]);
            session_regenerate_id(true);
            $_SESSION['sv']=(int)queryDb('SELECT session_version FROM users WHERE id=?',[$user['id']])->fetchColumn();
        } elseif ($action==='record') {
            recordChange($user,$input);
        } elseif ($action==='screen' && $user['role']==='mahasiswa') {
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
    $code=$e->errorInfo[1]??0;
    if ($code===1062) send(['error'=>'Kode, username, atau nama unik sudah digunakan.'],409);
    if ($code===1451) send(['error'=>'Data masih dipakai oleh entri lain. Ubah statusnya menjadi Nonaktif.'],409);
    error_log('Ruang Pulih: '.get_class($e).' '.$e->getCode());
    if ($_SERVER['REQUEST_METHOD']==='GET' && localInstallAllowed()) {
        send(['install'=>true,'token'=>$_SESSION['token']],503);
    }
    send(['error'=>'Periksa layanan MySQL, ekstensi pdo_mysql dan konfigurasi di README.'],503);
}
