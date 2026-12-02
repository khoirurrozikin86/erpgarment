<?php

return [
    'title' => '跟踪进度',
    'production' => '按规格查看生产进度',
    'documents' => '采购与领料单据',
    'mr' => '物料申请（MR）',
    'pr' => '采购申请（PR）',
    'po' => '采购订单（PO）',
    'receipt' => '收货单',
    'mis' => '生产领料单（MIS）',
    'item_quantities' => '按物料查看数量',
    'target' => '订单目标',
    'finished_goods' => '成品',
    'remaining' => '成品缺口',
    'not_started' => '尚未开始生产',
    'started_at' => '生产于 :date 开始',
    'target_met' => '已达到成品目标',
    'no_documents' => '暂无相关单据。',
    'statuses' => [
        'draft' => '草稿', 'pending' => '待审核', 'approved' => '已审核',
        'rejected' => '已驳回', 'issued' => '已下达', 'partially_received' => '部分收货',
        'received' => '全部收货', 'cancelled' => '已取消',
    ],
    'mis_statuses' => ['pending' => '待生产领料确认', 'received' => '生产已收料'],
];
