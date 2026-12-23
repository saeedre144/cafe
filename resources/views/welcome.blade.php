<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
@php
$isArticle = $section === 'blog' && $entry;
$pageTitle = $isArticle ? ($entry->seo_title ?: $title).' | مجله طاق' : $title.' | Taaq';
$description = $entry?->meta ?: Str::limit(Str::squish(html_entity_decode(strip_tags($entry?->body ?: ($section==='blog' ? 'راهنمای خرید قهوه در شیراز، شناخت دانه‌ها، ترکیب قهوه و پاسخ به پرسش‌های روزمره قهوه‌دوستان در مجله طاق.' : 'خرید دانه قهوه عربیکا و روبوستا، ساخت ترکیب اختصاصی و ابزار دم‌آوری از کافه طاق شیراز')))),160);
if ($section === 'blend') $description = 'میکس قهوه دلخواه خود را در طاق بسازید؛ ترکیب اختصاصی عربیکا و روبوستا، تعیین درصد و وزن هر دانه، مشاهده قیمت و انتخاب آسیاب قهوه.';
if ($section === 'about') $description = 'با کافه طاق در خیابان طالقانی شیراز، دانه‌های عربیکا و روبوستا و روش ساخت ترکیب اختصاصی قهوه آشنا شوید.';
if ($section === 'contact') $description = 'آدرس کافه طاق در شیراز، مسیر دسترسی و تماس مستقیم برای مشاوره خرید قهوه، استعلام موجودی و پیگیری سفارش.';
$canonical = url()->current();
$photo = collect($entry?->gallery)->firstWhere('type','image');
@endphp
@if(!app()->runningUnitTests() && !Vite::isRunningHot())
<link rel="preload" href="{{ Vite::asset('node_modules/@fontsource-variable/vazirmatn/files/vazirmatn-arabic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
@endif
<style>html.booting #app:not([data-v-app]){visibility:hidden}body{background:#fbf9f5}</style>
<script>document.documentElement.classList.add('booting');setTimeout(()=>document.documentElement.classList.remove('booting'),3000)</script>
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $description }}">
<meta name="theme-color" content="#21483c">
@if(in_array($section,['admin','cart']))<meta name="robots" content="noindex,nofollow">@endif
<link rel="canonical" href="{{ $canonical }}">
<link rel="icon" href="/media/icon-192.png"><link rel="manifest" href="/manifest.webmanifest">
@if($photo)<meta property="og:image" content="{{url($photo['src'])}}">@endif
@vite(['resources/css/app.css','resources/js/app.js'])
@if($isArticle)
@include('journal-meta')
@elseif($entry && $section==='products')
@php
$schema = [
    '@context'=>'https://schema.org',
    '@type'=>'Product',
    'name'=>$entry->name,
    'url'=>url()->current(),
    'description'=>$entry->meta ?: Str::limit(strip_tags($entry->body), 200),
    'image'=>collect($entry->gallery)->where('type','image')->map(fn($m)=>url($m['src']))->values(),
];
    $schema['sku']='TQ-'.$entry->id;
    if(!$entry->inquiry)$schema['offers']=['@type'=>'Offer','priceCurrency'=>'IRR',
    'price'=>10*round($entry->price*(100-$entry->discount)/100),
    'availability'=>'https://schema.org/'.($entry->canSell()?'InStock':'OutOfStock'),
    'url'=>url()->current()];
@endphp
<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endif
</head>
<body>
<script>window.pageRoutes={{ Illuminate\Support\Js::from(collect(['home'=>'','about'=>'about','contact'=>'contact','products'=>'products','blog'=>'blog','blend'=>'blend','cart'=>'cart'])->map(fn ($page) => route('page', ['page' => $page], false))) }};</script><div id="app">
@if($isArticle)<nav><a href="/">خانه</a> / <a href="/blog">مجله طاق</a> / {{ $title }}</nav><article>@endif
<h1>{{ $section === 'blend' ? 'میکس قهوه خودتو بساز!' : $title }}</h1>
@if($section === 'blend')<p>{{ $description }}</p>@endif
@if($isArticle)<p>{{ $entry->author ?: 'قهوه طاق' }} · <time datetime="{{ $published ?? ($entry->published_at ?? $entry->created_at)->toAtomString() }}">{{ ($entry->published_at ?? $entry->created_at)->toDateString() }}</time></p>@endif
@if($entry)
@foreach($entry->gallery as $m)@if($m['type']==='image')<img width="220" src="{{ $m['src'] }}" alt="{{ $m['alt'] }}">@endif @endforeach
{!! $entry->body !!}
@if($section==='products'&&$entry->inquiry)<p>استعلام قیمت</p>@elseif($section==='products')<p>{{number_format(round($entry->price*(100-$entry->discount)/100))}} تومان {{ $entry->unit==='weight'?'برای هر کیلوگرم':'برای هر عدد' }}</p>@endif
@endif
@if($isArticle)</article>@else
<nav>@foreach($items as $item)@if($item->kind!=='banners' && ($section!=='blog'||$item->kind==='blog'))<a href="/{{ $item->kind }}/{{ $item->slug }}">{{ $item->name }}</a> @endif @endforeach</nav>
@endif
</div>
<script>window.store={{Illuminate\Support\Js::from($state)}};</script>
</body></html>

