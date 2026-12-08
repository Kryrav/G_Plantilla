<?php

namespace App\Services;

class LogoInstitucional extends ImagenPrivada
{
    protected function disco(): string
    {
        return 'institution_logos';
    }

    protected function campo(): string
    {
        return 'logo';
    }
}
