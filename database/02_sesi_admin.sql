-- Jalankan satu kali pada database tujuan, dengan user koneksi aplikasi.
CREATE SCHEMA IF NOT EXISTS wafior_web;
CREATE TABLE IF NOT EXISTS wafior_web.sesi_admin (
    kunci char(64) PRIMARY KEY,
    data text NOT NULL,
    berlaku_sampai timestamptz NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_sesi_kedaluwarsa ON wafior_web.sesi_admin(berlaku_sampai);
