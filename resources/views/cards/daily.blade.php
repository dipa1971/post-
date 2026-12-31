@extends('cards.layout')

@php
    $themes = [
        'morning' => 'linear-gradient(160deg,#f7a541 0%,#e0522b 100%)',
        'weather' => 'linear-gradient(160deg,#2278bd 0%,#112f52 100%)',
        'prayer'  => 'linear-gradient(160deg,#10675c 0%,#0a2c38 100%)',
        'top10'   => 'linear-gradient(160deg,#1d3358 0%,#0b1322 100%)',
    ];
    $type = $card['type'];
    $bg = $themes[$type] ?? $themes['morning'];
@endphp

@section('styles')
.bg { position: absolute; left: 0; top: 0; width: 1080px; height: 1350px; background: {!! $bg !!}; }
.wrap { position: absolute; left: 72px; right: 72px; top: 84px; bottom: 56px; color: #fff; display: flex; flex-direction: column; }
.ttl { font-size: 92px; font-weight: 700; line-height: 1.35; }
.top10 .ttl { font-size: 74px; }
.sub2 { font-size: 46px; margin-top: 6px; opacity: .92; }
.center { flex: 1; display: flex; flex-direction: column; justify-content: center; }
.wish { font-size: 54px; line-height: 1.6; }
.big { font-size: 200px; font-weight: 700; line-height: 1.2; margin-top: 10px; }
.desc { font-size: 56px; margin-top: 4px; }
.rows { margin-top: 34px; }
.row { display: flex; justify-content: space-between; padding: 20px 0; border-bottom: 2px solid rgba(255,255,255,.28); font-size: 52px; }
.weather .row { font-size: 46px; padding: 18px 0; }
.row span:last-child { font-weight: 700; }
.items { margin-top: 26px; }
.item { display: flex; align-items: center; gap: 26px; height: 88px; }
.no { flex: 0 0 62px; height: 62px; border-radius: 50%; background: #fff; color: #12263f; font-size: 32px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
.tx { font-size: 32px; font-weight: 500; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.foot2 { margin-top: auto; display: flex; justify-content: space-between; align-items: center; border-top: 2px solid rgba(255,255,255,.35); padding-top: 26px; font-size: 30px; }
.lb { background: #fff; border-radius: 14px; padding: 8px 18px; display: flex; align-items: center; }
.nm { font-weight: 700; font-size: 36px; }
@endsection

@section('card')
<div class="bg"></div>
<div class="wrap {{ $type }}">
    <div class="ttl">{{ $card['title'] }}</div>
    @if(!empty($card['subtitle']))<div class="sub2">{{ $card['subtitle'] }}</div>@endif

    @if($type === 'morning')
        <div class="center"><div class="wish">{{ $card['text'] }}</div></div>
    @elseif($type === 'weather')
        <div class="big">{{ $card['big'] }}</div>
        <div class="desc">{{ $card['desc'] }}</div>
        <div class="rows">
            @foreach($card['rows'] as $r)<div class="row"><span>{{ $r[0] }}</span><span>{{ $r[1] }}</span></div>@endforeach
        </div>
    @elseif($type === 'prayer')
        <div class="rows">
            @foreach($card['rows'] as $r)<div class="row"><span>{{ $r[0] }}</span><span>{{ $r[1] }}</span></div>@endforeach
        </div>
    @else
        <div class="items">
            @foreach($card['items'] as $i => $t)
                <div class="item"><div class="no">{{ \App\Support\Bangla::digits($i + 1) }}</div><div class="tx">{{ $t }}</div></div>
            @endforeach
        </div>
    @endif

    <div class="foot2">
        @if($logo)<span class="lb"><img class="logo" src="{{ $logo }}" alt=""></span>@else<span class="nm">{{ $siteName }}</span>@endif
        <span>{{ $dateText }}</span>
    </div>
</div>
@endsection
