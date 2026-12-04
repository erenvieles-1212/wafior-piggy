-- Wafior & Piggy | KOM120F | PostgreSQL 16+
-- Di DBeaver pilih database tujuan, buka file, lalu Execute SQL Script.
-- Instal sekali pada schema baru. Seluruh instalasi dan contoh data bersifat atomik.
-- Untuk pesanan baru: BEGIN, INSERT induk, subclass, detail, lalu COMMIT.
-- Kirim melalui UPDATE status='dikirim', kemudian 'selesai'. Stok bergerak saat dikirim.
-- Alokasi/pengeluaran otomatis menghasilkan mutasi. Input manual hanya untuk stok masuk.
BEGIN;
CREATE SCHEMA wafior_piggy;
SET LOCAL search_path TO wafior_piggy, pg_catalog;
SET LOCAL TIME ZONE 'Asia/Jakarta';

CREATE SEQUENCE seq_kategori;
CREATE TABLE kategori (
    id_kategori varchar(20) DEFAULT ('K' || nextval('wafior_piggy.seq_kategori'))
        CONSTRAINT pk_kategori PRIMARY KEY
        CONSTRAINT chk_kategori_kode CHECK (id_kategori ~ '^K[1-9][0-9]*$'),
    nama_kategori varchar(50) NOT NULL UNIQUE CHECK (btrim(nama_kategori) <> '')
);
ALTER SEQUENCE seq_kategori OWNED BY kategori.id_kategori;

CREATE SEQUENCE seq_produk;
CREATE TABLE produk (
    id_produk varchar(20) DEFAULT ('P' || nextval('wafior_piggy.seq_produk'))
        CONSTRAINT pk_produk PRIMARY KEY
        CONSTRAINT chk_produk_kode CHECK (id_produk ~ '^P[1-9][0-9]*$'),
    id_kategori varchar(20) NOT NULL CONSTRAINT fk_produk_kategori REFERENCES kategori ON DELETE RESTRICT,
    nama_produk varchar(200) NOT NULL CHECK (btrim(nama_produk) <> ''),
    harga_jual integer NOT NULL CONSTRAINT chk_produk_harga CHECK (harga_jual >= 0),
    stok_minimum integer NOT NULL DEFAULT 10 CHECK (stok_minimum >= 0),
    status_aktif boolean NOT NULL DEFAULT true
);
ALTER SEQUENCE seq_produk OWNED BY produk.id_produk;

CREATE SEQUENCE seq_customer;
CREATE TABLE customer (
    id_customer varchar(20) DEFAULT ('C' || nextval('wafior_piggy.seq_customer'))
        CONSTRAINT pk_customer PRIMARY KEY
        CONSTRAINT chk_customer_kode CHECK (id_customer ~ '^C[1-9][0-9]*$'),
    nama varchar(100) NOT NULL CHECK (btrim(nama) <> ''),
    no_telepon varchar(25), username_sosmed varchar(100), alamat text
);
ALTER SEQUENCE seq_customer OWNED BY customer.id_customer;

CREATE SEQUENCE seq_platform;
CREATE TABLE platform (
    id_platform varchar(20) DEFAULT ('PL' || nextval('wafior_piggy.seq_platform'))
        CONSTRAINT pk_platform PRIMARY KEY
        CONSTRAINT chk_platform_kode CHECK (id_platform ~ '^PL[1-9][0-9]*$'),
    nama_platform varchar(50) NOT NULL UNIQUE,
    tipe_platform varchar(20) NOT NULL CHECK (tipe_platform IN ('marketplace','media_sosial'))
);
ALTER SEQUENCE seq_platform OWNED BY platform.id_platform;

CREATE SEQUENCE seq_pesanan;
CREATE TABLE pesanan (
    id_pesanan varchar(20) DEFAULT ('O' || nextval('wafior_piggy.seq_pesanan'))
        CONSTRAINT pk_pesanan PRIMARY KEY
        CONSTRAINT chk_pesanan_kode CHECK (id_pesanan ~ '^O[1-9][0-9]*$'),
    id_customer varchar(20) NOT NULL REFERENCES customer ON DELETE RESTRICT,
    id_platform varchar(20) NOT NULL REFERENCES platform ON DELETE RESTRICT,
    tanggal_pesan timestamptz NOT NULL DEFAULT current_timestamp,
    status varchar(15) NOT NULL DEFAULT 'baru'
        CHECK (status IN ('baru','diproses','dikirim','selesai','dibatalkan')),
    catatan text,
    jenis_pesanan varchar(10) NOT NULL CHECK (jenis_pesanan IN ('reguler','custom')),
    UNIQUE (id_pesanan, jenis_pesanan)
);
ALTER SEQUENCE seq_pesanan OWNED BY pesanan.id_pesanan;

CREATE TABLE pesanan_reguler (
    id_pesanan varchar(20) PRIMARY KEY,
    metode_pengiriman varchar(80) NOT NULL CHECK (btrim(metode_pengiriman) <> ''),
    jenis_pesanan varchar(10) GENERATED ALWAYS AS ('reguler'::varchar) STORED,
    FOREIGN KEY (id_pesanan, jenis_pesanan) REFERENCES pesanan (id_pesanan, jenis_pesanan)
        ON DELETE CASCADE
);

CREATE TABLE pesanan_custom (
    id_pesanan varchar(20) PRIMARY KEY,
    deskripsi_khusus text NOT NULL CHECK (btrim(deskripsi_khusus) <> ''),
    deadline date NOT NULL,
    persentase_dp numeric(5,2) NOT NULL CHECK (persentase_dp BETWEEN 0 AND 100),
    jenis_pesanan varchar(10) GENERATED ALWAYS AS ('custom'::varchar) STORED,
    FOREIGN KEY (id_pesanan, jenis_pesanan) REFERENCES pesanan (id_pesanan, jenis_pesanan)
        ON DELETE CASCADE
);

-- Pada COMMIT, setiap induk yang masih ada harus punya subclass yang cocok.
CREATE FUNCTION cek_subclass() RETURNS trigger LANGUAGE plpgsql
SET search_path = wafior_piggy, pg_catalog AS $$
DECLARE kode varchar(20);
BEGIN
    IF TG_TABLE_NAME = 'pesanan' THEN kode := NEW.id_pesanan;
    ELSE kode := OLD.id_pesanan;
    END IF;
    IF EXISTS (
        SELECT 1 FROM pesanan p WHERE p.id_pesanan = kode AND
          ((p.jenis_pesanan = 'reguler' AND NOT EXISTS
              (SELECT 1 FROM pesanan_reguler r WHERE r.id_pesanan = kode))
           OR (p.jenis_pesanan = 'custom' AND NOT EXISTS
              (SELECT 1 FROM pesanan_custom c WHERE c.id_pesanan = kode)))
    ) THEN RAISE EXCEPTION 'Subclass belum lengkap untuk %', kode;
    END IF;
    RETURN NULL;
END;
$$;

CREATE CONSTRAINT TRIGGER cek_subclass_pesanan AFTER INSERT OR UPDATE ON pesanan
DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cek_subclass();

CREATE CONSTRAINT TRIGGER cek_subclass_pesanan_reguler AFTER DELETE OR UPDATE ON pesanan_reguler
DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cek_subclass();

CREATE CONSTRAINT TRIGGER cek_subclass_pesanan_custom AFTER DELETE OR UPDATE ON pesanan_custom
DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cek_subclass();

CREATE TABLE detail_pesanan (
    id_pesanan varchar(20) REFERENCES pesanan ON DELETE CASCADE,
    id_produk varchar(20) REFERENCES produk ON DELETE RESTRICT,
    jumlah integer NOT NULL CHECK (jumlah > 0),
    harga_satuan integer NOT NULL CHECK (harga_satuan >= 0),
    CONSTRAINT pk_detail_pesanan PRIMARY KEY (id_pesanan,id_produk)
);

CREATE SEQUENCE seq_acara;
CREATE TABLE acara (
    id_acara varchar(20) DEFAULT ('A' || nextval('wafior_piggy.seq_acara'))
        CONSTRAINT pk_acara PRIMARY KEY
        CONSTRAINT chk_acara_kode CHECK (id_acara ~ '^A[1-9][0-9]*$'),
    nama_acara varchar(120) NOT NULL CHECK (btrim(nama_acara) <> ''),
    tipe_acara varchar(20) NOT NULL CHECK (tipe_acara IN ('art_market','sponsor')),
    tanggal_mulai date NOT NULL, tanggal_selesai date NOT NULL,
    lokasi varchar(150) NOT NULL,
    CONSTRAINT chk_acara_tanggal CHECK (tanggal_selesai >= tanggal_mulai)
);
ALTER SEQUENCE seq_acara OWNED BY acara.id_acara;

CREATE SEQUENCE seq_alokasi_acara;
CREATE TABLE alokasi_acara (
    id_alokasi varchar(20) DEFAULT ('AL' || nextval('wafior_piggy.seq_alokasi_acara'))
        CONSTRAINT pk_alokasi_acara PRIMARY KEY
        CONSTRAINT chk_alokasi_acara_kode CHECK (id_alokasi ~ '^AL[1-9][0-9]*$'),
    id_acara varchar(20) NOT NULL REFERENCES acara ON DELETE RESTRICT,
    id_produk varchar(20) NOT NULL REFERENCES produk ON DELETE RESTRICT,
    tgl_alokasi date NOT NULL DEFAULT current_date,
    jumlah_alokasi integer NOT NULL CHECK (jumlah_alokasi > 0),
    UNIQUE (id_alokasi,id_produk)
);
ALTER SEQUENCE seq_alokasi_acara OWNED BY alokasi_acara.id_alokasi;

CREATE SEQUENCE seq_pengeluaran_acara;
CREATE TABLE pengeluaran_acara (
    id_pengeluaran varchar(20) DEFAULT ('E' || nextval('wafior_piggy.seq_pengeluaran_acara'))
        CONSTRAINT pk_pengeluaran_acara PRIMARY KEY
        CONSTRAINT chk_pengeluaran_acara_kode CHECK (id_pengeluaran ~ '^E[1-9][0-9]*$'),
    id_acara varchar(20) NOT NULL REFERENCES acara ON DELETE RESTRICT,
    id_produk varchar(20) NOT NULL REFERENCES produk ON DELETE RESTRICT,
    tgl_out date NOT NULL DEFAULT current_date,
    jenis_pengeluaran varchar(10) NOT NULL CHECK (jenis_pengeluaran IN ('terjual','sponsor','retur')),
    jumlah integer NOT NULL CHECK (jumlah > 0),
    nilai_penjualan bigint NOT NULL,
    CONSTRAINT chk_pengeluaran_nilai CHECK (
        (jenis_pengeluaran = 'terjual' AND nilai_penjualan > 0) OR
        (jenis_pengeluaran IN ('sponsor','retur') AND nilai_penjualan = 0)
    ),
    UNIQUE (id_pengeluaran,id_produk)
);
ALTER SEQUENCE seq_pengeluaran_acara OWNED BY pengeluaran_acara.id_pengeluaran;

CREATE SEQUENCE seq_mutasi_stok;
CREATE TABLE mutasi_stok (
    id_mutasi varchar(20) DEFAULT ('M' || nextval('wafior_piggy.seq_mutasi_stok'))
        CONSTRAINT pk_mutasi_stok PRIMARY KEY
        CONSTRAINT chk_mutasi_stok_kode CHECK (id_mutasi ~ '^M[1-9][0-9]*$'),
    id_produk varchar(20) NOT NULL CONSTRAINT fk_mutasi_produk REFERENCES produk ON DELETE RESTRICT,
    id_pesanan varchar(20), id_alokasi varchar(20) UNIQUE, id_pengeluaran varchar(20) UNIQUE,
    waktu timestamptz NOT NULL DEFAULT clock_timestamp(),
    jenis_mutasi varchar(20) NOT NULL,
    jumlah integer NOT NULL CONSTRAINT chk_mutasi_jumlah CHECK (jumlah > 0),
    asal varchar(30) NOT NULL, tujuan varchar(30) NOT NULL,
    CONSTRAINT fk_mutasi_detail FOREIGN KEY (id_pesanan,id_produk) REFERENCES detail_pesanan ON DELETE RESTRICT,
    CONSTRAINT fk_mutasi_alokasi FOREIGN KEY (id_alokasi,id_produk) REFERENCES alokasi_acara(id_alokasi,id_produk) ON DELETE RESTRICT,
    CONSTRAINT fk_mutasi_pengeluaran FOREIGN KEY (id_pengeluaran,id_produk) REFERENCES pengeluaran_acara(id_pengeluaran,id_produk) ON DELETE RESTRICT,
    UNIQUE (id_pesanan,id_produk),
    CONSTRAINT chk_mutasi_sumber CHECK (
        (jenis_mutasi='masuk' AND num_nonnulls(id_pesanan,id_alokasi,id_pengeluaran)=0)
        OR (num_nonnulls(id_pesanan,id_alokasi,id_pengeluaran)=1 AND (
            (jenis_mutasi='kirim_pesanan' AND id_pesanan IS NOT NULL) OR
            (jenis_mutasi='alokasi_acara' AND id_alokasi IS NOT NULL) OR
            (jenis_mutasi IN ('jual_acara','sponsor_acara','retur_acara') AND id_pengeluaran IS NOT NULL)
        ))
    ),
    CONSTRAINT chk_mutasi_arah CHECK (
        (jenis_mutasi='masuk' AND asal='produksi' AND tujuan='toko') OR
        (jenis_mutasi='kirim_pesanan' AND asal='toko' AND tujuan='pelanggan') OR
        (jenis_mutasi='alokasi_acara' AND asal='toko' AND tujuan ~ '^A[1-9][0-9]*$') OR
        (asal ~ '^A[1-9][0-9]*$' AND (
            (jenis_mutasi='jual_acara' AND tujuan='pelanggan') OR
            (jenis_mutasi='sponsor_acara' AND tujuan='penerima_sponsor') OR
            (jenis_mutasi='retur_acara' AND tujuan='toko')
        ))
    )
);
ALTER SEQUENCE seq_mutasi_stok OWNED BY mutasi_stok.id_mutasi;

CREATE INDEX idx_mutasi_produk_waktu ON mutasi_stok(id_produk,waktu);
-- Saldo diperiksa pada urutan pencatatan. Waktu adalah waktu posting, tanggal dokumen tetap tersimpan.
CREATE FUNCTION cek_mutasi() RETURNS trigger LANGUAGE plpgsql
SET search_path = wafior_piggy, pg_catalog AS $$
DECLARE saldo bigint;
BEGIN
    IF NEW.jenis_mutasi <> 'masuk' AND pg_trigger_depth() = 1 THEN
        RAISE EXCEPTION 'Catat pengiriman, alokasi atau pengeluaran melalui dokumen sumber.';
    END IF;
    -- Serialisasi penulis per produk; di isolasi lebih tinggi konflik bisa meminta retry.
    UPDATE produk SET stok_minimum = stok_minimum WHERE id_produk = NEW.id_produk;
    NEW.waktu := clock_timestamp();
    IF NEW.asal <> 'produksi' THEN
        SELECT coalesce(sum(CASE WHEN tujuan = NEW.asal THEN jumlah
                                 WHEN asal = NEW.asal THEN -jumlah ELSE 0 END),0)
        INTO saldo FROM mutasi_stok WHERE id_produk = NEW.id_produk;
        IF saldo < NEW.jumlah THEN
            RAISE EXCEPTION 'Stok % di % hanya %, diminta %', NEW.id_produk, NEW.asal, saldo, NEW.jumlah;
        END IF;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER cek_mutasi BEFORE INSERT ON mutasi_stok FOR EACH ROW EXECUTE FUNCTION cek_mutasi();

CREATE FUNCTION tolak_perubahan() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Dokumen atau mutasi yang sudah diposting bersifat tetap: %', TG_TABLE_NAME;
END;
$$;

CREATE TRIGGER lindungi_mutasi_stok BEFORE UPDATE OR DELETE ON mutasi_stok
FOR EACH ROW EXECUTE FUNCTION tolak_perubahan();

CREATE TRIGGER lindungi_alokasi_acara BEFORE UPDATE OR DELETE ON alokasi_acara
FOR EACH ROW EXECUTE FUNCTION tolak_perubahan();

CREATE TRIGGER lindungi_pengeluaran_acara BEFORE UPDATE OR DELETE ON pengeluaran_acara
FOR EACH ROW EXECUTE FUNCTION tolak_perubahan();

CREATE FUNCTION posting_acara() RETURNS trigger LANGUAGE plpgsql
SET search_path = wafior_piggy, pg_catalog AS $$
BEGIN
    IF TG_TABLE_NAME = 'alokasi_acara' THEN
        INSERT INTO mutasi_stok(id_produk,id_alokasi,jenis_mutasi,jumlah,asal,tujuan)
        VALUES (NEW.id_produk,NEW.id_alokasi,'alokasi_acara',NEW.jumlah_alokasi,'toko',NEW.id_acara);
    ELSE
        INSERT INTO mutasi_stok(id_produk,id_pengeluaran,jenis_mutasi,jumlah,asal,tujuan)
        VALUES (NEW.id_produk,NEW.id_pengeluaran,
            CASE NEW.jenis_pengeluaran WHEN 'terjual' THEN 'jual_acara'
            WHEN 'sponsor' THEN 'sponsor_acara' ELSE 'retur_acara' END,
            NEW.jumlah,NEW.id_acara,
            CASE NEW.jenis_pengeluaran WHEN 'terjual' THEN 'pelanggan'
            WHEN 'sponsor' THEN 'penerima_sponsor' ELSE 'toko' END);
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER posting_alokasi AFTER INSERT ON alokasi_acara FOR EACH ROW EXECUTE FUNCTION posting_acara();
CREATE TRIGGER posting_pengeluaran AFTER INSERT ON pengeluaran_acara FOR EACH ROW EXECUTE FUNCTION posting_acara();

CREATE FUNCTION jaga_detail() RETURNS trigger LANGUAGE plpgsql
SET search_path = wafior_piggy, pg_catalog AS $$
DECLARE kode varchar(20); tahap text;
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.id_pesanan <> OLD.id_pesanan THEN
        RAISE EXCEPTION 'Baris detail tidak dapat dipindah antar pesanan.';
    END IF;
    IF TG_OP = 'DELETE' THEN kode := OLD.id_pesanan; ELSE kode := NEW.id_pesanan; END IF;
    -- Tulis versi induk agar pengiriman dan perubahan detail bersamaan tetap konsisten.
    UPDATE pesanan SET catatan=catatan WHERE id_pesanan=kode RETURNING status INTO tahap;
    IF tahap IN ('dikirim','selesai','dibatalkan') THEN RAISE EXCEPTION 'Detail pesanan % sudah ditutup', kode; END IF;
    IF TG_OP = 'DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
END;
$$;
CREATE TRIGGER jaga_detail BEFORE INSERT OR UPDATE OR DELETE ON detail_pesanan FOR EACH ROW EXECUTE FUNCTION jaga_detail();

CREATE FUNCTION tahap_pesanan() RETURNS trigger LANGUAGE plpgsql
SET search_path = wafior_piggy, pg_catalog AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.status <> 'baru' THEN RAISE EXCEPTION 'Status awal harus baru'; END IF;
    ELSIF OLD.status <> NEW.status THEN
        IF NOT ((OLD.status IN ('baru','diproses') AND NEW.status IN ('dikirim','dibatalkan'))
          OR (OLD.status='baru' AND NEW.status='diproses')
          OR (OLD.status='dikirim' AND NEW.status='selesai')) THEN
            RAISE EXCEPTION 'Perubahan status % ke % tidak valid', OLD.status, NEW.status;
        END IF;
        IF NEW.status='dikirim' THEN
            INSERT INTO mutasi_stok(id_produk,id_pesanan,jenis_mutasi,jumlah,asal,tujuan)
            SELECT id_produk,id_pesanan,'kirim_pesanan',jumlah,'toko','pelanggan'
            FROM detail_pesanan WHERE id_pesanan=NEW.id_pesanan ORDER BY id_produk;
            IF NOT FOUND THEN RAISE EXCEPTION 'Pesanan kosong tidak dapat dikirim'; END IF;
        END IF;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER tahap_pesanan AFTER INSERT OR UPDATE OF status ON pesanan FOR EACH ROW EXECUTE FUNCTION tahap_pesanan();

CREATE VIEW v_stok_toko AS
SELECT p.id_produk,p.nama_produk,p.stok_minimum,
       coalesce(sum(CASE WHEN m.tujuan='toko' THEN m.jumlah WHEN m.asal='toko' THEN -m.jumlah ELSE 0 END),0) AS stok_toko
FROM produk p LEFT JOIN mutasi_stok m USING(id_produk)
GROUP BY p.id_produk;

CREATE VIEW v_stok_acara AS
SELECT a.id_acara,a.nama_acara,p.id_produk,p.nama_produk,
       sum(CASE WHEN m.tujuan=a.id_acara THEN m.jumlah ELSE -m.jumlah END) AS sisa
FROM mutasi_stok m JOIN acara a ON a.id_acara IN (m.asal,m.tujuan)
JOIN produk p ON p.id_produk=m.id_produk
GROUP BY a.id_acara,p.id_produk;

-- Omzet pesanan selesai berdasarkan tanggal pesan; penjualan acara berdasarkan tanggal pengeluaran.
CREATE VIEW v_omzet AS
SELECT (o.tanggal_pesan AT TIME ZONE 'Asia/Jakarta')::date AS tanggal, pl.nama_platform::text AS kanal,
       o.id_pesanan AS id_sumber, sum(d.jumlah::bigint*d.harga_satuan) AS omzet
FROM pesanan o JOIN platform pl USING(id_platform) JOIN detail_pesanan d USING(id_pesanan)
WHERE o.status='selesai' GROUP BY o.id_pesanan,pl.nama_platform
UNION ALL
SELECT e.tgl_out,a.nama_acara,e.id_pengeluaran,e.nilai_penjualan
FROM pengeluaran_acara e JOIN acara a USING(id_acara) WHERE e.jenis_pengeluaran='terjual';

-- Katalog asli: 13 kategori dan 20 produk fisik terpilih. Urutan VALUES menentukan kode awal.

INSERT INTO kategori (nama_kategori) VALUES
    ('Toploader'),
    ('Sticker'),
    ('Keychain'),
    ('Photostrip'),
    ('Art Print & Wall Decor'),
    ('Deco Paper / Journaling'),
    ('Packing & Tambahan'),
    ('Photocard'),
    ('Photocard Holder (Acrylic)'),
    ('Amplop Lebaran'),
    ('Hand Banner'),
    ('Jasa / Commission'),
    ('Sampul Buku');

INSERT INTO produk (id_kategori,nama_produk,harga_jual,stok_minimum,status_aktif) VALUES
    ('K1', 'Custom [HANYA CETAK] Deco Toploader Kpop untuk Event/Freebies [TOPLOADER + STICKER]', 3500, 10, true),
    ('K1', 'Piggybank- NCT DREAM Toploader Deco (Photocard Holder) POP ART COMIC', 15000, 10, true),
    ('K1', 'Wafior and Piggy - BTS ARIRANG WORLD TOUR Toploader Deco (Photocard Holder PVC 35pt) - Deco Toploader 2sisi (Handmade) - Keychain - BTS Freebies Concert', 15000, 10, true),
    ('K1', 'Wafior and Piggy - NCT127 The Redline World Tour Toploader Deco (Photocard Holder PVC 35pt) - Deco Toploader 2sisi (Handmade) - Keychain - Freebies Concert', 15000, 10, true),
    ('K2', 'Wafior & Piggy - Sticker Freebies BTS World Tour Arirang Waterproof', 1000, 10, true),
    ('K2', 'Wafior and Piggy - Sticker Sheet Studio Ghibli Fan Art (Waterproof)', 8000, 10, true),
    ('K2', '[MIN 50PCS] Sticker Freebies KPOP Fangirling l Sticker Seal Packing Cute (Lucu) Aesthetic l Label Sticker Freebies KPOP', 300, 10, true),
    ('K3', 'Wafior and Piggy - Keychain Acrylic Certified Fandom | Gantungan kunci akrilim', 35000, 10, true),
    ('K3', 'Wafior and Piggy - NCT DREAM Keychain Acrylic 2 sisi', 12000, 10, true),
    ('K4', 'Wafior and Piggy - Mini Deco Photostrip BTS WORLD TOUR ARIRANG - Freebies Concert', 1200, 10, true),
    ('K4', '[COD] [Baca Deskripsi] CETAK PHOTOSTRIP / CUSTOM PHOTOSTRIP (Waterproof dan tebal) FREEBIES/GROSIR/RESELLER', 395, 10, true),
    ('K5', 'Art print / Wall decor aesthetic cute K-pop - NCT - WAYV', 5000, 10, true),
    ('K6', 'Wafior and Piggy - Deco Paper | Pattern Paper | Scrapbook and Journal Paper Aesthetic Cute', 8000, 10, true),
    ('K7', 'EXTRA PACKING Bubble Wrap', 1000, 10, true),
    ('K8', 'Wafior and Piggy - Deco Photocard CORTISs', 4500, 10, true),
    ('K9', 'Wafior and Piggy - Acrylic Photocard Holder - PC Holder Kpop - ID Card Holder - Keychain PC Holder', 25000, 10, true),
    ('K9', '[READY STOCK] Wafior and Piggy - Acrylic Photocard Holder ENHYPEN/BTS/SEVENTEEN', 65000, 10, true),
    ('K10', 'Wafior Journal - Amplop Lebaran 3D lucu Satuan dan Paketan l Amplop karakter lucu l amplop lebaran anak l Angpao THR unik lucu', 11500, 10, true),
    ('K11', '[COD] [Baca Deskripsi] CETAK HAND BANNER / CUSTOM HANDBANNER (tebal) FREEBIES/GROSIR/RESELLER', 2100, 10, true),
    ('K13', '[PO] Wafior Journal - Sampul Buku Aesthetic Lucu/Book Cover B5 BIGBOOS/BOXY/BMB/CAMPUS l A5 SIDU/ KIKI', 22000, 10, true);

-- Seluruh data berikut adalah simulasi, termasuk stok awal dan transaksi.
INSERT INTO customer(nama,username_sosmed,alamat) VALUES
    ('Nadia Putri','nadia_demo','Bogor'),('Raka Aditya','raka_demo','Depok'),
    ('Salsa Maharani','salsa_demo','Bandung'),('Dina Ayu','dina_demo','Jakarta');
INSERT INTO platform(nama_platform,tipe_platform) VALUES
    ('Shopee','marketplace'),('TikTok Shop','marketplace'),('Instagram','media_sosial');
INSERT INTO acara(nama_acara,tipe_acara,tanggal_mulai,tanggal_selesai,lokasi) VALUES
    ('Art Market Bogor (simulasi)','art_market','2026-12-01','2026-12-02','Bogor'),
    ('Fan Gathering (simulasi)','sponsor','2026-12-03','2026-12-03','Jakarta');
INSERT INTO mutasi_stok(id_produk,jenis_mutasi,jumlah,asal,tujuan)
SELECT id_produk,'masuk',30,'produksi','toko' FROM produk ORDER BY id_produk;
INSERT INTO pesanan(id_customer,id_platform,tanggal_pesan,jenis_pesanan) VALUES
    ('C1','PL1','2026-11-28 10:00+07','reguler'),
    ('C2','PL2','2026-11-29 11:15+07','reguler'),
    ('C3','PL3','2026-11-29 14:00+07','custom'),
    ('C4','PL3','2026-12-03 09:00+07','custom');
INSERT INTO pesanan_reguler(id_pesanan,metode_pengiriman) VALUES ('O1','Kurir reguler'),('O2','Kurir instan');
INSERT INTO pesanan_custom(id_pesanan,deskripsi_khusus,deadline,persentase_dp) VALUES
    ('O3','Cetak toploader dengan desain pelanggan','2026-12-03',50),
    ('O4','Cetak photostrip dengan desain pelanggan','2026-12-10',25);
INSERT INTO detail_pesanan(id_pesanan,id_produk,jumlah,harga_satuan)
SELECT x.kode,p.id_produk,x.qty,p.harga_jual FROM (VALUES
    ('O1','P2',2),('O1','P5',3),('O2','P17',1),('O3','P1',4),('O4','P11',10)
) x(kode,produk,qty) JOIN produk p ON p.id_produk=x.produk;
UPDATE pesanan SET status='dikirim' WHERE id_pesanan IN ('O1','O2','O3');
UPDATE pesanan SET status='selesai' WHERE id_pesanan IN ('O1','O2','O3');
UPDATE pesanan SET status='diproses' WHERE id_pesanan='O4';
INSERT INTO alokasi_acara(id_acara,id_produk,tgl_alokasi,jumlah_alokasi) VALUES
    ('A1','P8','2026-12-01',10),('A1','P5','2026-12-01',12),('A2','P5','2026-12-03',5);
INSERT INTO pengeluaran_acara(id_acara,id_produk,tgl_out,jenis_pengeluaran,jumlah,nilai_penjualan) VALUES
    ('A1','P8','2026-12-01','terjual',6,210000),
    ('A1','P8','2026-12-02','sponsor',1,0),
    ('A1','P8','2026-12-02','retur',3,0),
    ('A1','P5','2026-12-02','terjual',8,8000),
    ('A1','P5','2026-12-02','retur',4,0),
    ('A2','P5','2026-12-03','sponsor',5,0);
COMMIT;

-- Ringkasan untuk pemeriksaan setelah instalasi.
SELECT * FROM wafior_piggy.v_stok_toko ORDER BY substring(id_produk FROM 2)::bigint;
SELECT * FROM wafior_piggy.v_stok_acara ORDER BY id_acara,id_produk;
SELECT kanal,sum(omzet) AS omzet_rupiah FROM wafior_piggy.v_omzet GROUP BY kanal ORDER BY kanal;
