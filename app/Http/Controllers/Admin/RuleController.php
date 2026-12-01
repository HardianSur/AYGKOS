<?php

namespace App\Http\Controllers\Admin;

use App\Actions\MasterData\ManageRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRuleRequest;
use App\Http\Requests\Admin\UpdateRuleRequest;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RuleController extends Controller
{
    public function index(): Response
    {
        $rules = Rule::query()
            ->withCount([
                'kosts' => fn ($query) => $query->withTrashed(),
                'roomTypes' => fn ($query) => $query->withTrashed(),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Rule $rule): array => [
                'id' => $rule->id,
                'name' => $rule->name,
                'scope' => $rule->scope,
                'icon' => $rule->icon,
                'kost_count' => (int) $rule->getAttribute('kosts_count'),
                'room_type_count' => (int) $rule->getAttribute('room_types_count'),
            ]);

        return Inertia::render('admin/rules/index', [
            'rules' => $rules,
        ]);
    }

    public function store(StoreRuleRequest $request, ManageRule $action): RedirectResponse
    {
        $action->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aturan berhasil ditambahkan.']);

        return to_route('admin.rules.index');
    }

    public function update(UpdateRuleRequest $request, Rule $rule, ManageRule $action): RedirectResponse
    {
        $action->update($rule, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aturan berhasil diperbarui.']);

        return to_route('admin.rules.index');
    }

    public function destroy(Rule $rule, ManageRule $action): RedirectResponse
    {
        $action->delete($rule);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aturan berhasil dihapus.']);

        return to_route('admin.rules.index');
    }
}
