{**
 * templates/frontend/pages/article.tpl - Rawdhah single article
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$publication->getLocalizedTitle()|escape}
{dk_article_meta publication=$publication article=$article}
{dk_article_stats article=$article}
{dk_cited_by publication=$publication}
{dk_citation article=$article publication=$publication issue=$issue}
{dk_article_editorial article=$article publication=$publication}
{assign var=doiObject value=$publication->getData('doiObject')}
{assign var=dkPages value=$publication->getData('pages')}
{if $doiObject}{assign var=dkDoiRaw value=$doiObject->getData('doi')}{else}{assign var=dkDoiRaw value=''}{/if}

<div class="dk-page dk-article-page">

	<nav class="dk-crumbs" aria-label="breadcrumb">
		<a class="dk-back" href="{if $issue}{url page="issue" op="view" path=$issue->getBestIssueId()}{else}{url page="index"}{/if}">{include file="frontend/components/dkIcon.tpl" n="left"} {$dk.t.backIssue|escape}</a>
		<span class="dk-crumb-path">
			<a href="{url page="index"}">{$dk.t.home|escape}</a> /
			{if $issue}<a href="{url page="issue" op="view" path=$issue->getBestIssueId()}">{$issue->getIssueIdentification(['showTitle' => false])|escape}</a> /{/if}
			<span>{if $section}{$dkMeta.section|escape}{else}{$dk.t.articlesWord|escape}{/if}</span>
		</span>
	</nav>

	{if $currentPublication && $publication->getId() != $currentPublication->getId()}
		<div class="dk-notice">{$dk.t.oldVersion|escape}
			<a href="{url page="article" op="view" path=$article->getBestId()}">{$dk.t.latestVersion|escape}</a>
		</div>
	{/if}

	{* HEAD CARD *}
	<article class="dk-card dk-art-head">
		<div class="dk-card-head">
			<span>
				{if $section}<span class="dk-chip">{$dkMeta.section|escape}</span>{/if}
				{if $issue}{$issue->getIssueIdentification(['showTitle' => false])|escape}{/if}{if $dkPages} &middot; {$dk.t.pageAbbr|escape} {$dkPages|escape}{/if}
			</span>
			{if $dk.accr.title}<span class="dk-head-meta">{$dk.accr.title|escape}</span>{/if}
		</div>
		<div class="dk-card-body">
			<h1 class="dk-art-title">{$publication->getLocalizedFullTitle(null, 'html')|strip_unsafe_html}</h1>
			{if $dkMeta.altTitle}<p class="dk-art-alt">{$dkMeta.altTitle|escape}</p>{/if}

			{if $doiObject}
				{assign var=doiUrl value=$doiObject->getResolvingUrl()|escape}
				<div class="dk-doibox">
					<span class="dk-mono">DOI: <a href="{$doiUrl}" target="_blank" rel="noopener">{$doiUrl}</a></span>
					<button type="button" class="dk-copy dk-copy-icon" data-copy="{$doiUrl}" data-done="{$dk.t.copied|escape}" aria-label="{$dk.t.copy|escape}" title="{$dk.t.copy|escape}">{include file="frontend/components/dkIcon.tpl" n="copy"}</button>
				</div>
			{/if}

			<ul class="dk-authors">
				{foreach from=$dkMeta.authors item=dkAu}
					<li>
						<span class="dk-au-name">{$dkAu.name|escape}</span><sup class="dk-au-sup">({$dkAu.n})
							{if $dkAu.corr}<span class="dk-corr">* Corr.</span>{/if}
							{if $dkAu.orcid}<a class="dk-orcid" href="{$dkAu.orcid|escape}" target="_blank" rel="noopener" title="ORCID">iD</a>{/if}
						</sup>
					</li>
				{/foreach}
			</ul>

			{if $dkMeta.affs|@count || $dkMeta.corr}
				<div class="dk-affbox">
					{if $dkMeta.affs|@count}
						<ol>{foreach from=$dkMeta.affs item=dkAff}<li><sup class="dk-affnum">{$dkAff.nums|escape}</sup> {foreach from=$dkAff.items item=dkIt name=dkIl}{$dkIt.name|escape}{if $dkIt.ror} <a class="dk-ror" href="{$dkIt.ror|escape}" target="_blank" rel="noopener" aria-label="ROR: {$dkIt.name|escape}" title="ROR">{if $rorIdIcon}{$rorIdIcon}{else}ROR{/if}</a>{/if}{if !$smarty.foreach.dkIl.last}, {/if}{/foreach}{if $dkAff.country}, {$dkAff.country|escape}{/if}</li>{/foreach}</ol>
					{/if}
					{if $dkMeta.corr}<p class="dk-corr-line">* {$dk.t.corr|escape}: <span class="dk-mono">{$dkMeta.corr.email|escape}</span></p>{/if}
				</div>
			{/if}

			<div class="dk-art-foot">
				<ul class="dk-art-facts">
					{if $publication->getData('datePublished')}<li>{include file="frontend/components/dkIcon.tpl" n="calendar"} {$dk.t.pubDate|escape}: <b class="dk-mono">{$publication->getData('datePublished')|dk_date}</b></li>{/if}
					{if $dkMeta.license}<li>{include file="frontend/components/dkIcon.tpl" n="shield"} {$dk.t.license|escape}: <a href="{$dkMeta.license.url|escape}" target="_blank" rel="noopener license"><b class="dk-mono">{$dkMeta.license.label|escape}</b></a></li>{/if}
				{if $dk.crossmark.on && $doiObject}<li class="dk-crossmark-li"><a data-target="crossmark" role="button" tabindex="0" aria-label="Crossmark" title="Crossmark"><img src="{$dk.crossmark.logo|escape}" width="{$dk.crossmark.width}" height="{$dk.crossmark.height}" style="display:block;flex:none;width:{$dk.crossmark.width}px;height:{$dk.crossmark.height}px;max-width:none" alt="Crossmark" decoding="async"></a><script src="https://crossmark-cdn.crossref.org/widget/v2.0/widget.js" defer></script></li>{/if}
				</ul>
				<div class="dk-art-galleys">
					{foreach from=$primaryGalleys item=galley}
						{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$galley purchaseFee=$currentJournal->getData('purchaseArticleFee') purchaseCurrency=$currentJournal->getData('currency')}
					{/foreach}
				</div>
			</div>
		</div>
	</article>

	{* TABS *}
	<section class="dk-card dk-tabs" data-dk-tabs>
		<div class="dk-tabs-nav">
			<div class="dk-tablist" role="tablist">
				<button type="button" role="tab" id="dk-tab-abs" aria-controls="dk-panel-abs" aria-selected="true" class="is-active">{include file="frontend/components/dkIcon.tpl" n="book"} {$dk.t.tabAbs|escape}</button>
				<button type="button" role="tab" id="dk-tab-refs" aria-controls="dk-panel-refs" aria-selected="false">{include file="frontend/components/dkIcon.tpl" n="quote"} {$dk.t.tabRefs|escape} ({$dkMeta.refs|@count})</button>
				<button type="button" role="tab" id="dk-tab-metrics" aria-controls="dk-panel-metrics" aria-selected="false">{include file="frontend/components/dkIcon.tpl" n="chart"} {$dk.t.tabMetrics|escape}</button>
				<button type="button" role="tab" id="dk-tab-history" aria-controls="dk-panel-history" aria-selected="false">{include file="frontend/components/dkIcon.tpl" n="clock"} {$dk.t.tabHistory|escape}</button>
				<button type="button" role="tab" id="dk-tab-cite" aria-controls="dk-panel-cite" aria-selected="false">{include file="frontend/components/dkIcon.tpl" n="file"} {$dk.t.tabCite|escape}</button>
			</div>
		</div>

		{* Abstract *}
		<div class="dk-tabpanel is-active" role="tabpanel" id="dk-panel-abs" aria-labelledby="dk-tab-abs">
			{if $dkMeta.abstracts|@count}
				<div class="dk-panel-bar">
					<h2 class="dk-mono-label dk-abs-label dk-h2" lang="{$dkMeta.abstracts[0].locale|replace:"_":"-"|escape}">{$dkMeta.abstracts[0].heading|escape}</h2>
					{if $dkMeta.abstracts|@count > 1}
						<div class="dk-lang-switch" role="group">
							{foreach from=$dkMeta.abstracts item=dkA name=dkAb}
								<button type="button" data-lang="{$dkA.locale|escape}" data-label="{$dkA.label|escape}" data-heading="{$dkA.heading|escape}"{if $smarty.foreach.dkAb.first} class="is-active"{/if}>{$dkA.label|escape}</button>
							{/foreach}
						</div>
					{/if}
				</div>
				{foreach from=$dkMeta.abstracts item=dkA name=dkAb}
					<div class="dk-abs-panel{if $smarty.foreach.dkAb.first} is-active{/if}" data-lang="{$dkA.locale|escape}" lang="{$dkA.locale|replace:"_":"-"|escape}">
						<div class="dk-abstract">{$dkA.text|strip_unsafe_html}</div>
					</div>
				{/foreach}
			{else}
				<p class="dk-muted">{$dk.t.noAbstract|escape}</p>
			{/if}

			{if $dkMeta.keywords|@count}
				<div class="dk-kw-block">
					<span class="dk-mono-label">{$dk.t.keywords|escape}</span>
					<ul class="dk-kw">{foreach from=$dkMeta.keywords item=dkKw}<li>{$dkKw|escape}</li>{/foreach}</ul>
				</div>
			{/if}

			{if $dkMeta.cover}
				<div class="dk-cover-block">
					<span class="dk-mono-label">{$dk.t.articleCover|escape}</span>
					<img src="{$dkMeta.cover|escape}" alt="{$publication->getLocalizedTitle()|escape}" width="800" height="450" loading="lazy" decoding="async">
				</div>
			{/if}

			{if $supplementaryGalleys}
				<div class="dk-supp">
					<span class="dk-mono-label">{$dk.t.suppFiles|escape}</span>
					<div class="dk-art-galleys">
					{foreach from=$supplementaryGalleys item=galley}
						{include file="frontend/objects/galley_link.tpl" parent=$article publication=$publication galley=$galley isSupplementary=true}
					{/foreach}
					</div>
				</div>
			{/if}
			{call_hook name="Templates::Article::Main"}
		</div>

		{* References *}
		<div class="dk-tabpanel" role="tabpanel" id="dk-panel-refs" aria-labelledby="dk-tab-refs" hidden>
			<div class="dk-sec-head"><h2 class="dk-mono-label dk-h2">{$dk.t.refHead|escape}</h2><p class="dk-muted">{$dk.t.refSub|escape}</p></div>
			{if $dkMeta.refs|@count}
				<ol class="dk-refs">
					{foreach from=$dkMeta.refs item=dkRef}
						<li>{$dkRef.html|strip_unsafe_html}
							<span class="dk-ref-links">
								{if $dkRef.view}<a href="{$dkRef.view|escape}" target="_blank" rel="noopener nofollow">{$dk.t.refView|escape}</a>{/if}
								<a href="{$dkRef.scholar|escape}" target="_blank" rel="noopener nofollow">Google Scholar</a>
							</span>
						</li>
					{/foreach}
				</ol>
			{else}
				<p class="dk-muted">{$dk.t.noRefs|escape}</p>
			{/if}
		</div>

		{* Metrics *}
		<div class="dk-tabpanel" role="tabpanel" id="dk-panel-metrics" aria-labelledby="dk-tab-metrics" hidden>
			<div class="dk-sec-head"><h2 class="dk-mono-label dk-h2">{$dk.t.metHead|escape}</h2><p class="dk-muted">{$dk.t.metSub|escape}</p></div>
			{if $dkStats.ok}
				<div class="dk-metrics">
					<div class="dk-metric dk-metric-mint"><span class="dk-metric-t">{$dk.t.metViews|escape}</span><strong>{$dkStats.views|escape}</strong><small>{$dk.t.metViewsSub|escape}</small></div>
					<div class="dk-metric dk-metric-amber"><span class="dk-metric-t">{$dk.t.metDl|escape}</span><strong>{$dkStats.pdf|escape}</strong><small>{$dk.t.metDlSub|escape}</small></div>
					{if $dkDoiRaw}
						<div class="dk-metric"><span class="dk-metric-t">{$dk.t.metDim|escape}</span><span class="__dimensions_badge_embed__" data-doi="{$dkDoiRaw|escape}" data-style="small_rectangle" data-hide-zero-citations="false" data-legend="hover-right"></span><small>{$dk.t.metDimSub|escape}</small></div>
						<div class="dk-metric"><span class="dk-metric-t">{$dk.t.metCr|escape}</span><strong data-crossref-doi="{$dkDoiRaw|escape}">&ndash;</strong><small>{$dk.t.metCrSub|escape}</small></div>
					{/if}
				</div>
				{if $dkStats.months|@count}
					<div class="dk-trend">
						<div class="dk-trend-head">
							<span class="dk-mono-label">{$dk.t.metTrend|escape} ({$dkStats.range|escape})</span>
							<span class="dk-legend"><i class="v"></i>{$dk.t.metViewsLegend|escape}<i class="d"></i>{$dk.t.metDlLegend|escape}</span>
						</div>
						<div class="dk-bars">
							{foreach from=$dkStats.months item=dkM}
								<div class="dk-bar-col">
									<div class="dk-bar-pair">
										<span class="dk-bar v" style="height:{$dkM.vh}%" title="{$dk.t.metViewsLegend|escape}: {$dkM.views}"></span>
										<span class="dk-bar d" style="height:{$dkM.dh}%" title="{$dk.t.metDlLegend|escape}: {$dkM.downloads}"></span>
									</div>
									<span class="dk-bar-label">{$dkM.label|escape}</span>
								</div>
							{/foreach}
						</div>
					</div>
				{/if}
				{if $dkCited.items}
					<div class="dk-cited">
						<div class="dk-sec-head"><h3 class="dk-mono-label dk-h3">{$dk.t.citedHead|escape} ({$dkCited.count})</h3><p class="dk-muted">{$dk.t.citedSub|escape}</p></div>
						<ol class="dk-refs dk-cited-list">
							{foreach from=$dkCited.items item=dkCt}
								<li>{if $dkCt.authors}{$dkCt.authors|escape}{/if}{if $dkCt.year} ({$dkCt.year|escape}){/if}. {$dkCt.title|escape}.{if $dkCt.journal} <em>{$dkCt.journal|escape}</em>{if $dkCt.volume}, {$dkCt.volume|escape}{if $dkCt.issue}({$dkCt.issue|escape}){/if}{/if}{if $dkCt.page}, {$dkCt.page|escape}{/if}.{/if}
									<span class="dk-ref-links"><a href="https://doi.org/{$dkCt.doi|escape}" target="_blank" rel="noopener nofollow">{$dk.t.refView|escape}</a></span>
								</li>
							{/foreach}
						</ol>
					</div>
				{/if}
			{else}
				<p class="dk-muted">{$dk.t.metNoData|escape}</p>
			{/if}
			<div class="dk-hook-metrics">{call_hook name="Templates::Article::Footer::PageFooter"}</div>
		</div>

		{* Editor & history *}
		<div class="dk-tabpanel" role="tabpanel" id="dk-panel-history" aria-labelledby="dk-tab-history" hidden>
			<div class="dk-sec-head"><h2 class="dk-mono-label dk-h2">{$dk.t.edHead|escape}</h2><p class="dk-muted">{$dk.t.edSub|escape}</p></div>

			{if $dkEd.steps|@count}
				<div class="dk-infocard">
					<h3 class="dk-mono-label dk-h3">{$dk.t.edTimeline|escape}</h3>
					<ol class="dk-steps">
						{foreach from=$dkEd.steps item=dkStep}
							<li class="dk-step{if $dkStep.dark} is-dark{/if}" style="--sb:{$dkStep.bg|escape};--sbd:{$dkStep.bd|escape}">
								<span class="dk-step-n">{$dk.t.stepLabel|escape} {$dkStep.n}</span>
								<strong>{$dkStep.label|escape}</strong>
								<span class="dk-step-d">{$dkStep.date|escape}</span>
							</li>
						{/foreach}
					</ol>
					<p class="dk-step-note">{$dk.t.edNote|escape}</p>
				</div>
			{/if}

			{if $dkEd.editors|@count}
				<div class="dk-plain">
					<h3 class="dk-mono-label dk-h3">{$dk.t.edEditor|escape}</h3>
					<ul class="dk-editors">
						{foreach from=$dkEd.editors item=dkEditor}
							<li class="dk-editor">
								{if $dkEditor.avatar}
									<img class="dk-avatar" src="{$dkEditor.avatar|escape}" alt="" width="56" height="56" loading="lazy" decoding="async">
								{else}
									<span class="dk-avatar dk-avatar-i" aria-hidden="true">{$dkEditor.initials|escape}</span>
								{/if}
								<div class="dk-editor-text">
									<div class="dk-ed-line">
										<strong>{$dkEditor.name|escape}</strong>
										{if $dkEditor.orcid}<a class="dk-orcid" href="{$dkEditor.orcid|escape}" target="_blank" rel="noopener" title="ORCID">iD</a>{/if}
										{if $dkEditor.role}<span class="dk-muted dk-ed-role">&middot; {$dkEditor.role|escape}</span>{/if}
									</div>
									{if $dkEditor.affs.items|@count}<div class="dk-muted dk-ed-aff">{foreach from=$dkEditor.affs.items item=dkEi name=dkEl}{$dkEi.name|escape}{if $dkEi.ror} <a class="dk-ror" href="{$dkEi.ror|escape}" target="_blank" rel="noopener" aria-label="ROR: {$dkEi.name|escape}" title="ROR">{if $rorIdIcon}{$rorIdIcon}{else}ROR{/if}</a>{/if}{if !$smarty.foreach.dkEl.last}, {/if}{/foreach}{if $dkEditor.affs.country}, {$dkEditor.affs.country|escape}{/if}</div>{elseif $dkEditor.aff}<div class="dk-muted dk-ed-aff">{$dkEditor.aff|escape}</div>{/if}
								</div>
							</li>
						{/foreach}
					</ul>
				</div>
			{/if}

			{if $dkEd.facts|@count}
				<div class="dk-infocard">
					<h3 class="dk-mono-label dk-h3">{$dk.t.edFacts|escape}</h3>
					<div class="dk-facts">
						{foreach from=$dkEd.facts item=dkFact}
							<div class="dk-fact"><div class="dk-fact-l">{$dkFact.label|escape}</div><div class="dk-fact-v dk-mono">{$dkFact.value|escape}</div>{if $dkFact.desc}<div class="dk-fact-d">{$dkFact.desc|escape}</div>{/if}</div>
						{/foreach}
					</div>
				</div>
			{/if}

			{foreach from=$dkEd.info item=dkInfo}
				<div class="dk-infocard">
					<h3 class="dk-mono-label dk-h3">{$dkInfo.title|escape}</h3>
					<p>{$dkInfo.text|escape}</p>
				</div>
			{/foreach}

			<div class="dk-infocard">
				<h3 class="dk-mono-label dk-h3">{$dk.t.pubDetails|escape}</h3>
				<dl class="dk-history">
					{if $publication->getData('version')}<div><dt>{$dk.t.version|escape}</dt><dd class="dk-mono">{$publication->getData('version')|escape}</dd></div>{/if}
					{if $issue}<div><dt>{$dk.t.issue|escape}</dt><dd>{$issue->getIssueIdentification()|escape}</dd></div>{/if}
					{if $section}<div><dt>{$dk.t.section|escape}</dt><dd>{$dkMeta.section|escape}</dd></div>{/if}
				</dl>
			</div>
		</div>

		{* How to cite *}
		<div class="dk-tabpanel" role="tabpanel" id="dk-panel-cite" aria-labelledby="dk-tab-cite" hidden>
			<div class="dk-sec-head"><h2 class="dk-mono-label dk-h2">{$dk.t.citeHead|escape}</h2><p class="dk-muted">{$dk.t.citeSub|escape}</p></div>
			<div class="dk-cite" data-copied="{$dk.t.copied|escape}" data-err="{$dk.t.citeErr|escape}" data-first="{if $dkCite.firstHtml}1{/if}">
				{if $dkCite.enabled}
					<div class="dk-cite-chips" role="group">
						{foreach from=$dkCite.styles item=dkS name=dkSl}
							<button type="button" class="dk-cite-chip{if $smarty.foreach.dkSl.first} is-active{/if}" data-kind="style" data-label="{$dkS.label|escape}" data-url="{$dkS.url|escape}">{$dkS.label|escape}</button>
						{/foreach}
						{foreach from=$dkCite.downloads item=dkD}
							<button type="button" class="dk-cite-chip" data-kind="file" data-label="{$dkD.label|escape}" data-url="{$dkD.url|escape}">{$dkD.label|escape}</button>
						{/foreach}
					</div>
				{/if}
				<div class="dk-cite-box" aria-live="polite">{if $dkCite.firstHtml}{$dkCite.firstHtml|strip_unsafe_html}{else}{$dkCite.fallback|escape}{/if}</div>
				<div class="dk-cite-actions">
					<button type="button" class="dk-btn dk-btn-green dk-cite-copy">{include file="frontend/components/dkIcon.tpl" n="copy"} <span>{$dk.t.copyCite|escape}{if $dkCite.styles|@count} ({$dkCite.styles[0].label|escape}){/if}</span></button>
					<span class="dk-cite-dl">
						{foreach from=$dkCite.downloads item=dkD}
							<a href="{$dkD.url|escape}">{$dk.t.download|escape} {$dkD.dl|escape}</a>
						{/foreach}
					</span>
				</div>
			</div>
		</div>
	</section>
</div>

{include file="frontend/components/footer.tpl"}
