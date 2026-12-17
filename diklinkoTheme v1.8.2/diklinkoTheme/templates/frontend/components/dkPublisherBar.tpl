{**
 * templates/frontend/components/dkPublisherBar.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Header layout (injected above the default OJS header by DiklinkoThemePlugin::dkImages()):
 *   1. Publisher bar (sticky): publisher brand + publisher menu | search | account
 *   2. Journal bar (compact mode only): journal logo/name + journal menu
 * On small screens, the journal menu and the account menu move into the hamburger panel.
 *}
<a class="dk-skip" href="#pkp_content_main">{translate key="plugins.themes.diklinko.skip"}</a>
<div class="dk-pubbar" id="dk-pubbar">
	<div class="dk-pubbar-in">
		<a class="dk-pub-brand" href="{$dkPublisher.url|escape}" rel="home">
			{if $dkPublisher.logo && $dkPublisher.logo.w}
				<img class="dk-pub-logo" src="{$dkPublisher.logo.url|escape}" width="{$dkPublisher.logo.w}" height="{$dkPublisher.logo.h}" alt="{$dkPublisher.name|escape}">
			{else}
				<span class="dk-pub-mark" aria-hidden="true">{$dkPublisher.initial|escape}</span>
				<span class="dk-pub-name">{$dkPublisher.name|escape}</span>
			{/if}
		</a>

		<nav class="dk-pub-menu" id="dk-pub-menu" aria-label="{translate key="plugins.themes.diklinko.publisherMenu"}">
			{if $navigationMenu}
				{include file="frontend/components/navigationMenu.tpl" id="dk-pub-nav" ulClass="dk-pub-nav" liClass="dk-pub-item"}
			{/if}

			{if $dkCompact && $dkJournal}
				{* load_menu() assigns $navigationMenu, so the publisher menu above must be rendered first *}
				{capture assign="dkJMenu"}{load_menu name="primary" id="dk-jnav" ulClass="dk-jnav" liClass="dk-jitem"}{/capture}
				{capture assign="dkUMenu"}{if $dkUserMenu}{include file="frontend/components/navigationMenu.tpl" navigationMenu=$dkUserMenu id="dk-unav" ulClass="dk-unav" liClass="dk-uitem"}{/if}{/capture}
				<div class="dk-m-only">
					<p class="dk-m-label">{$dkJournal.name|escape}</p>
					{$dkJMenu|replace:'id="dk-jnav"':'id="dk-jnav-m"'}
					{$dkUMenu|replace:'id="dk-unav"':'id="dk-unav-m"'}
				</div>
			{/if}
		</nav>

		{if $dkCompact && $dkJournal}
			<div class="dk-pub-tools">
				{if $dkSearchUrl}
					<a class="dk-pub-icon" href="{$dkSearchUrl|escape}" aria-label="{translate key="common.search"}" title="{translate key="common.search"}">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
					</a>
				{/if}
				<div class="dk-user">{$dkUMenu}</div>
			</div>
		{/if}

		<button type="button" class="dk-pub-toggle" aria-expanded="false" aria-controls="dk-pub-menu" aria-label="{translate key="plugins.themes.diklinko.menu"}">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
		</button>
	</div>
</div>

{if $dkCompact && $dkJournal}
	<div class="dk-jbar" id="dk-jbar">
		<div class="dk-jbar-in">
			<a class="dk-jbrand{if !$dkJournal.logo} dk-jbrand-text{/if}" href="{$dkJournal.url|escape}" rel="home" aria-label="{$dkJournal.name|escape}">
				{if $dkJournal.logo}<img class="dk-jlogo" src="{$dkJournal.logo.url|escape}"{if $dkJournal.logo.w && $dkJournal.logo.h} width="{$dkJournal.logo.w}" height="{$dkJournal.logo.h}"{/if} alt="{$dkJournal.logo.alt|escape}">{/if}
				{if $dkJournal.h1}<h1 class="dk-jbar-name">{$dkJournal.name|escape}</h1>{else}<span class="dk-jbar-name">{$dkJournal.name|escape}</span>{/if}
			</a>
			<nav class="dk-jbar-menu" aria-label="{translate key="plugins.themes.diklinko.journalMenu"}">
				{$dkJMenu}
			</nav>
		</div>
	</div>
{/if}
