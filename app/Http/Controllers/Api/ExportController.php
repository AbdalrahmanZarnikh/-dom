<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    private const HTML_DIR = 'exports/html';

    private const JSON_DIR = 'exports/json';

    private const META_DIR = 'exports/meta';

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'backend' => 'laravel',
            'storage' => 'filesystem',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'html' => 'required|string',
            'json' => 'nullable|string',
            'totalPages' => 'required|integer|min:1',
            'exportedAt' => 'nullable|string',
            'version' => 'nullable|string',
            'meta.pageUrl' => 'nullable|string',
            'meta.pageTitle' => 'nullable|string',
            'meta.source' => 'nullable|string',
            'pages' => 'nullable|array',
        ]);

        $id = (string) Str::uuid();
        $htmlRel = self::HTML_DIR."/{$id}.html";
        $jsonRel = self::JSON_DIR."/{$id}.json";
        $metaRel = self::META_DIR."/{$id}.json";

        $disk = Storage::disk('local');
        $this->ensureExportDirectories($disk);
        $disk->put($htmlRel, $validated['html']);
        $disk->put($jsonRel, $validated['json'] ?? json_encode($request->all(), JSON_UNESCAPED_UNICODE));

        $firstPage = $request->input('pages.0', []);
        $elementCount = $firstPage['elementCount'] ?? null;
        $savedAt = now()->toIso8601String();

        $meta = [
            'id' => $id,
            'page_url' => $request->input('meta.pageUrl') ?? ($firstPage['url'] ?? null),
            'page_title' => $request->input('meta.pageTitle') ?? ($firstPage['title'] ?? null),
            'total_pages' => $validated['totalPages'],
            'element_count' => $elementCount,
            'file_size' => strlen($validated['html']),
            'html_path' => $htmlRel,
            'json_path' => $jsonRel,
            'source' => $request->input('meta.source', 'dom-extractor-extension'),
            'exported_at' => $validated['exportedAt'] ?? $savedAt,
            'saved_at' => $savedAt,
        ];

        $disk->put($metaRel, json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'id' => $id,
            'htmlPath' => $disk->path($htmlRel),
            'jsonPath' => $disk->path($jsonRel),
            'savedAt' => $savedAt,
            'pages' => $validated['totalPages'],
            'viewUrl' => url("/api/exports/{$id}/html"),
        ]);
    }

    public function index(): JsonResponse
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::META_DIR)) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'exports' => [],
            ]);
        }

        $exports = [];

        foreach ($disk->files(self::META_DIR) as $metaFile) {
            if (! str_ends_with($metaFile, '.json')) {
                continue;
            }

            $raw = $disk->get($metaFile);
            $meta = json_decode($raw, true);
            if (! is_array($meta)) {
                continue;
            }

            $exports[] = [
                'id' => $meta['id'] ?? pathinfo($metaFile, PATHINFO_FILENAME),
                'page_url' => $meta['page_url'] ?? null,
                'page_title' => $meta['page_title'] ?? null,
                'total_pages' => $meta['total_pages'] ?? null,
                'element_count' => $meta['element_count'] ?? null,
                'file_size' => $meta['file_size'] ?? null,
                'exported_at' => $meta['exported_at'] ?? null,
                'saved_at' => $meta['saved_at'] ?? null,
            ];
        }

        usort($exports, fn (array $a, array $b) => strcmp($b['saved_at'] ?? '', $a['saved_at'] ?? ''));
        $exports = array_slice($exports, 0, 100);

        return response()->json([
            'success' => true,
            'count' => count($exports),
            'exports' => $exports,
        ]);
    }

    public function showHtml(string $id): Response
    {
        $this->assertValidExportId($id);

        $htmlRel = self::HTML_DIR."/{$id}.html";
        $disk = Storage::disk('local');

        if (! $disk->exists($htmlRel)) {
            abort(404);
        }

        return response($disk->get($htmlRel), 200, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    public function showJson(string $id): JsonResponse
    {
        $this->assertValidExportId($id);

        $jsonRel = self::JSON_DIR."/{$id}.json";
        $disk = Storage::disk('local');

        if (! $disk->exists($jsonRel)) {
            abort(404);
        }

        return response()->json(json_decode($disk->get($jsonRel), true));
    }

    private function assertValidExportId(string $id): void
    {
        if (! Str::isUuid($id)) {
            abort(404);
        }
    }

    private function ensureExportDirectories($disk): void
    {
        foreach ([self::HTML_DIR, self::JSON_DIR, self::META_DIR] as $dir) {
            if (! $disk->exists($dir)) {
                $disk->makeDirectory($dir);
            }
        }
    }
}
