<?php
/*
 * InstallerEngine class
 *
 * This is the main class for managing the
 * installation process
 *
 */
class InstallerEngine {
	var $config;

	var $phase;

	var $action_title;

	var $old_version = FALSE;

	var $special_actions = FALSE;

	var $settings_saved = FALSE;

	var $run_depth = 0;

	function __construct($config){
		if(!is_a($config, 'InstallerConfig')){
			ErrorStack::addError("Invalid configuration object passed in!", ERRORSTACK_FATAL, 'InstallerEngine');
		}

		$this->config = $config;
		$this->phase = 0;
	}

	function run(){
		// Hard recursion guard: phase transitions re-enter run(),
		// and a cycle (e.g. phase 5 verify fails -> phase 4, but
		// phase 4 with no incomplete actions -> phase 5) would
		// otherwise recurse until memory is exhausted building
		// the output string.
		if($this->run_depth > 8){
			return '<p class="c2x-installer-error">Installer stopped: too many internal step transitions. Restart the installation.</p>';
		}
		$this->run_depth++;
		try {
			return $this->runPhase();
		} finally {
			$this->run_depth--;
		}
	}

	function runPhase(){
		// A session that reached a later phase without saving the
		// Installation Settings (possible before the Continue gate)
		// must go back and save them; otherwise actions run with
		// empty field values (e.g. ADONewConnection('')).
		if($this->phase > 1 && $this->phase < 5 && empty($this->settings_saved)){
			$this->phase = 1;
		}
		$output = '';
		$field_form = '';
		$versions =& $this->config->getSetting('VERSION_SET');
		$smarty =& $GLOBALS['INSTALLER']['SMARTY'];

		if($this->phase == 0){
			$vc =& $this->config->getSetting('VERSION_CHECK');
			$this->old_version = $vc->getCurrentVersion();
			$this->special_actions = $vc->getSpecialActions($this->old_version);
			$smarty->assign('INSTALLED', $this->old_version !== FALSE);
			$smarty->assign('OLD_VERSION', $this->old_version);
			$smarty->assign('VERSION', $versions->getNewestVersion());
			$smarty->assign('LONG_VERSION', $versions->getNewestLongVersion());
			$output .= $smarty->fetch(Installer::getTemplatePath('version_check.tpl'));
			$smarty->assign('CAN_CONTINUE', true);
		}elseif($this->phase == 1){
			$fields = $versions->getFieldsForUpgrade($this->old_version);
			$field_count = count($fields);
			if($field_count == 0){
				$this->phase++;
				return $this->run();
			}

			if(isset($_REQUEST['save_data'])){
				// Save the data
				for($i = 0; $i < $field_count; $i++){
					$field =& $fields[$i];
					$field->saveField();
				}
				$this->settings_saved = TRUE;
				$this->phase++;
				return $this->run();
			}else{
				// Draw the form fields
				$field_form .= "<INPUT TYPE='hidden' name='save_data' value='true'>\n";
				for($i = 0; $i < $field_count; $i++){
					$field =& $fields[$i];
					$field_form .= $field->getHTML($smarty);
				}
				$smarty->assign('FORM_FIELDS', $field_form);
				$output .= $smarty->fetch(Installer::getTemplatePath('collect_data.tpl'));
			}
			$smarty->assign('CAN_CONTINUE', $this->settings_saved);
		}elseif($this->phase == 2){
			$tests =& $versions->getTestsForUpgrade($this->old_version);
			$test_count = count($tests);
			for($i = 0; $i < $test_count; $i++){
				$test =& $tests[$i];
				$test->perform();
				$smarty->assign('test', $test);
				$output .= $smarty->fetch(Installer::getTemplatePath('test_result.tpl'));
				$smarty->clearAssign('test');
			}
			if($versions->testsComplete($this->old_version)){
				$smarty->assign('CAN_CONTINUE', true);
			}else{
				$smarty->assign('CAN_CONTINUE', false);
			}
		}elseif($this->phase == 3){
			if(is_a($this->special_actions, 'ActionSet')){
				// Handle saving of data
				if(isset($_REQUEST['save_action'])){
					$actions =& $this->special_actions;
					$action_count = count($actions);
					for($i = 0; $i < $action_count; $i++){
						$action =& $actions[$i];
						if($action->isInteractive()){
							$action->dataSubmitted();
							$action->perform();
							$smarty->assign('ACTION', $action);
							$action_html .= $smarty->fetch(Installer::getTemplatePath('action_complete.tpl'));
							$smarty->clearAssign('ACTION');
						}
					}
				}

				// See whats next
				$actions =& $this->special_actions;
				$action_count = count($actions);
				for($i = 0; $i < $action_count; $i++){
					$action =& $actions[$i];
					if(!$action->success()){
						if($action->isInteractive()){
							$action_html .= $action->getHTML($smarty);
						}else{
							$action->perform();
							$smarty->assign('ACTION', $action);
							$action_html .= $smarty->fetch(Installer::getTemplatePath('action_complete.tpl'));
							$smarty->clearAssign('ACTION');
						}
					}
				}
				$smarty->assign('ACTION_HTML', $action_html);
				$output .= $smarty->fetch(Installer::getTemplatePath('actions.tpl'));
				$smarty->clearAssign('ACTION_HTML');

				if($versions->actionsComplete($this->old_version)){
					$smarty->assign('CAN_CONTINUE', true);
				}else{
					$smarty->assign('CAN_CONTINUE', false);
				}
			}else{
				$this->phase++;
				$output .= $this->run();
			}
		}elseif($this->phase == 4){
			$action_html = '';

			// Handle saving of data
			if(isset($_REQUEST['save_action'])){
				$actions =& $versions->getNextActionsForUpgrade($this->old_version);
				$action_count = count($actions);
				for($i = 0; $i < $action_count; $i++){
					$action =& $actions[$i];
					if($action->isInteractive()){
						$action->dataSubmitted();
						$action->perform();
						$smarty->assign('ACTION', $action);
						$action_html .= $smarty->fetch(Installer::getTemplatePath('action_complete.tpl'));
						$smarty->clearAssign('ACTION');
					}
				}
			}
			// See whats next
			$actions = $versions->getNextActionsForUpgrade($this->old_version);
			$action_count = count($actions);
			for($i = 0; $i < $action_count; $i++){
				$action =& $actions[$i];
				if(!$action->success()){
					if($action->isInteractive()){
						$action_html .= $action->getHTML($smarty);
					}else{
						$action->perform();
						$smarty->assign('ACTION', $action);
						$action_html .= $smarty->fetch(Installer::getTemplatePath('action_complete.tpl'));
						$smarty->clearAssign('ACTION');
					}
				}
			}
			if($action_count == 0){
				$this->phase++;
				return $this->run();
			}
			$this->action_title = $action->getTitle();
			$smarty->assign('ACTION_HTML', $action_html);
			$output .= $smarty->fetch(Installer::getTemplatePath('actions.tpl'));
			$smarty->clearAssign('ACTION_HTML');

			if($versions->actionsComplete($this->old_version)){
				$smarty->assign('CAN_CONTINUE', true);
			}else{
				$smarty->assign('CAN_CONTINUE', false);
			}
		}elseif($this->phase == 5) {
			// Lock/rename ONLY after every phase succeeded and the
			// installed app verifies (config written, DB reachable,
			// core tables + admin present). Any failure sends the
			// user back with the installer entry files intact.
			if(empty($this->settings_saved)){
				$this->phase = 1;
				return $this->run();
			}
			if(!$versions->testsComplete($this->old_version)){
				$this->phase = 2;
				return $this->run();
			}
			if(!$versions->actionsComplete($this->old_version)){
				$this->phase = 4;
				return $this->run();
			}
			$verify_error = $this->verifyInstalled();
			if($verify_error !== true && strpos($verify_error, 'placeholders') !== FALSE){
				// Mid-install recovery: an older build reported
				// "Configuration information saved" without replacing
				// any placeholder (PHP4-style constructor, dead on
				// PHP 8). Re-run ONLY Save System Configuration with
				// the saved settings -- schema, admin and catalogues
				// already installed are untouched -- then verify again.
				$versions->reset();
				while($version =& $versions->get()){
					$version->actions->reset();
					while($action =& $version->actions->get()){
						if(is_a($action, 'ReplaceString')){
							$action->perform();
							if($action->success()){
								$verify_error = $this->verifyInstalled();
							}
						}
					}
				}
			}
			if($verify_error !== true){
				$output .= '<p class="c2x-installer-error">Installation is not complete: '
					. htmlspecialchars($verify_error, ENT_QUOTES, 'UTF-8')
					. ' The installer has NOT been locked or renamed; fix the problem and continue.</p>';
				// Do NOT recurse into phase 4 here: with every
				// action complete, phase 4 has no next actions
				// and immediately advances back to phase 5,
				// which would verify-fail again -- infinite
				// recursion and memory exhaustion. Show the
				// reason and stop; reloading retries verify
				// once (phase 4 -> 5) after the fix.
				$this->phase = 4;
				$smarty->assign('CAN_CONTINUE', false);
				return $output;
			}
			foreach($versions->getFinalActions($this->old_version) as $finalAction){
				$finalAction->perform();
				$smarty->assign('ACTION', $finalAction);
				$output .= $smarty->fetch(Installer::getTemplatePath('action_complete.tpl'));
				$smarty->clearAssign('ACTION');
				if(!$finalAction->success()){
					// e.g. LOCK created but rename failed: stop,
					// do not claim finished.
					$smarty->assign('CAN_CONTINUE', false);
					return $output;
				}
			}

			$output .= $smarty->fetch(Installer::getTemplatePath('finished.tpl'));

			$url = str_replace('installer', '', dirname($_SERVER['SCRIPT_NAME']));
			$smarty->assign('APP_URL', $url);
			$smarty->assign('FINISHED', true);
		}

		return $output;
	}


	// Returns true only when the installed system actually runs:
	// config file written with real values (no INSTALL_* placeholders),
	// database reachable with the saved credentials, core schema
	// present, and the administrator account created.
	function verifyInstalled(){
		$config_file = APP_PATH.'/include/core/inc_init_main.php';
		$config = is_file($config_file) ? @file_get_contents($config_file) : false;
		if($config === false){
			return 'configuration file is missing.';
		}
		if(preg_match('/INSTALL_[A-Z0-9_]+/', $config)){
			return 'configuration file still holds installer placeholders (Save System Configuration did not complete).';
		}
		$get = function($name){
			$field = $this->getField($name);
			return ($field && isset($field->value)) ? $field->value : '';
		};
		if(!function_exists('mysqli_connect')){
			return 'mysqli extension is not available to verify the database.';
		}
		mysqli_report(MYSQLI_REPORT_OFF);
		$db = @mysqli_connect($get('db_server'), $get('db_user'), $get('db_password'), $get('db_database'));
		if(!$db){
			return 'cannot connect to the database with the saved settings.';
		}
		foreach(array('care_person', 'care_users') as $table){
			$res = @mysqli_query($db, "SHOW TABLES LIKE '".$table."'");
			if(!$res || mysqli_num_rows($res) == 0){
				mysqli_close($db);
				return 'core table '.$table.' is missing (database schema did not complete).';
			}
		}
		$admin = mysqli_real_escape_string($db, $get('admin_user'));
		$res = @mysqli_query($db, "SELECT login_id FROM care_users WHERE login_id='".$admin."' LIMIT 1");
		$admin_ok = $res && mysqli_num_rows($res) > 0;
		mysqli_close($db);
		if(!$admin_ok){
			return 'administrator account was not created.';
		}
		return true;
	}

	function &getSetting($name){
		return $this->config->getSetting($name);
	}

	function &getField($name){
		$versions =& $this->config->getSetting('VERSION_SET');
		$return = $versions->getField($name);
		return $return;
	}

	function previousStep(){
		if($this->phase > 0){
			$this->phase--;
		}
	}

	function nextStep(){
		$versions =& $this->config->getSetting('VERSION_SET');
		if($this->phase == 2){
			if($versions->testsComplete($this->old_version)){
				$this->phase = 3;
			}
		}elseif($this->phase == 3){
			if($versions->actionsComplete($this->old_version)){
				$this->phase = 4;
			}
		}elseif($this->phase == 1){
			if($this->settings_saved){
				$this->phase = 2;
			}
		}elseif($this->phase == 4){
			// Never advance to Finished (lock/rename) while any
			// install action has failed or not yet run.
			if($this->settings_saved && $versions->actionsComplete($this->old_version)){
				$this->phase = 5;
			}
		}elseif($this->phase == 5){
			return;
		}else{
			$this->phase++;
		}


	}

	function getPhaseName(){
		$name = 'Unknown';
		switch($this->phase){
			case 0:
				$name = 'Introduction';
				break;
			case 1:
				$name = 'Installation Settings';
				break;
			case 2:
				$name = 'System Checks';
				break;
			case 3:
				$name = 'Special Actions';
				break;
			case 4:
				$name = $this->action_title;
				break;
			case 5:
				$name = 'Finished';
				break;
		}

		return $name;
	}
}
?>
