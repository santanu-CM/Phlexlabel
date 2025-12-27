jQuery(document).ready(function($) {
    // Handle filter button click
    $('.filter-button').on('click', function() {
        var filter = $(this).data('filter');
        console.log("Filter: " + filter); // Log the filter value for debugging
        
        var sort = $(this).data('sort'); // Get the sort value from the button

        // Remove active class from all buttons
        $('.filter-button').removeClass('active');

        // Add active class to the clicked button
        $(this).addClass('active');

        // Get all vendor store elements
        var $stores = $('#dokan-stores-container .dokan-single-seller');

        // Show or hide stores based on filter
        $stores.each(function() {
            var $store = $(this);
            if (filter === 'all') {
                $store.show();
            } else if (filter === 'verified' && $store.hasClass('verified')) {
                $store.show();
            } else if (filter === 'unverified' && !$store.hasClass('verified')) {
                $store.show();
            } else if (filter === 'alphabetical') {
                console.log("Here is the alphabetical filter");
                
                // Sort stores alphabetically
                var $sortedStores = $stores.sort(function(a, b) {
                    var nameA = $(a).find('.store-name').text().toUpperCase();
                    var nameB = $(b).find('.store-name').text().toUpperCase();
                    return (nameA < nameB) ? -1 : (nameA > nameB) ? 1 : 0;
                });
                $('#dokan-stores-container').html($sortedStores);
                $store.show(); // Show all stores after sorting
            } else {
                $store.hide();
            }
        });


    });

    // Trigger click on the "All" button to show all stores by default
    $('.filter-button[data-filter="all"]').click();
});
