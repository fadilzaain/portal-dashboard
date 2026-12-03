<?php

namespace App\Http\Controllers;

use App\Models\Pembaruan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PembaruanController extends Controller
{
    // Pesan kesalahan dalam bahasa Indonesia
    private const PESAN = [
        'required' => ':attribute wajib diisi.',
        'max' => ':attribute maksimal :max karakter.',
        'min' => ':attribute minimal :min.',
        'in' => ':attribute tidak valid.',
    ];

    private const ATRIBUT = [
        'judul' => 'Judul',
        'butir' => 'Butir perubahan',
        'butir.*.jenis' => 'Jenis butir',
        'butir.*.teks' => 'Isi butir',
    ];

    // Semua pengguna: dipanggil saat panel lonceng dibuka, mencatat pengumuman terbaru sebagai sudah dilihat
    public function dilihat(Request $request): Response
    {
        $idTerbaru = Pembaruan::max('id');

        if ($idTerbaru !== null) {
            $request->user()->forceFill(['pembaruan_dilihat_id' => $idTerbaru])->save();
        }

        return response()->noContent();
    }

    // Khusus admin: form tulis pengumuman + riwayat yang sudah terbit
    public function index(): View
    {
        return view('pembaruan.index', [
            'daftar' => Pembaruan::orderByDesc('id')->get(),
        ]);
    }

    // Khusus admin: terbitkan pengumuman baru. Nomor versi dan tanggal diisi otomatis.
    public function terbitkan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:120'],
            'butir' => ['required', 'array', 'min:1', 'max:10'],
            'butir.*.jenis' => ['required', Rule::in(array_keys(Pembaruan::JENIS))],
            'butir.*.teks' => ['required', 'string', 'max:200'],
        ], self::PESAN, self::ATRIBUT);

        $pembaruan = Pembaruan::create([
            'versi' => '',
            'judul' => trim($data['judul']),
            'butir' => array_values($data['butir']),
            'diterbitkan_pada' => now(),
        ]);

        // Nomor versi mengikuti nomor urut pengumuman: 1.1, 1.2, 1.3, dst.
        $pembaruan->update(['versi' => '1.'.$pembaruan->id]);

        return redirect()->route('pembaruan')
            ->with('status', 'Pengumuman v'.$pembaruan->versi.' diterbitkan. Semua pengguna akan melihat titik di lonceng.');
    }

    // Khusus admin: hapus pengumuman (misalnya salah ketik, lalu terbitkan ulang)
    public function hapus(Pembaruan $pembaruan): RedirectResponse
    {
        $pembaruan->delete();

        return redirect()->route('pembaruan')->with('status', 'Pengumuman dihapus.');
    }
}