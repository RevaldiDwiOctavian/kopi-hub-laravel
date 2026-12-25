<?php

use App\Domains\Ordering\ShortOrderCode;

it('produces five characters from the unambiguous ordering alphabet', function () {
    expect((new ShortOrderCode)->generate())->toMatch('/\A[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{5}\z/');
});
