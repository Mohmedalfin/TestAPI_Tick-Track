<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TicketReplyResource; // ✅ Tambahkan ini!
use App\Models\Ticket;
use App\Models\TicketReply;
use Exception;

class TicketController extends Controller
{

    public function index(Request $request)
    {
        try {
            $query = Ticket::query();

            $query->orderBy('created_at', 'desc');

            // ✅ pencarian yang benar dan terkelompok
            if ($request->search) {
                $query->where(function($q) use ($request) {
                    $q->where('code', 'like', '%'.$request->search.'%')
                    ->orWhere('title', 'like', '%'.$request->search.'%');
                });
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }

            if ($request->priority) {
                $query->where('priority', $request->priority);
            }

            if (auth()->user()->role === 'user') {
                $query->where('user_id', auth()->user()->id);
            }

            $tickets = $query->get();

            return response()->json([
                'message' => 'Ticket berhasil ditampilkan',
                'data' => TicketResource::collection($tickets)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    public function show($code)
    {
        try {
            $ticket = Ticket::where('code', $code)->first();

            if (!$ticket) {
                return response()->json([
                    'message' => 'Tiket tidak ditemukan'
                ], 404);
            }

            if (auth()->user()->role === 'user' && $ticket->user_id != auth()->user()->id) {
                return response()->json([
                    'message' => 'Anda tidak diperbolehkan mengakses ticket ini'
                ], 403);
            }

            return response()->json([
                'message' => 'Ticket berhasil ditampilkan',
                'data' => new TicketResource($ticket)
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function store(TicketStoreRequest $request)
    {
        $data = $request->validated(); // ✅ perbaikan syntax

        DB::beginTransaction();

        try {
            $ticket = new Ticket;
            $ticket->user_id = auth()->user()->id;
            $ticket->code = "TIC-" . rand(10000, 99999);
            $ticket->title = $data['title'];
            $ticket->description = $data['description'];
            $ticket->prority = $data['prority'];
            $ticket->save();

            DB::commit();

            return response()->json([
                'message' => 'Ticket berhasil ditambahkan',
                'data' => new TicketResource($ticket)
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    public function storeReply(TicketReplyStoreRequest $request, $code){
        $data = $request->validated();

        DB::beginTransaction();

        try{
            $ticket = Ticket::where('code', $code)->first();

            if(!$ticket){
                return response()->json([
                'message' => 'Ticket tidak ditemukan',
                ], 404);
            }

            if (auth()->user()->role === 'user' && $ticket->user_id != auth()->user()
                ->id) 
            {
                return response()->json([
                'message' => 'Anda tidak boleh membalas tiket ini',
                ], 404);
            }

            $ticketReply = new TicketReply();
            $ticketReply->ticket_id = $ticket->id;
            $ticketReply->user_id = auth()->user()->id;
            $ticketReply->content = $data['content'];
            $ticketReply->save();

            if (auth()->user()->role === 'admin') 
            {
               $ticket->status = $data['status'];
               if($data['status'] == 'resolved'){
                $ticket->completed_at = now();
               }
               $ticket->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'Balasan berhasil dotambahkan',
                'data' => new TicketReplyResource($ticketReply)
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage(),
                'data' => null
            ], 500);
        }

    }
}
