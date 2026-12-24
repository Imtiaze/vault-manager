<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim($request->string('q')->toString());
        $spaceId = $request->integer('space_id') ?: null;

        if (mb_strlen($query) < 2) {
            return response()->json([
                'entries' => [],
                'bank_accounts' => [],
                'credentials' => [],
                'partners' => [],
            ]);
        }

        $terms = preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $entries = Entry::query()
            ->with('space:id,name,slug,color_code')
            ->when($spaceId, fn (Builder $q) => $q->where('space_id', $spaceId))
            ->where(function (Builder $q) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%' . $term . '%';
                    $q->where(function (Builder $sub) use ($like): void {
                        $sub->where('title', 'like', $like)
                            ->orWhere('url', 'like', $like)
                            ->orWhere('notes', 'like', $like)
                            ->orWhere('metadata', 'like', $like)
                            ->orWhere('sections', 'like', $like)
                            ->orWhereHas('space', fn (Builder $s) => $s->where('name', 'like', $like));
                    });
                }
            })
            ->limit(8)
            ->get()
            ->map(function (Entry $entry): array {
                return [
                    'id' => $entry->id,
                    'title' => $entry->title,
                    'type' => $entry->typeLabel($entry->space),
                    'url' => $entry->url,
                    'metadata' => $entry->metadata ?? [],
                    'space' => $entry->space?->only(['name', 'slug', 'color_code']),
                    'link' => $entry->space ? route('spaces.entries.show', [$entry->space, $entry]) : '#',
                ];
            });

        $bankAccounts = BankAccount::query()
            ->with('space:id,name,slug,color_code')
            ->when($spaceId, fn (Builder $q) => $q->where('space_id', $spaceId))
            ->where(function (Builder $q) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%' . $term . '%';
                    $q->where(function (Builder $sub) use ($like): void {
                        $sub->where('institution_name', 'like', $like)
                            ->orWhere('account_number', 'like', $like)
                            ->orWhere('account_holder', 'like', $like)
                            ->orWhere('branch_name', 'like', $like)
                            ->orWhere('routing_number', 'like', $like)
                            ->orWhere('swift_code', 'like', $like)
                            ->orWhere('notes', 'like', $like)
                            ->orWhereHas('space', fn (Builder $s) => $s->where('name', 'like', $like));
                    });
                }
            })
            ->limit(6)
            ->get()
            ->map(function (BankAccount $acc): array {
                return [
                    'id' => $acc->id,
                    'institution_name' => $acc->institution_name,
                    'account_number' => $acc->account_number,
                    'branch_name' => $acc->branch_name,
                    'routing_number' => $acc->routing_number,
                    'currency' => $acc->currency,
                    'space' => $acc->space?->only(['name', 'slug', 'color_code']),
                    'link' => $acc->space ? route('spaces.bank-accounts.index', $acc->space) : '#',
                ];
            });

        // Never return decrypted secrets in search results
        $credentials = Credential::query()
            ->with('space:id,name,slug,color_code')
            ->when($spaceId, fn (Builder $q) => $q->where('space_id', $spaceId))
            ->where(function (Builder $q) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%' . $term . '%';
                    $q->where(function (Builder $sub) use ($like): void {
                        $sub->where('label', 'like', $like)
                            ->orWhere('host_or_url', 'like', $like)
                            ->orWhere('database_name', 'like', $like)
                            ->orWhereHas('space', fn (Builder $s) => $s->where('name', 'like', $like));
                    });
                }
            })
            ->limit(6)
            ->get()
            ->map(function (Credential $cred): array {
                return [
                    'id' => $cred->id,
                    'label' => $cred->label,
                    'type' => $cred->typeLabel($cred->space),
                    'host_or_url' => $cred->host_or_url,
                    'database_name' => $cred->database_name,
                    'space' => $cred->space?->only(['name', 'slug', 'color_code']),
                    'link' => $cred->space ? route('spaces.credentials.index', $cred->space) : '#',
                ];
            });

        // Never return encrypted NID in search results
        $partners = Partner::query()
            ->with('space:id,name,slug,color_code')
            ->when($spaceId, fn (Builder $q) => $q->where('space_id', $spaceId))
            ->where(function (Builder $q) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%' . $term . '%';
                    $q->where(function (Builder $sub) use ($like): void {
                        $sub->where('name', 'like', $like)
                            ->orWhere('role', 'like', $like)
                            ->orWhere('phone', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhereHas('space', fn (Builder $s) => $s->where('name', 'like', $like));
                    });
                }
            })
            ->limit(5)
            ->get()
            ->map(function (Partner $partner): array {
                return [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'role' => $partner->role,
                    'phone' => $partner->phone,
                    'email' => $partner->email,
                    'space' => $partner->space?->only(['name', 'slug', 'color_code']),
                    'link' => $partner->space ? route('spaces.partners.index', $partner->space) : '#',
                ];
            });

        return response()->json([
            'entries' => $entries,
            'bank_accounts' => $bankAccounts,
            'credentials' => $credentials,
            'partners' => $partners,
        ]);
    }
}
