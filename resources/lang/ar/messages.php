<?php

declare(strict_types=1);

/*
 * Every message pharaonic/laravel-settings writes, in Arabic. Messages name
 * keys, scopes and types, never values. Placeholders start with a colon.
 */
return [
    // Scopes and keys.
    'already_scoped' => 'استعلام الإعدادات محدد بالفعل بالنطاق [:identifier].',
    'unscoped' => 'استدعِ for() قبل استخدام دوال قيم الإعدادات: Setting::for($identifier)->getValue($key).',
    'not_plain_scope' => 'تعمل دوال قيم الإعدادات على نطاق for() مجرد فقط؛ استخدم get() للاستعلام بقيود أخرى.',
    'invalid_model' => 'يجب أن يكون نموذج الإعدادات [:model] محفوظًا بمفتاح نصي أو عددي صحيح.',
    'invalid_identifier' => 'يجب أن يكون معرّف الإعدادات null أو نموذجًا محفوظًا أو نصًا بترميز UTF-8 من 1 إلى :max حرفًا.',
    'invalid_key_encoding' => 'يجب أن يكون مفتاح الإعداد نصًا صالحًا بترميز UTF-8.',
    'invalid_key' => 'يجب أن يتكون مفتاح الإعداد [:key] من 1 إلى :max حرفًا دون أجزاء فارغة بين النقاط.',
    'set_many_integer_key' => 'تقبل setMany() مصفوفة مفاتيحها مفاتيح إعدادات؛ المفتاح العددي مثل [:key] مرفوض، استخدم setValue() له.',
    'other_scope' => 'لا يمكن حفظ إعداد أنشأه النطاق [:identifier] بمعرّف آخر.',
    'identity_immutable' => 'لا يمكن تغيير معرّف ومفتاح الإعداد المخزّن [:key]؛ أنشئ إعدادًا آخر بدلًا من ذلك.',
    'builder_model' => 'لا ينشئ SettingBuilder إلا نماذج Setting.',

    // Types and values.
    'invalid_type' => 'يجب أن يكون نوع الإعداد [:type] واحدًا من :types.',
    'type_mismatch' => 'الإعداد [:key] في النطاق [:identifier] من النوع [:type] ولا يمكنه تخزين قيمة من النوع [:given] وفق سياسة التحويل [:policy].',
    'not_nullable' => 'الإعداد [:key] في النطاق [:identifier] لا يقبل null؛ غيّره باستخدام retypeValue() لتخزين null.',
    'metadata_immutable' => 'الإعداد [:key] في النطاق [:identifier] له :attribute [:stored]؛ لا يمكن لعملية كتابة تغييره إلى [:given]، استخدم retypeValue() بدلًا من ذلك.',
    'unsupported_value' => 'لا يمكن للإعداد [:key] في النطاق [:identifier] تخزين قيمة من النوع [:type]؛ المدعوم فقط: null والقيم المنطقية والأعداد الصحيحة والأعداد العشرية المحدودة والنصوص بترميز UTF-8 والمصفوفات منها.',
    'unencodable_value' => 'قيمة لا يمكن ترميزها',
    'value_too_deep' => 'مصفوفة متداخلة لأكثر من :depth مستوى',
    'non_utf8_array_key' => 'مفتاح مصفوفة ليس بترميز UTF-8',
    'non_finite_float' => 'عدد عشري غير محدود',
    'non_utf8_string' => 'نص ليس بترميز UTF-8',
    'corrupt_value' => 'القيمة المخزّنة للإعداد [:key] في النطاق [:identifier] ليست JSON صالحًا كتبته pharaonic/laravel-settings.',
    'no_supported_type' => 'قيمة الإعداد [:key] ليست من أي نوع مدعوم.',
    'retype_unstored' => 'لا يمكن تغيير نوع إعداد إلا إذا كان مخزّنًا.',
    'retype_missing' => 'الإعداد [:key] في النطاق [:identifier] غير مخزّن، لذا لا يمكن تغيير نوعه.',
    'attribute_type' => 'النوع',
    'attribute_nullability' => 'قابلية القيمة الفارغة',
    'nullable' => 'يقبل null',
    'not_nullable_flag' => 'لا يقبل null',

    // Definitions.
    'casting_option' => 'يجب أن يكون الخيار pharaonic.settings.types.casting إما strict أو safe.',
    'definition_invalid' => 'تعريف الإعداد [:key] غير صالح: :reason.',
    'definition_not_array' => 'يجب أن يكون مصفوفة',
    'definition_type' => 'يجب أن يكون type واحدًا من :types',
    'definition_nullable' => 'يجب أن تكون nullable قيمة منطقية',
    'definition_casting' => 'يجب أن يكون casting إما strict أو safe',
    'definition_rules' => 'يجب أن تكون rules نصًا أو مصفوفة من القواعد',
    'definition_encrypted' => 'الإعدادات المشفّرة غير مدعومة في هذا الإصدار',
    'definition_unknown_option' => 'خيار غير معروف [:options]',
    'definition_null_default' => 'القيمة الافتراضية null لكن الإعداد لا يقبل null',
    'definition_default_type' => 'القيمة الافتراضية ليست من النوع :type',
    'definition_conflict' => 'الإعداد [:key] في النطاق [:identifier] مخزّن بـ:attribute [:stored]، لكن تعريفه يحدد [:defined]؛ رحّل الصف باستخدام retypeValue().',

    // The migration.
    'table_exists' => 'الجدول [:table] موجود بالفعل، لذا لا تستطيع pharaonic/laravel-settings إنشاءه. يُرقّى جدول pharaonic/laravel-settings 1.x باستخدام `php artisan settings:migrate-legacy`؛ وأي جدول آخر يتطلب ضبط pharaonic.settings.table على اسم آخر.',

    // settings:migrate-legacy.
    'legacy' => [
        'invalid_policies' => 'يقبل --duplicates القيمتين fail أو latest، ويقبل --ambiguous القيم fail أو string أو decode.',
        'missing_table' => 'الجدول [:table] غير موجود؛ التثبيت الجديد يحتاج فقط إلى `php artisan migrate`.',
        'already_converted' => 'الجدول [:table] يستخدم بالفعل مخطط pharaonic/laravel-settings 2؛ لا شيء للتحويل.',
        'backup_kept' => 'صفوف 1.x محفوظة في [:backup].',
        'unknown_schema' => 'الجدول [:table] لا يستخدم مخطط 1.x ولا مخطط 2 من pharaonic/laravel-settings؛ تُرك كما هو.',
        'invalid_map' => 'يقبل --map الصيغة "LegacyType=prefix"، مثل --map="App\\User=user".',
        'blocked' => ':count صف/صفوف تمنع التحويل؛ لم يُغيَّر شيء. أصلحها، أو اختر سياسة باستخدام --duplicates أو --ambiguous أو --map.',
        'dry_run' => 'تشغيل تجريبي: لم يُغيَّر شيء. شغّل الأمر مرة أخرى مع --apply لتحويل الجدول.',
        'backup_exists' => 'جدول النسخة الاحتياطية [:backup] موجود بالفعل؛ اختر اسمًا آخر باستخدام --backup.',
        'summary' => 'الصفوف القديمة المقروءة: :read. الصفوف المراد كتابتها: :rows. النطاقات: :scopes.',
        'ambiguous_heading' => 'قيم قد تكون JSON أو نصًا:',
        'duplicates_dropped' => 'صفوف مكررة مستبعدة (تبقى في جدول النسخة الاحتياطية): :ids.',
        'column_scope' => 'النطاق',
        'column_rows' => 'الصفوف',
        'column_legacy_id' => 'المعرّف القديم',
        'column_key' => 'المفتاح',
        'column_value' => 'القيمة',
        'column_result' => 'النتيجة',
        'column_problem' => 'المشكلة',
        'duplicate' => 'مخزّن أيضًا في الصف :id (يحتفظ --duplicates=latest بآخر صف محدَّث)',
        'half_set_model' => 'يجب ضبط settingable_type و settingable_id معًا أو تركهما فارغين معًا',
        'unknown_model_type' => 'نوع النموذج [:type] ليس صنفًا ولا اسمًا مستعارًا في morph map؛ اربطه باستخدام --map=":type=prefix"',
        'invalid_utf8' => 'القيمة ليست نصًا صالحًا بترميز UTF-8',
        'json_object' => 'كائن JSON',
        'json_array' => 'مصفوفة JSON',
        'json_like_text' => 'نص يشبه JSON',
        'ambiguous_value' => 'القيمة :kind، وقد تكون 1.x قصدتها نصًا أو JSON (--ambiguous=string أو decode)',
        'undecodable' => 'القيمة تبدأ مثل JSON لكنها ليست JSON صالحًا، لذا لا يستطيع --ambiguous=decode فكّها (--ambiguous=string يحتفظ بالنص)',
        'stored_as_array' => 'تُخزَّن كمصفوفة',
        'stored_as_text' => 'تُخزَّن كنص',
        'null_not_nullable' => 'القيمة null، لكن التعريف لا يقبل null',
        'unconvertible' => 'لا يمكن تحويل القيمة بأمان إلى النوع المعرَّف [:type]',
        'read_back_mismatch' => 'الصفوف المقروءة من [:table] لا تطابق الصفوف المحوَّلة.',
        'undone' => 'فشل التحويل وتم التراجع عنه: عاد [:backup] باسم [:table].',
        'converted' => 'حُوِّل :rows صف/صفوف إلى [:table]؛ صفوف 1.x محفوظة في [:backup].',
        'checksum' => 'المجموع الاختباري: :checksum.',
        'undo' => 'للتراجع: احذف [:table] وأعد تسمية [:backup] إلى [:table].',
    ],
];
