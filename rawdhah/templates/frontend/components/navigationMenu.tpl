{**
 * templates/frontend/components/navigationMenu.tpl - Rawdhah
 *}
{if $navigationMenu}
	<ul id="{$id|escape}" class="{$ulClass|escape}">
		{if $id == 'dk-main-nav'}
			<li class="{$liClass|escape} dk-menu-home"><a href="{url page="index"}">{$dk.t.home|escape}</a></li>
		{/if}
		{foreach key=field item=navigationMenuItemAssignment from=$navigationMenu->menuTree}
			{if $navigationMenuItemAssignment->navigationMenuItem->getIsDisplayed()}
				<li class="{$liClass|escape}{if $navigationMenuItemAssignment->navigationMenuItem->getIsChildVisible()} has-sub{/if}">
					<a href="{$navigationMenuItemAssignment->navigationMenuItem->getUrl()}">
						{$navigationMenuItemAssignment->navigationMenuItem->getLocalizedTitle()}
						{if $navigationMenuItemAssignment->navigationMenuItem->getIsChildVisible()}<span class="dk-chev-d">{include file="frontend/components/dkIcon.tpl" n="chev"}</span>{/if}
					</a>
					{if $navigationMenuItemAssignment->navigationMenuItem->getIsChildVisible()}
						<button type="button" class="dk-sub-toggle" aria-expanded="false" aria-label="{$navigationMenuItemAssignment->navigationMenuItem->getLocalizedTitle()|strip_tags|escape}">{include file="frontend/components/dkIcon.tpl" n="chev"}</button>
					{/if}
					{if $navigationMenuItemAssignment->navigationMenuItem->getIsChildVisible()}
						<ul class="dk-submenu">
							{foreach key=childField item=childNavigationMenuItemAssignment from=$navigationMenuItemAssignment->children}
								{if $childNavigationMenuItemAssignment->navigationMenuItem->getIsDisplayed()}
									<li class="{$liClass|escape}">
										<a href="{$childNavigationMenuItemAssignment->navigationMenuItem->getUrl()}">
											{$childNavigationMenuItemAssignment->navigationMenuItem->getLocalizedTitle()}
										</a>
									</li>
								{/if}
							{/foreach}
						</ul>
					{/if}
				</li>
			{/if}
		{/foreach}
	</ul>
{/if}
