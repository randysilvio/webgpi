<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Berita: kontributor (jemaat/klasis/bidang) menulis lalu "Kirim ke redaksi";
 * redaksi (Super Admin / Admin Bidang 4) langsung "Terbitkan", "Jadwalkan", atau "Simpan draf".
 */
class PostController extends Controller
{
    public function index(Request $request)
    {
        $redaksi = $this->bisaTerbit();
        $query = Post::with('author')->latest();

        if (! $redaksi) {
            $query->where('author_id', auth()->id());
        }
        if (in_array($request->status, ['pending', 'draft', 'published'], true)) {
            $query->where('status', $request->status);
        }

        $posts = $query->paginate(10)->withQueryString();
        $pendingCount = $redaksi ? Post::where('status', 'pending')->count() : 0;

        return view('admin.posts.index', compact('posts', 'pendingCount', 'redaksi'));
    }

    public function create()
    {
        // Foto/teks yang dibagikan dari galeri atau WhatsApp ke aplikasi (lihat bagikan()).
        $bagikan = session()->pull('berita_bagikan', []);

        return view('admin.posts.create', [
            'redaksi' => $this->bisaTerbit(),
            'fotoAwal' => ! empty($bagikan['foto']) ? Storage::url($bagikan['foto']) : null,
            'teksAwal' => $bagikan['teks'] ?? null,
        ]);
    }

    /**
     * Sasaran "Bagikan" Android (Web Share Target): foto dari galeri/WhatsApp langsung jadi bahan berita.
     * Dikirim peramban sebagai POST multipart tanpa token CSRF (dikecualikan di VerifyCsrfToken); hanya menyimpan
     * foto sementara untuk pengguna yang sudah masuk, lalu membuka formulir Tulis Berita.
     */
    public function bagikan(Request $request)
    {
        $disk = Storage::disk('public');
        foreach ($disk->files('bagikan') as $lama) {
            if ($disk->lastModified($lama) < now()->subDay()->getTimestamp()) {
                $disk->delete($lama);
            }
        }

        $foto = $request->file('foto');
        $foto = is_array($foto) ? ($foto[0] ?? null) : $foto;
        $data = [];
        if ($foto && $foto->isValid() && in_array($foto->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) && $foto->getSize() <= 25 * 1048576) {
            $data['foto'] = $foto->store('bagikan', 'public');
        }
        $teks = trim(implode("\n", array_filter([$request->input('text'), $request->input('url')], 'is_string')));
        if ($teks !== '') {
            $data['teks'] = mb_substr($teks, 0, 5000);
        }

        return redirect()->route('admin.posts.create')->with('berita_bagikan', $data);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan());
        $aksi = $request->input('aksi', 'terbit');

        $imagePath = $request->hasFile('image') ? $request->file('image')->store('posts', 'public') : null;
        [$status, $publishedAt] = $this->statusDariAksi($aksi, $data);

        try {
            Post::create([
                'title' => $data['title'],
                'slug' => $this->slugUnik($data['title']),
                'content' => $data['content'],
                'image_path' => $imagePath,
                'published_at' => $publishedAt,
                'status' => $status,
                'author_id' => auth()->id(),
            ] + Wilayah::wilayahPencatat());
        } catch (\Exception $e) {
            Log::error('Error creating post: '.$e->getMessage());
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            return back()->withInput()->with('error', 'Gagal menyimpan berita.');
        }

        return redirect()->route('admin.posts.index')->with('success', $this->pesan($status, $publishedAt));
    }

    public function show(Post $post)
    {
        abort(404);
    }

    public function edit(Post $post)
    {
        $this->pastikanBoleh($post);

        return view('admin.posts.edit', ['post' => $post, 'redaksi' => $this->bisaTerbit()]);
    }

    public function update(Request $request, Post $post)
    {
        $this->pastikanBoleh($post);

        $data = $request->validate($this->aturan() + [
            'action_type' => 'nullable|string|in:publish,draft,pending',
            'remove_image' => 'nullable|boolean',
            'catatan_redaksi' => 'nullable|string|max:1000',
        ]);

        // Slug tidak diubah agar tautan yang sudah dibagikan (WA, Facebook) tetap hidup.
        $ubah = ['title' => $data['title'], 'content' => $data['content']];

        if ($request->hasFile('image')) {
            $this->hapusGambar($post);
            $ubah['image_path'] = $request->file('image')->store('posts', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->hapusGambar($post);
            $ubah['image_path'] = null;
        }

        $aksi = $data['action_type'] ?? null;
        if ($this->bisaTerbit()) {
            if ($aksi === 'publish') {
                $ubah += ['status' => 'published', 'published_at' => $post->published_at && $post->status === 'published' ? $post->published_at : now(), 'rejection_note' => null];
            } elseif ($aksi === 'draft') {
                $ubah += ['status' => 'draft', 'published_at' => null, 'rejection_note' => $data['catatan_redaksi'] ?? null];
            }
        } elseif ($aksi === 'pending' || $post->status === 'published') {
            // Kontributor mengirim (ulang) ke redaksi, atau mengubah berita yang sudah tayang → diperiksa ulang.
            $ubah += ['status' => 'pending', 'published_at' => null];
        }

        try {
            $post->update($ubah);
        } catch (\Exception $e) {
            Log::error('Error updating post: '.$e->getMessage());

            return back()->withInput()->with('error', 'Gagal memperbarui berita.');
        }

        return redirect()->route('admin.posts.index')->with('success', $this->pesan($post->status, $post->published_at, true));
    }

    /** Satu klik dari daftar: redaksi menerbitkan berita yang menunggu. */
    public function terbitkan(Post $post)
    {
        abort_unless($this->bisaTerbit(), 403);
        $post->update(['status' => 'published', 'published_at' => now(), 'rejection_note' => null]);

        return back()->with('success', 'Berita "'.Str::limit($post->title, 60).'" sudah tayang.');
    }

    public function destroy(Post $post)
    {
        $this->pastikanBoleh($post);

        try {
            $this->hapusGambar($post);
            $post->delete();
        } catch (\Exception $e) {
            Log::error('Error deleting post: '.$e->getMessage());

            return back()->with('error', 'Gagal menghapus berita.');
        }

        return redirect()->route('admin.posts.index')->with('success', 'Berita dihapus.');
    }

    private function aturan(): array
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            // Foto dari editor sudah diperkecil (< 2 MB); batas 5 MB untuk unggahan tanpa editor.
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'aksi' => 'nullable|in:terbit,jadwal,draf,kirim',
            'published_at_date' => 'nullable|required_if:aksi,jadwal|date_format:Y-m-d',
            'published_at_time' => 'nullable|date_format:H:i',
        ];
    }

    /** @return array{0:string,1:?Carbon} */
    private function statusDariAksi(string $aksi, array $data): array
    {
        if ($aksi === 'draf') {
            return ['draft', null];
        }
        if (! $this->bisaTerbit()) {
            return ['pending', null];
        }
        if ($aksi === 'jadwal' && ! empty($data['published_at_date'])) {
            return ['published', Carbon::createFromFormat('Y-m-d H:i', $data['published_at_date'].' '.($data['published_at_time'] ?? '07:00'))];
        }

        return ['published', now()];
    }

    private function pesan(string $status, $publishedAt, bool $ubah = false): string
    {
        return match (true) {
            $status === 'pending' => 'Berita dikirim ke redaksi (Admin Bidang 4) untuk diperiksa.',
            $status === 'draft' => 'Berita disimpan sebagai draf.',
            $publishedAt && $publishedAt->isFuture() => 'Berita dijadwalkan tayang '.$publishedAt->translatedFormat('d M Y H:i').'.',
            default => $ubah ? 'Berita diperbarui.' : 'Berita sudah tayang di situs.',
        };
    }

    /** Judul boleh sama (mis. "Ibadah Minggu"); slug dibuat unik otomatis. */
    private function slugUnik(string $judul): string
    {
        $dasar = Str::slug($judul) ?: 'berita';
        $slug = $dasar;
        for ($n = 2; Post::where('slug', $slug)->exists(); $n++) {
            $slug = $dasar.'-'.$n;
        }

        return $slug;
    }

    private function hapusGambar(Post $post): void
    {
        if ($post->image_path && Storage::disk('public')->exists($post->image_path)) {
            Storage::disk('public')->delete($post->image_path);
        }
    }

    private function bisaTerbit(): bool
    {
        return auth()->user()->hasAnyRole(['Super Admin', 'Admin Bidang 4']);
    }

    /** Kontributor hanya boleh mengelola tulisannya sendiri; redaksi (SA/Bidang 4) boleh semua. */
    private function pastikanBoleh(Post $post): void
    {
        abort_unless(
            $this->bisaTerbit() || (int) $post->author_id === (int) auth()->id(),
            403,
            'Anda hanya dapat mengubah berita yang Anda tulis sendiri.'
        );
    }
}
