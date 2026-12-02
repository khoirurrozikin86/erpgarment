<?php

return [
    'title' => '导入实盘数量',
    'template' => '下载盘点模板',
    'file' => 'Excel 文件（.xlsx）',
    'invalid_file' => '无法读取 Excel 文件，请使用盘点模板。',
    'upload' => '导入盘点结果',
    'help' => '每种物料或 SKU 填写一行，过账前请核对盘点数量。',
    'one_sheet' => '盘点数据须填写在同一工作表。',
    'empty' => '请至少填写一种物料及其实盘数量。',
    'unknown_item' => '物料 :code 不存在或未启用库存跟踪。',
    'use_sku' => '主物料 :code 有多个规格，请在 Excel 中填写 SKU 编码。',
    'duplicate_item' => '编码 :code 出现多次。',
    'row_error' => '第 :row 行：:message',
    'success' => '盘点结果已导入，过账前请核对。',
];
