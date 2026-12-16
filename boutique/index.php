<?php
require __DIR__ . '/inc/bootstrap.php';
start_session();
$P = array_map(fn($p) => [
  'id' => (int)$p['id'], 'slug' => $p['slug'], 'line' => $p['line'], 'fr' => $p['name_fr'], 'ar' => $p['name_ar'], 'price' => $p['price'],
  'dfr' => $p['desc_fr'], 'dar' => $p['desc_ar'], 'mfr' => $p['mat_fr'], 'mar' => $p['mat_ar'], 'cols' => $p['colors'], 'img' => $p['images'], 'stock' => (object)$p['stock'],
  'new' => strtotime($p['created_at']) > time() - 30 * 86400,
], products(true));
$BOOT = ['products' => $P, 'csrf' => csrf(), 'whatsapp' => shop_whatsapp(), 'instagram' => setting('instagram', ''),
  'shipping' => (float)setting('shipping_fee', '0'), 'free' => (float)setting('free_shipping_from', '0'), 'open' => setting('shop_open', '1') === '1',
  'gov' => GOUVERNORATS, 'palette' => PALETTE, 'lines' => LINES];
$free = (float)setting('free_shipping_from', '0');
$v = fn(string $f) => $f . '?v=' . (@filemtime(__DIR__ . '/' . $f) ?: 1);
?><!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>ATHAR · أثر — Prêt-à-porter couture, Tunis</title>
<meta name="description" content="ATHAR (أثر), prêt-à-porter d’une maison de haute couture tunisienne. Livraison partout en Tunisie, paiement à la livraison, essayage au showroom des Berges du Lac 2.">
<meta name="theme-color" content="#33241B">
<link rel="canonical" href="https://athar-tn.com/">
<link rel="icon" href="favicon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="apple-touch-icon.png">
<meta property="og:type" content="website"><meta property="og:site_name" content="ATHAR · أثر">
<meta property="og:title" content="ATHAR · أثر — L’empreinte couture, au quotidien"><meta property="og:description" content="Boutique en ligne · Livraison partout en Tunisie · Paiement à la livraison.">
<meta property="og:url" content="https://athar-tn.com/"><meta property="og:image" content="https://athar-tn.com/assets/img/og.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="preload" href="assets/fonts/cormorant-garamond-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/jost-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= $v('assets/css/shop.css') ?>">
<script>document.documentElement.classList.add('js')</script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"ClothingStore","name":"ATHAR","alternateName":"أثر","url":"https://athar-tn.com/","image":"https://athar-tn.com/assets/img/og.jpg","address":{"@type":"PostalAddress","streetAddress":"Les Berges du Lac 2","addressLocality":"Tunis","addressCountry":"TN"},"currenciesAccepted":"TND","paymentAccepted":"Cash"}</script>
</head>
<body>
<a class="skip" href="#collection"><span class="fr">Aller à la collection</span><span class="ar">إلى المجموعة</span></a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="mono" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="none" stroke="currentColor" stroke-width="2.4" stroke-dasharray="5.4 3.8" stroke-linecap="round"/><circle cx="50" cy="50" r="38" fill="none" stroke="#B7814A" stroke-width="1.2"/><text x="50" y="77" text-anchor="middle" font-family="Aref Ruqaa" font-weight="700" font-size="84" fill="currentColor">ا</text><text x="58" y="37" text-anchor="middle" font-family="Aref Ruqaa" font-weight="700" font-size="36" fill="#B7814A">ء</text></symbol>
  <symbol id="i-bag" viewBox="0 0 24 24"><path d="M5.5 8h13l-1 12.5h-11L5.5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></symbol>
  <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20Z"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3v3h-7z"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></symbol>
  <symbol id="i-cash" viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="12" rx="1.5"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9v.01M18 15v.01"/></symbol>
  <symbol id="i-hanger" viewBox="0 0 24 24"><path d="M12 7.5a2 2 0 1 1 2-2c0 1.2-2 1.6-2 3.2L3 15.5c-.8.6-.4 1.8.6 1.8h16.8c1 0 1.4-1.2.6-1.8L12 8.7"/></symbol>
  <symbol id="i-gift" viewBox="0 0 24 24"><rect x="3.5" y="9" width="17" height="11" rx="1"/><path d="M2.5 9h19v-2.5h-19zM12 6.5V20M12 6.5C10 3 7 3.5 7.3 5.2 7.6 6.6 12 6.5 12 6.5Zm0 0c2-3.5 5-3 4.7-1.3-.3 1.4-4.7 1.3-4.7 1.3Z"/></symbol>
  <symbol id="i-wa" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3Z"/></symbol>
  <symbol id="i-ig" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r=".9" fill="currentColor"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-5-5 5 5-5 5"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-box" viewBox="0 0 24 24"><path d="M4 7.5 12 4l8 3.5v9L12 20l-8-3.5v-9Z"/><path d="m4 7.5 8 3.5 8-3.5M12 11v9"/></symbol>
  <symbol id="i-swap" viewBox="0 0 24 24"><path d="M4 8h14m-4-4 4 4-4 4M20 16H6m4 4-4-4 4-4"/></symbol>
</svg>

<!-- bandeau : annonces + langue (visible aussi sur téléphone) -->
<div class="annonce"><div class="annonce-v" aria-live="off"><div class="annonce-in" id="annIn"></div></div>
  <div class="lang" role="group" aria-label="Langue / اللغة"><button data-l="fr" class="on" lang="fr">Français</button><button data-l="ar" lang="ar">العربية</button></div></div>

<header class="hdr" id="hdr">
  <div class="hdr-in">
    <div class="hdr-l">
      <button class="ic burger" id="burger" aria-label="Menu" aria-controls="mnav"><span></span></button>
      <nav class="nav" aria-label="Navigation principale">
        <a href="#collection" data-f="all"><span class="fr">Collection</span><span class="ar">المجموعة</span></a>
        <a href="#collection" data-f="cer"><span class="fr">Cérémonie</span><span class="ar">الأفراح</span></a>
        <a href="#maison"><span class="fr">La Maison</span><span class="ar">الدار</span></a>
        <a href="#rdv"><span class="fr">Showroom</span><span class="ar">صالة العرض</span></a>
      </nav>
    </div>
    <a href="#top" class="logo" aria-label="ATHAR · أثر"><svg aria-hidden="true"><use href="#mono"/></svg><span class="w">أثر</span><span class="l">ATHAR</span></a>
    <div class="hdr-r">
      <a class="h-track" href="#suivi" data-page="suivi"><span class="fr">Suivre ma commande</span><span class="ar">تتبّع طلبي</span></a>
      <button class="ic" id="searchBtn" aria-label="Rechercher"><svg aria-hidden="true"><use href="#i-search"/></svg></button>
      <button class="ic" id="favBtn" aria-label="Favoris"><svg aria-hidden="true"><use href="#i-heart"/></svg><b class="cnt" id="favN"></b></button>
      <button class="ic" id="cartBtn" aria-label="Panier"><svg aria-hidden="true"><use href="#i-bag"/></svg><b class="cnt" id="cartN"></b></button>
    </div>
  </div>
</header>

<div class="mnav" id="mnav" role="dialog" aria-label="Menu" inert>
  <button class="ic x" id="mclose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button>
  <nav>
    <a href="#collection" data-f="all"><span class="fr">Toute la collection</span><span class="ar">كل المجموعة</span></a>
    <a href="#collection" data-f="ess"><span class="fr">Les Essentiels</span><span class="ar">الأساسيات</span></a>
    <a href="#collection" data-f="sig"><span class="fr">Signature</span><span class="ar">التوقيع</span></a>
    <a href="#collection" data-f="cer"><span class="fr">Cérémonie</span><span class="ar">الأفراح</span></a>
    <a href="#collection" data-f="acc"><span class="fr">Accessoires</span><span class="ar">الإكسسوارات</span></a>
  </nav>
  <div class="mnav-2">
    <a href="#suivi" data-page="suivi"><svg aria-hidden="true"><use href="#i-box"/></svg><span class="fr">Suivre ma commande</span><span class="ar">تتبّع طلبي</span></a>
    <a href="#" id="mFav"><svg aria-hidden="true"><use href="#i-heart"/></svg><span class="fr">Mes favoris</span><span class="ar">مفضّلاتي</span></a>
    <a href="#rdv"><svg aria-hidden="true"><use href="#i-hanger"/></svg><span class="fr">Essayer au showroom</span><span class="ar">القياس في صالة العرض</span></a>
    <a href="#tailles" data-page="tailles"><svg aria-hidden="true"><use href="#i-search"/></svg><span class="fr">Trouver ma taille</span><span class="ar">اعرفي مقاسك</span></a>
    <a class="js-wa" href="#" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg><span class="fr">Nous écrire sur WhatsApp</span><span class="ar">راسلينا على واتساب</span></a>
  </div>
</div>

<main id="top">
<!-- HERO : le mot « أثر » (la trace) se coud à l'ouverture -->
<section class="hero">
  <div class="hero-txt">
    <p class="kick"><span class="fr">Prêt-à-porter · Tunis</span><span class="ar">ملابس جاهزة · تونس</span></p>
    <h1 class="h1"><span class="fr">L’empreinte couture, <i>au quotidien.</i></span><span class="ar">أثر الخياطة الرفيعة، <i>كل يوم.</i></span></h1>
    <p class="lead"><span class="fr">Les finitions d’une maison de haute couture tunisienne, dans des pièces à porter tous les jours.</span><span class="ar">لمسات دار خياطة رفيعة تونسية، في قطع تُلبس كل يوم.</span></p>
    <div class="ctas">
      <a href="#collection" class="btn gold" id="heroCta" data-f="all"><span class="fr">Voir la collection</span><span class="ar">شاهدي المجموعة</span><svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
      <a href="#rdv" class="btn line"><span class="fr">Essayer au showroom</span><span class="ar">القياس في صالة العرض</span></a></div>
  </div>
  <div class="hero-sew" aria-hidden="true">
    <svg id="sew" viewBox="-56 -12 112 122" preserveAspectRatio="xMidYMid meet">
      <defs><linearGradient id="satin" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#D9AE78"/><stop offset=".38" stop-color="#B7814A"/><stop offset=".62" stop-color="#C99660"/><stop offset="1" stop-color="#8E5F33"/></linearGradient></defs>
      <g class="fills"><path d="M29.1 39.97L31.9 81.37C31.97 81.97 32.27 82.32 32.8 82.42C33.33 82.52 33.73 82.33 34 81.87L41.4 70.27L38.6 28.77C38.53 28.17 38.23 27.82 37.7 27.72C37.17 27.62 36.73 27.8 36.4 28.27Z"/><path d="M39.8 6.27L41.9 1.87C42.1 1.33 42.02 0.87 41.65 0.47C41.28 0.07 40.83 0 40.3 0.27C39.03 0.87 38.08 1.42 37.45 1.92C36.82 2.42 36 3.23 35 4.37C34.47 4.97 33.72 5.82 32.75 6.92C31.78 8.02 30.93 9.18 30.2 10.42C29.47 11.65 29.1 12.77 29.1 13.77C29.1 15.3 29.9 16.53 31.5 17.47L31.5 17.47C31.9 17.73 32.32 17.93 32.75 18.07C33.18 18.2 33.57 18.43 33.9 18.77C33.03 19.23 32.07 19.68 31 20.12C29.93 20.55 28.93 21 28 21.47L25.9 22.37C25.3 22.63 25.12 23.1 25.35 23.77C25.58 24.43 26 24.73 26.6 24.67C27.47 24.53 28.3 24.38 29.1 24.22C29.9 24.05 30.73 23.93 31.6 23.87C33.67 23.53 35.58 22.65 37.35 21.22C39.12 19.78 40.33 18.23 41 16.57C41.27 16.03 41.4 15.33 41.4 14.47C41.4 13.53 41.1 12.73 40.5 12.07C39.9 11.4 39.17 10.9 38.3 10.57C37.97 10.43 37.53 10.3 37 10.17C36.47 10.03 36.03 9.87 35.7 9.67C35.83 9.53 35.95 9.43 36.05 9.37C36.15 9.3 36.27 9.23 36.4 9.17C37.13 8.77 37.8 8.37 38.4 7.97C39 7.57 39.47 7 39.8 6.27Z"/><path d="M28.5 35.87L28.5 34.87C27.7 33.33 26.57 31.77 25.1 30.17C23.63 28.57 21.93 27.77 20 27.77C19.47 27.77 18.9 27.88 18.3 28.12C17.7 28.35 17.13 28.63 16.6 28.97C15.4 29.83 14.27 30.82 13.2 31.92C12.13 33.02 11.13 34.17 10.2 35.37C8.53 37.7 6.9 40.15 5.3 42.72C3.7 45.28 2.23 47.87 0.9 50.47L0.8 50.87L0.8 55.07C0.8 55.67 1.07 56.03 1.6 56.17C2.33 56.37 2.87 56.15 3.2 55.52C3.53 54.88 3.83 54.33 4.1 53.87C5.03 52.33 5.98 50.72 6.95 49.02C7.92 47.32 9 45.83 10.2 44.57L10.2 44.67C10.73 44.07 11.35 43.48 12.05 42.92C12.75 42.35 13.53 42.03 14.4 41.97L14.6 41.97C15.4 41.97 16.07 42.48 16.6 43.52C17.13 44.55 17.57 45.43 17.9 46.17C18.03 46.57 18.27 46.95 18.6 47.32C18.93 47.68 19.33 47.87 19.8 47.87C20.2 47.87 20.5 47.78 20.7 47.62C20.9 47.45 21.13 47.23 21.4 46.97C22.73 45.23 24.02 43.45 25.25 41.62C26.48 39.78 27.57 37.87 28.5 35.87Z"/><path d="M-7.7 85.97C-7.03 85.97 -6.48 85.77 -6.05 85.37C-5.62 84.97 -5.27 84.53 -5 84.07C-4.27 83.4 -3.37 82.78 -2.3 82.22C-1.23 81.65 -0.17 81.27 0.9 81.07C2.37 80.8 3.8 80.5 5.2 80.17C6.6 79.83 8.03 79.5 9.5 79.17C13.37 78.17 16.28 76.28 18.25 73.52C20.22 70.75 21.37 67.13 21.7 62.67C21.77 62.13 21.55 61.73 21.05 61.47C20.55 61.2 20.1 61.27 19.7 61.67C18.97 62.33 18 62.87 16.8 63.27C15.6 63.67 14.4 63.97 13.2 64.17C11.93 64.43 10.67 64.68 9.4 64.92C8.13 65.15 6.83 65.37 5.5 65.57C2.7 66.1 0.37 66.97 -1.5 68.17L-1.4 68.17C-3.87 69.63 -5.77 72.03 -7.1 75.37C-7.83 76.5 -8.43 77.63 -8.9 78.77C-9.3 79.3 -9.67 79.85 -10 80.42C-10.33 80.98 -10.5 81.67 -10.5 82.47C-10.5 83.27 -10.23 84.05 -9.7 84.82C-9.17 85.58 -8.5 85.97 -7.7 85.97Z"/><path d="M-2.2 80.37C-1.8 78.17 -2.57 76.9 -4.5 76.57L-4.5 76.57C-5.7 76.3 -6.67 76.7 -7.4 77.77C-8.4 78.9 -9.63 79.67 -11.1 80.07C-15.7 81.27 -20.5 82.27 -25.5 83.07C-28.1 83.47 -30.6 83.98 -33 84.62C-35.4 85.25 -37.73 85.97 -40 86.77C-41.87 87.63 -42.1 88.73 -40.7 90.07C-40.03 90.53 -38.97 91.03 -37.5 91.57C-36.03 92.1 -34.43 92.65 -32.7 93.22C-30.97 93.78 -29.37 94.27 -27.9 94.67C-26.43 95.07 -25.37 95.33 -24.7 95.47C-22.7 95.87 -20.93 96.07 -19.4 96.07C-18.73 96.07 -18.08 96.03 -17.45 95.97C-16.82 95.9 -16.2 95.8 -15.6 95.67C-12.47 94.87 -9.97 92.67 -8.1 89.07C-7.5 87.93 -6.85 86.8 -6.15 85.67C-5.45 84.53 -4.67 83.57 -3.8 82.77C-2.93 82.3 -2.4 81.5 -2.2 80.37Z"/></g>
      <g class="sts"><path d="M29.1 39.97L31.9 81.37C31.97 81.97 32.27 82.32 32.8 82.42C33.33 82.52 33.73 82.33 34 81.87L41.4 70.27L38.6 28.77C38.53 28.17 38.23 27.82 37.7 27.72C37.17 27.62 36.73 27.8 36.4 28.27Z"/><path d="M39.8 6.27L41.9 1.87C42.1 1.33 42.02 0.87 41.65 0.47C41.28 0.07 40.83 0 40.3 0.27C39.03 0.87 38.08 1.42 37.45 1.92C36.82 2.42 36 3.23 35 4.37C34.47 4.97 33.72 5.82 32.75 6.92C31.78 8.02 30.93 9.18 30.2 10.42C29.47 11.65 29.1 12.77 29.1 13.77C29.1 15.3 29.9 16.53 31.5 17.47L31.5 17.47C31.9 17.73 32.32 17.93 32.75 18.07C33.18 18.2 33.57 18.43 33.9 18.77C33.03 19.23 32.07 19.68 31 20.12C29.93 20.55 28.93 21 28 21.47L25.9 22.37C25.3 22.63 25.12 23.1 25.35 23.77C25.58 24.43 26 24.73 26.6 24.67C27.47 24.53 28.3 24.38 29.1 24.22C29.9 24.05 30.73 23.93 31.6 23.87C33.67 23.53 35.58 22.65 37.35 21.22C39.12 19.78 40.33 18.23 41 16.57C41.27 16.03 41.4 15.33 41.4 14.47C41.4 13.53 41.1 12.73 40.5 12.07C39.9 11.4 39.17 10.9 38.3 10.57C37.97 10.43 37.53 10.3 37 10.17C36.47 10.03 36.03 9.87 35.7 9.67C35.83 9.53 35.95 9.43 36.05 9.37C36.15 9.3 36.27 9.23 36.4 9.17C37.13 8.77 37.8 8.37 38.4 7.97C39 7.57 39.47 7 39.8 6.27Z"/><path d="M28.5 35.87L28.5 34.87C27.7 33.33 26.57 31.77 25.1 30.17C23.63 28.57 21.93 27.77 20 27.77C19.47 27.77 18.9 27.88 18.3 28.12C17.7 28.35 17.13 28.63 16.6 28.97C15.4 29.83 14.27 30.82 13.2 31.92C12.13 33.02 11.13 34.17 10.2 35.37C8.53 37.7 6.9 40.15 5.3 42.72C3.7 45.28 2.23 47.87 0.9 50.47L0.8 50.87L0.8 55.07C0.8 55.67 1.07 56.03 1.6 56.17C2.33 56.37 2.87 56.15 3.2 55.52C3.53 54.88 3.83 54.33 4.1 53.87C5.03 52.33 5.98 50.72 6.95 49.02C7.92 47.32 9 45.83 10.2 44.57L10.2 44.67C10.73 44.07 11.35 43.48 12.05 42.92C12.75 42.35 13.53 42.03 14.4 41.97L14.6 41.97C15.4 41.97 16.07 42.48 16.6 43.52C17.13 44.55 17.57 45.43 17.9 46.17C18.03 46.57 18.27 46.95 18.6 47.32C18.93 47.68 19.33 47.87 19.8 47.87C20.2 47.87 20.5 47.78 20.7 47.62C20.9 47.45 21.13 47.23 21.4 46.97C22.73 45.23 24.02 43.45 25.25 41.62C26.48 39.78 27.57 37.87 28.5 35.87Z"/><path d="M-7.7 85.97C-7.03 85.97 -6.48 85.77 -6.05 85.37C-5.62 84.97 -5.27 84.53 -5 84.07C-4.27 83.4 -3.37 82.78 -2.3 82.22C-1.23 81.65 -0.17 81.27 0.9 81.07C2.37 80.8 3.8 80.5 5.2 80.17C6.6 79.83 8.03 79.5 9.5 79.17C13.37 78.17 16.28 76.28 18.25 73.52C20.22 70.75 21.37 67.13 21.7 62.67C21.77 62.13 21.55 61.73 21.05 61.47C20.55 61.2 20.1 61.27 19.7 61.67C18.97 62.33 18 62.87 16.8 63.27C15.6 63.67 14.4 63.97 13.2 64.17C11.93 64.43 10.67 64.68 9.4 64.92C8.13 65.15 6.83 65.37 5.5 65.57C2.7 66.1 0.37 66.97 -1.5 68.17L-1.4 68.17C-3.87 69.63 -5.77 72.03 -7.1 75.37C-7.83 76.5 -8.43 77.63 -8.9 78.77C-9.3 79.3 -9.67 79.85 -10 80.42C-10.33 80.98 -10.5 81.67 -10.5 82.47C-10.5 83.27 -10.23 84.05 -9.7 84.82C-9.17 85.58 -8.5 85.97 -7.7 85.97Z"/><path d="M-2.2 80.37C-1.8 78.17 -2.57 76.9 -4.5 76.57L-4.5 76.57C-5.7 76.3 -6.67 76.7 -7.4 77.77C-8.4 78.9 -9.63 79.67 -11.1 80.07C-15.7 81.27 -20.5 82.27 -25.5 83.07C-28.1 83.47 -30.6 83.98 -33 84.62C-35.4 85.25 -37.73 85.97 -40 86.77C-41.87 87.63 -42.1 88.73 -40.7 90.07C-40.03 90.53 -38.97 91.03 -37.5 91.57C-36.03 92.1 -34.43 92.65 -32.7 93.22C-30.97 93.78 -29.37 94.27 -27.9 94.67C-26.43 95.07 -25.37 95.33 -24.7 95.47C-22.7 95.87 -20.93 96.07 -19.4 96.07C-18.73 96.07 -18.08 96.03 -17.45 95.97C-16.82 95.9 -16.2 95.8 -15.6 95.67C-12.47 94.87 -9.97 92.67 -8.1 89.07C-7.5 87.93 -6.85 86.8 -6.15 85.67C-5.45 84.53 -4.67 83.57 -3.8 82.77C-2.93 82.3 -2.4 81.5 -2.2 80.37Z"/></g>
      <path class="tail" d="M-41 88 C -58 92 -60 70 -48 66 C -36 62 -30 80 -46 92 C -60 102 -20 112 8 104"/>
      <g id="needle"><path d="M0 0 L 15 -5.2" stroke="#F6E7CF" stroke-width="1.1" stroke-linecap="round"/><path d="M12.6 -4.4 L 13.8 -4.8" stroke="#33241B" stroke-width=".45" stroke-linecap="round"/></g>
    </svg>
  </div>
</section>

<!-- réassurance -->
<section class="reas" aria-label="Nos engagements">
  <div><svg aria-hidden="true"><use href="#i-truck"/></svg><p><b><span class="fr">Livraison partout en Tunisie</span><span class="ar">توصيل لكل تونس</span></b><?php if ($free > 0): ?><span class="fr">48 à 72 h · offerte dès <?= e(money0($free)) ?></span><span class="ar">48 إلى 72 ساعة · مجاني ابتداءً من <?= e(money0($free)) ?></span><?php else: ?><span class="fr">En 48 à 72 h</span><span class="ar">خلال 48 إلى 72 ساعة</span><?php endif; ?></p></div>
  <div><svg aria-hidden="true"><use href="#i-cash"/></svg><p><b><span class="fr">Paiement à la livraison</span><span class="ar">الدفع عند الاستلام</span></b><span class="fr">En espèces, à la réception</span><span class="ar">نقداً عند الاستلام</span></p></div>
  <div><svg aria-hidden="true"><use href="#i-swap"/></svg><p><b><span class="fr">Échange sous 7 jours</span><span class="ar">استبدال خلال 7 أيام</span></b><span class="fr">Autre taille ou autre pièce</span><span class="ar">مقاس آخر أو قطعة أخرى</span></p></div>
  <div><svg aria-hidden="true"><use href="#i-hanger"/></svg><p><b><span class="fr">Essayage au Lac 2</span><span class="ar">القياس في البحيرة 2</span></b><span class="fr">Retouches sur place</span><span class="ar">التعديل في المكان</span></p></div>
</section>

<!-- collection -->
<section class="coll" id="collection"><div class="wrap">
  <div class="sec-h"><h2 class="h2" id="collTitle"></h2>
    <div class="sorts" id="sorts"><label><span class="vh"><span class="fr">Taille</span><span class="ar">المقاس</span></span><select id="fSize"></select></label><label><span class="vh"><span class="fr">Trier</span><span class="ar">ترتيب</span></span><select id="sort"><option value="new"></option><option value="asc"></option><option value="desc"></option></select></label></div></div>
  <div class="chips" id="chips" role="group" aria-label="Lignes"></div>
  <div class="grid" id="grid"></div>
</div></section>

<!-- les quatre lignes -->
<section class="lignes wrap" aria-labelledby="ligH">
  <h2 class="h2" id="ligH"><span class="fr">Quatre lignes, <i>un même atelier</i></span><span class="ar">أربعة خطوط، <i>ورشة واحدة</i></span></h2>
  <div class="lig" id="catGrid"></div>
</section>

<!-- la maison -->
<section class="maison" id="maison"><div class="wrap m-in">
  <div class="m-img"><img src="assets/img/closeup-full.jpg" alt="Coffret ATHAR, logo doré à chaud" width="1600" height="1000" loading="lazy"></div>
  <div class="m-txt">
    <h2 class="h2"><span class="fr">La couture, <i>pour tous les jours.</i></span><span class="ar">الخياطة الرفيعة، <i>لكل يوم.</i></span></h2>
    <p><span class="fr"><b class="cal">أثر</b> (Athar) veut dire « la trace ». Celle que laisse la main de la couturière : un galon posé à l’atelier, une broderie au fil d’or, un velours choisi. Une maison de haute couture tunisienne ouvre sa ligne de prêt-à-porter, pensée pour durer.</span>
    <span class="ar"><b class="cal">أثر</b> هو البصمة التي تتركها يد الخيّاطة: سفيفة مركّبة في الورشة، تطريز بخيط الذهب، قطيفة مختارة. دار خياطة رفيعة تونسية تطلق خطّها الجاهز، مصمَّماً ليدوم.</span></p>
    <p class="m-add"><span class="fr">Coupe et finitions à Tunis. Tailles 36 à 44, ajustables au showroom des Berges du Lac 2.</span><span class="ar">التفصيل واللمسات الأخيرة في تونس. مقاسات من 36 إلى 44، قابلة للتعديل في صالة العرض بضفاف البحيرة 2.</span></p>
    <a href="#rdv" class="btn line"><span class="fr">Prendre rendez-vous</span><span class="ar">احجزي موعداً</span></a>
  </div>
</div></section>

<!-- comment commander -->
<section class="steps wrap" aria-labelledby="stH">
  <div class="sec-h"><h2 class="h2" id="stH"><span class="fr">Commander, <i>simplement</i></span><span class="ar">الطلب <i>ببساطة</i></span></h2><a class="btn ghost" href="#suivi" data-page="suivi"><svg aria-hidden="true"><use href="#i-box"/></svg><span class="fr">Suivre ma commande</span><span class="ar">تتبّع طلبي</span></a></div>
  <ol>
    <li><h3><span class="fr">Vous choisissez</span><span class="ar">تختارين</span></h3><p><span class="fr">Votre pièce, votre taille, votre adresse. Pas de compte à créer.</span><span class="ar">القطعة والمقاس والعنوان. دون إنشاء حساب.</span></p></li>
    <li><h3><span class="fr">Nous vous appelons</span><span class="ar">نتصل بك</span></h3><p><span class="fr">Pour confirmer la taille et le moment de la livraison.</span><span class="ar">لتأكيد المقاس وموعد التوصيل.</span></p></li>
    <li><h3><span class="fr">L’atelier prépare</span><span class="ar">الورشة تحضّر</span></h3><p><span class="fr">Votre pièce est vérifiée, pliée et emballée à la main.</span><span class="ar">تُراجع قطعتك وتُطوى وتُغلّف باليد.</span></p></li>
    <li><h3><span class="fr">Vous payez à la réception</span><span class="ar">تدفعين عند الاستلام</span></h3><p><span class="fr">En espèces au livreur, 48 à 72 h après la confirmation.</span><span class="ar">نقداً لعامل التوصيل، بعد 48 إلى 72 ساعة من التأكيد.</span></p></li>
  </ol>
</section>

<!-- coffret -->
<section class="unbox wrap" aria-labelledby="ubH">
  <div class="sec-h"><h2 class="h2" id="ubH"><span class="fr">Livrée <i>comme un cadeau</i></span><span class="ar">تصلك <i>كهدية</i></span></h2>
    <p class="sec-p"><span class="fr">Filmez votre ouverture et identifiez <a class="u js-ig" href="#" target="_blank" rel="noopener">@athar.tunis</a> : nous repartageons vos stories.</span><span class="ar">صوّري لحظة الفتح وأشيري إلى <a class="u js-ig" href="#" target="_blank" rel="noopener" dir="ltr">@athar.tunis</a> وسنعيد نشر قصصك.</span></p></div>
  <div class="ub-grid">
    <figure class="ub big"><img src="assets/img/hero-full.jpg" alt="Sac et coffret ATHAR" width="1600" height="1000" loading="lazy"><figcaption><span class="fr">Le sac et le coffret</span><span class="ar">الحقيبة والعلبة</span></figcaption></figure>
    <figure class="ub"><img src="assets/img/pk-open.jpg" alt="Coffret ouvert" width="1600" height="1000" loading="lazy"><figcaption><span class="fr">Papier de soie signé</span><span class="ar">ورق حريري موقّع</span></figcaption></figure>
    <figure class="ub"><img src="assets/img/pk-pouch.jpg" alt="Pochette et cintre" width="1600" height="1000" loading="lazy"><figcaption><span class="fr">Pochette et cintre gravé</span><span class="ar">كيس وشمّاعة منقوشة</span></figcaption></figure>
    <figure class="ub"><img src="assets/img/pk-flat.jpg" alt="Étiquettes et carte de remerciement" width="1600" height="1000" loading="lazy"><figcaption><span class="fr">Étiquettes et carte شكراً</span><span class="ar">البطاقات وبطاقة شكراً</span></figcaption></figure>
    <figure class="ub"><img src="assets/img/pk-housse.jpg" alt="Housse de vêtement" width="1600" height="1000" loading="lazy"><figcaption><span class="fr">Housse de cérémonie</span><span class="ar">غلاف قطع الأفراح</span></figcaption></figure>
  </div>
</section>

<!-- rendez-vous + liste -->
<section class="duo wrap" id="rdv">
  <form class="card-rdv" id="rdvForm" novalidate>
    <h2 class="h3"><span class="fr">Réserver un essayage</span><span class="ar">احجزي موعد قياس</span></h2>
    <p class="muted"><span class="fr">Showroom des Berges du Lac 2. Conseil de la couturière et retouches sur place ; nous vous rappelons pour confirmer.</span><span class="ar">صالة العرض بضفاف البحيرة 2. نصيحة الخيّاطة والتعديل في المكان، ونتصل بك للتأكيد.</span></p>
    <div class="row2"><label><span class="fr">Prénom</span><span class="ar">الاسم</span><input id="f-name" required autocomplete="given-name"></label>
      <label><span class="fr">Téléphone</span><span class="ar">الهاتف</span><input id="f-phone" class="js-tel" type="tel" inputmode="numeric" placeholder="98 123 456" dir="ltr" required autocomplete="tel"></label></div>
    <label class="full"><span class="fr">Date</span><span class="ar">التاريخ</span><input id="f-date" type="date" required></label>
    <fieldset class="times"><legend><span class="fr">Heure</span><span class="ar">الساعة</span></legend><label><input type="radio" name="f-time" value="10:00" checked><span>10:00</span></label><label><input type="radio" name="f-time" value="11:00"><span>11:00</span></label><label><input type="radio" name="f-time" value="12:00"><span>12:00</span></label><label><input type="radio" name="f-time" value="14:00"><span>14:00</span></label><label><input type="radio" name="f-time" value="15:00"><span>15:00</span></label><label><input type="radio" name="f-time" value="16:00"><span>16:00</span></label><label><input type="radio" name="f-time" value="17:00"><span>17:00</span></label><label><input type="radio" name="f-time" value="18:00"><span>18:00</span></label></fieldset>
    <input id="f-hp" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
    <button class="btn dark full" type="submit"><span class="fr">Demander ce rendez-vous</span><span class="ar">اطلبي هذا الموعد</span></button>
    <div class="msg" id="rdvMsg" role="status"></div>
  </form>
  <form class="card-news" id="newsForm" novalidate>
    <svg class="nm" aria-hidden="true"><use href="#mono"/></svg>
    <h2 class="h3"><span class="fr">Soyez la première informée</span><span class="ar">كوني أول من يعلم</span></h2>
    <p><span class="fr">Nouvelles pièces, ventes privées et invitations au showroom.</span><span class="ar">قطع جديدة، تخفيضات خاصة ودعوات إلى صالة العرض.</span></p>
    <label><span class="fr">E-mail ou numéro WhatsApp</span><span class="ar">البريد أو رقم واتساب</span><input id="n-contact" required autocomplete="email"></label>
    <input id="n-hp" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
    <button class="btn light full" type="submit"><span class="fr">M’inscrire</span><span class="ar">اشتراك</span></button>
    <div class="msg" id="newsMsg" role="status"></div>
  </form>
</section>
</main>

<footer class="ftr"><div class="wrap">
  <div class="f-top">
    <div class="f-brand"><a class="logo light" href="#top" aria-label="ATHAR"><svg aria-hidden="true"><use href="#mono"/></svg><span class="w">أثر</span><span class="l">ATHAR</span></a>
      <p><span class="fr">L’empreinte couture, au quotidien. Prêt-à-porter d’une maison de haute couture tunisienne.</span><span class="ar">أثر الخياطة، كل يوم. ملابس جاهزة من دار خياطة رفيعة تونسية.</span></p>
      <div class="soc"><a class="js-ig" href="#" target="_blank" rel="noopener" aria-label="Instagram"><svg aria-hidden="true"><use href="#i-ig"/></svg></a><a class="js-wa" href="#" target="_blank" rel="noopener" aria-label="WhatsApp"><svg aria-hidden="true"><use href="#i-wa"/></svg></a></div></div>
    <div><h3><span class="fr">Boutique</span><span class="ar">المتجر</span></h3><ul>
      <li><a href="#collection" data-f="new"><span class="fr">Nouveautés</span><span class="ar">الجديد</span></a></li><li><a href="#collection" data-f="ess"><span class="fr">Les Essentiels</span><span class="ar">الأساسيات</span></a></li>
      <li><a href="#collection" data-f="sig"><span class="fr">Signature</span><span class="ar">التوقيع</span></a></li><li><a href="#collection" data-f="cer"><span class="fr">Cérémonie</span><span class="ar">الأفراح</span></a></li><li><a href="#collection" data-f="acc"><span class="fr">Accessoires</span><span class="ar">الإكسسوارات</span></a></li></ul></div>
    <div><h3><span class="fr">Aide</span><span class="ar">مساعدة</span></h3><ul>
      <li><a href="#suivi" data-page="suivi"><span class="fr">Suivre ma commande</span><span class="ar">تتبّع طلبي</span></a></li>
      <li><a href="#" data-page="livraison"><span class="fr">Livraison et paiement</span><span class="ar">التوصيل والدفع</span></a></li>
      <li><a href="#" data-page="retours"><span class="fr">Échanges et retours</span><span class="ar">الاستبدال والإرجاع</span></a></li>
      <li><a href="#tailles" data-page="tailles"><span class="fr">Trouver ma taille</span><span class="ar">اعرفي مقاسك</span></a></li>
      <li><a href="#" data-page="contact"><span class="fr">Contact</span><span class="ar">اتصال</span></a></li></ul></div>
    <div><h3><span class="fr">Showroom</span><span class="ar">صالة العرض</span></h3><ul>
      <li><span class="fr">Les Berges du Lac 2, Tunis</span><span class="ar">ضفاف البحيرة 2، تونس</span></li><li><span class="fr">Sur rendez-vous</span><span class="ar">بموعد مسبق</span></li>
      <li><a href="mailto:contact@athar-tn.com">contact@athar-tn.com</a></li><li><a href="https://www.google.com/maps/search/?api=1&query=Les+Berges+du+Lac+2+Tunis" target="_blank" rel="noopener"><span class="fr">Voir la carte</span><span class="ar">عرض الخريطة</span></a></li></ul></div>
  </div>
  <div class="f-bot"><span>© <?= date('Y') ?> ATHAR · أثر — <span class="fr">Fabriqué en Tunisie</span><span class="ar">صنع في تونس</span></span>
    <span class="pay"><svg aria-hidden="true"><use href="#i-cash"/></svg><span class="fr">Paiement à la livraison</span><span class="ar">الدفع عند الاستلام</span></span></div>
</div></footer>

<!-- calques -->
<div class="ovl" id="ovl"></div>
<aside class="panel prod" id="prod" role="dialog" aria-modal="true" aria-labelledby="pName" inert>
  <button class="ic x" id="pClose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button>
  <div class="p-gal"><div class="p-view" id="pGal"></div><div class="p-th" id="pTh"></div></div>
  <div class="p-inf" id="pInf">
    <div class="p-line" id="pLine"></div><h2 id="pName"></h2><div class="p-name2" id="pName2"></div><div class="p-price" id="pPrice"></div>
    <p id="pDesc"></p>
    <div id="pColBox"><div class="lbl"><span><span class="fr">Couleur</span><span class="ar">اللون</span> : <b id="pColName"></b></span></div><div class="sws" id="pSw"></div></div>
    <div id="pSizeBox"><div class="lbl"><span><span class="fr">Taille</span><span class="ar">المقاس</span><b id="pStock" class="warn"></b></span><a href="#tailles" data-page="tailles" class="u"><span class="fr">Trouver ma taille</span><span class="ar">اعرفي مقاسك</span></a></div><div class="sizes" id="pSizes"></div></div>
    <div class="p-acts"><div class="qty" id="pQty"><button data-d="-1" aria-label="Moins">−</button><span id="pQn">1</span><button data-d="1" aria-label="Plus">+</button></div>
      <button class="btn dark grow" id="pAdd"></button>
      <button class="ic heart" id="pFav" aria-label="Favori"><svg aria-hidden="true"><use href="#i-heart"/></svg></button></div>
    <ul class="p-mini"><li><svg aria-hidden="true"><use href="#i-truck"/></svg><span class="fr">Livraison en 48 à 72 h, partout en Tunisie</span><span class="ar">توصيل خلال 48 إلى 72 ساعة لكل تونس</span></li><li><svg aria-hidden="true"><use href="#i-cash"/></svg><span class="fr">Vous payez en espèces à la réception</span><span class="ar">تدفعين نقداً عند الاستلام</span></li><li><svg aria-hidden="true"><use href="#i-swap"/></svg><span class="fr">Échange possible sous 7 jours</span><span class="ar">يمكن الاستبدال خلال 7 أيام</span></li></ul>
    <div class="acc"><details open id="pMatBox"><summary><span class="fr">Matières et entretien</span><span class="ar">الخامات والعناية</span></summary><div id="pMat"></div></details>
      <details><summary><span class="fr">Essayer au showroom</span><span class="ar">القياس في صالة العرض</span></summary><div><span class="fr">Essayez la pièce aux Berges du Lac 2, sur rendez-vous. </span><span class="ar">جرّبي القطعة في ضفاف البحيرة 2 بموعد. </span><a href="#rdv" class="u" id="pRdv"><span class="fr">Prendre rendez-vous</span><span class="ar">احجزي موعداً</span></a></div></details></div>
    <div class="p-more"><a class="u js-pwa" id="pWa" href="#" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg><span class="fr">Une question sur cette pièce ?</span><span class="ar">سؤال عن هذه القطعة؟</span></a><button class="u" id="pShare"><span class="fr">Partager</span><span class="ar">مشاركة</span></button></div>
    <div class="p-rel" id="pRel"></div>
  </div>
</aside>
<aside class="panel side" id="cart" role="dialog" aria-modal="true" aria-labelledby="cartTitle" inert><div class="s-h"><h2 id="cartTitle"></h2><button class="ic" id="cClose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="s-body" id="cartBody"></div><div class="s-foot" id="cartFoot"></div></aside>
<aside class="panel side" id="fav" role="dialog" aria-modal="true" aria-label="Favoris" inert><div class="s-h"><h2><span class="fr">Mes favoris</span><span class="ar">مفضّلاتي</span></h2><button class="ic" id="fClose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="s-body" id="favBody"></div></aside>
<div class="search" id="search" role="dialog" aria-label="Recherche" inert><div class="wrap"><div class="s-bar"><svg aria-hidden="true"><use href="#i-search"/></svg><input id="q" aria-label="Rechercher une pièce" autocomplete="off"><button class="ic" id="sClose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button></div><div class="grid small" id="sRes"></div></div></div>
<div class="page" id="page" role="dialog" aria-modal="true" aria-label="Aide" inert><div class="page-in"><button class="ic x" id="pgClose" aria-label="Fermer"><svg aria-hidden="true"><use href="#i-x"/></svg></button><div id="pgBody"></div></div></div>
<div class="toast" id="toast" role="status"></div>
<a class="wa js-wa" href="#" target="_blank" rel="noopener" aria-label="WhatsApp"><svg aria-hidden="true"><use href="#i-wa"/></svg></a>

<script>window.ATHAR = <?= json_encode($BOOT, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= $v('assets/js/shop.js') ?>"></script>
</body>
</html>
