<tr><td>&nbsp;</td></tr>
<table align="center">
{if $loop != 3}
<tr><td align="center">Choose optional database tables for installation.<br>
ICD-10 and OPS-301 go hand in hand: select at least one of each.<br>
Done is enabled once at least one ICD-10 and one OPS-301 table are installed.</td></tr>
<tr><td>
<table align="center">
<tr><td align="left"><b>ICD-10 diagnosis catalogues</b></td></tr>
{foreach name=icdoptions from=$icd_files key=name item=file}
<tr><td align="left"><label><input type="checkbox" name="optfile[]" value="{$file}"
{if isset($installed_files[$file])} checked disabled{elseif in_array($file, $queued_files)} checked{/if}
> {$name|upper}</label>{if isset($installed_files[$file])} &mdash; installed ({$installed_files[$file]} rows){/if}</td></tr>
{/foreach}
<tr><td>&nbsp;</td></tr>
<tr><td align="left"><b>OPS-301 procedure catalogues</b></td></tr>
{foreach name=opsoptions from=$ops_files key=name item=file}
<tr><td align="left"><label><input type="checkbox" name="optfile[]" value="{$file}"
{if isset($installed_files[$file])} checked disabled{elseif in_array($file, $queued_files)} checked{/if}
> {$name|upper}</label>{if isset($installed_files[$file])} &mdash; installed ({$installed_files[$file]} rows){/if}</td></tr>
{/foreach}
</table>
</td></tr>
<tr><td>&nbsp;</td></tr>
<tr><td align="center"><input id="button" type="submit" name="install_sql" value="Install">&nbsp;
<input id="button" type="submit" name="install_sql_done" value="Done"{if !$can_finish} disabled title="Install at least one ICD-10 and one OPS-301 table first"{/if}></td></tr>
{else if $loop == 3}
<tr><td align="center">The database tables are being installed.</td></tr>
<tr><td align="center"><div class="c2x-progress" role="progressbar" aria-label="Installing database"><div class="c2x-progress-bar"></div></div></td></tr>
{/if}
</table>
