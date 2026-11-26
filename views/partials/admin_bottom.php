  </main>
</div>
<script src="public/assets/js/oc-ui.js" defer></script>
<script src="public/assets/js/notificacoes.js" defer></script>
<?php foreach (($adminJs ?? []) as $arq): ?><script src="public/assets/js/<?= e($arq) ?>.js" defer></script>
<?php endforeach; ?>
</body>
</html>
