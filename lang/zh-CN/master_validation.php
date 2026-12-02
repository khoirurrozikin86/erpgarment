<?php

return [
    'row_error' => '第 :row 行：:errors',
    'validation' => [
        'required' => '请填写:attribute。',
        'string' => ':attribute必须为文本。',
        'max' => ':attribute不能超过 :max 个字符。',
        'unique' => ':attribute已被使用。',
        'distinct' => '文件中存在重复的:attribute。',
        'integer' => ':attribute必须为整数。',
        'between' => ':attribute必须介于 :min 和 :max 之间。',
        'min' => ':attribute必须至少为 :min。',
        'email' => ':attribute必须是有效的邮箱地址。',
        'logo_image' => '标志必须为 JPG、JPEG、PNG 或 WEBP 图片。',
        'logo_uploaded' => '标志上传失败。',
        'boolean' => ':attribute必须为启用或停用。',
        'in' => ':attribute无效。',
        'file' => '请选择有效的 Excel 或 CSV 文件。',
        'mimes' => '文件格式必须为 XLSX、XLS 或 CSV。',
        'file_max' => '文件大小不能超过 10 MB。',
        'uploaded' => '文件上传失败。',
    ],
];
