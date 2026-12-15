{**
 * Rawdhah - inline icons. Usage: {include file="frontend/components/dkIcon.tpl" n="book"}
 *}
<svg class="dk-i" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
{if $n=='book'}<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>
{elseif $n=='award'}<circle cx="12" cy="8" r="6"/><path d="M15.5 13.5 17 22l-5-3-5 3 1.5-8.5"/>
{elseif $n=='send'}<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>
{elseif $n=='search'}<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
{elseif $n=='globe'}<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>
{elseif $n=='bell'}<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>
{elseif $n=='download'}<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
{elseif $n=='file'}<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/>
{elseif $n=='check'}<circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/>
{elseif $n=='copy'}<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
{elseif $n=='chev'}<path d="m6 9 6 6 6-6"/>
{elseif $n=='calendar'}<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
{elseif $n=='shield'}<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
{elseif $n=='menu'}<path d="M3 6h18M3 12h18M3 18h18"/>
{elseif $n=='arrow'}<path d="M5 12h14M13 5l7 7-7 7"/>
{elseif $n=='external'}<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>
{elseif $n=='eye'}<path d="M2 12s4-8 10-8 10 8 10 8-4 8-10 8S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
{elseif $n=='left'}<path d="M19 12H5M11 5l-7 7 7 7"/>
{elseif $n=='chart'}<path d="M3 3v18h18"/><path d="m7 15 4-5 3 3 5-7"/>
{elseif $n=='clock'}<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
{elseif $n=='quote'}<path d="M3 21c3 0 7-1 7-8V5H3v8h4"/><path d="M14 21c3 0 7-1 7-8V5h-7v8h4"/>
{elseif $n=='mail'}<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>
{elseif $n=='pin'}<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>
{elseif $n=='phone'}<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>
{elseif $n=='up'}<path d="m18 15-6-6-6 6"/>
{/if}
</svg>
