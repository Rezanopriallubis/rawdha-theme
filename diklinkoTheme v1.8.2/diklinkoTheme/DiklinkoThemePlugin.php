<?php

/**
 * @file DiklinkoThemePlugin.php
 * @version 1.6.0
 *
 * Distributed under the GNU GPL v3.
 *
 * @class DiklinkoThemePlugin
 * @brief Child theme of the OJS Default Theme: 3-column article page,
 *        menu parents without links, on-page SEO and performance helpers.
 */

namespace APP\plugins\themes\diklinkoTheme;

use APP\core\Application;
use APP\facades\Repo;
use PKP\db\DAORegistry;
use PKP\facades\Locale;
use PKP\plugins\Hook;
use PKP\plugins\ThemePlugin;
use PKP\security\Role;
use PKP\template\PKPTemplateManager;

class DiklinkoThemePlugin extends ThemePlugin
{
    public const DK_VERSION = '1.6.0';

    /** @var array errors caught while preparing the page (shown as an HTML comment) */
    private $dkErr = [];

    /** @var array diagnostic notes (counts) shown in the HTML comment */
    private $dkNotes = [];

    /** @var string|null publisher bar HTML, injected by the output filter */
    private $dkBar = null;

    /** @var bool true on site-level (publisher) pages */
    private $dkSite = false;

    /** @var bool true when the compact journal bar replaces the default OJS journal header */
    private $dkJbar = false;

    /** @var string|null journal hero / footer HTML, injected by the output filter */
    private $dkHero = null;
    private $dkFooter = null;

    /** @var array publisher (site) menu flattened to label/url pairs, reused by the footers */
    private $dkPubLinks = [];

    /** @var int counts <img> tags seen by the output filter */
    private $dkImgCount = 0;

    /** @var array cache of image sizes */
    private static $dkSizes = [];

    public function init()
    {
        $this->setParent('defaultthemeplugin');
        $this->modifyStyle('stylesheet', ['addLess' => ['styles/diklinko.less']]);

        $this->addOption('dkEditors', 'FieldOptions', [
            'type' => 'radio',
            'label' => __('plugins.themes.diklinko.option.editors'),
            'description' => __('plugins.themes.diklinko.option.editors.description'),
            'options' => [
                ['value' => 'sectionAndJournal', 'label' => __('plugins.themes.diklinko.option.editors.both')],
                ['value' => 'sectionOnly', 'label' => __('plugins.themes.diklinko.option.editors.section')],
                ['value' => 'hide', 'label' => __('plugins.themes.diklinko.option.editors.hide')],
            ],
            'default' => 'sectionAndJournal',
        ]);

        $this->addOption('dkRemoveFontAwesome', 'FieldOptions', [
            'type' => 'radio',
            'label' => __('plugins.themes.diklinko.option.fa'),
            'description' => __('plugins.themes.diklinko.option.fa.description'),
            'options' => [
                ['value' => 'false', 'label' => __('plugins.themes.diklinko.option.fa.keep')],
                ['value' => 'true', 'label' => __('plugins.themes.diklinko.option.fa.remove')],
            ],
            'default' => 'false',
        ]);
        
        $this->addOption('dkRemoveParentFont', 'FieldOptions', [
            'type' => 'radio',
            'label' => __('plugins.themes.diklinko.option.pfont'),
            'description' => __('plugins.themes.diklinko.option.pfont.description'),
            'options' => [
                ['value' => 'false', 'label' => __('plugins.themes.diklinko.option.pfont.keep')],
                ['value' => 'true', 'label' => __('plugins.themes.diklinko.option.pfont.remove')],
            ],
            'default' => 'false',
        ]);

        $this->addOption('dkHeader', 'FieldOptions', [
            'type' => 'radio',
            'label' => __('plugins.themes.diklinko.option.header'),
            'description' => __('plugins.themes.diklinko.option.header.description'),
            'options' => [
                ['value' => 'compact', 'label' => __('plugins.themes.diklinko.option.header.compact')],
                ['value' => 'classic', 'label' => __('plugins.themes.diklinko.option.header.classic')],
            ],
            'default' => 'compact',
        ]);

        // Footer (site and journal each have their own)
        $this->addOption('dkFooterAbout', 'FieldTextarea', [
            'label' => __('plugins.themes.diklinko.option.fAbout'),
            'description' => __('plugins.themes.diklinko.option.fAbout.description'),
            'default' => '',
        ]);
        $this->addOption('dkFooterColumns', 'FieldTextarea', [
            'label' => __('plugins.themes.diklinko.option.fColumns'),
            'description' => __('plugins.themes.diklinko.option.fColumns.description'),
            'default' => '',
        ]);
        $this->addOption('dkFooterSocial', 'FieldTextarea', [
            'label' => __('plugins.themes.diklinko.option.fSocial'),
            'description' => __('plugins.themes.diklinko.option.fSocial.description'),
            'default' => '',
        ]);
        $this->addOption('dkFooterLinks', 'FieldTextarea', [
            'label' => __('plugins.themes.diklinko.option.fLinks'),
            'description' => __('plugins.themes.diklinko.option.fLinks.description'),
            'default' => '',
        ]);
        $this->addOption('dkFooterCopyright', 'FieldText', [
            'label' => __('plugins.themes.diklinko.option.fCopyright'),
            'description' => __('plugins.themes.diklinko.option.fCopyright.description'),
            'default' => '',
        ]);

        $optCtx = Application::get()->getRequest()->getContext();
        if (!$optCtx) {
            // Publisher (site) home page
            $this->addOption('dkHomeHighCount', 'FieldText', [
                'label' => __('plugins.themes.diklinko.option.highCount'),
                'description' => __('plugins.themes.diklinko.option.highCount.description'),
                'default' => '6',
            ]);
            $this->addOption('dkHomeListCount', 'FieldText', [
                'label' => __('plugins.themes.diklinko.option.listCount'),
                'description' => __('plugins.themes.diklinko.option.listCount.description'),
                'default' => '3',
            ]);
        } else {
            // Journal: accreditation / indexing badges and hero statistics
            $badgeOptions = [['value' => 'national', 'label' => __('plugins.themes.diklinko.badge.national')], ['value' => 'nonissn', 'label' => __('plugins.themes.diklinko.badge.nonissn')]];
            for ($i = 1; $i <= 6; $i++) {
                $badgeOptions[] = ['value' => 'sinta' . $i, 'label' => 'SINTA ' . $i];
            }
            $badgeOptions[] = ['value' => 'doaj', 'label' => 'DOAJ'];
            $badgeOptions[] = ['value' => 'scopus', 'label' => 'Scopus'];
            $badgeOptions[] = ['value' => 'crossref', 'label' => 'Crossref'];
            $badgeOptions[] = ['value' => 'gscholar', 'label' => 'Google Scholar'];
            $badgeOptions[] = ['value' => 'garuda', 'label' => 'Garuda'];
            $this->addOption('dkIndexing', 'FieldOptions', [
                'type' => 'checkbox',
                'label' => __('plugins.themes.diklinko.option.indexing'),
                'description' => __('plugins.themes.diklinko.option.indexing.description'),
                'options' => $badgeOptions,
                'default' => [],
            ]);
            foreach ([['dkStatImpact', 'Impact'], ['dkStatCitescore', 'Citescore'], ['dkStatDecision', 'Decision'], ['dkStatPublication', 'Publication']] as [$opt, $k]) {
                $this->addOption($opt, 'FieldText', [
                    'label' => __('plugins.themes.diklinko.option.stat' . $k),
                    'description' => __('plugins.themes.diklinko.option.stat.description'),
                    'default' => '',
                ]);
            }
            $this->addOption('dkEicGroup', 'FieldText', [
                'label' => __('plugins.themes.diklinko.option.eicGroup'),
                'description' => __('plugins.themes.diklinko.option.eicGroup.description'),
                'default' => 'EIC',
            ]);
            $this->addOption('dkPartnersHtml', 'FieldTextarea', [
                'label' => __('plugins.themes.diklinko.option.partnersHtml'),
                'description' => __('plugins.themes.diklinko.option.partnersHtml.description'),
                'default' => '',
            ]);
        }

                $this->addOption('dkGaId', 'FieldText', [
            'label' => __('plugins.themes.diklinko.option.ga'),
            'description' => __('plugins.themes.diklinko.option.ga.description'),
            'default' => '',
        ]);

        if ($this->getOption('dkRemoveFontAwesome') === 'true' && method_exists($this, 'removeStyle')) {
            $this->removeStyle('fontAwesome');
        }

        // Parent theme font (Noto Sans): the theme ships its own Inter font
        if ($this->getOption('dkRemoveParentFont') === 'true' && method_exists($this, 'removeStyle')) {
            foreach (['font', 'fontNotoSans', 'fontNotoSerif'] as $dkStyle) {
                $this->dkTry(fn () => $this->removeStyle($dkStyle));
            }
        }

        $this->addScript('dkTheme', 'js/theme.js', ['contexts' => 'frontend']);

        Hook::add('TemplateManager::display', [$this, 'dkDisplay']);
        // Called from article.tpl ({call_hook name="Diklinko::ArticleData"}) at render time,
        // when all article variables are guaranteed to exist.
        Hook::add('Diklinko::ArticleData', [$this, 'dkHookArticle']);
        Hook::add('Diklinko::IssueData', [$this, 'dkHookIssue']);
        Hook::add('Diklinko::ArchiveData', [$this, 'dkHookArchive']);
        Hook::add('Diklinko::HomeData', [$this, 'dkHookHome']);
    }

    public function getDisplayName()
    {
        return __('plugins.themes.diklinko.name');
    }

    public function getDescription()
    {
        return __('plugins.themes.diklinko.description');
    }

    /* ------------------------------------------------------------------
     * Hooks
     * ---------------------------------------------------------------- */

    /** Runs before every frontend page: fonts, GA, image filter, SEO of non-article pages. */
    public function dkDisplay($hookName, $args)
    {
        $tm = $args[0];
        $template = $args[1];
        if (!is_string($template) || strpos($template, 'frontend/') !== 0) {
            return false;
        }
        $this->dkErr = [];
        $this->dkNotes = [];
        $request = Application::get()->getRequest();
        $context = $request->getContext();

        $this->dkSite = !$context;
        $this->dkBar = null;
        $pub = $this->dkGuard('publisher', fn () => $this->dkPublisher($request));
        if ($pub) {
            $tm->assign('dkPublisher', $pub);
            $compact = $context && $this->getOption('dkHeader') !== 'classic';
            $this->dkBar = $this->dkGuard('pubbar', fn () => $this->dkBuildBar($tm, $request, $pub, $context, $template, (bool) $compact));
            $this->dkJbar = (bool) ($this->dkBar && $compact);
        }
        if ($template === 'frontend/pages/indexSite.tpl') {
            $this->dkGuard('site', fn () => $this->dkSiteData($tm, $request));
        }
        if ($pub) {
            $this->dkFooter = $this->dkGuard('footer', fn () => $this->dkBuildFooter($tm, $request, $context, $pub));
        }
        $this->dkHero = null;
        if ($pub && $context && $template === 'frontend/pages/indexJournal.tpl') {
            $this->dkHero = $this->dkGuard('hero', fn () => $this->dkBuildHero($tm, $request, $context, $pub));
        }
        $this->dkGuard('assets', fn () => $this->dkAssets($tm, $request));
        if ($context && in_array($template, ['frontend/pages/userLogin.tpl', 'frontend/pages/userRegister.tpl'], true)) {
            $tm->assign('dkAuthJ', $this->dkGuard('authj', fn () => $this->dkJournalData($request, $context, $template)));
        }
        if ($template !== 'frontend/pages/article.tpl') {
            $this->dkGuard('seo', fn () => $this->dkSeo($tm, $tm, $template, $request, $context));
        }
        $this->dkDebug($tm, $request);
        return false;
    }

    /** Runs from article.tpl at render time. */
    public function dkHookArticle($hookName, $args)
    {
        $v = $args[1]; // the template object: has getTemplateVars() / assign()
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $tm = PKPTemplateManager::getManager($request);

        $this->dkGuard('article', fn () => $this->dkArticleData($v, $request, $context));
        $this->dkGuard('seo', fn () => $this->dkSeo($v, $tm, 'frontend/pages/article.tpl', $request, $context));
        $this->dkDebug($tm, $request);
        return false;
    }

    private function dkGuard(string $label, callable $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            $this->dkErr[] = $label . ': ' . str_replace('--', '- -', $e->getMessage()) . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
            error_log('[diklinkoTheme ' . self::DK_VERSION . '] ' . $label . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }
        return null;
    }

    private function dkDebug($tm, $request)
    {
        if (!$this->dkErr) {
            return;
        }
        $note = '<!-- diklinkoTheme ' . self::DK_VERSION . ' | errors: ' . implode(' ; ', $this->dkErr) . ' -->';
        $tm->addHeader('dkDebug', $note, ['contexts' => 'frontend']);
    }

        private function dkAssets($tm, $request)
    {
        $path = $this->getPluginPath();
        $baseAssets = $request->getBaseUrl() . '/' . $path;
        $v = self::DK_VERSION;

        // Local font (inline @font-face + preload)
        $fontUrl = $baseAssets . '/fonts/inter-latin-wght-normal.woff2?v=' . $v;
        $css = '@font-face{font-family:"Inter Variable";font-style:normal;font-display:swap;font-weight:100 900;src:url("' . $fontUrl . '") format("woff2")}'
            . '@font-face{font-family:"Inter Fallback";src:local("Arial");size-adjust:107.4%;ascent-override:90.5%;descent-override:22.6%;line-gap-override:0%}';
        $tm->addStyleSheet('dkFonts', $css, ['inline' => true, 'contexts' => 'frontend', 'priority' => PKPTemplateManager::STYLE_SEQUENCE_CORE]);
        $colour = $this->dkTry(fn () => $this->getOption('baseColour'));
        $tm->addStyleSheet('dkColors', $this->dkColorCss(is_string($colour) ? $colour : null), ['inline' => true, 'contexts' => 'frontend', 'priority' => PKPTemplateManager::STYLE_SEQUENCE_CORE]);
        $this->dkNotes[] = 'colour=' . (is_string($colour) && $colour !== '' ? $colour : 'default');

        // With the parent font removed, make sure every element falls back to the theme font (icons and code excluded)
        if ($this->getOption('dkRemoveParentFont') === 'true') {
            $tm->addStyleSheet('dkFontInherit', 'body *:not(code):not(pre):not(kbd):not(samp):not(.fa){font-family:inherit!important}', ['inline' => true, 'contexts' => 'frontend', 'priority' => PKPTemplateManager::STYLE_SEQUENCE_CORE]);
            $this->dkNotes[] = 'parentFont=removed';
        }

        $tm->addHeader('dkFontPreload', '<link rel="preload" href="' . $this->e($fontUrl) . '" as="font" type="font/woff2" crossorigin>', ['contexts' => 'frontend']);

        // Google Analytics 4, loaded after first interaction (or 4 s after window load)
        $gaId = trim((string) $this->getOption('dkGaId'));
        if (preg_match('/^G-[A-Z0-9]{4,}$/', $gaId)) {
            $ga = '(function(){var id="' . $gaId . '",s=0;function go(){if(s)return;s=1;var e=document.createElement("script");e.async=1;e.src="https://www.googletagmanager.com/gtag/js?id="+id;document.head.appendChild(e);window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag("js",new Date());gtag("config",id,{anonymize_ip:true})}'
                . '["pointerdown","keydown","scroll","touchstart"].forEach(function(t){addEventListener(t,go,{once:true,passive:true})});'
                . 'addEventListener("load",function(){setTimeout(go,4000)})})();';
            $tm->addJavaScript('dkGa', $ga, ['inline' => true, 'contexts' => 'frontend']);
        }

        // Image attributes (alt/title/width/height/lazy)
        $this->dkImgCount = 0;
        $tm->registerFilter('output', [$this, 'dkImages']);
    }

    /* ------------------------------------------------------------------
     * Article page data
     * ---------------------------------------------------------------- */

    private function dkArticleData($v, $request, $context)
    {
        $article = $v->getTemplateVars('article');
        $publication = $v->getTemplateVars('publication');
        if (!$article || !$publication || !$context) {
            $this->dkErr[] = 'article: missing article/publication variables';
            return;
        }
        $primaryAll = $v->getTemplateVars('primaryGalleys') ?: [];
        $suppAll = $v->getTemplateVars('supplementaryGalleys') ?: [];
        [$primary] = $this->dkSplitGalleys($primaryAll);
        [$supp] = $this->dkSplitGalleys($suppAll);
        $v->assign(['dkGalleysPrimary' => $primary, 'dkGalleysSupp' => $supp]);
        $issue = $v->getTemplateVars('issue');

        // Authors + sequential affiliation numbers
        $res = $this->dkGuard('authors', fn () => $this->dkAuthors($publication, $request));
        [$authors, $affs, $hasCorr] = $res ?: [[], [], false];
        $v->assign(['dkAuthors' => $authors, 'dkAffs' => $affs, 'dkHasCorr' => $hasCorr]);
        $rorFile = $this->getPluginPath() . '/images/ror.svg';
        $v->assign('dkRorIcon', is_file(\PKP\core\Core::getBaseDir() . '/' . $rorFile) ? $request->getBaseUrl() . '/' . $rorFile : '');

        $keywords = $this->dkGuard('keywords', fn () => $this->dkKeywords($publication)) ?: [];
        $v->assign('dkKeywords', $keywords);

        $abstract = (string) $publication->getLocalizedData('abstract');
        $v->assign('dkAbstract', $abstract);

        $refs = $this->dkGuard('references', fn () => $this->dkReferences($v, $publication)) ?: [];
        $v->assign('dkRefs', $refs);

        // Galley used for the "Download PDF" button
        $pdf = null;
        foreach ($primary as $g) {
            if ($this->dkTry(fn () => $g->getFileType()) === 'application/pdf') {
                $pdf = $g;
                break;
            }
        }
        if (!$pdf && count($primary)) {
            $pdf = reset($primary);
        }
        $v->assign('dkPdfGalley', $pdf);

        // DOI
        $doi = null;
        $doiObj = $this->dkTry(fn () => $publication->getData('doiObject'));
        if ($doiObj) {
            $doi = $doiObj->getData('doi');
        }
        if (!$doi) {
            $doi = $this->dkTry(fn () => $publication->getStoredPubId('doi'));
        }
        $v->assign('dkDoi', $doi);
        $v->assign('dkDoiUrl', $doi ? 'https://doi.org/' . $doi : null);
        $cmUrl = null;
        if ($doi) {
            $stamp = $publication->getData('datePublished') ? date('Y-m-d', strtotime($publication->getData('datePublished'))) : '';
            $cmUrl = 'https://crossmark.crossref.org/dialog?doi=' . str_replace('%2F', '/', rawurlencode($doi)) . '&domain=html' . ($stamp ? '&date_stamp=' . $stamp : '');
        }
        $v->assign('dkCrossmarkUrl', $cmUrl);
        $cmFile = $this->getPluginPath() . '/images/crossmark.svg';
        $v->assign('dkCrossmarkIcon', is_file(\PKP\core\Core::getBaseDir() . '/' . $cmFile) ? $request->getBaseUrl() . '/' . $cmFile : '');
        $v->assign('dkOpenAccess', (int) $context->getData('publishingMode') === 0);
        $v->assign('dkLicenseHtml', $this->dkGuard('license', fn () => $this->dkLicenseHtml($v, $publication)) ?: '');
        $metrics = $this->dkGuard('metrics', fn () => $this->dkMetrics($article->getId())) ?: null;
        $v->assign('dkMetrics', $metrics);
        $hasMetrics = $metrics && ($metrics['views'] + $metrics['downloads']) > 0;
        $v->assign('dkChart', $hasMetrics ? $this->dkChart($metrics['months']) : '');

        // Citation line: Journal 2023, 2(2), 97-101
        $dateForYear = ($issue && $issue->getDatePublished()) ? $issue->getDatePublished() : $publication->getData('datePublished');
        $v->assign('dkCite', [
            'journal' => (string) ($context->getLocalizedData('acronym') ?: $context->getLocalizedName()),
            'year' => $dateForYear ? date('Y', strtotime($dateForYear)) : '',
            'vol' => $issue ? (string) $issue->getVolume() : '',
            'num' => $issue ? (string) $issue->getNumber() : '',
            'pages' => (string) $publication->getData('pages'),
        ]);

        // Side panels (each isolated: one failing panel must not hide the others)
        $mode = $this->getOption('dkEditors') ?: 'sectionAndJournal';
        $v->assign('dkEditors', $this->dkGuard('editors', fn () => $this->dkEditors($request, $article, $mode)) ?: []);
        $history = $this->dkGuard('history', fn () => $this->dkHistory($article, $publication)) ?: [];
        $v->assign('dkHistory', $history);
        $v->assign('dkHasHistory', (bool) array_filter($history));
        $v->assign('dkFigures', $this->dkGuard('figures', fn () => $this->dkFigures($request, $article, array_merge($primaryAll, $suppAll))) ?: []);
        $section = $v->getTemplateVars('section');
        $sectionId = $section ? $section->getId() : null;
        $v->assign('dkRelated', $this->dkGuard('related', fn () => $this->dkRelated($request, $context, $article, $sectionId)) ?: []);

        // TOC (server side, in the same order as the page)
        $toc = [['id' => 'dk-top', 'label' => __('plugins.themes.diklinko.overview'), 'icon' => $this->dkIcon('overview')]];
        if ($abstract !== '') {
            $toc[] = ['id' => 'dk-abstract', 'label' => __('plugins.themes.diklinko.abstract'), 'icon' => $this->dkIcon('abstract')];
        }
        if ($keywords) {
            $toc[] = ['id' => 'dk-keywords', 'label' => __('plugins.themes.diklinko.keywords'), 'icon' => $this->dkIcon('keywords')];
        }
        if ($primary || $supp) {
            $toc[] = ['id' => 'dk-fulltext', 'label' => __('plugins.themes.diklinko.fulltext'), 'icon' => $this->dkIcon('fulltext')];
        }
        if ($refs) {
            $toc[] = ['id' => 'dk-references', 'label' => __('plugins.themes.diklinko.references'), 'icon' => $this->dkIcon('references')];
        }
        if ($v->getTemplateVars('dkLicenseHtml')) {
            $toc[] = ['id' => 'dk-license', 'label' => __('plugins.themes.diklinko.license'), 'icon' => $this->dkIcon('license')];
        }
        if ($hasMetrics) {
            $toc[] = ['id' => 'dk-metrics', 'label' => __('plugins.themes.diklinko.metrics'), 'icon' => $this->dkIcon('metrics')];
        }
        $v->assign('dkToc', $toc);
 
        // Icons, left column (journal information + share), right column extras
        $v->assign('dkI', $this->dkIcons());
        $v->assign('dkJInfo', $this->dkGuard('jinfo', fn () => $this->dkJournalInfo($request, $context)) ?: null);
        $articleUrl = (string) $request->url(null, 'article', 'view', [$article->getBestId()]);
        $v->assign('dkShare', $this->dkGuard('share', fn () => $this->dkShareLinks($articleUrl, trim(strip_tags((string) $publication->getLocalizedTitle(null, 'html'))))) ?: []);
        $v->assign('dkSpark', $hasMetrics ? ($this->dkGuard('spark', fn () => $this->dkSpark($metrics['months'])) ?: '') : '');
        $v->assign('dkContactUrl', $request->url(null, 'about', 'contact'));
    }

    private function dkAuthors($publication, $request): array
    {
        $out = [];
        $affs = [];
        $n = 0;
        $hasCorr = false;
        $primaryId = $publication->getData('primaryContactId');
        foreach ($publication->getData('authors') ?: [] as $author) {
            $email = (string) $author->getEmail();
            // Profile photo / fallback country come from the OJS account with the same e-mail address (if any)
            $user = $email !== '' ? $this->dkTry(fn () => Repo::user()->getByEmail($email, true)) : null;
            $ccode = strtoupper(trim((string) $this->dkTry(fn () => $author->getData('country'))));
            if ($ccode === '' && $user) {
                $ccode = strtoupper(trim((string) $this->dkTry(fn () => $user->getData('country'))));
            }
            $country = $this->dkCountryName($ccode);

                        $items = $this->dkAffItems($author);
            $names = array_column($items, 'name');
            $line = implode('; ', $names);
            $showCountry = '';
            if ($line !== '' && $country !== '' && stripos($line, $country) === false) {
                $showCountry = $country;
                $line .= ', ' . $country;
            }
            $num = null;
            if ($line !== '') {
                $n++;
                $num = $n;
                $affs[] = ['n' => $n, 'text' => $line, 'items' => $items, 'country' => $showCountry];
            }
            $isCorr = $primaryId && (int) $author->getId() === (int) $primaryId;
            $hasCorr = $hasCorr || $isCorr;
            $orcid = $this->dkOrcidId($this->dkTry(fn () => $author->getOrcid()));
            $name = trim((string) $author->getFullName());
            $eu = $ed = '';
            if ($isCorr && $email !== '' && strpos($email, '@') !== false) {
                [$eu, $ed] = explode('@', $email, 2);
            }
            $photo = $user ? $this->dkUserPhoto($user, $request) : null;
            $data = ['name' => $name, 'affs' => $items, 'country' => $country, 'orcid' => $orcid, 'eu' => $eu, 'ed' => $ed, 'photo' => $photo, 'ini' => $this->dkInitials($name)];
            $out[] = [
                'name' => $name,
                'num' => $num,
                'corr' => $isCorr,
                'orcid' => $orcid,
                'orcidUrl' => $orcid ? 'https://orcid.org/' . $orcid : null,
                'aff' => $line,
                'affList' => $names,
                'cc' => preg_match('/^[A-Z]{2}$/', $ccode) ? $ccode : null,
                'json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            ];
        }
        return [$out, $affs, $hasCorr];
    }

    /** Affiliations as [name, ror] pairs (OJS 3.5 structured affiliations with ROR; falls back to plain text). */
    private function dkAffItems($author): array
    {
        $items = [];
        if (method_exists($author, 'getAffiliations')) {
            foreach ($this->dkTry(fn () => $author->getAffiliations()) ?: [] as $a) {
                $name = $this->dkTry(fn () => $a->getLocalizedName());
                if (!$name) {
                    continue;
                }
                $ror = $this->dkTry(fn () => $a->getRor()) ?: $this->dkTry(fn () => $a->getData('ror'));
                $items[] = ['name' => (string) $name, 'ror' => $this->dkRorUrl($ror)];
            }
        }
        if (!$items && method_exists($author, 'getLocalizedAffiliationNames')) {
            foreach ((array) $this->dkTry(fn () => $author->getLocalizedAffiliationNames()) as $nm) {
                if ($nm) {
                    $items[] = ['name' => (string) $nm, 'ror' => null];
                }
            }
        }
        if (!$items) {
            $t = $this->dkTry(fn () => $author->getLocalizedData('affiliation'));
            if (is_string($t) && $t !== '') {
                $items[] = ['name' => $t, 'ror' => null];
            }
        }
        return $items;
    }

    private function dkRorUrl($ror): ?string
    {
        $ror = trim((string) $ror);
        if ($ror === '') {
            return null;
        }
        return preg_match('~^https?://~i', $ror) ? $ror : 'https://ror.org/' . ltrim($ror, '/');
    }

    /** PublicFileManager lives in APP\file in OJS 3.5 (PKP\file in some other versions). */
    private function dkPfm()
    {
        foreach (['\\APP\\file\\PublicFileManager', '\\PKP\\file\\PublicFileManager'] as $cls) {
            if (class_exists($cls)) {
                return new $cls();
            }
        }
        throw new \RuntimeException('PublicFileManager class not found');
    }

    private function dkUserPhoto($user, $request): ?string
    {
        $img = $user->getData('profileImage');
        if (is_array($img) && !empty($img['uploadName'])) {
            $pfm = $this->dkPfm();
            return $request->getBaseUrl() . '/' . $pfm->getSiteFilesPath() . '/' . $img['uploadName'];
        }
        return null;
    }

    private function dkInitials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $a = mb_substr($parts[0] ?? '', 0, 1);
        $b = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($a . $b);
    }

    /** Views / downloads from OJS usage statistics, plus last-12-months series. */
    private function dkMetrics($submissionId): array
    {
        $db = \Illuminate\Support\Facades\DB::class;
        $schema = \Illuminate\Support\Facades\Schema::class;
        $dateCol = $schema::hasColumn('metrics_submission', 'date') ? 'date' : 'day';
        $app = \PKP\core\PKPApplication::class;
        $viewTypes = [constant($app . '::ASSOC_TYPE_SUBMISSION')];
        $dlTypes = [constant($app . '::ASSOC_TYPE_SUBMISSION_FILE')];
        if (defined($app . '::ASSOC_TYPE_SUBMISSION_FILE_COUNTER_SERIES')) {
            $dlTypes[] = constant($app . '::ASSOC_TYPE_SUBMISSION_FILE_COUNTER_SERIES');
        }
        $base = fn () => $db::table('metrics_submission')->where('submission_id', (int) $submissionId);
        $views = (int) $base()->whereIn('assoc_type', $viewTypes)->sum('metric');
        $downloads = (int) $base()->whereIn('assoc_type', $dlTypes)->sum('metric');

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[date('Y-m', strtotime('first day of -' . $i . ' months'))] = ['v' => 0, 'd' => 0];
        }
        $from = date('Y-m-01', strtotime('first day of -11 months'));
        $rows = $base()->where($dateCol, '>=', $from)
            ->select($dateCol . ' as d', 'assoc_type')->selectRaw('SUM(metric) AS m')
            ->groupBy($dateCol, 'assoc_type')->get();
        foreach ($rows as $r) {
            $ym = substr((string) $r->d, 0, 7);
            if (!isset($months[$ym])) {
                continue;
            }
            if (in_array((int) $r->assoc_type, $viewTypes, true)) {
                $months[$ym]['v'] += (int) $r->m;
            } elseif (in_array((int) $r->assoc_type, $dlTypes, true)) {
                $months[$ym]['d'] += (int) $r->m;
            }
        }
        $this->dkNotes[] = 'metrics: views=' . $views . ' downloads=' . $downloads . ' col=' . $dateCol;
        $dec = strpos((string) Locale::getLocale(), 'id') === 0 ? '.' : ',';
        return [
            'views' => $views,
            'downloads' => $downloads,
            'viewsFmt' => number_format($views, 0, '', $dec),
            'downloadsFmt' => number_format($downloads, 0, '', $dec),
            'months' => $months,
        ];
    }

    /** Grouped bar chart as inline SVG (no JavaScript, no layout shift). */
    private function dkChart(array $months): string
    {
        $W = 640;
        $H = 260;
        $L = 44;
        $R = 10;
        $T = 14;
        $B = 34;
        $max = 1;
        foreach ($months as $m) {
            $max = max($max, $m['v'], $m['d']);
        }
        // "nice" axis: 4 steps of 1/2/5 x 10^n
        $raw = max(1, $max) / 4;
        $mag = pow(10, floor(log10($raw)));
        $norm = $raw / $mag;
        $step = ($norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 5 ? 5 : 10))) * $mag;
        $top = max(4, (int) ($step * 4));
        $plotW = $W - $L - $R;
        $plotH = $H - $T - $B;
        $n = count($months);
        $group = $plotW / $n;
        $bw = min(16, $group * 0.34);
        $svg = '<svg class="dk-chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . $this->e(__('plugins.themes.diklinko.metrics')) . '" xmlns="http://www.w3.org/2000/svg">';
        for ($i = 0; $i <= 4; $i++) {
            $y = round($T + $plotH - ($plotH * $i / 4), 1);
            $val = (int) ($top * $i / 4);
            $svg .= '<line class="dk-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y . '" y2="' . $y . '"/>';
            $svg .= '<text class="dk-axis" x="' . ($L - 6) . '" y="' . ($y + 3) . '" text-anchor="end">' . $val . '</text>';
        }
        $i = 0;
        foreach ($months as $ym => $m) {
            $x0 = $L + $group * $i + ($group - 2 * $bw - 2) / 2;
            $label = substr($ym, 5, 2) . '/' . substr($ym, 2, 2);
            foreach ([['v', 'dk-bar-v', 'plugins.themes.diklinko.views'], ['d', 'dk-bar-d', 'plugins.themes.diklinko.downloads']] as $k => [$key, $cls, $lk]) {
                $h = round($plotH * $m[$key] / $top, 1);
                $x = round($x0 + $k * ($bw + 2), 1);
                $svg .= '<rect class="' . $cls . '" x="' . $x . '" y="' . round($T + $plotH - $h, 1) . '" width="' . round($bw, 1) . '" height="' . $h . '" rx="2"><title>' . $this->e($label . ': ' . $m[$key] . ' ' . __($lk)) . '</title></rect>';
            }
            $svg .= '<text class="dk-axis" x="' . round($L + $group * ($i + 0.5), 1) . '" y="' . ($H - 12) . '" text-anchor="middle">' . $label . '</text>';
            $i++;
        }
        return $svg . '</svg>';
    }

    /** MDPI-style license sentence: "(c) 2026 holder. This article ... under the terms ... of the CC BY license." */
    private function dkLicenseHtml($v, $publication): string
    {
        $url = trim((string) $v->getTemplateVars('licenseUrl'));
        $holder = trim(strip_tags((string) ($v->getTemplateVars('copyrightHolder') ?: '')));
        $year = $v->getTemplateVars('copyrightYear') ?: ($publication->getData('datePublished') ? date('Y', strtotime($publication->getData('datePublished'))) : '');
        if ($url === '' && $holder === '') {
            return '';
        }
        if ($holder === '') {
            $holder = (string) __('plugins.themes.diklinko.theAuthors');
        }
        $html = $this->e('© ' . trim($year . ' ' . $holder)) . '.';
        if ($url !== '') {
            $name = $url;
            if (preg_match('~creativecommons\.org/licenses/([a-z-]+)/(\d\.\d)~i', $url, $m)) {
                $long = [
                    'by' => 'Attribution', 'by-sa' => 'Attribution-ShareAlike', 'by-nd' => 'Attribution-NoDerivatives',
                    'by-nc' => 'Attribution-NonCommercial', 'by-nc-sa' => 'Attribution-NonCommercial-ShareAlike',
                    'by-nc-nd' => 'Attribution-NonCommercial-NoDerivatives',
                ];
                $t = strtolower($m[1]);
                $name = 'Creative Commons ' . ($long[$t] ?? strtoupper($t)) . ' (CC ' . strtoupper($t) . ' ' . $m[2] . ')';
            }
            $link = '<a href="' . $this->e($url) . '" target="_blank" rel="license noopener">' . $this->e($name) . '<i class="dk-ext" aria-hidden="true"></i></a>';
            $key = $v->getTemplateVars('dkOpenAccess') ? 'plugins.themes.diklinko.licenseSentenceOA' : 'plugins.themes.diklinko.licenseSentence';
            $html .= ' ' . __($key, ['license' => $link]);
        }
        return $html;
    }

    /** Publisher (site) data used by the publisher bar and breadcrumbs. */
    private function dkPublisher($request): array
    {
        $site = $request->getSite();
        $name = (string) $site->getLocalizedTitle();
        $logo = null;
        $img = $this->dkTry(fn () => $site->getLocalizedData('pageHeaderTitleImage'));
        if (is_array($img) && !empty($img['uploadName']) && class_exists('\\APP\\file\\PublicFileManager')) {
            $pfm = $this->dkPfm();
            $logo = [
                'url' => $request->getBaseUrl() . '/' . $pfm->getSiteFilesPath() . '/' . $img['uploadName'],
                'w' => (int) ($img['width'] ?? 0),
                'h' => (int) ($img['height'] ?? 0),
            ];
        }
        $ctx = $request->getContext();
        $home = (string) $request->url(null, 'index');
        $url = $ctx ? $this->dkSiteUrl($home, (string) $ctx->getPath()) : $home;
        return ['name' => $name, 'url' => $url, 'logo' => $logo, 'initial' => mb_strtoupper(mb_substr($name, 0, 1))];
    }

    /** Publisher bar (site title + site-level navigation menu), injected above the journal header. */
    private function dkBuildBar($tm, $request, array $pub, $context = null, string $template = '', bool $compact = false): ?string
    {
        $menu = null;
        $dao = \PKP\db\DAORegistry::getDAO('NavigationMenuDAO');
        if ($dao && method_exists($dao, 'getByArea')) {
            $res = $dao->getByArea(0, 'primary');
            $list = method_exists($res, 'toArray') ? $res->toArray() : iterator_to_array($res);
            if ($list) {
                $menu = reset($list);
                if (class_exists('\\APP\\core\\Services')) {
                    \APP\core\Services::get('navigationMenu')->getMenuTree($menu);
                }
                // OJS builds the URLs with the journal that is open; the publisher menu lives at site level.
                $siteLevelRewrite = true;
                if ($context) {
                    $this->dkRewriteMenu($menu, (string) $context->getPath());
                }
            }
        }
        $this->dkPubLinks = [];
        if ($menu) {
            $collect = function ($assignments) use (&$collect) {
                foreach ($assignments as $a) {
                    $item = $a->navigationMenuItem ?? null;
                    if (!$item || !$item->getIsDisplayed()) {
                        continue;
                    }
                    if (!empty($a->children)) {
                        $collect($a->children);
                    } elseif ((string) $item->getUrl() !== '') {
                        $this->dkPubLinks[] = ['label' => (string) $item->getLocalizedTitle(), 'url' => (string) $item->getUrl()];
                    }
                }
            };
            $collect($menu->menuTree ?? []);
        }
        $this->dkNotes[] = 'pubmenu=' . ($menu ? 'yes' : 'none') . ' header=' . ($compact ? 'compact' : 'classic');
        $vars = ['navigationMenu' => $menu, 'dkPublisher' => $pub, 'dkCompact' => $compact];
        if ($compact && $context) {
            $vars['dkJournal'] = $this->dkJournalData($request, $context, $template);
            $vars['dkSearchUrl'] = $request->url(null, 'search');
            $vars['dkUserMenu'] = $this->dkGuard('usermenu', fn () => $this->dkUserMenu($dao, $context));
        }
        $tpl = $tm->createTemplate('frontend/components/dkPublisherBar.tpl', $tm);
        $tpl->assign($vars);
        return $tpl->fetch();
    }

    /** Account menu of the journal; Login and Register point to the site (publisher) level. */
    private function dkUserMenu($dao, $context)
    {
        if (!$dao || !method_exists($dao, 'getByArea')) {
            return null;
        }
        $res = $dao->getByArea($context->getId(), 'user');
        $list = method_exists($res, 'toArray') ? $res->toArray() : iterator_to_array($res);
        if (!$list) {
            return null;
        }
        $menu = reset($list);
        if (class_exists('\\APP\\core\\Services')) {
            \APP\core\Services::get('navigationMenu')->getMenuTree($menu);
        }
        $this->dkRewriteMenu($menu, (string) $context->getPath(), ['NMI_TYPE_USER_LOGIN', 'NMI_TYPE_USER_REGISTER']);
        return $menu;
    }

    /** Re-point menu item URLs from the journal to the site context: /raziq/en/page becomes /index/en/page. */
    private function dkRewriteMenu($menu, string $contextPath, ?array $onlyTypes = null): void
    {
        $walk = function ($assignments) use (&$walk, $contextPath, $onlyTypes) {
            foreach ($assignments as $a) {
                $item = $a->navigationMenuItem ?? null;
                if ($item && method_exists($item, 'setUrl')) {
                    $type = (string) $item->getType();
                    $eligible = $onlyTypes === null ? $type !== 'NMI_TYPE_REMOTE_URL' : in_array($type, $onlyTypes, true);
                    $url = (string) $item->getUrl();
                    if ($eligible && $url !== '') {
                        $item->setUrl($this->dkSiteUrl($url, $contextPath));
                    }
                }
                if (!empty($a->children)) {
                    $walk($a->children);
                }
            }
        };
        $walk($menu->menuTree ?? []);
    }

    /** Re-points a journal URL to the site context: /raziq/en/page becomes /index/en/page. */
    private function dkSiteUrl(string $url, string $contextPath): string
    {
        $p = parse_url($url);
        if (!$p || !isset($p['path']) || $contextPath === '') {
            return $url;
        }
        $site = defined('\\PKP\\core\\PKPApplication::SITE_CONTEXT_PATH') ? constant('\\PKP\\core\\PKPApplication::SITE_CONTEXT_PATH') : 'index';
        $segs = explode('/', $p['path']);
        // The journal is the first path segment (after index.php when URLs are not restful).
        for ($i = 1; $i < count($segs); $i++) {
            if ($segs[$i] === 'index.php') {
                continue;
            }
            if ($segs[$i] === $contextPath) {
                $segs[$i] = $site;
            }
            break;
        }
        return (isset($p['scheme']) ? $p['scheme'] . '://' : '')
            . ($p['host'] ?? '')
            . (isset($p['port']) ? ':' . $p['port'] : '')
            . implode('/', $segs)
            . (isset($p['query']) ? '?' . $p['query'] : '')
            . (isset($p['fragment']) ? '#' . $p['fragment'] : '');
    }

    /** Journal identity for the compact journal bar (logo, name, home URL). */
    private function dkJournalData($request, $context, string $template): array
    {
        $logo = null;
        foreach (['pageHeaderLogoImage', 'pageHeaderTitleImage'] as $key) {
            $img = $this->dkTry(fn () => $context->getLocalizedData($key));
            if (is_array($img) && !empty($img['uploadName'])) {
                $dir = $this->dkTry(fn () => $this->dkPfm()->getContextFilesPath($context->getId()));
                if ($dir) {
                    $logo = [
                        'url' => $request->getBaseUrl() . '/' . $dir . '/' . $img['uploadName'],
                        'w' => (int) ($img['width'] ?? 0),
                        'h' => (int) ($img['height'] ?? 0),
                        'alt' => (string) ($img['altText'] ?? ''),
                    ];
                    break;
                }
            }
        }
        return [
            'name' => (string) $context->getLocalizedName(),
            'url' => $request->url(null, 'index'),
            'logo' => $logo,
            'h1' => false, // the journal hero owns the H1 on the journal home page
        ];
    }

    /** Enabled journals: template variable first, then repository / DAO fallbacks. */
    private function dkJournalList($tm): array
    {
        $j = $tm->getTemplateVars('journals');
        if ($j instanceof \Traversable) {
            $j = iterator_to_array($j, false);
        }
        if (is_array($j) && $j) {
            $this->dkNotes[] = 'site: journals=' . count($j) . ' via=var';
            return array_values($j);
        }
        $tries = [
            'repo' => function () {
                $c = Repo::context()->getCollector();
                foreach (['filterByIsEnabled', 'filterByEnabled'] as $m) {
                    if (method_exists($c, $m)) {
                        $c->$m(true);
                        break;
                    }
                }
                return iterator_to_array($c->getMany(), false);
            },
            'dao' => function () {
                $r = Application::getContextDAO()->getAll(true);
                return method_exists($r, 'toArray') ? array_values($r->toArray()) : iterator_to_array($r, false);
            },
        ];
        foreach ($tries as $via => $fn) {
            $list = $this->dkGuard('journals-' . $via, $fn);
            if ($list) {
                $this->dkNotes[] = 'site: journals=' . count($list) . ' via=' . $via;
                return $list;
            }
        }
        $this->dkNotes[] = 'site: journals=0';
        return [];
    }

    /** Publisher home page: journal cards, counters, highly accessed and recent articles. */
    private function dkSiteData($tm, $request)
    {
        $palette = ['#0b57d0', '#0e8a7d', '#b45309', '#7c3aed', '#be185d', '#047857'];
        $list = [];
        $byId = [];
        foreach ($this->dkJournalList($tm) as $j) {
            $jid = (int) $j->getId();
            $thumb = $j->getLocalizedData('journalThumbnail');
            $name = (string) $j->getLocalizedName();
            $path = $j->getPath();
            $thumbUrl = null;
            if (is_array($thumb) && !empty($thumb['uploadName'])) {
                $dir = $this->dkTry(fn () => $this->dkPfm()->getContextFilesPath($jid));
                $thumbUrl = $dir ? $request->getBaseUrl() . '/' . $dir . '/' . $thumb['uploadName'] : null;
            }
            $issn = [];
            if ($j->getData('onlineIssn')) {
                $issn[] = 'e-ISSN ' . $j->getData('onlineIssn');
            }
            if ($j->getData('printIssn')) {
                $issn[] = 'p-ISSN ' . $j->getData('printIssn');
            }
            $list[] = [
                'name' => $name,
                'url' => $request->url($path),
                'thumb' => $thumbUrl,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'color' => $this->dkJournalColor($jid, $palette[$jid % count($palette)]),
                'badges' => $this->dkBadges($this->dkTry(fn () => $this->getSetting($jid, 'dkIndexing'))),
                'issn' => implode(' · ', $issn),
                'issns' => $issn,
            ];
            $byId[$jid] = ['name' => $name, 'path' => $path, 'oa' => (int) $j->getData('publishingMode') === 0, 'thumb' => $thumbUrl];
        }
        $tm->assign('dkJournals', $list);

        $count = $this->dkTry(fn () => Repo::submission()->getCollector()->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])->getCount());
        $tm->assign('dkSiteStats', ['journals' => count($list), 'articles' => (int) $count]);
        $secCache = [];
        $high = $this->dkIntOption('dkHomeHighCount', 6, 24);
        $listN = $this->dkIntOption('dkHomeListCount', 3, 10);
        $tm->assign('dkHigh', $this->dkGuard('high', fn () => $this->dkHighlyAccessed($request, $byId, $high, $secCache)) ?: []);
        $tm->assign('dkFeed', $this->dkGuard('feed', fn () => $this->dkFeedData($request, $byId, $listN, $secCache)));
        $tm->assign('dkHeroText', $this->dkSnippet($tm->getTemplateVars('about'), 220));
    }
    
        /** Artikel terbaru lintas jurnal: 1 unggulan + dua kolom daftar. */
    private function dkFeedData($request, array $byId, int $listN, array $secCache): ?array
    {
        $subs = Repo::submission()->getCollector()
            ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
            ->orderBy(\PKP\submission\Collector::ORDERBY_DATE_PUBLISHED, \PKP\submission\Collector::ORDER_DIR_DESC)
            ->limit(1 + 2 * $listN)
            ->getMany();
        $cache = $secCache;
        $cards = [];
        foreach ($subs as $s) {
            $card = $this->dkArticleCard($request, $s, $byId, $cache);
            if (!$card) {
                continue;
            }
            $card['authors'] = $this->dkShortAuthors($s->getCurrentPublication());
            if (!$cards) {
                $card['image'] = $this->dkTry(fn () => $this->dkFeaturedImage($s, $byId[(int) $s->getData('contextId')] ?? []));
            }
            $cards[] = $card;
        }
        if (!$cards) {
            $this->dkErr[] = 'feed: no articles returned';
            return null;
        }
        return ['feat' => $cards[0], 'a' => array_slice($cards, 1, $listN), 'b' => array_slice($cards, 1 + $listN, $listN)];
    }

    private function dkIntOption(string $name, int $default, int $max): int
    {
        $v = $this->dkTry(fn () => $this->getOption($name));
        if ($v === null || trim((string) $v) === '') {
            return $default;
        }
        return max(0, min($max, (int) $v));
    }

    /** Footer (site or journal): custom columns/links/social from the theme options, sensible defaults otherwise. */
    private function dkBuildFooter($tm, $request, $context, array $pub): ?string
    {
        $site = !$context;
        $name = $site ? $pub['name'] : (string) $context->getLocalizedName();
        $columns = $this->dkParseColumns((string) $this->getOption('dkFooterColumns'));
        if (!$columns) {
            $columns = $site ? $this->dkDefaultSiteColumns($tm) : $this->dkDefaultJournalColumns($request, $context, $pub);
        }
        $copy = trim((string) $this->getOption('dkFooterCopyright'));
        $copy = $copy !== '' ? str_replace('{year}', date('Y'), $copy) : '© ' . date('Y') . ' ' . $name;
        $pageFooter = $site
            ? $this->dkTry(fn () => $request->getSite()->getLocalizedData('pageFooter'))
            : $this->dkTry(fn () => $context->getLocalizedData('pageFooter'));
        $logo = null;
        if ($site) {
            $logo = $pub['logo'] ?? null;
        } else {
            $jd = $this->dkTry(fn () => $this->dkJournalData($request, $context, ''));
            $logo = $jd['logo'] ?? null;
        }
        $tpl = $tm->createTemplate('frontend/components/dkFooter.tpl', $tm);
        $tpl->assign([
            'dkFt' => [
                'name' => $name,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'logo' => $logo,
                'url' => $site ? $pub['url'] : $request->url(null, 'index'),
                'about' => trim((string) $this->getOption('dkFooterAbout')),
                'html' => is_string($pageFooter) ? $pageFooter : '',
                'columns' => $columns,
                'social' => $this->dkParseSocial((string) $this->getOption('dkFooterSocial')),
                'legal' => $this->dkParseLinks((string) $this->getOption('dkFooterLinks')),
                'copyright' => $copy,
                'pkp' => $request->url($site ? 'index' : null, 'about', 'aboutThisPublishingSystem'),
            ],
        ]);
        return $tpl->fetch();
    }

    private function dkDefaultSiteColumns($tm): array
    {
        $cols = [];
        $links = [];
        foreach (array_slice($this->dkJournalList($tm), 0, 8) as $j) {
            $links[] = ['label' => (string) $j->getLocalizedName(), 'url' => Application::get()->getRequest()->url($j->getPath())];
        }
        if ($links) {
            $cols[] = ['title' => (string) __('plugins.themes.diklinko.journals'), 'links' => $links];
        }
        if ($this->dkPubLinks) {
            $cols[] = ['title' => (string) __('plugins.themes.diklinko.fh.info'), 'links' => $this->dkPubLinks];
        }
        return $cols;
    }

    private function dkDefaultJournalColumns($request, $context, array $pub): array
    {
        $l = fn ($key, $url) => ['label' => (string) __('plugins.themes.diklinko.fn.' . $key), 'url' => $url];
        $journal = [$l('current', $request->url(null, 'issue', 'current')), $l('archives', $request->url(null, 'issue', 'archive'))];
        if ($context->getData('enableAnnouncements')) {
            $journal[] = $l('announcements', $request->url(null, 'announcement'));
        }
        $journal[] = $l('about', $request->url(null, 'about'));
        $cols = [
            ['title' => (string) __('plugins.themes.diklinko.fh.journal'), 'links' => $journal],
            ['title' => (string) __('plugins.themes.diklinko.fh.authors'), 'links' => [
                $l('submit', $request->url(null, 'submission', 'wizard')),
                $l('guidelines', $request->url(null, 'about', 'submissions')),
                $l('privacy', $request->url(null, 'about', 'privacy')),
            ]],
            ['title' => (string) __('plugins.themes.diklinko.fh.info'), 'links' => [
                $l('editorial', $request->url(null, 'about', 'editorialMasthead')),
                $l('contact', $request->url(null, 'about', 'contact')),
            ]],
        ];
        if ($this->dkPubLinks) {
            $cols[] = ['title' => $pub['name'], 'links' => array_slice($this->dkPubLinks, 0, 6)];
        }
        return $cols;
    }

    /** Journal home page hero: logo, name, actions and (optional) journal metrics. */
    private function dkBuildHero($tm, $request, $context, array $pub): ?string
    {
        $j = $this->dkJournalData($request, $context, 'frontend/pages/indexJournal.tpl');
        $stats = [];
        foreach ([['dkStatImpact', 'statImpact'], ['dkStatCitescore', 'statCitescore'], ['dkStatDecision', 'statDecision'], ['dkStatPublication', 'statPublication']] as [$opt, $key]) {
            $v = trim((string) $this->getOption($opt));
            if ($v !== '') {
                $stats[] = ['value' => $v, 'label' => (string) __('plugins.themes.diklinko.' . $key)];
            }
        }
        $bg = null;
        $img = $this->dkTry(fn () => $context->getLocalizedData('homepageImage'));
        if (is_array($img) && !empty($img['uploadName'])) {
            $dir = $this->dkTry(fn () => $this->dkPfm()->getContextFilesPath($context->getId()));
            $bg = $dir ? $request->getBaseUrl() . '/' . $dir . '/' . $img['uploadName'] : null;
        }
        $issn = [];
        if ($context->getData('onlineIssn')) {
            $issn[] = 'e-ISSN ' . $context->getData('onlineIssn');
        }
        if ($context->getData('printIssn')) {
            $issn[] = 'p-ISSN ' . $context->getData('printIssn');
        }
        $tpl = $tm->createTemplate('frontend/components/dkJournalHero.tpl', $tm);
        $tpl->assign(['dkHeroJ' => $j + [
            'acronym' => (string) ($context->getLocalizedData('acronym') ?: $context->getLocalizedName()),
            'desc' => $this->dkSnippet($context->getLocalizedData('description'), 200),
            'bg' => $bg,
            'stats' => $stats,
            'issn' => implode(' · ', $issn),
            'badges' => $this->dkBadges($this->dkTry(fn () => $this->getOption('dkIndexing'))),
            'submit' => $context->getData('disableSubmissions') ? null : $request->url(null, 'submission', 'wizard'),
            'current' => $request->url(null, 'issue', 'current'),
            'archive' => $request->url(null, 'issue', 'archive'),
            'publisher' => $pub,
        ]]);
        return $tpl->fetch();
    }
    
    
    
    /** Inner SVG paths (Lucide style) for the TOC, card headings and buttons. */
    private function dkIcons(): array
    {
        return [
            'overview' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
            'abstract' => '<path d="M21 6H3"/><path d="M15 12H3"/><path d="M17 18H3"/>',
            'keywords' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
            'fulltext' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
            'references' => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
            'license' => '<circle cx="12" cy="12" r="10"/><path d="M14.83 14.83a4 4 0 1 1 0-5.66"/>',
            'metrics' => '<path d="M16 7h6v6"/><path d="m22 7-8.5 8.5-5-5L2 17"/>',
            'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
            'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
            'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>',
            'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
            'chart' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            'editors' => '<path d="m16 11 2 2 4-4"/><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>',
            'calendar' => '<path d="M8 2v4M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
            'cite' => '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>',
            'image' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>',
            'activity' => '<path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/>',
        ];
    }
 
    private function dkIcon(string $key): string
    {
        return $this->dkIcons()[$key] ?? '';
    }
 
    /** Journal card of the left column: cover, ISSN, badges, indicators, links. */
    private function dkJournalInfo($request, $context): array
    {
        $cover = null;
        foreach (['journalThumbnail', 'pageHeaderLogoImage'] as $key) {
            $img = $this->dkTry(fn () => $context->getLocalizedData($key));
            if (is_array($img) && !empty($img['uploadName'])) {
                $dir = $this->dkTry(fn () => $this->dkPfm()->getContextFilesPath($context->getId()));
                if ($dir) {
                    $cover = [
                        'url' => $request->getBaseUrl() . '/' . $dir . '/' . $img['uploadName'],
                        'w' => (int) ($img['width'] ?? 0),
                        'h' => (int) ($img['height'] ?? 0),
                        'alt' => (string) (($img['altText'] ?? '') !== '' ? $img['altText'] : $context->getLocalizedName()),
                    ];
                    break;
                }
            }
        }
        $issn = [];
        if ($context->getData('onlineIssn')) {
            $issn[] = ['k' => 'e-ISSN', 'v' => (string) $context->getData('onlineIssn')];
        }
        if ($context->getData('printIssn')) {
            $issn[] = ['k' => 'p-ISSN', 'v' => (string) $context->getData('printIssn')];
        }
        $stats = [];
        foreach ([['dkStatImpact', 'statImpact'], ['dkStatCitescore', 'statCitescore']] as [$opt, $k]) {
            $val = trim((string) $this->getOption($opt));
            if ($val !== '') {
                $stats[] = ['label' => (string) __('plugins.themes.diklinko.' . $k), 'value' => $val];
            }
        }
        $name = (string) $context->getLocalizedName();
        $short = (string) ($context->getLocalizedData('acronym') ?: $name);
        return [
            'name' => $name,
            'initial' => mb_strtoupper(mb_substr($short, 0, 1)),
            'url' => (string) $request->url(null, 'index'),
            'cover' => $cover,
            'issn' => $issn,
            'badges' => $this->dkBadges($this->dkTry(fn () => $this->getOption('dkIndexing'))),
            'stats' => $stats,
            'about' => (string) $request->url(null, 'about'),
            'editorial' => (string) $request->url(null, 'about', 'editorialMasthead'),
        ];
    }
 
    /** Share links that need no third-party script (plain URLs). */
    private function dkShareLinks(string $url, string $title): array
    {
        $u = rawurlencode($url);
        $t = rawurlencode($title);
        return [
            ['name' => 'X', 'url' => 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t,
                'svg' => '<path d="m13.84 10.45 7.23-7.81h-1.75l-6.27 6.77-5.06-6.77H2.05l7.72 10.32L2 21.35h1.75l6.8-7.35 5.5 7.35H22l-8.16-10.91ZM4.62 3.93h2.73l12.07 16.14h-2.73L4.62 3.93Z"/>'],
            ['name' => 'Facebook', 'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
                'svg' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>'],
            ['name' => 'LinkedIn', 'url' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
                'svg' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/>'],
            ['name' => 'WhatsApp', 'url' => 'https://wa.me/?text=' . $t . '%20' . $u,
                'svg' => '<path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm5.82 14.02c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.37-.15-.19-1.18-1.57-1.18-2.99 0-1.42.74-2.12 1.01-2.41.27-.29.59-.36.78-.36.2 0 .39 0 .56.01.18.01.42-.07.66.5.24.57.82 2 .89 2.15.07.15.12.32.02.52-.1.2-.15.32-.29.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.76 1.25 1.63 2.02 1.12 1 2.06 1.31 2.35 1.45.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.15.27.1 1.7.8 1.99.95.29.15.49.22.56.34.07.12.07.7-.17 1.38z"/>'],
            ['name' => 'Telegram', 'url' => 'https://t.me/share/url?url=' . $u . '&text=' . $t,
                'svg' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>'],
            ['name' => 'Email', 'url' => 'mailto:?subject=' . $t . '&body=' . $u,
                'svg' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>'],
        ];
    }
 
    /** Small inline SVG line chart of the last 12 months of views (no JavaScript). */
    private function dkSpark(array $months): string
    {
        $vals = array_values(array_map(fn ($m) => (int) $m['v'], $months));
        $n = count($vals);
        if ($n < 2 || max($vals) <= 0) {
            return '';
        }
        $W = 120;
        $H = 36;
        $pad = 3;
        $max = max($vals);
        $pts = [];
        foreach ($vals as $i => $val) {
            $x = round($pad + ($W - 2 * $pad) * $i / ($n - 1), 1);
            $y = round($H - $pad - ($H - 2 * $pad) * $val / $max, 1);
            $pts[] = $x . ',' . $y;
        }
        $area = 'M' . $pad . ',' . ($H - $pad) . ' L' . implode(' L', $pts) . ' L' . ($W - $pad) . ',' . ($H - $pad) . ' Z';
        $label = $this->e(__('plugins.themes.diklinko.views') . ' - ' . __('plugins.themes.diklinko.last12'));
        return '<svg class="dk-spark" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . $label . '" xmlns="http://www.w3.org/2000/svg">'
            . '<path class="dk-spark-a" d="' . $area . '"/><polyline class="dk-spark-l" points="' . implode(' ', $pts) . '" fill="none"/></svg>';
    }
    


    private function dkOrcidId($orcid): ?string
    {
        if (!$orcid || !is_string($orcid)) {
            return null;
        }
        return preg_replace('#^https?://(www\.)?orcid\.org/#i', '', trim($orcid)) ?: null;
    }

    private function dkKeywords($publication): array
    {
        $kw = $publication->getData('keywords');
        if (!is_array($kw)) {
            return [];
        }
        $locale = Locale::getLocale();
        $list = $kw[$locale] ?? null;
        if (!$list) {
            foreach ($kw as $l) {
                if (!empty($l)) {
                    $list = $l;
                    break;
                }
            }
        }
        $out = [];
        foreach ((array) $list as $k) {
            $s = is_array($k) ? ($k['name'] ?? '') : (is_object($k) ? ($k->name ?? '') : $k);
            $s = trim((string) $s);
            if ($s !== '') {
                $out[] = $s;
            }
        }
        return $out;
    }

    private function dkEditors($request, $submission, string $mode): array
    {
        if ($mode === 'hide') {
            return [];
        }
        $allowed = [Role::ROLE_ID_SUB_EDITOR];
        if ($mode === 'sectionAndJournal') {
            $allowed[] = Role::ROLE_ID_MANAGER;
        }
        $submissionId = (int) $submission->getId();
        $locale = Locale::getLocale();
        $db = \Illuminate\Support\Facades\DB::class;

        // Plain table query: does not depend on StageAssignment API differences between OJS versions.
        $rows = $db::table('stage_assignments')
            ->where('submission_id', $submissionId)
            ->get(['user_id', 'user_group_id']);
        $this->dkNotes[] = 'editors: assignments=' . count($rows);

        $out = [];
        $seen = [];
        $roles = [];
        foreach ($rows as $r) {
            $userId = (int) $r->user_id;
            if (isset($seen[$userId])) {
                continue;
            }
            $roleId = (int) $db::table('user_groups')->where('user_group_id', $r->user_group_id)->value('role_id');
            $roles[] = $roleId;
            if (!in_array($roleId, $allowed, true)) {
                continue;
            }
            $user = $this->dkTry(fn () => Repo::user()->get($userId, true));
            if (!$user || $user->getData('disabled')) {
                continue;
            }
            $seen[$userId] = true;

            $roleName = $db::table('user_group_settings')
                ->where('user_group_id', $r->user_group_id)->where('setting_name', 'name')->where('locale', $locale)->value('setting_value');
            if (!$roleName) {
                $roleName = $db::table('user_group_settings')
                    ->where('user_group_id', $r->user_group_id)->where('setting_name', 'name')->value('setting_value');
            }
            $aff = $this->dkTry(fn () => $user->getLocalizedData('affiliation'));
            $orcid = $this->dkOrcidId($this->dkTry(fn () => $user->getOrcid()));
            $photoUrl = $this->dkUserPhoto($user, $request);
            $photo = $photoUrl ? ['url' => $photoUrl, 'w' => 32, 'h' => 32] : null;
            $name = trim((string) $user->getFullName());
            $affs = (is_string($aff) && $aff !== '') ? [['name' => $aff, 'ror' => null]] : [];
            $country = $this->dkCountryName($this->dkTry(fn () => $user->getData('country')));
            $data = ['name' => $name, 'role' => (string) $roleName, 'affs' => $affs, 'country' => $country, 'orcid' => $orcid, 'photo' => $photoUrl, 'ini' => $this->dkInitials($name)];
            $out[] = [
                'name' => $name,
                'role' => (string) $roleName,
                'aff' => is_string($aff) ? $aff : '',
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'photo' => $photo,
                'json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            ];
        }
        $this->dkNotes[] = 'editors shown=' . count($out) . ' roleIds=[' . implode(',', $roles) . ']';
        return $out;
    }

    /** Numbered references with "Website" and "Google Scholar" verification links. */
    private function dkReferences($v, $publication): array
    {
        $out = [];
        $parsed = $v->getTemplateVars('parsedCitations');
        if ($parsed) {
            foreach ($parsed as $c) {
                $html = (string) $this->dkTry(fn () => $c->getCitationWithLinks());
                $raw = (string) ($this->dkTry(fn () => $c->getRawCitation()) ?: strip_tags($html));
                $out[] = $this->dkRefItem($html, $raw, $c);
            }
        } else {
            $raw = (string) $publication->getData('citationsRaw');
            foreach (preg_split('/\R+/u', trim($raw)) as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $out[] = $this->dkRefItem(null, $line, null);
                }
            }
        }
        return $out;
    }

    private function dkRefItem(?string $html, string $raw, $obj): array
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $trim = fn ($u) => rtrim($u, ".,;:)]}>'\"");

        $doi = null;
        if (preg_match('~\b(10\.\d{4,9}/[^\s"<>]+)~i', $plain, $m)) {
            $doi = $trim($m[1]);
        }
        $url = null;
        if (preg_match('~https?://[^\s"<>]+~i', $plain, $m)) {
            $url = $trim($m[0]);
        }
        $web = $doi ? 'https://doi.org/' . $doi : $url;

        // Google Scholar finds the exact work best with the complete reference (author, year, title, publisher).
        $query = trim((string) preg_replace('~^\s*(\[\d+\]|\d+[.)])\s*~u', '', $plain));
        if (mb_strlen($query) > 400) {
            $query = mb_substr($query, 0, 400);
            $pos = mb_strrpos($query, ' ');
            if ($pos !== false && $pos > 300) {
                $query = mb_substr($query, 0, $pos);
            }
        }
        return [
            'html' => $html,
            'text' => $plain,
            'web' => $web,
            'scholar' => 'https://scholar.google.com/scholar?q=' . rawurlencode($query),
            'obj' => $obj,
        ];
    }

    private function dkHistory($submission, $publication): array
    {
        $h = [
            'received' => $submission->getData('dateSubmitted'),
            'revised' => null,
            'accepted' => null,
            'published' => $publication->getData('datePublished'),
        ];

        $acceptIds = [\PKP\decision\Decision::ACCEPT];
        if (defined('\PKP\decision\Decision::SKIP_EXTERNAL_REVIEW')) {
            $acceptIds[] = constant('\PKP\decision\Decision::SKIP_EXTERNAL_REVIEW');
        }
        $revIds = [\PKP\decision\Decision::PENDING_REVISIONS];
        if (defined('\PKP\decision\Decision::RESUBMIT')) {
            $revIds[] = constant('\PKP\decision\Decision::RESUBMIT');
        }

        $accepted = $revFirst = $revLast = null;
        $decisions = Repo::decision()->getCollector()->filterBySubmissionIds([$submission->getId()])->getMany();
        foreach ($decisions as $d) {
            $type = (int) $d->getData('decision');
            $date = $d->getData('dateDecided');
            if (!$date) {
                continue;
            }
            $ts = strtotime($date);
            if (in_array($type, $acceptIds, true) && ($accepted === null || $ts > strtotime($accepted))) {
                $accepted = $date;
            }
            if (in_array($type, $revIds, true)) {
                if ($revFirst === null || $ts < strtotime($revFirst)) {
                    $revFirst = $date;
                }
                if ($revLast === null || $ts > strtotime($revLast)) {
                    $revLast = $date;
                }
            }
        }
        $h['accepted'] = $accepted;

        if ($revFirst !== null) {
            // Prefer the date the author uploaded the revised files; fall back to the revision request date.
            $revised = null;
            $files = $this->dkTry(fn () => Repo::submissionFile()->getCollector()
                ->filterBySubmissionIds([$submission->getId()])
                ->filterByFileStages([\PKP\submissionFile\SubmissionFile::SUBMISSION_FILE_REVIEW_REVISION])
                ->getMany());
            foreach ($files ?: [] as $f) {
                $c = $f->getData('createdAt');
                if ($c && strtotime($c) > strtotime($revFirst) && ($revised === null || strtotime($c) > strtotime($revised))) {
                    $revised = $c;
                }
            }
            $h['revised'] = $revised ?: $revLast;
        }
        return $h;
    }

    /* ------------------------------------------------------------------
     * Colours: follow the OJS "base colour" option of the current context (site or journal)
     * ---------------------------------------------------------------- */

    private function dkHexToHsl(string $hex): array
    {
        $r = hexdec(substr($hex, 1, 2)) / 255;
        $g = hexdec(substr($hex, 3, 2)) / 255;
        $b = hexdec(substr($hex, 5, 2)) / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max == $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        if ($max == $r) {
            $h = (($g - $b) / $d) + ($g < $b ? 6 : 0);
        } elseif ($max == $g) {
            $h = (($b - $r) / $d) + 2;
        } else {
            $h = (($r - $g) / $d) + 4;
        }
        return [$h / 6, $s, $l];
    }

    private function dkHslToHex(float $h, float $s, float $l): string
    {
        $h = fmod($h + 1, 1.0);
        $s = max(0.0, min(1.0, $s));
        $l = max(0.0, min(1.0, $l));
        if ($s == 0) {
            $r = $g = $b = $l;
        } else {
            $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
            $p = 2 * $l - $q;
            $f = function ($t) use ($p, $q) {
                if ($t < 0) {
                    $t += 1;
                }
                if ($t > 1) {
                    $t -= 1;
                }
                if ($t < 1 / 6) {
                    return $p + ($q - $p) * 6 * $t;
                }
                if ($t < 1 / 2) {
                    return $q;
                }
                if ($t < 2 / 3) {
                    return $p + ($q - $p) * (2 / 3 - $t) * 6;
                }
                return $p;
            };
            $r = $f($h + 1 / 3);
            $g = $f($h);
            $b = $f($h - 1 / 3);
        }
        return sprintf('#%02x%02x%02x', (int) round($r * 255), (int) round($g * 255), (int) round($b * 255));
    }

    /** CSS custom properties derived from one colour. */
    private function dkColorCss(?string $hex): string
    {
        $hex = strtolower(trim((string) $hex));
        if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            $hex = '#0b57d0';
        }
        [$h, $s, $l] = $this->dkHexToHsl($hex);
        $lum = (0.299 * hexdec(substr($hex, 1, 2)) + 0.587 * hexdec(substr($hex, 3, 2)) + 0.114 * hexdec(substr($hex, 5, 2))) / 255;
        $vars = [
            '--dk-primary' => $hex,
            '--dk-primary-dark' => $this->dkHslToHex($h, $s, max(0.12, $l - 0.10)),
            '--dk-primary-deep' => $this->dkHslToHex($h, $s, max(0.10, min($l - 0.22, 0.30))),
            '--dk-primary-soft' => $this->dkHslToHex($h, min($s, 0.65), 0.965),
            '--dk-primary-line' => $this->dkHslToHex($h, min($s, 0.55), 0.89),
            '--dk-footer-bg' => $this->dkHslToHex($h, min($s, 0.55), 0.13),
            '--dk-on-primary' => $lum > 0.62 ? '#14213d' : '#ffffff',
        ];
        $css = ':root{';
        foreach ($vars as $k => $v) {
            $css .= $k . ':' . $v . ';';
        }
        return $css . '}';
    }

    /* ------------------------------------------------------------------
     * Country names, indexing badges, option parsers
     * ---------------------------------------------------------------- */

    /** ISO 3166-1 alpha-2 code to a country name in the current locale. */
    private function dkCountryName($code): string
    {
        $raw = trim((string) $code);
        $code = strtoupper($raw);
        if ($raw === '') {
            return '';
        }
        if (!preg_match('/^[A-Z]{2}$/', $code)) {
            return $raw; // already a name
        }
        static $cache = [];
        if (isset($cache[$code])) {
            return $cache[$code];
        }
        $name = '';
        $list = $this->dkTry(fn () => Locale::getCountries());
        foreach ($list ?: [] as $c) {
            $a = is_object($c) && method_exists($c, 'getAlpha2Code') ? $c->getAlpha2Code() : (is_object($c) ? ($c->alpha_2 ?? null) : null);
            if ($a === $code) {
                $name = (string) (method_exists($c, 'getLocalName') ? $c->getLocalName() : ($c->name ?? ''));
                break;
            }
        }
        if ($name === '' && class_exists('\Locale')) {
            $lang = substr((string) Locale::getLocale(), 0, 2) ?: 'en';
            $n = \Locale::getDisplayRegion('-' . $code, $lang);
            $name = ($n && $n !== $code && stripos($n, 'unknown') === false) ? $n : '';
        }
        return $cache[$code] = ($name !== '' ? $name : $code);
    }

    /** Indexing / accreditation badges set per journal (theme option "dkIndexing"). */
    private function dkBadges($values): array
    {
        $values = is_array($values) ? array_map('strval', $values) : (($values !== null && $values !== '') ? [(string) $values] : []);
        $map = [
            'scopus' => ['Scopus', 'scopus'],
            'sinta1' => ['SINTA 1', 'sinta'], 'sinta2' => ['SINTA 2', 'sinta'], 'sinta3' => ['SINTA 3', 'sinta'],
            'sinta4' => ['SINTA 4', 'sinta'], 'sinta5' => ['SINTA 5', 'sinta'], 'sinta6' => ['SINTA 6', 'sinta'],
            'doaj' => ['DOAJ', 'doaj'],
            'crossref' => ['Crossref', 'idx'], 'gscholar' => ['Google Scholar', 'idx'], 'garuda' => ['Garuda', 'idx'],
            'national' => [(string) __('plugins.themes.diklinko.badge.national'), 'national'],
            'nonissn' => [(string) __('plugins.themes.diklinko.badge.nonissn'), 'nonissn'],
        ];
        $out = [];
        foreach ($map as $key => [$label, $cls]) {
            if (in_array($key, $values, true)) {
                $out[] = ['label' => $label, 'cls' => $cls];
            }
        }
        return $out;
    }

    private function dkSafeUrl(string $url): string
    {
        $url = trim($url);
        return preg_match('~^(https?://|//|/|#|mailto:|tel:)~i', $url) ? $url : '';
    }

    /** "Label | URL" per line. */
    private function dkParseLinks(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            [$label, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if ($label !== '') {
                $out[] = ['label' => $label, 'url' => $this->dkSafeUrl($url)];
            }
        }
        return $out;
    }

    /**
     * "# Heading" starts a column; the following "Label | URL" lines are its links.
     * A line without "|" (and without "#") that is followed by link lines is also taken as a column heading.
     */
    private function dkParseColumns(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), fn ($l) => $l !== ''));
        $cols = [];
        $cur = null;
        foreach ($lines as $i => $line) {
            $isHeading = $line[0] === '#' || (strpos($line, '|') === false && isset($lines[$i + 1]) && strpos($lines[$i + 1], '|') !== false && $lines[$i + 1][0] !== '#');
            if ($isHeading) {
                if ($cur) {
                    $cols[] = $cur;
                }
                $cur = ['title' => trim(ltrim($line, "# \t")), 'links' => []];
                continue;
            }
            if (!$cur) {
                $cur = ['title' => '', 'links' => []];
            }
            $cur['links'] = array_merge($cur['links'], $this->dkParseLinks($line));
        }
        if ($cur) {
            $cols[] = $cur;
        }
        return array_values(array_filter($cols, fn ($c) => $c['links']));
    }

    /** "network | URL" per line, mapped to an inline SVG icon. */
    private function dkParseSocial(string $text): array
    {
        $icons = [
            'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
            'instagram' => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>',
            'youtube' => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
            'linkedin' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/>',
            'x' => '<path d="m13.84 10.45 7.23-7.81h-1.75l-6.27 6.77-5.06-6.77H2.05l7.72 10.32L2 21.35h1.75l6.8-7.35 5.5 7.35H22l-8.16-10.91ZM4.62 3.93h2.73l12.07 16.14h-2.73L4.62 3.93Z"/>',
            'whatsapp' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
            'telegram' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
            'tiktok' => '<path d="M12.43 2.1c1.08-.02 2.16 0 3.23-.02.07 1.26.52 2.55 1.45 3.45.93.92 2.23 1.34 3.51 1.48v3.33c-1.19-.04-2.39-.29-3.47-.8-.47-.21-.91-.49-1.34-.77 0 2.41 0 4.83-.02 7.23a6.35 6.35 0 0 1-1.12 3.26c-1.08 1.59-2.96 2.62-4.89 2.65-1.18.07-2.36-.26-3.37-.85-1.67-.98-2.84-2.79-3.02-4.72-.02-.41-.02-.83 0-1.23.15-1.57.93-3.08 2.13-4.1 1.37-1.19 3.29-1.76 5.08-1.42.02 1.22-.03 2.45-.03 3.67-.82-.26-1.78-.19-2.5.31-.52.34-.92.86-1.12 1.45-.17.42-.12.88-.12 1.33.2 1.36 1.5 2.5 2.89 2.37.93 0 1.81-.55 2.29-1.33.16-.27.33-.55.34-.88.08-1.48.05-2.95.06-4.43 0-3.33 0-6.65.02-9.98Z"/>',
            'email' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
            'website' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
        ];
        $alias = ['twitter' => 'x', 'mail' => 'email', 'web' => 'website', 'wa' => 'whatsapp', 'yt' => 'youtube', 'ig' => 'instagram', 'fb' => 'facebook'];
        $out = [];
        foreach ($this->dkParseLinks($text) as $l) {
            $k = strtolower($l['label']);
            $k = $alias[$k] ?? $k;
            if (isset($icons[$k]) && $l['url'] !== '') {
                $out[] = ['name' => ucfirst($k), 'url' => $l['url'], 'svg' => $icons[$k]];
            }
        }
        return $out;
    }
    
    
    /** Gambar unggulan: sampul artikel, lalu sampul terbitan, lalu sampul jurnal. */
    private function dkFeaturedImage($s, array $j): ?string
    {
        $pub = $s->getCurrentPublication();
        if (!$pub) {
            return null;
        }
        $url = (string) $this->dkTry(fn () => $pub->getLocalizedCoverImageUrl((int) $s->getData('contextId')));
        if ($url !== '') {
            return $url;
        }
        $iid = (int) $pub->getData('issueId');
        if ($iid) {
            $iss = $this->dkTry(fn () => Repo::issue()->get($iid));
            $u = $iss ? (string) $this->dkTry(fn () => $iss->getLocalizedCoverImageUrl()) : '';
            if ($u !== '') {
                return $u;
            }
        }
        return $j['thumb'] ?? null;
    }

    /* ------------------------------------------------------------------
     * Publisher home page cards (recent / highly accessed)
     * ---------------------------------------------------------------- */

    private function dkArticleCard($request, $s, array $byId, array &$secCache): ?array
    {
        $pub = $s->getCurrentPublication();
        $j = $byId[$s->getData('contextId')] ?? null;
        if (!$pub || !$j) {
            return null;
        }
        $secId = (int) $pub->getData('sectionId');
        if ($secId && !isset($secCache[$secId])) {
            $secCache[$secId] = (string) $this->dkTry(fn () => Repo::section()->get($secId)->getLocalizedTitle());
        }
        $pages = trim((string) $pub->getData('pages'));
        $count = null;
        if (preg_match('/^(\d+)\s*[-–—]\s*(\d+)$/u', $pages, $m) && (int) $m[2] >= (int) $m[1]) {
            $count = (int) $m[2] - (int) $m[1] + 1;
        }
        return [
            'title' => (string) $pub->getLocalizedTitle(null, 'html'),
            'authors' => $this->dkShortAuthors($pub),
            'abstract' => $this->dkSnippet($pub->getLocalizedData('abstract'), 190),
            'journal' => $j['name'],
            'journalUrl' => $request->url($j['path']),
            'oa' => $j['oa'],
            'section' => $secId ? ($secCache[$secId] ?? '') : '',
            'pages' => $count,
            'date' => $pub->getData('datePublished'),
            'url' => $request->url($j['path'], 'article', 'view', [$s->getBestId()]),
        ];
    }

    /** Articles with the most abstract views across all journals (cached for one hour). */
    private function dkHighlyAccessed($request, array $byId, int $limit, array &$secCache): array
    {
        if ($limit <= 0) {
            return [];
        }
        $rows = null;
        $cache = $this->dkTry(fn () => $this->getSetting(0, 'dkHighCache'));
        if (is_string($cache) && $cache !== '') {
            $c = json_decode($cache, true);
            if (is_array($c) && ($c['t'] ?? 0) > time() - 3600 && ($c['n'] ?? 0) >= $limit) {
                $rows = $c['rows'];
            }
        }
        if ($rows === null) {
            $db = \Illuminate\Support\Facades\DB::class;
            $viewType = constant(\PKP\core\PKPApplication::class . '::ASSOC_TYPE_SUBMISSION');
            $res = $db::table('metrics_submission')->where('assoc_type', $viewType)
                ->select('submission_id')->selectRaw('SUM(metric) AS m')
                ->groupBy('submission_id')->orderByDesc('m')->limit($limit * 5)->get();
            $rows = [];
            foreach ($res as $r) {
                $rows[] = [(int) $r->submission_id, (int) $r->m];
            }
            $this->dkTry(fn () => $this->updateSetting(0, 'dkHighCache', json_encode(['t' => time(), 'n' => $limit, 'rows' => $rows]), 'string'));
        }
        $dec = strpos((string) Locale::getLocale(), 'id') === 0 ? '.' : ',';
        $out = [];
        foreach ($rows as [$id, $views]) {
            $s = $this->dkTry(fn () => Repo::submission()->get($id));
            if (!$s || (int) $s->getData('status') !== \APP\submission\Submission::STATUS_PUBLISHED) {
                continue;
            }
            $card = $this->dkArticleCard($request, $s, $byId, $secCache);
            if ($card) {
                $card['views'] = number_format($views, 0, '', $dec);
                $out[] = $card;
            }
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }
    
        /** "Nama", "Nama A & Nama B", atau "Nama A dkk" (tiga penulis atau lebih). */
    private function dkShortAuthors($pub): string
    {
        $names = [];
        foreach ($pub->getData('authors') ?: [] as $a) {
            $n = trim((string) $a->getFullName());
            if ($n !== '') {
                $names[] = $n;
            }
        }
        $c = count($names);
        if ($c === 0) {
            return '';
        }
        if ($c === 1) {
            return $names[0];
        }
        if ($c === 2) {
            return $names[0] . ' & ' . $names[1];
        }
        return $names[0] . ' dkk';
    }

    /** Accent colour of another journal (its OJS base colour), for cards on the publisher page. */
    private function dkJournalColor(int $journalId, string $fallback): string
    {
        $c = $this->dkTry(fn () => $this->getSetting($journalId, 'baseColour'));
        if (!is_string($c) || !preg_match('/^#[0-9a-fA-F]{6}$/', $c)) {
            $parent = $this->dkTry(fn () => \PKP\plugins\PluginRegistry::getPlugin('themes', 'defaultthemeplugin'));
            $c = $parent ? $this->dkTry(fn () => $parent->getSetting($journalId, 'baseColour')) : null;
        }
        return (is_string($c) && preg_match('/^#[0-9a-fA-F]{6}$/', $c)) ? strtolower($c) : $fallback;
    }
    /* ------------------------------------------------------------------
     * Journal pages: current issue / issue view, archive, home (data is prepared at render time)
     * ---------------------------------------------------------------- */

    /** {call_hook name="Diklinko::IssueData" limit=N}: issue header, sections with article cards, announcements. */
    public function dkHookIssue($hookName, $args)
    {
        $params = is_array($args[0] ?? null) ? $args[0] : [];
        $v = $args[1];
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $limit = isset($params['limit']) ? (int) $params['limit'] : 0;
        $this->dkGuard('issue', fn () => $this->dkIssueData($v, $request, $context, $limit));
        $this->dkGuard('news', fn () => $this->dkNewsData($v, $request));
        $this->dkDebug(PKPTemplateManager::getManager($request), $request);
        return false;
    }

    /** {call_hook name="Diklinko::ArchiveData"}: issues grouped by volume. */
    public function dkHookArchive($hookName, $args)
    {
        $v = $args[1];
        $request = Application::get()->getRequest();
        $this->dkGuard('archive', fn () => $this->dkArchiveData($v, $request));
        $this->dkDebug(PKPTemplateManager::getManager($request), $request);
        return false;
    }

    private function dkIssueLabel($issue): string
    {
        $parts = [];
        if (trim((string) $issue->getVolume()) !== '') {
            $parts[] = 'Vol. ' . trim((string) $issue->getVolume());
        }
        if (trim((string) $issue->getNumber()) !== '') {
            $parts[] = 'No. ' . trim((string) $issue->getNumber());
        }
        $label = implode(' ', $parts);
        if (trim((string) $issue->getYear()) !== '') {
            $label .= ($label !== '' ? ' ' : '') . '(' . trim((string) $issue->getYear()) . ')';
        }
        return $label !== '' ? $label : (string) $issue->getIssueIdentification();
    }

    private function dkIssueData($v, $request, $context, int $limit): void
    {
        $v->assign(['dkIssue' => null, 'dkSections' => []]);
        $issue = $v->getTemplateVars('issue');
        if (!$issue || !$context) {
            return;
        }
        $doiObj = $this->dkTry(fn () => $issue->getData('doiObject'));
        $doi = $doiObj ? $doiObj->getData('doi') : $this->dkTry(fn () => $issue->getStoredPubId('doi'));
        $sections = [];
        $total = 0;
        foreach ($v->getTemplateVars('publishedSubmissions') ?: [] as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $title = trim((string) ($sec['title'] ?? ''));
            $cards = [];
            foreach ($sec['articles'] ?? [] as $a) {
                if ($limit > 0 && $total >= $limit) {
                    break;
                }
                $card = $this->dkTry(fn () => $this->dkIssueArticle($request, $context, $a, $title));
                if ($card) {
                    $cards[] = $card;
                    $total++;
                }
            }
            if ($cards) {
                $sections[] = ['id' => 'sec-' . (count($sections) + 1), 'title' => $title, 'cards' => $cards];
            }
            if ($limit > 0 && $total >= $limit) {
                break;
            }
        }
                $galleys = [];
        foreach ($v->getTemplateVars('issueGalleys') ?: [] as $g) {
            $remote = (string) $this->dkTry(fn () => $g->getRemoteUrl());
            $galleys[] = [
                'label' => (string) ($this->dkTry(fn () => $g->getGalleyLabel()) ?: 'Galley'),
                'url' => $remote !== '' ? $remote : $request->url(null, 'issue', 'view', [$issue->getBestIssueId(), $g->getBestGalleyId()]),
                'pdf' => (bool) $this->dkTry(fn () => $g->isPdfGalley()),
            ];
        }
        $count = 0;
        foreach ($v->getTemplateVars('publishedSubmissions') ?: [] as $sec) {
            $count += is_array($sec) ? count($sec['articles'] ?? []) : 0;
        }
        $v->assign('dkIssue', [
            'obj' => $issue,
            'label' => $this->dkIssueLabel($issue),
            'series' => trim((string) $this->dkTry(fn () => $issue->getLocalizedTitle())),
            'cover' => (string) $this->dkTry(fn () => $issue->getLocalizedCoverImageUrl()),
            'coverAlt' => (string) $this->dkTry(fn () => $issue->getLocalizedCoverImageAltText()),
            'desc' => (string) $this->dkTry(fn () => $issue->getLocalizedDescription()),
            'date' => $issue->getDatePublished(),
            'doi' => $doi,
            'doiUrl' => $doi ? 'https://doi.org/' . $doi : null,
            'count' => $count,
            'url' => $request->url(null, 'issue', 'view', [$issue->getBestIssueId()]),
            'archive' => $request->url(null, 'issue', 'archive'),
            'galleys' => $galleys,
        ]);
        $v->assign('dkSections', $sections);
    }

    private function dkIssueArticle($request, $context, $a, string $section): ?array
    {
        $pub = $a->getCurrentPublication();
        if (!$pub) {
            return null;
        }
                $galleys = [];
        foreach ($pub->getData('galleys') ?: [] as $g) {
            if (strpos((string) $this->dkTry(fn () => $g->getFileType()), 'image/') === 0) {
                continue;
            }
            $label = (string) ($this->dkTry(fn () => $g->getGalleyLabel()) ?: $this->dkTry(fn () => $g->getLabel()) ?: 'Galley');
            $remote = (string) $this->dkTry(fn () => $g->getRemoteUrl());
            $galleys[] = [
                'label' => $label,
                'url' => $remote !== '' ? $remote : $request->url(null, 'article', 'view', [$a->getBestId(), $g->getBestGalleyId()]),
                'pdf' => (bool) $this->dkTry(fn () => $g->isPdfGalley()),
            ];
        }
        $doiObj = $this->dkTry(fn () => $pub->getData('doiObject'));
        $doi = $doiObj ? $doiObj->getData('doi') : null;
        $pages = trim((string) $pub->getData('pages'));
        return [
            'title' => (string) $pub->getLocalizedTitle(null, 'html'),
            'url' => $request->url(null, 'article', 'view', [$a->getBestId()]),
            'authors' => (string) $pub->getShortAuthorString(),
            'abstract' => $this->dkSnippet($pub->getLocalizedData('abstract'), 220),
            'pages' => $pages,
            'date' => $pub->getData('datePublished'),
            'doi' => $doi,
            'doiUrl' => $doi ? 'https://doi.org/' . $doi : null,
            'section' => $section,
            'oa' => (int) $context->getData('publishingMode') === 0,
            'galleys' => $galleys,
        ];
    }

    private function dkNewsData($v, $request): void
    {
        $news = [];
        foreach ($v->getTemplateVars('announcements') ?: [] as $an) {
            $short = (string) $this->dkTry(fn () => $an->getLocalizedDescriptionShort());
            $desc = $short !== '' ? $short : (string) $this->dkTry(fn () => $an->getLocalizedDescription());
            $news[] = [
                'title' => (string) $an->getLocalizedTitle(),
                'date' => $an->getDatePosted(),
                'text' => $this->dkSnippet($desc, 170),
                'url' => $request->url(null, 'announcement', 'view', [$an->getId()]),
            ];
        }
        $v->assign('dkNews', $news);
        $v->assign('dkNewsUrl', $request->url(null, 'announcement'));
    }

        private function dkArchiveData($v, $request): void
    {
        $context = $request->getContext();
        $counts = $context ? ($this->dkGuard('icounts', fn () => $this->dkIssueCounts((int) $context->getId())) ?: []) : [];
        $groups = [];
        $latest = null;
        $first = null;
        foreach ($v->getTemplateVars('issues') ?: [] as $issue) {
            $vol = trim((string) $issue->getVolume());
            $year = trim((string) $issue->getYear());
            $key = $vol !== '' ? 'v' . $vol . '|' . $year : 'y' . $year;
            if (!isset($groups[$key])) {
                $title = $vol !== '' ? (string) __('plugins.themes.diklinko.volume') . ' ' . $vol : ($year !== '' ? $year : (string) __('plugins.themes.diklinko.issues'));
                $groups[$key] = ['id' => 'vol-' . (count($groups) + 1), 'title' => $title, 'year' => $vol !== '' ? $year : '', 'issues' => [], 'articles' => 0];
            }
            $n = (int) ($counts[(int) $issue->getId()] ?? 0);
            $item = [
                'url' => $request->url(null, 'issue', 'view', [$issue->getBestIssueId()]),
                'label' => $this->dkIssueLabel($issue),
                'number' => trim((string) $issue->getNumber()),
                'series' => trim((string) $this->dkTry(fn () => $issue->getLocalizedTitle())),
                'cover' => (string) $this->dkTry(fn () => $issue->getLocalizedCoverImageUrl()),
                'date' => $issue->getDatePublished(),
                'count' => $n,
                'current' => (bool) $this->dkTry(fn () => $issue->getCurrent()),
            ];
            if ($first === null) {
                $first = $item;
            }
            if ($item['current'] && $latest === null) {
                $latest = $item;
            }
            $groups[$key]['issues'][] = $item;
            $groups[$key]['articles'] += $n;
        }
        $v->assign('dkVolumes', array_values($groups));

        $side = ['journal' => null, 'latest' => $latest ?: $first, 'submit' => null];
        if ($context) {
            $side['journal'] = $this->dkGuard('jinfo', fn () => $this->dkJournalInfo($request, $context));
            $side['submit'] = $context->getData('disableSubmissions') ? null : (string) $request->url(null, 'submission', 'wizard');
        }
        $v->assign('dkArch', $side);
    }

    /** Jumlah artikel terbit per terbitan (id => jumlah), disimpan 1 jam. */
    private function dkIssueCounts(int $cid): array
    {
        $cache = $this->dkTry(fn () => $this->getSetting($cid, 'dkIssueCountCache'));
        if (is_string($cache) && $cache !== '') {
            $c = json_decode($cache, true);
            if (is_array($c) && ($c['t'] ?? 0) > time() - 3600 && is_array($c['n'] ?? null)) {
                return $c['n'];
            }
        }
        $issues = $this->dkTry(fn () => Repo::issue()->getCollector()
            ->filterByContextIds([$cid])
            ->filterByPublished(true)
            ->getMany());
        $n = [];
        foreach ($issues ?: [] as $is) {
            $iid = (int) $is->getId();
            $n[$iid] = (int) $this->dkTry(fn () => Repo::submission()->getCollector()
                ->filterByContextIds([$cid])
                ->filterByIssueIds([$iid])
                ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
                ->getCount());
        }
        $this->dkTry(fn () => $this->updateSetting($cid, 'dkIssueCountCache', json_encode(['t' => time(), 'n' => $n]), 'string'));
        return $n;
    }

    /** Splits galleys into [non-image galleys, image galleys]; image galleys become "Article Figures". */
    private function dkSplitGalleys($galleys): array
    {
        $files = [];
        $images = [];
        foreach ($galleys as $g) {
            $type = (string) $this->dkTry(fn () => $g->getFileType());
            if (strpos($type, 'image/') === 0) {
                $images[] = $g;
            } else {
                $files[] = $g;
            }
        }
        return [$files, $images];
    }

    /**
     * Figures for the sidebar: (1) galleys that are images (uploaded as an image galley, with the
     * metadata typed in the upload form), (2) images that belong to an HTML galley.
     */
    private function dkFigures($request, $submission, $galleys): array
    {
        $out = [];
        $htmlDone = false;
        foreach ($galleys as $galley) {
            $type = (string) $this->dkTry(fn () => $galley->getFileType());
            if (strpos($type, 'image/') === 0) {
                $file = $this->dkTry(fn () => $galley->getFile());
                if (!$file && $galley->getData('submissionFileId')) {
                    $file = $this->dkTry(fn () => Repo::submissionFile()->get((int) $galley->getData('submissionFileId')));
                }
                $url = $request->url(null, 'article', 'download', [$submission->getBestId(), $galley->getBestGalleyId()]);
                $out[] = $this->dkFigureItem(count($out) + 1, $url, $file);
            } elseif ($type === 'text/html' && !$htmlDone && $galley->getData('submissionFileId')) {
                $htmlDone = true;
                $files = Repo::submissionFile()->getCollector()
                    ->filterByAssoc(\PKP\core\PKPApplication::ASSOC_TYPE_SUBMISSION_FILE, [$galley->getData('submissionFileId')])
                    ->filterBySubmissionIds([$submission->getId()])
                    ->includeDependentFiles()
                    ->getMany();
                foreach ($files as $f) {
                    if (strpos((string) $f->getData('mimetype'), 'image/') !== 0) {
                        continue;
                    }
                    $url = $request->url(null, 'article', 'download', [$submission->getBestId(), $galley->getBestGalleyId(), $f->getId()]);
                    $out[] = $this->dkFigureItem(count($out) + 1, $url, $f);
                }
            }
            if (count($out) >= 24) {
                break;
            }
        }
        $this->dkNotes[] = 'figures=' . count($out);
        return array_slice($out, 0, 24);
    }

    /** One figure: title, caption and the optional details typed in OJS ("Upload file" form). */
    private function dkFigureItem(int $n, string $url, $file): array
    {
        $loc = function ($k) use ($file) {
            return $file ? trim((string) $this->dkTry(fn () => $file->getLocalizedData($k))) : '';
        };
        $name = $loc('name');
        $desc = $loc('description');
        $title = (string) __('plugins.themes.diklinko.figure') . ' ' . $n;

        $details = [];
        if ($name !== '' && $desc !== '') {
            $details[] = [(string) __('plugins.themes.diklinko.fd.name'), $name];
        }
        foreach ([['creator', 'creator'], ['publisher', 'publisher'], ['source', 'source'], ['subject', 'subject'], ['sponsor', 'contributor']] as [$field, $label]) {
            $val = $loc($field);
            if ($val !== '') {
                $details[] = [(string) __('plugins.themes.diklinko.fd.' . $label), $val];
            }
        }
        $date = $file ? trim((string) $this->dkTry(fn () => $file->getData('dateCreated'))) : '';
        if ($date !== '') {
            $ts = strtotime($date);
            $details[] = [(string) __('plugins.themes.diklinko.fd.date'), $ts ? date('Y-m-d', $ts) : $date];
        }
        $lang = $file ? trim((string) $this->dkTry(fn () => $file->getData('language'))) : '';
        if ($lang !== '') {
            $details[] = [(string) __('plugins.themes.diklinko.fd.language'), $lang];
        }

        $caption = $desc !== '' ? $desc : $name;
        $data = ['src' => $url, 'title' => $title, 'caption' => $caption, 'details' => $details];
        return [
            'n' => $n,
            'src' => $url,
            'title' => $title,
            'name' => $name,
            'caption' => $caption,
            'details' => $details,
            'json' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ];
    }

    private function dkRelated($request, $context, $submission, $sectionId): array
    {
        $collector = Repo::submission()->getCollector()
            ->filterByContextIds([$context->getId()])
            ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
            ->orderBy(\PKP\submission\Collector::ORDERBY_DATE_PUBLISHED, \PKP\submission\Collector::ORDER_DIR_DESC)
            ->limit(8);
        if ($sectionId) {
            $collector->filterBySectionIds([$sectionId]);
        }
        $journal = $context->getLocalizedData('acronym') ?: $context->getLocalizedName();
        $out = [];
        foreach ($collector->getMany() as $s) {
            if ($s->getId() == $submission->getId()) {
                continue;
            }
            $pub = $s->getCurrentPublication();
            if (!$pub) {
                continue;
            }
            $out[] = [
                'title' => (string) $pub->getLocalizedTitle(null, 'html'),
                'authors' => (string) $pub->getShortAuthorString(),
                'journal' => (string) $journal,
                'date' => $pub->getData('datePublished'),
                'url' => $request->url(null, 'article', 'view', [$s->getBestId()]),
            ];
            if (count($out) >= 3) {
                break;
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------
     * SEO: description, canonical, Open Graph, JSON-LD
     * ---------------------------------------------------------------- */

    /** {call_hook name="Diklinko::HomeData"}: counters, latest and most viewed articles of this journal. */
    public function dkHookHome($hookName, $args)
    {
        $v = $args[1];
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $this->dkGuard('home', fn () => $this->dkHomeData($v, $request, $context));
        $this->dkDebug(PKPTemplateManager::getManager($request), $request);
        return false;
    }

    private function dkHomeData($v, $request, $context): void
    {
        $v->assign(['dkHome' => null, 'dkHLatest' => [], 'dkHViewed' => [], 'dkAbout' => null, 'dkHIssues' => []]);
        if (!$context) {
            return;
        }
        $cid = (int) $context->getId();
        $byId = [$cid => [
            'name' => (string) $context->getLocalizedName(),
            'path' => $context->getPath(),
            'oa' => (int) $context->getData('publishingMode') === 0,
        ]];
        $secCache = [];
        $dec = strpos((string) Locale::getLocale(), 'id') === 0 ? '.' : ',';
        $fmt = fn ($n) => number_format((int) $n, 0, '', $dec);

        // Counters and ranking: computed at most once per hour
        $stats = null;
        $cache = $this->dkTry(fn () => $this->getSetting($cid, 'dkHomeCache'));
        if (is_string($cache) && $cache !== '') {
            $c = json_decode($cache, true);
            if (is_array($c) && ($c['t'] ?? 0) > time() - 3600) {
                $stats = $c;
            }
        }
        if ($stats === null) {
            $fresh = $this->dkGuard('home-stats', fn () => $this->dkHomeStats($cid));
            if ($fresh) {
                $fresh['t'] = time();
                $this->dkTry(fn () => $this->updateSetting($cid, 'dkHomeCache', json_encode($fresh), 'string'));
                $stats = $fresh;
            } else {
                $stats = ['articles' => 0, 'issues' => 0, 'views' => 0, 'downloads' => 0, 'top' => []];
            }
        }

        $kpis = [];
        foreach ([['articles', 'statArticles'], ['issues', 'issues'], ['views', 'views'], ['downloads', 'downloads']] as [$k, $lk]) {
            if (($stats[$k] ?? 0) > 0) {
                $kpis[] = ['v' => $fmt($stats[$k]), 'l' => (string) __('plugins.themes.diklinko.' . $lk)];
            }
        }

        // Latest articles of this journal
        $latest = [];
        $subs = $this->dkTry(fn () => Repo::submission()->getCollector()
            ->filterByContextIds([$cid])
            ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
            ->orderBy(\PKP\submission\Collector::ORDERBY_DATE_PUBLISHED, \PKP\submission\Collector::ORDER_DIR_DESC)
            ->limit(6)->getMany());
        foreach ($subs ?: [] as $s) {
            $card = $this->dkArticleCard($request, $s, $byId, $secCache);
            if ($card) {
                $latest[] = $card;
            }
        }

        // Most viewed articles (only those with at least one view)
        $viewed = [];
        foreach ($stats['top'] ?? [] as [$id, $views]) {
            $s = $this->dkTry(fn () => Repo::submission()->get((int) $id));
            if (!$s || (int) $s->getData('status') !== \APP\submission\Submission::STATUS_PUBLISHED || (int) $s->getData('contextId') !== $cid) {
                continue;
            }
            $card = $this->dkArticleCard($request, $s, $byId, $secCache);
            if ($card && $views > 0) {
                $card['views'] = $fmt($views);
                $viewed[] = $card;
            }
            if (count($viewed) >= 6) {
                break;
            }
        }

        $v->assign('dkHome', [
            'kpis' => $kpis,
            'eissn' => (string) $context->getData('onlineIssn'),
            'pissn' => (string) $context->getData('printIssn'),
            'publisher' => (string) $context->getData('publisherInstitution'),
            'oa' => (int) $context->getData('publishingMode') === 0,
            'badges' => $this->dkBadges($this->dkTry(fn () => $this->getOption('dkIndexing'))),
            'submit' => $context->getData('disableSubmissions') ? null : $request->url(null, 'submission', 'wizard'),
        ]);
        $v->assign('dkHLatest', $latest);
        $v->assign('dkHViewed', $viewed);
        $v->assign('dkAbout', $this->dkGuard('about', fn () => $this->dkAboutData($request, $context)));
        $v->assign('dkHIssues', $this->dkGuard('hissues', fn () => $this->dkHomeIssues($request, $cid)) ?: []);
        $this->dkNotes[] = 'home: latest=' . count($latest) . ' viewed=' . count($viewed);
    }
    
    
        /** Beranda jurnal: teks tentang jurnal, Ketua Editor, logo kerja sama. */
        /** Beranda jurnal: Journal Summary, Ketua Editor, HTML kerja sama. */
    private function dkAboutData($request, $context): array
    {
        return [
            'text' => (string) $context->getLocalizedData('description'),
            'eic' => $this->dkGuard('eic', fn () => $this->dkChiefEditor($request, $context)),
            'partnersHtml' => trim((string) $this->getOption('dkPartnersHtml')),
            'masthead' => (string) $request->url(null, 'about', 'editorialMasthead'),
        ];
    }


    /** Pengguna pertama pada peran Ketua Editor (nama peran diatur di opsi tema). */
        /** Pengguna pertama pada peran dengan Abbreviation tertentu (bawaan: EIC). */
    private function dkChiefEditor($request, $context): ?array
    {
        $db = \Illuminate\Support\Facades\DB::class;
        $norm = fn ($s) => preg_replace('/[\s\-_.]+/u', '', mb_strtolower(trim((string) $s)));
        $want = $norm($this->getOption('dkEicGroup') ?: 'EIC');
        $rows = $db::table('user_groups as g')
            ->join('user_group_settings as s', 's.user_group_id', '=', 'g.user_group_id')
            ->where('g.context_id', (int) $context->getId())
            ->where('s.setting_name', 'abbrev')
            ->get(['g.user_group_id', 's.setting_value']);
        $groupIds = [];
        $seen = [];
        foreach ($rows as $r) {
            $seen[] = (string) $r->setting_value;
            if ($norm($r->setting_value) === $want) {
                $groupIds[(int) $r->user_group_id] = (int) $r->user_group_id;
            }
        }
        if (!$groupIds) {
            $this->dkNotes[] = 'eic: abbrev not found, seen=[' . implode(',', $seen) . ']';
            return null;
        }
                $user = null;
        $now = date('Y-m-d H:i:s');
        $members = $db::table('user_user_groups')->whereIn('user_group_id', $groupIds)->get();
        $ids = [];
        foreach ($members as $m) {
            $end = $m->date_end ?? null;
            $start = $m->date_start ?? null;
            if (($end && $end < $now) || ($start && $start > $now)) {
                continue; // keanggotaan sudah berakhir atau belum dimulai
            }
            $ids[(int) $m->user_id] = true;
        }
        $ids = array_keys($ids);
        sort($ids);
        foreach ($ids as $uid) {
            $u = $this->dkTry(fn () => Repo::user()->get((int) $uid, true));
            if ($u && !$u->getData('disabled')) {
                $user = $u;
                break;
            }
        }
        if (!$user) {
            $this->dkNotes[] = 'eic: group found, no active user';
            return null;
        }
        $name = trim((string) $user->getFullName());
        $aff = $this->dkTry(fn () => $user->getLocalizedData('affiliation'));
        return [
            'name' => $name,
            'aff' => is_string($aff) ? $aff : '',
            'photo' => $this->dkUserPhoto($user, $request),
            'initial' => $this->dkInitials($name),
        ];
    }
    
        /** Terbitan terbaru untuk beranda jurnal: sampul, label, tanggal, jumlah artikel. */
    private function dkHomeIssues($request, int $cid, int $limit = 4): array
    {
        $issues = $this->dkTry(fn () => Repo::issue()->getCollector()
            ->filterByContextIds([$cid])
            ->filterByPublished(true)
            ->getMany());
        $list = [];
        foreach ($issues ?: [] as $is) {
            $list[] = $is;
        }
        usort($list, fn ($a, $b) => strcmp((string) $b->getDatePublished(), (string) $a->getDatePublished()));

        $out = [];
        foreach (array_slice($list, 0, $limit) as $is) {
            $count = (int) $this->dkTry(fn () => Repo::submission()->getCollector()
                ->filterByContextIds([$cid])
                ->filterByIssueIds([$is->getId()])
                ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
                ->getCount());
            $out[] = [
                'url' => $request->url(null, 'issue', 'view', [$is->getBestIssueId()]),
                'label' => $this->dkIssueLabel($is),
                'number' => trim((string) $is->getNumber()),
                'cover' => (string) $this->dkTry(fn () => $is->getLocalizedCoverImageUrl()),
                'coverAlt' => (string) $this->dkTry(fn () => $is->getLocalizedCoverImageAltText()),
                'date' => $is->getDatePublished(),
                'current' => (bool) $this->dkTry(fn () => $is->getCurrent()),
                'count' => $count,
            ];
        }
        return $out;
    }
    
    /** Totals for one journal: published articles, issues, views, downloads and the top viewed article ids. */
    private function dkHomeStats(int $cid): array
    {
        $db = \Illuminate\Support\Facades\DB::class;
        $app = \PKP\core\PKPApplication::class;
        $viewType = constant($app . '::ASSOC_TYPE_SUBMISSION');
        $dlTypes = [constant($app . '::ASSOC_TYPE_SUBMISSION_FILE')];
        if (defined($app . '::ASSOC_TYPE_SUBMISSION_FILE_COUNTER_SERIES')) {
            $dlTypes[] = constant($app . '::ASSOC_TYPE_SUBMISSION_FILE_COUNTER_SERIES');
        }
        $base = fn () => $db::table('metrics_submission as m')
            ->join('submissions as s', 's.submission_id', '=', 'm.submission_id')
            ->where('s.context_id', $cid);

        $views = (int) $base()->where('m.assoc_type', $viewType)->sum('m.metric');
        $downloads = (int) $base()->whereIn('m.assoc_type', $dlTypes)->sum('m.metric');
        $top = [];
        $rows = $base()->where('m.assoc_type', $viewType)
            ->select('m.submission_id')->selectRaw('SUM(m.metric) AS mt')
            ->groupBy('m.submission_id')->orderByDesc('mt')->limit(20)->get();
        foreach ($rows as $r) {
            $top[] = [(int) $r->submission_id, (int) $r->mt];
        }
        $articles = (int) $this->dkTry(fn () => Repo::submission()->getCollector()
            ->filterByContextIds([$cid])
            ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
            ->getCount());
        $issues = (int) $this->dkTry(fn () => Repo::issue()->getCollector()
            ->filterByContextIds([$cid])
            ->filterByPublished(true)
            ->getCount());
        return ['articles' => $articles, 'issues' => $issues, 'views' => $views, 'downloads' => $downloads, 'top' => $top];
    }
    
    
    
    
    
    private function dkSeo($v, $tm, $template, $request, $context)
    {
        $info = $this->dkGuard('seo-info', fn () => $this->dkSeoInfo($v, $template, $request, $context)) ?: [];
        if (!$info) {
            return;
        }
        // Each piece is isolated: one failing piece must not remove the others.
        $this->dkGuard('seo-meta', fn () => $this->dkSeoMeta($v, $tm, $template, $info));
        $this->dkGuard('seo-og', fn () => $this->dkSeoOg($tm, $request, $context, $info));
        $this->dkGuard('seo-jsonld', fn () => $this->dkJsonLd($v, $tm, $template, $request, $context, $info));
    }

    /** Title, description, URL, dates, image for the current page. */
    private function dkSeoInfo($v, $template, $request, $context): array
    {
        $siteName = $context ? (string) $context->getLocalizedName() : (string) $request->getSite()->getLocalizedTitle();
        $ctxDesc = $context ? $this->dkSnippet($context->getLocalizedData('searchDescription') ?: $context->getLocalizedData('description')) : '';
        $info = [
            'site' => $siteName,
            'url' => strtok($request->getCompleteUrl(), '?'),
            'title' => (string) ($v->getTemplateVars('pageTitleTranslated') ?: ''),
            'desc' => '',
            'type' => 'website',
            'image' => '',
            'published' => null,
            'modified' => null,
            'extra' => [],
            'robots' => '',
        ];
        if ($info['title'] === '' && $v->getTemplateVars('pageTitle')) {
            $info['title'] = (string) __($v->getTemplateVars('pageTitle'));
        }

        if ($template === 'frontend/pages/article.tpl') {
            $article = $v->getTemplateVars('article');
            $pub = $v->getTemplateVars('publication');
            if ($article && $pub) {
                $info['type'] = 'article';
                $info['title'] = trim(strip_tags((string) $pub->getLocalizedTitle(null, 'html')));
                // Meta description: abstract only, cut automatically at a word boundary (max ~158 chars)
                $info['desc'] = $this->dkSnippet($pub->getLocalizedData('abstract')) ?: $ctxDesc;
                $info['url'] = $request->url(null, 'article', 'view', [$article->getBestId()]);
                $info['published'] = $pub->getData('datePublished') ?: null;
                $info['modified'] = $pub->getData('lastModified') ?: $info['published'];
                $info['robots'] = 'index,follow,max-image-preview:large,max-snippet:-1';
                if ($context) {
                    $info['image'] = (string) $this->dkTry(fn () => $pub->getLocalizedCoverImageUrl($context->getId()));
                }
                if (!$info['image']) {
                    // 1) gambar galley pertama (URL yang sama dengan kartu Article Figures)
                    $figs = $v->getTemplateVars('dkFigures');
                    if ($figs) {
                        $info['image'] = (string) $figs[0]['src'];
                    }
                }
                if (!$info['image']) {
                    // 2) cadangan: sampul terbitan
                    $iss = $v->getTemplateVars('issue');
                    if ($iss) {
                        $info['image'] = (string) $this->dkTry(fn () => $iss->getLocalizedCoverImageUrl());
                    }
                }
                foreach ($v->getTemplateVars('dkAuthors') ?: [] as $a) {
                    $info['extra'][] = ['article:author', $a['name']];
                }
                $sec = $v->getTemplateVars('section');
                if ($sec) {
                    $info['extra'][] = ['article:section', (string) $sec->getLocalizedTitle()];
                }
            }
        } elseif ($template === 'frontend/pages/issue.tpl' && ($issue = $v->getTemplateVars('issue'))) {
            $info['title'] = (string) $issue->getIssueIdentification();
            $info['desc'] = $this->dkSnippet($issue->getLocalizedDescription()) ?: $ctxDesc;
            $info['published'] = $issue->getDatePublished() ?: null;
        } elseif ($template === 'frontend/pages/indexSite.tpl') {
            $info['title'] = $siteName;
            $info['desc'] = $this->dkSnippet($v->getTemplateVars('about')) ?: $siteName;
        } elseif ($template === 'frontend/pages/navigationMenuItemViewContent.tpl') {
            $content = (string) $v->getTemplateVars('content');
            $first = preg_match('~<p[^>]*>(.*?)</p>~is', $content, $m) ? $m[1] : $content;
            $info['desc'] = $this->dkSnippet($first) ?: $ctxDesc;
        } elseif ($template === 'frontend/pages/announcement.tpl' && ($an = $v->getTemplateVars('announcement'))) {
            $info['desc'] = $this->dkSnippet($an->getLocalizedDescriptionShort() ?: $an->getLocalizedDescription()) ?: $ctxDesc;
        } else {
            $info['desc'] = $ctxDesc;
        }
        if ($info['title'] === '') {
            $info['title'] = $siteName;
        }
        return $info;
    }

    /** <meta name="description">, canonical, dates, robots. */
    private function dkSeoMeta($v, $tm, $template, array $info)
    {
        $h = ['contexts' => 'frontend'];
        $cmDoi = $template === 'frontend/pages/article.tpl' ? $v->getTemplateVars('dkDoi') : null;
        if ($cmDoi) {
            $tm->addHeader('dkCrossmarkDoi', '<meta name="dc.identifier" content="doi:' . $this->e($cmDoi) . '">', $h);
        }
        if ($info['desc'] !== '') {
            $tm->addHeader('dkDescription', '<meta name="description" content="' . $this->e($info['desc']) . '">', $h);
            // Blank the core variable so a theme/core template cannot print a second description tag.
            $v->assign('metaSearchDescription', '');
        }
        $tm->addHeader('canonical', '<link rel="canonical" href="' . $this->e($info['url']) . '">', $h);

        $dates = '';
        if ($info['published']) {
            $dates .= '<meta name="date" content="' . date('Y-m-d', strtotime($info['published'])) . '">' . "\n";
        }
        if ($info['modified']) {
            $dates .= '<meta name="last-modified" content="' . date('Y-m-d', strtotime($info['modified'])) . '">' . "\n";
        }
        if ($info['robots']) {
            $dates .= '<meta name="robots" content="' . $this->e($info['robots']) . '">' . "\n";
        }
        if ($dates !== '') {
            $tm->addHeader('dkDates', $dates, $h);
        }
    }

    /** Open Graph + Twitter Card (+ article:* date tags). */
    private function dkSeoOg($tm, $request, $context, array $info)
    {
        $image = $info['image'];
        if (!$image && $context) {
            $image = (string) $this->dkTry(function () use ($context, $request) {
                $thumb = $context->getLocalizedData('journalThumbnail') ?: $context->getLocalizedData('pageHeaderLogoImage');
                if (is_array($thumb) && !empty($thumb['uploadName'])) {
                    return $request->getBaseUrl() . '/' . $this->dkPfm()->getContextFilesPath($context->getId()) . '/' . $thumb['uploadName'];
                }
                return '';
            });
        }
        $loc = Locale::getLocale();
        $locMap = ['en' => 'en_US', 'id' => 'id_ID'];
        $og = [
            ['og:site_name', $info['site']],
            ['og:type', $info['type']],
            ['og:title', $info['title']],
            ['og:url', $info['url']],
            ['og:locale', $locMap[$loc] ?? $loc],
        ];
        if ($info['desc'] !== '') {
            $og[] = ['og:description', $info['desc']];
        }
        if ($image) {
            $og[] = ['og:image', $image];
        }
        if ($info['type'] === 'article') {
            if ($info['published']) {
                $og[] = ['article:published_time', date('c', strtotime($info['published']))];
            }
            if ($info['modified']) {
                $og[] = ['article:modified_time', date('c', strtotime($info['modified']))];
                $og[] = ['og:updated_time', date('c', strtotime($info['modified']))];
            }
        }
        $og = array_merge($og, $info['extra']);
        $og[] = ['twitter:card', $image ? 'summary_large_image' : 'summary'];
        $og[] = ['twitter:title', $info['title']];
        if ($info['desc'] !== '') {
            $og[] = ['twitter:description', $info['desc']];
        }
        $html = '';
        foreach ($og as [$k, $val]) {
            $attr = strpos($k, 'twitter:') === 0 ? 'name' : 'property';
            $html .= '<meta ' . $attr . '="' . $k . '" content="' . $this->e($val) . '">' . "\n";
        }
        $tm->addHeader('dkOg', $html, ['contexts' => 'frontend']);
    }

    /** One JSON-LD block (@graph) per page. */
    private function dkJsonLd($v, $tm, $template, $request, $context, array $info)
    {
        if (!$context) {
            if ($template !== 'frontend/pages/indexSite.tpl') {
                return;
            }
            $home = $request->url('index');
            $loc = str_replace('_', '-', (string) Locale::getLocale());
            $items = [];
            foreach ($v->getTemplateVars('dkJournals') ?: [] as $i => $j) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $j['name'], 'url' => $j['url']];
            }
            $graph = [
                array_filter(['@type' => 'Organization', '@id' => $home . '#publisher', 'name' => $info['site'], 'url' => $home, 'description' => $info['desc']]),
                ['@type' => 'WebSite', '@id' => $home . '#website', 'name' => $info['site'], 'url' => $home, 'inLanguage' => $loc, 'publisher' => ['@id' => $home . '#publisher']],
            ];
            if ($items) {
                $graph[] = ['@type' => 'ItemList', 'name' => (string) __('plugins.themes.diklinko.journals'), 'itemListElement' => $items];
            }
            $json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            $tm->addHeader('dkJsonLd', '<script type="application/ld+json">' . $json . '</script>', ['contexts' => 'frontend']);
            return;
        }
        $loc = str_replace('_', '-', (string) Locale::getLocale());
        $home = $request->url(null, 'index');
        $site = $info['site'];

        $publisher = array_filter([
            '@type' => 'Organization',
            '@id' => $home . '#publisher',
            'name' => $context->getData('publisherInstitution') ?: $site,
            'url' => $context->getData('publisherUrl'),
        ]);
        $periodical = array_filter([
            '@type' => 'Periodical',
            '@id' => $home . '#journal',
            'name' => $site,
            'url' => $home,
            'description' => $this->dkSnippet($context->getLocalizedData('description'), 300) ?: null,
            'issn' => array_values(array_filter([$context->getData('onlineIssn'), $context->getData('printIssn')])) ?: null,
            'publisher' => ['@id' => $home . '#publisher'],
            'inLanguage' => $loc,
        ]);
        $graph = [$publisher, $periodical];
        $crumbs = [[(string) __('plugins.themes.diklinko.home'), $home]];

        if ($template === 'frontend/pages/indexJournal.tpl') {
            $graph[] = [
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'name' => $site,
                'url' => $home,
                'inLanguage' => $loc,
                'publisher' => ['@id' => $home . '#publisher'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $request->url(null, 'search', 'search') . '?query={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ];
            $crumbs = [];
        } elseif ($template === 'frontend/pages/article.tpl') {
            $article = $v->getTemplateVars('article');
            $pub = $v->getTemplateVars('publication');
            $issue = $v->getTemplateVars('issue');
            if (!$article || !$pub) {
                return;
            }
            $issueNode = null;
            if ($issue) {
                $issueNode = array_filter([
                    '@type' => 'PublicationIssue',
                    '@id' => $request->url(null, 'issue', 'view', [$issue->getBestIssueId()]) . '#issue',
                    'issueNumber' => (string) $issue->getNumber(),
                    'datePublished' => $issue->getDatePublished() ? date('Y-m-d', strtotime($issue->getDatePublished())) : null,
                    'isPartOf' => $issue->getVolume()
                        ? ['@type' => 'PublicationVolume', 'volumeNumber' => (string) $issue->getVolume(), 'isPartOf' => ['@id' => $home . '#journal']]
                        : ['@id' => $home . '#journal'],
                ]);
            }
            $authors = [];
            foreach ($v->getTemplateVars('dkAuthors') ?: [] as $a) {
                $p = ['@type' => 'Person', 'name' => $a['name']];
                if ($a['orcidUrl']) {
                    $p['sameAs'] = $a['orcidUrl'];
                }
                if (!empty($a['affList'])) {
                    $cc = $a['cc'] ?? null;
                $p['affiliation'] = array_map(fn ($n) => array_filter(['@type' => 'Organization', 'name' => $n, 'address' => $cc ? ['@type' => 'PostalAddress', 'addressCountry' => $cc] : null]), $a['affList']);
                }
                $authors[] = $p;
            }
            $editors = [];
            foreach ($v->getTemplateVars('dkEditors') ?: [] as $e) {
                $editors[] = ['@type' => 'Person', 'name' => $e['name']];
            }
            $refs = [];
            foreach (array_slice($v->getTemplateVars('dkRefs') ?: [], 0, 60) as $r) {
                $refs[] = ['@type' => 'CreativeWork', 'name' => $r['text']];
            }
            $media = [];
            foreach (array_slice($v->getTemplateVars('dkFigures') ?: [], 0, 12) as $f) {
                $media[] = array_filter(['@type' => 'ImageObject', 'contentUrl' => $f['src'], 'name' => $f['title'], 'description' => $f['caption'] ?: null]);
            }
            $doi = $v->getTemplateVars('dkDoi');
            $headline = trim(strip_tags((string) $pub->getLocalizedTitle(null, 'html')));
            $ld = array_filter([
                '@type' => 'ScholarlyArticle',
                '@id' => $info['url'] . '#article',
                'headline' => mb_substr($headline, 0, 110) ?: null,
                'name' => trim(strip_tags((string) $pub->getLocalizedFullTitle(null, 'html'))) ?: $headline,
                'description' => $info['desc'],
                'abstract' => $this->dkSnippet($pub->getLocalizedData('abstract'), 5000) ?: null,
                'url' => $info['url'],
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $info['url']],
                'inLanguage' => str_replace('_', '-', (string) ($pub->getData('locale') ?: Locale::getLocale())),
                'datePublished' => $info['published'] ? date('Y-m-d', strtotime($info['published'])) : null,
                'dateModified' => $info['modified'] ? date('Y-m-d', strtotime($info['modified'])) : null,
                'author' => $authors,
                'editor' => $editors,
                'keywords' => implode(', ', $v->getTemplateVars('dkKeywords') ?: []) ?: null,
                'articleSection' => ($sec = $v->getTemplateVars('section')) ? (string) $sec->getLocalizedTitle() : null,
                'pagination' => $pub->getData('pages') ?: null,
                'identifier' => $doi ? ['@type' => 'PropertyValue', 'propertyID' => 'DOI', 'value' => $doi] : null,
                'sameAs' => $v->getTemplateVars('dkDoiUrl'),
                'license' => $v->getTemplateVars('licenseUrl'),
                'copyrightHolder' => $v->getTemplateVars('copyrightHolder') ? ['@type' => 'Organization', 'name' => $v->getTemplateVars('copyrightHolder')] : null,
                'copyrightYear' => $v->getTemplateVars('copyrightYear') ?: null,
                'image' => $info['image'] ?: null,
                'isAccessibleForFree' => $v->getTemplateVars('dkOpenAccess') ? true : null,
                'citation' => $refs,
                'associatedMedia' => $media,
                'isPartOf' => $issueNode ?: ['@id' => $home . '#journal'],
                'publisher' => ['@id' => $home . '#publisher'],
            ]);
            $graph[] = $ld;
            $crumbs[] = [(string) __('plugins.themes.diklinko.archives'), $request->url(null, 'issue', 'archive')];
            if ($issue) {
                $crumbs[] = [(string) $issue->getIssueIdentification(), $request->url(null, 'issue', 'view', [$issue->getBestIssueId()])];
            }
            $crumbs[] = [$headline, $info['url']];
        } elseif ($template === 'frontend/pages/issue.tpl' && ($issue = $v->getTemplateVars('issue'))) {
            $graph[] = array_filter([
                '@type' => 'PublicationIssue',
                '@id' => $info['url'] . '#issue',
                'name' => $info['title'],
                'url' => $info['url'],
                'description' => $info['desc'] ?: null,
                'issueNumber' => (string) $issue->getNumber(),
                'datePublished' => $info['published'] ? date('Y-m-d', strtotime($info['published'])) : null,
                'isPartOf' => $issue->getVolume()
                    ? ['@type' => 'PublicationVolume', 'volumeNumber' => (string) $issue->getVolume(), 'isPartOf' => ['@id' => $home . '#journal']]
                    : ['@id' => $home . '#journal'],
            ]);
            $crumbs[] = [(string) __('plugins.themes.diklinko.archives'), $request->url(null, 'issue', 'archive')];
            $crumbs[] = [$info['title'], $info['url']];
        } elseif ($template === 'frontend/pages/issueArchive.tpl') {
            $graph[] = array_filter(['@type' => 'CollectionPage', 'name' => $info['title'], 'url' => $info['url'], 'isPartOf' => ['@id' => $home . '#journal'], 'inLanguage' => $loc]);
            $crumbs[] = [$info['title'], $info['url']];
        } elseif (in_array($template, ['frontend/pages/navigationMenuItemViewContent.tpl', 'frontend/pages/announcement.tpl', 'frontend/pages/announcements.tpl'], true)) {
            $graph[] = array_filter(['@type' => 'WebPage', 'name' => $info['title'], 'url' => $info['url'], 'description' => $info['desc'] ?: null, 'isPartOf' => ['@id' => $home . '#journal'], 'inLanguage' => $loc]);
            $crumbs[] = [$info['title'], $info['url']];
        } else {
            return; // no structured data for login, search, user pages, etc.
        }

        if (count($crumbs) > 1) {
            $items = [];
            foreach ($crumbs as $i => [$name, $u]) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $u];
            }
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $info['url'] . '#breadcrumb', 'itemListElement' => $items];
        }

        $json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $tm->addHeader('dkJsonLd', '<script type="application/ld+json">' . $json . '</script>', ['contexts' => 'frontend']);
    }

    /* ------------------------------------------------------------------
     * Output filter: image attributes
     * ---------------------------------------------------------------- */

    public function dkImages($source, $smarty = null)
    {
        if (!is_string($source)) {
            return $source;
        }
        $classes = [];
        $heroDone = false;
        // Fragments (e.g. menus rendered with fetch()) pass through this filter first:
        // only a full page (has <body>) may consume the bars.
        if (stripos($source, '<body') !== false) {
            if ($this->dkBar) {
                $bar = $this->dkBar;
                $n = 0;
                $source = preg_replace_callback('/<header\b[^>]*pkp_structure_head[^>]*>/i', fn ($m) => $bar . $m[0], $source, 1, $n);
                if (!$n) {
                    $source = preg_replace_callback('/<body\b[^>]*>/i', fn ($m) => $m[0] . $bar, $source, 1, $n);
                }
                if ($n) {
                    $this->dkBar = null;
                    $classes[] = 'dk-has-pubbar';
                    if ($this->dkSite) {
                        $classes[] = 'dk-site';
                    }
                    if ($this->dkJbar) {
                        $classes[] = 'dk-has-jbar';
                    }
                }
            }
            if ($this->dkHero) {
                $hero = $this->dkHero;
                $n = 0;
                $source = preg_replace_callback('/<div\b[^>]*pkp_structure_content[^>]*>/i', fn ($m) => $hero . $m[0], $source, 1, $n);
                if ($n) {
                    $this->dkHero = null;
                    $heroDone = true;
                    $classes[] = 'dk-has-hero';
                }
            }
            if ($this->dkFooter) {
                $ft = $this->dkFooter;
                $n = 0;
                $source = preg_replace_callback('/<div\b[^>]*pkp_structure_footer_wrapper[^>]*>/i', fn ($m) => $ft . $m[0], $source, 1, $n);
                if (!$n) {
                    $source = preg_replace_callback('/<\/body>/i', fn ($m) => $ft . $m[0], $source, 1, $n);
                }
                if ($n) {
                    $this->dkFooter = null;
                    $classes[] = 'dk-has-footer';
                }
            }
            if ($classes) {
                $cls = implode(' ', $classes);
                $source = preg_replace_callback('/<body\b([^>]*)>/i', function ($m) use ($cls) {
                    if (preg_match('/\sclass\s*=\s*"/i', $m[1])) {
                        return '<body' . preg_replace('/(\sclass\s*=\s*")/i', '$1' . $cls . ' ', $m[1], 1) . '>';
                    }
                    return '<body class="' . $cls . '"' . $m[1] . '>';
                }, $source, 1);
            }
        }
        if ($this->dkSite || $this->dkJbar || $heroDone) {
            $source = preg_replace('~<h1(\s[^>]*pkp_site_name[^>]*)>(.*?)</h1>~is', '<div$1>$2</div>', $source);
        }
        if (stripos($source, '<img') === false) {
            return $source;
        }
        return preg_replace_callback('/<img\b([^>]*?)\s*\/?>/i', function ($m) {
            $attrs = ' ' . $m[1];
            $isFirst = ($this->dkImgCount++ === 0);
            $get = function ($n) use ($attrs) {
                if (preg_match('/\s' . $n . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $mm)) {
                    $v = $mm[1] ?? '';
                    return ($v === '' && isset($mm[2])) ? $mm[2] : $v;
                }
                return null;
            };
            $has = fn ($n) => (bool) preg_match('/\s' . $n . '\s*=/i', $attrs);
            $src = (string) $get('src');
            $add = '';

            $alt = $get('alt');
            if ($alt === null) {
                $fn = pathinfo(parse_url($src, PHP_URL_PATH) ?: '', PATHINFO_FILENAME);
                $alt = trim(preg_replace('/[-_.]+/', ' ', urldecode($fn)));
                $t = $get('title');
                if ($t) {
                    $alt = $t;
                }
                $add .= ' alt="' . $this->e($alt) . '"';
            }
            if (!$has('title') && $alt !== '') {
                $add .= ' title="' . $this->e($alt) . '"';
            }
            if (!$has('width') && !$has('height') && $src !== '' && !preg_match('/\.svg(\?|$)|^data:/i', $src)) {
                $size = $this->dkImgSize($src);
                if ($size) {
                    $add .= ' width="' . $size[0] . '" height="' . $size[1] . '"';
                }
            }
            if (!$has('loading') && !$isFirst) {
                $add .= ' loading="lazy"';
            }
            if (!$has('decoding')) {
                $add .= ' decoding="async"';
            }
            return $add === '' ? $m[0] : '<img' . $m[1] . $add . '>';
        }, $source);
    }

    private function dkImgSize(string $src): ?array
    {
        if (isset(self::$dkSizes[$src])) {
            return self::$dkSizes[$src];
        }
        $size = null;
        try {
            $request = Application::get()->getRequest();
            $base = rtrim($request->getBaseUrl(), '/');
            $basePath = rtrim((string) parse_url($base, PHP_URL_PATH), '/');
            $rest = null;
            if (strpos($src, $base) === 0) {
                $rest = substr($src, strlen($base));
            } elseif (isset($src[0]) && $src[0] === '/' && ($basePath === '' || strpos($src, $basePath . '/') === 0)) {
                $rest = substr($src, strlen($basePath));
            }
            if ($rest !== null) {
                $rest = parse_url($rest, PHP_URL_PATH);
                $file = realpath(\PKP\core\Core::getBaseDir() . rawurldecode((string) $rest));
                if ($file && strpos($file, realpath(\PKP\core\Core::getBaseDir())) === 0 && is_file($file)) {
                    $info = @getimagesize($file);
                    if ($info && $info[0] > 0 && $info[1] > 0) {
                        $size = [$info[0], $info[1]];
                    }
                }
            }
        } catch (\Throwable $e) {
            $size = null;
        }
        return self::$dkSizes[$src] = $size;
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ---------------------------------------------------------------- */

    private function dkSnippet($html, int $max = 158): string
    {
        $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = trim((string) preg_replace('/\s+/u', ' ', $t));
        if (mb_strlen($t) <= $max) {
            return $t;
        }
        $t = mb_substr($t, 0, $max);
        $pos = mb_strrpos($t, ' ');
        if ($pos !== false && $pos > $max * 0.6) {
            $t = mb_substr($t, 0, $pos);
        }
        return rtrim($t, " ,.;:-") . '…';
    }

    private function e($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function dkTry(callable $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\themes\diklinkoTheme\DiklinkoThemePlugin', '\DiklinkoThemePlugin');
}
