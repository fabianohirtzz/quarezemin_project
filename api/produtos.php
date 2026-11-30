<?php
declare(strict_types=1);

/* Rótulos à venda e seus tamanhos, para o pop-up "Fazer pedido" do site. */

require __DIR__ . '/../app/pedidos.php';

header('Cache-Control: public, max-age=300');
json_out(['ok' => true, 'minimo' => pedido_minimo(), 'produtos' => pedido_produtos()]);
