<?php

return [
    // مدة الحجز المؤقت (pending) قبل ما يتحوّل expired
    'pending_minutes' => env('BOOKING_PENDING_MINUTES', 10),

    // أقصى عدد حجوزات pending للاعب الواحد (يمنع حجز الملاعب من غير دفع)
    'max_pending_per_player' => 3,

    // نسبة عمولة التطبيق %
    'commission_percent' => env('BOOKING_COMMISSION_PERCENT', 10),

    'max_photos_per_field' => 10,
];
