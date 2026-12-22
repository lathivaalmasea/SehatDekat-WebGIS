<?php
function adminSession(): void {
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('sehatdekat_admin');
    session_set_cookie_params(['lifetime'=>0,'path'=>dirname($_SERVER['SCRIPT_NAME']).'/',
        'httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
    if (isset($_SESSION['last_seen']) && time()-$_SESSION['last_seen'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['admin'])) $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function input(string $key,int $max,bool $optional=false,bool $trim=true): string {
    $value = $_POST[$key] ?? '';
    if (is_string($value) && $trim) $value = trim($value);
    if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen($value)>$max || (!$optional && $value==='')) {
        throw new InvalidArgumentException('Periksa isian '.$key.'.');
    }
    return $value;
}
function identifier(string $key,bool $optional=false): ?int {
    $value = input($key,10,$optional);
    if ($optional && $value==='') return null;
    $id = filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if ($id === false) throw new InvalidArgumentException('Pilihan '.$key.' tidak valid.');
    return $id;
}
function coordinate(string $key,int $max): float {
    $text = input($key,20);
    $value = filter_var($text,FILTER_VALIDATE_FLOAT);
    if ($value === false || !is_finite($value) || abs($value) > $max) {
        throw new InvalidArgumentException(ucfirst($key).' harus berada pada rentang -'.$max.' sampai '.$max.'.');
    }
    return $value;
}
function mutate(string $action): void {
    switch ($action) {
        case 'facility':
            $id = identifier('id',true);
            $date = input('tanggal_data',10,true);
            $parsed = $date ? DateTimeImmutable::createFromFormat('!Y-m-d',$date) : null;
            if ($date && (!$parsed || $parsed->format('Y-m-d') !== $date)) {
                throw new InvalidArgumentException('Tanggal data tidak valid.');
            }
            $args = [input('nama',180),identifier('kategori_id'),identifier('wilayah_id'),coordinate('latitude',90),coordinate('longitude',180),
                input('alamat',255,true),input('layanan',255,true),input('kontak',120,true),input('sumber',255,true),$date ?: null];
            $columns = 'nama,kategori_id,wilayah_id,latitude,longitude,alamat,layanan,kontak,sumber,tanggal_data';
            if ($id) run('UPDATE fasilitas_kesehatan SET '.str_replace(',','=?,',$columns).'=? WHERE id=?',[...$args,$id]);
            else run("INSERT INTO fasilitas_kesehatan ($columns) VALUES (?,?,?,?,?,?,?,?,?,?)",$args);
            break;
        case 'delete_facility':
            run('DELETE FROM fasilitas_kesehatan WHERE id=?',[identifier('id')]);
            break;
        case 'category':
            $id = identifier('id',true);
            $color = input('warna',7);
            if (!preg_match('/^#[0-9a-f]{6}$/i',$color)) throw new InvalidArgumentException('Warna kategori tidak valid.');
            $args = [input('nama',80),$color];
            if ($id) run('UPDATE kategori_fasilitas SET nama=?,warna=? WHERE id=?',[...$args,$id]);
            else run('INSERT INTO kategori_fasilitas (nama,warna) VALUES (?,?)',$args);
            break;
        case 'delete_category':
            run('DELETE FROM kategori_fasilitas WHERE id=?',[identifier('id')]);
            break;
        default:
            throw new InvalidArgumentException('Operasi tidak dikenal.');
    }
}
function adminSelect(string $name,array $rows,mixed $value,bool $required=false): void {
    echo '<select name="'.e($name).'" class="form-select" '.($required?'required':'').'><option value="">'.($required?'Pilih':'Semua').'</option>';
    foreach ($rows as $row) echo '<option value="'.e($row['id']).'" '.((string)$value===(string)$row['id']?'selected':'').'>'.e($row['nama']).'</option>';
    echo '</select>';
}

