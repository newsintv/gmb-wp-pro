import "jquery";

import PremiumPostEditor from "./components/PremiumPostEditor";

import { POST_EDITOR_CALLBACK_PREFIX }  from "../admin/settings";

import LocalizedCronSelector from "./components/LocalizedCronSelector";

const { locale, multiple, template_selected_locations, nonce } = mbp_localize_script;

jQuery(document).ready(function($) {

     const AutoPostEditor = new PremiumPostEditor(false, POST_EDITOR_CALLBACK_PREFIX, locale, null, multiple, nonce);

     const BusinessSelector = AutoPostEditor.getBusinessSelector();
     BusinessSelector.setSelection(template_selected_locations);

     new LocalizedCronSelector($('#pgmb-evergreen-schedule'), $('#pgmb-evergreen-schedule-value'), locale);
});