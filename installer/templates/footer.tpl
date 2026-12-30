</table>
		{if $FINISHED}
			<div id="install_block">
				<a class="c2x-nav-btn" href="{$APP_URL}">Start using Care2x</a>
			</div>
		{else}
			<table id="install_block">
			<tr>
				<td align="left"><a class="c2x-nav-btn" href="{$smarty.server.PHP_SELF}?restart_installer=true">Restart Installation</a></td>
				{if $CAN_CONTINUE}
				<td align="right"><a class="c2x-nav-btn" href="{$smarty.server.PHP_SELF}?next_step=true">Continue...</a></td>
				{else}
				<td align="right"><span class="c2x-nav-btn c2x-nav-disabled" aria-disabled="true" title="Save the settings first">Continue...</span></td>
				{/if}
			</tr>
			</table>
		{/if}
	</div>

	<div class="footer">
		<table width="100%" border=0 cellpadding=0 cellspacing=0>
			<tr>
				<td>
					<p align="center">
					<a href="http://www.care2x.org/">Care2x Home</a> ::
					<a href="https://github.com/elpidiolatorilla/Care2X/wiki">Wiki</a> ::
					<a href="https://github.com/elpidiolatorilla/Care2X/discussions">Discussion board</a> ::
					<a href="https://github.com/elpidiolatorilla/Care2X">Repository</a> ::
					<a href="../copy_notice.txt">Copyright Notice</a>
				</td>
				<td align="right" valign="bottom">
					&nbsp;</td>
			</tr>
		</table>
	</div>
</div>
</body>
</html>
