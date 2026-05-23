<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class BeritaController extends Controller
{
    private string $feedUrl = 'https://smkn1bawang.sch.id/feed/';

    public function index(Request $request)
    {
        $keyword = $request->keyword;
        $query = Berita::query();

        if ($keyword) {
            $query->where('judul', 'like', '%' . $keyword . '%')
                  ->orWhere('deskripsi', 'like', '%' . $keyword . '%')
                  ->orWhere('kategori', 'like', '%' . $keyword . '%');
        }

        $beritas = $query->orderByDesc('tanggal_publish')->paginate(10)->withQueryString();

        return view('berita.index', compact('beritas', 'keyword'));
    }

    public function sync()
    {
        try {
            $jumlahTersimpan = Berita::syncFromFeed();

            return redirect()->route('berita.index')->with('success', "Sinkronisasi berhasil. Total data diproses: $jumlahTersimpan berita.");
        } catch (Throwable $e) {
            return redirect()->route('berita.index')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function truncate()
    {
        Berita::truncate();
        return redirect()->route('berita.index')->with('success', 'Semua data berita berhasil dihapus.');
    }
}