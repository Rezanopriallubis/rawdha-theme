{**
 * templates/frontend/pages/issueArchive.tpl
 * Diklinko Journal Theme
 *
 * Archive: issues grouped by volume (cover cards), side column with journal card and volume list.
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
			<div class="dk-issue-layout">
				<div class="dk-issue-main">
					{if count($dkVolumes) > 1}
						<nav class="dk-chips dk-chips-m" aria-label="{translate key="plugins.themes.diklinko.volumes"}">
							{foreach $dkVolumes as $vol}<a href="#{$vol.id|escape}">{$vol.title|escape}{if $vol.year} <span>{$vol.year|escape}</span>{/if}</a>{/foreach}
						</nav>
					{/if}

					{foreach $dkVolumes as $vol}
						<section class="dk-vol" id="{$vol.id|escape}">
							<h2>{$vol.title|escape}{if $vol.year} <span>{$vol.year|escape}</span>{/if}<small class="dk-vol-sum">{count($vol.issues)} {translate key="plugins.themes.diklinko.issues"}{if $vol.articles} &middot; {$vol.articles} {translate key="plugins.themes.diklinko.articlesCount"}{/if}</small></h2>
							<ul class="dk-aigrid">
								{foreach $vol.issues as $i}
									<li class="dk-aissue">
										<a class="dk-aissue-link" href="{$i.url|escape}">
											{if $i.cover}
												<img class="dk-aissue-cover" src="{$i.cover|escape}" alt="{$i.label|escape}" loading="lazy">
											{else}
												<span class="dk-aissue-cover dk-aissue-ph" aria-hidden="true"><small>{translate key="plugins.themes.diklinko.issue"}</small><strong>{if $i.number}{$i.number|escape}{else}&bull;{/if}</strong></span>
											{/if}
											<span class="dk-ichip{if $i.current} is-current{/if}">{if $i.current}{translate key="plugins.themes.diklinko.currentIssue"}: {/if}{$i.label|escape}</span>
											{if $i.series}<span class="dk-aissue-series">{$i.series|escape}</span>{/if}
											<span class="dk-aissue-meta">
												{if $i.date}<time datetime="{$i.date|date_format:'Y-m-d'}">{$i.date|date_format:$dateFormatLong}</time>{else}<span></span>{/if}
												{if $i.count}<span>{$i.count} {translate key="plugins.themes.diklinko.articlesCount"}</span>{/if}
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
				</div>

				<aside class="dk-issue-side">
					{if $dkArch.journal}
						<div class="dk-side-card dk-archcard">
							{if $dkArch.latest && $dkArch.latest.cover}
								<a href="{$dkArch.latest.url|escape}"><img class="dk-issue-cover" src="{$dkArch.latest.cover|escape}" alt="{$dkArch.latest.label|escape}" loading="lazy"></a>
							{/if}
							<p class="dk-archname">{$dkArch.journal.name|escape}</p>
							<dl class="dk-meta-list">
								{foreach $dkArch.journal.issn as $is}<div><dt>{$is.k|escape}</dt><dd>{$is.v|escape}</dd></div>{/foreach}
							</dl>
							{if $dkArch.journal.badges}
								<div class="dk-jbadges">{foreach $dkArch.journal.badges as $b}<span class="dk-badge dk-b-{$b.cls|escape}">{$b.label|escape}</span>{/foreach}</div>
							{/if}
							{if $dkArch.submit}<a class="dk-hbtn dk-hbtn-p dk-block-btn" href="{$dkArch.submit|escape}">{translate key="plugins.themes.diklinko.fn.submit"}</a>{/if}
							<a class="dk-hbtn dk-block-btn" href="{url page="issue" op="current"}">{translate key="plugins.themes.diklinko.currentIssue"}</a>
						</div>
					{/if}
					{if count($dkVolumes) > 1}
						<nav class="dk-side-card dk-jump" aria-label="{translate key="plugins.themes.diklinko.volumes"}">
							<p class="dk-side-h">{translate key="plugins.themes.diklinko.volumes"}</p>
							<ul>{foreach $dkVolumes as $vol}<li><a href="#{$vol.id|escape}">{$vol.title|escape}{if $vol.year} <span class="dk-jump-n">{$vol.year|escape}</span>{/if}</a></li>{/foreach}</ul>
						</nav>
					{/if}
				</aside>
			</div>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}