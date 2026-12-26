<?php

namespace App\Http\Controllers\Admin;

class SpecialLetterController extends LetterController
{
    protected bool $isSpecial = true;
    protected string $routePrefix = 'special-letters';
    protected string $letterLabel = 'Surat Khusus';
}
