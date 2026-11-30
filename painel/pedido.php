<?php
declare(strict_types=1);

/* Ficha de um pedido feito pelo site: vinhos, contato, situação e notas. */

require __DIR__ . '/../app/painel-layout.php';
require_once __DIR__ . '/../app/pedidos.php';

$user = require_login();
$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT * FROM pedidos WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    http_response_code(404);
    flash('Pedido não encontrado.');
    header('Location: pedidos.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'salvar') {
        $sit = $_POST['situacao'] ?? '';
        if (!array_key_exists($sit, PEDIDO_SITUACOES)) {
            $sit = $r['situacao'];
        }
        $notas = clean_text(str_replace(["\r\n", "\r"], "\n", (string) ($_POST['notas'] ?? '')), 5000);
        $pdo->prepare('UPDATE pedidos SET situacao = ?, notas = ?, atualizado_em = ? WHERE id = ?')
            ->execute([$sit, $notas !== '' ? $notas : null, now(), $id]);
        flash('Pedido atualizado.');
        header('Location: pedido.php?id=' . $id);
        exit;
    }
    if ($acao === 'excluir') {
        $pdo->prepare('DELETE FROM pedidos WHERE id = ?')->execute([$id]);
        flash('Pedido de ' . $r['nome'] . ' excluído.');
        header('Location: pedidos.php');
        exit;
    }
}

$itens = pedido_itens($r);
$primeiro = explode(' ', trim($r['nome']))[0];
$msgWhats = "Olá, {$primeiro}! Aqui é da Vinícola Quarezemin. Recebemos o seu pedido pelo site:\n"
    . pedido_itens_texto($itens)
    . "\nVamos combinar o pagamento e a entrega?";

painel_header('Pedido · ' . $r['nome'], 'pedidos', $user);
?>
    <a class="back" href="pedidos.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 19l-7-7 7-7"/></svg>
      Pedidos
    </a>

    <header class="page-top page-top--row">
      <div>
        <p class="eyebrow"><span aria-hidden="true"></span>Recebido em <?= e(data_br($r['criado_em'])) ?><span aria-hidden="true"></span></p>
        <h1 class="title"><?= e($r['nome']) ?></h1>
        <p class="sub"><?= (int) $r['garrafas'] ?> unidades<?= $r['cidade'] ? ' · ' . e($r['cidade']) : '' ?></p>
      </div>
      <div class="page-top__actions">
        <a class="btn btn--gold" href="<?= e(whatsapp_link($r['whatsapp'], $msgWhats)) ?>" target="_blank" rel="noopener">Abrir conversa no WhatsApp</a>
        <a class="btn" href="mailto:<?= e($r['email']) ?>?subject=<?= e(rawurlencode('Seu pedido · Vinícola Quarezemin')) ?>">Enviar e-mail</a>
      </div>
    </header>

    <div class="detail">
      <div class="stack">
        <section class="panel">
          <h2 class="panel__title">Vinhos do pedido</h2>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Vinho</th><th>Tamanho</th><th>Qtd.</th></tr></thead>
              <tbody>
                <?php foreach ($itens as $i): ?>
                  <tr>
                    <td data-label="Vinho"><strong><?= e($i['produto']) ?></strong></td>
                    <td data-label="Tamanho"><?= e($i['tamanho']) ?></td>
                    <td data-label="Qtd."><?= (int) $i['qtd'] ?> un.</td>
                  </tr>
                <?php endforeach; ?>
                <tr><td data-label="Total"><strong>Total</strong></td><td></td><td data-label="Qtd."><strong><?= (int) $r['garrafas'] ?> un.</strong></td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="panel">
          <h2 class="panel__title">Cliente</h2>
          <dl class="dl">
            <dt>Nome</dt><dd><?= e($r['nome']) ?></dd>
            <dt>WhatsApp</dt><dd><a href="<?= e(whatsapp_link($r['whatsapp'])) ?>" target="_blank" rel="noopener"><?= e(format_whatsapp($r['whatsapp'])) ?></a></dd>
            <dt>E-mail</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd>
            <dt>Cidade</dt><dd><?= e($r['cidade'] ?: '-') ?></dd>
            <dt>Observações</dt><dd class="dl__text"><?= $r['observacoes'] ? nl2br(e($r['observacoes'])) : '-' ?></dd>
          </dl>
        </section>
      </div>

      <section class="panel">
        <h2 class="panel__title">Acompanhamento</h2>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
          <input type="hidden" name="acao" value="salvar" />
          <fieldset class="choices">
            <legend class="field__label">Situação</legend>
            <?php foreach (PEDIDO_SITUACOES as $k => $rot): ?>
              <label class="choice">
                <input type="radio" name="situacao" value="<?= e($k) ?>"<?= $r['situacao'] === $k ? ' checked' : '' ?> />
                <span class="choice__box badge--<?= e($k) ?>"><?= e($rot) ?></span>
              </label>
            <?php endforeach; ?>
          </fieldset>
          <label class="field">
            <span class="field__label">Notas internas</span>
            <textarea name="notas" rows="6" maxlength="5000" placeholder="Ex.: Pix recebido dia 02, entrega na sexta pela transportadora."><?= e($r['notas'] ?? '') ?></textarea>
          </label>
          <button class="btn btn--gold" type="submit">Salvar</button>
          <p class="hint">Última atualização em <?= e(data_br($r['atualizado_em'])) ?></p>
        </form>
      </section>
    </div>

    <form method="post" class="danger-zone" onsubmit="return confirm('Excluir o pedido de <?= e(addslashes($r['nome'])) ?>? Essa ação não pode ser desfeita.');">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
      <input type="hidden" name="acao" value="excluir" />
      <button class="link link--danger" type="submit">Excluir este pedido</button>
    </form>
<?php painel_footer();
