@if (count($fotos) === 0)
    <p style="color:var(--text-muted); font-size:12px;">Galeri masih kosong.</p>
@else
<style>
.lightbox-thumbs { display:flex; gap:10px; overflow-x:auto; padding-bottom:4px; }
.lightbox-thumbs img { flex:0 0 140px; width:140px; aspect-ratio:1/1; object-fit:cover; border-radius:8px; cursor:pointer; }
.lightbox-thumbs img.is-grid { flex:0 0 280px; width:280px; }
.foto-lightbox-dlg { border:1px solid var(--border-color, rgba(255,255,255,.16)); border-radius:12px; padding:0; background:#000; max-width:95vw; max-height:92vh; margin:auto; overflow:hidden; position:fixed; inset:0; }
.foto-lightbox-dlg::backdrop { background:rgba(0, 0, 0, .86); backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px); }
.foto-lightbox-dlg img { display:block; width:auto; height:auto; min-width:min(300px, 85vw); max-width:90vw; max-height:85vh; object-fit:contain; }
.foto-lightbox-nav { position:absolute; top:50%; transform:translateY(-50%); background:rgba(0,0,0,.65); color:#fff; border:none; border-radius:50%; width:44px; height:44px; cursor:pointer; font-size:20px; line-height:1; display:inline-flex; align-items:center; justify-content:center; }
</style>

@php $dlgId = $lightboxId . '-dialog'; $imgId = $lightboxId . '-img'; @endphp

@if ($thumbs ?? true)
<div class="lightbox-thumbs">
    @foreach ($fotos as $i => $foto)
        <img src="{{ $foto['url'] }}" alt="{{ $foto['alt'] }}" class="{{ $loop->first ? 'is-grid' : '' }}" onclick="_lbOpen('{{ $lightboxId }}', {{ $i }})">
    @endforeach
</div>
@endif

<dialog id="{{ $dlgId }}" class="foto-lightbox-dlg"
    data-fotos="{{ json_encode(array_column($fotos, 'url')) }}"
    data-current="0" onclick="if (event.target === this) this.close()">
    <img id="{{ $imgId }}" src="" alt="">
    <button type="button" onclick="document.getElementById('{{ $dlgId }}').close()" aria-label="Tutup"
        style="position:absolute; top:8px; right:8px; background:rgba(0,0,0,.65); color:#fff; border:none; border-radius:50%; width:44px; height:44px; cursor:pointer; font-size:18px; line-height:1; display:inline-flex; align-items:center; justify-content:center;">×</button>
    @if (count($fotos) > 1)
        <button type="button" class="foto-lightbox-nav" style="left:8px;" onclick="_lbPrev('{{ $lightboxId }}')" aria-label="Foto sebelumnya">‹</button>
        <button type="button" class="foto-lightbox-nav" style="right:8px;" onclick="_lbNext('{{ $lightboxId }}')" aria-label="Foto berikutnya">›</button>
    @endif
</dialog>

<script>
@include('partials.foto-lightbox-js')
</script>
@endif
