<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'image_path',
        'published_at',
        'status', // Untuk CMS Approval Flow
        'author_id', // Untuk merekam siapa pembuat berita
        'jemaat_id', 
        'klasis_id', 
        'rejection_note' 
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    /**
     * Relasi ke Tabel Users (Penulis Berita)
     * INI ADALAH FUNGSI YANG MENYELESAIKAN ERROR "Undefined relationship [author]"
     */
    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Isi sebagai teks biasa. Berita lama yang tersimpan sebagai HTML diubah menjadi paragraf berjarak baris kosong. */
    public function isiTeks(): string
    {
        $isi = str_replace(["\r\n", "\r"], "\n", (string) $this->content);
        if (preg_match('/<\/?(p|br|div|span|strong|b|em|i|u|ul|ol|li|h[1-6]|a|blockquote|img|table|script|style)\b[^>]*>/i', $isi)) {
            $isi = preg_replace([
                '/<(script|style)\b[^>]*>.*?<\/\1>/is',
                '/\s*\n\s*/',
                '/<a\b[^>]*href=["\'](https?:[^"\']+)["\'][^>]*>(?!\s*https?:)(.*?)<\/a>/is',
                '/<br\s*\/?>/i',
                '/<li\b[^>]*>/i',
                '/<\/li>/i',
                '/<\/(p|div|h[1-6]|ul|ol|blockquote|table)>/i',
            ], ['', ' ', '$2 ($1)', "\n", '- ', "\n", "\n\n"], $isi);
            $isi = str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($isi), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $isi = preg_replace('/ *\n */', "\n", $isi);
        }

        return trim(preg_replace('/\n{3,}/', "\n\n", $isi));
    }

    /** Isi untuk halaman publik: paragraf HTML yang aman, seluruh teks di-escape. */
    public function isiHtml(): HtmlString
    {
        return new HtmlString(collect(preg_split('/\n\s*\n/', $this->isiTeks()))
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')->implode("\n"));
    }

    public function ringkasan(int $panjang = 150): string
    {
        return Str::limit(Str::squish($this->isiTeks()), $panjang);
    }
}