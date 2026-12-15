{**
 * templates/frontend/pages/issueArchive.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Archive: issues grouped by volume, MDPI-style cards, jump chips, pagination.
 *}
{call_hook name="Diklinko::ArchiveData"}
{include file="frontend/components/header.tpl" pageTitle="archive.archives"}

<div class="dk-fullpage dk-archive-page">
	<header class="dk-page-head">
		<div class="dk-wrap">
			<nav class="dk-crumbs dk-crumbs-top" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				<ol>
					<li><a href="{url page="index"}">{translate key="plugins.themes.diklinko.home"}</a></li>
					<li>{translate key="plugins.themes.diklinko.archives"}</li>
				</ol>
			</nav>
			<h1>{translate key="plugins.themes.diklinko.archives"}</h1>
			{if $total}<p class="dk-page-sub">{translate key="plugins.themes.diklinko.showing" start=$showingStart end=$showingEnd total=$total}</p>{/if}
		</div>
	</header>

	<div class="dk-wrap dk-body">
		{if empty($dkVolumes)}
			<p class="dk-empty">{translate key="current.noCurrentIssueDesc"}</p>
		{else}
			{if count($dkVolumes) > 1}
				<nav class="dk-chips" aria-label="{translate key="plugins.themes.diklinko.volumes"}">
					{foreach $dkVolumes as $vol}<a href="#{$vol.id|escape}">{$vol.title|escape}{if $vol.year} <span>{$vol.year|escape}</span>{/if}</a>{/foreach}
				</nav>
			{/if}

			{foreach $dkVolumes as $vol}
				<section class="dk-vol" id="{$vol.id|escape}">
					<h2>{$vol.title|escape}{if $vol.year} <span>{$vol.year|escape}</span>{/if}</h2>
					<ul class="dk-icards">
						{foreach $vol.issues as $i}
							<li class="dk-icard">
								<a class="dk-icard-link" href="{$i.url|escape}">
									{if $i.cover}
										<img class="dk-icover" src="{$i.cover|escape}" alt="" loading="lazy" decoding="async">
									{else}
										<span class="dk-icover dk-icover-ph" aria-hidden="true"><small>{translate key="plugins.themes.diklinko.issue"}</small><strong>{if $i.number}{$i.number|escape}{else}&bull;{/if}</strong></span>
									{/if}
									<span class="dk-ibody">
										<span class="dk-ititle">{$i.label|escape}</span>
										{if $i.series}<span class="dk-isub">{$i.series|escape}</span>{/if}
										{if $i.date}<time class="dk-idate" datetime="{$i.date|date_format:'Y-m-d'}">{$i.date|date_format:$dateFormatLong}</time>{/if}
										{if $i.desc}<span class="dk-idesc">{$i.desc|escape}</span>{/if}
									</span>
								</a>
							</li>
						{/foreach}
					</ul>
				</section>
			{/foreach}

			{if $prevPage > 1}{capture assign="dkPrev"}{url page="issue" op="archive" path=$prevPage}{/capture}{elseif $prevPage === 1}{capture assign="dkPrev"}{url page="issue" op="archive"}{/capture}{/if}
			{if $nextPage}{capture assign="dkNext"}{url page="issue" op="archive" path=$nextPage}{/capture}{/if}
			{if $dkPrev || $dkNext}
				<nav class="dk-pager" aria-label="{translate key="plugins.themes.diklinko.pagination"}">
					{if $dkPrev}<a class="dk-hbtn" href="{$dkPrev|escape}" rel="prev">&larr; {translate key="plugins.themes.diklinko.prev"}</a>{else}<span></span>{/if}
					<span class="dk-pager-info">{translate key="plugins.themes.diklinko.showing" start=$showingStart end=$showingEnd total=$total}</span>
					{if $dkNext}<a class="dk-hbtn" href="{$dkNext|escape}" rel="next">{translate key="plugins.themes.diklinko.next"} &rarr;</a>{else}<span></span>{/if}
				</nav>
			{/if}
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
