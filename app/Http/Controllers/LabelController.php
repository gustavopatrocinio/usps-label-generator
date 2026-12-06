<?php

namespace App\Http\Controllers;

use App\Exceptions\EasyPostException;
use App\Http\Requests\StoreLabelRequest;
use App\Http\Resources\LabelResource;
use App\Models\Label;
use App\Services\EasyPostService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LabelController extends Controller
{
    public function index(Request $request): Response
    {
        $labels = LabelResource::collection(
            $request->user()->labels()->latest()->paginate(10)
        );

        return Inertia::render('Labels/Index', ['labels' => $labels]);
    }

    public function create(): Response
    {
        return Inertia::render('Labels/Create', ['states' => StoreLabelRequest::STATES]);
    }

    public function store(StoreLabelRequest $request, EasyPostService $easyPost): RedirectResponse
    {
        $data = $request->validated();
        $clean = fn (array $address) => array_filter($address, fn ($v) => $v !== null && $v !== '');

        $from = $clean($data['from']) + ['country' => 'US'];
        $to = $clean($data['to']) + ['country' => 'US'];
        $parcel = array_map('floatval', $data['parcel']);

        try {
            $result = $easyPost->createUspsLabel($from, $to, $parcel);
        } catch (EasyPostException $e) {
            return back()->withErrors(['easypost' => $e->getMessage()])->withInput();
        } catch (ConnectionException $e) {
            Log::error('EasyPost unreachable', ['message' => $e->getMessage()]);

            return back()->withErrors([
                'easypost' => 'Could not confirm with EasyPost. Please check My labels before trying again.',
            ])->withInput();
        }

        try {
            $label = $request->user()->labels()->create($result + [
                'from_address' => $from,
                'to_address' => $to,
                'parcel' => $parcel,
            ]);
        } catch (Throwable $e) {
            // The label is already paid: keep what is needed to recover it.
            Log::critical('Label purchased but not saved', [
                'user_id' => $request->user()->id,
                'result' => $result,
            ]);

            throw $e;
        }

        return redirect()->route('labels.show', $label);
    }

    public function show(Label $label): Response
    {
        Gate::authorize('view', $label);

        return Inertia::render('Labels/Show', [
            'label' => (new LabelResource($label))->resolve(),
        ]);
    }
}
