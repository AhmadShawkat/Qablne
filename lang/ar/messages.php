<?php

return [

    'models' => [
        'appointment' => 'الموعد',
    ],

    'validation' => [
        'provider_id_required'       => 'يرجى اختيار مزود الخدمة للموعد.',
        'provider_id_exists'         => 'المزود المحدد غير موجود.',
        'date_required'              => 'تاريخ الموعد مطلوب.',
        'date_date'                  => 'تاريخ الموعد يجب أن يكون تاريخاً صحيحاً.',
        'start_time_required'        => 'وقت بداية الموعد مطلوب.',
        'start_time_format'          => 'يجب أن يكون وقت البداية بصيغة HH:MM.',
        'end_time_required'          => 'وقت نهاية الموعد مطلوب.',
        'end_time_format'            => 'يجب أن يكون وقت النهاية بصيغة HH:MM.',
        'end_time_after'             => 'يجب أن يكون وقت النهاية بعد وقت البداية.',
        'notes_max'                  => 'الملاحظات لا يجب أن تزيد عن 1000 حرف.',
        'meeting_link_required'      => 'رابط الاجتماع مطلوب.',
        'meeting_link_url'           => 'يجب أن يكون رابط الاجتماع صالحاً.',
        'cancellation_note_max'      => 'ملاحظة الإلغاء لا يجب أن تزيد عن 1000 حرف.',
    ],

    'success' => [
        'appointment_index'     => 'تم استرداد المواعيد بنجاح.',
        'appointment_show'      => 'تم استرداد الموعد بنجاح.',
        'appointment_created'   => 'تم حجز الموعد بنجاح.',
        'appointment_confirmed' => 'تم تأكيد الموعد بنجاح.',
        'appointment_cancelled' => 'تم إلغاء الموعد بنجاح.',
        'appointment_completed' => 'تم إكمال الموعد بنجاح.',
        'payment_confirmed'     => 'تم تأكيد الدفع.',
    ],

    'error' => [
        'appointment_not_pending'       => 'يمكن تأكيد المواعيد المعلقة فقط.',
        'appointment_not_cancellable'   => 'لا يمكن إلغاء هذا الموعد.',
        'appointment_must_be_confirmed' => 'فقط المواعيد المؤكدة يمكن إكمالها.',
        'appointment_must_be_completed' => 'فقط المواعيد المكتملة يمكنها استلام تأكيد الدفع.',
        'payment_already_confirmed'     => 'تم تأكيد الدفع لهذا الموعد مسبقاً.',
    ],

];
