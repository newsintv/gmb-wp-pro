import "jquery";

import PostEditor from "../admin/components/PostEditor";
import PremiumPostEditor from "./components/PremiumPostEditor";


const { locale, disable_event_dateselector, selected_locations, multiple, nonce } = pgmb_localize_template_editor;

jQuery(document).ready(function($) {
    new PostEditor(false, 'pgmb_template_editor',null,null,disable_event_dateselector);
    const APTemplateEditor = new PremiumPostEditor(false, 'pgmb_template_editor', locale, null, multiple, nonce);
    const BusinessSelector = APTemplateEditor.getBusinessSelector();


    BusinessSelector.setSelection(selected_locations);
    // BusinessSelector.getAccounts();
});

