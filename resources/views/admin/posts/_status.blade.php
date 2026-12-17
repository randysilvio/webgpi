@if($post->status === 'published' && $post->published_at && $post->published_at->isFuture())
    <span class="badge-brand">Terjadwal {{ $post->published_at->translatedFormat('d M H:i') }}</span>
@elseif($post->status === 'published')
    <span class="badge-sukses">Tayang</span>
@elseif($post->status === 'pending')
    <span class="badge-peringatan">Menunggu redaksi</span>
@elseif($post->rejection_note)
    <span class="badge-bahaya">Dikembalikan</span>
@else
    <span class="badge-netral">Draf</span>
@endif
