<?php
declare(strict_types=1);

/* Textos editáveis da página Visitas e Eventos. */

require __DIR__ . '/../app/textos.php';

header('Cache-Control: public, max-age=300');
json_out(['ok' => true, 'textos' => textos_visitas()]);
