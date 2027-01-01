<?php
/**
 * Wiki layout: sticky header, left navigation sidebar, wide content column.
 * Included by templates/layout.php for ui.layout = wiki.
 */
require WIKI_ROOT . '/templates/partials/site-header.php';
?>
<div class="max-w-7xl mx-auto px-4 py-6 flex gap-6">
  <aside class="w-64 shrink-0 hidden md:block">
    <div class="bg-white rounded shadow p-3 sticky top-20 max-h-[calc(100vh-6rem)] overflow-auto">
      <div class="text-xs uppercase text-slate-400 mb-2 px-2"><?= e($t('nav.tree')) ?></div>
      <?= \Wiki\Services\TreeService::render($tree, $currentSlug) ?>
    </div>
  </aside>
  <main class="flex-1 min-w-0">
    <?= $content ?>
  </main>
</div>
