<?php
/**
 * Shared page shell.
 *
 * Prepares everything both interface layouts need, then delegates the actual
 * markup to templates/layouts/{wiki,docs}.php based on the ui.layout setting:
 *
 *   wiki  - compact sidebar layout (default)
 *   docs  - documentation layout with a wide navigation column and an
 *           in-page table of contents
 *
 * Callers may set $docsToc = true to enable the table of contents; it is only
 * rendered by the docs layout.
 */
$siteName    = \Wiki\Models\Settings::get('site.name');
$user        = \Wiki\Auth\Auth::user();
$tree        = \Wiki\Services\TreeService::build();
$currentSlug = $currentSlug ?? '';
$pageTitle   = $pageTitle ?? $siteName;
$t           = fn(string $k, array $p = []) => \Wiki\Services\I18nService::t($k, $p);
$curLang     = \Wiki\Services\I18nService::current();
$uiLangs     = \Wiki\Services\I18nService::supported();

$featureIssues    = \Wiki\Models\Settings::getBool('feature.issues');
$featureProposals = \Wiki\Models\Settings::getBool('feature.proposals');
$featureSearch    = \Wiki\Models\Settings::getBool('feature.search');
$featureTags      = \Wiki\Models\Settings::getBool('feature.tags');
$openIssues       = $featureIssues    ? \Wiki\Models\Issue::countOpen()    : 0;
$openProposals    = $featureProposals ? \Wiki\Models\Proposal::countOpen() : 0;

$favicon    = (string)\Wiki\Models\Settings::get('site.favicon', '');
$logo       = (string)\Wiki\Models\Settings::get('site.logo', '');
$hideLogo   = \Wiki\Models\Settings::getBool('site.hide_logo');
$customCss  = (string)\Wiki\Models\Settings::get('ui.custom_css', '');
$customJs   = (string)\Wiki\Models\Settings::get('ui.custom_js', '');
$footerHtml = (string)\Wiki\Models\Settings::get('site.footer', '');

$uiLayout = (string)\Wiki\Models\Settings::get('ui.layout', 'wiki');
if (!in_array($uiLayout, ['wiki', 'docs'], true)) $uiLayout = 'wiki';

$toc = [];
if ($uiLayout === 'docs' && !empty($docsToc)) {
    ['html' => $content, 'items' => $toc] = \Wiki\Services\TocService::scan((string)$content);
}
?>
<!doctype html>
<html lang="<?= e($curLang) ?>"<?= \Wiki\Services\ThemeService::htmlAttributes() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e($siteName) ?></title>
<?php if (\Wiki\Models\Settings::get('seo.robots') !== 'index,follow'): ?>
  <meta name="robots" content="<?= e((string)\Wiki\Models\Settings::get('seo.robots')) ?>">
<?php endif; ?>
<?php if ($favicon !== ''): ?>
  <link rel="icon" href="<?= e($favicon) ?>">
<?php endif; ?>
<script src="<?= e(url('assets/tailwind.min.js')) ?>"></script>
<?= \Wiki\Services\ThemeService::head() ?>
<?= \Wiki\Services\ThemeService::assets() ?>
<link rel="stylesheet" href="<?= e(url('vendor/toastui/toastui-editor.min.css')) ?>">
<style>
  .markdown-body h1{font-size:1.6rem;font-weight:700;margin:1.4rem 0 .8rem;}
  .markdown-body h2{font-size:1.3rem;font-weight:700;margin:1.2rem 0 .6rem;}
  .markdown-body h3{font-size:1.1rem;font-weight:700;margin:1rem 0 .5rem;}
  .markdown-body p{margin:.6rem 0;line-height:1.75;}
  .markdown-body ul{list-style:disc;padding-left:1.4rem;margin:.6rem 0;}
  .markdown-body ol{list-style:decimal;padding-left:1.4rem;margin:.6rem 0;}
  .markdown-body code{background:var(--wiki-code-bg,#f1f5f9);color:var(--wiki-code-fg,#0f172a);padding:1px 5px;border-radius:4px;font-size:.9em;}
  .markdown-body pre{background:var(--wiki-pre-bg,#0f172a);color:var(--wiki-pre-fg,#e2e8f0);padding:14px;border-radius:8px;overflow:auto;margin:.8rem 0;}
  .markdown-body pre code{background:none;color:inherit;padding:0;}
  .markdown-body blockquote{border-left:3px solid var(--wiki-border-strong,#cbd5e1);padding-left:1rem;color:var(--wiki-muted,#64748b);margin:.8rem 0;}
  .markdown-body a{color:var(--wiki-accent-text,#2563eb);text-decoration:underline;}
  .markdown-body table{border-collapse:collapse;margin:.8rem 0;}
  .markdown-body th,.markdown-body td{border:1px solid var(--wiki-border,#e2e8f0);padding:6px 10px;}
  .markdown-body img{max-width:100%;border-radius:6px;}
  .markdown-body mark{background:var(--wiki-mark,#fef08a);padding:0 2px;border-radius:2px;}
  <?php if ($uiLayout === 'docs'): ?>
  /* Documentation layout: flat surfaces, a wider navigation rail and
     headings that scroll clear of the sticky header. */
  html{scroll-behavior:smooth;}
  .layout-docs .site-header-inner{max-width:100rem;}
  .layout-docs .markdown-body{font-size:1rem;line-height:1.8;}
  .layout-docs .markdown-body h1{font-size:2rem;letter-spacing:-.02em;margin:0 0 1rem;}
  .layout-docs .markdown-body h2{font-size:1.45rem;border-bottom:1px solid var(--wiki-border,#e2e8f0);padding-bottom:.35rem;margin:2rem 0 .75rem;scroll-margin-top:5rem;}
  .layout-docs .markdown-body h3{font-size:1.15rem;margin:1.5rem 0 .5rem;scroll-margin-top:5rem;}
  .layout-docs .markdown-body p{line-height:1.8;margin:.75rem 0;}
  .layout-docs .markdown-body a{text-decoration:none;border-bottom:1px solid var(--wiki-accent-border,#93c5fd);}
  .layout-docs .markdown-body a:hover{border-bottom-color:var(--wiki-accent-text,#2563eb);}
  .layout-docs .docs-main .bg-white{background-color:transparent!important;}
  .layout-docs .docs-main .shadow{box-shadow:none;}
  .layout-docs .docs-main > article > header{padding:0 0 1rem;}
  .layout-docs .docs-main > article > header h1{font-size:2rem;letter-spacing:-.02em;}
  .layout-docs .docs-sidebar a{text-decoration:none;}
  <?php endif; ?>
</style>
<?php if ($customCss !== ''): ?>
<style><?= $customCss ?></style>
<?php endif; ?>
</head>
<body class="<?= $uiLayout === 'docs' ? 'layout-docs bg-white' : 'layout-wiki bg-slate-50' ?> min-h-screen">
<?php require WIKI_ROOT . '/templates/layouts/' . $uiLayout . '.php'; ?>

<?php if ($footerHtml !== ''): ?>
<footer class="mt-8 py-4 text-center text-xs text-slate-400<?= $uiLayout === 'docs' ? ' border-t border-slate-200' : '' ?>">
  <?= $footerHtml ?>
</footer>
<?php endif; ?>

<?php if ($customJs !== ''): ?>
<script><?= $customJs ?></script>
<?php endif; ?>
</body>
</html>
