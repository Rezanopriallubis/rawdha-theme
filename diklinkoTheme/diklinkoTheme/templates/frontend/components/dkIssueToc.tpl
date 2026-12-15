{**
 * templates/frontend/components/dkIssueToc.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Table of contents of an issue: sections with article cards. Expects $dkSections.
 *}
{foreach $dkSections as $sec}
	<section class="dk-isec"{if $sec.id} id="{$sec.id|escape}"{/if}>
		{if $sec.title}<h2 class="dk-isec-title">{$sec.title|escape}</h2>{/if}
		<ul class="dk-alist">
			{foreach $sec.cards as $c}
				<li class="dk-art">
					<div class="dk-ameta">
						{if $c.section}<span class="dk-chip">{$c.section|escape}</span>{/if}
						{if $c.oa}<span class="dk-oa" role="img" aria-label="{translate key="plugins.themes.diklinko.openAccess"}" title="{translate key="plugins.themes.diklinko.openAccess"}"><svg width="16" height="16" viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M8 11V7.5a4 4 0 0 1 7.6-1.7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="11" width="15" height="10.5" rx="2.2" fill="currentColor"/><circle cx="12" cy="16" r="1.7" fill="#fff"/></svg></span>{/if}
						{if $c.pages}<span class="dk-apages">{translate key="plugins.themes.diklinko.pages"}: {$c.pages|escape}</span>{/if}
					</div>
					<h3 class="dk-atitle"><a href="{$c.url|escape}">{$c.title|strip_unsafe_html}</a></h3>
					{if $c.authors}<p class="dk-aby">{$c.authors|escape}</p>{/if}
					{if $c.abstract}<p class="dk-aabs">{$c.abstract|escape}</p>{/if}
					<p class="dk-afoot">
						{if $c.date}<time datetime="{$c.date|date_format:'Y-m-d'}">{$c.date|date_format:$dateFormatLong}</time>{/if}
						{if $c.doiUrl}<a href="{$c.doiUrl|escape}" target="_blank" rel="noopener">{$c.doi|escape}<i class="dk-ext" aria-hidden="true"></i></a>{/if}
					</p>
					{if $c.galleys}
						<div class="dk-agalleys">
							{foreach $c.galleys as $g}{include file="frontend/objects/galley_link.tpl" parent=$c.obj publication=$c.pub galley=$g purchaseFee=$currentContext->getData('purchaseArticleFee') purchaseCurrency=$currentContext->getData('currency')}{/foreach}
						</div>
					{/if}
				</li>
			{/foreach}
		</ul>
	</section>
{/foreach}
