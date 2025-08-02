import * as $ from 'jquery';

import LocalizedCronSelector from "./LocalizedCronSelector";
import BusinessSelector from "../../admin/components/BusinessSelector";
import {addFilter} from "@wordpress/hooks";


let PremiumPostEditor = function(ajax, ajax_prefix, locale, loadingCallback, multiple, nonce){
    let ajaxEnabled = ajax || false;

    let cronSelector;

    if($('.mbp-cron-selector').length){
        cronSelector = new LocalizedCronSelector($('.mbp-cron-selector'), $('#mbp-cron-value-container'), locale);
    }

    const businessSelector = new BusinessSelector($('.mbp-business-selector-container'), ajax_prefix, document.querySelector('.mbp-business-selector-container'), loadingCallback, multiple, false, nonce);

    addFilter('pgmb-load-posteditor-field', 'post-to-google-my-business/pgmb-load-posteditor-field',function(field, name, value){
        if(name === "mbp_selected_location"){
            businessSelector.setSelection(value);
            return false;
        }
        return field;
    });

    /**
     *
     * @returns {BusinessSelector}
     */
    this.getBusinessSelector = function(){
        return businessSelector;
    }

    $('.mbp-datepicker').datetimepicker({
        showOn: "button",
        buttonText: "",
        timeFormat: "HH:mm",
        dateFormat : 'yy-mm-dd',
        showTimezone: false,
        minDate : 0,
        constrainInput: false
    });



    $(document).on("mbpLoadPost", function(e){
        if(!cronSelector){ return; } //Cronselector doesnt exist in starter version
        let cronValue = $('#mbp-cron-value-container').val();
        cronSelector.setCron(cronValue); //-- Pro
    });

    $(document).on("mbpLoadFormDefaults", function(e){
        if(!cronSelector){ return; }
        cronSelector.setCron(cronDefaultValue);
    });

    /**
     * Switch various "stop after" states
     */
    $('#mbp-repost-stop-after').change(function () {
        let current = $(this).val();
        const both = $('.mbp-repost-date, .mbp-repost-executions');
        const executions = $('.mbp-repost-executions');
        const date = $('.mbp-repost-date');
        switch (current) {
            case 'date':
                executions.hide();
                date.show();
                break;
            case 'executions':
                executions.show();
                date.hide();
                break;

            case 'never':
            default:
                both.hide();
        }
    });

    $('#mbp_product_category').change(function(){
       let value = $(this).val();
       let custom_cat_field_container = $('#pgmb_custom_cat_container');

       if(value === 'custom'){
           custom_cat_field_container.show();
       }else{
           custom_cat_field_container.hide();
       }
    });

    $('#mbp_product_pricerange').change(function () {
        if (this.checked) {
            $('#product_maxprice').fadeIn('fast');
            // $('#product_minprice').attr('placeholder', mbp_localize_script.price_min);
            $('#product_minprice').attr('placeholder', "Min");
        } else {
            $('#product_maxprice').fadeOut('fast');
            // $('#product_minprice').attr('placeholder', mbp_localize_script.price_price);
            $('#product_minprice').attr('placeholder', "Price");
        }
    });

    $('#mbp_scheduled_date').focus(function () {
        const checkbox = $('#mbp_schedule');
        checkbox.attr('checked', true);
        checkbox.trigger("change");
    });

    $('input.mbp-topic-type').change(function(){
        let val = $(this).val();
        let buttonSelector = $('.mbp-button-type');
        if(val === 'PRODUCT'){
            $("option:not([value=''],[value='VISIT_SITE'])", buttonSelector).prop("disabled", true);
            $("option[value='VISIT_SITE']", buttonSelector).attr('disabled', false);
            $("option[value='']", buttonSelector).attr('disabled', false);
        }else{
            $("option", buttonSelector).attr('disabled', false);
            $("option[value='VISIT_SITE']", buttonSelector).attr('disabled', true);
        }
    });


    if(!ajaxEnabled){
        //trigger changes

        $('#mbp-repost-stop-after').trigger("change");
        $('#mbp_product_category').trigger("change");
        $('#mbp_product_pricerange').trigger("change");
        //Update the cron selector
        (function(){
            if(!cronSelector){ return; } //Cronselector doesnt exist in starter version
            let cronValue = $('#mbp-cron-value-container').val();
            cronSelector.setCron(cronValue); //-- Pro
        })();

    }



};



export default PremiumPostEditor;
