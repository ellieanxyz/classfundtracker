    </main><!-- /.page-content -->
</div><!-- /.main-wrapper -->

<!-- Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/app.js"></script>
<?php if (!empty($extraJS)) foreach ($extraJS as $js): ?>
    <script src="<?= SITE_URL ?>/assets/js/<?= $js ?>"></script>
<?php endforeach; ?>

</body>
</html>
<?php
// includes/footer.php
