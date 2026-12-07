<?php if (isset($orders) && !empty($orders)): ?>
    <?php foreach ($orders as $order): ?>
        <div class="card-modal">
            <div class="order-header">
                <div class="order-number">ID #<?= $order->id; ?> - <?= ucfirst($order->status); ?></div>
                <div>Pedido Criado: <?= $order->created; ?></div>
            </div>
            <div class="order-service" style="color: #fff;"><?= $order->service_name; ?></div>
            <div class="" style="display: flex;gap: 5px;">
                <div class="order-service"><i class="fa-solid fa-calendar-days"></i> <?= $order->created; ?></div>
                <div class="order-service"><i class="fa-solid fa-wallet"></i> R$ <?= number_format($order->total_price, 2, ',', '.'); ?> </div>
                <span class="btn round btn-sm btn-teal" style="height: 2.1rem;width: max-content;"><?= ucfirst($order->status); ?></span>
            </div>
            <div class="" style="display: flex; gap: 5px; flex-wrap: wrap;">
                <span class="order-cont">Qt. comprada<b><?= $order->quantity; ?></b></span>
                <span class="order-cont">Qt. inicial<b><?= $order->start_counter; ?></b></span>
                <span class="order-cont">Qt. restante<b><?= $order->remains; ?></b></span>
                <span class="order-cont">Qt. final<b><?= $order->quantity - $order->remains; ?></b></span>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>Nenhum pedido encontrado.</p>
<?php endif; ?>