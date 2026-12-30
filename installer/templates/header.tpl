<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
{$HEADER_EXTRAS}
<title>{$APP_NAME} Installation</title>
<link href="style.css?v=20261230n" rel="stylesheet" type="text/css" />
{literal}<style type="text/css">/* c2x-inline-installer-css */
body {
	margin: 0;
	font-family: verdana, arial, tahoma;
	font-size: 12px;
	color: #23484d;
	background-color: #eef3f3;
}
.c2x-card {
	max-width: 760px;
	margin: 24px auto;
	background-color: #ffffff;
	border-radius: 16px;
	box-shadow: 0 4px 24px rgba(13, 92, 99, 0.18);
	padding: 20px 28px 16px 28px;
	box-sizing: border-box;
}
.title {
	width: 100%;
	background-color: transparent;
	color: #0d5c63;
	font-size: 22px;
	font-weight: bold;
	border: none;
	height: 50px;
}
a {
	text-decoration: none;
	font-weight: bold;
	color: #0d5c63;
}
a:hover {
	text-decoration: underline;
	color: #c2502e;
}
input[type="text"], input[type="password"], select {
	border: 1px solid #b9c6c8;
	border-radius: 999px;
	height: 26px;
	padding: 2px 12px;
	box-sizing: border-box;
	font-family: verdana, arial, tahoma;
	font-size: 12px;
	background-color: #ffffff;
	color: #23484d;
}
input[type="text"]:focus, input[type="password"]:focus, select:focus {
	outline: none;
	border-color: #0d5c63;
	box-shadow: 0 0 0 2px rgba(13, 92, 99, 0.25);
}
input#button, input[type="submit"], input[type="reset"], input[type="button"] {
	background-color: #0d5c63;
	border: 1px solid #0d5c63;
	border-radius: 999px;
	padding: 5px 18px;
	font-family: verdana, arial, tahoma;
	font-size: 12px;
	font-weight: bold;
	color: #ffffff;
	cursor: pointer;
	margin-bottom: 2px;
}
input[type="reset"] {
	background-color: #ffffff;
	color: #0d5c63;
}
input#button:hover, input[type="submit"]:hover, input[type="button"]:hover {
	background-color: #c2502e;
	border-color: #c2502e;
	color: #ffffff;
}
.c2x-nav-btn {
	display: inline-block;
	border: 1px solid #0d5c63;
	border-radius: 999px;
	padding: 5px 18px;
	background-color: #ffffff;
	color: #0d5c63;
}
.c2x-nav-disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }
.c2x-nav-btn:hover {
	background-color: #0d5c63;
	color: #ffffff;
	text-decoration: none;
}
.content {
	width: 100%;
	margin: 0 auto;
	text-align: center;
}
.content p, .content li {
	text-align: left;
}
#accept_text, textarea.c2x-license-text {
	display: block;
	height: 520px;
	max-height: 70vh;
	width: 100%;
	min-width: 0;
	border: 1px solid #b9c6c8;
	border-radius: 16px;
	padding: 12px;
	box-sizing: border-box;
	background-color: #ffffff;
	font-family: verdana, arial, tahoma;
	font-size: 11px;
	line-height: 1.45;
}
.c2x-license-table, .c2x-license-table td { width: 100%; }
.footer {
	border: none;
	margin-top: 20px;
	padding: 6px 8px;
	font-size: 9px;
	text-align: center;
}
#install_block {
	width: 100%;
	border: none;
	margin-top: 20px;
	padding-top: 5px;
	padding-bottom: 5px;
	text-align: center;
}
#field_label {
	text-align: left;
	background-color: transparent;
	padding: 4px 12px 4px 0;
	border: none;
	white-space: nowrap;
}
#field_value {
	text-align: left;
	background-color: transparent;
	padding: 3px 0 3px 6px;
}
#field_separator {
	text-align: left;
	font-weight: bold;
	color: #c2502e;
	padding-top: 14px;
	padding-bottom: 4px;
}
#field_save {
	text-align: right;
	padding-top: 12px;
}
#field_reset {
	text-align: left;
	padding-left: 8px;
	padding-top: 12px;
}
/* Bootstrap Icons (inline SVG, MIT) for installer checks + password eye */
.c2x-check { display: inline-block; line-height: 0; vertical-align: middle; }
.c2x-check-ok { color: #198754; }
.c2x-check-warn { color: #e0a800; }
.c2x-check-err { color: #dc3545; }
.c2x-eye-btn { background: none; border: none; padding: 2px 4px; margin-left: 2px; cursor: pointer; color: #555; vertical-align: middle; line-height: 0; }
.c2x-eye-btn:hover, .c2x-eye-btn:focus { color: #000; }


input[type="submit"]:disabled { background-color: #9db8ba; border-color: #9db8ba; cursor: not-allowed; opacity: 0.65; }
input[type="submit"]:disabled:hover { background-color: #9db8ba; border-color: #9db8ba; }
#c2x-password-match { font-size: 11px; font-weight: bold; margin-left: 4px; }
.c2x-match-ok { color: #198754; }
.c2x-match-err { color: #dc3545; }

/* Capsule progress (DB install) — teal track, teal-to-coral fill */
.c2x-progress { width: 300px; max-width: 80vw; height: 18px; margin: 10px auto; background-color: #dcebea; border: 1px solid #0d5c63; border-radius: 999px; overflow: hidden; box-shadow: inset 0 1px 3px rgba(13,92,99,.25); }
.c2x-progress-bar { height: 100%; width: 40%; border-radius: 999px; background: linear-gradient(90deg, #0d5c63, #c2502e); animation: c2x-progress-slide 2s ease-in-out infinite; }
@keyframes c2x-progress-slide { 0% { transform: translateX(0); } 50% { transform: translateX(150%); } 100% { transform: translateX(0); } }
@media (prefers-reduced-motion: reduce) { .c2x-progress-bar { animation: none; width: 100%; opacity: .7; } }
</style>{/literal}

<link rel="icon" href="../favicon.ico?v=20261230k" type="image/x-icon" />
<link rel="apple-touch-icon" href="../apple-touch-icon.png" />
{literal}<script type="text/javascript">
function care2xStyleLicense(frame) {
	try {
		var doc = frame.contentDocument || frame.contentWindow.document;
		var style = doc.createElement('style');
		style.type = 'text/css';
		style.textContent = 'html,body{margin:0;padding:8px 12px;font-family:Verdana,Arial,Tahoma,sans-serif;font-size:11px;line-height:1.45;color:#23484d;background:#fff;box-sizing:border-box}table{width:100%!important;max-width:100%}td{padding:0}pre{white-space:pre-wrap;word-wrap:break-word;overflow-wrap:anywhere;font-family:Verdana,Arial,Tahoma,sans-serif;font-size:11px;line-height:1.45}font{font-size:inherit!important}p{font-size:11px;line-height:1.45}';
		doc.getElementsByTagName('head')[0].appendChild(style);
	} catch (e) {}
}
function care2xTogglePassword(btn) {
	var input = btn.parentNode.getElementsByTagName('input')[0];
	if (!input) { return; }
	var show = (input.type === 'password');
	input.type = show ? 'text' : 'password';
	btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
	btn.setAttribute('title', show ? 'Hide password' : 'Show password');
	var icons = btn.getElementsByTagName('span');
	for (var i = 0; i < icons.length; i++) {
		icons[i].style.display = (icons[i].className.indexOf(show ? 'c2x-eye-slash' : 'c2x-eye ') !== -1) ? '' : 'none';
	}
	input.focus();
}

function care2xValidateInstaller() {
	var save = document.getElementById('c2x-save-button');
	if (!save) { return; }
	/* Document scope, not form scope: the form historically sat directly
	   inside a <table>, so browsers foster-parented it and the inputs were
	   not form descendants -- form.querySelectorAll found nothing and the
	   form input listener never fired. */
	var fields = document.querySelectorAll('[data-c2x-required="1"]');
	var allFilled = fields.length > 0;
	for (var i = 0; i < fields.length; i++) {
		if (!fields[i].value || fields[i].value.replace(/^\s+|\s+$/g, '') === '') { allFilled = false; }
	}
	function checkPair(passwordName, confirmName, statusId) {
		var password = document.querySelector('[name="FIELDS[' + passwordName + ']"]');
		var confirm = document.querySelector('[name="FIELDS[' + confirmName + ']"]');
		var match = !!(password && confirm && password.value !== '' && password.value === confirm.value);
		var status = document.getElementById(statusId);
		if (status && confirm) {
			if (!confirm.value) { status.textContent = ''; status.className = ''; }
			else if (match) { status.textContent = 'Passwords match'; status.className = 'c2x-match-ok'; }
			else { status.textContent = 'Passwords do not match'; status.className = 'c2x-match-err'; }
		}
		if (confirm) { confirm.setCustomValidity(match || !confirm.value ? '' : 'Passwords do not match'); }
		return match;
	}
	var dbMatch = checkPair('db_password', 'db_confirm', 'c2x-db-password-match');
	var adminMatch = checkPair('admin_password', 'admin_confirm', 'c2x-password-match');
	save.disabled = !(allFilled && dbMatch && adminMatch);
}
function care2xInitInstallerValidation() {
	document.addEventListener('input', care2xValidateInstaller);
	document.addEventListener('change', care2xValidateInstaller);
	document.addEventListener('reset', function() { setTimeout(care2xValidateInstaller, 0); });
	care2xValidateInstaller();
}
if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', care2xInitInstallerValidation);
} else {
	care2xInitInstallerValidation();
}
</script>{/literal}
</head>

<body>
<div class="c2x-card">
<table class="title">
	<tr>
		<td width="150"><img src="images/care_logo.png?v=20261230k" alt="Care2X"></td>
		<td align="center">{$INSTALLER_PHASE}</td>
		<td width="150">&nbsp;</td>
	</tr>
</table>
  
<div class="content">
<table align=center>
