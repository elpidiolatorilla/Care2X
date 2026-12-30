<tr><td>&nbsp;</td></tr>
<table align="center">
{if $loop < 2}
<tr><td align="center">The database file is being installed.</td></tr>
<tr><td align="center"><div class="c2x-progress" role="progressbar" aria-label="Installing database"><div class="c2x-progress-bar"></div></div></td></tr>
{elseif $loop == 3}
<tr><td align="center">Database installation complete.</td></tr>
{/if}
</table>