<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportLookupController extends Controller
{
    public function index(string $lookup, ?int $entry = null): View
    {
        $model = $lookup === 'kategori' ? new Category : new Area;

        return view('admin.lookups', [
            'lookup' => $lookup,
            'label' => ucfirst($lookup),
            'entries' => $model->newQuery()->orderBy('name')->paginate(18),
            'editing' => $entry === null ? null : $model->newQuery()->findOrFail($entry),
        ]);
    }

    public function save(Request $request, string $lookup, ?int $entry = null): RedirectResponse
    {
        $model = $lookup === 'kategori' ? new Category : new Area;
        $record = $entry === null ? $model : $model->newQuery()->findOrFail($entry);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique($model->getTable(), 'name')->ignore($record)],
            'active' => ['required', 'boolean'],
        ]);

        try {
            $record->forceFill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama ini sudah digunakan.']);
        }

        return to_route('admin.lookups.index', $lookup)->with('notice', ucfirst($lookup).' disimpan.');
    }
}
