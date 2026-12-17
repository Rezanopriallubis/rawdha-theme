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
		
				{if $dkAbout && ($dkAbout.text || $dkAbout.eic || $dkAbout.partnersHtml)}
			<section class="dk-hsec dk-jabout" id="dk-about">
				<div class="dk-jabout-main">
					<h2>{translate key="plugins.themes.diklinko.aboutJournal"}</h2>
					<div class="dk-prose">{$dkAbout.text|strip_unsafe_html}</div>
				</div>
				{if $dkAbout.eic || $dkAbout.partnersHtml}
					<aside class="dk-jabout-side">
						{if $dkAbout.eic}
							<section class="dk-scard">
								<div class="dk-scard-head">
									<h3>{translate key="plugins.themes.diklinko.h.eic"}</h3>
									{if $dkAbout.eic.photo}<img class="dk-eic-ph" src="{$dkAbout.eic.photo|escape}" width="40" height="40" alt="{$dkAbout.eic.name|escape}" loading="lazy">{else}<span class="dk-eic-ph dk-eic-ini" aria-hidden="true">{$dkAbout.eic.initial|escape}</span>{/if}
								</div>
								<p class="dk-eic-name">{$dkAbout.eic.name|escape}</p>
								{if $dkAbout.eic.aff}<p class="dk-eic-aff">{$dkAbout.eic.aff|escape}</p>{/if}
								<a class="dk-slink" href="{$dkAbout.masthead|escape}">{translate key="plugins.themes.diklinko.h.boardLink"} &rarr;</a>
							</section>
						{/if}
						
						{if $dkAbout.partnersHtml}
							<section class="dk-scard">
								<h3>{translate key="plugins.themes.diklinko.h.partners"}</h3>
								<div class="dk-pbody">{$dkAbout.partnersHtml|strip_unsafe_html}</div>
							</section>
						{/if}
					</aside>
				{/if}
			</section>
		{/if}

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

				{if $dkHIssues}
			<section class="dk-hsec" id="dk-issues">
				<div class="dk-hsec-head">
					<h2>{translate key="plugins.themes.diklinko.h.latestIssues"}</h2>
					<a class="dk-hbtn" href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.allIssues"}</a>
				</div>
				<ul class="dk-igrid">
					{foreach $dkHIssues as $i}
						<li class="dk-ihome">
							<a class="dk-ihome-link" href="{$i.url|escape}">
								{if $i.cover}
									<img class="dk-ihome-cover" src="{$i.cover|escape}" alt="{if $i.coverAlt}{$i.coverAlt|escape}{else}{$i.label|escape}{/if}" loading="lazy">
								{else}
									<span class="dk-ihome-cover dk-ihome-ph" aria-hidden="true"><small>{translate key="plugins.themes.diklinko.issue"}</small><strong>{if $i.number}{$i.number|escape}{else}&bull;{/if}</strong></span>
								{/if}
								<span class="dk-ichip{if $i.current} is-current{/if}">{if $i.current}{translate key="plugins.themes.diklinko.currentIssue"}: {/if}{$i.label|escape}</span>
								<span class="dk-ihome-meta">
									{if $i.date}<time datetime="{$i.date|date_format:'Y-m-d'}">{$i.date|date_format:$dateFormatLong}</time>{else}<span></span>{/if}
									<span>{$i.count} {translate key="plugins.themes.diklinko.articlesCount"}</span>
								</span>
							</a>
						</li>
					{/foreach}
				</ul>
			</section>
		{/if}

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
