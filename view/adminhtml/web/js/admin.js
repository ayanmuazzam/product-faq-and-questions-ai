jQuery(document).ready(function ($){

    jQuery('.ext-pfaq-select-products').select2({
        ajax: {
            url: localizedData.ajaxUrl,
            dataType: 'json',
            delay: 250, // Slight delay to prevent too many requests
            data: function(params) {
                return {
                    action: 'ext_pfaq_ajax_based_products',
                    term: params.term,
                    page: params.page || 1
                };
            },
            processResults: function(response) {
                return { results: response };
            },
            cache: true
        },
        minimumInputLength: 3, 
        placeholder: 'Leave empty to select all products', 
        allowClear: true
    });

});

