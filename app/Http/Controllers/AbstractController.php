<?php

namespace App\Http\Controllers;
use App\Models\AbstractDomain;
use App\Models\AbstractSubmission;
use App\Models\Category;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\AbstractReviewer;
use App\Models\Reviewer;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Support\AbstractSubmissionType;
use App\Traits\GivebutterHelper;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

class AbstractController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    use GivebutterHelper;

    private const ABSTRACT_MAX_WORDS = 250;

    /**
     * Trim and collapse whitespace so word count matches what we persist.
     */
    private function normalizedAbstractContent(string $content): string
    {
        return trim(preg_replace('/\s+/u', ' ', $content));
    }

    private function countAbstractWords(string $content): int
    {
        $normalized = $this->normalizedAbstractContent($content);
        if ($normalized === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY));
    }

    private function addAbstractWordLimitValidation(\Illuminate\Validation\Validator $validator, Request $request): void
    {
        $validator->after(function ($validator) use ($request) {
            $wordCount = $this->countAbstractWords((string) $request->input('abstract_content', ''));
            if ($wordCount === 0) {
                return;
            }
            if ($wordCount > self::ABSTRACT_MAX_WORDS) {
                $validator->errors()->add(
                    'abstract_content',
                    'The abstract may contain at most '.self::ABSTRACT_MAX_WORDS.' words (this is a word limit, not a character limit). Line breaks and extra spaces are not counted as words—please shorten your text.'
                );
            }
        });
    }

    /**
     * Rules for submission type, the fields that type shows, and the poster question.
     * Fields hidden for the chosen type are not validated.
     */
    private function submissionTypeRules(Request $request): array
    {
        $type = $request->input('submission_type');

        $rules = [
            'submission_type' => ['required', Rule::in(AbstractSubmissionType::keys())],
            'poster_opt_in' => 'required|in:0,1',
        ];

        if (AbstractSubmissionType::showsPapersReviewed($type)) {
            $rules['papers_reviewed'] = 'required|integer|min:'.AbstractSubmissionType::PAPERS_REVIEWED_MIN
                .'|max:'.AbstractSubmissionType::PAPERS_REVIEWED_MAX;
        }

        foreach (AbstractSubmissionType::textFieldsFor($type) as $column => $field) {
            $rules[$column] = 'required|string';
        }

        return $rules;
    }

    private function submissionTypeAttributeNames(): array
    {
        $names = [
            'category_id' => 'grade category',
            'abstract_domain' => 'research domain',
            'submission_type' => 'submission type',
            'papers_reviewed' => 'number of papers reviewed',
            'poster_opt_in' => 'poster presentation preference',
        ];
        foreach (AbstractSubmissionType::TEXT_FIELDS as $column => $field) {
            $names[$column] = strtolower($field['label']);
        }

        return $names;
    }

    private function addSubmissionTypeWordLimitValidation(\Illuminate\Validation\Validator $validator, Request $request): void
    {
        $validator->after(function ($validator) use ($request) {
            foreach (AbstractSubmissionType::textFieldsFor($request->input('submission_type')) as $column => $field) {
                $words = AbstractSubmissionType::countWords((string) $request->input($column, ''));
                if ($words > $field['limit']) {
                    $validator->errors()->add(
                        $column,
                        $field['label'].' may contain at most '.$field['limit'].' words (you have '.$words.').'
                    );
                }
            }
        });
    }

    /**
     * Columns to persist for the chosen type. Fields the type hides are cleared.
     */
    private function submissionTypeAttributes(Request $request): array
    {
        $type = $request->input('submission_type');

        $attributes = [
            'submission_type' => $type,
            'poster_opt_in' => (int) $request->input('poster_opt_in') === 1,
        ];

        foreach (AbstractSubmissionType::typeSpecificColumns() as $column) {
            $attributes[$column] = null;
        }

        if (AbstractSubmissionType::showsPapersReviewed($type)) {
            $attributes['papers_reviewed'] = (int) $request->input('papers_reviewed');
        }

        foreach (AbstractSubmissionType::textFieldsFor($type) as $column => $field) {
            $attributes[$column] = trim((string) $request->input($column, ''));
        }

        return $attributes;
    }

    private function abstractValidationUserMessage(\Illuminate\Validation\Validator $validator): string
    {
        $errors = $validator->errors();

        return $errors->first('abstract_content')
            ?? $errors->first('references')
            ?? $errors->first();
    }

    /**
     * Every selected student author must be one of this registration's student participants.
     */
    private function addStudentAuthorValidation(\Illuminate\Validation\Validator $validator, Request $request): void
    {
        $validator->after(function ($validator) use ($request) {
            $authors = $request->input('student_authors');
            if (! is_array($authors) || $authors === []) {
                return;
            }

            $studentNames = Participant::where('registration_id', Auth::guard('customer')->id())
                ->get()
                ->filter(fn (Participant $participant) => $participant->isStudent())
                ->map(fn (Participant $participant) => trim($participant->first_name.' '.$participant->last_name))
                ->all();

            foreach ($authors as $author) {
                if (! is_string($author) || ! in_array(trim($author), $studentNames, true)) {
                    $validator->errors()->add(
                        'student_authors',
                        'Select student authors from your student participants.'
                    );

                    return;
                }
            }
        });
    }

    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::guard('customer')->user();

        // With submissions closed, only registrations that already have abstracts may open the page.
        if (! AbstractSubmission::submissionsOpen()
            && ! AbstractSubmission::where('registration_id', $user->id)->exists()) {
            return $this->submissionsClosedResponse(request()->ajax());
        }

        $data = $this->dashboardAbstractFormData($user, null);

        if (request()->ajax()) {
            return view('dashboard.abstract-form', $data);
        }

        return view('dashboard.abstract-form', $data);
    }

    private function submissionsClosedResponse(bool $wantsJson)
    {
        $message = 'Abstract submission is currently closed.';

        if ($wantsJson) {
            return response()->json(['error' => 1, 'message' => $message], 403);
        }

        return redirect()->route('accounts.dashboard')->with('error', $message);
    }

    private function decodeJsonField($field) {
        if (is_string($field)) {
            return json_decode($field, true) ?? [];
        }

        return is_array($field) ? $field : [];
    }

    /**
     * View data for the dashboard abstract form (blank create or editing one abstract).
     */
    private function dashboardAbstractFormData($user, ?AbstractSubmission $abstract = null): array
    {
        $participants = Participant::where('registration_id', $user->id)->get();
        $abstractDomains = AbstractDomain::where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('domain', 'ASC')
            ->get();
        $categories = Category::where('status', 1)
            ->orderByRaw('COALESCE(sort_order, 999) ASC')
            ->get();
        $abstracts = AbstractSubmission::where('registration_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();

        $payment_summary = $this->user_payments();
        $paymentApprovePending = Payment::where('registration_id', $user->id)->where('payment_mode', 'Direct Bank Transfer')->where('payment_status', 1)->first();
        $paymentApproveRejected = Payment::where('registration_id', $user->id)->where('payment_mode', 'Direct Bank Transfer')->where('payment_status', 4)->first();

        if ($abstract === null) {
            $storedAuthors = [];
            $selectedDomainId = null;
            $reviewedAbstract = null;
        } else {
            $storedAuthors = $this->decodeJsonField($abstract->student_authors);
            $selectedDomainId = $abstract->abstract_domain;
            $reviewedAbstract = AbstractReviewer::where('abstract_id', $abstract->id)->first();
        }

        return [
            'type' => 'Register',
            'categories' => $categories,
            'settings' => Setting::where('status', 1)->get(),
            'user' => $user,
            'participants' => $participants,
            'abstractDomains' => $abstractDomains,
            'abstract' => $abstract,
            'abstracts' => $abstracts,
            'canAddAbstract' => AbstractSubmission::submissionsOpen() && $abstracts->count() < 2,
            'storedAuthors' => $storedAuthors,
            'selectedDomainId' => $selectedDomainId,
            'payment_summary' => $payment_summary,
            'reviewedAbstract' => $reviewedAbstract,
            'paymentApprovePending' => $paymentApprovePending,
            'paymentApproveRejected' => $paymentApproveRejected,
        ];
    }

    /**
     * JSON response expected by dashboard AJAX abstract submit (index.blade.php).
     */
    private function abstractFormAjaxSuccessResponse(string $message, $user, ?AbstractSubmission $abstract = null)
    {
        $data = $this->dashboardAbstractFormData($user, $abstract);

        $html = null;
        try {
            $html = view('dashboard.abstract-form', $data)->render();
        } catch (Throwable $e) {
            Log::error('abstract_form_ajax: failed to render form HTML after save', [
                'message' => $e->getMessage(),
                'exception' => $e::class,
                'registration_id' => $user->id ?? null,
            ]);
        }

        // Do not use JSON_PARTIAL_OUTPUT_ON_ERROR: it can yield truncated/invalid JSON that
        // browsers cannot parse (jQuery.ajax dataType: 'json' then fails with parsererror).
        $jsonFlags = JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE;

        return response()->json([
            'error' => 0,
            'success' => $message,
            'html' => $html,
            'reload' => $html === null,
        ], 200, [], $jsonFlags);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    if (! AbstractSubmission::submissionsOpen()) {
        return $this->submissionsClosedResponse($request->expectsJson());
    }

    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), array_merge([
        'category_id' => 'required',
        'abstract_domain' => 'required|string|max:255',
        'abstract_title' => 'required|string|max:255',
        'student_authors' => 'required|array|min:1',
        'student_authors.*' => 'string|max:255',
        'additional_authors' => 'nullable|string|max:255',
        'correspondent_author' => 'required|string|max:255',
        'abstract_content' => 'required|string',
    ], $this->submissionTypeRules($request)), [], $this->submissionTypeAttributeNames());

    // Custom check: ensure at least one reference has actual content
    $validator->after(function ($validator) use ($request) {
        $hasContent = false;
        if ($request->has('references')) {
            $refs = $request->references;
            if (is_array($refs)) {
                // Repeater sends references[0][references] = 'value'
                foreach ($refs as $ref) {
                    $val = is_array($ref) ? ($ref['references'] ?? '') : $ref;
                    if (is_string($val) && trim($val) !== '') {
                        $hasContent = true;
                        break;
                    }
                }
            } elseif (is_string($refs) && trim($refs) !== '') {
                // Fallback: repeater not initialized, single textarea sends string
                $hasContent = true;
            }
        }
        if (!$hasContent) {
            $validator->errors()->add('references', 'Reference field is required.');
        }
    });

    $this->addAbstractWordLimitValidation($validator, $request);
    $this->addSubmissionTypeWordLimitValidation($validator, $request);
    $this->addStudentAuthorValidation($validator, $request);

    if ($validator->fails()) {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 1,
                'message' => $this->abstractValidationUserMessage($validator),
                'errors' => $validator->errors(),
            ], 422);
        }

        return redirect()->back()->withErrors($validator)->withInput();
    }

    $validatedData = $validator->validated();

    if ($validatedData) {
        $user = Auth::guard('customer')->user();

        // Enforce max 2 abstracts per registration
        $existingCount = AbstractSubmission::where('registration_id', $user->id)->count();
        if ($existingCount >= 2) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 1,
                    'message' => 'You can submit a maximum of 2 abstracts for this registration.',
                ], 422);
            }

            return redirect()
                ->route('abstract.create')
                ->with('error', 'You can submit a maximum of 2 abstracts for this registration.');
        }

        $additionalAuthors = is_array($request->additional_authors)
            ? implode(',', $request->additional_authors)
            : $request->additional_authors;

        $lastSubmission = AbstractSubmission::orderBy('id', 'desc')->first();
        if ($lastSubmission) {
            preg_match('/(\d+)/', $lastSubmission->pid, $matches);
            $lastId = (int) $matches[0];
            $newId = 'PID' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newId = 'PID001';
        }

        $reviewer = Reviewer::where('category', $request->abstract_domain)->where('status',1)->first();

        if (!$reviewer) {
           $reviewer = null;
        }
        $referenceArray = [];
        if (!empty($request->references)) {
            $refs = $request->references;
            if (is_array($refs)) {
                foreach ($refs as $reference) {
                    $val = is_array($reference) ? ($reference['references'] ?? '') : $reference;
                    if (!empty($val)) {
                        $referenceArray[] = $val;
                    }
                }
            } elseif (is_string($refs) && trim($refs) !== '') {
                $referenceArray[] = $refs;
            }
        }

        // Determine status: draft (0) or submitted (1)
        $submitAction = $request->input('submit_action', 'draft');
        $status = $submitAction === 'submit' ? 1 : 0;

        $abstractBody = $this->normalizedAbstractContent((string) $request->input('abstract_content', ''));

        // Create a new abstract (no longer update-or-create by registration)
        $abstract = AbstractSubmission::create($this->submissionTypeAttributes($request) + [
            'registration_id'      => $user->id,
            'pid'                  => $newId,
            'category_id'          => $request->category_id,
            'abstract_domain'      => $request->abstract_domain,
            'abstract_title'       => $request->abstract_title,
            'student_authors'      => $request->student_authors,
            'additional_authors'   => $additionalAuthors,
            'correspondent_author' => $request->correspondent_author,
            'abstract_content'     => $abstractBody,
            'references'           => json_encode($referenceArray),
            'reviewer_id'          => $reviewer ? $reviewer->id : null,
            'status'               => $status,
        ]);
    
            if ($reviewer) {
                AbstractReviewer::updateOrCreate([
                    'abstract_id' => $abstract->id
                    ],['reviewer_id' => $reviewer->id]);
            }

        $message = $status === 0
            ? 'Abstract Saved'
            : 'Abstract Submitted';

        if ($request->expectsJson()) {
            return $this->abstractFormAjaxSuccessResponse($message, $user, $abstract->fresh());
        }

        return redirect()
            ->route('abstract.create')
            ->with('success', $message);
    } else {
        return redirect()->route('abstract.create')->withErrors($validatedData)->withInput();
    }
}



    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     * Used by dashboard to load a specific abstract into the form.
     */
    public function edit(string $id)
    {
        $user = Auth::guard('customer')->user();

        $abstract = AbstractSubmission::where('id', $id)
            ->where('registration_id', $user->id)
            ->firstOrFail();

        $data = $this->dashboardAbstractFormData($user, $abstract);

        if (request()->ajax()) {
            return view('dashboard.abstract-form', $data);
        }

        return view('dashboard.abstract-form', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), array_merge([
            'category_id' => 'required',
            'abstract_domain' => 'required|string|max:255',
            'abstract_title' => 'required|string|max:255',
            'student_authors' => 'required|array|min:1',
            'student_authors.*' => 'string|max:255',
            'additional_authors' => 'nullable|string|max:255',
            'correspondent_author' => 'required|string|max:255',
            'abstract_content' => 'required|string',
        ], $this->submissionTypeRules($request)), [], $this->submissionTypeAttributeNames());

        // Custom check: ensure at least one reference has actual content
        $validator->after(function ($validator) use ($request) {
            $hasContent = false;
            if ($request->has('references')) {
                $refs = $request->references;
                if (is_array($refs)) {
                    // Repeater sends references[0][references] = 'value'
                    foreach ($refs as $ref) {
                        $val = is_array($ref) ? ($ref['references'] ?? '') : $ref;
                        if (is_string($val) && trim($val) !== '') {
                            $hasContent = true;
                            break;
                        }
                    }
                } elseif (is_string($refs) && trim($refs) !== '') {
                    // Fallback: repeater not initialized, single textarea sends string
                    $hasContent = true;
                }
            }
            if (!$hasContent) {
                $validator->errors()->add('references', 'Reference field is required.');
            }
        });

        $this->addAbstractWordLimitValidation($validator, $request);
        $this->addSubmissionTypeWordLimitValidation($validator, $request);
        $this->addStudentAuthorValidation($validator, $request);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 1,
                    'message' => $this->abstractValidationUserMessage($validator),
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $validatedData = $validator->validated();
    if ($validatedData) {
        $user = Auth::guard('customer')->user();

        $additionalAuthors = is_array($request->additional_authors)
            ? implode(',', $request->additional_authors)
            : $request->additional_authors;

        // Only allow editing of user's own abstracts
        $abstractSubmission = AbstractSubmission::where('id', $id)
            ->where('registration_id', $user->id)
            ->firstOrFail();

        // Once submitted, disable further editing
        if ((int) $abstractSubmission->status === 1) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 1,
                    'message' => 'This abstract has already been submitted and can no longer be edited.',
                ], 422);
            }

            return redirect()
                ->route('abstract.create')
                ->with('error', 'This abstract has already been submitted and can no longer be edited.');
        }
           $reviewer = Reviewer::where('category', $request->abstract_domain)->where('status',1)->first();

           if (!$reviewer) {
              $reviewer = null;
           }
           $referenceArray = [];
           if (!empty($request->references)) {
               $refs = $request->references;
               if (is_array($refs)) {
                   foreach ($refs as $reference) {
                       $val = is_array($reference) ? ($reference['references'] ?? '') : $reference;
                       if (!empty($val)) {
                           $referenceArray[] = $val;
                       }
                   }
               } elseif (is_string($refs) && trim($refs) !== '') {
                   $referenceArray[] = $refs;
               }
           }

           // Determine status based on action (allow updating draft or re-submitting before review)
           $submitAction = $request->input('submit_action', 'draft');
           $status = $submitAction === 'submit' ? 1 : 0;

           $abstractBody = $this->normalizedAbstractContent((string) $request->input('abstract_content', ''));

           $abstractSubmission->update($this->submissionTypeAttributes($request) + [
                'category_id' => $request->category_id,
                'abstract_domain' => $request->abstract_domain,
                'abstract_title' => $request->abstract_title,
                'student_authors' => $request->student_authors,
                'additional_authors' => $additionalAuthors,
                'correspondent_author' => $request->correspondent_author,
                'abstract_content' => $abstractBody,
                'references' => json_encode($referenceArray),
                'reviewer_id' => $reviewer ? $reviewer->id : null,
                'status' => $status,
            ]);

        $abstract = $abstractSubmission;
        $abstractReviewer=AbstractReviewer::where('abstract_id',$abstractSubmission->id)->first();
        if ($abstractReviewer && $reviewer) {
            $abstractReviewer->update([
                'abstract_id'=>$abstract->id,
                'reviewer_id' => $reviewer->id,
            ]);
        }
        elseif($reviewer){
            AbstractReviewer::create([
                'abstract_id' => $abstract->id,
                'reviewer_id' => $reviewer->id,
            ]);
        }

        $message = $status === 0
            ? 'Abstract Saved'
            : 'Abstract Submitted';

        if ($request->expectsJson()) {
            return $this->abstractFormAjaxSuccessResponse($message, $user, $abstractSubmission->fresh());
        }

        return redirect()
            ->route('abstract.create')
            ->with('success', $message);
    }
    else{

        return redirect()->route('abstract.create')->withErrors($validatedData)->withInput();
    }
    }

    /**
     * Remove the specified resource from storage.
     * Only drafts (status = 0) can be deleted by the user.
     */
    public function destroy(string $id)
    {
        $user = Auth::guard('customer')->user();

        $abstract = AbstractSubmission::where('id', $id)
            ->where('registration_id', $user->id)
            ->firstOrFail();

        if ((int) $abstract->status === 1) {
            if (request()->ajax()) {
                return response()->json([
                    'error' => 1,
                    'message' => 'Submitted abstracts cannot be deleted.'
                ], 403);
            }

            return redirect()
                ->back()
                ->with('error', 'Submitted abstracts cannot be deleted.');
        }

        $abstract->delete();

        if (request()->ajax()) {
            return response()->json([
                'error' => 0,
                'message' => 'Abstract deleted successfully.',
                // Closed and nothing left: the abstract page is no longer reachable, so reload the dashboard.
                'reload_url' => AbstractSubmission::submissionsOpen()
                    || AbstractSubmission::where('registration_id', $user->id)->exists()
                    ? route('abstract.create')
                    : null,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Abstract deleted successfully.');
    }
    public function participantsCategory(Request $request)
    {
        $participantIds = $request->input('participants', []);

        $participants = Participant::whereIn('id', $participantIds)->get();

        if ($participants->isEmpty()) {
            return response()->json(['error' => 1, 'message' => 'No participants selected.']);
        }

        $categories = Category::where('status', 1)
            ->orderByRaw('COALESCE(sort_order, 999) ASC')
            ->get();

        return response()->json([
            'error' => 0,
            'categories' => $categories,
        ]);
    }
}
