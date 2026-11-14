<?php

use Tamedevelopers\File\File;
include_once __DIR__ . "/../../vendor/autoload.php";

$form = form()->post();

$attachment = File::name('attachment')
    ->size('2mb')
    ->limit(2)
    ->label('Attachment')
    ->mime('image');
