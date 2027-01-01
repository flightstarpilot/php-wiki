<?php
/**
 * Documentation layout: flat header, persistent navigation column,
 * narrow readable content column and an optional in-page table of contents.
 * Included by templates/layout.php for ui.layout = docs.
 *
 * Expects $toc from templates/layout.php: a list of
 * ['level' => 2|3, 'id' => string, 'text' => string].
 */
require WIKI_ROOT . '/templates/partials/site-header.php';
?>
<div class="docs-wrap max-w-[100rem] mx-auto px-4 lg:px-8 flex gap-8 lg:gap-12">
  <aside class="docs-sidebar w-64 shrink-0 hidden lg:block">
    <div class="sticky top-16 py-8 pr-2 max-h-[calc(100vh-4rem)] overflow-auto">
      <div class="text-xs uppercase tracking-wide text-slate-400 mb-2 px-2"><?= e($t('nav.tree')) ?></div>
      <?= \Wiki\Services\TreeService::render($tree, $currentSlug) ?>
    </div>
  </aside>

  <main class="docs-main flex-1 min-w-0 max-w-3xl py-8">
    <details class="lg:hidden mb-6 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
      <summary class="cursor-pointer text-sm font-medium text-slate-700"><?= e($t('nav.tree')) ?></summary>
      <div class="mt-3"><?= \Wiki\Services\TreeService::render($tree, $currentSlug) ?></div>
    </details>

    <?= $content ?>
  </main>

  <?php if ($toc): ?>
    <aside class="docs-toc w-56 shrink-0 hidden xl:block">
      <div class="sticky top-16 py-8">
        <div class="text-xs uppercase tracking-wide text-slate-400 mb-2 px-2"><?= e($t('page.toc')) ?></div>
        <nav class="text-sm border-l border-slate-200">
          <?php foreach ($toc as $item): ?>
            <a href="#<?= e($item['id']) ?>"
               class="block py-1 leading-snug text-slate-500 hover:text-slate-900 <?= $item['level'] > 2 ? 'pl-6' : 'pl-3 font-medium' ?>">
              <?= e($item['text']) ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    </aside>
  <?php endif; ?>
</div>
