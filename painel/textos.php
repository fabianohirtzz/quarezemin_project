<?php
declare(strict_types=1);

/* Textos da página Visitas e Eventos: experiências, agenda ("Vem aí") e eventos privados. */

require __DIR__ . '/../app/painel-layout.php';
require_once __DIR__ . '/../app/textos.php';

$user = require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (($_POST['acao'] ?? '') === 'restaurar') {
        salvar_ajuste('textos_visitas', []);
        flash('Textos da página Visitas e Eventos voltaram ao original.');
        header('Location: textos.php');
        exit;
    }

    $novo = [];
    foreach (TEXTOS_VISITAS_MAX as $chave => $max) {
        $v = clean_text(preg_replace('/\s*\R\s*/u', ' ', (string) ($_POST[$chave] ?? '')) ?? '', $max);
        $novo[$chave] = $v !== '' ? $v : TEXTOS_VISITAS_PADRAO[$chave];
    }
    foreach (['exp1_itens', 'exp2_itens'] as $chave) {
        $linhas = preg_split('/\R/u', (string) ($_POST[$chave] ?? '')) ?: [];
        $itens = array_values(array_filter(array_map(fn($l) => clean_text($l, 60), $linhas), fn($l) => $l !== ''));
        $novo[$chave] = array_slice($itens, 0, 4) ?: TEXTOS_VISITAS_PADRAO[$chave];
    }
    $pares = [];
    foreach ((array) ($_POST['privados_forte'] ?? []) as $i => $forte) {
        $forte = clean_text((string) $forte, 40);
        $detalhe = clean_text((string) (($_POST['privados_detalhe'] ?? [])[$i] ?? ''), 60);
        if ($forte !== '') {
            $pares[] = [$forte, $detalhe];
        }
    }
    $novo['privados_itens'] = array_slice($pares, 0, 6) ?: TEXTOS_VISITAS_PADRAO['privados_itens'];

    salvar_ajuste('textos_visitas', $novo);
    flash('Textos salvos. Já aparecem na página Visitas e Eventos.');
    header('Location: textos.php');
    exit;
}

$t = textos_visitas();
$pares = $t['privados_itens'];
for ($i = count($pares); $i < 6; $i++) {
    $pares[] = ['', ''];
}

painel_header('Textos do site', 'textos', $user);
?>
    <header class="page-top">
      <p class="eyebrow"><span aria-hidden="true"></span>Visitas e Eventos<span aria-hidden="true"></span></p>
      <h1 class="title"><em>Textos</em> do site</h1>
      <p class="sub">O que você muda aqui aparece na página <a class="link" href="../visitas-eventos.html" target="_blank" rel="noopener">Visitas e Eventos</a> em poucos minutos. Nos títulos, a primeira palavra sai em itálico dourado.</p>
    </header>

    <form method="post" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="acao" value="salvar" />

      <?php foreach ([1 => 'Primeira experiência (a mais procurada)', 2 => 'Segunda experiência'] as $n => $rotulo): ?>
        <section class="panel">
          <h2 class="panel__title"><?= e($rotulo) ?></h2>
          <div class="form">
            <label class="field"><span class="field__label">Título</span>
              <input type="text" name="exp<?= $n ?>_titulo" maxlength="40" value="<?= e($t["exp{$n}_titulo"]) ?>" required /></label>
            <label class="field"><span class="field__label">Descrição</span>
              <textarea name="exp<?= $n ?>_desc" rows="3" maxlength="300" required><?= e($t["exp{$n}_desc"]) ?></textarea></label>
            <label class="field"><span class="field__label">Itens (um por linha, até 4)</span>
              <textarea name="exp<?= $n ?>_itens" rows="4"><?= e(implode("\n", $t["exp{$n}_itens"])) ?></textarea></label>
          </div>
        </section>
      <?php endforeach; ?>

      <section class="panel">
        <h2 class="panel__title">Agenda da cantina</h2>
        <div class="form">
          <label class="field"><span class="field__label">Linha de cima (pequena)</span>
            <input type="text" name="encontros_eyebrow" maxlength="60" value="<?= e($t['encontros_eyebrow']) ?>" required /></label>
          <label class="field"><span class="field__label">Título</span>
            <input type="text" name="encontros_titulo" maxlength="40" value="<?= e($t['encontros_titulo']) ?>" required /></label>
          <label class="field"><span class="field__label">Frase abaixo do título</span>
            <input type="text" name="encontros_sub" maxlength="200" value="<?= e($t['encontros_sub']) ?>" required /></label>
          <p class="hint">Os eventos em si (Pinta e Brinda, Vindima...) você cadastra em <a class="link" href="eventos.php">Eventos</a>.</p>
        </div>
      </section>

      <section class="panel">
        <h2 class="panel__title">Eventos privados</h2>
        <div class="form">
          <label class="field"><span class="field__label">Título</span>
            <input type="text" name="privados_titulo" maxlength="40" value="<?= e($t['privados_titulo']) ?>" required /></label>
          <label class="field"><span class="field__label">Texto</span>
            <textarea name="privados_texto" rows="3" maxlength="400" required><?= e($t['privados_texto']) ?></textarea></label>
          <p class="field__label">Tipos de evento que vocês oferecem (até 6; deixe em branco para tirar)</p>
          <?php foreach ($pares as $i => [$forte, $detalhe]): ?>
            <div class="row">
              <label class="field"><span class="field__label">Evento <?= $i + 1 ?></span>
                <input type="text" name="privados_forte[]" maxlength="40" value="<?= e($forte) ?>" placeholder="Ex.: Casamento e bodas" /></label>
              <label class="field"><span class="field__label">Detalhe</span>
                <input type="text" name="privados_detalhe[]" maxlength="60" value="<?= e($detalhe) ?>" placeholder="Ex.: Brinde com vinhos da casa" /></label>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <div><button class="btn btn--gold" type="submit">Salvar textos</button></div>
    </form>

    <form method="post" class="danger-zone" onsubmit="return confirm('Voltar todos os textos desta página ao original?');">
      <?= csrf_field() ?>
      <input type="hidden" name="acao" value="restaurar" />
      <button class="link link--danger" type="submit">Voltar aos textos originais</button>
    </form>
<?php painel_footer();
