{**
 * templates/frontend/components/dkFooter.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Footer (site and journal). Injected before the default OJS footer, which is then hidden by CSS.
 * Columns, social links, legal links and texts come from the theme options.
 *}
<footer class="dk-footer" id="dk-footer">
	<div class="dk-footer-in">
		<div class="dk-ft-top">
			<div class="dk-ft-brand">
				<a class="dk-ft-logo" href="{$dkFt.url|escape}">{if $dkFt.logo}<img class="dk-ft-img" src="{$dkFt.logo.url|escape}"{if $dkFt.logo.w && $dkFt.logo.h} width="{$dkFt.logo.w}" height="{$dkFt.logo.h}"{/if} alt="">{else}<span class="dk-pub-mark" aria-hidden="true">{$dkFt.initial|escape}</span>{/if}<span>{$dkFt.name|escape}</span></a>
				{if $dkFt.about}<p class="dk-ft-about">{$dkFt.about|escape|nl2br}</p>{/if}
				{if $dkFt.social}
					<ul class="dk-ft-social">
						{foreach $dkFt.social as $s}
							<li><a href="{$s.url|escape}" target="_blank" rel="noopener" aria-label="{$s.name|escape}" title="{$s.name|escape}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{$s.svg}</svg></a></li>
						{/foreach}
					</ul>
				{/if}
			</div>
			{foreach $dkFt.columns as $c}
				<nav class="dk-ft-col"{if $c.title} aria-label="{$c.title|escape}"{/if}>
					{if $c.title}<p class="dk-ft-h">{$c.title|escape}</p>{/if}
					<ul>
						{foreach $c.links as $l}<li>{if $l.url}<a href="{$l.url|escape}">{$l.label|escape}</a>{else}<span>{$l.label|escape}</span>{/if}</li>{/foreach}
					</ul>
				</nav>
			{/foreach}
		</div>
		{if $dkFt.html}<div class="dk-ft-html">{$dkFt.html|strip_unsafe_html}</div>{/if}
		<div class="dk-ft-bottom">
			<p class="dk-ft-copy">{$dkFt.copyright|escape}</p>
			{if $dkFt.legal}
				<ul class="dk-ft-legal">
					{foreach $dkFt.legal as $l}<li>{if $l.url}<a href="{$l.url|escape}">{$l.label|escape}</a>{else}<span>{$l.label|escape}</span>{/if}</li>{/foreach}
				</ul>
			{/if}
			<a class="dk-ft-pkp" href="{$dkFt.pkp|escape}">{translate key="plugins.themes.diklinko.poweredBy"}</a>
		</div>
	</div>
</footer>
