<?php

trait MencatatAktivitas
{
    private array $riwayatAktivitas = [];

    public function catatAktivitas(string $aktivitas): void
    {
        $this->riwayatAktivitas[] = $aktivitas;
    }

    public function tampilkanRiwayatAktivitas(): void
    {
        foreach ($this->riwayatAktivitas as $aktivitas) {
            echo "- " . $aktivitas . "<br>";
        }
    }
}

interface DapatDipinjam
{
    public function pinjam(): void;
    public function kembalikan(): void;
    public function getStatusPeminjaman(): string;
}

abstract class KoleksiPerpustakaan
{
    protected string $judul;
    protected string $penerbit;
    protected int $tahunTerbit;

    public function __construct(string $judul, string $penerbit, int $tahunTerbit)
    {
        $this->judul = $judul;
        $this->penerbit = $penerbit;
        $this->tahunTerbit = $tahunTerbit;
    }

    abstract public function tampilkanInformasi(): void;
}

class Buku extends KoleksiPerpustakaan implements DapatDipinjam
{
    use MencatatAktivitas;

    private string $penulis;
    private bool $sedangDipinjam = false;

    public function __construct(string $judul, string $penulis, string $penerbit, int $tahunTerbit)
    {
        parent::__construct($judul, $penerbit, $tahunTerbit);
        $this->penulis = $penulis;
    }

    public function tampilkanInformasi(): void
    {
        echo "Judul: {$this->judul}<br>";
        echo "Penulis: {$this->penulis}<br>";
        echo "Penerbit: {$this->penerbit}<br>";
        echo "Tahun Terbit: {$this->tahunTerbit}<br>";
        echo "Status: {$this->getStatusPeminjaman()}<br><br>";
        $this->catatAktivitas("Informasi buku ditampilkan");
    }

    public function pinjam(): void
    {
        if ($this->sedangDipinjam) {
            throw new LogicException("Buku sedang dipinjam.");
        }

        $this->sedangDipinjam = true;
        $this->catatAktivitas("Buku dipinjam");
    }

    public function kembalikan(): void
    {
        $this->sedangDipinjam = false;
        $this->catatAktivitas("Buku dikembalikan");
    }

    public function getStatusPeminjaman(): string
    {
        return $this->sedangDipinjam ? "Dipinjam" : "Tersedia";
    }
}

class Majalah extends KoleksiPerpustakaan
{
    use MencatatAktivitas;

    private string $edisi;

    public function __construct(string $judul, string $edisi, string $penerbit, int $tahunTerbit)
    {
        parent::__construct($judul, $penerbit, $tahunTerbit);
        $this->edisi = $edisi;
    }

    public function tampilkanInformasi(): void
    {
        echo "Judul: {$this->judul}<br>";
        echo "Edisi: {$this->edisi}<br>";
        echo "Penerbit: {$this->penerbit}<br>";
        echo "Tahun Terbit: {$this->tahunTerbit}<br><br>";
        $this->catatAktivitas("Informasi majalah ditampilkan");
    }
}

$buku1 = new Buku("Bumi", "Tere Liye", "Gramedia Pustaka Utama", 2014);
$buku2 = new Buku("Pulang", "Tere Liye", "Republika", 2015);
$majalah1 = new Majalah("Majalah Tempo", "Edisi 45", "Tempo Media", 2024);

$buku1->tampilkanInformasi();
$buku2->tampilkanInformasi();
$majalah1->tampilkanInformasi();

$buku1->pinjam();
$buku1->kembalikan();
$buku2->pinjam();

echo "<b>Riwayat Aktivitas Buku Bumi:</b><br>";
$buku1->tampilkanRiwayatAktivitas();

echo "<br><b>Riwayat Aktivitas Buku Pulang:</b><br>";
$buku2->tampilkanRiwayatAktivitas();

echo "<br><b>Riwayat Aktivitas Majalah Tempo:</b><br>";
$majalah1->tampilkanRiwayatAktivitas();
