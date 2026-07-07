--
-- PostgreSQL database dump
--


-- Dumped from database version 17.10
-- Dumped by pg_dump version 17.10

-- Started on 2026-07-07 19:14:09

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- TOC entry 240 (class 1255 OID 19135)
-- Name: fn_cek_konflik_booking(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_cek_konflik_booking() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM booking_fasilitas
        WHERE id_fasilitas = NEW.id_fasilitas
          AND tanggal_booking = NEW.tanggal_booking
          AND status_booking IN ('Menunggu','Terkonfirmasi')
          AND NEW.jam_mulai < jam_selesai
          AND NEW.jam_selesai > jam_mulai
    ) THEN
        RAISE EXCEPTION 'Slot bentrok! Fasilitas id % sudah ada booking pada % jam %-%',
            NEW.id_fasilitas, NEW.tanggal_booking, NEW.jam_mulai, NEW.jam_selesai;
    END IF;
    RETURN NEW;
END;
$$;


ALTER FUNCTION public.fn_cek_konflik_booking() OWNER TO postgres;

--
-- TOC entry 241 (class 1255 OID 19137)
-- Name: fn_expire_booking_lama(); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.fn_expire_booking_lama() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    UPDATE booking_fasilitas
    SET status_booking = 'Expired'
    WHERE status_booking = 'Terkonfirmasi'
      AND (tanggal_booking + jam_mulai + INTERVAL '30 minutes') < NOW();
    RETURN NULL;
END;
$$;


ALTER FUNCTION public.fn_expire_booking_lama() OWNER TO postgres;

--
-- TOC entry 253 (class 1255 OID 19139)
-- Name: hitung_biaya_booking(integer, time without time zone, time without time zone, integer, date); Type: FUNCTION; Schema: public; Owner: postgres
--

CREATE FUNCTION public.hitung_biaya_booking(p_id_fasilitas integer, p_jam_mulai time without time zone, p_jam_selesai time without time zone, p_id_anggota integer, p_tanggal date) RETURNS numeric
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_tipe_hari VARCHAR(10);
    v_tarif NUMERIC(10,2);
    v_durasi_jam NUMERIC;
    v_diskon NUMERIC(5,2);
    v_total NUMERIC(12,2);
BEGIN
    v_tipe_hari := CASE WHEN EXTRACT(DOW FROM p_tanggal) IN (0,6) THEN 'Weekend' ELSE 'Weekday' END;
 
    SELECT harga_per_jam INTO v_tarif
    FROM tarif_per_jam
    WHERE id_fasilitas = p_id_fasilitas AND tipe_hari = v_tipe_hari;
 
    IF v_tarif IS NULL THEN
        RAISE EXCEPTION 'Tarif untuk fasilitas % (%) belum diset', p_id_fasilitas, v_tipe_hari;
    END IF;
 
    v_durasi_jam := EXTRACT(EPOCH FROM (p_jam_selesai - p_jam_mulai)) / 3600.0;
 
    SELECT jk.diskon_persen INTO v_diskon
    FROM paket_membership pm
    JOIN jenis_keanggotaan jk ON jk.id_jenis = pm.id_jenis
    WHERE pm.id_anggota = p_id_anggota
      AND pm.status_aktif = TRUE
      AND pm.tanggal_expired >= CURRENT_DATE
    ORDER BY jk.diskon_persen DESC
    LIMIT 1;
 
    v_diskon := COALESCE(v_diskon, 0);
    v_total := (v_tarif * v_durasi_jam) * (1 - v_diskon/100.0);
 
    RETURN ROUND(v_total, 2);
END;
$$;


ALTER FUNCTION public.hitung_biaya_booking(p_id_fasilitas integer, p_jam_mulai time without time zone, p_jam_selesai time without time zone, p_id_anggota integer, p_tanggal date) OWNER TO postgres;

--
-- TOC entry 254 (class 1255 OID 19140)
-- Name: proses_booking(integer, integer, date, time without time zone, time without time zone, character varying); Type: PROCEDURE; Schema: public; Owner: postgres
--

CREATE PROCEDURE public.proses_booking(IN p_id_fasilitas integer, IN p_id_anggota integer, IN p_tanggal date, IN p_jam_mulai time without time zone, IN p_jam_selesai time without time zone, IN p_metode_bayar character varying)
    LANGUAGE plpgsql
    AS $_$
DECLARE
    v_biaya NUMERIC(12,2);
    v_id_booking INT;
BEGIN
    v_biaya := hitung_biaya_booking(p_id_fasilitas, p_jam_mulai, p_jam_selesai, p_id_anggota, p_tanggal);
 
    INSERT INTO booking_fasilitas (id_fasilitas, id_anggota, tanggal_booking, jam_mulai, jam_selesai, status_booking, total_biaya)
    VALUES (p_id_fasilitas, p_id_anggota, p_tanggal, p_jam_mulai, p_jam_selesai, 'Terkonfirmasi', v_biaya)
    RETURNING id_booking INTO v_id_booking;
 
    INSERT INTO pembayaran_booking (id_booking, metode_pembayaran, jumlah_bayar, status_pembayaran)
    VALUES (v_id_booking, p_metode_bayar, v_biaya, 'Pending');
 
    -- Tidak ada COMMIT/ROLLBACK di sini lagi.
    -- Kalau ada error, biarkan exception naik ke PHP (blok CATCH di checkout.php)
    -- yang akan memanggil $pdo->rollBack() untuk membatalkan seluruh transaksi.
END;
$_$;


ALTER PROCEDURE public.proses_booking(IN p_id_fasilitas integer, IN p_id_anggota integer, IN p_tanggal date, IN p_jam_mulai time without time zone, IN p_jam_selesai time without time zone, IN p_metode_bayar character varying) OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 226 (class 1259 OID 19022)
-- Name: anggota; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.anggota (
    id_anggota integer NOT NULL,
    nama character varying(100) NOT NULL,
    email character varying(100) NOT NULL,
    no_hp character varying(20),
    password_hash character varying(255) NOT NULL,
    tanggal_daftar date DEFAULT CURRENT_DATE NOT NULL
);


ALTER TABLE public.anggota OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 19021)
-- Name: anggota_id_anggota_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.anggota_id_anggota_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.anggota_id_anggota_seq OWNER TO postgres;

--
-- TOC entry 4952 (class 0 OID 0)
-- Dependencies: 225
-- Name: anggota_id_anggota_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.anggota_id_anggota_seq OWNED BY public.anggota.id_anggota;


--
-- TOC entry 232 (class 1259 OID 19061)
-- Name: booking_fasilitas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.booking_fasilitas (
    id_booking integer NOT NULL,
    id_fasilitas integer NOT NULL,
    id_anggota integer NOT NULL,
    tanggal_booking date NOT NULL,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    status_booking character varying(20) DEFAULT 'Menunggu'::character varying NOT NULL,
    total_biaya numeric(12,2),
    created_at timestamp without time zone DEFAULT now() NOT NULL,
    CONSTRAINT booking_fasilitas_check CHECK ((jam_selesai > jam_mulai)),
    CONSTRAINT booking_fasilitas_status_booking_check CHECK (((status_booking)::text = ANY ((ARRAY['Menunggu'::character varying, 'Terkonfirmasi'::character varying, 'Selesai'::character varying, 'Expired'::character varying, 'Dibatalkan'::character varying])::text[])))
);


ALTER TABLE public.booking_fasilitas OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 19060)
-- Name: booking_fasilitas_id_booking_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.booking_fasilitas_id_booking_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.booking_fasilitas_id_booking_seq OWNER TO postgres;

--
-- TOC entry 4953 (class 0 OID 0)
-- Dependencies: 231
-- Name: booking_fasilitas_id_booking_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.booking_fasilitas_id_booking_seq OWNED BY public.booking_fasilitas.id_booking;


--
-- TOC entry 234 (class 1259 OID 19082)
-- Name: booking_pelatih; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.booking_pelatih (
    id_booking_pelatih integer NOT NULL,
    id_booking integer NOT NULL,
    id_pelatih integer NOT NULL,
    biaya_pelatih numeric(10,2) NOT NULL
);


ALTER TABLE public.booking_pelatih OWNER TO postgres;

--
-- TOC entry 233 (class 1259 OID 19081)
-- Name: booking_pelatih_id_booking_pelatih_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.booking_pelatih_id_booking_pelatih_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.booking_pelatih_id_booking_pelatih_seq OWNER TO postgres;

--
-- TOC entry 4954 (class 0 OID 0)
-- Dependencies: 233
-- Name: booking_pelatih_id_booking_pelatih_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.booking_pelatih_id_booking_pelatih_seq OWNED BY public.booking_pelatih.id_booking_pelatih;


--
-- TOC entry 220 (class 1259 OID 18977)
-- Name: fasilitas_olahraga; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.fasilitas_olahraga (
    id_fasilitas integer NOT NULL,
    id_tipe integer NOT NULL,
    nama_fasilitas character varying(100) NOT NULL,
    kapasitas integer NOT NULL,
    deskripsi text,
    status_aktif boolean DEFAULT true NOT NULL,
    created_at timestamp without time zone DEFAULT now() NOT NULL,
    CONSTRAINT fasilitas_olahraga_kapasitas_check CHECK ((kapasitas > 0))
);


ALTER TABLE public.fasilitas_olahraga OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 18976)
-- Name: fasilitas_olahraga_id_fasilitas_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.fasilitas_olahraga_id_fasilitas_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.fasilitas_olahraga_id_fasilitas_seq OWNER TO postgres;

--
-- TOC entry 4955 (class 0 OID 0)
-- Dependencies: 219
-- Name: fasilitas_olahraga_id_fasilitas_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.fasilitas_olahraga_id_fasilitas_seq OWNED BY public.fasilitas_olahraga.id_fasilitas;


--
-- TOC entry 224 (class 1259 OID 19010)
-- Name: jenis_keanggotaan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.jenis_keanggotaan (
    id_jenis integer NOT NULL,
    nama_jenis character varying(50) NOT NULL,
    diskon_persen numeric(5,2) DEFAULT 0 NOT NULL,
    harga_paket numeric(10,2) NOT NULL,
    durasi_hari integer DEFAULT 30 NOT NULL,
    CONSTRAINT jenis_keanggotaan_diskon_persen_check CHECK (((diskon_persen >= (0)::numeric) AND (diskon_persen <= (100)::numeric)))
);


ALTER TABLE public.jenis_keanggotaan OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 19009)
-- Name: jenis_keanggotaan_id_jenis_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.jenis_keanggotaan_id_jenis_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.jenis_keanggotaan_id_jenis_seq OWNER TO postgres;

--
-- TOC entry 4956 (class 0 OID 0)
-- Dependencies: 223
-- Name: jenis_keanggotaan_id_jenis_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.jenis_keanggotaan_id_jenis_seq OWNED BY public.jenis_keanggotaan.id_jenis;


--
-- TOC entry 228 (class 1259 OID 19032)
-- Name: paket_membership; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.paket_membership (
    id_paket integer NOT NULL,
    id_anggota integer NOT NULL,
    id_jenis integer NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_expired date NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    CONSTRAINT paket_membership_check CHECK ((tanggal_expired > tanggal_mulai))
);


ALTER TABLE public.paket_membership OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 19031)
-- Name: paket_membership_id_paket_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.paket_membership_id_paket_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.paket_membership_id_paket_seq OWNER TO postgres;

--
-- TOC entry 4957 (class 0 OID 0)
-- Dependencies: 227
-- Name: paket_membership_id_paket_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.paket_membership_id_paket_seq OWNED BY public.paket_membership.id_paket;


--
-- TOC entry 230 (class 1259 OID 19051)
-- Name: pelatih; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pelatih (
    id_pelatih integer NOT NULL,
    nama character varying(100) NOT NULL,
    spesialisasi character varying(100) NOT NULL,
    no_hp character varying(20),
    tarif_per_jam numeric(10,2) NOT NULL,
    rating numeric(2,1) DEFAULT 5.0,
    CONSTRAINT pelatih_rating_check CHECK (((rating >= (0)::numeric) AND (rating <= (5)::numeric))),
    CONSTRAINT pelatih_tarif_per_jam_check CHECK ((tarif_per_jam >= (0)::numeric))
);


ALTER TABLE public.pelatih OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 19050)
-- Name: pelatih_id_pelatih_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pelatih_id_pelatih_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pelatih_id_pelatih_seq OWNER TO postgres;

--
-- TOC entry 4958 (class 0 OID 0)
-- Dependencies: 229
-- Name: pelatih_id_pelatih_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pelatih_id_pelatih_seq OWNED BY public.pelatih.id_pelatih;


--
-- TOC entry 236 (class 1259 OID 19099)
-- Name: pembayaran_booking; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pembayaran_booking (
    id_pembayaran integer NOT NULL,
    id_booking integer NOT NULL,
    metode_pembayaran character varying(20) NOT NULL,
    jumlah_bayar numeric(12,2) NOT NULL,
    status_pembayaran character varying(20) DEFAULT 'Pending'::character varying NOT NULL,
    tanggal_bayar timestamp without time zone DEFAULT now(),
    CONSTRAINT pembayaran_booking_metode_pembayaran_check CHECK (((metode_pembayaran)::text = ANY ((ARRAY['Transfer'::character varying, 'E-Wallet'::character varying, 'QRIS'::character varying, 'Tunai'::character varying])::text[]))),
    CONSTRAINT pembayaran_booking_status_pembayaran_check CHECK (((status_pembayaran)::text = ANY ((ARRAY['Pending'::character varying, 'Lunas'::character varying, 'Gagal'::character varying])::text[])))
);


ALTER TABLE public.pembayaran_booking OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 19098)
-- Name: pembayaran_booking_id_pembayaran_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pembayaran_booking_id_pembayaran_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pembayaran_booking_id_pembayaran_seq OWNER TO postgres;

--
-- TOC entry 4959 (class 0 OID 0)
-- Dependencies: 235
-- Name: pembayaran_booking_id_pembayaran_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pembayaran_booking_id_pembayaran_seq OWNED BY public.pembayaran_booking.id_pembayaran;


--
-- TOC entry 222 (class 1259 OID 18994)
-- Name: tarif_per_jam; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tarif_per_jam (
    id_tarif integer NOT NULL,
    id_fasilitas integer NOT NULL,
    tipe_hari character varying(10) NOT NULL,
    harga_per_jam numeric(10,2) NOT NULL,
    CONSTRAINT tarif_per_jam_harga_per_jam_check CHECK ((harga_per_jam >= (0)::numeric)),
    CONSTRAINT tarif_per_jam_tipe_hari_check CHECK (((tipe_hari)::text = ANY ((ARRAY['Weekday'::character varying, 'Weekend'::character varying])::text[])))
);


ALTER TABLE public.tarif_per_jam OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 18993)
-- Name: tarif_per_jam_id_tarif_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tarif_per_jam_id_tarif_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tarif_per_jam_id_tarif_seq OWNER TO postgres;

--
-- TOC entry 4960 (class 0 OID 0)
-- Dependencies: 221
-- Name: tarif_per_jam_id_tarif_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tarif_per_jam_id_tarif_seq OWNED BY public.tarif_per_jam.id_tarif;


--
-- TOC entry 218 (class 1259 OID 18966)
-- Name: tipe_fasilitas; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tipe_fasilitas (
    id_tipe integer NOT NULL,
    nama_tipe character varying(50) NOT NULL,
    deskripsi text
);


ALTER TABLE public.tipe_fasilitas OWNER TO postgres;

--
-- TOC entry 217 (class 1259 OID 18965)
-- Name: tipe_fasilitas_id_tipe_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tipe_fasilitas_id_tipe_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tipe_fasilitas_id_tipe_seq OWNER TO postgres;

--
-- TOC entry 4961 (class 0 OID 0)
-- Dependencies: 217
-- Name: tipe_fasilitas_id_tipe_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tipe_fasilitas_id_tipe_seq OWNED BY public.tipe_fasilitas.id_tipe;


--
-- TOC entry 238 (class 1259 OID 19125)
-- Name: v_ringkasan_pendapatan_harian; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_ringkasan_pendapatan_harian AS
 SELECT b.tanggal_booking,
    f.nama_fasilitas,
    count(b.id_booking) AS total_booking,
    sum(COALESCE(p.jumlah_bayar, (0)::numeric)) AS total_pendapatan
   FROM ((public.booking_fasilitas b
     JOIN public.fasilitas_olahraga f ON ((f.id_fasilitas = b.id_fasilitas)))
     LEFT JOIN public.pembayaran_booking p ON (((p.id_booking = b.id_booking) AND ((p.status_pembayaran)::text = 'Lunas'::text))))
  WHERE ((b.status_booking)::text = ANY ((ARRAY['Terkonfirmasi'::character varying, 'Selesai'::character varying])::text[]))
  GROUP BY b.tanggal_booking, f.nama_fasilitas
  ORDER BY b.tanggal_booking DESC, (sum(COALESCE(p.jumlah_bayar, (0)::numeric))) DESC;


ALTER VIEW public.v_ringkasan_pendapatan_harian OWNER TO postgres;

--
-- TOC entry 239 (class 1259 OID 19130)
-- Name: v_riwayat_penggunaan; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_riwayat_penggunaan AS
 SELECT a.id_anggota,
    a.nama AS nama_anggota,
    b.id_booking,
    f.nama_fasilitas,
    b.tanggal_booking,
    b.jam_mulai,
    b.jam_selesai,
    b.status_booking,
    b.total_biaya
   FROM ((public.booking_fasilitas b
     JOIN public.anggota a ON ((a.id_anggota = b.id_anggota)))
     JOIN public.fasilitas_olahraga f ON ((f.id_fasilitas = b.id_fasilitas)))
  ORDER BY b.tanggal_booking DESC, b.jam_mulai DESC;


ALTER VIEW public.v_riwayat_penggunaan OWNER TO postgres;

--
-- TOC entry 237 (class 1259 OID 19120)
-- Name: v_slot_tersedia_hari_ini; Type: VIEW; Schema: public; Owner: postgres
--

CREATE VIEW public.v_slot_tersedia_hari_ini AS
 SELECT f.id_fasilitas,
    f.nama_fasilitas,
    (slot.jam_slot)::time without time zone AS jam_slot,
        CASE
            WHEN (EXISTS ( SELECT 1
               FROM public.booking_fasilitas b
              WHERE ((b.id_fasilitas = f.id_fasilitas) AND (b.tanggal_booking = CURRENT_DATE) AND ((b.status_booking)::text = ANY ((ARRAY['Menunggu'::character varying, 'Terkonfirmasi'::character varying])::text[])) AND ((slot.jam_slot)::time without time zone >= b.jam_mulai) AND ((slot.jam_slot)::time without time zone < b.jam_selesai)))) THEN 'Terisi'::text
            ELSE 'Tersedia'::text
        END AS status_slot
   FROM (public.fasilitas_olahraga f
     CROSS JOIN generate_series('2000-01-01 06:00:00'::timestamp without time zone, '2000-01-01 21:00:00'::timestamp without time zone, '01:00:00'::interval) slot(jam_slot))
  WHERE (f.status_aktif = true)
  ORDER BY f.nama_fasilitas, ((slot.jam_slot)::time without time zone);


ALTER VIEW public.v_slot_tersedia_hari_ini OWNER TO postgres;

--
-- TOC entry 4710 (class 2604 OID 19025)
-- Name: anggota id_anggota; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.anggota ALTER COLUMN id_anggota SET DEFAULT nextval('public.anggota_id_anggota_seq'::regclass);


--
-- TOC entry 4716 (class 2604 OID 19064)
-- Name: booking_fasilitas id_booking; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_fasilitas ALTER COLUMN id_booking SET DEFAULT nextval('public.booking_fasilitas_id_booking_seq'::regclass);


--
-- TOC entry 4719 (class 2604 OID 19085)
-- Name: booking_pelatih id_booking_pelatih; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_pelatih ALTER COLUMN id_booking_pelatih SET DEFAULT nextval('public.booking_pelatih_id_booking_pelatih_seq'::regclass);


--
-- TOC entry 4703 (class 2604 OID 18980)
-- Name: fasilitas_olahraga id_fasilitas; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.fasilitas_olahraga ALTER COLUMN id_fasilitas SET DEFAULT nextval('public.fasilitas_olahraga_id_fasilitas_seq'::regclass);


--
-- TOC entry 4707 (class 2604 OID 19013)
-- Name: jenis_keanggotaan id_jenis; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jenis_keanggotaan ALTER COLUMN id_jenis SET DEFAULT nextval('public.jenis_keanggotaan_id_jenis_seq'::regclass);


--
-- TOC entry 4712 (class 2604 OID 19035)
-- Name: paket_membership id_paket; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.paket_membership ALTER COLUMN id_paket SET DEFAULT nextval('public.paket_membership_id_paket_seq'::regclass);


--
-- TOC entry 4714 (class 2604 OID 19054)
-- Name: pelatih id_pelatih; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelatih ALTER COLUMN id_pelatih SET DEFAULT nextval('public.pelatih_id_pelatih_seq'::regclass);


--
-- TOC entry 4720 (class 2604 OID 19102)
-- Name: pembayaran_booking id_pembayaran; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran_booking ALTER COLUMN id_pembayaran SET DEFAULT nextval('public.pembayaran_booking_id_pembayaran_seq'::regclass);


--
-- TOC entry 4706 (class 2604 OID 18997)
-- Name: tarif_per_jam id_tarif; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tarif_per_jam ALTER COLUMN id_tarif SET DEFAULT nextval('public.tarif_per_jam_id_tarif_seq'::regclass);


--
-- TOC entry 4702 (class 2604 OID 18969)
-- Name: tipe_fasilitas id_tipe; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tipe_fasilitas ALTER COLUMN id_tipe SET DEFAULT nextval('public.tipe_fasilitas_id_tipe_seq'::regclass);


--
-- TOC entry 4936 (class 0 OID 19022)
-- Dependencies: 226
-- Data for Name: anggota; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.anggota (id_anggota, nama, email, no_hp, password_hash, tanggal_daftar) FROM stdin;
1	Rizky Pratama	rizky.pratama@mail.com	081234560001	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
2	Dewi Anjani	dewi.anjani@mail.com	081234560002	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
3	Fajar Nugroho	fajar.nugroho@mail.com	081234560003	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
4	Siti Rahmawati	siti.rahma@mail.com	081234560004	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
5	Bagas Wicaksono	bagas.wicaksono@mail.com	081234560005	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
6	Putri Handayani	putri.handayani@mail.com	081234560006	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
7	Andra Saputra	andra.saputra@mail.com	081234560007	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
8	Melati Kusuma	melati.kusuma@mail.com	081234560008	$2b$10$vpLL39dkRc1XOWh0mCt8k.ZF1og3/z3h3WE/wBoMjkLi0Ws7CqlwO	2026-07-06
\.


--
-- TOC entry 4942 (class 0 OID 19061)
-- Dependencies: 232
-- Data for Name: booking_fasilitas; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.booking_fasilitas (id_booking, id_fasilitas, id_anggota, tanggal_booking, jam_mulai, jam_selesai, status_booking, total_biaya, created_at) FROM stdin;
6	1	6	2026-07-05	07:00:00	08:00:00	Selesai	60000.00	2026-07-06 18:44:19.541887
7	2	7	2026-07-05	20:00:00	21:00:00	Selesai	60000.00	2026-07-06 18:44:19.541887
8	3	1	2026-07-05	17:00:00	18:00:00	Selesai	150000.00	2026-07-06 18:44:19.541887
9	4	2	2026-07-04	09:00:00	10:00:00	Selesai	150000.00	2026-07-06 18:44:19.541887
10	5	3	2026-07-04	19:00:00	20:00:00	Selesai	40000.00	2026-07-06 18:44:19.541887
11	2	8	2026-07-03	18:00:00	19:00:00	Selesai	60000.00	2026-07-06 18:44:19.541887
12	1	4	2026-07-03	19:00:00	20:00:00	Selesai	60000.00	2026-07-06 18:44:19.541887
1	1	1	2026-07-06	08:00:00	09:00:00	Expired	54000.00	2026-07-06 18:44:19.541887
2	2	2	2026-07-06	09:00:00	10:00:00	Expired	64000.00	2026-07-06 18:44:19.541887
4	4	4	2026-07-06	16:00:00	17:00:00	Expired	135000.00	2026-07-06 18:44:19.541887
5	5	5	2026-07-06	18:00:00	19:00:00	Expired	100000.00	2026-07-06 18:44:19.541887
3	3	3	2026-07-06	19:00:00	21:00:00	Expired	120000.00	2026-07-06 18:44:19.541887
13	3	5	2026-07-07	10:00:00	11:00:00	Expired	150000.00	2026-07-06 19:03:19.604704
17	2	6	2026-07-08	07:00:00	08:00:00	Dibatalkan	60000.00	2026-07-07 13:34:54.981493
18	1	6	2026-07-07	22:00:00	23:00:00	Dibatalkan	60000.00	2026-07-07 13:56:18.79619
19	1	6	2026-07-07	22:00:00	23:00:00	Terkonfirmasi	60000.00	2026-07-07 13:57:12.455048
\.


--
-- TOC entry 4944 (class 0 OID 19082)
-- Dependencies: 234
-- Data for Name: booking_pelatih; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.booking_pelatih (id_booking_pelatih, id_booking, id_pelatih, biaya_pelatih) FROM stdin;
1	1	1	50000.00
2	3	3	140000.00
3	5	4	65000.00
4	17	3	70000.00
5	18	1	50000.00
6	19	1	50000.00
\.


--
-- TOC entry 4930 (class 0 OID 18977)
-- Dependencies: 220
-- Data for Name: fasilitas_olahraga; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.fasilitas_olahraga (id_fasilitas, id_tipe, nama_fasilitas, kapasitas, deskripsi, status_aktif, created_at) FROM stdin;
1	1	Lapangan Badminton A	4	Lantai vinyl, pencahayaan LED	t	2026-07-06 18:39:59.161643
2	1	Lapangan Badminton B	4	Lantai vinyl, dekat area parkir	t	2026-07-06 18:39:59.161643
3	2	Lapangan Futsal Indoor	10	Rumput sintetis, gawang standar	t	2026-07-06 18:39:59.161643
4	3	Lapangan Tenis Outdoor	4	Permukaan hard court	t	2026-07-06 18:39:59.161643
5	4	Gym & Fitness Center	30	Alat beban lengkap dan area kardio	t	2026-07-06 18:39:59.161643
\.


--
-- TOC entry 4934 (class 0 OID 19010)
-- Dependencies: 224
-- Data for Name: jenis_keanggotaan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.jenis_keanggotaan (id_jenis, nama_jenis, diskon_persen, harga_paket, durasi_hari) FROM stdin;
2	Gold	10.00	150000.00	30
3	Platinum	20.00	300000.00	30
1	Reguler	0.00	0.00	9999
\.


--
-- TOC entry 4938 (class 0 OID 19032)
-- Dependencies: 228
-- Data for Name: paket_membership; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.paket_membership (id_paket, id_anggota, id_jenis, tanggal_mulai, tanggal_expired, status_aktif) FROM stdin;
1	1	2	2026-06-26	2026-07-26	t
2	2	3	2026-07-01	2026-07-31	t
3	4	2	2026-06-21	2026-07-21	t
4	6	1	2026-06-06	2053-10-21	f
5	6	2	2026-07-07	2026-08-06	f
6	6	1	2026-07-07	2053-11-21	f
7	6	2	2026-07-07	2026-08-06	f
8	6	3	2026-07-07	2026-08-06	t
\.


--
-- TOC entry 4940 (class 0 OID 19051)
-- Dependencies: 230
-- Data for Name: pelatih; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pelatih (id_pelatih, nama, spesialisasi, no_hp, tarif_per_jam, rating) FROM stdin;
1	Coach Yoga Pranata	Badminton	081298760001	50000.00	4.8
2	Coach Nadia Ramadhani	Futsal	081298760002	55000.00	4.6
3	Coach Reza Firmansyah	Tenis	081298760003	70000.00	4.9
4	Coach Intan Permatasari	Personal Trainer Gym	081298760004	65000.00	4.7
\.


--
-- TOC entry 4946 (class 0 OID 19099)
-- Dependencies: 236
-- Data for Name: pembayaran_booking; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pembayaran_booking (id_pembayaran, id_booking, metode_pembayaran, jumlah_bayar, status_pembayaran, tanggal_bayar) FROM stdin;
1	1	QRIS	104000.00	Lunas	2026-07-06 18:46:24.762656
2	2	E-Wallet	64000.00	Lunas	2026-07-06 18:46:24.762656
3	3	Transfer	260000.00	Lunas	2026-07-06 18:46:24.762656
4	4	QRIS	135000.00	Lunas	2026-07-06 18:46:24.762656
5	5	E-Wallet	165000.00	Lunas	2026-07-06 18:46:24.762656
6	6	Tunai	60000.00	Lunas	2026-07-06 18:46:24.762656
7	7	QRIS	60000.00	Lunas	2026-07-06 18:46:24.762656
8	8	Transfer	150000.00	Lunas	2026-07-06 18:46:24.762656
9	9	QRIS	150000.00	Lunas	2026-07-06 18:46:24.762656
10	10	E-Wallet	40000.00	Lunas	2026-07-06 18:46:24.762656
11	11	Tunai	60000.00	Lunas	2026-07-06 18:46:24.762656
12	12	QRIS	60000.00	Lunas	2026-07-06 18:46:24.762656
16	17	QRIS	60000.00	Pending	2026-07-07 13:34:54.981493
17	18	QRIS	60000.00	Pending	2026-07-07 13:56:18.79619
18	19	QRIS	60000.00	Pending	2026-07-07 13:57:12.455048
\.


--
-- TOC entry 4932 (class 0 OID 18994)
-- Dependencies: 222
-- Data for Name: tarif_per_jam; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.tarif_per_jam (id_tarif, id_fasilitas, tipe_hari, harga_per_jam) FROM stdin;
1	1	Weekday	60000.00
2	1	Weekend	80000.00
3	2	Weekday	60000.00
4	2	Weekend	80000.00
5	3	Weekday	150000.00
6	3	Weekend	200000.00
7	4	Weekday	100000.00
8	4	Weekend	130000.00
9	5	Weekday	40000.00
10	5	Weekend	50000.00
\.


--
-- TOC entry 4928 (class 0 OID 18966)
-- Dependencies: 218
-- Data for Name: tipe_fasilitas; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.tipe_fasilitas (id_tipe, nama_tipe, deskripsi) FROM stdin;
1	Badminton	Lapangan badminton indoor
2	Futsal	Lapangan futsal indoor sintetis
3	Tenis	Lapangan tenis outdoor
4	Gym	Area gym dan fitness center
\.


--
-- TOC entry 4962 (class 0 OID 0)
-- Dependencies: 225
-- Name: anggota_id_anggota_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.anggota_id_anggota_seq', 8, true);


--
-- TOC entry 4963 (class 0 OID 0)
-- Dependencies: 231
-- Name: booking_fasilitas_id_booking_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.booking_fasilitas_id_booking_seq', 19, true);


--
-- TOC entry 4964 (class 0 OID 0)
-- Dependencies: 233
-- Name: booking_pelatih_id_booking_pelatih_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.booking_pelatih_id_booking_pelatih_seq', 6, true);


--
-- TOC entry 4965 (class 0 OID 0)
-- Dependencies: 219
-- Name: fasilitas_olahraga_id_fasilitas_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.fasilitas_olahraga_id_fasilitas_seq', 5, true);


--
-- TOC entry 4966 (class 0 OID 0)
-- Dependencies: 223
-- Name: jenis_keanggotaan_id_jenis_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.jenis_keanggotaan_id_jenis_seq', 3, true);


--
-- TOC entry 4967 (class 0 OID 0)
-- Dependencies: 227
-- Name: paket_membership_id_paket_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.paket_membership_id_paket_seq', 8, true);


--
-- TOC entry 4968 (class 0 OID 0)
-- Dependencies: 229
-- Name: pelatih_id_pelatih_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pelatih_id_pelatih_seq', 4, true);


--
-- TOC entry 4969 (class 0 OID 0)
-- Dependencies: 235
-- Name: pembayaran_booking_id_pembayaran_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pembayaran_booking_id_pembayaran_seq', 18, true);


--
-- TOC entry 4970 (class 0 OID 0)
-- Dependencies: 221
-- Name: tarif_per_jam_id_tarif_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.tarif_per_jam_id_tarif_seq', 10, true);


--
-- TOC entry 4971 (class 0 OID 0)
-- Dependencies: 217
-- Name: tipe_fasilitas_id_tipe_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.tipe_fasilitas_id_tipe_seq', 4, true);


--
-- TOC entry 4750 (class 2606 OID 19030)
-- Name: anggota anggota_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.anggota
    ADD CONSTRAINT anggota_email_key UNIQUE (email);


--
-- TOC entry 4752 (class 2606 OID 19028)
-- Name: anggota anggota_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.anggota
    ADD CONSTRAINT anggota_pkey PRIMARY KEY (id_anggota);


--
-- TOC entry 4758 (class 2606 OID 19070)
-- Name: booking_fasilitas booking_fasilitas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_fasilitas
    ADD CONSTRAINT booking_fasilitas_pkey PRIMARY KEY (id_booking);


--
-- TOC entry 4764 (class 2606 OID 19087)
-- Name: booking_pelatih booking_pelatih_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_pelatih
    ADD CONSTRAINT booking_pelatih_pkey PRIMARY KEY (id_booking_pelatih);


--
-- TOC entry 4739 (class 2606 OID 18987)
-- Name: fasilitas_olahraga fasilitas_olahraga_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.fasilitas_olahraga
    ADD CONSTRAINT fasilitas_olahraga_pkey PRIMARY KEY (id_fasilitas);


--
-- TOC entry 4746 (class 2606 OID 19020)
-- Name: jenis_keanggotaan jenis_keanggotaan_nama_jenis_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jenis_keanggotaan
    ADD CONSTRAINT jenis_keanggotaan_nama_jenis_key UNIQUE (nama_jenis);


--
-- TOC entry 4748 (class 2606 OID 19018)
-- Name: jenis_keanggotaan jenis_keanggotaan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.jenis_keanggotaan
    ADD CONSTRAINT jenis_keanggotaan_pkey PRIMARY KEY (id_jenis);


--
-- TOC entry 4754 (class 2606 OID 19039)
-- Name: paket_membership paket_membership_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.paket_membership
    ADD CONSTRAINT paket_membership_pkey PRIMARY KEY (id_paket);


--
-- TOC entry 4756 (class 2606 OID 19059)
-- Name: pelatih pelatih_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelatih
    ADD CONSTRAINT pelatih_pkey PRIMARY KEY (id_pelatih);


--
-- TOC entry 4767 (class 2606 OID 19108)
-- Name: pembayaran_booking pembayaran_booking_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran_booking
    ADD CONSTRAINT pembayaran_booking_pkey PRIMARY KEY (id_pembayaran);


--
-- TOC entry 4742 (class 2606 OID 19003)
-- Name: tarif_per_jam tarif_per_jam_id_fasilitas_tipe_hari_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tarif_per_jam
    ADD CONSTRAINT tarif_per_jam_id_fasilitas_tipe_hari_key UNIQUE (id_fasilitas, tipe_hari);


--
-- TOC entry 4744 (class 2606 OID 19001)
-- Name: tarif_per_jam tarif_per_jam_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tarif_per_jam
    ADD CONSTRAINT tarif_per_jam_pkey PRIMARY KEY (id_tarif);


--
-- TOC entry 4735 (class 2606 OID 18975)
-- Name: tipe_fasilitas tipe_fasilitas_nama_tipe_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tipe_fasilitas
    ADD CONSTRAINT tipe_fasilitas_nama_tipe_key UNIQUE (nama_tipe);


--
-- TOC entry 4737 (class 2606 OID 18973)
-- Name: tipe_fasilitas tipe_fasilitas_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tipe_fasilitas
    ADD CONSTRAINT tipe_fasilitas_pkey PRIMARY KEY (id_tipe);


--
-- TOC entry 4759 (class 1259 OID 19117)
-- Name: idx_booking_anggota; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_booking_anggota ON public.booking_fasilitas USING btree (id_anggota);


--
-- TOC entry 4760 (class 1259 OID 19114)
-- Name: idx_booking_fasilitas_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_booking_fasilitas_id ON public.booking_fasilitas USING btree (id_fasilitas);


--
-- TOC entry 4761 (class 1259 OID 19116)
-- Name: idx_booking_jam; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_booking_jam ON public.booking_fasilitas USING btree (jam_mulai, jam_selesai);


--
-- TOC entry 4762 (class 1259 OID 19115)
-- Name: idx_booking_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_booking_tanggal ON public.booking_fasilitas USING btree (tanggal_booking);


--
-- TOC entry 4765 (class 1259 OID 19119)
-- Name: idx_pembayaran_booking; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pembayaran_booking ON public.pembayaran_booking USING btree (id_booking);


--
-- TOC entry 4740 (class 1259 OID 19118)
-- Name: idx_tarif_fasilitas; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_tarif_fasilitas ON public.tarif_per_jam USING btree (id_fasilitas);


--
-- TOC entry 4777 (class 2620 OID 19136)
-- Name: booking_fasilitas trg_cek_konflik_booking; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_cek_konflik_booking BEFORE INSERT ON public.booking_fasilitas FOR EACH ROW EXECUTE FUNCTION public.fn_cek_konflik_booking();


--
-- TOC entry 4778 (class 2620 OID 19138)
-- Name: booking_fasilitas trg_expire_booking_lama; Type: TRIGGER; Schema: public; Owner: postgres
--

CREATE TRIGGER trg_expire_booking_lama AFTER INSERT ON public.booking_fasilitas FOR EACH STATEMENT EXECUTE FUNCTION public.fn_expire_booking_lama();


--
-- TOC entry 4772 (class 2606 OID 19076)
-- Name: booking_fasilitas booking_fasilitas_id_anggota_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_fasilitas
    ADD CONSTRAINT booking_fasilitas_id_anggota_fkey FOREIGN KEY (id_anggota) REFERENCES public.anggota(id_anggota);


--
-- TOC entry 4773 (class 2606 OID 19071)
-- Name: booking_fasilitas booking_fasilitas_id_fasilitas_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_fasilitas
    ADD CONSTRAINT booking_fasilitas_id_fasilitas_fkey FOREIGN KEY (id_fasilitas) REFERENCES public.fasilitas_olahraga(id_fasilitas);


--
-- TOC entry 4774 (class 2606 OID 19088)
-- Name: booking_pelatih booking_pelatih_id_booking_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_pelatih
    ADD CONSTRAINT booking_pelatih_id_booking_fkey FOREIGN KEY (id_booking) REFERENCES public.booking_fasilitas(id_booking);


--
-- TOC entry 4775 (class 2606 OID 19093)
-- Name: booking_pelatih booking_pelatih_id_pelatih_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.booking_pelatih
    ADD CONSTRAINT booking_pelatih_id_pelatih_fkey FOREIGN KEY (id_pelatih) REFERENCES public.pelatih(id_pelatih);


--
-- TOC entry 4768 (class 2606 OID 18988)
-- Name: fasilitas_olahraga fasilitas_olahraga_id_tipe_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.fasilitas_olahraga
    ADD CONSTRAINT fasilitas_olahraga_id_tipe_fkey FOREIGN KEY (id_tipe) REFERENCES public.tipe_fasilitas(id_tipe);


--
-- TOC entry 4770 (class 2606 OID 19040)
-- Name: paket_membership paket_membership_id_anggota_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.paket_membership
    ADD CONSTRAINT paket_membership_id_anggota_fkey FOREIGN KEY (id_anggota) REFERENCES public.anggota(id_anggota);


--
-- TOC entry 4771 (class 2606 OID 19045)
-- Name: paket_membership paket_membership_id_jenis_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.paket_membership
    ADD CONSTRAINT paket_membership_id_jenis_fkey FOREIGN KEY (id_jenis) REFERENCES public.jenis_keanggotaan(id_jenis);


--
-- TOC entry 4776 (class 2606 OID 19109)
-- Name: pembayaran_booking pembayaran_booking_id_booking_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran_booking
    ADD CONSTRAINT pembayaran_booking_id_booking_fkey FOREIGN KEY (id_booking) REFERENCES public.booking_fasilitas(id_booking);


--
-- TOC entry 4769 (class 2606 OID 19004)
-- Name: tarif_per_jam tarif_per_jam_id_fasilitas_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tarif_per_jam
    ADD CONSTRAINT tarif_per_jam_id_fasilitas_fkey FOREIGN KEY (id_fasilitas) REFERENCES public.fasilitas_olahraga(id_fasilitas);


-- Completed on 2026-07-07 19:14:10

--
-- PostgreSQL database dump complete
--


