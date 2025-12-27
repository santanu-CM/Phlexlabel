

jQuery(document).ready(function($) {
    $('.sell-again-button').on('click', function(e) {
        e.preventDefault();
        
        var productId = $(this).data('product-id');
        console.log("ProductID : ", productId);
        
        var $button = $(this);
        
        $button.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: sell_again_params.ajax_url,
            type: 'POST',
            data: {
                action: 'sell_again_order_product',
                product_id: productId,
                nonce: sell_again_params.nonce
            },
            success: function(response) {
                console.log('Success response:', response);
                if (response.success) {
                    alert('Success: ' + response.data);
                    
                } else {
                    console.error('Error in response:', response);
                    if (response.data && response.data.redirect) {
                        alert('You are not verified. To add products, first verify yourself.');
                        window.location.href = response.data.redirect;
                    } else {
                        alert('Error: ' + (response.data || 'Unknown error occurred'));
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });
                try {
                    var responseJson = JSON.parse(xhr.responseText);
                    alert('Error: ' + (responseJson.data || 'An unknown error occurred'));
                } catch (e) {
                    // alert('An error occurred. Please check the console for more details.');
                }
            },
            complete: function() {
                $button.prop('disabled', false).text('');
            }
        });
    });
});
