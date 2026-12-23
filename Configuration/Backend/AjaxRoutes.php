<?php

use Clickstorm\CsSeo\Command\EvaluationCommand;
use Clickstorm\CsSeo\Controller\AltTextController;
use Clickstorm\CsSeo\Controller\ModuleContentController;

return [
    'tx_csseo_alt_text' => [
        'path' => '/cs_seo/alt-text',
        'methods' => ['POST'],
        'target' => AltTextController::class . '::generate',
        'inheritAccessFromModule' => 'media_csseo',
    ],
    'tx_csseo_update' => [
        'path' => '/cs_seo/update',
        'target' => ModuleContentController::class . '::update',
    ],
    'tx_csseo_evaluate' => [
        'path' => '/cs_seo/evaluate',
        'target' => EvaluationCommand::class . '::ajaxUpdate',
    ],
];
