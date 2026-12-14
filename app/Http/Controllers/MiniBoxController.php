<?php

namespace App\Http\Controllers;

use App\Support\MiniBox;
use Illuminate\View\View;

/** The mini boxes: small chocolates with a ready picture, all on one page. */
class MiniBoxController extends Controller
{
    public function index(): View
    {
        abort_unless(MiniBox::ready(), 404);

        return view('minibox.index', ['designs' => MiniBox::designs()]);
    }
}
