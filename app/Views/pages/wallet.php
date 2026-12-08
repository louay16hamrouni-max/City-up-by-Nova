<?php $tab = 'wallet'; $rate = $myPack->getCashbackPercent() + $level['bonus']; $quick = [20, 50, 100, 200]; ?>
<section class="fx-hero fx-hero-slim"><div class="fx-hero-copy"><span class="fx-eyebrow"><i class="fa-solid fa-wallet"></i> CITY WALLET</span><h1>One balance for the whole city</h1><p>Top up once, then pay taxis, private cars, hotels, reservations and your premium pack in a tap.</p></div></section>
<div class="fx-container">
<?php require __DIR__ . '/../partials/finance_tabs.php'; ?>

<div class="fx-grid-2">
<section class="fx-walletcard" style="--accent:<?= h($level['color']) ?>">
<div class="fx-wc-top"><span><i class="fa-solid fa-location-dot"></i> City<b>Up</b> Wallet</span><span class="fx-wc-level"><i class="fa-solid <?= h($level['icon']) ?>"></i> <?= h($level['name']) ?></span></div>
<div class="fx-wc-balance"><small>Available balance</small><strong><?= h(money($wallet->getBalance())) ?></strong></div>
<div class="fx-wc-bottom"><div><small>City Points</small><b><?= number_format($wallet->getPoints(), 0, '.', ' ') ?></b></div><div><small>Pack</small><b><?= h($myPack->getName()) ?></b></div><div><small>Cashback</small><b><?= h(rtrim(rtrim(number_format($rate, 1), '0'), '.')) ?>%</b></div></div>
<div class="fx-progress fx-progress-light"><i style="width:<?= (int) $level['progress'] ?>%"></i></div>
<small class="fx-wc-next"><?= $level['next'] ? h(number_format($level['missing'], 0, '.', ' ')) . ' points to ' . h($level['next']['name']) : 'Top level reached' ?></small>
</section>

<section class="fx-panel fx-form">
<h2>Top up your wallet</h2>
<p class="fx-small">Limit per top-up with your <?= h($myPack->getName()) ?> pack: <b><?= h(money($myPack->getTopupLimit())) ?></b></p>
<?php foreach ($errors as $error): ?><p class="auth-error"><?= h($error) ?></p><?php endforeach; ?>
<form method="post" action="index.php?page=wallet-topup" data-validate novalidate><?= csrfField() ?>
<label>Amount (TND)
<input type="number" name="amount" id="topup-amount" step="0.001" min="<?= h((string) config('finance.topup_min', 5)) ?>" max="<?= h((string) $myPack->getTopupLimit()) ?>" required data-label="Amount" value="<?= h($oldAmount) ?>" placeholder="e.g. 50"></label>
<div class="fx-chips" aria-label="Quick amounts"><?php foreach ($quick as $a): ?><button type="button" data-amount="<?= $a ?>" data-target="#topup-amount"><?= $a ?> TND</button><?php endforeach; ?></div>
<?php require __DIR__ . '/../partials/pay_box.php'; ?>
<button class="fx-btn fx-btn-accent fx-btn-block" style="--accent:#1667e8" type="submit"><i class="fa-solid fa-plus"></i> Add money</button>
</form>
</section>
</div>

<section class="fx-panel">
<h2>Wallet activity</h2>
<div class="fx-table-wrap"><table class="fx-table"><thead><tr><th>Date</th><th>Details</th><th>Type</th><th class="fx-num">Amount</th><th class="fx-num">Balance</th></tr></thead><tbody>
<?php if (!$ledger): ?><tr><td colspan="5">No movement yet. Top up to get started.</td></tr><?php endif; ?>
<?php foreach ($ledger as $row): $in = $row['direction'] === 'credit'; ?>
<tr><td><?= h(substr($row['created_at'], 0, 16)) ?></td><td><?= h($row['label']) ?></td><td><span class="fx-status fx-status-<?= $in ? 'paid' : 'cancelled' ?>"><?= h($row['reason']) ?></span></td><td class="fx-num <?= $in ? 'fx-in' : 'fx-out' ?>"><?= $in ? '+' : '−' ?><?= h(money((float) $row['amount'], false)) ?></td><td class="fx-num"><?= h(money((float) $row['balance_after'], false)) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
</div>
