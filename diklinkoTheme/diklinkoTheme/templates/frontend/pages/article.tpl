{**
 * templates/frontend/pages/article.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Article landing page: toolbar + 3 columns (contents | article | details).
 * All data (authors, editors, history, figures, related, TOC) is prepared in
 * DiklinkoThemePlugin::dkArticleData().
 *}
{call_hook name="Diklinko::ArticleData"}
{capture assign="pageTitleTranslated"}{$publication->getLocalizedTitle(null, 'html')|strip_unsafe_html}{/capture}
{include file="frontend/components/header.tpl" pageTitleTranslated=$pageTitleTranslated}

<div class="page page_article dk-page">

	<div class="dk-toolbar">
		<div class="dk-toolbar-in">
			<span class="dk-journal">{$currentContext->getLocalizedName()|escape}</span>
			<div class="dk-actions">
				{if $citation}<button type="button" class="dk-btn dk-cite-open" aria-haspopup="dialog" aria-label="{translate key="plugins.themes.diklinko.cite"}"><svg class="dk-i" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/></svg><span>{translate key="plugins.themes.diklinko.citeShort"}</span></button>{/if}
				<button type="button" class="dk-btn dk-share" aria-label="{translate key="plugins.themes.diklinko.shareShort"}" data-copied="{translate key="plugins.themes.diklinko.copied"}"><svg class="dk-i" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg><span>{translate key="plugins.themes.diklinko.shareShort"}</span></button>
				{if $dkPdfGalley}
					<span class="dk-pdf">{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$dkPdfGalley purchaseFee=$currentContext->getData('purchaseArticleFee') purchaseCurrency=$currentContext->getData('currency')}</span>
				{/if}
			</div>
		</div>
	</div>

	<div class="dk-article">

		<nav class="dk-toc" aria-label="{translate key="plugins.themes.diklinko.toc"}">
			{if $dkToc}
				<p class="dk-toc-title">{translate key="plugins.themes.diklinko.toc"}</p>
				<ul>
					{foreach $dkToc as $t}
						<li><a href="#{$t.id}">{$t.label|escape}</a></li>
					{/foreach}
				</ul>
			{/if}
		</nav>

		<article class="dk-main">
			<nav class="dk-crumbs" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				<ol>
					<li><a class="dk-home" href="{url page="index"}"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><span>{translate key="plugins.themes.diklinko.home"}</span></a></li>
					{if $issue}
						<li><a href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.archives"}</a></li>
						<li><a href="{url page="issue" op="view" path=$issue->getBestIssueId()}">{$issue->getIssueIdentification()|escape}</a></li>
					{/if}
				</ol>
			</nav>

			<header class="dk-head">
				<p class="dk-meta-top">
					{if $section}<span class="dk-chip">{$section->getLocalizedTitle()|escape}</span>{/if}
					{if $dkOpenAccess}<span class="dk-oa" role="img" aria-label="{translate key="plugins.themes.diklinko.openAccess"}" title="{translate key="plugins.themes.diklinko.openAccess"}"><svg width="18" height="18" viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M8 11V7.5a4 4 0 0 1 7.6-1.7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="11" width="15" height="10.5" rx="2.2" fill="currentColor"/><circle cx="12" cy="16" r="1.7" fill="#fff"/></svg></span>{/if}
					{if $publication->getData('datePublished')}<time datetime="{$publication->getData('datePublished')|date_format:'Y-m-d'}">{$publication->getData('datePublished')|date_format:$dateFormatLong}</time>{/if}
					{if $publication->getData('pages')}<span class="dk-pages">{translate key="plugins.themes.diklinko.pages"}: {$publication->getData('pages')|escape}</span>{/if}
				</p>

				<h1 class="dk-title">{$publication->getLocalizedTitle(null, 'html')|strip_unsafe_html}</h1>
				{if $publication->getLocalizedData('subtitle')}
					<p class="dk-subtitle">{$publication->getLocalizedData('subtitle')|escape}</p>
				{/if}

				{if $dkAuthors}
					<p class="dk-authors">
						{foreach $dkAuthors as $a}<span class="dk-author"><button type="button" class="dk-person" aria-haspopup="dialog" data-person="{$a.json|escape}">{$a.name|escape}</button>{if $a.num || $a.corr}<sup>{if $a.num}{$a.num}{/if}{if $a.num && $a.corr},{/if}{if $a.corr}*{/if}</sup>{/if}{if $a.orcidUrl}<a class="dk-orcid" href="{$a.orcidUrl|escape}" target="_blank" rel="noopener" aria-label="ORCID: {$a.name|escape}" title="ORCID"></a>{/if}</span>{if !$a@last}<span class="dk-sep">, </span>{/if}{/foreach}
					</p>
				{/if}

				{if $dkAffs}
					<div class="dk-affs" id="dk-affs">
						{foreach $dkAffs as $f}<p><sup>{$f.n}</sup> {$f.text|escape}</p>{/foreach}
					</div>
					{if $dkAffs|@count > 3}
						<button type="button" class="dk-more" hidden aria-controls="dk-affs" aria-expanded="false" data-more="{translate key="plugins.themes.diklinko.showMore"}" data-less="{translate key="plugins.themes.diklinko.showLess"}">{translate key="plugins.themes.diklinko.showMore"}</button>
					{/if}
				{/if}
				{if $dkHasCorr}<p class="dk-corr">* {translate key="plugins.themes.diklinko.corresponding"}</p>{/if}

				{if $dkDoi}
					<p class="dk-doi"><a href="{$dkDoiUrl|escape}">{$dkDoi|escape}</a></p>
				{else}
				<p class="dk-cite-line">
					<em>{$dkCite.journal|escape}</em>{if $dkCite.year} <strong>{$dkCite.year|escape}</strong>{/if}{if $dkCite.vol}, <em>{$dkCite.vol|escape}</em>{if $dkCite.num}({$dkCite.num|escape}){/if}{elseif $dkCite.num}, {$dkCite.num|escape}{/if}{if $dkCite.pages}, {$dkCite.pages|escape}{/if}{if $dkDoiUrl}; <a href="{$dkDoiUrl|escape}">{$dkDoiUrl|escape}</a>{/if}
				</p>
				{/if}
			</header>

			{if $dkAbstract}
				<section id="dk-abstract" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.abstract"}</h2>
					<div class="dk-prose">{$dkAbstract|strip_unsafe_html|nl2br}</div>
				</section>
			{/if}

			{if $dkKeywords}
				<section id="dk-keywords" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.keywords"}</h2>
					<ul class="dk-keywords">
						{foreach $dkKeywords as $kw}<li><a href="{url page="search" op="index" query=$kw}">{$kw|escape}</a></li>{/foreach}
					</ul>
				</section>
			{/if}

			{if $dkGalleysPrimary || $dkGalleysSupp}
				<section id="dk-fulltext" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.fulltext"}</h2>
					<ul class="dk-galleys">
						{foreach from=$dkGalleysPrimary item=galley}
							<li>{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$galley purchaseFee=$currentContext->getData('purchaseArticleFee') purchaseCurrency=$currentContext->getData('currency')}</li>
						{/foreach}
						{foreach from=$dkGalleysSupp item=galley}
							<li>{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$galley isSupplementary="1"}</li>
						{/foreach}
					</ul>
				</section>
			{/if}

			{call_hook name="Templates::Article::Main"}

			{if $dkRefs}
				<section id="dk-references" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.references"}</h2>
					<ol class="dk-refs">
						{foreach $dkRefs as $r}
							<li id="ref-{$r@iteration}">
								<div class="dk-ref-text">{if $r.html}{$r.html|strip_unsafe_html}{else}{$r.text|escape}{/if}</div>
								<div class="dk-ref-links">
									{if $r.web}<a href="{$r.web|escape}" target="_blank" rel="noopener nofollow">[{translate key="plugins.themes.diklinko.website"}<i class="dk-ext" aria-hidden="true"></i>]</a>{/if}
									<a href="{$r.scholar|escape}" target="_blank" rel="noopener nofollow">[Google Scholar<i class="dk-ext" aria-hidden="true"></i>]</a>
								</div>
								{if $r.obj}{call_hook name="Templates::Article::Details::Reference" citation=$r.obj}{/if}
							</li>
						{/foreach}
					</ol>
				</section>
			{/if}

			{if $dkLicenseHtml}
				<section id="dk-license" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.license"}</h2>
					<div class="dk-license-box">
						<svg class="dk-license-i" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
						<p>{$dkLicenseHtml}</p>
					</div>
				</section>
			{/if}

			{if $dkChart}
				<section id="dk-metrics" class="dk-section" data-dk-section>
					<h2>{translate key="plugins.themes.diklinko.metrics"}</h2>
					<figure class="dk-chart-box">
						{$dkChart}
						<figcaption class="dk-legend">
							<span class="dk-lg dk-lg-v">{translate key="plugins.themes.diklinko.views"}</span>
							<span class="dk-lg dk-lg-d">{translate key="plugins.themes.diklinko.downloads"}</span>
							<span class="dk-lg-note">{translate key="plugins.themes.diklinko.last12"}</span>
						</figcaption>
					</figure>
				</section>
			{/if}

			{call_hook name="Templates::Article::Footer::PageFooter"}
		</article>

		<aside class="dk-side" aria-label="{translate key="plugins.themes.diklinko.details"}">

			{if $dkMetrics || $dkDoi}
				<section class="dk-mpanel">
					<h2 class="dk-side-h">{translate key="plugins.themes.diklinko.metrics"}</h2>
					<dl class="dk-mrows">
						{if $dkDoi}
							<div class="dk-mrow"><dt>Dimensions</dt><dd><span class="__dimensions_badge_embed__" data-doi="{$dkDoi|escape}" data-style="small_circle" data-legend="hover-left" data-hide-zero-citations="false"></span></dd></div>
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.citationsCrossref"}</dt><dd data-dk-crossref="{$dkDoi|escape}">&ndash;</dd></div>
						{/if}
						{if $dkMetrics}
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.views"}</dt><dd>{$dkMetrics.viewsFmt|escape}</dd></div>
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.downloads"}</dt><dd>{$dkMetrics.downloadsFmt|escape}</dd></div>
						{/if}
					</dl>
				</section>
			{/if}

			{if $dkEditors}
				<details class="dk-acc">
					<summary>{translate key="plugins.themes.diklinko.editors"}</summary>
					<ul class="dk-editors">
						{foreach $dkEditors as $ed}
							<li>
								{if $ed.photo}<img class="dk-avatar" src="{$ed.photo.url|escape}" width="{$ed.photo.w}" height="{$ed.photo.h}" alt="{$ed.name|escape}" loading="lazy">{else}<span class="dk-avatar dk-avatar-i" aria-hidden="true">{$ed.initial|escape}</span>{/if}
								<button type="button" class="dk-person" aria-haspopup="dialog" data-person="{$ed.json|escape}">{$ed.name|escape}</button>
							</li>
						{/foreach}
					</ul>
				</details>
			{/if}

			{if $dkHasHistory}
				<details class="dk-acc">
					<summary>{translate key="plugins.themes.diklinko.history"}</summary>
					<dl class="dk-history">
						{if $dkHistory.received}<div><dt>{translate key="plugins.themes.diklinko.received"}</dt><dd>{$dkHistory.received|date_format:$dateFormatLong}</dd></div>{/if}
						{if $dkHistory.revised}<div><dt>{translate key="plugins.themes.diklinko.revised"}</dt><dd>{$dkHistory.revised|date_format:$dateFormatLong}</dd></div>{/if}
						{if $dkHistory.accepted}<div><dt>{translate key="plugins.themes.diklinko.accepted"}</dt><dd>{$dkHistory.accepted|date_format:$dateFormatLong}</dd></div>{/if}
						{if $dkHistory.published}<div><dt>{translate key="plugins.themes.diklinko.published"}</dt><dd>{$dkHistory.published|date_format:$dateFormatLong}</dd></div>{/if}
					</dl>
				</details>
			{/if}

			{if $dkFigures}
				<details class="dk-acc">
					<summary>{translate key="plugins.themes.diklinko.figures"} ({$dkFigures|@count})</summary>
					<ul class="dk-figs">
						{foreach $dkFigures as $fig}
							<li><button type="button" class="dk-fig" aria-haspopup="dialog" data-fig="{$fig.json|escape}"><img src="{$fig.src|escape}" width="120" height="90" alt="{$fig.title|escape}{if $fig.name}: {$fig.name|escape}{/if}" loading="lazy" decoding="async"></button></li>
						{/foreach}
					</ul>
				</details>
			{/if}

			{if $dkRelated}
				<details class="dk-acc">
					<summary>{translate key="plugins.themes.diklinko.related"}</summary>
					<ul class="dk-related">
						{foreach $dkRelated as $r}
							<li>
								<a href="{$r.url|escape}" class="dk-rel-title">{$r.title|strip_unsafe_html}</a>
								<span class="dk-rel-by">{$r.authors|escape}</span>
								<span class="dk-rel-src"><em>{$r.journal|escape}</em>{if $r.date}, {$r.date|date_format:$dateFormatLong}{/if}</span>
							</li>
						{/foreach}
					</ul>
				</details>
			{/if}
		</aside>
	</div>

	{if $citation}
	<dialog id="dk-cite-dialog" class="dk-dialog dk-cite-dialog" aria-labelledby="dk-cite-title" data-copied="{translate key="plugins.themes.diklinko.copiedCite"}" data-copy="{translate key="plugins.themes.diklinko.copy"}">
		<div class="dk-dialog-in">
			<button type="button" class="dk-close" aria-label="{translate key="plugins.themes.diklinko.close"}">&times;</button>
			<p class="dk-dialog-name" id="dk-cite-title">{translate key="plugins.themes.diklinko.cite"}</p>
			<div class="dk-cite-text" id="dk-cite-text" aria-live="polite">{$citation}</div>
			{if $citationStyles}
				<label class="dk-cite-label" for="dk-cite-style">{translate key="plugins.themes.diklinko.citeStyle"}</label>
				<select id="dk-cite-style" class="dk-cite-select">
					<option value="" selected>{translate key="plugins.themes.diklinko.citeDefault"}</option>
					{foreach from=$citationStyles item="citationStyle"}
						<option value="{url page="citationstylelanguage" op="get" path=$citationStyle.id params=$citationArgsJson}">{$citationStyle.title|escape}</option>
					{/foreach}
				</select>
			{/if}
			<div class="dk-cite-actions">
				<button type="button" class="dk-btn dk-btn-primary" id="dk-cite-copy">{translate key="plugins.themes.diklinko.copy"}</button>
				{if $citationDownloads}
					{foreach from=$citationDownloads item="citationDownload"}
						<a class="dk-btn" href="{url page="citationstylelanguage" op="download" path=$citationDownload.id params=$citationArgs}">{$citationDownload.title|escape}</a>
					{/foreach}
				{/if}
			</div>
		</div>
	</dialog>
	{/if}

	<dialog id="dk-dialog" class="dk-dialog" aria-labelledby="dk-dialog-name" data-l-orcid="ORCID" data-l-email="{translate key="plugins.themes.diklinko.email"}" data-l-scholar="Google Scholar" data-l-ror="ROR" data-l-aff="{translate key="plugins.themes.diklinko.affiliation"}" data-l-country="{translate key="plugins.themes.diklinko.country"}">
		<div class="dk-dialog-in">
			<button type="button" class="dk-close" aria-label="{translate key="plugins.themes.diklinko.close"}">&times;</button>
			<div class="dk-dialog-head"><span class="dk-dlg-avatar" id="dk-dlg-avatar"></span><p class="dk-dialog-name" id="dk-dialog-name"></p></div>
			<div id="dk-dialog-body"></div>
		</div>
	</dialog>

	<dialog id="dk-lightbox" class="dk-dialog dk-lightbox" aria-labelledby="dk-lb-title" data-prev="{translate key="plugins.themes.diklinko.prev"}" data-next="{translate key="plugins.themes.diklinko.next"}">
		<div class="dk-dialog-in">
			<div class="dk-lb-head">
				<p class="dk-lb-title" id="dk-lb-title"></p>
				<a class="dk-btn dk-lb-full" id="dk-lb-full" href="#" target="_blank" rel="noopener">{translate key="plugins.themes.diklinko.openFull"}<i class="dk-ext" aria-hidden="true"></i></a>
				<button type="button" class="dk-close" aria-label="{translate key="plugins.themes.diklinko.close"}">&times;</button>
			</div>
			<div class="dk-lb-stage">
				<button type="button" class="dk-lb-nav dk-lb-prev" id="dk-lb-prev" aria-label="{translate key="plugins.themes.diklinko.prev"}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></button>
				<img id="dk-lightbox-img" alt="">
				<button type="button" class="dk-lb-nav dk-lb-next" id="dk-lb-next" aria-label="{translate key="plugins.themes.diklinko.next"}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5l7 7-7 7"/></svg></button>
			</div>
			<div class="dk-lb-info">
				<div id="dk-lb-caption" class="dk-lb-caption"></div>
				<dl id="dk-lb-details" class="dk-lb-details"></dl>
			</div>
		</div>
	</dialog>
</div>

{include file="frontend/components/footer.tpl"}
