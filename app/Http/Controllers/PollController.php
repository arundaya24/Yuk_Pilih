<?php

namespace App\Http\Controllers;

use App\Models\Choice;
use App\Models\Poll;
use App\Models\Vote;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PollController extends Controller
{
    // A. Buat jajak pendapat: POST [domain]/v1/api/poll
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'description' => 'required|string',
            'deadline' => 'required|date',
            'choices' => 'required|array|min:2',
            'choices.*' => 'required|string|distinct',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.'
            ], 422);
        }

        $user = auth('api')->user();

        $poll = Poll::create([
            'title' => $request->title,
            'description' => $request->description,
            'deadline' => Carbon::parse($request->deadline),
            'created_by' => $user->id,
        ]);

        foreach ($request->choices as $choiceText) {
            Choice::create([
                'poll_id' => $poll->id,
                'choice' => $choiceText,
            ]);
        }

        $poll->load(['creator', 'choices']);

        return response()->json($this->formatPollResponse($poll, $user), 200);
    }

    // B. Ambil semua jajak pendapat: GET [domain]/v1/api/poll
    public function index()
    {
        $user = auth('api')->user();

        // Urutkan berdasarkan created_at dari yang terbaru
        $polls = Poll::with(['creator', 'choices', 'votes'])
            ->orderBy('created_at', 'desc')
            ->get();

        $formatted = $polls->map(function ($poll) use ($user) {
            return $this->formatPollResponse($poll, $user);
        });

        return response()->json($formatted, 200);
    }

    // C. Ambil satu jajak pendapat: GET [domain]/v1/api/poll/{poll_id}
    public function show($poll_id)
    {
        $poll = Poll::with(['creator', 'choices', 'votes'])->find($poll_id);

        if (!$poll) {
            return response()->json(['message' => 'Poll not found'], 404);
        }

        $user = auth('api')->user();

        return response()->json($this->formatPollResponse($poll, $user), 200);
    }

    // D. Berikan suara: POST [domain]/v1/api/poll/{poll_id}/vote/{choice_id}
    public function vote($poll_id, $choice_id)
    {
        $user = auth('api')->user();

        // Cek validitas poll_id dan choice_id
        $poll = Poll::find($poll_id);
        if (!$poll) {
            return response()->json(['message' => 'invalid choice'], 422);
        }

        $choice = Choice::where('id', $choice_id)->where('poll_id', $poll->id)->first();
        if (!$choice) {
            return response()->json(['message' => 'invalid choice'], 422);
        }

        // Cek apakah tenggat waktu sudah lewat
        if (Carbon::now()->greaterThan(Carbon::parse($poll->deadline))) {
            return response()->json(['message' => 'voting deadline'], 422);
        }

        // Cek apakah pengguna sudah memilih di jajak pendapat ini
        $alreadyVoted = Vote::where('user_id', $user->id)
            ->where('poll_id', $poll->id)
            ->exists();

        if ($alreadyVoted) {
            return response()->json(['message' => 'already voted'], 422);
        }

        // Simpan suara
        Vote::create([
            'user_id' => $user->id,
            'poll_id' => $poll->id,
            'choice_id' => $choice->id,
            'division_id' => $user->division_id,
        ]);

        return response()->json([
            'message' => 'voting success'
        ], 200);
    }

    // E. Hapus jajak pendapat: DELETE [domain]/v1/api/poll/{poll_id}
    public function destroy($poll_id)
    {
        $poll = Poll::find($poll_id);

        if ($poll) {
            $poll->delete();
        }

        return response()->json([
            'message' => 'poll deleted'
        ], 200);
    }

    /**
     * Format struktur JSON poll & cek hak akses lihat hasil (result)
     */
    private function formatPollResponse(Poll $poll, $user)
    {
        $hasVoted = $poll->votes->contains('user_id', $user->id);
        $isExpired = Carbon::now()->greaterThan(Carbon::parse($poll->deadline));

        // Hasil hanya tampil ke: Admin, User yang sudah memilih, atau setelah tenggat lewat
        $canSeeResult = ($user->role === 'admin') || $hasVoted || $isExpired;

        return [
            'id' => $poll->id,
            'title' => $poll->title,
            'description' => $poll->description,
            'deadline' => $poll->deadline->format('Y-m-d H:i:s'),
            'created_by' => $poll->created_by,
            'created_at' => $poll->created_at->format('Y-m-d H:i:s'),
            'creator' => $poll->creator ? $poll->creator->username : null,
            'result' => $canSeeResult ? $this->calculatePoints($poll) : null,
            'choices' => $poll->choices->map(function ($c) {
                return [
                    'id' => $c->id,
                    'choice' => $c->choice,
                ];
            })->values(),
        ];
    }

    /**
     * Rumus Perhitungan Poin per Divisi (Sesuai Simulasi 1 & Simulasi 2 di soal)
     */
    private function calculatePoints(Poll $poll)
    {
        // Inisialisasi poin 0 untuk setiap pilihan
        $points = [];
        foreach ($poll->choices as $choice) {
            $points[$choice->id] = 0.0;
        }

        // Kelompokkan semua suara berdasarkan division_id
        $votesByDivision = $poll->votes->groupBy('division_id');

        foreach ($votesByDivision as $divisionId => $divisionVotes) {
            if ($divisionVotes->isEmpty()) {
                continue; // Divisi tanpa suara tidak menyumbang poin
            }

            // Hitung jumlah suara per pilihan di dalam divisi ini
            $voteCounts = $divisionVotes->groupBy('choice_id')->map->count();

            // Cari jumlah suara terbanyak di divisi ini
            $maxVotes = $voteCounts->max();

            // Cari semua choice_id yang meraih suara terbanyak (jika seri, jumlahnya > 1)
            $winningChoiceIds = $voteCounts->filter(function ($count) use ($maxVotes) {
                return $count === $maxVotes;
            })->keys();

            // Bagi 1 poin divisi sama rata di antara pemenang di divisi tersebut
            $pointPerWinner = 1.0 / $winningChoiceIds->count();

            foreach ($winningChoiceIds as $winId) {
                if (isset($points[$winId])) {
                    $points[$winId] += $pointPerWinner;
                }
            }
        }

        // Susun format array result: id (choice_id), choice, dan point
        return $poll->choices->map(function ($choice) use ($points) {
            return [
                'id' => $choice->id,
                'choice' => $choice->choice,
                'point' => round($points[$choice->id], 4), // Pembulatan 4 desimal (misal 0.8333)
            ];
        })->values();
    }
}
