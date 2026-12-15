{**
 * templates/frontend/pages/indexSite.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Publisher home page (site level): hero, journals, highly accessed, most recent, about.
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$dkPublisher.name}

<div class="dk-site-page">

	<section class="dk-hero">
		<div class="dk-hero-in">
			<h1 class="dk-hero-title">{$dkPublisher.name|escape}</h1>
			{if $dkHeroText}<p class="dk-hero-lead">{$dkHeroText|escape}</p>{/if}
			<p class="dk-hero-actions"><a class="dk-hero-btn" href="#dk-journals">{translate key="plugins.themes.diklinko.browseJournals"}</a></p>
			{if $dkSiteStats}
				<ul class="dk-stats">
					<li><strong>{$dkSiteStats.journals}</strong><span>{translate key="plugins.themes.diklinko.statJournals"}</span></li>
					{if $dkSiteStats.articles}<li><strong>{$dkSiteStats.articles}</strong><span>{translate key="plugins.themes.diklinko.statArticles"}</span></li>{/if}
				</ul>
			{/if}
		</div>
	</section>

	<div class="dk-wrap">

		<section id="dk-journals" class="dk-block">
			<h2>{translate key="plugins.themes.diklinko.journals"}</h2>
			{if !$dkJournals}
				<p>{translate key="site.noJournals"}</p>
			{else}
				<ul class="dk-jgrid">
					{foreach $dkJournals as $j}
						<li class="dk-jcard">
							<a class="dk-jlink" href="{$j.url|escape}">
								{if $j.thumb}<img class="dk-jthumb" src="{$j.thumb|escape}" width="68" height="68" alt="" loading="lazy" decoding="async">{else}<span class="dk-jthumb dk-jinit" style="background:{$j.color|escape}" aria-hidden="true">{$j.initial|escape}</span>{/if}
								<span class="dk-jbody">
									<h3 class="dk-jname">{$j.name|escape}</h3>
									{if $j.badges}
										<span class="dk-jbadges">{foreach $j.badges as $b}<span class="dk-badge dk-b-{$b.cls|escape}">{$b.label|escape}</span>{/foreach}</span>
									{/if}
									{if $j.issn}<span class="dk-jissn">{$j.issn|escape}</span>{/if}
								</span>
							</a>
						</li>
					{/foreach}
				</ul>
			{/if}
		</section>

		{if $dkHigh}
			<section class="dk-block">
				<h2><svg class="dk-h2i" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>{translate key="plugins.themes.diklinko.highlyAccessed"}</h2>
				<ul class="dk-agrid">
					{foreach $dkHigh as $a}{include file="frontend/components/dkArticleCard.tpl" a=$a}{/foreach}
				</ul>
			</section>
		{/if}

		{if $dkLatest}
			<section class="dk-block">
				<h2><svg class="dk-h2i" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>{translate key="plugins.themes.diklinko.recentArticles"}</h2>
				<ul class="dk-agrid">
					{foreach $dkLatest as $a}{include file="frontend/components/dkArticleCard.tpl" a=$a}{/foreach}
				</ul>
			</section>
		{/if}

		{if $about}
			<section class="dk-block dk-about">
				<h2>{translate key="plugins.themes.diklinko.aboutPublisher"}</h2>
				<div class="dk-prose">{$about}</div>
			</section>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
