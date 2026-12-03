<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

// Satu pengumuman pembaruan (ditulis admin, dibaca semua pengguna lewat lonceng "Yang baru")
class Pembaruan extends Model
{
    protected $table = 'pembaruan';

    public $timestamps = false;

    protected $fillable = ['versi', 'judul', 'butir', 'diterbitkan_pada'];

    // Jenis butir => tulisan di layar (satu sumber: form admin dan panel lonceng sama-sama memakai ini)
    public const JENIS = [
        'baru' => 'Baru',
        'perbaikan' => 'Perbaikan',
        'peningkatan' => 'Peningkatan',
    ];

    protected function casts(): array
    {
        return [
            'butir' => 'array',
            'diterbitkan_pada' => 'datetime',
        ];
    }

    // Pengumuman terbaru untuk panel lonceng (terbaru di atas).
    // Kalau tabelnya belum dimigrasi, lonceng cukup kosong dan halaman lain tetap jalan.
    public static function terbaru(int $batas = 8): Collection
    {
        try {
            return static::orderByDesc('id')->limit($batas)->get();
        } catch (QueryException $e) {
            return new Collection();
        }
    }

    // Ringkasan untuk lonceng, dihitung sekali per permintaan lalu dipakai bersama oleh tombol dan panel.
    // 'tampil': pengguna biasa hanya melihat lonceng bila sudah ada pengumuman, admin selalu (untuk menulis).
    private static array $ringkasanCache = [];

    public static function ringkasan(?User $user): array
    {
        $kunci = $user?->id ?? 0;

        if (! isset(self::$ringkasanCache[$kunci])) {
            $rilis = static::terbaru();
            $baru = $rilis->filter(fn (self $r) => $r->baruUntuk($user))->values();

            self::$ringkasanCache[$kunci] = [
                'rilis' => $rilis,
                'baru' => $baru,
                'jumlah' => $baru->count(),
                'tampil' => $rilis->isNotEmpty() || (bool) $user?->isAdmin(),
            ];
        }

        return self::$ringkasanCache[$kunci];
    }

    // Apakah pengumuman ini belum dilihat user.
    // Akun yang belum pernah membuka lonceng hanya dihitung untuk pengumuman 30 hari terakhir,
    // supaya akun baru tidak langsung melihat tumpukan "belum dibaca".
    public function baruUntuk(?User $user): bool
    {
        $terlihat = $user?->pembaruan_dilihat_id;

        if ($terlihat !== null) {
            return $this->id > $terlihat;
        }

        return $this->diterbitkan_pada->greaterThanOrEqualTo(now()->subDays(30));
    }
}