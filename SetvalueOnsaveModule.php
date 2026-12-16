<?php

namespace ISLH\SetvalueOnsaveModule;

use \REDCap as REDCap;
use \Form as Form;
use \Piping as Piping;

use ExternalModules\AbstractExternalModule;

class SetvalueOnsaveModule extends AbstractExternalModule
{
    const TAG = '@SETVALUE-ONSAVE';

    /**
     * After a form or survey is saved, set every field on it that has @SETVALUE-ONSAVE="..." to the
     * (piped) value in quotes, like @SETVALUE does when the page loads.
     */
    public function redcap_save_record($project_id, $record, $instrument, $event_id, $group_id, $survey_hash, $response_id, $repeat_instance)
    {
        // REDCap has already loaded this project for the save, so this comes from its per-request cache.
        $ihh_proj = new \Project($project_id);

        // Find the fields on this form that use the tag. This hook runs on every save of every form,
        // so this only uses metadata that is already in memory, and stops straight away if there are none.
        // 'misc' is the field annotation; 'element_type' is the field type.
        $ihh_tagged_fields = array();
        foreach($ihh_proj->getMetadata() as $ihh_field_name => $ihh_meta)
        {
            if($ihh_meta['form_name'] === $instrument && strpos((string)$ihh_meta['misc'], self::TAG) !== false)
                $ihh_tagged_fields[$ihh_field_name] = $ihh_meta;
        }
        if(empty($ihh_tagged_fields))
            return;

        // Work out where the data for this form lives in REDCap's 'array' data format, using the project's
        // repeating setup rather than guessing from the saved data:
        //   - repeating event:      [record]['repeat_instances'][event_id][''][instance]
        //   - repeating instrument: [record]['repeat_instances'][event_id][instrument][instance]
        //   - not repeating:        [record][event_id]   ($ihh_repeat_key = null)
        // This works the same for classic and longitudinal projects.
        if($ihh_proj->isRepeatingEvent($event_id))
            $ihh_repeat_key = '';
        else if($ihh_proj->isRepeatingForm($event_id, $instrument))
            $ihh_repeat_key = $instrument;
        else
            $ihh_repeat_key = null;

        foreach($ihh_tagged_fields as $ihh_field_name => $ihh_meta)
        {
            // DC: 2022/11/01 Use the REDCap functions to get the value in quotes after the tag.
            $svs_annotation = Form::getValueInQuotesActionTag($ihh_meta['misc'], self::TAG);

            // If no quoted value could be read from the tag (e.g. a missing quote), leave the field alone,
            // as native @SETVALUE does, rather than overwriting it with a blank value.
            if($svs_annotation === '')
                continue;

            // Pipe any [field] / smart variables in the value for this record, event and instance.
            // Piping normally formats dates the way the source field displays them (e.g. 16-12-2026), but REDCap only
            // saves date and datetime fields in Y-M-D format. So when this field is a date/datetime field, pipe dates
            // as Y-M-D. Other fields (e.g. a text box) get the date as it is displayed, the same as before.
            $svs_target_is_date = strpos((string)$ihh_meta['element_validation_type'], 'date') === 0;
            $svs_field_value = Piping::replaceVariablesInLabel($svs_annotation, $record, $event_id, $repeat_instance, array(), false, $project_id, false,
                                                               '', 1, false, false, null, null, $svs_target_is_date);
            if($svs_field_value == '______')
                $svs_field_value = null;

            // DC 2024/03/26, 2024-11-15 Checkboxes are saved as every option code => 1 (checked) or 0 (unchecked).
            // The value is a comma-separated list of codes (e.g. "1, 3") or a single code (e.g. "2"); codes that
            // aren't options on the field are ignored. The options (code => label) come from the field's choices.
            if($ihh_meta['element_type'] === 'checkbox')
            {
                $svs_checked = array_flip(array_map('trim', explode(',', (string)$svs_field_value)));
                $svs_save_value = array();
                foreach(array_keys($this->getChoiceLabels($ihh_field_name, $project_id)) as $svs_code)
                    $svs_save_value[$svs_code] = isset($svs_checked[$svs_code]) ? 1 : 0;

                // For the log, show the codes that were checked, e.g. '1, 3' (blank if none).
                $svs_log_value = implode(', ', array_keys($svs_save_value, 1));
            }
            else
            {
                $svs_save_value = $svs_field_value;
                $svs_log_value = $svs_field_value;
            }

            // Each tagged field is saved on its own, as native @SETVALUE sets each field independently:
            // an invalid value in one field (e.g. a radio label instead of its code) doesn't stop the others.
            $svs_save_data = array();
            if($ihh_repeat_key !== null)
                $svs_save_data[$record]['repeat_instances'][$event_id][$ihh_repeat_key][$repeat_instance][$ihh_field_name] = $svs_save_value;
            else
                $svs_save_data[$record][$event_id][$ihh_field_name] = $svs_save_value;

            $response = REDCap::saveData($project_id, 'array', $svs_save_data, 'overwrite');

            // DC 2023/09/20 Check the response for errors and log the result.
            // Every error REDCap returned is logged, one per line, so nothing is hidden.
            if(!empty($response['errors']))
                REDCap::logEvent('SETVALUE-ONSAVE', implode("\n", (array)$response['errors']), null, $record, $event_id, $project_id);
            else
                REDCap::logEvent('SETVALUE-ONSAVE', $ihh_field_name . ' = \'' . $svs_log_value . '\'', null, $record, $event_id, $project_id);
        }
    }
}
