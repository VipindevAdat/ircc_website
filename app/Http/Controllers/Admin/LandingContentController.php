<?php

namespace App\Http\Controllers\Admin;

use App\Models\LandingPage;
use App\Support\LandingContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Editing the text and section images of a year landing page.
 * Extends LandingPageController for the admin guard and image resizing.
 */
class LandingContentController extends LandingPageController
{
    private const MAX_ROWS = 30;

    public function edit(LandingPage $landingPage)
    {
        if (!$this->contentColumnExists($landingPage)) {
            return $this->backToList('error_message', 'Run the database migration before editing landing page content.');
        }

        // After a failed save, show what was typed instead of what is stored.
        $content = is_array(old('content'))
            ? LandingContent::normalize(old('content'))
            : LandingContent::forPage($landingPage, $landingPage->year);

        return view('admin.landing-pages.content', [
            'landingPage' => $landingPage,
            'schema' => LandingContent::schema(),
            'content' => $content,
            'copySources' => LandingPage::whereKeyNot($landingPage->getKey())->orderByDesc('year')->get(),
        ]);
    }

    public function update(Request $request, LandingPage $landingPage)
    {
        if (!$this->contentColumnExists($landingPage)) {
            return $this->backToList('error_message', 'Run the database migration before editing landing page content.');
        }

        // form_complete is the last field. If the server cut the request short, saving would erase content.
        if (!$request->boolean('form_complete')) {
            return back()->withInput()->with('error_message', 'The form arrived incomplete, so nothing was saved. Ask your host to raise max_input_vars.');
        }

        [$rules, $names] = $this->rules();
        $request->validate($rules, [], $names);

        // An existing image path is accepted only if this page (or the built-in content) already uses it.
        $allowedPaths = array_flip(array_merge(
            LandingContent::filePaths(LandingContent::forPage($landingPage, $landingPage->year)),
            LandingContent::filePaths(LandingContent::defaults($landingPage->year))
        ));
        $filesBefore = LandingContent::filePaths($landingPage->content ?? []);

        $content = [];
        foreach (LandingContent::schema() as $sectionKey => $section) {
            foreach ($section['fields'] as $key => $field) {
                $path = "$sectionKey.$key";
                if ($field['type'] !== 'list') {
                    $content[$sectionKey][$key] = $this->fieldValue($request, $landingPage, $field, $path, $allowedPaths);

                    continue;
                }

                $rows = [];
                foreach (array_keys((array) $request->input("content.$path", [])) as $index) {
                    $row = [];
                    foreach ($field['fields'] as $rowKey => $rowField) {
                        $row[$rowKey] = $this->fieldValue($request, $landingPage, $rowField, "$path.$index.$rowKey", $allowedPaths);
                    }
                    if ($this->rowHasContent($row, $field['fields'])) {
                        $rows[] = $row;
                    }
                }
                $content[$sectionKey][$key] = $rows;
            }
        }

        $landingPage->content = $content;
        $landingPage->save();

        $this->deleteOwnFiles($landingPage, array_diff($filesBefore, LandingContent::filePaths($content)));

        return redirect()->route('admin.landing-pages.content.edit', $landingPage->id)
            ->with('success_message', 'Content saved.');
    }

    /**
     * Replace this page's content with a copy of another year's content.
     */
    public function copy(Request $request, LandingPage $landingPage)
    {
        if (!$this->contentColumnExists($landingPage)) {
            return $this->backToList('error_message', 'Run the database migration before copying landing page content.');
        }

        $request->validate(['source_id' => 'required|integer|exists:landing_pages,id']);
        $source = LandingPage::findOrFail($request->input('source_id'));

        $back = redirect()->route('admin.landing-pages.content.edit', $landingPage->id);
        if ($source->is($landingPage)) {
            return $back->with('error_message', 'Choose a different page to copy from.');
        }
        // Copied dates belong to the other year, so never copy straight onto a published page.
        if ($landingPage->is_active) {
            return $back->with('error_message', 'Make this page Inactive before copying onto it. Nothing was changed.');
        }

        $content = LandingContent::forPage($source, $source->year);

        // The announcement and countdown describe one particular event. They are set again by hand.
        $content['announcement']['heading'] = '';
        $content['announcement']['highlight'] = '';
        $content['hero']['countdown_date'] = '';

        $filesBefore = LandingContent::filePaths($landingPage->content ?? []);
        $missing = 0;
        $content = LandingContent::walkFiles($content, function (string $path) use ($landingPage, &$missing) {
            return $this->duplicateUpload($landingPage, $path, $missing);
        });

        $landingPage->content = $content;
        $landingPage->save();
        $this->deleteOwnFiles($landingPage, array_diff($filesBefore, LandingContent::filePaths($content)));

        $message = "Content copied from {$source->year}. Check the venue, dates and text, then set the announcement and conference start date.";
        if ($missing > 0) {
            $message .= " $missing uploaded file(s) were missing and were left empty.";
        }

        return $back->with('success_message', $message);
    }

    private function contentColumnExists(LandingPage $landingPage): bool
    {
        return array_key_exists('content', $landingPage->getAttributes());
    }

    private function backToList(string $key, string $message)
    {
        return redirect()->route('admin.landing-pages.index')->with($key, $message);
    }

    private function rules(): array
    {
        $rules = [];
        $names = [];

        $add = function (string $path, array $field, string $name) use (&$rules, &$names) {
            $isFile = in_array($field['type'], ['image', 'video'], true);
            $key = ($isFile ? 'files.' : 'content.') . $path;
            $names[$key] = $name;
            $rules[$key] = match ($field['type']) {
                'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
                'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg', 'max:102400'],
                'date' => ['nullable', 'date_format:Y-m-d'],
                'select' => ['nullable', 'in:' . implode(',', array_filter(array_keys($field['options'])))],
                'link' => ['nullable', 'string', 'max:500', function ($attribute, $value, $fail) use ($name) {
                    if (!LandingContent::isSafeLink($value)) {
                        $fail("$name must start with https://, http:// or /.");
                    }
                }],
                'html' => ['nullable', 'string', 'max:30000'],
                'textarea' => ['nullable', 'string', 'max:3000'],
                default => ['nullable', 'string', 'max:500'],
            };
        };

        foreach (LandingContent::schema() as $sectionKey => $section) {
            foreach ($section['fields'] as $key => $field) {
                $name = $section['label'] . ': ' . $field['label'];
                if ($field['type'] !== 'list') {
                    $add("$sectionKey.$key", $field, $name);

                    continue;
                }
                $rules["content.$sectionKey.$key"] = ['nullable', 'array', 'max:' . self::MAX_ROWS];
                $names["content.$sectionKey.$key"] = $name;
                foreach ($field['fields'] as $rowKey => $rowField) {
                    $add("$sectionKey.$key.*.$rowKey", $rowField, "$name, " . $rowField['label']);
                }
            }
        }

        return [$rules, $names];
    }

    private function fieldValue(Request $request, LandingPage $landingPage, array $field, string $path, array $allowedPaths): string
    {
        if (in_array($field['type'], ['image', 'video'], true)) {
            if ($request->hasFile("files.$path")) {
                return $this->storeUpload($landingPage, $request->file("files.$path"), $field['type']);
            }
            if ($request->boolean("remove.$path")) {
                return '';
            }
            $existing = (string) $request->input("content.$path", '');

            return isset($allowedPaths[$existing]) ? $existing : '';
        }

        $value = str_replace("\r\n", "\n", trim((string) $request->input("content.$path", '')));

        if ($field['type'] === 'html') {
            return LandingContent::cleanHtml($value);
        }
        if ($field['type'] === 'select') {
            return array_key_exists($value, $field['options']) ? $value : (string) array_key_first($field['options']);
        }

        return $value;
    }

    private function rowHasContent(array $row, array $fields): bool
    {
        foreach ($fields as $key => $field) {
            if ($field['type'] !== 'select' && $row[$key] !== '') {
                return true;
            }
        }

        return false;
    }

    private function ownFolder(LandingPage $landingPage): string
    {
        return "uploads/landing-pages/{$landingPage->id}/content/";
    }

    private function storeUpload(LandingPage $landingPage, \Illuminate\Http\UploadedFile $file, string $type): string
    {
        $directory = "landing-pages/{$landingPage->id}/content";
        $stored = $type === 'image'
            ? $this->storeImage($file, $directory, 2000, 1600)
            : $file->store($directory, 'uploads');

        return 'uploads/' . $stored;
    }

    /**
     * Each page owns its uploads, so deleting or replacing one never breaks another year.
     * Bundled files are shared and returned unchanged.
     */
    private function duplicateUpload(LandingPage $landingPage, string $path, int &$missing): string
    {
        if (!preg_match('~^uploads/(landing-pages/\d+/content/[^/]+)$~', $path, $match)) {
            return $path;
        }

        $disk = Storage::disk('uploads');
        if (!$disk->exists($match[1])) {
            $missing++;

            return '';
        }

        $target = "landing-pages/{$landingPage->id}/content/" . Str::random(40) . '.' . pathinfo($match[1], PATHINFO_EXTENSION);
        $disk->copy($match[1], $target);

        return 'uploads/' . $target;
    }

    private function deleteOwnFiles(LandingPage $landingPage, array $paths): void
    {
        $folder = $this->ownFolder($landingPage);
        foreach ($paths as $path) {
            if (str_starts_with($path, $folder) && !str_contains($path, '..')) {
                Storage::disk('uploads')->delete(substr($path, strlen('uploads/')));
            }
        }
    }
}
