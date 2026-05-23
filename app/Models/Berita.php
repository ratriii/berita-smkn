<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Berita extends Model
{
    protected $fillable = [
        'judul',
        'deskripsi',
        'link',
        'author',
        'kategori',
        'tanggal_publish',
    ];

    protected $casts = [
        'tanggal_publish' => 'datetime',
    ];

    /**
     * Sync news from SMKN 1 Bawang RSS Feed.
     *
     * @return int Number of successfully synced articles.
     * @throws \Exception
     */
    public static function syncFromFeed(): int
    {
        $feedUrl = 'https://smkn1bawang.sch.id/feed/';

        $response = \Illuminate\Support\Facades\Http::timeout(20)
            ->withoutVerifying() // Prevent cURL error 60 on local XAMPP environments
            ->accept('application/rss+xml, application/xml, text/xml')
            ->get($feedUrl);

        if ($response->failed()) {
            throw new \Exception('Gagal mengambil data feed dari website SMKN 1 Bawang.');
        }

        $xmlString = $response->body();

        // Clean leading garbage/whitespace/BOM
        $xmlStartPos = strpos($xmlString, '<');
        if ($xmlStartPos !== false) {
            $xmlString = substr($xmlString, $xmlStartPos);
        }

        // Clean trailing garbage (e.g. proxy/network errors appended at the end of smkn1bawang.sch.id feed)
        $xmlEndPos = strrpos($xmlString, '</rss>');
        if ($xmlEndPos !== false) {
            $xmlString = substr($xmlString, 0, $xmlEndPos + 6);
        }
        
        // Prevent XML parsing issues with external errors
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString, 'SimpleXMLElement', LIBXML_NOCDATA);

        if (!$xml) {
            $errors = libxml_get_errors();
            $errorMsg = 'Format XML feed tidak valid atau tidak dapat dibaca.';
            if (!empty($errors)) {
                $errorMsg .= ' Detail: ' . trim($errors[0]->message);
            }
            libxml_clear_errors();
            throw new \Exception($errorMsg);
        }

        $jumlahTersimpan = 0;

        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $title = isset($item->title) ? trim((string) $item->title) : null;
                $link = isset($item->link) ? trim((string) $item->link) : null;
                if ($link) {
                    $link = strtok($link, '?'); // Remove UTM tracking/query parameters
                    $link = substr($link, 0, 255); // Safeguard against DB column limit
                }
                $description = isset($item->description) ? trim(strip_tags((string) $item->description)) : null;
                $author = isset($item->children('dc', true)->creator) ? trim((string) $item->children('dc', true)->creator) : null;

                $kategori = null;
                if (isset($item->category)) {
                    $kategoriData = [];
                    foreach ($item->category as $cat) {
                        $kategoriData[] = trim((string) $cat);
                    }
                    $kategori = implode(',', array_filter($kategoriData));
                }

                $tanggalPublish = null;
                if (isset($item->pubDate) && !empty((string) $item->pubDate)) {
                    $timestamp = strtotime((string) $item->pubDate);
                    if ($timestamp !== false) {
                        $tanggalPublish = date('Y-m-d H:i:s', $timestamp);
                    }
                }

                if (!$title || !$link) {
                    continue;
                }

                self::updateOrCreate(
                    ['link' => $link],
                    [
                        'judul' => $title,
                        'deskripsi' => $description,
                        'author' => $author,
                        'kategori' => $kategori,
                        'tanggal_publish' => $tanggalPublish,
                    ]
                );
                $jumlahTersimpan++;
            }
        }

        return $jumlahTersimpan;
    }
}