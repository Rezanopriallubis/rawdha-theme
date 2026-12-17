{**
 * templates/frontend/pages/article.tpl
 * Diklinko Journal Theme 1.7.0
 *
 * Article landing page: toolbar + 3 columns.
 *   left:  contents, journal information, share box (cards)
 *   main:  article
 *   right: metrics, editors, history, how to cite, figures, related, altmetric (cards)
 * All data is prepared in DiklinkoThemePlugin::dkArticleData().
 *}
{call_hook name="Diklinko::ArticleData"}
{capture assign="pageTitleTranslated"}{$publication->getLocalizedTitle(null, 'html')|strip_unsafe_html}{/capture}
{include file="frontend/components/header.tpl" pageTitleTranslated=$pageTitleTranslated}

<div class="page page_article dk-page">

	<div class="dk-toolbar">
		<div class="dk-toolbar-in">
			<span class="dk-journal">{$currentContext->getLocalizedName()|escape}</span>
			<div class="dk-actions">
				{if $citation}<button type="button" class="dk-btn dk-cite-open" aria-haspopup="dialog" aria-label="{translate key="plugins.themes.diklinko.cite"}"><svg class="dk-i" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{$dkI.cite}</svg><span>{translate key="plugins.themes.diklinko.citeShort"}</span></button>{/if}
				<button type="button" class="dk-btn dk-share" aria-label="{translate key="plugins.themes.diklinko.shareShort"}" data-copied="{translate key="plugins.themes.diklinko.copied"}"><svg class="dk-i" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{$dkI.share}</svg><span>{translate key="plugins.themes.diklinko.shareShort"}</span></button>
				{if $dkPdfGalley}
					<span class="dk-pdf">{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$dkPdfGalley purchaseFee=$currentContext->getData('purchaseArticleFee') purchaseCurrency=$currentContext->getData('currency')}</span>
				{/if}
			</div>
		</div>
	</div>

	<div class="dk-article">

		{* ============ LEFT: contents, journal information, share ============ *}
		<div class="dk-left">

			<nav class="dk-toc" aria-label="{translate key="plugins.themes.diklinko.toc"}">
				{if $dkToc}
					<p class="dk-toc-title"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.list}</svg>{translate key="plugins.themes.diklinko.toc"}</p>
					<ul>
						{foreach $dkToc as $t}
							<li><a href="#{$t.id}"><svg class="dk-ci dk-ti" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$t.icon}</svg><span>{$t.label|escape}</span></a></li>
						{/foreach}
					</ul>
				{/if}
			</nav>

			{if $dkJInfo}
				<section class="dk-card dk-xcard dk-jinfo" aria-labelledby="dk-jinfo-h">
					<p class="dk-card-h" id="dk-jinfo-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.info}</svg>{translate key="plugins.themes.diklinko.journalInfo"}</p>
					<a class="dk-jlink" href="{$dkJInfo.url|escape}">
						{if $dkJInfo.cover}<img class="dk-jcover" src="{$dkJInfo.cover.url|escape}"{if $dkJInfo.cover.w && $dkJInfo.cover.h} width="{$dkJInfo.cover.w}" height="{$dkJInfo.cover.h}"{/if} alt="{$dkJInfo.cover.alt|escape}" loading="lazy">{else}<span class="dk-jcover dk-jcover-i" aria-hidden="true">{$dkJInfo.initial|escape}</span>{/if}
						<span class="dk-jname">{$dkJInfo.name|escape}</span>
					</a>
					{foreach $dkJInfo.issn as $i}<p class="dk-jissn">{$i.k|escape}: {$i.v|escape}</p>{/foreach}
					{if $dkJInfo.badges}
						<div class="dk-jbadges">{foreach $dkJInfo.badges as $b}<span class="dk-badge dk-b-{$b.cls|escape}">{$b.label|escape}</span>{/foreach}</div>
					{/if}
					{if $dkJInfo.stats}
						<dl class="dk-jstats">{foreach $dkJInfo.stats as $st}<div><dt>{$st.label|escape}</dt><dd>{$st.value|escape}</dd></div>{/foreach}</dl>
					{/if}
					<p class="dk-jlinks"><a href="{$dkJInfo.about|escape}">{translate key="plugins.themes.diklinko.aboutJournal"}</a><a href="{$dkJInfo.editorial|escape}">{translate key="plugins.themes.diklinko.fn.editorial"}</a></p>
				</section>
			{/if}

			<section class="dk-card dk-xcard dk-sharebox" aria-labelledby="dk-sharebox-h">
				<p class="dk-card-h" id="dk-sharebox-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.share}</svg>{translate key="plugins.themes.diklinko.shareBox"}</p>
				<ul class="dk-sharebtns">
					{foreach $dkShare as $s}
						<li><a href="{$s.url|escape}" target="_blank" rel="noopener nofollow" aria-label="{$s.name|escape}" title="{$s.name|escape}"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$s.svg}</svg></a></li>
					{/foreach}
					<li><button type="button" class="dk-copylink" aria-label="{translate key="plugins.themes.diklinko.copyLink"}" title="{translate key="plugins.themes.diklinko.copyLink"}" data-done="{translate key="plugins.themes.diklinko.copied"}"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.link}</svg></button></li>
				</ul>
			</section>

		</div>

		{* ============ MAIN ============ *}
		<article class="dk-main">
			<nav class="dk-crumbs" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				<ol>
					<li><a class="dk-home" href="{url page="index"}" aria-label="{translate key="plugins.themes.diklinko.home"}"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><span>{translate key="plugins.themes.diklinko.home"}</span></a></li>
					{if $issue}
						<li><a href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.archives"}</a></li>
						<li><a href="{url page="issue" op="view" path=$issue->getBestIssueId()}">{$issue->getIssueIdentification()|escape}</a></li>
					{/if}
				</ol>
			</nav>

			<header class="dk-head" id="dk-top" data-dk-section>
				<p class="dk-meta-top">
					{if $section}<span class="dk-chip">{$section->getLocalizedTitle()|escape}</span>{/if}
					{if $dkOpenAccess}<span class="dk-oa" role="img" aria-label="{translate key="plugins.themes.diklinko.openAccess"}" title="{translate key="plugins.themes.diklinko.openAccess"}"><svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M25.297 17.984c-0.204-0.484-0.443-0.948-0.719-1.391v-8.041c0.005-2.265-0.901-4.443-2.511-6.047-1.599-1.609-3.776-2.511-6.047-2.505-2.272-0.005-4.448 0.896-6.052 2.505-1.609 1.599-2.511 3.781-2.505 6.047v1.172h3.427v-1.172c0-1.364 0.531-2.656 1.505-3.625 0.959-0.963 2.265-1.505 3.625-1.5 2.828 0.005 5.124 2.297 5.129 5.125v4.683c-1.557-0.928-3.339-1.417-5.151-1.412-2.677-0.005-5.245 1.057-7.136 2.953-1.895 1.891-2.957 4.459-2.952 7.136-0.005 2.672 1.057 5.239 2.952 7.129 1.891 1.896 4.459 2.964 7.136 2.964s5.245-1.063 7.136-2.959c1.895-1.891 2.957-4.459 2.952-7.135 0-1.36-0.265-2.683-0.791-3.928zM16 28.573c-3.672 0-6.661-2.989-6.661-6.661s2.989-6.661 6.661-6.661c3.672 0 6.661 2.984 6.661 6.661 0 3.672-2.989 6.661-6.661 6.661zM18.86 21.943c0 3.765-5.652 3.765-5.652 0 0-3.771 5.652-3.771 5.652 0z"/></svg></span>{/if}
					{if $publication->getData('datePublished')}<time datetime="{$publication->getData('datePublished')|date_format:'Y-m-d'}">{$publication->getData('datePublished')|date_format:$dateFormatLong}</time>{/if}
					{if $publication->getData('pages')}<span class="dk-pages">{translate key="plugins.themes.diklinko.pages"}: {$publication->getData('pages')|escape}</span>{/if}
				</p>

				<h1 class="dk-title">{$publication->getLocalizedTitle(null, 'html')|strip_unsafe_html}</h1>
				{if $publication->getLocalizedData('subtitle')}
					<p class="dk-subtitle">{$publication->getLocalizedData('subtitle')|escape}</p>
				{/if}

				{if $dkAuthors}
					<p class="dk-authors">{foreach $dkAuthors as $a}<span class="dk-author"><button type="button" class="dk-person" aria-haspopup="dialog" data-person="{$a.json|escape}">{$a.name|escape}</button>{if $a.orcidUrl}<a class="dk-orcid" href="{$a.orcidUrl|escape}" target="_blank" rel="noopener" aria-label="ORCID: {$a.name|escape}" title="ORCID"></a>{/if}{if $a.num || $a.corr}<sup>{if $a.num}{$a.num}{/if}{if $a.corr}*{/if}</sup>{/if}</span>{if !$a@last}<span class="dk-sep">, </span>{/if}{/foreach}
					</p>
				{/if}

				{if $dkAffs}
					<div class="dk-affs" id="dk-affs">
						{foreach $dkAffs as $f}<p><sup>{$f.n}</sup> {foreach $f.items as $it}{$it.name|escape}{if $it.ror && $dkRorIcon}<a class="dk-ror-i" href="{$it.ror|escape}" target="_blank" rel="noopener" title="ROR"><img src="{$dkRorIcon|escape}" width="16" height="16" alt="ROR: {$it.name|escape}"></a>{/if}{if !$it@last}; {/if}{/foreach}{if $f.country}, {$f.country|escape}{/if}</p>{/foreach}
					</div>
					{if $dkAffs|@count > 3}
						<button type="button" class="dk-more" hidden aria-controls="dk-affs" aria-expanded="false" data-more="{translate key="plugins.themes.diklinko.showMore"}" data-less="{translate key="plugins.themes.diklinko.showLess"}">{translate key="plugins.themes.diklinko.showMore"}</button>
					{/if}
				{/if}
				{if $dkHasCorr}<p class="dk-corr">* {translate key="plugins.themes.diklinko.corresponding"}</p>{/if}

				{if $dkDoi}
				    <div class="dk-doi-row">
				        <p class="dk-doi"><svg class="dk-doi-i" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 130 130" width="18" height="18" aria-hidden="true" focusable="false"><circle style="fill:#fcb425" cx="65" cy="65" r="64"/><path style="fill:#231f20" d="m 49.819127,84.559148 -11.854304,0 0,-4.825665 c -1.203594,1.510894 -4.035515,3.051053 -5.264716,3.742483 -2.151101,1.203585 -5.072066,1.987225 -7.812161,1.987225 -4.430246,0 -8.373925,-1.399539 -11.831057,-4.446924 -4.1229464,-3.636389 -6.0602455,-9.19576 -6.0602455,-15.188113 0,-6.094791 2.1126913,-10.960381 6.3380645,-14.59676 3.354695,-2.893745 7.457089,-5.209795 11.810505,-5.209795 2.535231,0 5.661807,0.227363 7.889738,1.302913 1.280414,0.614601 3.572628,2.060721 4.929872,3.469179 l 0,-25.420177 11.854304,0 z m -12.1199,-18.692584 c 0,-2.253538 -0.618258,-4.951555 -2.205973,-6.513663 -1.587724,-1.587724 -4.474153,-2.996182 -6.727691,-2.996182 -2.509615,0 -4.834476,1.825511 -6.447807,3.720535 -1.306031,1.536501 -1.959041,3.905269 -1.959041,5.877114 0,1.971835 0.740815,4.165004 2.046836,5.701505 1.587714,1.895025 3.297985,3.193739 5.833216,3.193739 2.279145,0 4.989965,-0.956662 6.552083,-2.51877 1.587714,-1.562108 2.908377,-4.185134 2.908377,-6.464278 z"/><path style="fill:#fff" d="m 105.42764,25.617918 c -1.97184,0 -3.64919,0.69142 -5.03204,2.074271 -1.357247,1.357245 -2.035864,3.021779 -2.035864,4.993633 0,1.971835 0.678617,3.649193 2.035864,5.032034 1.38285,1.382861 3.0602,2.074281 5.03204,2.074281 1.99744,0 3.67479,-0.678627 5.03203,-2.035861 1.38285,-1.382861 2.07428,-3.073012 2.07428,-5.070454 0,-1.971854 -0.69143,-3.636388 -2.07428,-4.993633 -1.38285,-1.382851 -3.0602,-2.074271 -5.03203,-2.074271 z M 74.219383,45.507921 c -7.323992,0 -12.970625,2.283009 -16.939921,6.848949 -3.277876,3.782438 -4.916803,8.118252 -4.916803,13.008406 0,5.430481 1.626124,10.009834 4.878383,13.738236 3.943689,4.538918 9.475093,6.808622 16.59421,6.808622 7.093512,0 12.612122,-2.269704 16.555801,-6.808622 3.252259,-3.728402 4.878393,-8.1993 4.878393,-13.413648 0,-5.160323 -1.638938,-9.604602 -4.916803,-13.332994 -4.020509,-4.56594 -9.398263,-6.848949 -16.13326,-6.848949 z m 24.908603,1.386686 0,37.634676 12.599304,0 0,-37.634676 -12.599304,0 z M 73.835252,56.975981 c 2.304752,0 4.263793,0.852337 5.877124,2.554426 1.638928,1.675076 2.458402,3.727881 2.458402,6.159457 0,2.458578 -0.806671,4.538022 -2.419992,6.240111 -1.613331,1.675086 -3.585175,2.514099 -5.915534,2.514099 -2.612051,0 -4.737546,-1.027366 -6.376474,-3.080682 -1.331637,-1.648053 -1.997451,-3.539154 -1.997451,-5.673528 0,-2.107362 0.665814,-3.985138 1.997451,-5.633201 1.638928,-2.053316 3.764423,-3.080682 6.376474,-3.080682 z"/></svg><a href="{$dkDoiUrl|escape}">{$dkDoi|escape}</a></p>{if $dkCrossmarkUrl}<a class="dk-crossmark" data-target="crossmark" href="{$dkCrossmarkUrl|escape}" target="_blank" rel="noopener"><img src="https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg" width="92" height="20" alt="Check for updates via Crossmark" loading="lazy" decoding="async"></a>{/if}
				    </div>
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

		{* ============ RIGHT: cards ============ *}
		<aside class="dk-side" aria-label="{translate key="plugins.themes.diklinko.details"}">

			{if $dkMetrics || $dkDoi}
				<section class="dk-card dk-mcard">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.chart}</svg>{translate key="plugins.themes.diklinko.metrics"}</h2>
					<dl class="dk-mrows">
						{if $dkMetrics}
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.views"}</dt><dd>{$dkMetrics.viewsFmt|escape}</dd></div>
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.downloads"}</dt><dd>{$dkMetrics.downloadsFmt|escape}</dd></div>
						{/if}
						{if $dkDoi}
							<div class="dk-mrow"><dt>{translate key="plugins.themes.diklinko.citationsCrossref"}</dt><dd data-dk-crossref="{$dkDoi|escape}">&ndash;</dd></div>
						{/if}
					</dl>
					{if $dkDoi || $dkSpark}
						<div class="dk-mfoot">
							{if $dkDoi}<span class="__dimensions_badge_embed__" data-doi="{$dkDoi|escape}" data-style="small_circle" data-legend="hover-left" data-hide-zero-citations="false"></span>{/if}
							{$dkSpark}
						</div>
					{/if}
				</section>
			{/if}

			{if $dkEditors}
				<section class="dk-card">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.editors}</svg>{translate key="plugins.themes.diklinko.editors"}</h2>
					<ul class="dk-eds">
						{foreach $dkEditors as $ed}
							<li>
								{if $ed.photo}<img class="dk-avatar" src="{$ed.photo.url|escape}" width="{$ed.photo.w}" height="{$ed.photo.h}" alt="{$ed.name|escape}" loading="lazy">{else}<span class="dk-avatar dk-avatar-i" aria-hidden="true">{$ed.initial|escape}</span>{/if}
								<div class="dk-ed-t"><button type="button" class="dk-person" aria-haspopup="dialog" data-person="{$ed.json|escape}">{$ed.name|escape}</button>{if $ed.aff}<span class="dk-ed-aff">{$ed.aff|escape}</span>{/if}
								</div>
							</li>
						{/foreach}
					</ul>
				</section>
			{/if}

			{if $dkHasHistory}
				<section class="dk-card">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.calendar}</svg>{translate key="plugins.themes.diklinko.history"}</h2>
					<ol class="dk-tl">
						{if $dkHistory.received}<li>{translate key="plugins.themes.diklinko.received"}: <time>{$dkHistory.received|date_format:$dateFormatLong}</time></li>{/if}
						{if $dkHistory.revised}<li>{translate key="plugins.themes.diklinko.revised"}: <time>{$dkHistory.revised|date_format:$dateFormatLong}</time></li>{/if}
						{if $dkHistory.accepted}<li>{translate key="plugins.themes.diklinko.accepted"}: <time>{$dkHistory.accepted|date_format:$dateFormatLong}</time></li>{/if}
						{if $dkHistory.published}<li>{translate key="plugins.themes.diklinko.published"}: <time>{$dkHistory.published|date_format:$dateFormatLong}</time></li>{/if}
					</ol>
				</section>
			{/if}

			

			{if $dkFigures}
				<section class="dk-card">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.image}</svg>{translate key="plugins.themes.diklinko.figures"} ({$dkFigures|@count})</h2>
					<ul class="dk-figs">
						{foreach $dkFigures as $fig}
							<li><button type="button" class="dk-fig" aria-haspopup="dialog" data-fig="{$fig.json|escape}"><img src="{$fig.src|escape}" width="120" height="90" alt="{$fig.title|escape}{if $fig.name}: {$fig.name|escape}{/if}" loading="lazy" decoding="async"></button></li>
						{/foreach}
					</ul>
				</section>
			{/if}

			{if $dkRelated}
				<section class="dk-card">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.link}</svg>{translate key="plugins.themes.diklinko.related"}</h2>
					<ul class="dk-related">
						{foreach $dkRelated as $r}
							<li>
								<a href="{$r.url|escape}" class="dk-rel-title">{$r.title|strip_unsafe_html}</a>
								<span class="dk-rel-src">{if $r.authors}{$r.authors|escape}{else}{$r.journal|escape}{/if}{if $r.date}, {$r.date|date_format:'Y'}{/if}</span>
							</li>
						{/foreach}
					</ul>
				</section>
			{/if}

			{if $dkDoi}
				<section class="dk-card dk-alt">
					<h2 class="dk-card-h"><svg class="dk-ci" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">{$dkI.activity}</svg>{translate key="plugins.themes.diklinko.altmetrics"}</h2>
					<div class="dk-altrow">
						<div class="altmetric-embed" data-badge-type="donut" data-doi="{$dkDoi|escape}" data-hide-no-mentions="true"></div>
						<a href="https://plu.mx/plum/a/?doi={$dkDoi|escape:'url'}" class="plumx-plum-print-popup" data-popup="left" data-size="medium" data-site="plum" data-hide-when-empty="true"></a>
					</div>
				</section>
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

	<dialog id="dk-dialog" class="dk-dialog" aria-labelledby="dk-dialog-name" data-ror-icon="{$dkRorIcon|escape}" data-l-orcid="ORCID" data-l-email="{translate key="plugins.themes.diklinko.email"}" data-l-scholar="Google Scholar" data-l-ror="ROR" data-l-aff="{translate key="plugins.themes.diklinko.affiliation"}" data-l-country="{translate key="plugins.themes.diklinko.country"}">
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
