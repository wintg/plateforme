@props(['name', 'class' => 'h-6 w-6'])
@php
    $file = config('icons.'.$name, $name);
    // Version = date du fichier : une icône remplacée est prise en compte immédiatement
    // (sans ça, le navigateur garde l'ancienne en cache).
    $v = @filemtime(base_path('../public_html/images/icons/'.$file.'.svg')) ?: '1';
    $src = asset('images/icons/'.$file.'.svg').'?v='.$v;
@endphp
{{-- Icône finance monochrome recolorée via mask CSS (suit currentColor) --}}
<span {{ $attributes->merge(['class' => $class]) }} role="img" aria-hidden="true"
      style="display:inline-block;background-color:currentColor;-webkit-mask:url('{{ $src }}') center/contain no-repeat;mask:url('{{ $src }}') center/contain no-repeat;"></span>
