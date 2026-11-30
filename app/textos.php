<?php
declare(strict_types=1);

/*
 * Textos da página Visitas e Eventos editáveis no painel (reunião de 27/11):
 * as duas experiências, o título da agenda ("Vem aí") e os Eventos privados.
 * O HTML traz os mesmos textos como padrão; o textos-site.js troca pelo que estiver salvo.
 */

require_once __DIR__ . '/agenda.php';

const TEXTOS_VISITAS_PADRAO = [
    'exp1_titulo' => 'Tour + Degustação',
    'exp1_desc' => 'Visita guiada pela cantina em pedra, pelos barris e pela produção artesanal, seguida da degustação dos principais rótulos da casa.',
    'exp1_itens' => ['Cantina, adega e história da família', 'Degustação dos rótulos Quarezemin', 'Grupos de até 30 pessoas'],
    'exp2_titulo' => 'Degustação de Vinhos',
    'exp2_desc' => 'Uma sessão com os vinhos, espumantes e o suco de uva da casa, com a história de cada rótulo e sugestões de harmonização.',
    'exp2_itens' => ['Vinhos, espumantes e suco de uva', 'Notas e harmonizações de cada rótulo', 'Inclui o suco de uva integral, sem álcool'],
    'encontros_eyebrow' => 'Próximos encontros · Agenda da cantina',
    'encontros_titulo' => 'Vem aí',
    'encontros_sub' => 'Degustações, vindima e celebrações na cantina de pedra.',
    'privados_titulo' => 'Celebre na cantina',
    'privados_texto' => 'Casamentos, bodas, aniversários, confraternizações de empresa e degustações fechadas, no cenário da cantina em pedra. Conte o que você imagina e montamos a proposta.',
    'privados_itens' => [
        ['Casamento e bodas', 'Brinde com vinhos da casa'],
        ['Evento corporativo', 'Equipes e clientes'],
        ['Aniversário', 'Mesa entre os barris'],
        ['Degustação privada', 'Só para o seu grupo'],
    ],
];

/** Limites de tamanho de cada campo de texto simples. */
const TEXTOS_VISITAS_MAX = [
    'exp1_titulo' => 40, 'exp1_desc' => 300, 'exp2_titulo' => 40, 'exp2_desc' => 300,
    'encontros_eyebrow' => 60, 'encontros_titulo' => 40, 'encontros_sub' => 200,
    'privados_titulo' => 40, 'privados_texto' => 400,
];

function textos_visitas(): array
{
    $salvo = ajuste('textos_visitas', []);
    return array_merge(TEXTOS_VISITAS_PADRAO, is_array($salvo) ? $salvo : []);
}
