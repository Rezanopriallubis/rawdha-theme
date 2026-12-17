{**
 * templates/frontend/components/dkJournalHero.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Journal home page hero: identity and actions on the left, colour panel with optional statistics on the right.
 *}
<section class="dk-jhero" aria-label="{$dkHeroJ.name|escape}">
	<div class="dk-jhero-left">
		<div class="dk-jhero-in">
			<nav class="dk-jh-crumbs" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				{if $dkHeroJ.publisher.name}<a href="{$dkHeroJ.publisher.url|escape}">{$dkHeroJ.publisher.name|escape}</a><span aria-hidden="true">&rsaquo;</span>{/if}
				<span>{$dkHeroJ.acronym|escape}</span>
			</nav>
			<div class="dk-jh-title">
				{if $dkHeroJ.logo}<img class="dk-jh-logo" src="{$dkHeroJ.logo.url|escape}"{if $dkHeroJ.logo.w && $dkHeroJ.logo.h} width="{$dkHeroJ.logo.w}" height="{$dkHeroJ.logo.h}"{/if} alt="">{/if}
				<h1>{$dkHeroJ.name|escape}</h1>
			</div>
			{if $dkHeroJ.badges || $dkHeroJ.issn}
				<div class="dk-jh-tags">
					{foreach $dkHeroJ.badges as $b}<span class="dk-badge dk-b-{$b.cls|escape}">{$b.label|escape}</span>{/foreach}
					{if $dkHeroJ.issn}<span class="dk-jh-issn">{$dkHeroJ.issn|escape}</span>{/if}
				</div>
			{/if}
			{if $dkHeroJ.desc}<p class="dk-jh-desc">{$dkHeroJ.desc|escape}</p>{/if}
			<p class="dk-jh-actions">
				{if $dkHeroJ.submit}<a class="dk-hbtn dk-hbtn-p" href="{$dkHeroJ.submit|escape}">{translate key="plugins.themes.diklinko.submitTo" journal=$dkHeroJ.acronym}</a>{/if}
				<a class="dk-hbtn" href="{$dkHeroJ.current|escape}">{translate key="plugins.themes.diklinko.currentIssue"}</a>
				<a class="dk-hbtn" href="{$dkHeroJ.archive|escape}">{translate key="plugins.themes.diklinko.archives"}</a>
			</p>
		</div>
	</div>
	<div class="dk-jhero-right"{if $dkHeroJ.bg} style="background-image:url('{$dkHeroJ.bg|escape}')"{/if}>
		<div class="dk-jh-shade"></div>
		{if $dkHeroJ.stats}
			<ul class="dk-jh-stats">
				{foreach $dkHeroJ.stats as $st}<li><strong>{$st.value|escape}</strong><span>{$st.label|escape}</span></li>{/foreach}
			</ul>
		{/if}
	</div>
</section>
