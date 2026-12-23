<?php

namespace App\Services;


use Exception;
use App\Models\Language;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Libraries\AppLibrary;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\LanguageRequest;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\LanguageFileTextGetRequest;


class LanguageService
{
    protected $languageFilter = [
        'name',
        'code',
        'display_mode',
        'status',
    ];
    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return Language::where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->languageFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(LanguageRequest $request)
    {
        $this->assertPlatformManagement();
        try {
            if (!file_exists(base_path("resources/js/languages/{$request->code}.json"))) {
                copy(base_path("resources/js/languages/en.json"), base_path("resources/js/languages/{$request->code}.json"));
            }

            if (!file_exists(base_path("lang/{$request->code}"))) {
                mkdir(base_path("lang/{$request->code}"), 0755);
                $files = scandir(base_path("lang/en"));
                if (count($files) > 2) {
                    foreach ($files as $file) {
                        if ($file != '.' && $file != '..') {
                            copy(base_path("lang/en/{$file}"), base_path("lang/{$request->code}/{$file}"));
                        }
                    }
                }
            }

            $language = Language::create($request->validated());
            if ($request->image) {
                $language->addMediaFromRequest('image')->toMediaCollection('language');
            }

            return $language;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(LanguageRequest $request, Language $language): Language
    {
        $this->assertPlatformManagement();
        try {
            $language->update($request->validated());
            if ($request->image) {
                $language->clearMediaCollection('language');
                $language->addMediaFromRequest('image')->toMediaCollection('language');
            }
            return $language;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Language $language): void
    {
        $this->assertPlatformManagement();
        try {
            $isTenantDefaultLanguage = Tenant::query()->get()->contains(
                fn (Tenant $tenant): bool => (int) settings()->for($tenant)->group('site')->get('site_default_language') === (int) $language->getKey()
            );

            if ($isTenantDefaultLanguage || $language->getKey() === 1) {
                throw new Exception(trans('all.message.default_language_not_deletable'), 422);
            }

            if (!env('DEMO')) {
                AppLibrary::deleteDir(base_path("lang/{$language->code}"));
                if (file_exists(base_path("resources/js/languages/{$language->code}.json"))) {
                    unlink(base_path("resources/js/languages/{$language->code}.json"));
                }
            }

            $language->delete();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Language $language): Language
    {
        try {
            return $language;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function fileList(Language $language): \Vanilla\Support\Collection|\IlluminateAgnostic\Str\Support\Collection|\IlluminateAgnostic\Collection\Support\Collection|\IlluminateAgnostic\StrAgnostic\Str\Support\Collection|\IlluminateAgnostic\ArrAgnostic\Arr\Support\Collection|\Illuminate\Support\Collection|\IlluminateAgnostic\Arr\Support\Collection
    {
        $this->assertPlatformManagement();

        try {
            $i     = 0;
            $array = [];

            if (file_exists(base_path("resources/js/languages/{$language->code}.json"))) {
                $array[$i] = (object)[
                    'path' => base_path("resources/js/languages/{$language->code}.json"),
                    'name' => "{$language->code}.json"
                ];
                $i++;
            }

            if (file_exists(base_path("lang/{$language->code}"))) {
                $files = scandir(base_path("lang/{$language->code}"));
                if (count($files) > 2) {
                    foreach ($files as $file) {
                        if ($file != '.' && $file != '..') {
                            $array[$i] = (object)[
                                'path' => base_path("lang/{$language->code}/{$file}"),
                                'name' => $file
                            ];
                            $i++;
                        }
                    }
                }
            }
            return collect($array);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    public function fileText(LanguageFileTextGetRequest $request)
    {
        $this->assertPlatformManagement();

        $path = $this->validatedLanguageFilePath((string) $request->path);
        if ($path === null) {
            abort(404);
        }

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json') {
            return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        }

        return include $path;
    }

    /**
     * @throws Exception
     */
    public function fileTextStore(Request $request): void
    {
        $this->assertPlatformManagement();

        $path = $this->validatedLanguageFilePath((string) $request->x_language_file_path);
        if ($path === null || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'json') {
            abort(404);
        }

        try {
            $translations = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($translations)) {
                throw new \UnexpectedValueException('Language JSON must contain an object or array.');
            }

            foreach ($request->all() as $key => $value) {
                if (in_array($key, ['x_language_file_path', 'x_language_file_name'], true)) {
                    continue;
                }

                $translationKey = str_replace('_', ' ', (string) $key);
                if (array_key_exists($translationKey, $translations)) {
                    $translations[$translationKey] = (string) $value;
                }
            }

            $encoded = json_encode($translations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            file_put_contents($path, $encoded . PHP_EOL, LOCK_EX);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function assertPlatformManagement(): void
    {
        $administrator = Auth::guard('platform_admin')->user();

        if (app(TenantContext::class)->current() !== null
            || !$administrator
            || !$administrator->is_active
            || $administrator->role !== 'super_admin') {
            throw new AuthorizationException('Language catalogue changes are restricted to active Super Admins.');
        }
    }

    private function validatedLanguageFilePath(string $candidate): ?string
    {
        $realPath = realpath($candidate);
        if ($realPath === false || !is_file($realPath)) {
            return null;
        }

        foreach ([realpath(base_path('resources/js/languages')), realpath(base_path('lang'))] as $root) {
            if ($root !== false && str_starts_with($realPath, $root . DIRECTORY_SEPARATOR)) {
                return $realPath;
            }
        }

        return null;
    }
}

