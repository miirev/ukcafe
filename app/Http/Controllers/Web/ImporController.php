<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImporController extends Controller
{
    public function store(Request $request)
    {
        // Validasi ketiga file CSV
        $request->validate([
            'file_menu' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'file_bahan' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'file_resep' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'file_menu.required' => 'File menu.csv wajib diunggah.',
            'file_bahan.required' => 'File bahan.csv wajib diunggah.',
            'file_resep.required' => 'File resep.csv wajib diunggah.',
            'file_menu.mimes' => 'File menu harus berformat CSV.',
            'file_bahan.mimes' => 'File bahan harus berformat CSV.',
            'file_resep.mimes' => 'File resep harus berformat CSV.',
        ]);

        // Membuat folder sementara
        $folder = storage_path(
            'app/import-temp/' . Str::uuid()
        );

        File::makeDirectory($folder, 0755, true);

        try {

            // Menyimpan file CSV
            $request->file('file_menu')->move(
                $folder,
                'menu.csv'
            );

            $request->file('file_bahan')->move(
                $folder,
                'bahan.csv'
            );

            $request->file('file_resep')->move(
                $folder,
                'resep.csv'
            );

            // Menjalankan perintah impor yang sudah tersedia
            $hasil = Artisan::call('import:awal', [
                '--dir' => $folder,
            ]);

            // Mengambil laporan impor
            $detail = Artisan::output();

            // Memeriksa hasil impor
            if ($hasil !== 0) {
                return back()
                    ->withErrors([
                        'impor' => 'Impor CSV gagal. Periksa kembali isi file CSV.',
                    ])
                    ->with('detail_impor', $detail);
            }

            return back()
                ->with(
                    'sukses',
                    'Data menu, bahan, dan resep berhasil diimpor.'
                )
                ->with('detail_impor', $detail);

        } catch (\Throwable $e) {

            report($e);

            return back()->withErrors([
                'impor' => 'Terjadi kesalahan saat impor CSV. Periksa kembali format dan isi file.',
            ]);

        } finally {

            // Menghapus folder sementara
            File::deleteDirectory($folder);

        }
    }
}
