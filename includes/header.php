<?php
$pageTitle = $pageTitle ?? 'PAPERIE LIBRARY';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<title><?=e($pageTitle)?> | PAPERIE LIBRARY</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-[#f6f3ed] text-[#293a33] min-h-screen">
<div class="min-h-screen md:flex">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="flex-1 p-5 md:p-10 max-w-[1500px]">
<header class="flex justify-between items-center mb-9">
  <div><p class="text-xs tracking-[.2em] text-[#9a7854] font-semibold">PAPERIE LIBRARY / <?=isStaff()?'PETUGAS':'PEMINJAM'?></p>
  <h1 class="text-3xl font-serif mt-2"><?=e($pageTitle)?></h1></div>
  <div class="hidden sm:block text-right text-sm text-stone-500">
    <time id="live-date" class="block" aria-live="off"><?=date('d M Y')?></time>
    <time id="live-clock" class="block text-lg font-semibold tabular-nums text-[#243d35]" aria-live="off">--:--:--</time>
    <b class="text-[#243d35]"><?=e(currentUser()['nama'] ?? '')?></b>
  </div>
</header>