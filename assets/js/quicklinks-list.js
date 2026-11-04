/* global easyQuicklinksList, jQuery */
(function ($) {
    'use strict';

    // Ask before removing a quick link from the row action.
    $(document).on('click', '.easy-quicklinks-confirm-delete', function (e) {
        // eslint-disable-next-line no-alert
        if (!window.confirm(easyQuicklinksList.i18n.confirmDelete)) {
            e.preventDefault();
        }
    });
}(jQuery));
