<?php
declare(strict_types=1);

/*
 * Pedidos feitos pelo site (botão "Fazer pedido" nas páginas de produto).
 * O cliente escolhe rótulos, tamanhos e quantidades; o pedido chega no painel
 * e a equipe segue a conversa pelo WhatsApp (pagamento e entrega).
 */

require_once __DIR__ . '/catalogo.php';

const PEDIDO_SITUACOES = [
    'novo' => 'Novo',
    'em_contato' => 'Em atendimento',
    'confirmada' => 'Confirmado',
    'entregue' => 'Entregue',
    'cancelada' => 'Cancelado',
];

const PEDIDO_MAX_ITENS = 15;

/** Quantidade mínima de garrafas por item do pedido (editável no painel). */
function pedido_minimo(): int
{
    $a = ajuste('pedidos', []);
    return max(1, min(999, (int) ($a['minimo'] ?? 1)));
}

/** Rótulos ativos com seus tamanhos, no formato que o pop-up do site usa. */
function pedido_produtos(): array
{
    $out = [];
    foreach (catalogo_produtos(true) as $p) {
        $out[] = ['slug' => (string) $p['slug'], 'nome' => (string) $p['nome'], 'tamanhos' => produto_tamanhos($p)];
    }
    return $out;
}

function pedido_itens(array $pedido): array
{
    $v = json_decode((string) $pedido['itens'], true);
    return is_array($v) ? $v : [];
}

/** "6x Tinto Seco Bordô (Garrafão 4,6 L)" por linha. */
function pedido_itens_texto(array $itens, string $sep = "\n"): string
{
    return implode($sep, array_map(fn($i) => (int) $i['qtd'] . 'x ' . $i['produto'] . ' (' . $i['tamanho'] . ')', $itens));
}

function badge_pedido(string $sit): string
{
    return '<span class="badge badge--' . e($sit) . '">' . e(PEDIDO_SITUACOES[$sit] ?? $sit) . '</span>';
}
