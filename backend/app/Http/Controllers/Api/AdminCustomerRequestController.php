<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerAiProject;
use App\Models\CustomerSupportReply;
use App\Models\CustomerSupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminCustomerRequestController extends Controller
{
    public function tickets()
    {
        return response()->json(['data' => CustomerSupportTicket::with('customer:id,name,email', 'replies.author:id,name,role')->latest()->paginate(25)]);
    }

    public function updateTicket(Request $request, int $ticket)
    {
        $ticket = CustomerSupportTicket::findOrFail($ticket);
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'reply' => ['sometimes', 'required', 'string', 'min:1', 'max:5000'],
        ]);

        if (array_key_exists('status', $data)) {
            $ticket->status = $data['status'];
            $ticket->save();
        }
        if (array_key_exists('reply', $data)) {
            $ticket->replies()->create([
                'user_id' => $request->user()->id,
                'is_staff' => true,
                'message' => $data['reply'],
            ]);
            if ($ticket->status === 'resolved' || $ticket->status === 'closed') {
                $ticket->status = 'in_progress';
                $ticket->save();
            }
        }

        return response()->json(['message' => 'Support ticket updated.', 'data' => $ticket->fresh()->load('customer:id,name,email', 'replies.author:id,name,role')]);
    }

    public function projects()
    {
        return response()->json(['data' => CustomerAiProject::with('customer:id,name,email', 'files')->latest()->paginate(25)]);
    }

    public function updateProject(Request $request, int $project)
    {
        $project = CustomerAiProject::findOrFail($project);
        $data = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'in_progress', 'completed', 'rejected'])],
            'staff_notes' => ['nullable', 'string', 'max:5000'],
            'result' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,mp4,mov,webm', 'max:51200'],
        ]);

        if (isset($data['result'])) {
            abort_unless($data['status'] === 'completed', 422, 'An output file can only be attached to a completed request.');
            $path = $data['result']->store('customer-ai-results/'.$project->user_id.'/'.$project->id, 'local');
            abort_if(! $path, 500, 'The result could not be stored.');
            if ($project->result_path) {
                Storage::disk('local')->delete($project->result_path);
            }
            $project->result_path = $path;
            $project->result_name = $data['result']->getClientOriginalName();
        } elseif ($data['status'] !== 'completed' && $project->result_path) {
            Storage::disk('local')->delete($project->result_path);
            $project->result_path = null;
            $project->result_name = null;
        }

        $project->status = $data['status'];
        if (array_key_exists('staff_notes', $data)) {
            $project->staff_notes = $data['staff_notes'];
        }
        $project->save();

        return response()->json(['message' => 'AI project request updated.', 'data' => $project->fresh()->load('customer:id,name,email', 'files')]);
    }
}
