<?php

namespace App\Http\Controllers;

use App\Models\ActTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActTemplateController extends Controller
{
    public function index()
    {
        return view('act-templates.index', [
            'templates' => ActTemplate::orderBy('title')->orderBy('locale')->paginate(10),
        ]);
    }

    public function edit(ActTemplate $template)
    {
        return view('act-templates.form', compact('template'));
    }

    public function create()
    {
        return view('act-templates.form', ['template' => new ActTemplate]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new ActTemplate);
    }

    public function update(Request $request, ActTemplate $template)
    {
        return $this->save($request, $template);
    }

    private function save(Request $request, ActTemplate $template)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'title' => ['required', 'string', 'max:120', Rule::unique('act_templates')
                ->where('locale', $request->string('locale')->toString())->ignore($template)],
            'body' => ['required', 'string', 'max:15000'],
        ], [
            'title.unique' => __('templates.duplicate'),
            'required' => __('templates.required'),
            'max.string' => __('templates.max'),
        ]);

        $template->fill($data)->save();

        return redirect()->route('templates.index')->with('status', __('templates.saved'));
    }
}
