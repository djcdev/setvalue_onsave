# REDCap module: Setvalue On Save

This REDCap External Module adds the **@SETVALUE-ONSAVE** action tag. It works like REDCap's built-in
**@SETVALUE** tag, but sets the field's value on the server **when a data entry form or survey is saved**,
not when the page loads.

`@SETVALUE` fills in a value in the browser when the page is opened. `@SETVALUE-ONSAVE` sets the value
every time the form is saved, after the other data on the form has been saved, so it can pipe in values
that were entered on the same page.

## Prerequisites
- REDCap 14.6.4 or later (LTS 15.0.9 or later).
- Tested on REDCap 17.3.37 with PHP 8.5.

## Easy Installation

For REDCap administrators:

- Obtain this module from the Consortium [REDCap Repo](https://redcap.vumc.org/consortium/modules/index.php) from the Control Center.
- Go to **Control Center > External Modules** and enable **Setvalue On Save**.

## Manual Installation

For REDCap administrators:

- Copy this module into `<redcap-root>/modules/setvalue_onsave_v<version>` (for example `setvalue_onsave_v1.0.0`).
- Go to **Control Center > External Modules** and enable **Setvalue On Save**.

## Project Configuration

- To activate this module for a project, go to the project home page, click on the
  **External Modules - Manage** link and enable the **Setvalue On Save** module.
- There are no settings to configure.

## Usage

Add the tag to a field's **Action Tags / Field Annotation**, with the value in single or double quotes:

```
@SETVALUE-ONSAVE='value'
```

The value can be fixed text, or can use piping and smart variables, just as with `@SETVALUE`:

| Example | Sets the field to |
|---|---|
| `@SETVALUE-ONSAVE='Complete'` | The text `Complete` |
| `@SETVALUE-ONSAVE='[visit_date]'` | The value of `visit_date` |
| `@SETVALUE-ONSAVE='[first_name] [last_name]'` | Both names, separated by a space |
| `@SETVALUE-ONSAVE='[other_radio:value]'` | The code of the option selected in `other_radio` |
| `@SETVALUE-ONSAVE='[other_checkbox:value]'` | The same options as checked in `other_checkbox` |

After adding the tag, open a record, enter the source data and do a **Save & Stay** to check that the
field is set as expected. The field can then be hidden (for example with `@HIDDEN`) if you don't want
users to see it.

### Multiple-choice fields: use option codes

For **radio**, **dropdown**, **yes/no**, **true/false** and **checkbox** fields, the value must be the
option **code**, not its label. This is the same as `@SETVALUE`.

When piping from another multiple-choice field, add `:value` so the code is piped instead of the label:

```
@SETVALUE-ONSAVE='[other_radio:value]'      ✔ pipes the code, e.g. 2
@SETVALUE-ONSAVE='[other_radio]'            ✘ pipes the label, e.g. "Yes", which is rejected
```

### Checkboxes

For a checkbox field, give a comma-separated list of the codes to check, for example
`@SETVALUE-ONSAVE='1, 3'`, or pipe another checkbox field with `[other_checkbox:value]`.

The listed codes are checked and **every other option is unchecked**. Codes that aren't options on the
field are ignored.

### Dates

A date or datetime field can be set from another date or datetime field in any format, for example
`@SETVALUE-ONSAVE='[visit_date]'`, even if the two fields use different formats (Y-M-D, M-D-Y or D-M-Y).

A text field set from a date field gets the date as it is displayed in the source field, for example `16-12-2026`.

### Blank values

If the piped value is blank (for example, the source field is empty), the field is **cleared** when the
form is saved.

If no value can be read from the tag (for example, a missing closing quote), the field is left unchanged.

### Repeating instruments and events

The module sets the field on the same record, event and instance that was saved. It works in classic
and longitudinal projects, with repeating instruments and with repeating events.

### Which fields are set

Only fields on the **form or survey being saved** are set. A field with the tag on another form is set
the next time that form is saved.

### Logging

Each field set by the module adds a **SETVALUE-ONSAVE** entry to the project's **Logging** page, showing
the field and the value set (for checkboxes, the codes that were checked).

If REDCap rejects a value, for example a label instead of an option code, that field is not changed and
the error is logged in a **SETVALUE-ONSAVE** entry. Other tagged fields on the form are still set.
