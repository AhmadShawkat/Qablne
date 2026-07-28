<?php

return [
    'retrieved'      => 'تم استرجاع :model بنجاح',
    'list_retrieved' => 'تم استرجاع قائمة :model بنجاح',
    'creation_form'  => 'تم استرجاع نموذج إنشاء :model بنجاح',
    'created'        => 'تم إنشاء :model بنجاح',
    'updated'        => 'تم تحديث :model بنجاح',
    'deleted'        => 'تم حذف :model بنجاح',

    'models' => [
        'company_question' => 'رابط الشركة والسؤال',
    ],

    'validation' => [
        'name_required' => 'اسم :model مطلوب',
        'name_string'   => 'يجب أن يكون اسم :model نصًا',
        'name_max'      => 'يجب ألا يتجاوز اسم :model 255 حرفًا',
        'name_unique'   => 'يوجد :model بهذا الاسم مسبقًا',

        'email_required' => 'البريد الإلكتروني لـ :model مطلوب',
        'email_email'    => 'يجب أن يكون البريد الإلكتروني لـ :model صحيحًا',
        'email_unique'   => 'هذا البريد الإلكتروني لـ :model مستخدم مسبقًا',

        'password_required' => 'كلمة المرور لـ :model مطلوبة',

        'role_required' => 'الدور لـ :model مطلوب',
        'role_enum'     => 'الدور المحدد لـ :model غير صالح',

        'status_required' => 'الحالة لـ :model مطلوبة',
        'status_enum'    => 'الحالة المحددة لـ :model غير صالحة',

        'website_url'   => 'يجب أن يكون رابط موقع :model صحيحًا',
        'website_max'   => 'يجب ألا يتجاوز رابط موقع :model 500 حرفًا',
        'logo_path_string' => 'يجب أن يكون مسار شعار :model نصًا',
        'logo_path_max' => 'يجب ألا يتجاوز مسار شعار :model 500 حرفًا',

        'bio_string'      => 'يجب أن تكون السيرة الذاتية لـ :model نصًا',
        'bio_max'         => 'يجب ألا تتجاوز السيرة الذاتية لـ :model :max حرفًا',
        'linkedin_url_url' => 'يجب أن يكون رابط LinkedIn لـ :model صحيحًا',
        'linkedin_url_max' => 'يجب ألا يتجاوز رابط LinkedIn لـ :model :max حرفًا',
        'github_url_url'   => 'يجب أن يكون رابط GitHub لـ :model صحيحًا',
        'github_url_max'   => 'يجب ألا يتجاوز رابط GitHub لـ :model :max حرفًا',

        // ── provider profile (Arabic) ──
        'hour_price_required' => 'سعر الساعة لـ :model مطلوب',
        'hour_price_numeric'  => 'يجب أن يكون سعر الساعة لـ :model رقمًا',
        'hour_price_min'      => 'يجب أن يكون سعر الساعة لـ :model على الأقل 0',
        'currency_required'   => 'عملة :model مطلوبة',
        'currency_size'       => 'يجب أن تكون عملة :model مكونة من 3 أحرف بالضبط',
        'phone_number_required' => 'رقم الهاتف لـ :model مطلوب',
        'phone_number_string'   => 'يجب أن يكون رقم الهاتف لـ :model نصًا',
        'phone_number_max'      => 'يجب ألا يتجاوز رقم الهاتف لـ :model :max حرفًا',
        'years_experience_integer' => 'يجب أن تكون سنوات الخبرة لـ :model عددًا صحيحًا',
        'years_experience_min'     => 'يجب أن تكون سنوات الخبرة لـ :model على الأقل 0',
        'is_active_boolean'        => 'يجب أن تكون حالة النشاط لـ :model صحيحة أو خاطئة',

        // ── provider availability (Arabic) ──
        'start_time_required' => 'وقت البداية مطلوب',
        'start_time_date_format' => 'يجب أن يكون وقت البداية بالتنسيق H:i',
        'end_time_required'      => 'وقت النهاية مطلوب',
        'end_time_date_format'   => 'يجب أن يكون وقت النهاية بالتنسيق H:i',
        'end_time_after'         => 'يجب أن يكون وقت النهاية بعد وقت البداية',
        'day_of_week_integer'       => 'يجب أن يكون اليوم عددًا صحيحًا',
        'day_of_week_between'       => 'يجب أن يكون اليوم بين 0 و 6',
        'specific_date_date'       => 'يجب أن يكون التاريخ المحدد صحيحًا',
        'specific_date_required_if'=> 'التاريخ المحدد مطلوب عندما لا تكون الفترة متكررة',
        'day_of_week_required_if'  => 'اليوم مطلوب عندما تكون الفترة متكررة',
        'is_recurring_boolean'     => 'يجب أن تكون علامة التكرار صحيحة أو خاطئة',
        'no_provider_profile' => 'ليس لديك ملف مقدم خدمة',
        'is_recurring_required' => 'حقل التكرار مطلوب',

        // ── question library ──
        'search_string'              => 'يجب أن يكون بحث :model نصاً.',
        'sort_by_string'             => 'يجب أن يكون حقل ترتيب :model نصاً.',
        'sort_by_in'                 => 'حقل ترتيب :model المحدد غير صالح.',
        'sort_dir_string'            => 'يجب أن يكون اتجاه ترتيب :model نصاً.',
        'sort_dir_in'                => 'اتجاه ترتيب :model المحدد غير صالح.',
        'question_difficulty_string' => 'يجب أن تكون صعوبة :model نصاً.',
        'question_type_string'       => 'يجب أن يكون نوع :model نصاً.',
        'question_tag_integer'       => 'يجب أن يكون معرّف وسم :model عدداً صحيحاً.',
        'question_tag_min'           => 'يجب أن يكون معرّف وسم :model عدداً صحيحاً موجباً.',
        'question_tag_exists'        => 'وسم :model المحدد غير موجود.',
        'question_company_integer'   => 'يجب أن يكون معرّف شركة :model عدداً صحيحاً.',
        'question_company_min'       => 'يجب أن يكون معرّف شركة :model عدداً صحيحاً موجباً.',
        'question_company_exists'    => 'شركة :model المحددة غير موجودة.',
        'page_integer'               => 'يجب أن تكون صفحة :model عدداً صحيحاً.',
        'page_min'                   => 'يجب أن تكون صفحة :model عدداً صحيحاً موجباً.',
        'per_page_integer'           => 'يجب أن يكون عدد عناصر :model في الصفحة عدداً صحيحاً.',
        'per_page_min'               => 'يجب أن يكون عدد عناصر :model في الصفحة عدداً صحيحاً موجباً.',
        'per_page_max'               => 'يجب ألا يزيد عدد عناصر :model في الصفحة عن 100.',
        // ── question ──
        'title_required'             => 'عنوان :model مطلوب',
        'title_unique'               => 'يوجد :model بهذا العنوان مسبقًا',
        'question_type_required'     => 'نوع :model مطلوب',
        'question_type_in'           => 'نوع :model المحدد غير صالح',
        'statement_required'         => 'بيان :model مطلوب',
        'difficulty_required'        => 'صعوبة :model مطلوبة',
        'difficulty_in'              => 'الصعوبة المحددة لـ :model غير صالحة',
        'tag_not_found'              => 'واحد أو أكثر من الوسوم غير موجودة',
        'company_not_found'          => 'واحد أو أكثر من الشركات غير موجودة',

        // ── company_question (Arabic) ──
        'company_id_required'            => 'شركة :model مطلوبة',
        'company_id_integer'             => 'يجب أن يكون معرف شركة :model عددًا صحيحًا',
        'company_id_exists'              => 'الشركة المحددة لـ :model غير موجودة',
        'question_id_required'           => 'سؤال :model مطلوب',
        'question_id_integer'            => 'يجب أن يكون معرف سؤال :model عددًا صحيحًا',
        'question_id_exists'             => 'السؤال المحدد لـ :model غير موجود',
        'company_question_already_exists'=> 'هذا الرابط لـ :model موجود مسبقًا',

        // ── question_tag (Arabic) ──
        'tag_id_required'            => 'وسم :model مطلوب',
        'tag_id_exists'              => 'الوسم المحدد لـ :model غير موجود',
        'tag_unique_for_question'    => 'هذا الوسم مرتبط بالفعل بالسؤال',

        // ── user_solved_question (Arabic) ──
        'user_id_required'         => 'حقل المستخدم مطلوب.',
        'user_id_exists'           => 'المستخدم المحدد غير موجود.',
        'user_id_integer'          => 'يجب أن يكون المستخدم رقماً صحيحاً.',
        'question_id_unique'       => 'تم حل هذا السؤال بالفعل بواسطة هذا المستخدم.',
        'submission_id_exists'     => 'الإرسال المحدد غير موجود.',
        'submission_id_integer'    => 'يجب أن يكون الإرسال رقماً صحيحاً.',

        // ── submission (Arabic) ──
        'language_required'        => 'لغة :model مطلوبة.',
        'language_string'          => 'يجب أن تكون لغة :model نصاً.',
        'language_max'             => 'يجب ألا تتجاوز لغة :model 30 حرفاً.',
        'source_code_required'     => 'كود المصدر لـ :model مطلوب.',
        'source_code_string'       => 'يجب أن يكون كود المصدر لـ :model نصاً.',
    ],
];
