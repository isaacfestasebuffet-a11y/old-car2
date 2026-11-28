  </main>
</div>
<script src="<?= e(asset('js/oc-ui.js')) ?>" defer></script>
<script src="<?= e(asset('js/notificacoes.js')) ?>" defer></script>
<?php foreach (($adminJs ?? []) as $arq): ?><script src="<?= e(asset('js/' . $arq . '.js')) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
