{**
 * templates/frontend/components/footer.tpl - Rawdhah
 *}
	</main>
	{if $hasSidebar && !$dkHome}
		<aside class="dk-sidebar" role="complementary" aria-label="Sidebar">
			{capture assign=dkSidebarHtml}{call_hook name="Templates::Common::Sidebar"}{/capture}
			{$dkSidebarHtml|dk_blocks}
		</aside>
	{/if}
	</div>{* /.dk-layout *}

	{if $currentJournal}
	<div class="dk-wrap dk-ftcta-wrap">
		<div class="dk-ftcta">
			<div>
				<strong>{$dk.t.ftCta|escape}</strong>
				<p>{$dk.t.ftCtaSub|escape}</p>
			</div>
			<a class="dk-btn dk-btn-amber" href="{url page="submissions"}">{include file="frontend/components/dkIcon.tpl" n="send"} {$dk.t.submitNow|escape}</a>
		</div>
	</div>
	{/if}

	<footer class="dk-footer" role="contentinfo">
		<div class="dk-wrap dk-footer-grid">
			<div class="dk-ft-brand">
				<div class="dk-ft-logo">
					{if $displayPageHeaderLogo}
						<img src="{$publicFilesDir}/{$displayPageHeaderLogo.uploadName|escape:"url"}" alt="" width="46" height="46" loading="lazy" decoding="async">
					{else}
						<span class="dk-logo dk-logo-sm">{include file="frontend/components/dkIcon.tpl" n="book"}</span>
					{/if}
					{if $currentJournal}<strong>{$currentJournal->getLocalizedName()|escape}</strong>{/if}
				</div>
				{if $dk.tagline || $dk.heroLead}<p class="dk-ft-desc">{$dk.tagline|default:$dk.heroLead|escape}</p>{/if}
				<div class="dk-ft-badges">
					{if $dk.accr.title}<span class="dk-chip">{include file="frontend/components/dkIcon.tpl" n="award"} {$dk.accr.title|escape}</span>{/if}
					{if $dk.issn.online}<span class="dk-ft-pill">E-ISSN {$dk.issn.online|escape}</span>{/if}
					{if $dk.issn.print}<span class="dk-ft-pill">P-ISSN {$dk.issn.print|escape}</span>{/if}
				</div>
			</div>

			<nav class="dk-ft-col" aria-label="{$dk.t.ftNav|escape}">
				<h2>{$dk.t.ftNav|escape}</h2>
				<ul>
					<li><a href="{url page="index"}">{$dk.t.home|escape}</a></li>
					<li><a href="{url page="issue" op="current"}">{$dk.t.currentShort|escape}</a></li>
					<li><a href="{url page="issue" op="archive"}">{$dk.t.archiveShort|escape}</a></li>
					<li><a href="{url page="announcement"}">{$dk.t.annShort|escape}</a></li>
					<li><a href="{url page="search"}">{$dk.t.search|escape}</a></li>
				</ul>
			</nav>

			<nav class="dk-ft-col" aria-label="{$dk.t.ftAuthors|escape}">
				<h2>{$dk.t.ftAuthors|escape}</h2>
				<ul>
					<li><a href="{url page="submissions"}">{$dk.t.submitOnline|escape}</a></li>
					<li><a href="{url page="about" op="submissions"}">{$dk.t.authorGuide|escape}</a></li>
					<li><a href="{url page="about" op="editorialMasthead"}">{$dk.t.editorialTeam|escape}</a></li>
					<li><a href="{url page="about"}">{$dk.t.aboutJournal|escape}</a></li>
					<li><a href="{url page="about" op="privacy"}">{$dk.t.privacy|escape}</a></li>
				</ul>
			</nav>

			<div class="dk-ft-col">
				<h2>{$dk.t.ftContact|escape}</h2>
				<ul class="dk-ft-contact">
					{if $currentJournal && $currentJournal->getData('mailingAddress')}
						<li>{include file="frontend/components/dkIcon.tpl" n="pin"} <span>{$currentJournal->getData('mailingAddress')|escape|nl2br}</span></li>
					{/if}
					{if $currentJournal && $currentJournal->getData('contactEmail')}
						<li>{include file="frontend/components/dkIcon.tpl" n="mail"} <a href="mailto:{$currentJournal->getData('contactEmail')|escape}">{$currentJournal->getData('contactEmail')|escape}</a></li>
					{/if}
					{if $currentJournal && $currentJournal->getData('contactPhone')}
						<li>{include file="frontend/components/dkIcon.tpl" n="phone"} <span>{$currentJournal->getData('contactPhone')|escape}</span></li>
					{/if}
					<li>{include file="frontend/components/dkIcon.tpl" n="send"} <a href="{url page="about" op="contact"}">{$dk.t.contactUs|escape}</a></li>
				</ul>
			</div>
		</div>

		{if $pageFooter}
			<div class="dk-wrap"><div class="dk-ft-custom">{$pageFooter}</div></div>
		{/if}

		<div class="dk-ft-bottom">
			<div class="dk-wrap dk-ft-bottom-in">
				<span>&copy; {$dk.year} {if $currentJournal}{$currentJournal->getLocalizedName()|escape}{/if}. {if $currentJournal && $currentJournal->getData('licenseUrl')}<a href="{$currentJournal->getData('licenseUrl')|escape}" target="_blank" rel="noopener license">{$dk.t.license|escape}</a>{/if}</span>
				<span class="dk-ft-bottom-links">
					<a href="{url page="about" op="aboutThisPublishingSystem"}">{$dk.t.poweredBy|escape}</a>
					<span class="dk-sep"></span>
					<span>{$dk.t.themeBy|escape} Rawdhah</span>
					<a class="dk-totop" href="#dk-top">{include file="frontend/components/dkIcon.tpl" n="up"} {$dk.t.backTop|escape}</a>
				</span>
			</div>
		</div>
	</footer>

{load_script context="frontend"}
{call_hook name="Templates::Common::Footer::PageFooter"}
</body>
</html>
