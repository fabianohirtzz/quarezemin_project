<?php
declare(strict_types=1);

/* Recebe o pedido feito pelo site, grava para o painel e avisa a vinícola por e-mail. */

require __DIR__ . '/../app/pedidos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'error' => 'Método não permitido.'], 405);
}

$in = json_input();

// Honeypot: robôs preenchem o campo escondido. Fingimos sucesso.
if (!empty($in['site'])) {
    json_out(['ok' => true]);
}

$d = [
    'nome'        => clean_text($in['nome'] ?? '', 120),
    'whatsapp'    => only_digits(clean_text($in['whatsapp'] ?? '', 20)),
    'email'       => mb_strtolower(clean_text($in['email'] ?? '', 160)),
    'cidade'      => clean_text($in['cidade'] ?? '', 100),
    'observacoes' => clean_text(str_replace(["\r\n", "\r"], "\n", (string) ($in['observacoes'] ?? '')), 1000),
];

foreach (['nome', 'whatsapp', 'email'] as $campo) {
    if ($d[$campo] === '') {
        json_out(['ok' => false, 'error' => 'Preencha nome, WhatsApp e e-mail.'], 422);
    }
}
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
    json_out(['ok' => false, 'error' => 'Confira o e-mail informado.'], 422);
}
if (strlen($d['whatsapp']) < 10 || strlen($d['whatsapp']) > 13) {
    json_out(['ok' => false, 'error' => 'Confira o número de WhatsApp com DDD.'], 422);
}

// Itens: só rótulos ativos e tamanhos cadastrados no painel. Itens repetidos somam.
$catalogo = [];
foreach (pedido_produtos() as $p) {
    $catalogo[$p['nome']] = $p['tamanhos'];
}
$minimo = pedido_minimo();
$itens = [];
foreach (array_slice(is_array($in['itens'] ?? null) ? $in['itens'] : [], 0, PEDIDO_MAX_ITENS) as $i) {
    $produto = clean_text($i['produto'] ?? '', 80);
    $tamanho = clean_text($i['tamanho'] ?? '', 40);
    $qtd = (int) only_digits((string) ($i['qtd'] ?? ''));
    if ($produto === '' && $qtd === 0) {
        continue;
    }
    if (!isset($catalogo[$produto]) || !in_array($tamanho, $catalogo[$produto], true)) {
        json_out(['ok' => false, 'error' => 'Escolha os vinhos e tamanhos da lista.'], 422);
    }
    if ($qtd < $minimo || $qtd > 9999) {
        json_out(['ok' => false, 'error' => 'A quantidade mínima é de ' . $minimo . ($minimo === 1 ? ' garrafa' : ' garrafas') . ' por item.'], 422);
    }
    $chave = $produto . '|' . $tamanho;
    if (isset($itens[$chave])) {
        $itens[$chave]['qtd'] += $qtd;
    } else {
        $itens[$chave] = ['produto' => $produto, 'tamanho' => $tamanho, 'qtd' => $qtd];
    }
}
$itens = array_values($itens);
if (!$itens) {
    json_out(['ok' => false, 'error' => 'Escolha pelo menos um vinho.'], 422);
}
$garrafas = array_sum(array_column($itens, 'qtd'));

if (!rate_limit('pedido', 5, 60)) {
    json_out(['ok' => false, 'error' => 'Recebemos muitos pedidos deste endereço. Tente mais tarde ou fale pelo WhatsApp.'], 429);
}

$agora = now();
db()->prepare(
    'INSERT INTO pedidos (nome, whatsapp, email, cidade, itens, garrafas, observacoes, situacao, criado_em, atualizado_em)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([
    $d['nome'], $d['whatsapp'], $d['email'], $d['cidade'] ?: null,
    json_encode($itens, JSON_UNESCAPED_UNICODE), $garrafas, $d['observacoes'] ?: null, 'novo', $agora, $agora,
]);
$id = (int) db()->lastInsertId();

$texto = implode("\n", [
    'Novo pedido recebido pelo site.',
    '',
    'Nome: ' . $d['nome'],
    'WhatsApp: ' . format_whatsapp($d['whatsapp']),
    'E-mail: ' . $d['email'],
    'Cidade: ' . ($d['cidade'] ?: '-'),
    '',
    pedido_itens_texto($itens),
    'Total: ' . $garrafas . ($garrafas === 1 ? ' unidade' : ' unidades'),
    '',
    'Observações: ' . ($d['observacoes'] ?: '-'),
    '',
    'Ver no painel: ' . rtrim((string) config('site_url'), '/') . '/painel/pedido.php?id=' . $id,
]);
// Falha de e-mail não pode perder o pedido: ele já está salvo no banco.
@send_mail((array) config('mail_notify'), 'Novo pedido: ' . $d['nome'] . ' (' . $garrafas . ' un.)', $texto);

json_out(['ok' => true]);
