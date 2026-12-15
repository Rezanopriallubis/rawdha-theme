{**
 * templates/frontend/components/header.tpl - Rawdhah
 *}
{if $currentJournal}{assign var=dkName value=$currentJournal->getLocalizedName()}{else}{assign var=dkName value=$siteTitle}{/if}
<!DOCTYPE html>
<html lang="{$currentLocale|replace:"_":"-"}" xml:lang="{$currentLocale|replace:"_":"-"}">
{if !$pageTitleTranslated}{capture assign="pageTitleTranslated"}{translate key=$pageTitle}{/capture}{/if}
{include file="frontend/components/headerHead.tpl"}
<body class="dk-body pkp_page_{$requestedPage|escape|default:"index"} pkp_op_{$requestedOp|escape|default:"index"}" dir="{$currentLocaleLangDir|escape|default:"ltr"}">
	<a class="dk-skip" href="#pkp_content_main">{translate key="navigation.skip.main"}</a>

	{* 1. Top bar *}
	<div class="dk-topbar">
		<div class="dk-wrap dk-topbar-in">
			<div class="dk-topbar-left">
				{if $dk.accreditationLabel}
					<span class="dk-accr">{include file="frontend/components/dkIcon.tpl" n="award"} {$dk.accreditationLabel|escape}</span>
				{/if}
				{if $currentJournal && $currentJournal->getData('onlineIssn')}
					<span class="dk-sep"></span><span class="dk-topbar-item">E-ISSN: <b>{$currentJournal->getData('onlineIssn')|escape}</b></span>
				{/if}
				{if $currentJournal && $currentJournal->getData('printIssn')}
					<span class="dk-sep"></span><span class="dk-topbar-item">P-ISSN: <b>{$currentJournal->getData('printIssn')|escape}</b></span>
				{/if}
				{if $dk.doiPrefix}
					<span class="dk-sep dk-hide-sm"></span><span class="dk-topbar-item dk-hide-sm">DOI Prefix: <b class="dk-mint">{$dk.doiPrefix|escape}</b></span>
				{/if}
			</div>
			<div class="dk-topbar-right">
				{if $dk.locales|@count > 1}
					<div class="dk-lang" role="group" aria-label="Language">
						{include file="frontend/components/dkIcon.tpl" n="globe"}
						{foreach from=$dk.locales item=dkLoc name=dkl}
							<a href="{$dkLoc.url|escape}" lang="{$dkLoc.key|escape}" title="{$dkLoc.name|escape}"{if $dkLoc.active} class="is-active" aria-current="true"{/if}>{$dkLoc.label|escape}</a>{if !$smarty.foreach.dkl.last}<span class="dk-lang-slash">/</span>{/if}
						{/foreach}
					</div>
					<span class="dk-sep"></span>
				{/if}
				{if $isUserLoggedIn}
					<a href="{url page="submissions"}">{$loggedInUsername|escape}</a>
					<a href="{url page="login" op="signOut"}">{translate key="user.logOut"}</a>
				{else}
					<a href="{url page="login"}">{translate key="navigation.login"}</a>
					<a href="{url page="user" op="register"}">{translate key="navigation.register"}</a>
				{/if}
			</div>
		</div>
	</div>

	{* 2. Title block *}
	<header class="dk-titlebar" role="banner">
		<div class="dk-wrap dk-titlebar-in">
			<a class="dk-logo" href="{url page="index"}" aria-label="{$dkName|escape}">
				{if $displayPageHeaderLogo}
					<img src="{$publicFilesDir}/{$displayPageHeaderLogo.uploadName|escape:"url"}" alt="{$displayPageHeaderLogo.altText|escape|default:$dkName|escape}" width="64" height="64" decoding="async">
				{else}
					{include file="frontend/components/dkIcon.tpl" n="book"}
				{/if}
			</a>
			<div class="dk-titletext">
				{if $dk.badge || $dk.frequency}
					<div class="dk-titleline">
						{if $dk.badge}<span class="dk-badge">{$dk.badge|escape}</span>{/if}
						{if $dk.frequency}<span class="dk-freq">{$dk.frequency|escape}</span>{/if}
					</div>
				{/if}
				<div class="dk-sitetitle"><a href="{url page="index"}">{$dkName|escape}</a></div>
				{if $dk.tagline}<p class="dk-tagline">{$dk.tagline|escape}</p>{/if}
			</div>
			<div class="dk-titleactions">
				<a class="dk-btn dk-btn-amber" href="{url page="submissions"}">{include file="frontend/components/dkIcon.tpl" n="send"} {$dk.t.submit|escape}</a>
				<a class="dk-iconbtn" href="{url page="search"}" aria-label="{$dk.t.search|escape}" title="{$dk.t.search|escape}">{include file="frontend/components/dkIcon.tpl" n="search"}</a>
			</div>
		</div>
	</header>

	{* 3. Menu *}
	<nav class="dk-nav" aria-label="{translate key="common.navigation.site"}">
		<div class="dk-wrap dk-nav-in">
			<button type="button" class="dk-nav-toggle" aria-expanded="false" aria-controls="dk-main-nav">{include file="frontend/components/dkIcon.tpl" n="menu"} <span>Menu</span></button>
			{load_menu name="primary" id="dk-main-nav" ulClass="dk-menu" liClass="dk-menu-item"}
			{if $dk.currentIssue}
				<a class="dk-nav-status" href="{$dk.currentIssueUrl|escape}"><span class="dk-dot"></span>{$dk.currentIssue|escape} {$dk.t.active|escape}</a>
			{/if}
		</div>
	</nav>

	<div class="dk-wrap dk-layout{if $hasSidebar && !$dkHome} dk-has-sidebar{/if}" id="dk-top">
	<main class="dk-main" role="main">
		<a id="pkp_content_main"></a>
