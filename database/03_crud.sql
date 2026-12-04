-- Migrasi sekali setelah 01 dan 02. Data lama tetap digunakan.
BEGIN;
SET LOCAL search_path = wafior_piggy, pg_catalog;
CREATE TABLE IF NOT EXISTS wafior_web.audit_stok (
    nomor bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    waktu timestamptz NOT NULL DEFAULT clock_timestamp(),
    dokumen text NOT NULL, operasi text NOT NULL, sebelum jsonb NOT NULL, sesudah jsonb
);

CREATE OR REPLACE FUNCTION koreksi_mutasi() RETURNS trigger
LANGUAGE plpgsql SET search_path = wafior_piggy, pg_catalog AS $$
BEGIN
    IF OLD.jenis_mutasi <> 'masuk' AND pg_trigger_depth() = 1 THEN
        RAISE EXCEPTION 'Koreksi mutasi ini melalui dokumen sumber.';
    END IF;
    IF TG_OP='UPDATE' AND (to_jsonb(NEW)-'jumlah') IS DISTINCT FROM (to_jsonb(OLD)-'jumlah') THEN
        RAISE EXCEPTION 'Koreksi mutasi hanya mengubah jumlah.';
    END IF;
    UPDATE produk SET stok_minimum=stok_minimum WHERE id_produk=OLD.id_produk;
    IF TG_OP='DELETE' THEN RETURN OLD; END IF;
    RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS lindungi_mutasi_stok ON mutasi_stok;
CREATE TRIGGER lindungi_mutasi_stok BEFORE UPDATE OR DELETE ON mutasi_stok
FOR EACH ROW EXECUTE FUNCTION koreksi_mutasi();

CREATE OR REPLACE FUNCTION validasi_riwayat_stok() RETURNS trigger
LANGUAGE plpgsql SET search_path = wafior_piggy, pg_catalog AS $$
BEGIN
    -- Periksa setiap saldo historis, termasuk acara yang sudah selesai.
    IF EXISTS (
        SELECT 1 FROM (
            SELECT sum(d.delta) OVER (PARTITION BY d.lokasi ORDER BY m.waktu, substring(m.id_mutasi FROM 2)::bigint) AS saldo
            FROM mutasi_stok m CROSS JOIN LATERAL
            (VALUES(m.asal,-m.jumlah::bigint),(m.tujuan,m.jumlah::bigint)) d(lokasi,delta)
            WHERE m.id_produk=OLD.id_produk AND (d.lokasi='toko' OR d.lokasi ~ '^A[0-9]+$')
        ) x WHERE saldo < 0
    ) THEN RAISE EXCEPTION 'Koreksi membuat saldo historis negatif.'; END IF;
    RETURN NULL;
END;
$$;
DROP TRIGGER IF EXISTS cek_riwayat_koreksi ON mutasi_stok;
CREATE TRIGGER cek_riwayat_koreksi AFTER UPDATE OR DELETE ON mutasi_stok
FOR EACH ROW EXECUTE FUNCTION validasi_riwayat_stok();

CREATE OR REPLACE FUNCTION koreksi_dokumen_acara() RETURNS trigger
LANGUAGE plpgsql SET search_path = wafior_piggy, pg_catalog AS $$
BEGIN
    IF TG_TABLE_NAME='alokasi_acara' THEN
        IF TG_OP='DELETE' THEN
            DELETE FROM mutasi_stok WHERE id_alokasi=OLD.id_alokasi;
        ELSE
            IF (NEW.id_alokasi,NEW.id_acara,NEW.id_produk) IS DISTINCT FROM
               (OLD.id_alokasi,OLD.id_acara,OLD.id_produk) THEN
                RAISE EXCEPTION 'Identitas dan rute dokumen tetap.';
            END IF;
            UPDATE mutasi_stok SET jumlah=NEW.jumlah_alokasi WHERE id_alokasi=OLD.id_alokasi;
        END IF;
    ELSE
        IF TG_OP='DELETE' THEN
            DELETE FROM mutasi_stok WHERE id_pengeluaran=OLD.id_pengeluaran;
        ELSE
            IF (NEW.id_pengeluaran,NEW.id_acara,NEW.id_produk,NEW.jenis_pengeluaran) IS DISTINCT FROM
               (OLD.id_pengeluaran,OLD.id_acara,OLD.id_produk,OLD.jenis_pengeluaran) THEN
                RAISE EXCEPTION 'Identitas dan jenis pengeluaran tetap.';
            END IF;
            UPDATE mutasi_stok SET jumlah=NEW.jumlah WHERE id_pengeluaran=OLD.id_pengeluaran;
        END IF;
    END IF;
    IF NOT FOUND THEN RAISE EXCEPTION 'Dokumen tidak memiliki mutasi pasangan.'; END IF;
    IF TG_OP='DELETE' THEN RETURN OLD; END IF;
    RETURN NEW;
END;
$$;
CREATE OR REPLACE FUNCTION audit_koreksi_stok() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    INSERT INTO wafior_web.audit_stok(dokumen,operasi,sebelum,sesudah)
    VALUES(TG_TABLE_NAME,TG_OP,to_jsonb(OLD),CASE WHEN TG_OP='UPDATE' THEN to_jsonb(NEW) END);
    RETURN NULL;
END;
$$;
DROP TRIGGER IF EXISTS lindungi_alokasi_acara ON alokasi_acara;
CREATE TRIGGER lindungi_alokasi_acara BEFORE UPDATE OR DELETE ON alokasi_acara
FOR EACH ROW EXECUTE FUNCTION koreksi_dokumen_acara();
DROP TRIGGER IF EXISTS lindungi_pengeluaran_acara ON pengeluaran_acara;
CREATE TRIGGER lindungi_pengeluaran_acara BEFORE UPDATE OR DELETE ON pengeluaran_acara
FOR EACH ROW EXECUTE FUNCTION koreksi_dokumen_acara();
DO $$
DECLARE tabel text;
BEGIN
    FOREACH tabel IN ARRAY ARRAY['mutasi_stok','alokasi_acara','pengeluaran_acara'] LOOP
        EXECUTE format('DROP TRIGGER IF EXISTS audit_koreksi ON %I',tabel);
        EXECUTE format('CREATE TRIGGER audit_koreksi AFTER UPDATE OR DELETE ON %I FOR EACH ROW EXECUTE FUNCTION audit_koreksi_stok()',tabel);
    END LOOP;
END;
$$;
COMMIT;
