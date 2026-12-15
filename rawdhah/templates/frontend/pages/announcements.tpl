{**
 * templates/frontend/pages/announcements.tpl - Rawdhah announcements archive
 *}
{include file="frontend/components/header.tpl" pageTitle="announcement.announcements"}

<div class="dk-page dk-annpage">
	<section class="dk-card">
		<div class="dk-card-head">
			<h1 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="bell"} {$dk.t.annArchive|escape}</h1>
			<span class="dk-head-meta">{$dk.annList.count|default:0} {$dk.t.annCount|escape}</span>
		</div>
		<div class="dk-card-body">
			<div class="dk-intro">
				{if $dk.annList.intro}{$dk.annList.intro|strip_unsafe_html}{else}{$dk.t.annIntro|escape} {$currentJournal->getLocalizedName()|escape}.{/if}
			</div>
			<div class="dk-annfilter" data-dk-annfilter>
				{if $dk.annList.types}
					<div class="dk-annchips" role="group" aria-label="{$dk.t.annCategory|escape}">
						<span class="dk-filter-label">{$dk.t.annCategory|escape}</span>
						<button type="button" class="is-active" data-type="all">{$dk.t.annAll|escape}</button>
						{foreach from=$dk.annList.types item=dkT}<button type="button" data-type="{$dkT.id|escape}">{$dkT.name|escape}</button>{/foreach}
					</div>
				{/if}
				<label class="dk-annsearch"><span class="dk-sr">{$dk.t.annSearch|escape}</span>{include file="frontend/components/dkIcon.tpl" n="search"}<input type="search" placeholder="{$dk.t.annSearch|escape}" data-dk-annq autocomplete="off"></label>
			</div>
		</div>
	</section>

	<div class="dk-annlist">
		{foreach from=$dk.annList.items item=dkA}
			<article class="dk-card dk-ann-card" data-type="{$dkA.typeId|escape}" data-text="{$dkA.search|escape}">
				<div class="dk-ann-cardtop">
					<span class="dk-tag">{if $dkA.type}{$dkA.type|escape}{else}{$dk.t.annLabel|escape}{/if}</span>
					<span class="dk-mono-label dk-muted">{include file="frontend/components/dkIcon.tpl" n="calendar"} {$dkA.date|escape}</span>
				</div>
				<div class="dk-card-body">
					<h2 class="dk-ann-card-h"><a href="{$dkA.url|escape}">{$dkA.title|escape}</a></h2>
					{if $dkA.desc}<p class="dk-ann-card-p">{$dkA.desc|escape}</p>{/if}
					<a class="dk-btn dk-btn-green" href="{$dkA.url|escape}">{$dk.t.annRead|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
				</div>
			</article>
		{/foreach}
		<p class="dk-card dk-card-body dk-ann-empty"{if $dk.annList.items} hidden{/if}>{$dk.t.annNone|escape}</p>
	</div>

	{if !$dk.annList.all}
		{if $prevPage > 1}
			{capture assign=prevUrl}{url page="announcement" op="index" path=$prevPage}{/capture}
		{elseif $prevPage === 1}
			{capture assign=prevUrl}{url page="announcement"}{/capture}
		{/if}
		{if $nextPage}
			{capture assign=nextUrl}{url page="announcement" op="index" path=$nextPage}{/capture}
		{/if}
		{include file="frontend/components/pagination.tpl" prevUrl=$prevUrl nextUrl=$nextUrl showingStart=$showingStart showingEnd=$showingEnd total=$total}
	{/if}
</div>

{include file="frontend/components/footer.tpl"}
