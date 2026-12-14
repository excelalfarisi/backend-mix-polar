<?php

namespace App\Http\Controllers\Api\V1\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();
        $rows = DB::table('issue_reports')
            ->where('id_user', $user->id_user)
            ->orderByDesc('id_issue_report')
            ->get()
            ->map(function ($row) {
                $desc = (string) $row->description;
                $title = 'Laporan Kendala';
                if (preg_match('/^\[(.*?)\]\s*(.*)$/s', $desc, $m)) {
                    $title = $m[1];
                }
                return [
                    'id' => $row->id_issue_report,
                    'id_issue_report' => $row->id_issue_report,
                    'id_user' => $row->id_user,
                    'title' => $title,
                    'description' => $row->description,
                    'status' => $row->status,
                    'created_at' => $row->created_at,
                ];
            });

        return response()->json([
            'success' => true,
            'total' => $rows->count(),
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $title = trim((string) ($validated['title'] ?? ''));
        $desc = trim($validated['description']);
        $storedDescription = $title !== '' ? "[{$title}] {$desc}" : $desc;

        $id = DB::table('issue_reports')->insertGetId([
            'id_user' => $user->id_user,
            'description' => $storedDescription,
            'status' => 'OPEN',
            'created_at' => now(),
        ]);

        $created = DB::table('issue_reports')->where('id_issue_report', $id)->first();

        return response()->json([
            'success' => true,
            'message' => 'Laporan kendala berhasil dikirim.',
            'data' => [
                'id' => $created->id_issue_report,
                'id_issue_report' => $created->id_issue_report,
                'id_user' => $created->id_user,
                'title' => $title !== '' ? $title : 'Laporan Kendala',
                'description' => $created->description,
                'status' => $created->status,
                'created_at' => $created->created_at,
            ],
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $row = DB::table('issue_reports')->where('id_issue_report', $id)->first();
        if (! $row || ((int) $row->id_user !== (int) $user->id_user && $user->role !== 'admin')) {
            return response()->json(['success' => false, 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $row->id_issue_report,
                'id_issue_report' => $row->id_issue_report,
                'id_user' => $row->id_user,
                'description' => $row->description,
                'status' => $row->status,
                'created_at' => $row->created_at,
            ],
        ]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $row = DB::table('issue_reports')
            ->where('id_issue_report', $id)
            ->where('id_user', $user->id_user)
            ->first();

        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        DB::table('issue_reports')
            ->where('id_issue_report', $id)
            ->update(['status' => 'CANCELLED']);

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dibatalkan.',
        ]);
    }
}
