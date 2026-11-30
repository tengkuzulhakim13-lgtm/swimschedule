{{-- 419 (I2): the form's security token expired (the page was open too long, or you logged out in another tab). --}}
<x-error-page :code="419" title="Page expired">
    This page was open for too long, so your form was not sent. Nothing was saved. Open the page again and try once more.
</x-error-page>
