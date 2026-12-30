<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Partner;
use App\Models\PartnerDocument;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerController extends Controller
{
    private const KIND = ['teacher' => 'শিক্ষক', 'library' => 'লাইব্রেরি'];

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, null);

        $partner = DB::transaction(function () use ($request, $data) {
            $partner = Partner::create($data + ['added_by' => $request->user()->id]);
            $this->storeDocuments($request, $partner);

            return $partner;
        });

        $via = $partner->source === 'call' ? ' (কল লগ থেকে)' : '';
        ActivityLog::record('নতুন '.self::KIND[$partner->kind].' যুক্ত'.$via.' — '.$partner->name);

        return response()->json(['partner' => Present::partner($partner->load('documents'))], 201);
    }

    public function update(Request $request, Partner $partner): JsonResponse
    {
        $data = $this->validated($request, $partner);
        unset($data['kind'], $data['source']);

        DB::transaction(function () use ($request, $partner, $data) {
            $partner->update($data);
            $this->storeDocuments($request, $partner);
        });
        ActivityLog::record('তথ্য সম্পাদনা — '.$partner->name);

        return response()->json(['partner' => Present::partner($partner->fresh('documents'))]);
    }

    public function document(Partner $partner, PartnerDocument $document): StreamedResponse
    {
        abort_unless($document->partner_id === $partner->id, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->original_name);
    }

    public function destroyDocument(Partner $partner, PartnerDocument $document): JsonResponse
    {
        abort_unless($document->partner_id === $partner->id, 404);
        Storage::disk('local')->delete($document->path);
        $document->delete();
        ActivityLog::record('কাগজপত্র মুছে ফেলা — '.$partner->name.' ('.$document->original_name.')');

        return response()->json(['partner' => Present::partner($partner->fresh('documents'))]);
    }

    private function validated(Request $request, ?Partner $partner): array
    {
        $request->merge(['phone' => Partner::normalizePhone($request->input('phone'))]);
        $kind = $partner?->kind ?? $request->input('kind');

        $v = $request->validate([
            'kind' => [$partner ? 'nullable' : 'required', Rule::in(array_keys(self::KIND))],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'regex:/^01\d{9}$/', Rule::unique('partners', 'phone')->ignore($partner?->id)],
            'institution' => ['required', 'string', 'max:200'],
            'classLevel' => ['nullable', Rule::in(\App\Models\ClassCategory::names())],
            'students' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'division' => ['required', 'string'],
            'district' => ['required', 'string'],
            'upazila' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
            'source' => ['nullable', Rule::in(['manual', 'call'])],
            'docs' => ['nullable', 'array', 'max:10'],
            'docs.*' => ['file', 'max:'.config('crm.documents.max_kb'), 'mimes:'.config('crm.documents.mimes')],
        ], [
            'phone.regex' => '১১ সংখ্যার সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'phone.unique' => 'এই নম্বর আগে থেকেই আছে: '.(Partner::query()->where('phone', $request->input('phone'))->value('name') ?? ''),
            'upazila.required' => 'থানা / উপজেলা বাছুন।',
        ]);

        $district = $this->district($v['division'], $v['district']);
        $upazila = $this->upazila($district, $v['upazila']);

        return [
            'kind' => $kind,
            'name' => trim($v['name']),
            'phone' => $v['phone'],
            'institution' => trim($v['institution']),
            'class_level' => $kind === 'teacher' ? ($v['classLevel'] ?? \App\Models\ClassCategory::names()[0]) : null,
            'students' => $kind === 'teacher' ? (int) ($v['students'] ?? 0) : 0,
            'district_id' => $district->id,
            'upazila_id' => $upazila->id,
            'address' => trim((string) ($v['address'] ?? '')) ?: trim($v['institution']).', '.$upazila->name.', '.$district->name,
            'email' => $v['email'] ?? null,
            'note' => $v['note'] ?? null,
            'source' => $v['source'] ?? 'manual',
        ];
    }

    private function storeDocuments(Request $request, Partner $partner): void
    {
        foreach ((array) $request->file('docs', []) as $file) {
            $partner->documents()->create([
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'path' => $file->store('partner-documents/'.$partner->id, 'local'),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
