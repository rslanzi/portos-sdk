<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Rslanzi\SaasSupportSdk\Http\Controllers\DownloadAttachmentController;

Route::middleware((array) config('support.route_middleware'))
    ->get('support/attachments/{attachment}', DownloadAttachmentController::class)
    ->where('attachment', '[A-Za-z0-9]+')
    ->name('support.attachments.download');
