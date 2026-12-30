<?php
function TimeZoneHelper() {
	$all = timezone_identifiers_list();
	sort($all, SORT_STRING);
	return array_values($all);
}
?>
