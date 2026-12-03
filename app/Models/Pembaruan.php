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