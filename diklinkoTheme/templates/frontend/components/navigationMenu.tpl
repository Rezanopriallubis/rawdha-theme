{**
 * templates/frontend/components/navigationMenu.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Navigation menu. Items that have visible children are rendered as
 * non-link toggles: no href, no "#", no navigation. Only items without
 * children are real links.
 *}
{if $navigationMenu}
	<ul id="{$id|escape}" class="{$ulClass|escape} pkp_nav_list">
		{foreach key=field item=navigationMenuItemAssignment from=$navigationMenu->menuTree}
			{if !$navigationMenuItemAssignment->navigationMenuItem->getIsDisplayed()}
				{continue}
			{/if}
			{assign var="dkKids" value=0}
			{if !empty($navigationMenuItemAssignment->children)}
				{foreach key=childField item=childAssignment from=$navigationMenuItemAssignment->children}
					{if $childAssignment->navigationMenuItem->getIsDisplayed()}
						{assign var="dkKids" value=$dkKids+1}
					{/if}
				{/foreach}
			{/if}
			<li class="{$liClass|escape}{if $dkKids > 0} dk-has-children{/if}">
				{if $dkKids > 0}
					<a class="dk-nav-toggle" role="button" tabindex="0" aria-haspopup="true" aria-expanded="false">
						{$navigationMenuItemAssignment->navigationMenuItem->getLocalizedTitle()}
					</a>
					<ul>
						{foreach key=childField item=childAssignment from=$navigationMenuItemAssignment->children}
							{if $childAssignment->navigationMenuItem->getIsDisplayed()}
								<li class="{$liClass|escape}">
									<a href="{$childAssignment->navigationMenuItem->getUrl()}">
										{$childAssignment->navigationMenuItem->getLocalizedTitle()}
									</a>
								</li>
							{/if}
						{/foreach}
					</ul>
				{else}
					<a href="{$navigationMenuItemAssignment->navigationMenuItem->getUrl()}">
						{$navigationMenuItemAssignment->navigationMenuItem->getLocalizedTitle()}
					</a>
				{/if}
			</li>
		{/foreach}
	</ul>
{/if}
