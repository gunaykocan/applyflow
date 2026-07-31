<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class HomeController extends Controller
{
    public function index(): void
    {
        if (auth_user() !== null) {
            redirect('/dashboard');
        }

        $this->view('home/index', [
            'pageTitle' => 'Başvurularını tek akışta yönet',
            'stages' => [
                ['label' => 'Kaydedildi', 'short' => 'K'],
                ['label' => 'Başvuruldu', 'short' => 'B'],
                ['label' => 'İK görüşmesi', 'short' => 'İK'],
                ['label' => 'Teknik görüşme', 'short' => 'T'],
                ['label' => 'Teklif', 'short' => '✓'],
            ],
        ]);
    }
}
