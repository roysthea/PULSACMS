<div id="helpModal" class="rd-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeModal('helpModal')">
  <div class="rd-modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <strong>Cara Order di <?= htmlspecialchars($siteTitle) ?></strong>
      <button type="button" class="rd-topbar-btn" onclick="closeModal('helpModal')" aria-label="Tutup">&times;</button>
    </div>
    <ol style="padding-left:18px; margin:0; font-size:13px; line-height:1.6;">
      <li>Masukkan nomor HP, ID tujuan, atau nama &amp; alamat penerima.</li>
      <li>Pilih kategori dan produk (Digital atau Fisik).</li>
      <li>Pilih metode bayar: <strong>QRIS (Barcode)</strong>, <strong>DANA</strong>, <strong>OVO</strong>, <strong>GoPay</strong>, <strong>ShopeePay</strong>, <strong>LinkAja</strong>, <strong>PayPal (USD)</strong>, atau <strong>COD</strong> (produk fisik).</li>
      <li>Klik <strong>CHECKOUT SEKARANG</strong> untuk mendapatkan kode transaksi &amp; instruksi bayar / QRIS.</li>
    </ol>
  </div>
</div>

<div id="payModal" class="rd-modal-backdrop" style="display:none;" onclick="if(event.target===this) closeModal('payModal')">
  <div class="rd-modal-box" id="payModalBody" style="text-align:center;"></div>
</div>

<footer style="text-align:center; padding:18px 12px 90px; font-size:12px; color:#71717a;">
  &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($siteTitle); ?> &bull;
  <a href="<?= rpage_url('home') ?>">Beranda</a> &bull;
  <a href="<?= rpage_url('shop') ?>">Shop</a> &bull;
  <a href="<?= rpage_url('blog') ?>">Blog</a> &bull;
  <a href="<?= rpage_url('admin') ?>">Admin</a>
</footer>
