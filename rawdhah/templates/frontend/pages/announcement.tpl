{**
 * templates/frontend/pages/announcement.tpl - Rawdhah single announcement
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$dk.annOne.title}

<div class="dk-page dk-annsingle">
	<nav class="dk-crumbs" aria-label="breadcrumb">
		<a class="dk-back" href="{url page="announcement"}">{include file="frontend/components/dkIcon.tpl" n="left"} {$dk.t.annBack|escape}</a>
		<span class="dk-crumb-path"><a href="{url page="index"}">{$dk.t.home|escape}</a> / <a href="{url page="announcement"}">{$dk.t.annTitle|escape}</a>{if $dk.annOne.type} / <span>{$dk.annOne.type|escape}</span>{/if}</span>
	</nav>

	{if $dk.annOne}
		<article class="dk-card dk-annone">
			<header class="dk-ann-hero">
				<span class="dk-tag">{if $dk.annOne.type}{$dk.annOne.type|escape}{else}{$dk.t.annLabel|escape}{/if}</span>
				<h1>{$dk.annOne.title|escape}</h1>
				<p class="dk-ann-date">{include file="frontend/components/dkIcon.tpl" n="calendar"} {$dk.t.annPublished|escape}: <b>{$dk.annOne.dateLong|escape}</b></p>
			</header>
			<div class="dk-card-body">
				{if $dk.annOne.image.url}<img class="dk-ann-img" src="{$dk.annOne.image.url|escape}" alt="{$dk.annOne.image.alt|escape}" loading="lazy" decoding="async">{/if}
				{if $dk.annOne.short}<blockquote class="dk-leadbox">{$dk.annOne.short|strip_unsafe_html}</blockquote>{/if}
				<div class="dk-ann-body">{$dk.annOne.full|strip_unsafe_html}</div>
			</div>
		</article>
	{else}
		<section class="dk-card"><div class="dk-card-body">{$dk.t.annNone|escape}</div></section>
	{/if}
</div>

{include file="frontend/components/footer.tpl"}
