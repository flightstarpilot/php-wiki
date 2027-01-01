<?php
/**
 * Shared site header for both interface layouts.
 *
 * Expects the variables prepared by templates/layout.php:
 * $siteName, $logo, $hideLogo, $featureIssues, $featureProposals,
 * $featureTags, $featureSearch, $openIssues, $openProposals, $user,
 * $curLang, $uiLangs and $t.
 */
?>
<header class="site-header bg-white border-b sticky top-0 z-20">
  <div class="site-header-inner max-w-7xl mx-auto px-4 py-3 flex items-center gap-4">
    <a href="<?= e(url('')) ?>" class="flex items-center gap-2 text-lg font-bold shrink-0">
      <?php if (!$hideLogo): ?>
        <?php if ($logo !== ''): ?>
          <?php if (str_starts_with($logo, '<svg') || str_starts_with($logo, '<img')): ?>
            <?= $logo ?>
          <?php else: ?>
            <img src="<?= e($logo) ?>" alt="" class="w-6 h-6">
          <?php endif; ?>
        <?php else: ?>
          <img src="<?= e(url('assets/wiki-logo.svg')) ?>" alt="" class="w-8 h-8">
        <?php endif; ?>
      <?php endif; ?>
      <span><?= e($siteName) ?></span>
    </a>

    <nav class="hidden md:flex items-center gap-1 text-sm">
      <?php if ($featureIssues): ?>
        <a href="<?= e(url('issues')) ?>" class="flex items-center gap-1 px-2 py-1 rounded text-slate-600 hover:bg-slate-100">
          <?= icon('alert', 'w-4 h-4') ?><span><?= e($t('nav.issues')) ?></span>
          <?php if ($openIssues > 0): ?><span class="text-xs bg-slate-200 text-slate-600 px-1.5 rounded"><?= (int)$openIssues ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <?php if ($featureProposals): ?>
        <a href="<?= e(url('proposals')) ?>" class="flex items-center gap-1 px-2 py-1 rounded text-slate-600 hover:bg-slate-100">
          <?= icon('compare', 'w-4 h-4') ?><span><?= e($t('nav.proposals')) ?></span>
          <?php if ($openProposals > 0): ?><span class="text-xs bg-slate-200 text-slate-600 px-1.5 rounded"><?= (int)$openProposals ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <?php if ($featureTags): ?>
        <a href="<?= e(url('tags')) ?>" class="flex items-center gap-1 px-2 py-1 rounded text-slate-600 hover:bg-slate-100">
          <?= icon('file', 'w-4 h-4') ?><span><?= e($t('nav.tags')) ?></span>
        </a>
      <?php endif; ?>
    </nav>

    <div class="ml-auto flex items-center gap-3 text-sm">
      <?php if ($featureSearch): ?>
        <form method="get" action="<?= e(url('search')) ?>" class="hidden sm:flex items-center">
          <input name="q" placeholder="<?= e($t('search.placeholder')) ?>"
                 class="border rounded-l px-2 py-1 text-sm w-40 focus:w-56 transition-all">
          <button class="border border-l-0 rounded-r px-2 py-1 text-slate-500 hover:bg-slate-100">
            <?= icon('search', 'w-4 h-4') ?>
          </button>
        </form>
      <?php endif; ?>

      <?php if (\Wiki\Auth\Auth::isEditor()): ?>
        <a href="<?= e(url('new')) ?>" class="flex items-center gap-1 text-blue-600 hover:underline">
          <?= icon('plus', 'w-4 h-4') ?><span class="hidden sm:inline"><?= e($t('nav.new')) ?></span>
        </a>
      <?php endif; ?>

      <?php /* Language switcher: the pt-1 bridge keeps hover alive across the gap */ ?>
      <div class="relative group">
        <button type="button" class="flex items-center gap-1 text-slate-500 hover:text-slate-900">
          <?= icon('globe', 'w-4 h-4') ?><span><?= e($curLang) ?></span>
        </button>
        <div class="hidden group-hover:block absolute right-0 top-full pt-1 min-w-[140px] z-30">
          <div class="bg-white border rounded shadow-lg py-1">
            <?php foreach ($uiLangs as $lc): ?>
              <a href="<?= e(url('ui/' . $lc)) ?>"
                 class="block px-3 py-1 text-sm hover:bg-slate-100 <?= $lc === $curLang ? 'text-blue-600 font-medium' : 'text-slate-700' ?>">
                <?= e($lc) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <?php if ($user): ?>
        <div class="relative group">
          <button type="button" class="flex items-center gap-1 text-slate-600 hover:text-slate-900">
            <?= icon('user', 'w-4 h-4') ?><span><?= e($user['display_name'] ?: $user['username']) ?></span>
          </button>
          <div class="hidden group-hover:block absolute right-0 top-full pt-1 min-w-[160px] z-30">
            <div class="bg-white border rounded shadow-lg py-1">
              <a href="<?= e(url('profile')) ?>" class="block px-3 py-1 text-sm hover:bg-slate-100">
                <?= e($t('nav.profile')) ?>
              </a>
              <?php if (\Wiki\Auth\Auth::isAdmin()): ?>
                <a href="<?= e(url('admin')) ?>" class="block px-3 py-1 text-sm hover:bg-slate-100">
                  <?= e($t('nav.admin')) ?>
                </a>
              <?php endif; ?>
              <a href="<?= e(url('logout')) ?>" class="block px-3 py-1 text-sm hover:bg-slate-100 text-red-600">
                <?= e($t('nav.logout')) ?>
              </a>
            </div>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= e(url('login')) ?>" class="text-slate-500 hover:text-slate-900"><?= e($t('nav.login')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</header>
