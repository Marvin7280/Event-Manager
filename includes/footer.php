<?php
/**
 * footer.php - closes the page and loads any scripts the page asked for.
 * A page lists them first, for example: $pageScripts = ['js/validation.js'];
 */
?>
</main>
<footer class="site-footer">
    &copy; <?= date('Y') ?> Event Manager
</footer>
<?php foreach (($pageScripts ?? []) as $script): ?>
<script src="<?= htmlspecialchars($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>