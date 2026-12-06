<?php

namespace App\Http\Controllers\Portal;

use App\Enums\MembershipApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\MembershipApplication;
use App\Models\MembershipDocument;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NonMemberActionController extends Controller
{
    public function __construct(private readonly PrivateFileService $files) {}

    public function storeMembershipApplication(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $maxKb = (int) config('sadaco.uploads.max_kb', 5120);
        $mimes = implode(',', (array) config('sadaco.uploads.allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        $validated = $request->validate([
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'string', 'max:30'],
            'civil_status' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:100'],
            'occupation' => ['required', 'string', 'max:100'],
            'land_tenure' => ['required', 'string', 'max:60'],
            'farm_size_ha' => ['required', 'numeric', 'min:0', 'max:1000'],
            'monthly_income' => ['required', 'numeric', 'min:0'],
            'document_types' => ['nullable', 'array'],
            'document_types.*' => ['string', 'max:60'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', "mimes:{$mimes}", "max:{$maxKb}"],
        ]);

        $application = DB::transaction(function () use ($user, $validated, $request): MembershipApplication {
            $app = MembershipApplication::query()->create([
                'user_id' => $user->id,
                'application_no' => 'MEM-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
                'status' => MembershipApplicationStatus::Submitted,
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
                'civil_status' => $validated['civil_status'],
                'address' => $validated['address'],
                'barangay' => $validated['barangay'],
                'occupation' => $validated['occupation'],
                'land_tenure' => $validated['land_tenure'],
                'farm_size_ha' => $validated['farm_size_ha'],
                'monthly_income' => $validated['monthly_income'],
            ]);

            $types = (array) $request->input('document_types', []);
            foreach ((array) $request->file('documents', []) as $index => $file) {
                $stored = $this->files->store($file, "membership/{$app->id}");
                MembershipDocument::query()->create([
                    'membership_application_id' => $app->id,
                    'document_type' => (string) ($types[$index] ?? 'supporting_document'),
                    ...$stored,
                ]);
            }

            AuditLogger::record('non_member.membership.submitted', $user, $app, null, [
                'application_no' => $app->application_no,
            ], $request);

            return $app;
        });

        return back()->with('status', "Membership application {$application->application_no} submitted for Admin verification.");
    }

    public function uploadDocument(Request $request, MembershipApplication $application): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($application->user_id === $user->id, 403);

        $maxKb = (int) config('sadaco.uploads.max_kb', 5120);
        $mimes = implode(',', (array) config('sadaco.uploads.allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        $validated = $request->validate([
            'document_type' => ['required', 'string', 'max:60'],
            'document' => ['required', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ]);

        $stored = $this->files->store($request->file('document'), "membership/{$application->id}");

        MembershipDocument::query()->create([
            'membership_application_id' => $application->id,
            'document_type' => $validated['document_type'],
            ...$stored,
        ]);

        if ($application->status === MembershipApplicationStatus::Incomplete) {
            $application->update(['status' => MembershipApplicationStatus::Submitted]);
        }

        return back()->with('status', 'Uploaded supporting document for Admin verification.');
    }
}
