<?php

namespace App\Console\Commands;

use App\Models\Berita;
use Illuminate\Console\Command;
use Throwable;

class SyncBerita extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'berita:sync-smkn';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi data berita terbaru dari RSS Feed website SMKN 1 Bawang';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai sinkronisasi berita dari SMKN 1 Bawang...');

        try {
            $jumlahTersimpan = Berita::syncFromFeed();
            $this->info("Sinkronisasi berhasil! $jumlahTersimpan data berita baru/diperbarui telah berhasil disimpan/diperbarui.");
        } catch (Throwable $e) {
            $this->error('Terjadi kesalahan saat sinkronisasi: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
