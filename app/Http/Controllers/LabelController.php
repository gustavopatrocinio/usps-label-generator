<?php

namespace App\Http\Controllers;

use App\Exceptions\EasyPostException;
use App\Http\Requests\StoreLabelRequest;
use App\Models\Label;
use App\Services\EasyPostService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LabelController extends Controller
{
    public function index(Request $request): Response
    {
        $labels = $request->user()->labels()
            ->latest()
            ->paginate(10)
            ->through(fn (Label $l) => [
                'id' => $l->id,
                'service' => $l->service,
                'rate' => $l->rate,
                'tracking_code' => $l->tracking_code,
                'to_name' => $l->to_address['name'] ?? null,
                'created_at' => $l->created_at->toDateTimeString(),
            ]);

        return Inertia::render('Labels/Index', ['labels' => $labels]);
    }

    public function create(): Response
    {
        return Inertia::render('Labels/Create', ['states' => StoreLabelRequest::STATES]);
    }

    public function store(StoreLabelRequest $request, EasyPostService $easyPost): RedirectResponse
    {
        $data = $request->validated();
        $from = $data['from'] + ['country' => 'US'];
        $to = $data['to'] + ['country' => 'US'];

        try {
            $result = $easyPost->createUspsLabel($from, $to, $data['parcel']);
        } catch (EasyPostException $e) {
            return back()->withErrors(['easypost' => $e->getMessage()])->withInput();
        } catch (ConnectionException) {
            return back()->withErrors(['easypost' => 'Could not reach EasyPost. Please try again.'])->withInput();
        }

        $label = $request->user()->labels()->create($result + [
            'from_address' => $from,
            'to_address' => $to,
            'parcel' => $data['parcel'],
        ]);

        return redirect()->route('labels.show', $label);
    }

    public function show(Label $label): Response
    {
        Gate::authorize('view', $label);

        return Inertia::render('Labels/Show', ['label' => $label]);
    }
}