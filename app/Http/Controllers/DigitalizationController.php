<?php

namespace App\Http\Controllers;

use App\Models\DigitalizationMedia;
use App\Models\DigitalizationModel;
use App\Models\DigitalizationModelProcess;
use App\Models\DigitalizationProcess;
use App\Models\DigitalizationProcessDocument;
use App\Models\DigitalizationProcessPageName;
use App\Models\DigitalizationProcessPageVideo;
use App\Models\DigitalizationProcessStep;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\Process\Process;

class DigitalizationController extends Controller
{
    public function dashboard()
    {
        $schemaReady = $this->schemaReady();

        return view('lean-media.dashboard', compact('schemaReady'));
    }

    public function catalog(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $schemaReady = $this->schemaReady();
        $pageProcessNameSchemaReady = $this->pageProcessNameSchemaReady();
        if ($schemaReady) {
            $catalog = DigitalizationModel::query()->with('media')->withCount('modelProcesses')
                ->when($search !== '', function ($query) use ($search, $pageProcessNameSchemaReady) {
                    $query->where(function ($match) use ($search, $pageProcessNameSchemaReady) {
                        $match->where('brand', 'like', '%'.$search.'%')->orWhere('model_name', 'like', '%'.$search.'%');
                        if ($pageProcessNameSchemaReady) {
                            $match->orWhereHas('modelProcesses.documents.pageProcessNames', fn ($names) => $names->where('process_name', 'like', '%'.$search.'%'));
                        }
                    });
                })
                ->orderBy('brand')->orderBy('model_name')->paginate(24)->withQueryString();
            $catalog->getCollection()->transform(fn ($model) => $this->presentModel($model));
        } else {
            $catalog = $this->emptyPaginator();
        }
        return view('lean-media.catalog', compact('catalog', 'search', 'schemaReady'));
    }

    public function detail(int $model)
    {
        $this->requireSchema();
        $pageVideoSchemaReady = $this->pageVideoSchemaReady();
        $relations = ['media', 'modelProcesses.process.media', 'modelProcesses.documents'];
        if ($pageVideoSchemaReady) $relations[] = 'modelProcesses.documents.pageVideos';
        $shoe = DigitalizationModel::with($relations)->findOrFail($model);
        return view('lean-media.detail-digitalization', compact('shoe', 'pageVideoSchemaReady'));
    }

    public function manageModel(int $model)
    {
        $this->requireSchema();
        $pageVideoSchemaReady = $this->pageVideoSchemaReady();
        $pageProcessNameSchemaReady = $this->pageProcessNameSchemaReady();
        $relations = ['media', 'modelProcesses.process.media', 'modelProcesses.documents'];
        if ($pageVideoSchemaReady) $relations[] = 'modelProcesses.documents.pageVideos';
        if ($pageProcessNameSchemaReady) $relations[] = 'modelProcesses.documents.pageProcessNames';
        $shoe = DigitalizationModel::with($relations)->findOrFail($model);
        $availableMedia = DigitalizationMedia::with(['processes' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)->orderBy('sort_order')->get();
        return view('lean-media.management-model-digitalization', compact('shoe', 'availableMedia', 'pageVideoSchemaReady', 'pageProcessNameSchemaReady'));
    }

    public function mediaIndex(Request $request, string $code)
    {
        $this->requireSchema();
        $media = DigitalizationMedia::where('code', Str::upper($code))->firstOrFail();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $documents = DigitalizationProcessDocument::with(['modelProcess.model', 'modelProcess.process.media'])
            ->whereHas('modelProcess.process', fn ($query) => $query->where('media_id', $media->id))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('original_name', 'like', '%'.$search.'%')
                ->orWhereHas('modelProcess.model', fn ($modelQuery) => $modelQuery
                    ->where('brand', 'like', '%'.$search.'%')->orWhere('model_name', 'like', '%'.$search.'%'))))
            ->latest()->paginate(30)->withQueryString();
        return view('lean-media.media-digitalization', compact('media', 'documents', 'search'));
    }

    public function downloadDocument(int $document)
    {
        $this->requireSchema();
        $item = DigitalizationProcessDocument::findOrFail($document);
        abort_unless(Storage::disk('public')->exists($item->file_path), 404, 'Berkas dokumen tidak ditemukan.');
        return response()->file(Storage::disk('public')->path($item->file_path), [
            'Content-Type' => $item->mime_type ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.str_replace('"', '', $item->original_name).'"',
        ]);
    }

    public function documentInfo(Request $request, int $document)
    {
        $item = DigitalizationProcessDocument::with('modelProcess.process.media')->findOrFail($document);
        $path = $this->localPdfPath($item->file_path);
        abort_if($path === null, 404, 'Berkas PDF tidak ditemukan.');

        $pageCount = $this->countPdfPages($path);
        // Smalot parses every embedded stream into memory. Large scanned PDFs
        // can exceed PHP's memory limit, so let the browser OCR the visible page.
        // The detail viewer only needs page count. Parsing every PDF page just
        // to populate auxiliary process labels can fail on unusual PDFs and
        // prevent the entire document from opening. The management screen opts
        // into this slower scan explicitly.
        $includeProcessNames = $request->boolean('include_process_names');
        $textExtractionDeferred = ! $includeProcessNames || (filesize($path) ?: 0) > 10 * 1024 * 1024;
        $pageProcesses = array_fill(0, $pageCount, null);
        if ($includeProcessNames && ! $textExtractionDeferred) {
            try {
                // Use the coordinate-based PROSES row reader for every PDF so
                // text from adjacent columns or instruction steps is excluded.
                $pageProcesses = $this->extractPdfProcessNamesFromHeader($path, $pageCount);
            } catch (\Throwable $exception) {
                report($exception);
                // Keep page count available even when text extraction fails.
            }
        }
        $pageProcessStatuses = array_fill(0, $pageCount, null);
        $pageProcessNamesReady = false;
        if ($this->pageProcessNameSchemaReady()) {
            try {
                $savedNames = DigitalizationProcessPageName::where('document_id', $item->id)->get()->keyBy('page_number');
            } catch (\Throwable $exception) {
                report($exception);
                $savedNames = collect();
            }
            foreach ($savedNames as $pageNumber => $savedName) {
                $pageIndex = (int) $pageNumber - 1;
                if ($pageIndex >= 0 && $pageIndex < $pageCount) {
                    if ($savedName->detection_status === 'manual' || empty($pageProcesses[$pageIndex])) {
                        $pageProcesses[$pageIndex] = $savedName->process_name;
                        $pageProcessStatuses[$pageIndex] = $savedName->detection_status;
                    } elseif (! empty($pageProcesses[$pageIndex])) {
                        $pageProcessStatuses[$pageIndex] = 'detected';
                    }
                }
            }
            $pageProcessNamesReady = $savedNames->count() >= $pageCount;
        }

        return response()->json([
            'page_count' => $pageCount,
            'page_processes' => $pageProcesses,
            'page_process_statuses' => $pageProcessStatuses,
            'page_process_names_ready' => $pageProcessNamesReady,
            'page_process_text_deferred' => $textExtractionDeferred,
        ]);
    }

    public function updatePageProcessName(Request $request, int $document, int $page)
    {
        $this->requireSchema();
        abort_unless($this->pageProcessNameSchemaReady(), 503, 'Tabel DIGITALIZATION_process_page_names belum tersedia. Jalankan query SQL yang disediakan.');
        abort_if($page < 1, 404);

        $item = DigitalizationProcessDocument::with('modelProcess.process.media')->findOrFail($document);
        $pdfPath = $this->localPdfPath($item->file_path);
        abort_if($pdfPath === null, 404, 'Berkas PDF tidak ditemukan.');
        abort_if($page > $this->countPdfPages($pdfPath), 422, 'Nomor halaman melebihi jumlah halaman PDF.');

        $data = $request->validate([
            'process_name' => ['nullable', 'string', 'max:255'],
            'source' => ['required', Rule::in(['detected', 'manual'])],
        ]);
        $name = trim((string) ($data['process_name'] ?? ''));
        $status = $name === '' ? 'not_detected' : $data['source'];
        $record = DigitalizationProcessPageName::updateOrCreate(
            ['document_id' => $item->id, 'page_number' => $page],
            ['process_name' => $name !== '' ? $name : null, 'detection_status' => $status],
        );

        return response()->json([
            'page_number' => $record->page_number,
            'process_name' => $record->process_name,
            'detection_status' => $record->detection_status,
        ]);
    }

    public function documentPage(int $document, int $page)
    {
        abort_if($page < 1, 404);
        $item = DigitalizationProcessDocument::findOrFail($document);
        $pdfPath = $this->localPdfPath($item->file_path);
        abort_if($pdfPath === null, 404, 'Berkas PDF tidak ditemukan.');

        $pageCount = $this->countPdfPages($pdfPath);
        abort_if($page > $pageCount, 404, 'Halaman PDF tidak ditemukan.');

        return $this->renderPdfPageImage($pdfPath, $page, 'digitalization/pdf-pages');
    }

    private function renderPdfPageImage(string $pdfPath, int $page, string $cacheRoot)
    {
        $cacheKey = hash('sha256', realpath($pdfPath).'|'.filesize($pdfPath).'|'.filemtime($pdfPath));
        $cacheDirectory = $cacheRoot.'/'.$cacheKey;
        $relativeImage = $cacheDirectory.'/page-'.str_pad((string) $page, 5, '0', STR_PAD_LEFT).'.png';
        $imagePath = Storage::disk('local')->path($relativeImage);

        if (! is_file($imagePath)) {
            Storage::disk('local')->makeDirectory($cacheDirectory);
            $prefix = dirname($imagePath).DIRECTORY_SEPARATOR.'page-render';
            $process = new Process([
                $this->resolvePdfBinary('pdftoppm_binary', 'pdftoppm.exe'), '-f', (string) $page, '-l', (string) $page,
                '-singlefile', '-png', '-r', '150', $pdfPath, $prefix,
            ]);
            $process->setTimeout(120);
            try {
                $process->run();
            } catch (\Throwable $exception) {
                report($exception);
                abort(503, 'Program pembaca PDF (pdftoppm) tidak tersedia atau tidak dapat dijalankan di server.');
            }
            abort_unless($process->isSuccessful() && is_file($prefix.'.png'), 503, 'Program pembaca PDF gagal merender halaman ini.');
            rename($prefix.'.png', $imagePath);
        }

        return response()->file($imagePath, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function extractPdfProcessNames(string $path, int $pageCount): array
    {
        $names = array_fill(0, $pageCount, null);

        try {
            $pages = (new \Smalot\PdfParser\Parser())->parseFile($path)->getPages();
        } catch (\Throwable $exception) {
            return $names;
        }

        foreach (array_slice(array_values($pages), 0, $pageCount) as $index => $page) {
            $pageText = $page->getText();
            if (preg_match('/\bPROSES\s*:\s*([^\r\n]*)/iu', $pageText, $matches)) {
                $value = preg_split('/\s{2,}/u', trim($matches[1]))[0] ?? '';
                $name = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
                $names[$index] = $name !== '' ? $name : null;
            }
        }

        return $names;
    }

    /** Read only the PDF text row to the right of the "PROSES" label. */
    private function extractPdfProcessNamesFromHeader(string $path, int $pageCount): array
    {
        $names = array_fill(0, $pageCount, null);

        try {
            $pages = (new \Smalot\PdfParser\Parser())->parseFile($path)->getPages();
        } catch (\Throwable $exception) {
            return $names;
        }

        foreach (array_slice(array_values($pages), 0, $pageCount) as $index => $page) {
            try {
                $items = $page->getDataTm();
            } catch (\Throwable $exception) {
                continue;
            }

            foreach ($items as $labelItem) {
                $labelText = trim((string) ($labelItem[1] ?? ''));
                // Some PDFs export the left label and colon as ":PROSES". Accept
                // that layout too; otherwise the browser falls back to OCR over
                // the instruction column and can mistake step 2 for the name.
                if (! preg_match('/^\\s*:?\\s*PROSES\\b\\s*[:：]?\\s*(.*)$/iu', $labelText, $labelMatch)) {
                    continue;
                }

                $labelX = (float) ($labelItem[0][4] ?? 0);
                $labelY = (float) ($labelItem[0][5] ?? 0);
                $inlineValue = trim((string) ($labelMatch[1] ?? ''));
                $valueParts = [];

                if ($inlineValue !== '') {
                    $valueParts[] = ['x' => $labelX, 'y' => $labelY, 'text' => $inlineValue];
                } else {
                    $details = $page->getDetails();
                    $mediaBox = $details['MediaBox'] ?? [0, 0, 842, 595];
                    $pageWidth = abs((float) ($mediaBox[2] ?? 842) - (float) ($mediaBox[0] ?? 0));
                    $columnStart = INF;

                    foreach ($items as $item) {
                        $text = trim((string) ($item[1] ?? ''));
                        $x = (float) ($item[0][4] ?? 0);
                        $y = (float) ($item[0][5] ?? 0);
                        if (abs($y - $labelY) > 2.5 || $x <= $labelX + ($pageWidth * 0.30)) {
                            continue;
                        }
                        if (preg_match('/^(?:ASSEMBLING|PREPARATION|CUTTING|SEWING)\\b/iu', $text)) {
                            $columnStart = min($columnStart, $x);
                        }
                    }

                    $rowCandidates = [];
                    foreach ($items as $item) {
                        $text = trim((string) ($item[1] ?? ''));
                        $x = (float) ($item[0][4] ?? 0);
                        $y = (float) ($item[0][5] ?? 0);
                        if ($text === '' || $text === ':' || preg_match('/^(?::?\\s*)?(?:PROSES|NAMA MODEL|STANDARD OPERATION|ASSEMBLING|PREPARATION|CUTTING|SEWING)\\b/iu', $text)
                            || $x < $labelX - 3 || abs($y - $labelY) > 8.5 || $x >= $columnStart - 2) {
                            continue;
                        }
                        $rowCandidates[] = ['x' => $x, 'y' => $y, 'text' => $text];
                    }

                    // Find the nearest text baseline to the PROSES label, then
                    // read only that baseline. This excludes instruction text
                    // below the header, even when it begins near the same x.
                    if ($rowCandidates !== []) {
                        usort($rowCandidates, fn (array $left, array $right) => abs($left['y'] - $labelY) <=> abs($right['y'] - $labelY));
                        $valueY = $rowCandidates[0]['y'];
                        $valueParts = array_values(array_filter($rowCandidates, fn (array $part) => abs($part['y'] - $valueY) <= 1.5));
                    }
                }

                usort($valueParts, fn (array $left, array $right) => ($right['y'] <=> $left['y']) ?: ($left['x'] <=> $right['x']));
                $value = trim(preg_replace('/\\s+/u', ' ', implode(' ', array_column($valueParts, 'text'))) ?? '');
                $value = trim(preg_replace('/\\s+(?:ASSEMBLING|PREPARATION|CUTTING|SEWING)\\b.*$/iu', '', $value) ?? '');

                if ($value !== '' && ! preg_match('/^(?:STANDARD OPERATION|PROSEDUR|MAIN QUALITY|QUALITY CHECKING)$/iu', $value)) {
                    $names[$index] = $value;
                }
                break;
            }
        }

        return $names;
    }
    public function redirectDocumentPage(int $document, int $page)
    {
        return $this->documentPage($document, $page);
    }

    private function localPdfPath(string $relativePath): ?string
    {
        if (! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        $root = realpath(Storage::disk('public')->path(''));
        $path = realpath(Storage::disk('public')->path($relativePath));
        if (! $root || ! $path || ! str_starts_with(strtolower($path), strtolower($root.DIRECTORY_SEPARATOR))) {
            return null;
        }

        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf' ? $path : null;
    }

    private function resolvePdfBinary(string $configKey, string $binaryName): string
    {
        $configured = trim((string) config('lean_media.'.$configKey, ''));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $names = array_unique(array_filter([
            $configured !== '' ? basename(str_replace('\\', '/', $configured)) : null,
            $binaryName,
            pathinfo($binaryName, PATHINFO_FILENAME),
        ]));
        $pathEntries = explode(PATH_SEPARATOR, (string) (getenv('PATH') ?: ''));
        foreach ($pathEntries as $directory) {
            $directory = trim($directory);
            if ($directory === '') continue;
            foreach ($names as $name) {
                $candidate = rtrim($directory, '/\\\\').DIRECTORY_SEPARATOR.$name;
                if (is_file($candidate)) return $candidate;
            }
        }

        // WindowsApps versions change during runtime updates. Find the newest
        // locally installed Poppler executable instead of keeping a stale path.
        if (PHP_OS_FAMILY === 'Windows') {
            $programFiles = rtrim((string) (getenv('ProgramFiles') ?: 'C:\\Program Files'), '/\\\\');
            $separator = DIRECTORY_SEPARATOR;
            $pattern = $programFiles.$separator.'WindowsApps'.$separator.'OpenAI.CodexPrimaryRuntime.*'.$separator.'dependencies'.$separator.'native'.$separator.'poppler'.$separator.'Library'.$separator.'bin'.$separator.$binaryName;
            $candidates = glob($pattern) ?: [];
            usort($candidates, static function (string $left, string $right): int {
                $modified = (filemtime($right) ?: 0) <=> (filemtime($left) ?: 0);
                return $modified !== 0 ? $modified : strcmp($right, $left);
            });
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) return $candidate;
            }
        }

        // Allow Symfony Process to resolve a standard executable name via PATH.
        return $configured !== '' ? $configured : pathinfo($binaryName, PATHINFO_FILENAME);
    }

    private function countPdfPages(string $path): int
    {
        $process = new Process([$this->resolvePdfBinary('pdfinfo_binary', 'pdfinfo.exe'), $path]);
        $process->setTimeout(45);
        try {
            $process->run();
        } catch (\Throwable $exception) {
            report($exception);
            abort(503, 'Program pembaca PDF (pdfinfo) tidak tersedia atau tidak dapat dijalankan di server.');
        }
        if (! $process->isSuccessful() || ! preg_match('/^Pages:\s+(\d+)/mi', $process->getOutput(), $matches)) {
            logger()->error('pdfinfo gagal membaca halaman PDF.', [
                'binary' => $this->resolvePdfBinary('pdfinfo_binary', 'pdfinfo.exe'),
                'pdf' => $path,
                'exit_code' => $process->getExitCode(),
                'stdout' => mb_substr($process->getOutput(), 0, 2000),
                'stderr' => mb_substr($process->getErrorOutput(), 0, 2000),
            ]);
            abort(503, 'Program pdfinfo gagal membaca jumlah halaman PDF.');
        }

        return (int) $matches[1];
    }

    public function management(Request $request)
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $schemaReady = $this->schemaReady();
        $pageProcessNameSchemaReady = $this->pageProcessNameSchemaReady();
        if ($schemaReady) {
            $catalog = DigitalizationModel::query()->with('media')->withCount('modelProcesses')
                ->when($search !== '', function ($query) use ($search, $pageProcessNameSchemaReady) {
                    $query->where(function ($match) use ($search, $pageProcessNameSchemaReady) {
                        $match->where('brand', 'like', '%'.$search.'%')->orWhere('model_name', 'like', '%'.$search.'%');
                        if ($pageProcessNameSchemaReady) {
                            $match->orWhereHas('modelProcesses.documents.pageProcessNames', fn ($names) => $names->where('process_name', 'like', '%'.$search.'%'));
                        }
                    });
                })
                ->orderBy('brand')->orderBy('model_name')->paginate(24)->withQueryString();
            $catalog->getCollection()->transform(fn ($model) => $this->presentModel($model));
            $media = DigitalizationMedia::with('processes')->orderBy('sort_order')->orderBy('name')->get();
        } else {
            $catalog = $this->emptyPaginator();
            $media = collect();
        }
        return view('lean-media.management-catalog', compact('catalog', 'search', 'media', 'schemaReady'));
    }

    public function storeModel(Request $request)
    {
        $this->requireSchema();
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:100'],
            'model_name' => ['required', 'string', 'max:255'],
            'cover_image' => ['required', 'image', 'max:20480'],
            'media_ids' => ['required', 'array', 'min:1'],
            'media_ids.*' => ['required', 'integer', Rule::exists('DIGITALIZATION_media', 'id')->where('is_active', true)],
            'processes' => ['required', 'array'],
            'processes.*' => ['array'],
            'processes.*.*' => ['integer', Rule::exists('DIGITALIZATION_processes', 'id')->where('is_active', true)],
            'documents' => ['sometimes', 'array'],
            'documents.*' => ['nullable', 'file', 'max:512000'],
        ]);
        $mediaIds = array_values(array_unique(array_map('intval', $data['media_ids'])));
        $selectedProcessIds = [];
        foreach ($mediaIds as $mediaId) {
            $ids = array_values(array_unique(array_map('intval', $data['processes'][$mediaId] ?? [])));
            if ($ids === []) return back()->withErrors(['processes' => 'Pilih minimal satu proses untuk setiap media.'])->withInput();
            $valid = DigitalizationProcess::where('media_id', $mediaId)->where('is_active', true)->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (count($valid) !== count($ids)) return back()->withErrors(['processes' => 'Proses yang dipilih tidak sesuai dengan media.'])->withInput();
            $selectedProcessIds[$mediaId] = $valid;
        }
        $selectedIds = collect($selectedProcessIds)->flatten()->all();
        $selectedProcesses = DigitalizationProcess::with('media')->whereIn('id', $selectedIds)->get()->keyBy('id');
        foreach ($selectedIds as $processId) {
            $file = $request->file('documents.'.$processId);
            if ($file) {
                Validator::make(['document' => $file], ['document' => $this->documentRules((string) $selectedProcesses[$processId]->media->code)])->validate();
            }
        }
        $brand = trim($data['brand']);
        $modelName = trim($data['model_name']);
        if (DigitalizationModel::where('brand', $brand)->where('model_name', $modelName)->exists()) {
            return back()->withErrors(['model_name' => 'Model dengan brand tersebut sudah terdaftar.'])->withInput();
        }

        $storedPaths = [];
        $createdModelId = null;
        $sopDocumentIds = [];
        try {
            $coverPath = $request->file('cover_image')->store('digitalization/covers', 'public');
            $storedPaths[] = $coverPath;
            DB::transaction(function () use ($brand, $modelName, $mediaIds, $selectedProcessIds, $selectedProcesses, $request, $coverPath, &$storedPaths, &$createdModelId, &$sopDocumentIds) {
                $shoe = DigitalizationModel::create(['brand' => $brand, 'model_name' => $modelName, 'cover_path' => $coverPath]);
                $createdModelId = (int) $shoe->id;
                $shoe->media()->sync($mediaIds);
                foreach ($selectedProcessIds as $processIds) {
                    foreach ($processIds as $processId) {
                        $assignment = DigitalizationModelProcess::create(['model_id' => $shoe->id, 'process_id' => $processId]);
                        $document = $request->file('documents.'.$processId);
                        if ($document) {
                            $isSop = Str::upper((string) $selectedProcesses[$processId]->media->code) === 'SOP';
                            $path = $document->store('digitalization/documents/'.$shoe->id, 'public');
                            $originalName = $document->getClientOriginalName();
                            $mimeType = $document->getMimeType() ?: 'application/octet-stream';
                            $fileSize = $document->getSize();
                            $storedPaths[] = $path;
                            $savedDocument = $assignment->documents()->create([
                                'original_name' => $originalName, 'file_path' => $path,
                                'mime_type' => $mimeType, 'file_size' => $fileSize,
                            ]);
                            if ($isSop) $sopDocumentIds[] = (int) $savedDocument->id;
                        }
                    }
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }
        if ($sopDocumentIds !== []) {
            return redirect()->route('management.models.show', ['model' => $createdModelId])
                ->with('success', 'Model dan dokumen tersimpan. Deteksi nama proses SOP dapat dijalankan per halaman.');
        }
        return redirect()->route('management.index')->with('success', 'Model, media, proses, dan dokumen tersimpan.');
    }

    public function updateModel(Request $request, int $model)
    {
        $this->requireSchema();
        $shoe = DigitalizationModel::findOrFail($model);
        $data = $request->validate([
            'brand' => ['required', 'string', 'max:100'],
            'model_name' => ['required', 'string', 'max:255', Rule::unique('DIGITALIZATION_models', 'model_name')->where('brand', $request->input('brand'))->ignore($shoe->id)],
            'cover_image' => ['nullable', 'image', 'max:20480'],
        ]);
        $newPath = $request->file('cover_image')?->store('digitalization/covers', 'public');
        $shoe->update([
            'brand' => trim($data['brand']), 'model_name' => trim($data['model_name']),
            'cover_path' => $newPath ?: $shoe->cover_path,
        ]);
        return back()->with('success', 'Model berhasil diperbarui.');
    }

    public function destroyModel(int $model)
    {
        $this->requireSchema();
        DB::transaction(function () use ($model) {
            $shoe = DigitalizationModel::findOrFail($model);
            $ids = DigitalizationModelProcess::where('model_id', $shoe->id)->pluck('id');
            DigitalizationProcessDocument::whereIn('model_process_id', $ids)->delete();
            DigitalizationProcessStep::whereIn('model_process_id', $ids)->delete();
            DigitalizationModelProcess::where('model_id', $shoe->id)->delete();
            DB::table('DIGITALIZATION_model_media')->where('model_id', $shoe->id)->delete();
            $shoe->delete();
        });
        return redirect()->route('management.index')->with('success', 'Model dihapus dari katalog. File tetap disimpan.');
    }

    public function storeMedia(Request $request)
    {
        $this->requireSchema();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);
        $code = (string) ((int) DigitalizationMedia::max('id') + 1);
        while (DigitalizationMedia::where('code', $code)->exists()) {
            $code = (string) ((int) $code + 1);
        }
        DigitalizationMedia::create([
            'name' => trim($data['name']), 'code' => $code,
            'sort_order' => (int) DigitalizationMedia::max('sort_order') + 1, 'is_active' => true,
        ]);
        return back()->with('success', 'Media kerja ditambahkan.');
    }

    public function updateMedia(Request $request, int $media)
    {
        $this->requireSchema();
        $item = DigitalizationMedia::findOrFail($media);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $changes = [];
        if (isset($data['name']) && trim($data['name']) !== '') $changes['name'] = trim($data['name']);
        if (array_key_exists('is_active', $data)) $changes['is_active'] = (bool) $data['is_active'];
        if ($changes !== []) $item->update($changes);
        return back()->with('success', 'Media kerja diperbarui.');
    }

    public function destroyMedia(int $media)
    {
        $this->requireSchema();
        $item = DigitalizationMedia::findOrFail($media);
        $processIds = DigitalizationProcess::where('media_id', $item->id)->pluck('id');

        $hasModelLinks = DB::table('DIGITALIZATION_model_media')->where('media_id', $item->id)->exists()
            || DB::table('DIGITALIZATION_model_processes')->whereIn('process_id', $processIds)->exists();
        if ($hasModelLinks) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'media' => 'Media ini masih digunakan model. Lepaskan relasi proses dari model sebelum menghapusnya.',
            ]);
        }

        DB::transaction(function () use ($item, $processIds) {
            DigitalizationProcess::whereIn('id', $processIds)->delete();
            $item->delete();
        });

        return back()->with('success', 'Media kerja dan proses yang belum dipakai berhasil dihapus.');
    }

    public function storeProcess(Request $request)
    {
        $this->requireSchema();
        $data = $request->validate([
            'media_id' => ['required', 'integer', Rule::exists('DIGITALIZATION_media', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:150'],
        ]);
        $item = DigitalizationProcess::firstOrCreate(
            ['media_id' => $data['media_id'], 'name' => trim($data['name'])],
            ['is_active' => true, 'sort_order' => (int) DigitalizationProcess::where('media_id', $data['media_id'])->max('sort_order') + 1],
        );
        if (! $item->is_active) $item->update(['is_active' => true]);
        return back()->with('success', 'Proses ditambahkan atau diaktifkan kembali.');
    }

    public function attachProcess(Request $request, int $model)
    {
        $this->requireSchema();
        $shoe = DigitalizationModel::findOrFail($model);
        $data = $request->validate([
            'process_id' => ['required', 'integer', Rule::exists('DIGITALIZATION_processes', 'id')->where('is_active', true)],
        ]);
        $process = DigitalizationProcess::with('media')->findOrFail($data['process_id']);
        $assignment = DB::transaction(function () use ($shoe, $process) {
            $shoe->media()->syncWithoutDetaching([$process->media_id]);
            return DigitalizationModelProcess::firstOrCreate(['model_id' => $shoe->id, 'process_id' => $process->id]);
        });
        return redirect()->to(route('management.models.show', $shoe->id).'#model-process-'.$assignment->id)
            ->with('success', 'Proses ditambahkan pada model. Form unggah tersedia pada kartu proses tersebut.');
    }

    public function storeModelMediaProcess(Request $request, int $model)
    {
        $this->requireSchema();
        $shoe = DigitalizationModel::findOrFail($model);
        $data = $request->validate([
            'media_name' => ['required', 'string', 'max:100'],
            'process_name' => ['required', 'string', 'max:150'],
        ]);
        $mediaName = trim($data['media_name']);
        $processName = trim($data['process_name']);

        $assignment = DB::transaction(function () use ($shoe, $mediaName, $processName) {
            $media = DigitalizationMedia::whereRaw('LOWER(name) = ?', [mb_strtolower($mediaName)])->first();
            if (! $media) {
                $code = (string) ((int) DigitalizationMedia::max('id') + 1);
                while (DigitalizationMedia::where('code', $code)->exists()) {
                    $code = (string) ((int) $code + 1);
                }
                $media = DigitalizationMedia::create([
                    'name' => $mediaName,
                    'code' => $code,
                    'sort_order' => (int) DigitalizationMedia::max('sort_order') + 1,
                    'is_active' => true,
                ]);
            } elseif (! $media->is_active) {
                $media->update(['is_active' => true]);
            }

            $process = DigitalizationProcess::firstOrCreate(
                ['media_id' => $media->id, 'name' => $processName],
                ['is_active' => true, 'sort_order' => (int) DigitalizationProcess::where('media_id', $media->id)->max('sort_order') + 1],
            );
            if (! $process->is_active) $process->update(['is_active' => true]);

            $shoe->media()->syncWithoutDetaching([$media->id]);
            return DigitalizationModelProcess::firstOrCreate(['model_id' => $shoe->id, 'process_id' => $process->id]);
        });

        return redirect()->to(route('management.models.show', $shoe->id).'#model-process-'.$assignment->id)
            ->with('success', 'Media kerja dan proses baru ditambahkan. Form unggah tersedia pada kartu proses tersebut.');
    }

    public function detachProcess(int $modelProcess)
    {
        $this->requireSchema();
        DB::transaction(function () use ($modelProcess) {
            $assignment = DigitalizationModelProcess::findOrFail($modelProcess);
            DigitalizationProcessDocument::where('model_process_id', $assignment->id)->delete();
            DigitalizationProcessStep::where('model_process_id', $assignment->id)->delete();
            $modelId = $assignment->model_id;
            $mediaId = $assignment->process->media_id;
            $assignment->delete();
            if (! DigitalizationModelProcess::where('model_id', $modelId)->whereHas('process', fn ($query) => $query->where('media_id', $mediaId))->exists()) {
                DB::table('DIGITALIZATION_model_media')->where('model_id', $modelId)->where('media_id', $mediaId)->delete();
            }
        });
        return back()->with('success', 'Proses dilepas dari model. File fisik tetap tersimpan.');
    }

    public function updateProcess(Request $request, int $process)
    {
        $this->requireSchema();
        $item = DigitalizationProcess::findOrFail($process);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $changes = [];
        if (isset($data['name']) && trim($data['name']) !== '') {
            validator($data, [
                'name' => [Rule::unique('DIGITALIZATION_processes', 'name')->where('media_id', $item->media_id)->ignore($item->id)],
            ])->validate();
            $changes['name'] = trim($data['name']);
        }
        if (array_key_exists('is_active', $data)) $changes['is_active'] = (bool) $data['is_active'];
        if ($changes !== []) $item->update($changes);
        return back()->with('success', 'Proses diperbarui.');
    }

    public function destroyProcess(int $process)
    {
        $this->requireSchema();
        $item = DigitalizationProcess::findOrFail($process);
        if ($item->modelProcesses()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'process' => 'Proses ini masih digunakan model. Lepaskan proses dari model sebelum menghapusnya.',
            ]);
        }

        $item->delete();
        return back()->with('success', 'Proses berhasil dihapus.');
    }

    public function storeDocument(Request $request, int $modelProcess)
    {
        $this->requireSchema();
        $assignment = DigitalizationModelProcess::with('process.media')->findOrFail($modelProcess);
        $request->validate(['document' => $this->documentRules((string) $assignment->process->media->code)]);
        $file = $request->file('document');
        $path = $file->store('digitalization/documents/'.$assignment->model_id, 'public');
        $item = $assignment->documents()->create([
            'original_name' => $file->getClientOriginalName(), 'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'file_size' => $file->getSize(),
        ]);
        if (Str::upper((string) $assignment->process->media->code) === 'SOP') {
            return redirect()->route('management.models.show', ['model' => $assignment->model_id])
                ->with('success', 'PDF SOP diunggah. Deteksi nama proses dapat dijalankan per halaman.');
        }
        return back()->with('success', 'Dokumen PDF ditambahkan.');
    }

    public function updateDocument(Request $request, int $document)
    {
        $this->requireSchema();
        $item = DigitalizationProcessDocument::with('modelProcess.process.media')->findOrFail($document);
        $request->validate(['document' => $this->documentRules((string) $item->modelProcess->process->media->code)]);
        $file = $request->file('document');
        $path = $file->store('digitalization/documents/'.$item->modelProcess->model_id, 'public');
        $item->update([
            'original_name' => $file->getClientOriginalName(), 'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'file_size' => $file->getSize(),
        ]);
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            if ($this->pageProcessNameSchemaReady()) $item->pageProcessNames()->delete();

            return redirect()->route('management.models.show', ['model' => $item->modelProcess->model_id])
                ->with('success', 'PDF berhasil diganti. Pratinjau dan nama proses halaman akan dimuat ulang dari file terbaru.');
        }

        return back()->with('success', 'Dokumen berhasil diganti.');
    }

    public function destroyDocument(int $document)
    {
        $this->requireSchema();
        DigitalizationProcessDocument::findOrFail($document)->delete();
        return back()->with('success', 'Dokumen dihapus dari daftar. Berkas fisik tetap disimpan.');
    }

    public function storePageVideo(Request $request, int $document)
    {
        $this->requireSchema();
        abort_unless($this->pageVideoSchemaReady(), 503, 'Tabel video per halaman belum tersedia. Jalankan query SQL yang disediakan.');
        $item = DigitalizationProcessDocument::with('modelProcess.process.media')->findOrFail($document);
        abort_unless(Str::lower((string) $item->mime_type) === 'application/pdf' || Str::lower(pathinfo($item->file_path, PATHINFO_EXTENSION)) === 'pdf', 422, 'Video per halaman hanya dapat dipasang pada dokumen PDF.');
        $data = $request->validate([
            'page_number' => ['required', 'integer', 'min:1', 'max:10000'],
            'process_name' => ['nullable', 'string', 'max:255'],
            'process_name_source' => ['nullable', Rule::in(['detected', 'manual'])],
            'video' => ['required', 'file', 'mimes:mp4,mov,webm,avi', 'max:512000'],
        ]);
        $pdfPath = $this->localPdfPath($item->file_path);
        abort_if($pdfPath === null, 404, 'Berkas PDF tidak ditemukan.');
        abort_if((int) $data['page_number'] > $this->countPdfPages($pdfPath), 422, 'Nomor halaman melebihi jumlah halaman PDF.');

        $file = $request->file('video');
        $path = $file->store('digitalization/page-videos/'.$item->modelProcess->model_id.'/'.$item->id, 'public');
        $processName = trim((string) ($data['process_name'] ?? '')) ?: null;
        $pageNumber = (int) $data['page_number'];
        $pageVideo = DB::transaction(function () use ($item, $pageNumber, $processName, $file, $path, $data) {
            $video = DigitalizationProcessPageVideo::updateOrCreate(
                ['document_id' => $item->id, 'page_number' => $pageNumber],
                [
                    'process_name' => $processName,
                    'video_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'video/mp4',
                    'file_size' => $file->getSize(),
                ],
            );

            if ($processName && $this->pageProcessNameSchemaReady()) {
                DigitalizationProcessPageName::updateOrCreate(
                    ['document_id' => $item->id, 'page_number' => $pageNumber],
                    [
                        'process_name' => $processName,
                        'detection_status' => $data['process_name_source'] ?? 'detected',
                    ],
                );
            }

            return $video;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Video halaman '.$pageNumber.' berhasil disimpan.',
                'video' => [
                    'id' => $pageVideo->id,
                    'page' => $pageVideo->page_number,
                    'name' => $pageVideo->original_name,
                    'process_name' => $pageVideo->process_name,
                    'url' => asset('storage/'.$pageVideo->video_path),
                    'size' => $pageVideo->file_size,
                ],
            ], 201);
        }

        $returnUrl = route('management.models.show', $item->modelProcess->model_id)
            .'?page_video_document='.$item->id.'&page_video_page='.$pageNumber.'#page-video-'.$item->id;
        return redirect()->to($returnUrl)->with('success', 'Video untuk halaman '.$pageNumber.' berhasil disimpan.');
    }

    public function destroyPageVideo(int $pageVideo)
    {
        $this->requireSchema();
        abort_unless($this->pageVideoSchemaReady(), 503, 'Tabel video per halaman belum tersedia.');
        $item = DigitalizationProcessPageVideo::with('document.modelProcess')->findOrFail($pageVideo);
        $item->delete();
        $returnUrl = route('management.models.show', $item->document->modelProcess->model_id)
            .'?page_video_document='.$item->document_id.'&page_video_page='.$item->page_number.'#page-video-'.$item->document_id;
        return redirect()->to($returnUrl)->with('success', 'Video dilepas dari halaman ini. File fisik tetap tersimpan.');
    }

    public function storeStep(Request $request, int $modelProcess)
    {
        $this->requireSchema();
        $assignment = DigitalizationModelProcess::findOrFail($modelProcess);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'], 'sort_order' => ['required', 'integer', 'min:1', 'max:10000'],
            'image' => ['nullable', 'image', 'max:20480'],
        ]);
        $path = $request->file('image')?->store('digitalization/steps/'.$assignment->model_id, 'public');
        $assignment->steps()->create([
            'name' => trim((string) ($data['name'] ?? '')) ?: null, 'sort_order' => $data['sort_order'], 'image_path' => $path,
        ]);
        return back()->with('success', 'Langkah proses ditambahkan.');
    }

    public function updateStep(Request $request, int $step)
    {
        $this->requireSchema();
        $item = DigitalizationProcessStep::findOrFail($step);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'], 'sort_order' => ['required', 'integer', 'min:1', 'max:10000'],
            'image' => ['nullable', 'image', 'max:20480'],
        ]);
        $path = $request->file('image')?->store('digitalization/steps/'.$item->modelProcess->model_id, 'public');
        $item->update([
            'name' => trim((string) ($data['name'] ?? '')) ?: null, 'sort_order' => $data['sort_order'],
            'image_path' => $path ?: $item->image_path,
        ]);
        return back()->with('success', 'Langkah proses diperbarui.');
    }

    public function destroyStep(int $step)
    {
        $this->requireSchema();
        DigitalizationProcessStep::findOrFail($step)->delete();
        return back()->with('success', 'Langkah dihapus. Berkas fisik tetap disimpan.');
    }

    private function presentModel(DigitalizationModel $model): DigitalizationModel
    {
        $model->model_sepatu = $model->model_name;
        $model->cover_url = $model->cover_path ? asset('storage/'.$model->cover_path) : null;
        $model->process_count = $model->model_processes_count;
        $model->sop_count = $model->modelProcesses()->whereHas('process.media', fn ($query) => $query->where('code', 'SOP'))->count();
        return $model;
    }

    private function documentRules(string $mediaCode): array
    {
        return match (Str::upper($mediaCode)) {
            'VIDEO', 'SWCS' => ['required', 'file', 'mimes:mp4,mov,webm,avi', 'max:512000'],
            'CCQP', 'BPFC' => ['required', 'image', 'max:20480'],
            default => ['required', 'file', 'mimes:pdf', 'max:51200'],
        };
    }

    private function schemaReady(): bool
    {
        try {
            foreach ([
                'DIGITALIZATION_models', 'DIGITALIZATION_media', 'DIGITALIZATION_model_media',
                'DIGITALIZATION_processes', 'DIGITALIZATION_model_processes',
                'DIGITALIZATION_process_steps', 'DIGITALIZATION_process_documents',
            ] as $table) {
                if (! Schema::hasTable($table)) return false;
            }
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function pageVideoSchemaReady(): bool
    {
        try {
            return Schema::hasTable('DIGITALIZATION_process_page_videos');
        } catch (\Throwable) {
            return false;
        }
    }

    private function pageProcessNameSchemaReady(): bool
    {
        try {
            return Schema::hasTable('DIGITALIZATION_process_page_names');
        } catch (\Throwable) {
            return false;
        }
    }

    private function requireSchema(): void
    {
        abort_unless($this->schemaReady(), 503, 'Database LEAN MEDIA belum siap. Tabel DIGITALIZATION_ belum tersedia.');
    }

    private function emptyPaginator(): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            collect(),
            0,
            24,
            LengthAwarePaginator::resolveCurrentPage(),
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }
}
