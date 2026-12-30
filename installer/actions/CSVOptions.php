<?php
/*
 * CSVOptions Class
 *
 * Optional ICD-10 / OPS-301 catalogues. The two catalogues go
 * hand in hand: several files may be queued with checkboxes, and
 * Done stays disabled (client and server side) until at least one
 * ICD-10 and one OPS-301 table are fully installed.
 */
class CSVOptions extends SQLOptions {

	var $queue = array();
	var $installed_files = array();
	var $expected_counts = array();
	var $installed_checked = false;

	function __construct($title, $params){
		parent::__construct($title, $params);
	}

	// Sessions created by an older installer build unserialize
	// without the properties above; initialise them lazily so a
	// package applied mid-install keeps working.
	function ensureState(){
		if (!isset($this->queue) || !is_array($this->queue))
			$this->queue = array();
		if (!isset($this->installed_files) || !is_array($this->installed_files))
			$this->installed_files = array();
		if (!isset($this->expected_counts) || !is_array($this->expected_counts))
			$this->expected_counts = array();
		if (!isset($this->installed_checked))
			$this->installed_checked = false;
		if (!isset($this->file) || !is_string($this->file))
			$this->file = "";
		// Drop empty/non-string queue entries from a stale or
		// hand-refreshed session; they must never reach fopen().
		$this->queue = array_values(array_filter($this->queue, function($entry){
			return is_string($entry) && $entry !== '';
		}));
	}

	// Catalogue CSVs are mixed encoding: most are latin1/cp1252,
	// a few (icd10_bg, icd10_it, ops301_es) are UTF-8. The
	// connection charset must match the file being loaded:
	// with a utf8mb4 connection MySQL 8 gives prepared-statement
	// parameters the utf8mb4_0900_ai_ci collation, and conversion
	// from that collation into the latin1 catalogue tables is
	// impossible ("Conversion from collation utf8mb4_0900_ai_ci
	// into latin1_general_ci impossible for parameter").
	// Streamed in chunks: never load a whole catalogue CSV
	// (OPS DE is ~1.5 MB) into memory just to sniff encoding.

	// Split off a trailing incomplete UTF-8 sequence (if any)
	// so chunked encoding checks never judge a character that
	// straddles a chunk boundary as invalid.
	function utf8CarrySplit($data){
		$len = strlen($data);
		for ($i = 1; $i <= 4 && $i <= $len; $i++) {
			$byte = ord($data[$len - $i]);
			if ($byte < 0x80)
				break;
			if ($byte >= 0xC0) {
				$need = $byte >= 0xF0 ? 4 : ($byte >= 0xE0 ? 3 : 2);
				if ($i < $need)
					return array(substr($data, 0, $len - $i), substr($data, $len - $i));
				break;
			}
		}
		return array($data, '');
	}

	function detectCsvCharset($file){
		$handle = @fopen($file, 'rb');
		if (!$handle)
			return 'latin1';
		$has_high = false;
		$valid_utf8 = function_exists('mb_check_encoding');
		$carry = '';
		while (!feof($handle)) {
			$chunk = fread($handle, 65536);
			if ($chunk === false || $chunk === '')
				break;
			if (!$has_high && preg_match('/[\x80-\xFF]/', $chunk))
				$has_high = true;
			if ($valid_utf8) {
				// Keep a tail so a multibyte character split
				// across chunks is not judged invalid.
				list($data, $carry) = $this->utf8CarrySplit($carry . $chunk);
				if (!mb_check_encoding($data, 'UTF-8'))
					$valid_utf8 = false;
			}
			if ($has_high && !$valid_utf8)
				break;
		}
		fclose($handle);
		if ($valid_utf8 && $carry !== '' && !mb_check_encoding($carry, 'UTF-8'))
			$valid_utf8 = false;
		return ($has_high && $valid_utf8) ? 'utf8mb4' : 'latin1';
	}

	function csvHasNonLatin1($file){
		$handle = @fopen($file, 'rb');
		if (!$handle)
			return false;
		$carry = '';
		while (!feof($handle)) {
			$chunk = fread($handle, 65536);
			if ($chunk === false || $chunk === '')
				break;
			list($data, $carry) = $this->utf8CarrySplit($carry . $chunk);
			if (preg_match('/[^\x00-\xFF]/u', $data)) {
				fclose($handle);
				return true;
			}
		}
		fclose($handle);
		return $carry !== '' && preg_match('/[^\x00-\xFF]/u', $carry);
	}

	function applyCsvCharset($db, $file, $table){
		if ($this->type != 'mysqli' || !method_exists($db, 'setCharSet'))
			return true;
		$charset = $this->detectCsvCharset($file);
		if (!$db->setCharSet($charset))
			return false;
		if ($charset == 'utf8mb4') {
			// utf8mb4_general_ci converts into latin1 columns;
			// the MySQL 8 default utf8mb4_0900_ai_ci does not.
			if (!$db->Execute("SET collation_connection = 'utf8mb4_general_ci'"))
				return false;
			// Characters outside latin1 (e.g. Bulgarian Cyrillic)
			// cannot be stored in a latin1 table at all: convert
			// that catalogue table to utf8mb4 before loading.
			if ($this->csvHasNonLatin1($file)) {
				if (!$db->Execute("ALTER TABLE `".$table."` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"))
					return false;
			}
		}
		return true;
	}

	function catalogueGroup($file){
		$base = basename($file);
		if (strpos($base, 'icd10_') === 0)
			return 'icd';
		if (strpos($base, 'ops301_') === 0)
			return 'ops';
		return '';
	}

	function expectedRowCount($file){
		$this->ensureState();
		if (isset($this->expected_counts[$file]))
			return $this->expected_counts[$file];
		if (!is_string($file) || $file === '' || !is_readable($file))
			return 0;
		$count = 0;
		$handle = @fopen($file, "r");
		if ($handle) {
			while (($values = fgetcsv($handle, 32768, ";")) !== false) {
				if (isset($values[0]) && $values[0] !== null && $values[0] !== '')
					$count++;
			}
			fclose($handle);
		}
		$this->expected_counts[$file] = $count;
		return $count;
	}

	// Installed state is read back from the database, not only
	// remembered in the session, so tables installed before this
	// package was applied (or in an earlier pass) still count.
	// A table counts only when it holds the full CSV row count;
	// a partial load from a failed attempt does not enable Done.
	function refreshInstalled(){
		$this->ensureState();
		$saved_loop = $this->loop;
		if ($this->prepareParameters() === FALSE)
			return false;
		$db = $this->connect();
		$this->loop = $saved_loop;
		if ($db === FALSE)
			return false;
		foreach ($this->file_list as $file) {
			if (!is_string($file) || $file === '')
				continue;
			$table = "care_".basename($file, ".csv");
			$rs = @$db->Execute("SELECT COUNT(*) FROM `".$table."`");
			if ($rs && !$rs->EOF) {
				$rows = (int)$rs->fields[0];
				if ($rows > 0 && $rows === $this->expectedRowCount($file))
					$this->installed_files[$file] = $rows;
				else
					unset($this->installed_files[$file]);
			}
		}
		$this->installed_checked = true;
		return true;
	}

	function hasInstalledGroup($group){
		$this->ensureState();
		foreach (array_keys($this->installed_files) as $file) {
			if ($this->catalogueGroup($file) === $group)
				return true;
		}
		return false;
	}

	function canFinish(){
		return $this->hasInstalledGroup('icd') && $this->hasInstalledGroup('ops');
	}

	function perform(){
		$this->ensureState();
		if (empty($this->loop)) {
			$this->loop = 1;
		}
		elseif ($this->loop == 5) {
			// Done was pressed: re-verify against the database
			// before completing, whatever the page showed.
			if (!$this->refreshInstalled() || !$this->canFinish()) {
				$this->loop = 1;
				$this->result = INSTALLER_ACTION_FAIL;
				$this->result_message = "Install at least one ICD-10 and one OPS-301 table before clicking Done.";
				return $this->result;
			}
			$this->result = INSTALLER_ACTION_SUCCESS;
			$this->result_message = "Completed optional database table installation.";
			return $this->result;
		}

		if($this->prepareParameters() === FALSE){
			$this->result = INSTALLER_ACTION_FAIL;
			$this->loop = 1;
			return $this->result;
		}

		// Refresh / no-selection guard: a bare save_action
		// refresh (no Install/Done POST) reaches perform() with
		// nothing queued. That must be idempotent -- show the
		// optional-tables list again, never fopen('') (PHP 8
		// ValueError, HTTP 500). Only files queued by an
		// explicit Install click may install: a lone $this->file
		// left over from an older build's session is cleared,
		// not installed, and queue entries are re-validated
		// against the rebuilt file list.
		$this->queue = array_values(array_intersect($this->queue, $this->file_list));
		if (!in_array($this->file, $this->queue, true))
			$this->file = !empty($this->queue) ? $this->queue[0] : "";
		if (empty($this->queue) || $this->file === '') {
			$this->file = "";
			if ($this->result === INSTALLER_ACTION_SUCCESS)
				$this->result = INSTALLER_ACTION_FAIL;
			if (!$this->installed_checked)
				$this->refreshInstalled();
			$this->loop = 1;
			return $this->result;
		}

		$file = $this->file;
		if(empty($file) || !is_readable($file)){
			$this->result = INSTALLER_ACTION_FAIL;
			$this->result_message = "Could not read file $file.";
			$this->loop = 2;
			return $this->result;
		}
		else if ($this->loop < 3) {
			$this->loop = 3;
			$this->result = INSTALLER_ACTION_WARNING;
			$this->result_message = "The database tables you selected are being installed, this may take several minutes especially for larger code packs.";
			return $this->result;
		}

		# Connect to the DB
		$db = $this->connect();
		if ($db === FALSE)
			return $this->result;

		# Open the file for reading (guarded: never fopen('')
		# or an unreadable path -- both fatal/warn on PHP 8)
		$handle = ($file !== '' && is_readable($file)) ? @fopen($file, "r") : false;
		if (!$handle) {
			$this->result = INSTALLER_ACTION_FAIL;
			$this->result_message = "Could not open file $file for reading.";
			$this->loop = 2;
			return $this->result;
		}

		# The name of the table is the name of the file without the extention and with prefix "care_"
		$table = "care_".basename($file, ".csv");

		# Match the connection charset to this CSV before any
		# prepared INSERT (see detectCsvCharset).
		if (!$this->applyCsvCharset($db, $file, $table)) {
			fclose($handle);
			$this->result_message = "Error setting character set for ".basename($file).": ".$db->ErrorMsg();
			$this->result = INSTALLER_ACTION_FAIL;
			$this->loop = 2;
			return $this->result;
		}

		# Read the first line to get the number of table columns
		$columns = fgetcsv($handle, 32768, ";");
		rewind($handle);

		# Clear any partial/previous load first so retrying a
		# failed or already-installed catalogue cannot duplicate
		# rows or die on the primary key.
		@$ok = $db->Execute("DELETE FROM `".$table."`");
		if (!$ok) {
			fclose($handle);
			$this->result_message = "Error clearing table $table: ".$db->ErrorMsg();
			$this->result = INSTALLER_ACTION_FAIL;
			$this->loop = 2;
			return $this->result;
		}

		$sql_template = "INSERT INTO ".$table." VALUES (".implode(",", array_fill(0, count($columns), "?")).");";
		$sql = $db->Prepare($sql_template);

		$query_count = 0;
		while (($values = fgetcsv($handle, 32768, ";")) !== false) {
			if (isset($values[0]) && $values[0] !== null && $values[0] !== '') {
				$values = array_map('stripslashes', $values);
				@$ok = $db->Execute($sql, $values);
				if (!$ok) {
					fclose($handle);
					$this->result_message = "Error loading ".basename($file)." into $table: ".$db->ErrorMsg();
					$this->result = INSTALLER_ACTION_FAIL;
					$this->loop = 2;
					return $this->result;
				}
				$query_count++;
			}
		}
		fclose($handle);

		$this->installed_files[$file] = $query_count;
		// Drop the finished file from the queue; keep the rest.
		$this->queue = array_values(array_diff($this->queue, array($file)));
		$this->file = "";

		if (!empty($this->queue)) {
			// More catalogues queued: show progress and let the
			// refresh cycle install the next one.
			$this->file = $this->queue[0];
			$this->loop = 3;
			$this->result = INSTALLER_ACTION_WARNING;
			$this->result_message = "Loaded ".basename($file)." ($query_count rows). Installing ".basename($this->file)." next.";
			return $this->result;
		}

		$this->result = INSTALLER_ACTION_WARNING;
		$this->result_message = "Loaded database table ".basename($file)." with $query_count queries";
		$this->loop = 1;
		return $this->result;
	}

	function prepareParameters(){
		$this->ensureState();
		// Always rebuild the file list: older builds removed
		// installed files from it, and a mid-install session
		// must see the full ICD/OPS list again.
		$this->params_prepared = false;
		if ($this->prepareDBParameters() === FALSE)
			return FALSE;

		if(!isset($this->params['files']) || !is_array($this->params['files']) || count($this->params['files']) == 0){
			$this->result_message = "You must provide a files parameter that is an array of the files to load";
			return FALSE;
		}
		$this->file_list = array();
		foreach($this->params['files'] as $file){
			if(is_dir($file)) {
				$entries = scandir($file);
				sort($entries);
				foreach ($entries as $entry) {
					if (preg_match("/^.*\.csv$/",$entry)) {
						$pretty_name = ucwords(str_replace("_"," ",preg_replace("/^(.*)\.csv/","\$1",$entry)));
						$this->file_list[$pretty_name] = $file . "/" . $entry;
					}
				}
			}
			else if (file_exists($file)) {
				$pretty_name = ucwords(str_replace("_"," ",preg_replace("/^.*\/(.*)\.csv$/","\$1",$file)));
				$this->file_list[$pretty_name] = $file;
			}
		}
		ksort($this->file_list);
		$this->params_prepared = true;
		return true;
	}

	function getHTML($smarty){
		$this->ensureState();
		if($this->prepareParameters() === FALSE){
			$this->result = INSTALLER_ACTION_FAIL;
			$this->loop = 1;
			return $this->result;
		}
		if ($this->loop != 3 && !$this->installed_checked)
			$this->refreshInstalled();

		$icd_files = array();
		$ops_files = array();
		foreach ($this->file_list as $name => $file) {
			if ($this->catalogueGroup($file) === 'ops')
				$ops_files[$name] = $file;
			else
				$icd_files[$name] = $file;
		}
		$smarty->assign("files", $this->file_list);
		$smarty->assign("icd_files", $icd_files);
		$smarty->assign("ops_files", $ops_files);
		$smarty->assign("installed_files", $this->installed_files);
		$smarty->assign("queued_files", $this->queue);
		$smarty->assign("can_finish", $this->canFinish());
		$smarty->assign("loop", $this->loop);
		$smarty->assign('ACTION', $this);
		if ($this->loop == 3 && ($this->file === '' || empty($this->queue)))
			$this->loop = 1;
		if ($this->loop == 3) {
			$es =& $GLOBALS['INSTALLER']['SMARTY'];
			$es->assign('HEADER_EXTRAS','<META HTTP-EQUIV=Refresh CONTENT="2; URL=install.php?save_action=true">');
		}
		return $smarty->fetch(Installer::getTemplatePath('action_sql_options.tpl'));
	}

	function dataSubmitted(){
		$this->ensureState();
		if (isset($_POST['install_sql_done'])) {
			// Server-side gate, not just the disabled button.
			if (!$this->refreshInstalled() || !$this->canFinish()) {
				$this->loop = 1;
				$this->result = INSTALLER_ACTION_FAIL;
				$this->result_message = "Install at least one ICD-10 and one OPS-301 table before clicking Done.";
				return $this->result;
			}
			$this->loop = 5;
			return $this->result;
		}
		else if (isset($_POST['install_sql'])) {
			if($this->prepareParameters() === FALSE){
				$this->result = INSTALLER_ACTION_FAIL;
				return $this->result;
			}
			$selected = array();
			if (isset($_POST['optfile'])) {
				// Checkboxes post optfile[]; accept the old
				// single radio value too.
				$posted = is_array($_POST['optfile']) ? $_POST['optfile'] : array($_POST['optfile']);
				foreach ($posted as $candidate) {
					if (in_array($candidate, $this->file_list, true)
						&& !in_array($candidate, $selected, true))
						$selected[] = $candidate;
				}
			}
			if (empty($selected)) {
				$this->loop = 1;
				$this->result = INSTALLER_ACTION_FAIL;
				$this->result_message = "Select at least one ICD-10 and one OPS-301 table to install.";
				return $this->result;
			}
			// ICD and OPS go hand in hand: the selection plus
			// whatever is already installed must cover both.
			$this->refreshInstalled();
			$groups = array('icd' => $this->hasInstalledGroup('icd'),
							'ops' => $this->hasInstalledGroup('ops'));
			foreach ($selected as $file)
				$groups[$this->catalogueGroup($file)] = true;
			if (!$groups['icd'] || !$groups['ops']) {
				$this->loop = 1;
				$this->result = INSTALLER_ACTION_FAIL;
				$this->result_message = "ICD-10 and OPS-301 go hand in hand: select at least one of each.";
				return $this->result;
			}
			// Queue ICD files first, then OPS files.
			$this->queue = array();
			foreach (array('icd', 'ops') as $group) {
				foreach ($selected as $file) {
					if ($this->catalogueGroup($file) === $group)
						$this->queue[] = $file;
				}
			}
			$this->file = $this->queue[0];
			$this->loop = 1;
			$this->result = INSTALLER_ACTION_FAIL;
			$this->result_message = "Installing selected tables.";
			return $this->result;
		}
		// No Install/Done POST (e.g. browser refresh of
		// install.php?save_action=true): change nothing.
		// perform() then returns the optional-tables list.
		return false;
	}
}
?>
