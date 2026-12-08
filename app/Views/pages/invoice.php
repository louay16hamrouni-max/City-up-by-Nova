<?php $company = (array) config('finance.company', []); $void = $invoice->getStatus() === 'void'; ?>
<div class="fx-container fx-narrow fx-invoice-wrap">
<div class="fx-noprint fx-actions"><a class="fx-btn fx-btn-outline" href="index.php?page=payments">&laquo; Payments</a><button class="fx-btn fx-btn-accent" style="--accent:#1667e8" type="button" data-print><i class="fa-solid fa-print"></i> Print or save as PDF</button></div>
<article class="fx-invoice <?= $void ? 'is-void' : '' ?>">
<?php if ($void): ?><div class="fx-stamp">REFUNDED</div><?php endif; ?>
<header><div><div class="fx-inv-brand"><i class="fa-solid fa-location-dot"></i> City<b>Up</b></div><p><?= h($company['name'] ?? 'CityUp') ?><br><?= h($company['address'] ?? '') ?><?php if (!empty($company['tax_id'])): ?><br>Tax ID: <?= h($company['tax_id']) ?><?php endif; ?></p></div>
<div class="fx-inv-meta"><h1>Invoice</h1><strong><?= h($invoice->getNumber()) ?></strong><span>Issued <?= h(substr($invoice->getIssuedAt(), 0, 10)) ?></span></div></header>
<section class="fx-inv-parties"><div><small>Billed to</small><strong><?= h($invoice->getCustomerName()) ?></strong><span><?= h($invoice->getCustomerEmail()) ?></span></div><div><small>Payment</small><strong><?= h($invoice->sourceLabel()) ?></strong><span>Ref. <?= h($invoice->getReference()) ?></span></div></section>
<table class="fx-inv-table"><thead><tr><th>Description</th><th>Type</th><th class="fx-num">Amount</th></tr></thead><tbody>
<tr><td><?= h($invoice->getDescription()) ?></td><td><?= h($invoice->purposeLabel()) ?></td><td class="fx-num"><?= h(money($invoice->getTotal() + $invoice->getDiscount())) ?></td></tr>
<?php if ($invoice->getDiscount() > 0): ?><tr><td colspan="2">Discounts and credits</td><td class="fx-num">−<?= h(money($invoice->getDiscount())) ?></td></tr><?php endif; ?>
</tbody></table>
<dl class="fx-inv-totals"><div><dt>Total excl. VAT</dt><dd><?= h(money($invoice->getSubtotalHt())) ?></dd></div><div><dt>VAT (<?= h(rtrim(rtrim(number_format($invoice->getVatRate(), 1), '0'), '.')) ?>%)</dt><dd><?= h(money($invoice->getVatAmount())) ?></dd></div><div class="fx-total"><dt>Total paid</dt><dd><?= h(money($invoice->getTotal())) ?></dd></div></dl>
<footer>Thank you for using City Up. This invoice was generated in a simulated payment environment.</footer>
</article>
</div>
