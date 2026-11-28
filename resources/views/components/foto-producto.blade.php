{{-- Miniatura de un producto; si no tiene foto, un ícono gris. Uso: <x-foto-producto :ruta="$p->img_path" :alt="$p->nombre" /> --}}
@props(['ruta' => null, 'alt' => '', 'tam' => 40])
@if ($ruta)
    <img src="{{ Storage::disk('public')->url('productos/' . $ruta) }}" alt="{{ $alt }}" width="{{ $tam }}" height="{{ $tam }}"
        class="rounded border bg-white flex-shrink-0" style="object-fit: cover" loading="lazy">
@else
    <span class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-secondary flex-shrink-0"
        style="width: {{ $tam }}px; height: {{ $tam }}px" title="Sin foto"><i class="fa-solid fa-image"></i></span>
@endif
