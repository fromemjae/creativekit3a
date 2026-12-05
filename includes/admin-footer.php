<?php
$extra_js = $extra_js ?? [];
?>
    </div>

    <footer class="admin-footer">
      <span>&copy; <?= date('Y') ?> CreativeKit3A Staff Portal</span>
      <span>Database: <strong>creativekit3a_db</strong></span>
    </footer>
  </div>
</div>

<div class="lm-overlay" id="lm-overlay" onclick="closeAllModals()" aria-hidden="true"></div>
<?php include __DIR__ . '/quote-modal.php'; ?>

<script src="<?= htmlspecialchars(asset('/assets/js/global.js')) ?>"></script>
<script src="<?= htmlspecialchars(asset('/assets/js/quote-modal.js')) ?>"></script>
<script src="<?= htmlspecialchars(asset('/assets/js/admin.js')) ?>"></script>
<?php foreach ($extra_js as $js): ?>
  <script src="<?= htmlspecialchars(asset($js)) ?>"></script>
<?php endforeach; ?>

</body>
</html>
