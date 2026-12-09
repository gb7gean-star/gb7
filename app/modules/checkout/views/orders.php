<?php if (!empty($orders)): ?>
    <?php foreach ($orders as $order): ?>
        <div class="card-modal">
            <div class="order-header">
                <div class="order-number">ID #<?= $order->id ?> - <?= ucfirst($order->status) ?></div>
                <div>Pedido Criado em: </div>
            </div>
            <div class="order-service" style="color: #fff;">
                Serviço: <?= sg_short_name($order->service_name) ?> <!-- Nome do serviço -->
            </div>
            <div class="" style="display: flex; gap: 5px;">
                <div class="order-service"><i class="fa-solid fa-calendar-days"></i><?= $order->changed ?></div>
                <div class="order-service"><i class="fa-solid fa-wallet"></i> Valor: <?= number_format($order->charge, 2, ',', '.') ?></div>
            </div>
            <div class="" style="display: flex;gap: 5px;flex-wrap: wrap;">
                <span class="order-cont">Qt. comprada: <b><?= $order->quantity ?></b></span>
                <span class="order-cont">Qt. inicial: <b><?= $order->start_counter ?></b></span>
                <span class="order-cont">Qt. restante: <b><?= $order->remains ?></b></span>
                <span class="order-cont">Qt. final: <b><?= $order->quantity - $order->remains ?></b></span>
            </div>
        </div>
        <br>
    <?php endforeach; ?>
<?php else: ?>
    <p>Nenhum pedido encontrado.</p>
<?php endif; ?>
