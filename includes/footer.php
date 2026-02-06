            </div> <!-- End content container -->
            
            <!-- Dock Navigation (Fixed Bottom) -->
            <div class="dock-container">
                <div class="dock glass">
                    <a href="index.php" class="dock-item" title="Dashboard">
                        <i class="bi bi-speedometer2"></i>
                        <span class="dock-tooltip">Dashboard</span>
                    </a>
                    
                    <a href="urunler.php" class="dock-item" title="Ürünler">
                        <i class="bi bi-box"></i>
                        <span class="dock-tooltip">Ürünler</span>
                    </a>
                    
                    <a href="musteriler.php" class="dock-item" title="Müşteriler">
                        <i class="bi bi-people"></i>
                        <span class="dock-tooltip">Müşteriler</span>
                    </a>
                    
                    <a href="pos.php" class="dock-item" title="POS Satış">
                        <i class="bi bi-upc-scan"></i>
                        <span class="dock-tooltip">POS</span>
                    </a>
                    
                    <a href="islemler.php" class="dock-item" title="İşlemler">
                        <i class="bi bi-arrow-left-right"></i>
                        <span class="dock-tooltip">İşlemler</span>
                    </a>
                    
                    <?php if (function_exists('isAdmin') && isAdmin()): ?>
                    <a href="raporlar.php" class="dock-item" title="Raporlar">
                        <i class="bi bi-graph-up"></i>
                        <span class="dock-tooltip">Raporlar</span>
                    </a>

                    <a href="firmalar.php" class="dock-item" title="Firmalar">
                        <i class="bi bi-building"></i>
                        <span class="dock-tooltip">Firmalar</span>
                    </a>
                    
                    <a href="kategoriler.php" class="dock-item" title="Kategoriler">
                        <i class="bi bi-tags"></i>
                        <span class="dock-tooltip">Kategoriler</span>
                    </a>

                    <a href="ayarlar.php" class="dock-item" title="Ayarlar">
                        <i class="bi bi-gear"></i>
                        <span class="dock-tooltip">Ayarlar</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer (Optional, make it small and hidden behind dock or at very bottom) -->
            <footer class="text-center py-3 text-muted small" style="margin-bottom: 80px;">
                <span>© <?= date('Y') ?> <?= APP_NAME ?> v<?= defined('APP_VERSION') ? APP_VERSION : '1.0' ?></span>
            </footer>

        </div> <!-- End Main -->
    </div> <!-- End App -->

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    <!-- Umbrel UI JS -->
    <script src="assets/js/umbrel-ui.js"></script>
</body>
</html>
