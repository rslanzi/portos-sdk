<?php

declare(strict_types=1);

namespace Rslanzi\SaasSupportSdk\Http\Controllers;

use Illuminate\Http\Response;
use Rslanzi\SaasSupportSdk\Context\ContextResolver;
use Rslanzi\SaasSupportSdk\Context\ContextUnavailableException;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubRejectedException;
use Rslanzi\SaasSupportSdk\Http\Exceptions\HubUnavailableException;
use Rslanzi\SaasSupportSdk\Http\SupportClient;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** The browser never talks to the Hub: files pass through the host, always as downloads. */
final class DownloadAttachmentController
{
    public function __invoke(string $attachment, ContextResolver $contexts, SupportClient $client): Response
    {
        try {
            $file = $client->download($contexts->resolve(), $attachment);
        } catch (ContextUnavailableException) {
            abort(403);
        } catch (HubRejectedException) {
            abort(404);
        } catch (HubUnavailableException) {
            abort(503);
        }

        preg_match('/filename="?([^";]+)"?/', $file->header('Content-Disposition'), $matches);
        $name = str_replace(['/', '\\', '%'], '', $matches[1] ?? 'attachment');

        return new Response($file->body(), 200, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $name, (string) preg_replace('/[^\x20-\x7e]/', '_', $name)),
        ]);
    }
}
