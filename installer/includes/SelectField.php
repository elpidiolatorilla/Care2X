<?php
/*
 * SelectField
 *
 * This class represents a select field that will
 * collect choice from the user.
 */
class SelectField extends Field {

    var $options;

    var $values;

    function __construct($name, $label, $options, $values, $default) {
        parent::__construct($name, $label, 'select', $default);

        $this->options = $options;
        $this->values = $values;
        $this->value = $default;
    }
    function saveField() {
        if (isset($_REQUEST['FIELDS'][$this->name])
            && in_array($_REQUEST['FIELDS'][$this->name], $this->values, true)) {
            $this->value = $_REQUEST['FIELDS'][$this->name];
        } else {
            // A select always has a valid choice; never save '' (that
            // produced ADONewConnection('') / missing-driver errors).
            $this->value = $this->default;
        }
        $this->completed = true;
    }
}
?>
