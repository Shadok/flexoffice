<?php // templates/layout_footer.php ?>
    </main>

    <footer class="site-footer">
        <p>
            <a href="<?= Language::docUrl('index') ?>" target="_blank" rel="noopener noreferrer"><?= __('nav.help') ?></a>
             — Flex Office © <?= date('Y') ?> — SNCF</p>
    </footer>

    <?php if (!empty($extraJs)): ?>
        <?php foreach ((array) $extraJs as $js): ?>
            <script src="/assets/js/<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
