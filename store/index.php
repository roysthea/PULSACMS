<?php
$selCat = $_GET['cat'] ?? 'all';
$shopProds = ($selCat !== 'all')
    ? array_values(array_filter($products, fn($p) => $p['category'] === $selCat))
    : $products;
?>
<section class="mp-app-card">
  <div class="mp-card-head">
    <h2 style="margin:0; font-size:18px;">Toko &amp; Katalog Produk</h2>
    <a href="<?= rpage_url('home') ?>" class="mp-pill-action">Checkout di Beranda &rarr;</a>
  </div>
  <div class="adm-tabs">
    <a class="adm-tab <?= $selCat==='all'?'active':'' ?>" href="index.php?rpage=shop&cat=all">Semua</a>
    <?php foreach ($categories as $c): ?>
      <a class="adm-tab <?= $selCat===$c['slug']?'active':'' ?>" href="index.php?rpage=shop&cat=<?= urlencode($c['slug']) ?>"><?= htmlspecialchars($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="mp-prod-grid">
    <?php foreach ($shopProds as $p): ?>
      <div class="mp-prod-card" onclick="location.href='index.php?rpage=home&pick=<?= urlencode($p['code']) ?>'">
        <div style="font-weight:700; font-size:13px;"><?= htmlspecialchars($p['name']) ?></div>
        <div style="font-size:11px; color:#a1a1aa; margin:4px 0;"><?= $p['is_physical'] ? 'Fisik (' . (int)$p['weight_gram'] . 'g) &bull; COD' : 'Digital' ?></div>
        <div style="font-weight:800; color:#fbbf24;">Rp <?= number_format((int)$p['price_idr'], 0, ',', '.') ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
