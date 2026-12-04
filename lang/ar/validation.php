<?php

return [
    'required' => 'حقل :attribute مطلوب.',
    'required_without' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصًا.',
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'email' => 'يجب أن يكون :attribute بريدًا إلكترونيًا صحيحًا.',
    'date' => 'يجب أن يكون :attribute تاريخًا صحيحًا.',
    'exists' => 'القيمة المحددة في :attribute غير صحيحة.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',
    'different' => 'يجب أن يختلف :attribute عن :other.',
    'in' => 'القيمة المحددة في :attribute غير صحيحة.',
    'array' => 'يجب أن يكون :attribute قائمة.',
    'min' => ['numeric' => 'يجب ألا يقل :attribute عن :min.', 'string' => 'يجب ألا يقل :attribute عن :min حروف.', 'array' => 'يجب أن يحتوي :attribute على :min عناصر على الأقل.'],
    'max' => ['numeric' => 'يجب ألا يزيد :attribute عن :max.', 'string' => 'يجب ألا يزيد :attribute عن :max حرفًا.', 'array' => 'يجب ألا يزيد :attribute عن :max عناصر.'],
    'attributes' => [
        'name' => 'الاسم', 'email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور', 'sku' => 'الكود', 'barcode' => 'الباركود',
        'category_id' => 'التصنيف', 'supplier_id' => 'المورد', 'customer_id' => 'العميل', 'warehouse_id' => 'المخزن',
        'from_warehouse_id' => 'مخزن المصدر', 'to_warehouse_id' => 'مخزن الوجهة', 'product_id' => 'المنتج', 'quantity' => 'الكمية',
        'cost' => 'التكلفة', 'price' => 'السعر', 'reorder_level' => 'حد إعادة الطلب', 'unit' => 'الوحدة', 'code' => 'الكود',
        'rows' => 'البنود', 'rows.*.product_id' => 'المنتج', 'rows.*.quantity' => 'الكمية', 'expires_at' => 'تاريخ الصلاحية',
        'form.name' => 'الاسم', 'form.code' => 'الكود', 'form.symbol' => 'الرمز', 'form.factor' => 'العدد', 'form.warehouse_id' => 'المخزن',
    ],
];
