<?php
require_once __DIR__.'/db.php';
// PostgreSQL menyimpan data sesi lintas instance. Cookie hanya memuat ID acak.
final class SesiAdmin implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function open(string $path,string $name): bool {return true;}
    public function close(): bool {return true;}
    public function read(string $id): string|false {
        $data=query('SELECT data FROM wafior_web.sesi_admin WHERE kunci=? AND berlaku_sampai>now()', [hash('sha256',$id)])->fetchColumn();
        return $data === false ? '' : base64_decode($data,true);
    }
    public function validateId(string $id): bool {
        return (bool)query('SELECT 1 FROM wafior_web.sesi_admin WHERE kunci=? AND berlaku_sampai>now()', [hash('sha256',$id)])->fetchColumn();
    }
    public function write(string $id,string $data): bool {
        query("INSERT INTO wafior_web.sesi_admin(kunci,data,berlaku_sampai) VALUES (?,?,now()+interval '2 hours')
            ON CONFLICT(kunci) DO UPDATE SET data=excluded.data,berlaku_sampai=excluded.berlaku_sampai",
            [hash('sha256',$id),base64_encode($data)]);
        return true;
    }
    public function updateTimestamp(string $id,string $data): bool {
        query("UPDATE wafior_web.sesi_admin SET berlaku_sampai=now()+interval '2 hours' WHERE kunci=?", [hash('sha256',$id)]);
        return true;
    }
    public function destroy(string $id): bool {
        query('DELETE FROM wafior_web.sesi_admin WHERE kunci=?',[hash('sha256',$id)]);
        return true;
    }
    public function gc(int $max_lifetime): int|false {
        return query('DELETE FROM wafior_web.sesi_admin WHERE berlaku_sampai<=now()')->rowCount();
    }
}
