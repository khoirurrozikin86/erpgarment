<?php

return [
    'mo' => '生产工单规格',
    'stage' => '来源工序',
    'source' => '在制品发出单',
    'add' => '添加在制品行',
    'outside' => '委外在制品',
    'record_limit' => '此生产工单规格最多还可登记 :available 件。',
    'mo_required' => '请为每条委外在制品出库明细选择工单规格和来源工序。',
    'mo_closed' => '生产工单已关闭或已达到成品目标。',
    'no_stage_output' => '该生产工单在所选工序及日期尚无合格的裁剪或缝制产出。',
    'invalid_source' => '请选择公司、委外商及合同匹配的在制品来源。',
    'insufficient' => '生产工单 :mo 的该规格在所选工序及日期最多可发出 :available 件在制品。',
    'excess_return' => '收货日期不得早于发出日期，收货数量不得超过委外在制品余额。',
    'stage_already_sent' => '该工序产出已关联委外在制品出库单，无法修改或删除。',
];
