<?php
return [
 'ppic' => [
  ['route'=>'super.boms.index','permission'=>'boms.view','label'=>'BOM'],
  ['route'=>'super.material-orders.index','permission'=>'production-orders.view','label'=>'dashboard_flow.production_order'],
  ['route'=>'super.material-requests.index','permission'=>'material-requests.view','label'=>'ui.nav.material_requests'],
  ['route'=>'super.purchase-requests.index','permission'=>'purchase-requests.view','label'=>'ui.nav.purchase_requests'],
  ['route'=>'super.purchase-orders.index','permission'=>'purchase-orders.view','label'=>'ui.nav.purchase_orders'],
 ],
 'inbound' => [
  ['route'=>'super.goods-receipts.index','permission'=>'goods-receipts.view','label'=>'ui.nav.goods_receipts'],
 ],
 'warehouse' => [
  ['route'=>'super.material-issues.index','permission'=>'material-issues.view','label'=>'ui.material_issue.title'],
  ['route'=>'super.production-receipts.index','permission'=>'production-receipts.view','label'=>'ui.production_receipt.title'],
  ['route'=>'super.raw-material-orders.index','permission'=>'raw-material-orders.view','label'=>'ui.raw_material_order.title'],
  ['route'=>'super.support-material-orders.index','permission'=>'support-material-orders.view','label'=>'ui.support_material_order.title'],
 ],
 'production' => [
  ['route'=>'super.cutting.index','permission'=>'cutting.view','label'=>'ui.cutting.title'],
  ['route'=>'super.sewing.index','permission'=>'sewing.view','label'=>'ui.sewing.title'],
  ['route'=>'super.packing.index','permission'=>'packing.view','label'=>'ui.packing.title'],
  ['route'=>'super.finished-goods.index','permission'=>'finished-goods.view','label'=>'ui.finished_goods.title'],
  ['route'=>'super.wip-issues.index','permission'=>'wip-issues.view','label'=>'ui.wip_issue.title'],
  ['route'=>'super.finished-goods-stock-card.index','permission'=>'stock-card.view','label'=>'ui.finished_goods.stock_card'],
 ],
 'subcontract' => [
  ['route'=>'super.subcontract.material-issues.index','permission'=>'subcontract-material-issues.view','label'=>'subcontract_material_issue.title'],
  ['route'=>'super.subcontract.wip-issues.index','permission'=>'subcontract-wip-issues.view','label'=>'subcontract_wip_issue.title'],
  ['route'=>'super.subcontract.receipts.index','permission'=>'subcontract-receipts.view','label'=>'subcontract_receipt.title'],
  ['route'=>'super.subcontract.contract-monitoring.index','permission'=>'subcontract-contracts.view','label'=>'subcontract_contract_monitoring.title'],
  ['route'=>'super.subcontract.goods-monitoring.index','permission'=>'subcontract-contracts.view','label'=>'subcontract_goods_monitoring.title'],
 ],
 'outbound' => [
  ['route'=>'super.goods-sent-notes.index','permission'=>'goods-sent-notes.view','label'=>'ui.gsn.title'],
  ['route'=>'super.delivery-note-approvals.index','permission'=>'goods-sent-approvals.view','label'=>'ui.delivery_note_approval.title'],
 ],
 'machines' => [
  ['route'=>'super.equipment-receipts.index','permission'=>'equipment-receipts.view','label'=>'ui.machine_receipt.title'],
  ['route'=>'super.equipment-issues.index','permission'=>'equipment-issues.view','label'=>'ui.machine_issue.title'],
  ['route'=>'super.equipment-stock-card.index','permission'=>'stock-card.view','label'=>'ui.machine_stock_card.title'],
 ],
 'scrap' => [
  ['route'=>'super.scrap-receipts.index','permission'=>'scrap-receipts.view','label'=>'ui.scrap_receipt.title'],
  ['route'=>'super.scrap-issues.index','permission'=>'scrap-issues.view','label'=>'ui.scrap_issue.title'],
  ['route'=>'super.scrap-stock-card.index','permission'=>'stock-card.view','label'=>'ui.scrap_stock_card.title'],
 ],
 'returns' => [
  ['route'=>'super.purchase-returns.index','permission'=>'purchase-returns.view','label'=>'ui.nav.purchase_returns'],
  ['route'=>'super.return-to-warehouse.index','permission'=>'return-to-warehouse.view','label'=>'ui.production_return.return_title'],
  ['route'=>'super.warehouse-production-receipts.index','permission'=>'warehouse-production-receipts.view','label'=>'ui.production_return.receipt_title'],
 ],
];
