{**
 * templates/frontend/pages/indexJournal.tpl
 * Diklinko Journal Theme 1.7.0
 *
 * Journal home page (the hero is injected above this content):
 * counters, latest / most viewed articles (tabs), aims and journal facts,
 * publishing steps, call to submit, news, extra content.
 *}
{call_hook name="Diklinko::IssueData" limit=1}
{call_hook name="Diklinko::HomeData"}
{include file="frontend/components/header.tpl" pageTitleTranslated=$currentContext->getLocalizedName()}

<div class="dk-fullpage dk-jhome">

	{if $dkHome && $dkHome.kpis}
		<div class="dk-wrap">
			<ul class="dk-kpis">
				{foreach $dkHome.kpis as $k}<li><strong>{$k.v|escape}</strong><span>{$k.l|escape}</span></li>{/foreach}
			</ul>
		</div>
	{/if}

	<div class="dk-wrap dk-body">

		{call_hook name="Templates::Index::journal"}

		{if $dkHLatest}
			<section class="dk-hsec" id="dk-articles">
				<div class="dk-hsec-head">
					<h2>{translate key="plugins.themes.diklinko.statArticles"}</h2>
					<a class="dk-hbtn" href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.allIssues"}</a>
				</div>
				{if $dkHViewed}
					<div class="dk-tabs">
						<input type="radio" name="dk-tab" id="dk-tab-new" checked>
						<input type="radio" name="dk-tab" id="dk-tab-top">
						<div class="dk-tablist">
							<label for="dk-tab-new">{translate key="plugins.themes.diklinko.h.tabLatest"}</label>
							<label for="dk-tab-top">{translate key="plugins.themes.diklinko.h.tabViewed"}</label>
						</div>
						<div class="dk-tpanel dk-tp-new">
							<ul class="dk-agrid">{foreach $dkHLatest as $a}{include file="frontend/components/dkArticleCard.tpl" a=$a hideJournal=true}{/foreach}</ul>
						</div>
						<div class="dk-tpanel dk-tp-top">
							<ul class="dk-agrid">{foreach $dkHViewed as $a}{include file="frontend/components/dkArticleCard.tpl" a=$a hideJournal=true}{/foreach}</ul>
						</div>
					</div>
				{else}
					<ul class="dk-agrid">{foreach $dkHLatest as $a}{include file="frontend/components/dkArticleCard.tpl" a=$a hideJournal=true}{/foreach}</ul>
				{/if}
			</section>
		{/if}

		{capture assign="dkAims"}{$currentContext->getLocalizedData('description')|strip_unsafe_html}{/capture}
		<section class="dk-hsec dk-aimsrow{if !$dkAims|trim} dk-aimsrow-solo{/if}">
			{if $dkAims|trim}
				<div class="dk-aims">
					<h2>{translate key="plugins.themes.diklinko.h.aims"}</h2>
					<div class="dk-prose">{$dkAims}</div>
				</div>
			{/if}
			<aside class="dk-glance" aria-label="{translate key="plugins.themes.diklinko.h.glance"}">
				{if $dkIssue}
					<a class="dk-glance-issue" href="{url page="issue" op="current"}">
						{if $dkIssue.cover}<img src="{$dkIssue.cover|escape}" alt="{$dkIssue.coverAlt|escape}" loading="lazy" decoding="async">{/if}
						<span class="dk-glance-issue-t"><strong>{translate key="plugins.themes.diklinko.currentIssue"}</strong><span>{$dkIssue.label|escape}</span></span>
					</a>
				{/if}
				<h2 class="dk-glance-h">{translate key="plugins.themes.diklinko.h.glance"}</h2>
				<dl class="dk-meta-list">
					{if $dkHome.eissn}<div><dt>e-ISSN</dt><dd>{$dkHome.eissn|escape}</dd></div>{/if}
					{if $dkHome.pissn}<div><dt>p-ISSN</dt><dd>{$dkHome.pissn|escape}</dd></div>{/if}
					{if $dkHome.publisher}<div><dt>{translate key="plugins.themes.diklinko.h.publisher"}</dt><dd>{$dkHome.publisher|escape}</dd></div>{/if}
					{if $dkHome.oa}<div><dt>{translate key="plugins.themes.diklinko.h.access"}</dt><dd>{translate key="plugins.themes.diklinko.openAccess"}</dd></div>{/if}
				</dl>
				{if $dkHome.badges}
					<div class="dk-glance-badges">{foreach $dkHome.badges as $b}<span class="dk-badge dk-b-{$b.cls|escape}">{$b.label|escape}</span>{/foreach}</div>
				{/if}
			</aside>
		</section>

		<section class="dk-hsec dk-how">
			<h2>{translate key="plugins.themes.diklinko.h.howTitle"}</h2>
			<ol class="dk-steps">
				<li><h3>{translate key="plugins.themes.diklinko.h.s1t"}</h3><p>{translate key="plugins.themes.diklinko.h.s1d"}</p></li>
				<li><h3>{translate key="plugins.themes.diklinko.h.s2t"}</h3><p>{translate key="plugins.themes.diklinko.h.s2d"}</p></li>
				<li><h3>{translate key="plugins.themes.diklinko.h.s3t"}</h3><p>{translate key="plugins.themes.diklinko.h.s3d"}</p></li>
			</ol>
		</section>

		<section class="dk-hsec dk-cta">
			<div class="dk-cta-text">
				<h2>{translate key="plugins.themes.diklinko.h.ctaTitle"}</h2>
				<p>{translate key="plugins.themes.diklinko.h.ctaText" journal=$currentContext->getLocalizedName()|escape}</p>
			</div>
			<div class="dk-cta-actions">
				{if $dkHome.submit}<a class="dk-cta-btn dk-cta-btn-p" href="{$dkHome.submit|escape}">{translate key="plugins.themes.diklinko.fn.submit"}</a>{/if}
				<a class="dk-cta-btn" href="{url page="about" op="submissions"}">{translate key="plugins.themes.diklinko.h.guidelines"}</a>
			</div>
		</section>

		{if $dkNews}
			<section class="dk-hsec">
				<div class="dk-hsec-head">
					<h2>{translate key="plugins.themes.diklinko.news"}</h2>
					<a class="dk-hbtn" href="{$dkNewsUrl|escape}">{translate key="plugins.themes.diklinko.allNews"}</a>
				</div>
				<ul class="dk-news">
					{foreach $dkNews as $n}
						<li class="dk-newscard">
							{if $n.date}<time datetime="{$n.date|date_format:'Y-m-d'}">{$n.date|date_format:$dateFormatLong}</time>{/if}
							<h3><a href="{$n.url|escape}">{$n.title|escape}</a></h3>
							{if $n.text}<p>{$n.text|escape}</p>{/if}
						</li>
					{/foreach}
				</ul>
			</section>
		{/if}

		{if $additionalHomeContent}
			<section class="dk-hsec"><div class="dk-prose">{$additionalHomeContent}</div></section>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
