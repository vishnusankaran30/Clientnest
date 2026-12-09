<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Communication\SaveWhatsappTemplateRequest;
use App\Models\WhatsappTemplate;
use App\Services\Communication\WhatsappMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WhatsappTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $templates = $request->user()->company->whatsappTemplates();

        return view('settings.whatsapp-templates', [
            'templates' => (clone $templates)->orderBy('name')->get(),
            'editing' => (clone $templates)->find((int) $request->query('edit')),
            'placeholders' => WhatsappMessage::PLACEHOLDERS,
        ]);
    }

    public function store(SaveWhatsappTemplateRequest $request): RedirectResponse
    {
        // Creating through the relation sets company_id.
        $request->user()->company->whatsappTemplates()->create($request->validated());

        return redirect()->route('whatsapp-templates.index')->with('status', 'Template added.');
    }

    public function update(SaveWhatsappTemplateRequest $request, WhatsappTemplate $template): RedirectResponse
    {
        $template->update($request->validated());

        return redirect()->route('whatsapp-templates.index')->with('status', 'Template saved.');
    }

    public function destroy(WhatsappTemplate $template): RedirectResponse
    {
        Gate::authorize('manage', $template);

        $template->delete();

        return redirect()->route('whatsapp-templates.index')->with('status', 'Template deleted.');
    }
}
