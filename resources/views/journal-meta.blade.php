@php
$published = ($entry->published_at ?? $entry->created_at)->toAtomString();
$modified = $entry->updated_at->toAtomString();
$publisher = [
    '@type'=>'Organization', '@id'=>url('/').'#publisher',
    'name'=>'قهوه طاق','url'=>url('/'),
    'logo'=>['@type'=>'ImageObject','url'=>url('/media/icon-512.png')],
];
$author = $entry->author ? ['@type'=>'Person','name'=>$entry->author] : $publisher;
$article = [
    '@type'=>'BlogPosting', '@id'=>$canonical.'#article',
    'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$canonical],
    'url'=>$canonical, 'headline'=>$entry->name, 'inLanguage'=>'fa-IR',
    'description'=>$description, 'articleSection'=>$entry->topic ?: 'مجله طاق',
    'datePublished'=>$published, 'dateModified'=>$modified,
    'publisher'=>$publisher, 'author'=>$author,
];
if ($photo) {
    $article['image'] = [url($photo['src'])];
}
$trail=['@type'=>'BreadcrumbList','@id'=>$canonical.'#breadcrumb','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>'خانه','item'=>url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>'مجله طاق','item'=>url('/blog')],
    ['@type'=>'ListItem','position'=>3,'name'=>$entry->name,'item'=>$canonical],
]];
$graph=['@context'=>'https://schema.org','@graph'=>[$article,$trail]];
@endphp
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="author" content="{{ $author['name'] }}">
<meta property="og:type" content="article">
<meta property="og:locale" content="fa_IR">
<meta property="og:site_name" content="قهوه طاق">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:description" content="{{ $description }}">
<meta property="article:published_time" content="{{ $published }}">
<meta property="article:modified_time" content="{{ $modified }}">
<meta property="article:section" content="{{ $article['articleSection'] }}">
<meta name="twitter:card" content="{{ $photo ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $description }}">
@if($photo)
<meta property="og:image:alt" content="{{ $photo['alt'] }}">
<meta name="twitter:image" content="{{ url($photo['src']) }}">
<meta name="twitter:image:alt" content="{{ $photo['alt'] }}">
@endif
<script type="application/ld+json">{!! json_encode($graph,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
